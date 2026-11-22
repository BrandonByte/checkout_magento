<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Checkout;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Api\Data\OptionInterface;
use Acme\CheckoutAdditionalData\Model\AdditionalDataBuilder;
use Acme\CheckoutAdditionalData\Model\Config;
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Exposes field configuration and the current quote value to window.checkoutConfig.
 */
class ConfigProvider implements ConfigProviderInterface
{
    public const CONFIG_KEY = 'acmeCheckoutAdditionalData';

    /**
     * @param CheckoutSession $checkoutSession
     * @param StoreManagerInterface $storeManager
     * @param Config $config
     * @param AdditionalDataBuilder $builder
     */
    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config,
        private readonly AdditionalDataBuilder $builder
    ) {
    }

    /**
     * @inheritDoc
     *
     * @return array<string, array<string, mixed>>
     */
    public function getConfig(): array
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        if (!$this->config->isCheckoutEnabled($storeId)) {
            return [self::CONFIG_KEY => [AdditionalDataInterface::IS_ENABLED => false]];
        }

        $data = $this->builder->build($this->getQuoteValue(), $storeId);

        return [
            self::CONFIG_KEY => [
                AdditionalDataInterface::IS_ENABLED => $data->getIsEnabled(),
                AdditionalDataInterface::IS_REQUIRED => $data->getIsRequired(),
                AdditionalDataInterface::FIELD_LABEL => $data->getFieldLabel(),
                AdditionalDataInterface::HELP_MESSAGE => $data->getHelpMessage(),
                AdditionalDataInterface::VALUE => $data->getValue(),
                AdditionalDataInterface::OPTIONS => array_map(
                    static fn (OptionInterface $option): array => [
                        OptionInterface::VALUE => $option->getValue(),
                        OptionInterface::LABEL => $option->getLabel(),
                    ],
                    $data->getOptions()
                ),
            ],
        ];
    }

    /**
     * Value already stored on the active quote (keeps the selection across page reloads).
     *
     * @return string|null
     */
    private function getQuoteValue(): ?string
    {
        try {
            $value = $this->checkoutSession->getQuote()->getData(AdditionalDataInterface::ATTRIBUTE_CODE);
        } catch (NoSuchEntityException | LocalizedException) {
            return null;
        }

        return $value === null || $value === '' ? null : (string)$value;
    }
}
