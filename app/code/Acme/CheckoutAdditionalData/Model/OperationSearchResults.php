<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Acme\CheckoutAdditionalData\Api\Data\OperationSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

/**
 * Typed search results for operations (the generic SearchResults does not implement the module interface).
 */
class OperationSearchResults extends SearchResults implements OperationSearchResultsInterface
{
}
