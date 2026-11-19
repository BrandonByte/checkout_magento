<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Acme\CheckoutAdditionalData\Api\AdditionalDataManagementInterface;
use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * Service that reads and writes the additional data stored on the quote.
 */
class AdditionalDataManagement implements AdditionalDataManagementInterface
{
    /**
     * @param CartRepositoryInterface $cartRepository
     * @param Config $config
     * @param Validator $validator
     * @param AdditionalDataBuilder $builder
     */
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly Config $config,
        private readonly Validator $validator,
        private readonly AdditionalDataBuilder $builder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $cartId): AdditionalDataInterface
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);

        return $this->builder->build(
            $this->getQuoteValue($quote),
            $quote->getStoreId()
        );
    }

    /**
     * @inheritDoc
     */
    public function save(int $cartId, string $value): AdditionalDataInterface
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);
        $storeId = $quote->getStoreId();

        if (!$this->config->isCheckoutEnabled($storeId)) {
            throw new LocalizedException(__('Checkout additional data is not available for this store.'));
        }

        $normalized = $this->validator->normalize($value);
        $this->validator->validate($normalized, $storeId);

        if ($this->getQuoteValue($quote) !== $normalized) {
            $quote->setData(AdditionalDataInterface::ATTRIBUTE_CODE, $normalized);
            $this->cartRepository->save($quote);
        }

        return $this->builder->build($normalized, $storeId);
    }

    /**
     * Read the stored value from a quote.
     *
     * @param Quote $quote
     * @return string|null
     */
    private function getQuoteValue(Quote $quote): ?string
    {
        $value = $quote->getData(AdditionalDataInterface::ATTRIBUTE_CODE);
        return $value === null || $value === '' ? null : (string)$value;
    }
}
