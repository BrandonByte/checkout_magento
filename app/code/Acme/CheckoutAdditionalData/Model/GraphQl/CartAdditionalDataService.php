<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\GraphQl;

use Acme\CheckoutAdditionalData\Api\AdditionalDataManagementInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Exception\GraphQlNoSuchEntityException;
use Magento\GraphQl\Model\Query\ContextInterface;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;

/**
 * GraphQL application service: resolves the cart for the request context and delegates to the
 * domain service. Keeps resolvers free of business logic and maps domain exceptions to GraphQL ones.
 */
class CartAdditionalDataService
{
    /**
     * @param GetCartForUser $getCartForUser
     * @param AdditionalDataManagementInterface $management
     * @param Formatter $formatter
     */
    public function __construct(
        private readonly GetCartForUser $getCartForUser,
        private readonly AdditionalDataManagementInterface $management,
        private readonly Formatter $formatter
    ) {
    }

    /**
     * Get additional data for a masked cart id owned by the context user.
     *
     * @param string $maskedCartId
     * @param ContextInterface $context
     * @return array<string, mixed>
     * @throws GraphQlInputException
     * @throws GraphQlNoSuchEntityException
     * @throws \Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException
     */
    public function get(string $maskedCartId, ContextInterface $context): array
    {
        $cartId = $this->resolveCartId($maskedCartId, $context);

        try {
            return $this->formatter->format($this->management->get($cartId));
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        }
    }

    /**
     * Validate and store a value on a masked cart id owned by the context user.
     *
     * @param string $maskedCartId
     * @param string $value
     * @param ContextInterface $context
     * @return array<string, mixed>
     * @throws GraphQlInputException
     * @throws GraphQlNoSuchEntityException
     * @throws \Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException
     */
    public function update(string $maskedCartId, string $value, ContextInterface $context): array
    {
        $cartId = $this->resolveCartId($maskedCartId, $context);

        try {
            $data = $this->management->save($cartId, $value);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        } catch (InputException | LocalizedException $e) {
            throw new GraphQlInputException(__($e->getRawMessage(), $e->getParameters()), $e);
        }

        return [
            'success' => true,
            'value' => $data->getValue(),
            'checkout_additional_data' => $this->formatter->format($data),
        ];
    }

    /**
     * Validate cart ownership / state for the current user and return the real quote id.
     *
     * @param string $maskedCartId
     * @param ContextInterface $context
     * @return int
     * @throws GraphQlInputException
     * @throws GraphQlNoSuchEntityException
     * @throws \Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException
     */
    private function resolveCartId(string $maskedCartId, ContextInterface $context): int
    {
        $maskedCartId = trim($maskedCartId);
        if ($maskedCartId === '') {
            throw new GraphQlInputException(__('Required parameter "cart_id" is missing.'));
        }

        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();
        $customerId = $context->getUserId() ? (int)$context->getUserId() : null;

        try {
            $cart = $this->getCartForUser->execute($maskedCartId, $customerId, $storeId);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        }

        return (int)$cart->getId();
    }
}
