<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Acme\CheckoutAdditionalData\Block\Adminhtml\Form\Field\AllowedValues as AllowedValuesField;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Typed access to the module configuration (Stores > Configuration > Acme > Checkout Additional Data).
 *
 * Values come from ScopeConfig, which is already backed by the "config" cache type, so no extra
 * persistent cache is needed here. Parsed allowed values are memoized per store for the request.
 */
class Config
{
    public const XML_PATH_ENABLED = 'acme_checkout_additional_data/general/enabled';
    public const XML_PATH_CHECKOUT_ENABLED = 'acme_checkout_additional_data/checkout/enabled';
    public const XML_PATH_IS_REQUIRED = 'acme_checkout_additional_data/checkout/is_required';
    public const XML_PATH_LABEL = 'acme_checkout_additional_data/checkout/label';
    public const XML_PATH_HELP_MESSAGE = 'acme_checkout_additional_data/checkout/help_message';
    public const XML_PATH_ALLOWED_VALUES = 'acme_checkout_additional_data/checkout/allowed_values';

    /**
     * @var array<string, array<string, string>>
     */
    private array $allowedValuesCache = [];

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param SerializerInterface $serializer
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * Module master switch.
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function isEnabled(int|string|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Whether the field must be shown and processed in checkout (requires the master switch).
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function isCheckoutEnabled(int|string|null $storeId = null): bool
    {
        return $this->isEnabled($storeId)
            && $this->scopeConfig->isSetFlag(self::XML_PATH_CHECKOUT_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Whether the customer must provide a value.
     *
     * @param int|string|null $storeId
     * @return bool
     */
    public function isRequired(int|string|null $storeId = null): bool
    {
        return $this->isCheckoutEnabled($storeId)
            && $this->scopeConfig->isSetFlag(self::XML_PATH_IS_REQUIRED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Field label shown to the customer.
     *
     * @param int|string|null $storeId
     * @return string
     */
    public function getLabel(int|string|null $storeId = null): string
    {
        return trim((string)$this->scopeConfig->getValue(self::XML_PATH_LABEL, ScopeInterface::SCOPE_STORE, $storeId));
    }

    /**
     * Help message shown to the customer.
     *
     * @param int|string|null $storeId
     * @return string
     */
    public function getHelpMessage(int|string|null $storeId = null): string
    {
        return trim(
            (string)$this->scopeConfig->getValue(self::XML_PATH_HELP_MESSAGE, ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    /**
     * Allowed values as [code => label], preserving admin sort order.
     *
     * @param int|string|null $storeId
     * @return array<string, string>
     */
    public function getAllowedValues(int|string|null $storeId = null): array
    {
        $cacheKey = (string)$storeId;
        if (isset($this->allowedValuesCache[$cacheKey])) {
            return $this->allowedValuesCache[$cacheKey];
        }

        $raw = $this->scopeConfig->getValue(self::XML_PATH_ALLOWED_VALUES, ScopeInterface::SCOPE_STORE, $storeId);
        $rows = [];
        if (is_string($raw) && $raw !== '') {
            try {
                $rows = $this->serializer->unserialize($raw);
            } catch (\InvalidArgumentException) {
                $rows = [];
            }
        } elseif (is_array($raw)) {
            $rows = $raw;
        }

        $values = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $code = trim((string)($row[AllowedValuesField::COLUMN_VALUE] ?? ''));
            $label = trim((string)($row[AllowedValuesField::COLUMN_LABEL] ?? ''));
            if ($code !== '' && $label !== '') {
                $values[$code] = $label;
            }
        }

        return $this->allowedValuesCache[$cacheKey] = $values;
    }
}
