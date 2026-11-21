<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Model\ResourceModel\Operation as OperationResource;
use Magento\Framework\Model\AbstractModel;

/**
 * Operation entity.
 */
class Operation extends AbstractModel implements OperationInterface
{
    /**
     * @var string
     */
    protected $_eventPrefix = 'acme_checkout_additional_data_operation';

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(OperationResource::class);
    }

    /**
     * @inheritDoc
     */
    public function getOperationId(): ?int
    {
        $id = $this->getData(self::OPERATION_ID);
        return $id === null ? null : (int)$id;
    }

    /**
     * @inheritDoc
     */
    public function getOrderId(): int
    {
        return (int)$this->getData(self::ORDER_ID);
    }

    /**
     * @inheritDoc
     */
    public function setOrderId(int $orderId): OperationInterface
    {
        return $this->setData(self::ORDER_ID, $orderId);
    }

    /**
     * @inheritDoc
     */
    public function getIncrementId(): ?string
    {
        $value = $this->getData(self::INCREMENT_ID);
        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritDoc
     */
    public function setIncrementId(?string $incrementId): OperationInterface
    {
        return $this->setData(self::INCREMENT_ID, $incrementId);
    }

    /**
     * @inheritDoc
     */
    public function getValue(): ?string
    {
        $value = $this->getData(self::VALUE);
        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritDoc
     */
    public function setValue(?string $value): OperationInterface
    {
        return $this->setData(self::VALUE, $value);
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): string
    {
        return (string)($this->getData(self::STATUS) ?: self::STATUS_PENDING);
    }

    /**
     * @inheritDoc
     */
    public function setStatus(string $status): OperationInterface
    {
        return $this->setData(self::STATUS, $status);
    }

    /**
     * @inheritDoc
     */
    public function getAttempts(): int
    {
        return (int)$this->getData(self::ATTEMPTS);
    }

    /**
     * @inheritDoc
     */
    public function setAttempts(int $attempts): OperationInterface
    {
        return $this->setData(self::ATTEMPTS, $attempts);
    }

    /**
     * @inheritDoc
     */
    public function getErrorMessage(): ?string
    {
        $value = $this->getData(self::ERROR_MESSAGE);
        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritDoc
     */
    public function setErrorMessage(?string $errorMessage): OperationInterface
    {
        return $this->setData(self::ERROR_MESSAGE, $errorMessage);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): ?string
    {
        $value = $this->getData(self::CREATED_AT);
        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedAt(): ?string
    {
        $value = $this->getData(self::UPDATED_AT);
        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritDoc
     */
    public function getProcessedAt(): ?string
    {
        $value = $this->getData(self::PROCESSED_AT);
        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritDoc
     */
    public function setProcessedAt(?string $processedAt): OperationInterface
    {
        return $this->setData(self::PROCESSED_AT, $processedAt);
    }
}
