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
 * Query.checkoutAdditionalData
 */
class CheckoutAdditionalData implements ResolverInterface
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
        return $this->service->get((string)($args['cart_id'] ?? ''), $context);
    }
}
