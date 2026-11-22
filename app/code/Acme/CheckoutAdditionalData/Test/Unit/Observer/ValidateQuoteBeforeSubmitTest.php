<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Observer;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Model\Config;
use Acme\CheckoutAdditionalData\Model\Validator;
use Acme\CheckoutAdditionalData\Observer\ValidateQuoteBeforeSubmit;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\InputException;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ValidateQuoteBeforeSubmit::class)]
class ValidateQuoteBeforeSubmitTest extends TestCase
{
    private function createObserver(?Quote $quote): Observer
    {
        return new Observer(['event' => new Event(['quote' => $quote])]);
    }

    private function createQuote(?string $value): Quote
    {
        $quote = $this->createStub(Quote::class);
        $quote->method('getStoreId')->willReturn(1);
        $quote->method('getData')->willReturnMap([[AdditionalDataInterface::ATTRIBUTE_CODE, null, $value]]);
        return $quote;
    }

    public function testSkipsValidationWhenFeatureDisabled(): void
    {
        $config = $this->createStub(Config::class);
        $config->method('isCheckoutEnabled')->willReturn(false);
        $validator = $this->createMock(Validator::class);
        $validator->expects(self::never())->method('validate');

        (new ValidateQuoteBeforeSubmit($config, $validator))->execute($this->createObserver($this->createQuote(null)));
    }

    public function testValidatesStoredValueAgainstQuoteStore(): void
    {
        $config = $this->createStub(Config::class);
        $config->method('isCheckoutEnabled')->willReturn(true);
        $validator = $this->createMock(Validator::class);
        $validator->expects(self::once())->method('validate')->with('reception', 1);

        (new ValidateQuoteBeforeSubmit($config, $validator))
            ->execute($this->createObserver($this->createQuote('reception')));
    }

    public function testValidationErrorStopsOrderPlacement(): void
    {
        $config = $this->createStub(Config::class);
        $config->method('isCheckoutEnabled')->willReturn(true);
        $validator = $this->createStub(Validator::class);
        $validator->method('validate')->willThrowException(new InputException(__('required')));

        $this->expectException(InputException::class);
        (new ValidateQuoteBeforeSubmit($config, $validator))->execute($this->createObserver($this->createQuote(null)));
    }
}
