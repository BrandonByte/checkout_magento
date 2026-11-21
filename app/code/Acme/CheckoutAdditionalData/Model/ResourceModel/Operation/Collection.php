<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\ResourceModel\Operation;

use Acme\CheckoutAdditionalData\Model\Operation;
use Acme\CheckoutAdditionalData\Model\ResourceModel\Operation as OperationResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Operation collection.
 */
class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'operation_id';

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(Operation::class, OperationResource::class);
    }
}
