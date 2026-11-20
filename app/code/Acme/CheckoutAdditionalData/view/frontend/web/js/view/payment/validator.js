/**
 * Copyright © Acme. All rights reserved.
 */

/**
 * Registers the additional data validator in the payment step "additional validators" chain,
 * which runs before every payment method's placeOrder().
 */
define([
    'uiComponent',
    'Magento_Checkout/js/model/payment/additional-validators',
    'Acme_CheckoutAdditionalData/js/model/additional-data'
], function (Component, additionalValidators, model) {
    'use strict';

    additionalValidators.registerValidator({
        /**
         * @returns {Boolean}
         */
        validate: function () {
            return model.validate();
        }
    });

    return Component.extend({});
});
