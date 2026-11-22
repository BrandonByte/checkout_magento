<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Fixture;

use Acme\CheckoutAdditionalData\Api\AdditionalDataManagementInterface;
use Magento\Framework\DataObject;
use Magento\TestFramework\Fixture\DataFixtureInterface;

/**
 * Data fixture: store checkout additional data on a cart through the service contract.
 *
 * Usage: DataFixture(SetCheckoutAdditionalData::class, ['cart_id' => '$cart.id$', 'value' => 'reception'])
 */
class SetCheckoutAdditionalData implements DataFixtureInterface
{
    /**
     * @param AdditionalDataManagementInterface $management
     */
    public function __construct(
        private readonly AdditionalDataManagementInterface $management
    ) {
    }

    /**
     * @inheritDoc
     *
     * @param array{cart_id?: int|string, value?: string} $data
     */
    public function apply(array $data = []): ?DataObject
    {
        if (empty($data['cart_id'])) {
            throw new \InvalidArgumentException('"cart_id" is required');
        }
        $result = $this->management->save((int)$data['cart_id'], (string)($data['value'] ?? ''));

        return new DataObject(['value' => $result->getValue()]);
    }
}
