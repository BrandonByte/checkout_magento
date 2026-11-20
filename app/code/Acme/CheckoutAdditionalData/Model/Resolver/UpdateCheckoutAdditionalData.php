<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Resolver;

use Acme\CheckoutAdditionalData\Model\GraphQl\CartAdditionalDataService;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Mutation.updateCheckoutAdditionalData
 */
class UpdateCheckoutAdditionalData implements ResolverInterface
{
    /**
     * @param CartAdditionalDataService $service
     */
    public function __construct(
        private readonly CartAdditionalDataService $service
    ) {
    }

    /**
     * @inheritDoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $input = $args['input'] ?? [];

        return $this->service->update(
            (string)($input['cart_id'] ?? ''),
            (string)($input['value'] ?? ''),
            $context
        );
    }
}
