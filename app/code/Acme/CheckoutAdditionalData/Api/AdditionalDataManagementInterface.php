<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Api;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;

/**
 * Read/write the checkout additional data of a cart (by real quote id).
 *
 * @api
 */
interface AdditionalDataManagementInterface
{
    /**
     * Get additional data of an active cart.
     *
     * @param int $cartId
     * @return \Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function get(int $cartId): AdditionalDataInterface;

    /**
     * Validate and save additional data on an active cart. An empty value clears it (when not required).
     *
     * @param int $cartId
     * @param string $value
     * @return \Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function save(int $cartId, string $value): AdditionalDataInterface;
}
