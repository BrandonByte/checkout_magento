<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Config\Backend;

use Acme\CheckoutAdditionalData\Block\Adminhtml\Form\Field\AllowedValues as AllowedValuesField;
use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\Exception\ValidatorException;

/**
 * Validates "Available Values" rows before they are serialized to core_config_data.
 */
class AllowedValues extends ArraySerialized
{
    private const CODE_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/';

    /**
     * @inheritDoc
     *
     * @throws ValidatorException
     */
    public function beforeSave()
    {
        $rows = $this->getValue();
        if (is_array($rows)) {
            $codes = [];
            foreach ($rows as $key => $row) {
                if (!is_array($row)) {
                    // "__empty" placeholder sent by the dynamic rows renderer.
                    unset($rows[$key]);
                    continue;
                }
                $code = trim((string)($row[AllowedValuesField::COLUMN_VALUE] ?? ''));
                $label = trim((string)($row[AllowedValuesField::COLUMN_LABEL] ?? ''));

                if (!preg_match(self::CODE_PATTERN, $code)) {
                    throw new ValidatorException(__(
                        'Invalid code "%1". Use a lowercase letter followed by lowercase letters, numbers or "_".',
                        $code
                    ));
                }
                if ($label === '') {
                    throw new ValidatorException(__('Label is required for code "%1".', $code));
                }
                if (isset($codes[$code])) {
                    throw new ValidatorException(__('Duplicated code "%1".', $code));
                }
                $codes[$code] = true;
                $rows[$key] = [
                    AllowedValuesField::COLUMN_VALUE => $code,
                    AllowedValuesField::COLUMN_LABEL => $label,
                ];
            }
            $this->setValue($rows);
        }

        return parent::beforeSave();
    }
}
