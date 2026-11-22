<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Observer;

use Acme\CheckoutAdditionalData\Model\Queue\OrderPlacedPublisher;
use Acme\CheckoutAdditionalData\Observer\PublishOrderPlaced;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Sales\Api\Data\OrderInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(PublishOrderPlaced::class)]
class PublishOrderPlacedTest extends TestCase
{
    public function testPublishesSingleOrder(): void
    {
        $order = $this->createStub(OrderInterface::class);
        $publisher = $this->createMock(OrderPlacedPublisher::class);
        $publisher->expects(self::once())->method('publish')->with($order)->willReturn(true);

        (new PublishOrderPlaced($publisher, $this->createStub(LoggerInterface::class)))
            ->execute(new Observer(['event' => new Event(['order' => $order])]));
    }

    public function testPublishesEveryOrderOfMultishipping(): void
    {
        $publisher = $this->createMock(OrderPlacedPublisher::class);
        $publisher->expects(self::exactly(2))->method('publish')->willReturn(true);

        (new PublishOrderPlaced($publisher, $this->createStub(LoggerInterface::class)))->execute(new Observer([
            'event' => new Event(['orders' => [
                $this->createStub(OrderInterface::class),
                $this->createStub(OrderInterface::class),
            ]]),
        ]));
    }

    public function testUnexpectedErrorNeverBreaksCheckout(): void
    {
        $publisher = $this->createStub(OrderPlacedPublisher::class);
        $publisher->method('publish')->willThrowException(new \RuntimeException('boom'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');

        (new PublishOrderPlaced($publisher, $logger))->execute(new Observer([
            'event' => new Event(['order' => $this->createStub(OrderInterface::class)]),
        ]));
    }
}
