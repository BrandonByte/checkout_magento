<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Resolver;

use Acme\CheckoutAdditionalData\Model\AdditionalDataBuilder;
use Acme\CheckoutAdditionalData\Model\GraphQl\Formatter;
use Acme\CheckoutAdditionalData\Model\OrderValueReader;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * CustomerOrder.checkout_additional_data (the parent resolver already scoped orders to the customer).
 */
class OrderCheckoutAdditionalData implements ResolverInterface
{
    /**
     * @param AdditionalDataBuilder $builder
     * @param Formatter $formatter
     * @param OrderValueReader $orderValueReader
     */
    public function __construct(
        private readonly AdditionalDataBuilder $builder,
        private readonly Formatter $formatter,
        private readonly OrderValueReader $orderValueReader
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
        $order = $value['model'] ?? null;
        if (!$order instanceof OrderInterface) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        $stored = $this->orderValueReader->get($order);
        if ($stored === null) {
            return null;
        }

        return $this->formatter->format($this->builder->build($stored, $order->getStoreId()));
    }
}
