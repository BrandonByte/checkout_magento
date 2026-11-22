<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Integration\Model\Queue;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Api\OperationRepositoryInterface;
use Acme\CheckoutAdditionalData\Model\Queue\Consumer;
use Acme\CheckoutAdditionalData\Model\Queue\OrderPlacedMessage;
use Acme\CheckoutAdditionalData\Test\Fixture\SetCheckoutAdditionalData;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod;
use Magento\Checkout\Test\Fixture\SetGuestEmail;
use Magento\Checkout\Test\Fixture\SetPaymentMethod;
use Magento\Checkout\Test\Fixture\SetShippingAddress;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Place order → operation registered → consumer processes it exactly once.
 */
class OrderProcessingTest extends TestCase
{
    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmail::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetCheckoutAdditionalData::class, ['cart_id' => '$cart.id$', 'value' => 'reception']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
    ]
    public function testOrderIsRegisteredAndProcessedOnlyOnce(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $order = DataFixtureStorageManager::getStorage()->get('order');
        $orderId = (int)$order->getId();
        $repository = $objectManager->get(OperationRepositoryInterface::class);

        // checkout_submit_all_after → publisher registered the operation.
        $operation = $repository->getByOrderId($orderId);
        self::assertSame(OperationInterface::STATUS_PENDING, $operation->getStatus());
        self::assertSame('reception', $operation->getValue());

        $message = (new OrderPlacedMessage())
            ->setOrderId($orderId)
            ->setIncrementId((string)$order->getIncrementId())
            ->setValue('reception');
        $consumer = $objectManager->get(Consumer::class);

        $consumer->process($message);
        $consumer->process($message); // duplicate delivery must be a no-op

        $operation = $objectManager->create(OperationRepositoryInterface::class)->getByOrderId($orderId);
        self::assertSame(OperationInterface::STATUS_COMPLETE, $operation->getStatus());
        self::assertSame(1, $operation->getAttempts());
        self::assertNotNull($operation->getProcessedAt());
        self::assertSame(1, $this->countAsyncComments($orderId));
    }

    #[
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmail::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetCheckoutAdditionalData::class, ['cart_id' => '$cart.id$', 'value' => 'reception']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
    ]
    public function testTamperedMessageIsRejectedAndRecorded(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $order = DataFixtureStorageManager::getStorage()->get('order');
        $orderId = (int)$order->getId();

        $objectManager->get(Consumer::class)->process(
            (new OrderPlacedMessage())
                ->setOrderId($orderId)
                ->setIncrementId((string)$order->getIncrementId())
                ->setValue('front_door')
        );

        $operation = $objectManager->create(OperationRepositoryInterface::class)->getByOrderId($orderId);
        self::assertSame(OperationInterface::STATUS_FAILED, $operation->getStatus());
        self::assertStringContainsString('does not match the order value "reception"', $operation->getErrorMessage());
        self::assertSame(0, $this->countAsyncComments($orderId));
    }

    private function countAsyncComments(int $orderId): int
    {
        /** @var Order $order */
        $order = Bootstrap::getObjectManager()->create(OrderRepositoryInterface::class)->get($orderId);
        $count = 0;
        foreach ($order->getStatusHistoryCollection() as $history) {
            if (str_contains((string)$history->getComment(), 'processed asynchronously')) {
                $count++;
            }
        }
        return $count;
    }
}
