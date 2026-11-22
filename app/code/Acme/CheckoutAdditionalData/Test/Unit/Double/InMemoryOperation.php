<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Double;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;

/**
 * Plain in-memory OperationInterface implementation for unit tests (no resource model needed).
 */
class InMemoryOperation implements OperationInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data = [])
    {
        $this->data = $data + [self::STATUS => self::STATUS_PENDING, self::ATTEMPTS => 0];
    }

    public function getOperationId(): ?int
    {
        return isset($this->data[self::OPERATION_ID]) ? (int)$this->data[self::OPERATION_ID] : null;
    }

    public function getOrderId(): int
    {
        return (int)($this->data[self::ORDER_ID] ?? 0);
    }

    public function setOrderId(int $orderId): OperationInterface
    {
        $this->data[self::ORDER_ID] = $orderId;
        return $this;
    }

    public function getIncrementId(): ?string
    {
        return $this->data[self::INCREMENT_ID] ?? null;
    }

    public function setIncrementId(?string $incrementId): OperationInterface
    {
        $this->data[self::INCREMENT_ID] = $incrementId;
        return $this;
    }

    public function getValue(): ?string
    {
        return $this->data[self::VALUE] ?? null;
    }

    public function setValue(?string $value): OperationInterface
    {
        $this->data[self::VALUE] = $value;
        return $this;
    }

    public function getStatus(): string
    {
        return (string)$this->data[self::STATUS];
    }

    public function setStatus(string $status): OperationInterface
    {
        $this->data[self::STATUS] = $status;
        return $this;
    }

    public function getAttempts(): int
    {
        return (int)$this->data[self::ATTEMPTS];
    }

    public function setAttempts(int $attempts): OperationInterface
    {
        $this->data[self::ATTEMPTS] = $attempts;
        return $this;
    }

    public function getErrorMessage(): ?string
    {
        return $this->data[self::ERROR_MESSAGE] ?? null;
    }

    public function setErrorMessage(?string $errorMessage): OperationInterface
    {
        $this->data[self::ERROR_MESSAGE] = $errorMessage;
        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->data[self::CREATED_AT] ?? null;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->data[self::UPDATED_AT] ?? null;
    }

    public function getProcessedAt(): ?string
    {
        return $this->data[self::PROCESSED_AT] ?? null;
    }

    public function setProcessedAt(?string $processedAt): OperationInterface
    {
        $this->data[self::PROCESSED_AT] = $processedAt;
        return $this;
    }
}
