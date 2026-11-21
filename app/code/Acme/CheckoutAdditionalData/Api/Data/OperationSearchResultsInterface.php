<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * @api
 */
interface OperationSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Get operations.
     *
     * @return \Acme\CheckoutAdditionalData\Api\Data\OperationInterface[]
     */
    public function getItems();

    /**
     * Set operations.
     *
     * @param \Acme\CheckoutAdditionalData\Api\Data\OperationInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
