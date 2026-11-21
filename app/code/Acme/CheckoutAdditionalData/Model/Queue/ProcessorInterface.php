<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Queue;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Business processing executed by the consumer. Replace the preference (or decorate it) to plug in
 * integrations such as an ERP/WMS call.
 */
interface ProcessorInterface
{
    /**
     * Execute the processing for an order.
     *
     * @param OrderInterface $order
     * @param OperationInterface $operation
     * @return void
     * @throws \Exception
     */
    public function execute(OrderInterface $order, OperationInterface $operation): void;
}
