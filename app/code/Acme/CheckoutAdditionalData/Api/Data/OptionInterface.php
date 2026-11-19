<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Api\Data;

/**
 * Selectable value for the checkout additional data field.
 *
 * @api
 */
interface OptionInterface
{
    public const VALUE = 'value';
    public const LABEL = 'label';

    /**
     * Get option code.
     *
     * @return string
     */
    public function getValue(): string;

    /**
     * Set option code.
     *
     * @param string $value
     * @return $this
     */
    public function setValue(string $value): self;

    /**
     * Get option label.
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * Set option label.
     *
     * @param string $label
     * @return $this
     */
    public function setLabel(string $label): self;
}
