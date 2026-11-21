<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Api\Data;

/**
 * Asynchronous processing record of an order's checkout additional data.
 *
 * @api
 */
interface OperationInterface
{
    public const OPERATION_ID = 'operation_id';
    public const ORDER_ID = 'order_id';
    public const INCREMENT_ID = 'increment_id';
    public const VALUE = 'value';
    public const STATUS = 'status';
    public const ATTEMPTS = 'attempts';
    public const ERROR_MESSAGE = 'error_message';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';
    public const PROCESSED_AT = 'processed_at';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETE = 'complete';
    public const STATUS_FAILED = 'failed';

    /**
     * Get operation id.
     *
     * @return int|null
     */
    public function getOperationId(): ?int;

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
     * @return string|null
     */
    public function getIncrementId(): ?string;

    /**
     * Set order increment id.
     *
     * @param string|null $incrementId
     * @return $this
     */
    public function setIncrementId(?string $incrementId): self;

    /**
     * Get additional data value.
     *
     * @return string|null
     */
    public function getValue(): ?string;

    /**
     * Set additional data value.
     *
     * @param string|null $value
     * @return $this
     */
    public function setValue(?string $value): self;

    /**
     * Get processing status.
     *
     * @return string
     */
    public function getStatus(): string;

    /**
     * Set processing status.
     *
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status): self;

    /**
     * Get processing attempts.
     *
     * @return int
     */
    public function getAttempts(): int;

    /**
     * Set processing attempts.
     *
     * @param int $attempts
     * @return $this
     */
    public function setAttempts(int $attempts): self;

    /**
     * Get last error message.
     *
     * @return string|null
     */
    public function getErrorMessage(): ?string;

    /**
     * Set last error message.
     *
     * @param string|null $errorMessage
     * @return $this
     */
    public function setErrorMessage(?string $errorMessage): self;

    /**
     * Get creation date.
     *
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * Get last update date.
     *
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * Get processing date.
     *
     * @return string|null
     */
    public function getProcessedAt(): ?string;

    /**
     * Set processing date.
     *
     * @param string|null $processedAt
     * @return $this
     */
    public function setProcessedAt(?string $processedAt): self;
}
