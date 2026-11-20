/**
 * Copyright © Acme. All rights reserved.
 */

/**
 * Waits for the additional data to be persisted on the quote before placing the order,
 * avoiding a race between a recent change and the place-order request.
 */
define([
    'jquery',
    'mage/utils/wrapper',
    'Acme_CheckoutAdditionalData/js/model/additional-data'
], function ($, wrapper, model) {
    'use strict';

    return function (placeOrderAction) {
        return wrapper.wrap(placeOrderAction, function (originalAction, paymentData, messageContainer) {
            if (!model.isEnabled()) {
                return originalAction(paymentData, messageContainer);
            }

            return $.when(model.save()).then(function () {
                return originalAction(paymentData, messageContainer);
            });
        });
    };
});
