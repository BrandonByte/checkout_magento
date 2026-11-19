<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Magento\Framework\Exception\InputException;

/**
 * Server-side validation of the checkout additional data value.
 *
 * Single source of truth for the rules used by checkout, REST, GraphQL and the queue consumer.
 */
class Validator
{
    public const MAX_LENGTH = 64;

    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * Normalize a raw value: trim and convert empty strings to null.
     *
     * @param string|null $value
     * @return string|null
     */
    public function normalize(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);
        return $value === '' ? null : $value;
    }

    /**
     * Validate a (normalized) value against the store configuration.
     *
     * @param string|null $value
     * @param int|string|null $storeId
     * @return void
     * @throws InputException
     */
    public function validate(?string $value, int|string|null $storeId = null): void
    {
        $value = $this->normalize($value);
        $fieldLabel = $this->config->getLabel($storeId) ?: (string)__('Additional information');

        if ($value === null) {
            if ($this->config->isRequired($storeId)) {
                throw new InputException(__('"%1" is a required field.', $fieldLabel));
            }
            return;
        }

        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw new InputException(
                __('"%1" must not exceed %2 characters.', $fieldLabel, self::MAX_LENGTH)
            );
        }

        $allowedValues = $this->config->getAllowedValues($storeId);
        if ($allowedValues && !array_key_exists($value, $allowedValues)) {
            throw new InputException(__('The value "%1" is not allowed for "%2".', $value, $fieldLabel));
        }
    }
}
