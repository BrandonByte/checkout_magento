<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Source;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Operation status options for the admin grid filter/column.
 */
class OperationStatus implements OptionSourceInterface
{
    /**
     * @inheritDoc
     *
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => OperationInterface::STATUS_PENDING, 'label' => __('Pending')],
            ['value' => OperationInterface::STATUS_PROCESSING, 'label' => __('Processing')],
            ['value' => OperationInterface::STATUS_COMPLETE, 'label' => __('Complete')],
            ['value' => OperationInterface::STATUS_FAILED, 'label' => __('Failed')],
        ];
    }
}
