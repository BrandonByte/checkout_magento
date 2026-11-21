<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Observer;

use Acme\CheckoutAdditionalData\Model\Queue\OrderPlacedPublisher;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Psr\Log\LoggerInterface;

/**
 * "checkout_submit_all_after": enqueue the placed order(s) for asynchronous processing.
 *
 * Never breaks the checkout: the order is already placed at this point.
 */
class PublishOrderPlaced implements ObserverInterface
{
    /**
     * @param OrderPlacedPublisher $publisher
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly OrderPlacedPublisher $publisher,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $orders = $event->getData('orders') ?: [$event->getData('order')];

        foreach ($orders as $order) {
            if (!$order instanceof OrderInterface) {
                continue;
            }
            try {
                $this->publisher->publish($order);
            } catch (\Throwable $e) {
                $this->logger->error('Unexpected error publishing order.', [
                    'order_id' => $order->getEntityId(),
                    'exception' => $e,
                ]);
            }
        }
    }
}
