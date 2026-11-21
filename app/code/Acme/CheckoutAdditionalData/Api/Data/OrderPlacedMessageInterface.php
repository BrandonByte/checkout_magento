<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Api\Data;

/**
 * Message published to "acme.checkout_additional_data.order_placed" after an order is placed.
 *
 * @api
 */
interface OrderPlacedMessageInterface
{
    public const ORDER_ID = 'order_id';
    public const INCREMENT_ID = 'increment_id';
    public const VALUE = 'value';

    /**
     * Get order entity id.
     *
     * @return int
     */
    public function getOrderId(): int;

    /**
     * Set order entity id.
     *
     * @param int $orderId
     * @return $this
     */
    public function setOrderId(int $orderId): self;

    /**
     * Get order increment id.
     *
     * @return string
     */
    public function getIncrementId(): string;

    /**
     * Set order increment id.
     *
     * @param string $incrementId
     * @return $this
     */
    public function setIncrementId(string $incrementId): self;

    /**
     * Get additional data value.
     *
     * @return string
     */
    public function getValue(): string;

    /**
     * Set additional data value.
     *
     * @param string $value
     * @return $this
     */
    public function setValue(string $value): self;
}
