<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Magento\Framework\DataObject;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * Single place that reads the additional data value of an order.
 *
 * Prefers the `sales_order` column (always present on loaded/placed Order models) and falls back to
 * the extension attribute (orders built through the API before being saved).
 */
class OrderValueReader
{
    /**
     * Get the normalized value of an order (null when empty).
     *
     * @param OrderInterface $order
     * @return string|null
     */
    public function get(OrderInterface $order): ?string
    {
        $value = $order instanceof DataObject ? $order->getData(AdditionalDataInterface::ATTRIBUTE_CODE) : null;

        if ($value === null || $value === '') {
            $extension = $order->getExtensionAttributes();
            if ($extension !== null && method_exists($extension, 'getAcmeAdditionalData')) {
                $value = $extension->getAcmeAdditionalData();
            }
        }

        return $value === null || $value === '' ? null : (string)$value;
    }
}
