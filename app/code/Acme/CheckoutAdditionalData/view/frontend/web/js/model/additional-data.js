/**
 * Copyright © Acme. All rights reserved.
 */

/**
 * Shared state of the checkout additional data field.
 *
 * Holds the selected value, client-side validation and persistence to the quote through the
 * module REST endpoints (customer or guest), so the selection survives page reloads.
 */
define([
    'jquery',
    'ko',
    'underscore',
    'mage/storage',
    'mage/translate',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/url-builder',
    'Magento_Customer/js/model/customer'
], function ($, ko, _, storage, $t, quote, urlBuilder, customer) {
    'use strict';

    var config = _.extend({
            'is_enabled': false,
            'is_required': false,
            'field_label': '',
            'help_message': '',
            value: null,
            options: []
        }, (window.checkoutConfig || {}).acmeCheckoutAdditionalData || {}),
        value = ko.observable(config.value || ''),
        error = ko.observable(''),
        isSaving = ko.observable(false),
        lastSavedValue = config.value || '',
        pendingRequest = null,
        failedValue = null,
        failedMessage = '';

    /**
     * Normalize a raw value.
     *
     * @param {*} raw
     * @returns {String}
     */
    function normalize(raw) {
        return typeof raw === 'string' ? raw.trim() : '';
    }

    /**
     * Build the REST url for the current customer context.
     *
     * @returns {String}
     */
    function getUrl() {
        if (customer.isLoggedIn()) {
            return urlBuilder.createUrl('/carts/mine/acme-additional-data', {});
        }

        return urlBuilder.createUrl('/guest-carts/:cartId/acme-additional-data', {
            cartId: quote.getQuoteId()
        });
    }

    /**
     * Extract a translated message from a Magento web API error response.
     *
     * @param {Object} response
     * @returns {String}
     */
    function getErrorMessage(response) {
        var json = response && response.responseJSON,
            message;

        if (!json || !json.message) {
            return $t('We could not save your selection. Please try again.');
        }
        message = json.message;
        _.each(json.parameters || {}, function (param, key) {
            message = message.replace(
                typeof key === 'number' || /^\d+$/.test(key) ? '%' + (parseInt(key, 10) + 1) : '%' + key,
                param
            );
        });

        return message;
    }

    return {
        config: config,
        value: value,
        error: error,
        isSaving: isSaving,

        /**
         * @returns {Boolean}
         */
        isEnabled: function () {
            return !!config['is_enabled'];
        },

        /**
         * @returns {Boolean}
         */
        isRequired: function () {
            return this.isEnabled() && !!config['is_required'];
        },

        /**
         * Client-side validation (mirrors Acme\CheckoutAdditionalData\Model\Validator).
         *
         * @returns {Boolean}
         */
        validate: function () {
            var current = normalize(value());

            if (!this.isEnabled()) {
                return true;
            }

            if (current === '') {
                if (this.isRequired()) {
                    error($t('This is a required field.'));

                    return false;
                }
                error('');

                return true;
            }

            if (config.options.length && !_.findWhere(config.options, {value: current})) {
                error($t('Please select a valid option.'));

                return false;
            }

            // The server already rejected exactly this value: keep showing its message.
            if (failedValue !== null && failedValue === current) {
                error(failedMessage);

                return false;
            }
            error('');

            return true;
        },

        /**
         * Persist the current value on the quote. Resolves immediately when nothing changed.
         *
         * @returns {jQuery.Promise}
         */
        save: function () {
            var current = normalize(value()),
                self = this;

            if (!this.isEnabled() || (current === lastSavedValue && !pendingRequest)) {
                return $.Deferred().resolve().promise();
            }

            if (pendingRequest) {
                return pendingRequest;
            }

            if (!this.validate()) {
                return $.Deferred().reject().promise();
            }

            isSaving(true);
            pendingRequest = storage.put(getUrl(), JSON.stringify({value: current}), false)
                .done(function () {
                    lastSavedValue = current;
                    failedValue = null;
                    failedMessage = '';
                    error('');
                })
                .fail(function (response) {
                    failedValue = current;
                    failedMessage = getErrorMessage(response);
                    error(failedMessage);
                })
                .always(function () {
                    pendingRequest = null;
                    isSaving(false);

                    // The customer changed the value while the request was in flight.
                    if (normalize(value()) !== current) {
                        self.save();
                    }
                });

            return pendingRequest;
        }
    };
});
