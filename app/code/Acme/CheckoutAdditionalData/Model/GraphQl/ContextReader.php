<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\GraphQl;

use Magento\Framework\GraphQl\Query\Resolver\ContextInterface as ResolverContextInterface;
use Magento\GraphQl\Model\Query\ContextInterface;

/**
 * Extracts the request identity (customer / store) from the GraphQL context.
 */
class ContextReader
{
    /**
     * Customer id of the request (null for guests).
     *
     * @param ResolverContextInterface $context
     * @return int|null
     */
    public function getCustomerId(ResolverContextInterface $context): ?int
    {
        $userId = $this->toQueryContext($context)->getUserId();

        return $userId ? (int)$userId : null;
    }

    /**
     * Store id of the request.
     *
     * @param ResolverContextInterface $context
     * @return int
     */
    public function getStoreId(ResolverContextInterface $context): int
    {
        return (int)$this->toQueryContext($context)->getExtensionAttributes()->getStore()->getId();
    }

    /**
     * Narrow the marker interface received by resolvers to the GraphQL query context.
     *
     * @param ResolverContextInterface $context
     * @return ContextInterface
     */
    private function toQueryContext(ResolverContextInterface $context): ContextInterface
    {
        if (!$context instanceof ContextInterface) {
            throw new \InvalidArgumentException('Unsupported GraphQL context: ' . get_class($context));
        }

        return $context;
    }
}
