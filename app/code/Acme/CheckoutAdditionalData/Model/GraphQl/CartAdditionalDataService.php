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
     * Get additional data for a masked cart id owned by the given user (null = guest).
     *
     * @param string $maskedCartId
     * @param int|null $customerId
     * @param int $storeId
     * @return array<string, mixed>
     * @throws GraphQlInputException
     * @throws GraphQlNoSuchEntityException
     * @throws \Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException
     */
    public function get(string $maskedCartId, ?int $customerId, int $storeId): array
    {
        $cartId = $this->resolveCartId($maskedCartId, $customerId, $storeId);

        try {
            return $this->formatter->format($this->management->get($cartId));
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        }
    }

    /**
     * Validate and store a value on a masked cart id owned by the given user (null = guest).
     *
     * @param string $maskedCartId
     * @param string $value
     * @param int|null $customerId
     * @param int $storeId
     * @return array<string, mixed>
     * @throws GraphQlInputException
     * @throws GraphQlNoSuchEntityException
     * @throws \Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException
     */
    public function update(string $maskedCartId, string $value, ?int $customerId, int $storeId): array
    {
        $cartId = $this->resolveCartId($maskedCartId, $customerId, $storeId);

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
     * Validate cart ownership / state for the user and return the real quote id.
     *
     * @param string $maskedCartId
     * @param int|null $customerId
     * @param int $storeId
     * @return int
     * @throws GraphQlInputException
     * @throws GraphQlNoSuchEntityException
     * @throws \Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException
     */
    private function resolveCartId(string $maskedCartId, ?int $customerId, int $storeId): int
    {
        $maskedCartId = trim($maskedCartId);
        if ($maskedCartId === '') {
            throw new GraphQlInputException(__('Required parameter "cart_id" is missing.'));
        }

        try {
            $cart = $this->getCartForUser->execute($maskedCartId, $customerId, $storeId);
        } catch (NoSuchEntityException $e) {
            throw new GraphQlNoSuchEntityException(__($e->getMessage()), $e);
        }

        return (int)$cart->getId();
    }
}
