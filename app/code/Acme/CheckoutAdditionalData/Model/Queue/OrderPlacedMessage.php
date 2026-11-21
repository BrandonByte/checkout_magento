<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Queue;

use Acme\CheckoutAdditionalData\Api\Data\OrderPlacedMessageInterface;
use Magento\Framework\Api\AbstractSimpleObject;

/**
 * Order placed message DTO.
 */
class OrderPlacedMessage extends AbstractSimpleObject implements OrderPlacedMessageInterface
{
    /**
     * @inheritDoc
     */
    public function getOrderId(): int
    {
        return (int)$this->_get(self::ORDER_ID);
    }

    /**
     * @inheritDoc
     */
    public function setOrderId(int $orderId): OrderPlacedMessageInterface
    {
        return $this->setData(self::ORDER_ID, $orderId);
    }

    /**
     * @inheritDoc
     */
    public function getIncrementId(): string
    {
        return (string)$this->_get(self::INCREMENT_ID);
    }

    /**
     * @inheritDoc
     */
    public function setIncrementId(string $incrementId): OrderPlacedMessageInterface
    {
        return $this->setData(self::INCREMENT_ID, $incrementId);
    }

    /**
     * @inheritDoc
     */
    public function getValue(): string
    {
        return (string)$this->_get(self::VALUE);
    }

    /**
     * @inheritDoc
     */
    public function setValue(string $value): OrderPlacedMessageInterface
    {
        return $this->setData(self::VALUE, $value);
    }
}
