<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Integration\Model;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Api\Data\OperationInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\OperationRepositoryInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod;
use Magento\Checkout\Test\Fixture\SetGuestEmail;
use Magento\Checkout\Test\Fixture\SetPaymentMethod;
use Magento\Checkout\Test\Fixture\SetShippingAddress;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * CRUD, search and uniqueness of the operation repository against the real database.
 */
class OperationRepositoryTest extends TestCase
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
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
    ]
    public function testCrudAndSearch(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $order = DataFixtureStorageManager::getStorage()->get('order');
        $orderId = (int)$order->getId();
        $repository = $objectManager->get(OperationRepositoryInterface::class);
        $factory = $objectManager->get(OperationInterfaceFactory::class);

        $operation = $factory->create()
            ->setOrderId($orderId)
            ->setIncrementId((string)$order->getIncrementId())
            ->setValue('reception')
            ->setStatus(OperationInterface::STATUS_FAILED)
            ->setErrorMessage('boom');
        $repository->save($operation);
        $operationId = (int)$operation->getOperationId();
        self::assertGreaterThan(0, $operationId);

        $loaded = $repository->getById($operationId);
        self::assertSame($orderId, $loaded->getOrderId());
        self::assertSame('boom', $loaded->getErrorMessage());
        self::assertNotNull($loaded->getCreatedAt());
        self::assertSame($operationId, $repository->getByOrderId($orderId)->getOperationId());

        $criteria = $objectManager->create(SearchCriteriaBuilder::class)
            ->addFilter(OperationInterface::STATUS, OperationInterface::STATUS_FAILED)
            ->addFilter(OperationInterface::ORDER_ID, $orderId)
            ->create();
        $result = $repository->getList($criteria);
        self::assertSame(1, $result->getTotalCount());

        self::assertTrue($repository->delete($loaded));
        $this->expectException(NoSuchEntityException::class);
        $repository->getById($operationId);
    }

    #[
        // The duplicate-key rollback must not run inside the test's isolation transaction.
        DbIsolation(false),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmail::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
    ]
    public function testSecondOperationForSameOrderIsRejected(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $orderId = (int)DataFixtureStorageManager::getStorage()->get('order')->getId();
        $repository = $objectManager->get(OperationRepositoryInterface::class);
        $factory = $objectManager->get(OperationInterfaceFactory::class);

        // Removed together with the order by the ON DELETE CASCADE foreign key when fixtures revert.
        $repository->save($factory->create()->setOrderId($orderId)->setValue('reception'));

        $this->expectException(AlreadyExistsException::class);
        $repository->save($factory->create()->setOrderId($orderId)->setValue('front_door'));
    }
}
