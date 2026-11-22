<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Queue;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Api\Data\OperationInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\Data\OrderPlacedMessageInterface;
use Acme\CheckoutAdditionalData\Api\Data\OrderPlacedMessageInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\OperationRepositoryInterface;
use Acme\CheckoutAdditionalData\Model\Config;
use Acme\CheckoutAdditionalData\Model\OrderValueReader;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\MessageQueue\PublisherInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Psr\Log\LoggerInterface;

/**
 * Registers a "pending" operation for the order and publishes it to RabbitMQ.
 *
 * The operation row (UNIQUE order_id) is created before publishing, so the same order is never
 * enqueued twice and failures to publish are visible in the admin grid.
 */
class OrderPlacedPublisher
{
    public const TOPIC = 'acme.checkout_additional_data.order_placed';

    /**
     * @param Config $config
     * @param PublisherInterface $publisher
     * @param OperationRepositoryInterface $operationRepository
     * @param OperationInterfaceFactory $operationFactory
     * @param OrderPlacedMessageInterfaceFactory $messageFactory
     * @param OrderValueReader $orderValueReader
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Config $config,
        private readonly PublisherInterface $publisher,
        private readonly OperationRepositoryInterface $operationRepository,
        private readonly OperationInterfaceFactory $operationFactory,
        private readonly OrderPlacedMessageInterfaceFactory $messageFactory,
        private readonly OrderValueReader $orderValueReader,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Publish the order if the module is enabled and the order carries additional data.
     *
     * @param OrderInterface $order
     * @return bool True when a message was published
     */
    public function publish(OrderInterface $order): bool
    {
        $orderId = (int)$order->getEntityId();
        $value = $this->orderValueReader->get($order);
        if ($orderId <= 0 || $value === null || !$this->config->isEnabled($order->getStoreId())) {
            return false;
        }

        if ($this->operationExists($orderId)) {
            $this->logger->info('Order already registered, skipping publish.', ['order_id' => $orderId]);
            return false;
        }

        /** @var OperationInterface $operation */
        $operation = $this->operationFactory->create();
        $operation->setOrderId($orderId)
            ->setIncrementId((string)$order->getIncrementId())
            ->setValue($value)
            ->setStatus(OperationInterface::STATUS_PENDING);

        try {
            $this->operationRepository->save($operation);
        } catch (AlreadyExistsException) {
            // Concurrent publish for the same order: the other request owns it.
            return false;
        }

        /** @var OrderPlacedMessageInterface $message */
        $message = $this->messageFactory->create();
        $message->setOrderId($orderId)
            ->setIncrementId((string)$order->getIncrementId())
            ->setValue($value);

        try {
            $this->publisher->publish(self::TOPIC, $message);
        } catch (\Throwable $e) {
            $operation->setStatus(OperationInterface::STATUS_FAILED)
                ->setErrorMessage('Could not publish message: ' . $e->getMessage());
            $this->operationRepository->save($operation);
            $this->logger->error('Could not publish order placed message.', [
                'order_id' => $orderId,
                'exception' => $e,
            ]);

            return false;
        }

        $this->logger->info('Order placed message published.', [
            'order_id' => $orderId,
            'increment_id' => $order->getIncrementId(),
        ]);

        return true;
    }

    /**
     * Whether an operation already exists for the order.
     *
     * @param int $orderId
     * @return bool
     */
    private function operationExists(int $orderId): bool
    {
        try {
            $this->operationRepository->getByOrderId($orderId);
            return true;
        } catch (NoSuchEntityException) {
            return false;
        }
    }
}
