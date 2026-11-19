<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Block\Adminhtml\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;

/**
 * Dynamic rows renderer for the "Available Values" configuration field.
 */
class AllowedValues extends AbstractFieldArray
{
    public const COLUMN_VALUE = 'value';
    public const COLUMN_LABEL = 'label';

    /**
     * @inheritDoc
     */
    protected function _prepareToRender(): void
    {
        $this->addColumn(self::COLUMN_VALUE, [
            'label' => __('Code'),
            'class' => 'required-entry validate-code',
        ]);
        $this->addColumn(self::COLUMN_LABEL, [
            'label' => __('Label'),
            'class' => 'required-entry',
        ]);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string)__('Add Value');
    }
}
