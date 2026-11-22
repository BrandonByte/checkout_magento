<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Model\AdditionalDataBuilder;
use Acme\CheckoutAdditionalData\Model\AdditionalDataManagement;
use Acme\CheckoutAdditionalData\Model\Config;
use Acme\CheckoutAdditionalData\Model\Validator;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[CoversClass(AdditionalDataManagement::class)]
class AdditionalDataManagementTest extends TestCase
{
    /**
     * @var CartRepositoryInterface&MockObject
     */
    private CartRepositoryInterface $cartRepository;

    /**
     * @var Config&Stub
     */
    private Config $config;

    /**
     * @var Validator&Stub
     */
    private Validator $validator;

    /**
     * @var AdditionalDataBuilder&Stub
     */
    private AdditionalDataBuilder $builder;

    /**
     * @var Quote&Stub
     */
    private Quote $quote;

    /**
     * Backing store of the stubbed quote data.
     *
     * @var DataObject
     */
    private DataObject $quoteData;

    protected function setUp(): void
    {
        $this->cartRepository = $this->createMock(CartRepositoryInterface::class);
        $this->config = $this->createStub(Config::class);
        $this->validator = $this->createStub(Validator::class);
        $this->validator->method('normalize')->willReturnCallback(
            static fn (?string $v): ?string => trim((string)$v) === '' ? null : trim((string)$v)
        );
        $this->builder = $this->createStub(AdditionalDataBuilder::class);
        $this->builder->method('build')->willReturnCallback(function (?string $value): AdditionalDataInterface {
            $dto = $this->createStub(AdditionalDataInterface::class);
            $dto->method('getValue')->willReturn($value);
            return $dto;
        });

        $this->quoteData = new DataObject();
        $this->quote = $this->createStub(Quote::class);
        $this->quote->method('getStoreId')->willReturn(1);
        $this->quote->method('getData')->willReturnCallback(fn ($key = '') => $this->quoteData->getData((string)$key));
        $this->quote->method('setData')->willReturnCallback(function ($key, $value = null) {
            $this->quoteData->setData((string)$key, $value);
            return $this->quote;
        });
    }

    private function createManagement(): AdditionalDataManagement
    {
        return new AdditionalDataManagement($this->cartRepository, $this->config, $this->validator, $this->builder);
    }

    public function testGetReturnsStoredValue(): void
    {
        $this->quoteData->setData(AdditionalDataInterface::ATTRIBUTE_CODE, 'reception');
        $this->cartRepository->expects(self::once())->method('getActive')->with(10)->willReturn($this->quote);

        self::assertSame('reception', $this->createManagement()->get(10)->getValue());
    }

    public function testSaveFailsWhenFeatureDisabled(): void
    {
        $this->config->method('isCheckoutEnabled')->willReturn(false);
        $this->cartRepository->method('getActive')->willReturn($this->quote);
        $this->cartRepository->expects(self::never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->createManagement()->save(10, 'reception');
    }

    public function testSavePropagatesValidationErrorAndDoesNotPersist(): void
    {
        $this->config->method('isCheckoutEnabled')->willReturn(true);
        $this->validator->method('validate')->willThrowException(new InputException(__('invalid')));
        $this->cartRepository->method('getActive')->willReturn($this->quote);
        $this->cartRepository->expects(self::never())->method('save');

        $this->expectException(InputException::class);
        $this->createManagement()->save(10, 'hack');
    }

    public function testSavePersistsNormalizedValue(): void
    {
        $this->config->method('isCheckoutEnabled')->willReturn(true);
        $this->cartRepository->method('getActive')->willReturn($this->quote);
        $this->cartRepository->expects(self::once())->method('save')->with($this->quote);

        $result = $this->createManagement()->save(10, '  reception ');

        self::assertSame('reception', $this->quoteData->getData(AdditionalDataInterface::ATTRIBUTE_CODE));
        self::assertSame('reception', $result->getValue());
    }

    public function testSaveSkipsPersistenceWhenValueUnchanged(): void
    {
        $this->quoteData->setData(AdditionalDataInterface::ATTRIBUTE_CODE, 'reception');
        $this->config->method('isCheckoutEnabled')->willReturn(true);
        $this->cartRepository->method('getActive')->willReturn($this->quote);
        $this->cartRepository->expects(self::never())->method('save');

        self::assertSame('reception', $this->createManagement()->save(10, 'reception')->getValue());
    }

    public function testEmptyValueClearsStoredValue(): void
    {
        $this->quoteData->setData(AdditionalDataInterface::ATTRIBUTE_CODE, 'reception');
        $this->config->method('isCheckoutEnabled')->willReturn(true);
        $this->cartRepository->method('getActive')->willReturn($this->quote);
        $this->cartRepository->expects(self::once())->method('save');

        self::assertNull($this->createManagement()->save(10, ' ')->getValue());
        self::assertNull($this->quoteData->getData(AdditionalDataInterface::ATTRIBUTE_CODE));
    }
}
