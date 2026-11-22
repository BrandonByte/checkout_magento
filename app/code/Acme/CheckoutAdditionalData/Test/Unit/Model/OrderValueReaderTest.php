<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Model\OrderValueReader;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OrderValueReader::class)]
class OrderValueReaderTest extends TestCase
{
    public function testReadsColumnValue(): void
    {
        $order = $this->createStub(Order::class);
        $order->method('getData')->willReturnMap([[AdditionalDataInterface::ATTRIBUTE_CODE, null, 'reception']]);

        self::assertSame('reception', (new OrderValueReader())->get($order));
    }

    public function testEmptyColumnWithoutExtensionAttributesIsNull(): void
    {
        $order = $this->createStub(Order::class);
        $order->method('getData')->willReturn('');
        $order->method('getExtensionAttributes')->willReturn(null);

        self::assertNull((new OrderValueReader())->get($order));
    }
}
