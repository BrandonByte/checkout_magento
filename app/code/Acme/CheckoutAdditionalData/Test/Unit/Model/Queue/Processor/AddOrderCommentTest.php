<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model\Queue\Processor;

use Acme\CheckoutAdditionalData\Model\AdditionalDataBuilder;
use Acme\CheckoutAdditionalData\Model\Data\AdditionalData;
use Acme\CheckoutAdditionalData\Model\Queue\Processor\AddOrderComment;
use Acme\CheckoutAdditionalData\Test\Unit\Double\InMemoryOperation;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderStatusHistoryInterface;
use Magento\Sales\Api\Data\OrderStatusHistoryInterfaceFactory;
use Magento\Sales\Api\OrderManagementInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AddOrderComment::class)]
class AddOrderCommentTest extends TestCase
{
    public function testAddsInternalCommentWithLabels(): void
    {
        $history = $this->createMock(OrderStatusHistoryInterface::class);
        foreach (['setParentId', 'setEntityName', 'setStatus', 'setIsCustomerNotified', 'setIsVisibleOnFront'] as $m) {
            $history->method($m)->willReturnSelf();
        }
        $history->expects(self::once())->method('setComment')
            ->with('Delivery instructions: Deliver to reception (processed asynchronously)')
            ->willReturnSelf();
        $history->expects(self::once())->method('setIsCustomerNotified')->with(0)->willReturnSelf();

        $historyFactory = $this->createStub(OrderStatusHistoryInterfaceFactory::class);
        $historyFactory->method('create')->willReturn($history);

        $builder = $this->createStub(AdditionalDataBuilder::class);
        $builder->method('build')->willReturn(
            (new AdditionalData())->setFieldLabel('Delivery instructions')->setValueLabel('Deliver to reception')
        );

        $order = $this->createStub(OrderInterface::class);
        $order->method('getEntityId')->willReturn(5);
        $order->method('getStatus')->willReturn('pending');

        $orderManagement = $this->createMock(OrderManagementInterface::class);
        $orderManagement->expects(self::once())->method('addComment')->with(5, $history)->willReturn(true);

        (new AddOrderComment($orderManagement, $historyFactory, $builder))
            ->execute($order, new InMemoryOperation(['value' => 'reception']));
    }
}
