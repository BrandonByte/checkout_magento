<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Api\Data;

/**
 * Checkout additional data of a cart together with the field configuration that applies to it.
 *
 * @api
 */
interface AdditionalDataInterface
{
    /**
     * Column on `quote` / `sales_order` and extension attribute code.
     */
    public const ATTRIBUTE_CODE = 'acme_additional_data';

    public const VALUE = 'value';
    public const VALUE_LABEL = 'value_label';
    public const IS_ENABLED = 'is_enabled';
    public const IS_REQUIRED = 'is_required';
    public const FIELD_LABEL = 'field_label';
    public const HELP_MESSAGE = 'help_message';
    public const OPTIONS = 'options';

    /**
     * Selected value code (null when not provided).
     *
     * @return string|null
     */
    public function getValue(): ?string;

    /**
     * Set selected value code.
     *
     * @param string|null $value
     * @return $this
     */
    public function setValue(?string $value): self;

    /**
     * Label of the selected value (null when not provided or unknown).
     *
     * @return string|null
     */
    public function getValueLabel(): ?string;

    /**
     * Set label of the selected value.
     *
     * @param string|null $valueLabel
     * @return $this
     */
    public function setValueLabel(?string $valueLabel): self;

    /**
     * Whether the feature is enabled in checkout for the cart's store.
     *
     * @return bool
     */
    public function getIsEnabled(): bool;

    /**
     * Set whether the feature is enabled.
     *
     * @param bool $isEnabled
     * @return $this
     */
    public function setIsEnabled(bool $isEnabled): self;

    /**
     * Whether a value is required to place the order.
     *
     * @return bool
     */
    public function getIsRequired(): bool;

    /**
     * Set whether a value is required.
     *
     * @param bool $isRequired
     * @return $this
     */
    public function setIsRequired(bool $isRequired): self;

    /**
     * Field label configured by the merchant.
     *
     * @return string
     */
    public function getFieldLabel(): string;

    /**
     * Set field label.
     *
     * @param string $fieldLabel
     * @return $this
     */
    public function setFieldLabel(string $fieldLabel): self;

    /**
     * Help message configured by the merchant.
     *
     * @return string
     */
    public function getHelpMessage(): string;

    /**
     * Set help message.
     *
     * @param string $helpMessage
     * @return $this
     */
    public function setHelpMessage(string $helpMessage): self;

    /**
     * Available options.
     *
     * @return \Acme\CheckoutAdditionalData\Api\Data\OptionInterface[]
     */
    public function getOptions(): array;

    /**
     * Set available options.
     *
     * @param \Acme\CheckoutAdditionalData\Api\Data\OptionInterface[] $options
     * @return $this
     */
    public function setOptions(array $options): self;
}
