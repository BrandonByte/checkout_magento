<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model;

use Acme\CheckoutAdditionalData\Api\AdditionalDataManagementInterface;
use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Model\GuestAdditionalDataManagement;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(GuestAdditionalDataManagement::class)]
class GuestAdditionalDataManagementTest extends TestCase
{
    public function testResolvesMaskedIdAndDelegates(): void
    {
        $masked = $this->createMock(MaskedQuoteIdToQuoteIdInterface::class);
        $masked->expects(self::exactly(2))->method('execute')->with('masked')->willReturn(42);
        $dto = $this->createStub(AdditionalDataInterface::class);
        $management = $this->createMock(AdditionalDataManagementInterface::class);
        $management->expects(self::once())->method('get')->with(42)->willReturn($dto);
        $management->expects(self::once())->method('save')->with(42, 'reception')->willReturn($dto);

        $guest = new GuestAdditionalDataManagement($masked, $management);

        self::assertSame($dto, $guest->get('masked'));
        self::assertSame($dto, $guest->save('masked', 'reception'));
    }

    public function testUnknownMaskedIdIsNotFound(): void
    {
        $masked = $this->createStub(MaskedQuoteIdToQuoteIdInterface::class);
        $masked->method('execute')->willThrowException(new NoSuchEntityException(__('not found')));
        $management = $this->createMock(AdditionalDataManagementInterface::class);
        $management->expects(self::never())->method('get');

        $this->expectException(NoSuchEntityException::class);
        (new GuestAdditionalDataManagement($masked, $management))->get('nope');
    }
}
