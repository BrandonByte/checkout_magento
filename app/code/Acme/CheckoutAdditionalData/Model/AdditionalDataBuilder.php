<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\Data\OptionInterface;
use Acme\CheckoutAdditionalData\Api\Data\OptionInterfaceFactory;

/**
 * Builds the AdditionalData DTO (stored value + store configuration).
 *
 * Shared by REST, GraphQL and the checkout config provider so every channel exposes the same shape.
 */
class AdditionalDataBuilder
{
    /**
     * @param Config $config
     * @param AdditionalDataInterfaceFactory $additionalDataFactory
     * @param OptionInterfaceFactory $optionFactory
     */
    public function __construct(
        private readonly Config $config,
        private readonly AdditionalDataInterfaceFactory $additionalDataFactory,
        private readonly OptionInterfaceFactory $optionFactory
    ) {
    }

    /**
     * Build the DTO for a stored value in the given store.
     *
     * @param string|null $value
     * @param int|string|null $storeId
     * @return AdditionalDataInterface
     */
    public function build(?string $value, int|string|null $storeId): AdditionalDataInterface
    {
        $allowedValues = $this->config->getAllowedValues($storeId);
        $value = $value === null || $value === '' ? null : $value;

        $options = [];
        foreach ($allowedValues as $code => $label) {
            /** @var OptionInterface $option */
            $option = $this->optionFactory->create();
            $options[] = $option->setValue((string)$code)->setLabel($label);
        }

        /** @var AdditionalDataInterface $data */
        $data = $this->additionalDataFactory->create();

        return $data->setValue($value)
            ->setValueLabel($value !== null ? ($allowedValues[$value] ?? $value) : null)
            ->setIsEnabled($this->config->isCheckoutEnabled($storeId))
            ->setIsRequired($this->config->isRequired($storeId))
            ->setFieldLabel($this->config->getLabel($storeId))
            ->setHelpMessage($this->config->getHelpMessage($storeId))
            ->setOptions($options);
    }
}
