<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\ResourceModel\Operation\Grid;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * Admin grid collection: operations joined with basic order information.
 */
class Collection extends SearchResult
{
    /**
     * Columns of main_table that must be qualified because sales_order has columns with the same name.
     */
    private const MAIN_TABLE_FIELDS = [
        'operation_id', 'order_id', 'increment_id', 'status', 'created_at', 'updated_at',
    ];

    /**
     * @inheritDoc
     *
     * @return void
     */
    protected function _initSelect()
    {
        parent::_initSelect();

        $this->getSelect()->joinLeft(
            ['so' => $this->getTable('sales_order')],
            'so.entity_id = main_table.order_id',
            [
                'order_status' => 'so.status',
                'customer_email' => 'so.customer_email',
                'grand_total' => 'so.grand_total',
                'order_currency_code' => 'so.order_currency_code',
                'store_id' => 'so.store_id',
            ]
        );

        foreach (self::MAIN_TABLE_FIELDS as $field) {
            $this->addFilterToMap($field, 'main_table.' . $field);
        }
        $this->addFilterToMap('order_status', 'so.status');
        $this->addFilterToMap('customer_email', 'so.customer_email');
        $this->addFilterToMap('grand_total', 'so.grand_total');
    }
}
