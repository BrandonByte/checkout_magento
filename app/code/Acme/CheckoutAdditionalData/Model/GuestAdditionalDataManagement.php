<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Acme\CheckoutAdditionalData\Api\AdditionalDataManagementInterface;
use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Api\GuestAdditionalDataManagementInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;

/**
 * Guest adapter: resolves the masked cart id and delegates to the main service.
 */
class GuestAdditionalDataManagement implements GuestAdditionalDataManagementInterface
{
    /**
     * @param MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId
     * @param AdditionalDataManagementInterface $management
     */
    public function __construct(
        private readonly MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId,
        private readonly AdditionalDataManagementInterface $management
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(string $cartId): AdditionalDataInterface
    {
        return $this->management->get($this->maskedQuoteIdToQuoteId->execute($cartId));
    }

    /**
     * @inheritDoc
     */
    public function save(string $cartId, string $value): AdditionalDataInterface
    {
        return $this->management->save($this->maskedQuoteIdToQuoteId->execute($cartId), $value);
    }
}
