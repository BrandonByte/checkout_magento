<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model\Data;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Magento\Framework\Api\AbstractSimpleObject;

/**
 * DTO for cart additional data plus the applicable field configuration.
 */
class AdditionalData extends AbstractSimpleObject implements AdditionalDataInterface
{
    /**
     * @inheritDoc
     */
    public function getValue(): ?string
    {
        $value = $this->_get(self::VALUE);
        return $value === null ? null : (string)$value;
    }

    /**
     * @inheritDoc
     */
    public function setValue(?string $value): AdditionalDataInterface
    {
        return $this->setData(self::VALUE, $value);
    }

    /**
     * @inheritDoc
     */
    public function getValueLabel(): ?string
    {
        $label = $this->_get(self::VALUE_LABEL);
        return $label === null ? null : (string)$label;
    }

    /**
     * @inheritDoc
     */
    public function setValueLabel(?string $valueLabel): AdditionalDataInterface
    {
        return $this->setData(self::VALUE_LABEL, $valueLabel);
    }

    /**
     * @inheritDoc
     */
    public function getIsEnabled(): bool
    {
        return (bool)$this->_get(self::IS_ENABLED);
    }

    /**
     * @inheritDoc
     */
    public function setIsEnabled(bool $isEnabled): AdditionalDataInterface
    {
        return $this->setData(self::IS_ENABLED, $isEnabled);
    }

    /**
     * @inheritDoc
     */
    public function getIsRequired(): bool
    {
        return (bool)$this->_get(self::IS_REQUIRED);
    }

    /**
     * @inheritDoc
     */
    public function setIsRequired(bool $isRequired): AdditionalDataInterface
    {
        return $this->setData(self::IS_REQUIRED, $isRequired);
    }

    /**
     * @inheritDoc
     */
    public function getFieldLabel(): string
    {
        return (string)$this->_get(self::FIELD_LABEL);
    }

    /**
     * @inheritDoc
     */
    public function setFieldLabel(string $fieldLabel): AdditionalDataInterface
    {
        return $this->setData(self::FIELD_LABEL, $fieldLabel);
    }

    /**
     * @inheritDoc
     */
    public function getHelpMessage(): string
    {
        return (string)$this->_get(self::HELP_MESSAGE);
    }

    /**
     * @inheritDoc
     */
    public function setHelpMessage(string $helpMessage): AdditionalDataInterface
    {
        return $this->setData(self::HELP_MESSAGE, $helpMessage);
    }

    /**
     * @inheritDoc
     */
    public function getOptions(): array
    {
        return (array)($this->_get(self::OPTIONS) ?? []);
    }

    /**
     * @inheritDoc
     */
    public function setOptions(array $options): AdditionalDataInterface
    {
        return $this->setData(self::OPTIONS, $options);
    }
}
