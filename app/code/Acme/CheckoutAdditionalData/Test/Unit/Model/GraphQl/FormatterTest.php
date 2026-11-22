<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model\GraphQl;

use Acme\CheckoutAdditionalData\Model\Data\AdditionalData;
use Acme\CheckoutAdditionalData\Model\Data\Option;
use Acme\CheckoutAdditionalData\Model\GraphQl\Formatter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Formatter::class)]
class FormatterTest extends TestCase
{
    public function testFormatsDtoToGraphQlShape(): void
    {
        $dto = (new AdditionalData())
            ->setValue('reception')
            ->setValueLabel('Reception')
            ->setIsEnabled(true)
            ->setIsRequired(false)
            ->setFieldLabel('Delivery')
            ->setHelpMessage('Help')
            ->setOptions([(new Option())->setValue('reception')->setLabel('Reception')]);

        self::assertSame([
            'value' => 'reception',
            'value_label' => 'Reception',
            'is_enabled' => true,
            'is_required' => false,
            'label' => 'Delivery',
            'help_message' => 'Help',
            'options' => [['value' => 'reception', 'label' => 'Reception']],
        ], (new Formatter())->format($dto));
    }
}
