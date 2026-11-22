<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\Data\OptionInterfaceFactory;
use Acme\CheckoutAdditionalData\Model\AdditionalDataBuilder;
use Acme\CheckoutAdditionalData\Model\Config;
use Acme\CheckoutAdditionalData\Model\Data\AdditionalData;
use Acme\CheckoutAdditionalData\Model\Data\Option;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AdditionalDataBuilder::class)]
class AdditionalDataBuilderTest extends TestCase
{
    private function createBuilder(): AdditionalDataBuilder
    {
        $config = $this->createStub(Config::class);
        $config->method('getAllowedValues')->willReturn(['front_door' => 'Front door', 'reception' => 'Reception']);
        $config->method('isCheckoutEnabled')->willReturn(true);
        $config->method('isRequired')->willReturn(true);
        $config->method('getLabel')->willReturn('Delivery');
        $config->method('getHelpMessage')->willReturn('Help');

        $dataFactory = $this->createStub(AdditionalDataInterfaceFactory::class);
        $dataFactory->method('create')->willReturnCallback(static fn () => new AdditionalData());
        $optionFactory = $this->createStub(OptionInterfaceFactory::class);
        $optionFactory->method('create')->willReturnCallback(static fn () => new Option());

        return new AdditionalDataBuilder($config, $dataFactory, $optionFactory);
    }

    public function testBuildsDtoWithConfigurationAndLabel(): void
    {
        $data = $this->createBuilder()->build('reception', 1);

        self::assertSame('reception', $data->getValue());
        self::assertSame('Reception', $data->getValueLabel());
        self::assertTrue($data->getIsEnabled());
        self::assertTrue($data->getIsRequired());
        self::assertSame('Delivery', $data->getFieldLabel());
        self::assertSame('Help', $data->getHelpMessage());
        self::assertCount(2, $data->getOptions());
        self::assertSame('front_door', $data->getOptions()[0]->getValue());
        self::assertSame('Front door', $data->getOptions()[0]->getLabel());
    }

    public function testEmptyValueBecomesNull(): void
    {
        $data = $this->createBuilder()->build('', 1);

        self::assertNull($data->getValue());
        self::assertNull($data->getValueLabel());
    }

    public function testUnknownValueFallsBackToCodeAsLabel(): void
    {
        self::assertSame('removed_option', $this->createBuilder()->build('removed_option', 1)->getValueLabel());
    }
}
