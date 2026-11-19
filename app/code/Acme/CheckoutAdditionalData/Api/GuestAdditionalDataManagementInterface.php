<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Api;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;

/**
 * Read/write the checkout additional data of a guest cart (by masked quote id).
 *
 * @api
 */
interface GuestAdditionalDataManagementInterface
{
    /**
     * Get additional data of a guest cart.
     *
     * @param string $cartId Masked cart id
     * @return \Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function get(string $cartId): AdditionalDataInterface;

    /**
     * Validate and save additional data on a guest cart.
     *
     * @param string $cartId Masked cart id
     * @param string $value
     * @return \Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\InputException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function save(string $cartId, string $value): AdditionalDataInterface;
}
