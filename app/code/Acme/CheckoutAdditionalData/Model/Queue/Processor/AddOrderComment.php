<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Queue\Processor;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Model\AdditionalDataBuilder;
use Acme\CheckoutAdditionalData\Model\Queue\ProcessorInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderStatusHistoryInterfaceFactory;
use Magento\Sales\Api\OrderManagementInterface;

/**
 * Default processing: adds an (internal) order history comment with the customer's selection so
 * fulfilment staff can see it in the order timeline.
 */
class AddOrderComment implements ProcessorInterface
{
    /**
     * @param OrderManagementInterface $orderManagement
     * @param OrderStatusHistoryInterfaceFactory $historyFactory
     * @param AdditionalDataBuilder $builder
     */
    public function __construct(
        private readonly OrderManagementInterface $orderManagement,
        private readonly OrderStatusHistoryInterfaceFactory $historyFactory,
        private readonly AdditionalDataBuilder $builder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(OrderInterface $order, OperationInterface $operation): void
    {
        $data = $this->builder->build($operation->getValue(), $order->getStoreId());

        $history = $this->historyFactory->create();
        $history->setParentId((int)$order->getEntityId())
            ->setComment((string)__(
                '%1: %2 (processed asynchronously)',
                $data->getFieldLabel() ?: __('Additional Information'),
                $data->getValueLabel()
            ))
            ->setEntityName('order')
            ->setStatus($order->getStatus())
            ->setIsCustomerNotified(0)
            ->setIsVisibleOnFront(0);

        $this->orderManagement->addComment((int)$order->getEntityId(), $history);
    }
}
