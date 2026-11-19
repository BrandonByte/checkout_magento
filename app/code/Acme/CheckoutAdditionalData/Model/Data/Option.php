<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Data;

use Acme\CheckoutAdditionalData\Api\Data\OptionInterface;
use Magento\Framework\Api\AbstractSimpleObject;

/**
 * DTO for a selectable value.
 */
class Option extends AbstractSimpleObject implements OptionInterface
{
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
    public function setValue(string $value): OptionInterface
    {
        return $this->setData(self::VALUE, $value);
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)$this->_get(self::LABEL);
    }

    /**
     * @inheritDoc
     */
    public function setLabel(string $label): OptionInterface
    {
        return $this->setData(self::LABEL, $label);
    }
}
