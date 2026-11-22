<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Integration\GraphQl;

use Laminas\Http\Headers;
use Magento\Framework\App\Request\Http;
use Magento\Framework\GraphQl\Query\Fields;
use Magento\Framework\GraphQl\Schema\Type\TypeRegistry;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\GraphQl\Controller\GraphQl;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\Quote\Test\Fixture\QuoteIdMask as QuoteIdMaskFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * GraphQL API (query + mutation) dispatched through the real GraphQL controller.
 */
#[AppArea('graphql')]
class CheckoutAdditionalDataTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    /**
     * @param string $query
     * @return array<string, mixed>
     */
    private function graphQl(string $query): array
    {
        // Magento builds Query/Mutation types with only the fields used by the current request and keeps
        // them in shared services. Between real requests they are reset (ResetAfterRequestInterface);
        // here all requests share one process, so the same reset is applied explicitly.
        foreach ([TypeRegistry::class, Fields::class] as $service) {
            $instance = $this->objectManager->get($service);
            if ($instance instanceof ResetAfterRequestInterface) {
                $instance->_resetState();
            }
        }

        // The shared request is used because GraphQL request validators read it (mutations require POST).
        $request = $this->objectManager->get(Http::class);
        $request->setPathInfo('/graphql');
        $request->setMethod('POST');
        $request->setContent(json_encode(['query' => $query]));
        $request->setHeaders($this->objectManager->create(Headers::class)->addHeaders([
            'Content-Type' => 'application/json',
        ]));

        $response = $this->objectManager->create(GraphQl::class)->dispatch($request);

        return $this->objectManager->get(SerializerInterface::class)->unserialize($response->getContent());
    }

    private function getMaskedCartId(): string
    {
        return (string)DataFixtureStorageManager::getStorage()->get('mask')->getMaskedId();
    }

    #[
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(QuoteIdMaskFixture::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testQueryReturnsConfigurationAndEmptyValue(): void
    {
        $result = $this->graphQl(sprintf(
            '{ checkoutAdditionalData(cart_id: "%s") { value is_enabled is_required label options { value label } } }',
            $this->getMaskedCartId()
        ));

        self::assertArrayNotHasKey('errors', $result, (string)json_encode($result));
        $data = $result['data']['checkoutAdditionalData'];
        self::assertNull($data['value']);
        self::assertTrue($data['is_enabled']);
        self::assertFalse($data['is_required']);
        self::assertSame('Delivery instructions', $data['label']);
        self::assertContains(['value' => 'reception', 'label' => 'Deliver to reception / concierge'], $data['options']);
    }

    #[
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(QuoteIdMaskFixture::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testMutationStoresValueVisibleOnCart(): void
    {
        $maskedId = $this->getMaskedCartId();

        $result = $this->graphQl(sprintf(
            'mutation { updateCheckoutAdditionalData(input: {cart_id: "%s", value: "front_door"}) '
            . '{ success value checkout_additional_data { value_label } } }',
            $maskedId
        ));
        self::assertArrayNotHasKey('errors', $result, (string)json_encode($result));
        self::assertTrue($result['data']['updateCheckoutAdditionalData']['success']);
        self::assertSame('front_door', $result['data']['updateCheckoutAdditionalData']['value']);

        $cart = $this->graphQl(sprintf('{ cart(cart_id: "%s") { checkout_additional_data { value } } }', $maskedId));
        self::assertSame('front_door', $cart['data']['cart']['checkout_additional_data']['value']);
    }

    #[
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(QuoteIdMaskFixture::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testMutationRejectsInvalidValue(): void
    {
        $result = $this->graphQl(sprintf(
            'mutation { updateCheckoutAdditionalData(input: {cart_id: "%s", value: "hack"}) { success } }',
            $this->getMaskedCartId()
        ));

        self::assertSame(
            'The value "hack" is not allowed for "Delivery instructions".',
            $result['errors'][0]['message']
        );
        self::assertSame('graphql-input', $result['errors'][0]['extensions']['category']);
    }

    public function testUnknownCartReturnsNoSuchEntity(): void
    {
        $result = $this->graphQl('{ checkoutAdditionalData(cart_id: "does-not-exist") { value } }');

        self::assertSame('graphql-no-such-entity', $result['errors'][0]['extensions']['category']);
    }
}
