<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Observer;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Model\Config;
use Acme\CheckoutAdditionalData\Model\Validator;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;

/**
 * Server-side guard on "sales_model_service_quote_submit_before".
 *
 * Runs for every order placement channel (storefront checkout, REST, GraphQL), so the rule
 * cannot be bypassed by skipping the frontend component.
 */
class ValidateQuoteBeforeSubmit implements ObserverInterface
{
    /**
     * @param Config $config
     * @param Validator $validator
     */
    public function __construct(
        private readonly Config $config,
        private readonly Validator $validator
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \Magento\Framework\Exception\InputException
     */
    public function execute(Observer $observer): void
    {
        /** @var Quote|null $quote */
        $quote = $observer->getEvent()->getData('quote');
        if (!$quote instanceof Quote || !$this->config->isCheckoutEnabled($quote->getStoreId())) {
            return;
        }

        $value = $quote->getData(AdditionalDataInterface::ATTRIBUTE_CODE);
        $this->validator->validate($value === null ? null : (string)$value, $quote->getStoreId());
    }
}
