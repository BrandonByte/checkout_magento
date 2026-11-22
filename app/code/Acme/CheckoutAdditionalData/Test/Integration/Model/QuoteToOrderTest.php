<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Integration\Model;

use Acme\CheckoutAdditionalData\Api\AdditionalDataManagementInterface;
use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Test\Fixture\SetCheckoutAdditionalData;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\PlaceOrder as PlaceOrderFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod;
use Magento\Checkout\Test\Fixture\SetGuestEmail;
use Magento\Checkout\Test\Fixture\SetPaymentMethod;
use Magento\Checkout\Test\Fixture\SetShippingAddress;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Persistence of the additional data on the quote and its conversion to the order.
 */
class QuoteToOrderTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var DataFixtureStorage
     */
    private DataFixtureStorage $fixtures;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->fixtures = DataFixtureStorageManager::getStorage();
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
    public function testValueIsCopiedFromQuoteToOrderAndExposedByRepository(): void
    {
        $orderId = (int)$this->fixtures->get('order')->getId();
        $orderRepository = $this->objectManager->create(OrderRepositoryInterface::class);

        $order = $orderRepository->get($orderId);
        self::assertSame('reception', $order->getData(AdditionalDataInterface::ATTRIBUTE_CODE));
        self::assertSame('reception', $order->getExtensionAttributes()->getAcmeAdditionalData());

        $criteria = $this->objectManager->create(SearchCriteriaBuilder::class)
            ->addFilter('entity_id', $orderId)
            ->create();
        $items = $orderRepository->getList($criteria)->getItems();
        self::assertSame('reception', reset($items)->getExtensionAttributes()->getAcmeAdditionalData());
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
        DataFixture(PlaceOrderFixture::class, ['cart_id' => '$cart.id$'], 'order'),
    ]
    public function testOptionalValueCanBeOmitted(): void
    {
        $order = $this->objectManager->create(OrderRepositoryInterface::class)
            ->get((int)$this->fixtures->get('order')->getId());

        self::assertNull($order->getData(AdditionalDataInterface::ATTRIBUTE_CODE));
        self::assertNull($order->getExtensionAttributes()->getAcmeAdditionalData());
    }

    #[
        Config('acme_checkout_additional_data/checkout/is_required', '1', 'store', 'default'),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetGuestEmail::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethod::class, ['cart_id' => '$cart.id$']),
    ]
    public function testRequiredValueIsEnforcedServerSideOnPlaceOrder(): void
    {
        $cartId = (int)$this->fixtures->get('cart')->getId();

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('"Delivery instructions" is a required field.');
        $this->objectManager->get(CartManagementInterface::class)->placeOrder($cartId);
    }

    #[DataFixture(GuestCartFixture::class, as: 'cart')]
    public function testServiceRejectsUnknownValueAndKeepsQuoteUnchanged(): void
    {
        $cartId = (int)$this->fixtures->get('cart')->getId();
        $management = $this->objectManager->get(AdditionalDataManagementInterface::class);

        try {
            $management->save($cartId, 'not_an_option');
            self::fail('InputException expected');
        } catch (InputException $e) {
            self::assertStringContainsString('is not allowed', $e->getMessage());
        }

        $quote = $this->objectManager->create(CartRepositoryInterface::class)->get($cartId);
        self::assertNull($quote->getData(AdditionalDataInterface::ATTRIBUTE_CODE));
        self::assertNull($management->get($cartId)->getValue());
    }

    #[DataFixture(GuestCartFixture::class, as: 'cart')]
    public function testServicePersistsValueOnQuote(): void
    {
        $cartId = (int)$this->fixtures->get('cart')->getId();
        $result = $this->objectManager->get(AdditionalDataManagementInterface::class)->save($cartId, ' call_before ');

        self::assertSame('call_before', $result->getValue());
        self::assertSame('Call me before delivery', $result->getValueLabel());
        $quote = $this->objectManager->create(CartRepositoryInterface::class)->get($cartId);
        self::assertSame('call_before', $quote->getData(AdditionalDataInterface::ATTRIBUTE_CODE));
    }

    #[
        Config('acme_checkout_additional_data/general/enabled', '0', 'store', 'default'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
    ]
    public function testServiceRejectsWritesWhenModuleDisabled(): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('not available');
        $this->objectManager->get(AdditionalDataManagementInterface::class)
            ->save((int)$this->fixtures->get('cart')->getId(), 'reception');
    }
}
