<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\GraphQl;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Api\Data\OptionInterface;

/**
 * Maps the AdditionalData DTO to the CheckoutAdditionalData GraphQL type.
 */
class Formatter
{
    /**
     * Format the DTO as the GraphQL output array.
     *
     * @param AdditionalDataInterface $data
     * @return array<string, mixed>
     */
    public function format(AdditionalDataInterface $data): array
    {
        return [
            'value' => $data->getValue(),
            'value_label' => $data->getValueLabel(),
            'is_enabled' => $data->getIsEnabled(),
            'is_required' => $data->getIsRequired(),
            'label' => $data->getFieldLabel(),
            'help_message' => $data->getHelpMessage(),
            'options' => array_map(
                static fn (OptionInterface $option): array => [
                    'value' => $option->getValue(),
                    'label' => $option->getLabel(),
                ],
                $data->getOptions()
            ),
        ];
    }
}
