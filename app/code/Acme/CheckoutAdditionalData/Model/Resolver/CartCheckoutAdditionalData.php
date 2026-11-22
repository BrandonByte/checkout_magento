<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Resolver;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Model\AdditionalDataBuilder;
use Acme\CheckoutAdditionalData\Model\GraphQl\Formatter;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Model\Quote;

/**
 * Cart.checkout_additional_data (the parent "cart" resolver already validated ownership).
 */
class CartCheckoutAdditionalData implements ResolverInterface
{
    /**
     * @param AdditionalDataBuilder $builder
     * @param Formatter $formatter
     */
    public function __construct(
        private readonly AdditionalDataBuilder $builder,
        private readonly Formatter $formatter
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
        $quote = $value['model'] ?? null;
        if (!$quote instanceof Quote) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        $stored = $quote->getData(AdditionalDataInterface::ATTRIBUTE_CODE);

        return $this->formatter->format(
            $this->builder->build($stored === null ? null : (string)$stored, $quote->getStoreId())
        );
    }
}
