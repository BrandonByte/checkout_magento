<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Queue;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Api\Data\OperationInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\Data\OrderPlacedMessageInterface;
use Acme\CheckoutAdditionalData\Api\OperationRepositoryInterface;
use Acme\CheckoutAdditionalData\Model\OrderValueReader;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Consumer of "acme.checkout_additional_data.order_placed".
 *
 * Flow: receive → validate → skip if already complete (idempotency) → process → record result.
 * Errors are recorded on the operation and logged; they are not re-thrown, because Magento rejects
 * failed AMQP messages without requeue and the operation row is the source of truth for retries.
 */
class Consumer
{
    /**
     * @param OperationRepositoryInterface $operationRepository
     * @param OperationInterfaceFactory $operationFactory
     * @param OrderRepositoryInterface $orderRepository
     * @param ProcessorInterface $processor
     * @param OrderValueReader $orderValueReader
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly OperationRepositoryInterface $operationRepository,
        private readonly OperationInterfaceFactory $operationFactory,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly ProcessorInterface $processor,
        private readonly OrderValueReader $orderValueReader,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Process one message.
     *
     * @param OrderPlacedMessageInterface $message
     * @return void
     */
    public function process(OrderPlacedMessageInterface $message): void
    {
        $orderId = $message->getOrderId();
        $context = ['order_id' => $orderId, 'increment_id' => $message->getIncrementId()];

        if ($orderId <= 0 || trim($message->getValue()) === '') {
            $this->logger->error('Invalid order placed message received.', $context);
            return;
        }

        $operation = $this->getOperation($message);
        if ($operation->getStatus() === OperationInterface::STATUS_COMPLETE) {
            $this->logger->info('Operation already processed, message skipped.', $context);
            return;
        }

        $operation->setStatus(OperationInterface::STATUS_PROCESSING)
            ->setAttempts($operation->getAttempts() + 1);
        $this->operationRepository->save($operation);

        try {
            $order = $this->getValidatedOrder($message);
            $this->processor->execute($order, $operation);

            $operation->setStatus(OperationInterface::STATUS_COMPLETE)
                ->setErrorMessage(null)
                ->setProcessedAt($this->dateTime->gmtDate());
            $this->logger->info('Operation processed.', $context);
        } catch (\Throwable $e) {
            $operation->setStatus(OperationInterface::STATUS_FAILED)
                ->setErrorMessage(mb_substr($e->getMessage(), 0, 1000))
                ->setProcessedAt($this->dateTime->gmtDate());
            $this->logger->error('Operation failed: ' . $e->getMessage(), $context + ['exception' => $e]);
        }

        $this->operationRepository->save($operation);
    }

    /**
     * Load the operation of the message order, or create it if the message was published externally.
     *
     * @param OrderPlacedMessageInterface $message
     * @return OperationInterface
     */
    private function getOperation(OrderPlacedMessageInterface $message): OperationInterface
    {
        try {
            return $this->operationRepository->getByOrderId($message->getOrderId());
        } catch (NoSuchEntityException) {
            /** @var OperationInterface $operation */
            $operation = $this->operationFactory->create();
            return $operation->setOrderId($message->getOrderId())
                ->setIncrementId($message->getIncrementId())
                ->setValue($message->getValue())
                ->setStatus(OperationInterface::STATUS_PENDING);
        }
    }

    /**
     * Validate the message against the persisted order.
     *
     * @param OrderPlacedMessageInterface $message
     * @return OrderInterface
     * @throws LocalizedException
     */
    private function getValidatedOrder(OrderPlacedMessageInterface $message): OrderInterface
    {
        try {
            $order = $this->orderRepository->get($message->getOrderId());
        } catch (NoSuchEntityException) {
            throw new LocalizedException(__('Order "%1" does not exist.', $message->getOrderId()));
        }

        if ((string)$order->getIncrementId() !== $message->getIncrementId()) {
            throw new LocalizedException(__('Order increment ID does not match the message.'));
        }

        $stored = (string)$this->orderValueReader->get($order);
        if ($stored !== $message->getValue()) {
            throw new LocalizedException(
                __('Message value "%1" does not match the order value "%2".', $message->getValue(), $stored)
            );
        }

        return $order;
    }
}
