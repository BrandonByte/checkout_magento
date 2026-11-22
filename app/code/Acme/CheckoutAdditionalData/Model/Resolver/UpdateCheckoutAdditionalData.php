<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Resolver;

use Acme\CheckoutAdditionalData\Model\GraphQl\CartAdditionalDataService;
use Acme\CheckoutAdditionalData\Model\GraphQl\ContextReader;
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
     * @param ContextReader $contextReader
     */
    public function __construct(
        private readonly CartAdditionalDataService $service,
        private readonly ContextReader $contextReader
    ) {
    }

    /**
     * @inheritDoc
     *
     * @param Field $field
     * @param \Magento\Framework\GraphQl\Query\Resolver\ContextInterface $context
     * @param ResolveInfo $info
     * @param array<string,mixed>|null $value
     * @param array<string,mixed>|null $args
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $input = $args['input'] ?? [];

        return $this->service->update(
            (string)($input['cart_id'] ?? ''),
            (string)($input['value'] ?? ''),
            $this->contextReader->getCustomerId($context),
            $this->contextReader->getStoreId($context)
        );
    }
}
