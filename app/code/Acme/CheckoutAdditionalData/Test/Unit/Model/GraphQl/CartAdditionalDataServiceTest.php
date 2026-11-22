<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model\GraphQl;

use Acme\CheckoutAdditionalData\Api\AdditionalDataManagementInterface;
use Acme\CheckoutAdditionalData\Model\Data\AdditionalData;
use Acme\CheckoutAdditionalData\Model\GraphQl\CartAdditionalDataService;
use Acme\CheckoutAdditionalData\Model\GraphQl\Formatter;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\Quote\Model\Quote;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[CoversClass(CartAdditionalDataService::class)]
#[AllowMockObjectsWithoutExpectations]
class CartAdditionalDataServiceTest extends TestCase
{
    /**
     * @var GetCartForUser&MockObject
     */
    private GetCartForUser $getCartForUser;

    /**
     * @var AdditionalDataManagementInterface&Stub
     */
    private AdditionalDataManagementInterface $management;

    protected function setUp(): void
    {
        $this->getCartForUser = $this->createMock(GetCartForUser::class);
        $this->management = $this->createStub(AdditionalDataManagementInterface::class);
    }

    private function createService(): CartAdditionalDataService
    {
        return new CartAdditionalDataService($this->getCartForUser, $this->management, new Formatter());
    }

    private function givenCart(int $id): void
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn($id);
        $this->getCartForUser->method('execute')->willReturn($quote);
    }

    public function testEmptyCartIdIsRejectedBeforeLoadingTheCart(): void
    {
        $this->getCartForUser->expects(self::never())->method('execute');

        $this->expectException(GraphQlInputException::class);
        $this->expectExceptionMessage('Required parameter "cart_id" is missing.');
        $this->createService()->get('  ', null, 1);
    }

    public function testCartOwnershipIsValidatedWithCustomerAndStore(): void
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getId')->willReturn(7);
        $this->getCartForUser->expects(self::once())->method('execute')->with('masked', 5, 2)->willReturn($quote);
        $this->management->method('get')->willReturn((new AdditionalData())->setValue('reception'));

        self::assertSame('reception', $this->createService()->get('masked', 5, 2)['value']);
    }

    public function testAuthorizationErrorFromCartResolutionIsPropagated(): void
    {
        $this->getCartForUser->method('execute')->willThrowException(
            new GraphQlAuthorizationException(__('The current user cannot perform operations on cart'))
        );

        $this->expectException(GraphQlAuthorizationException::class);
        $this->createService()->get('someone-else', null, 1);
    }

    public function testUpdateReturnsSuccessPayload(): void
    {
        $this->givenCart(7);
        $this->management->method('save')->willReturn((new AdditionalData())->setValue('reception'));

        $result = $this->createService()->update('masked', 'reception', null, 1);

        self::assertTrue($result['success']);
        self::assertSame('reception', $result['value']);
        self::assertSame('reception', $result['checkout_additional_data']['value']);
    }

    public function testValidationErrorBecomesGraphQlInputException(): void
    {
        $this->givenCart(7);
        $this->management->method('save')->willThrowException(
            new InputException(__('The value "%1" is not allowed for "%2".', 'hack', 'Delivery'))
        );

        $this->expectException(GraphQlInputException::class);
        $this->expectExceptionMessage('The value "hack" is not allowed for "Delivery".');
        $this->createService()->update('masked', 'hack', null, 1);
    }

    public function testDisabledFeatureBecomesGraphQlInputException(): void
    {
        $this->givenCart(7);
        $this->management->method('save')->willThrowException(new LocalizedException(__('not available')));

        $this->expectException(GraphQlInputException::class);
        $this->createService()->update('masked', 'reception', null, 1);
    }

    public function testMissingCartBecomesGraphQlNoSuchEntityException(): void
    {
        $this->givenCart(7);
        $this->management->method('get')->willThrowException(new NoSuchEntityException(__('gone')));

        $this->expectException(GraphQlNoSuchEntityException::class);
        $this->createService()->get('masked', null, 1);
    }
}
