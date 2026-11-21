<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\ResourceModel;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Operation resource model.
 */
class Operation extends AbstractDb
{
    public const TABLE_NAME = 'acme_checkout_additional_data_operation';

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE_NAME, OperationInterface::OPERATION_ID);
    }
}
