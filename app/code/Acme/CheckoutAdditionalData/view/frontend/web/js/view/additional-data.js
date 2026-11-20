/**
 * Copyright © Acme. All rights reserved.
 */

/**
 * Checkout additional data field (payment step, before payment methods).
 */
define([
    'uiComponent',
    'Acme_CheckoutAdditionalData/js/model/additional-data'
], function (Component, model) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Acme_CheckoutAdditionalData/additional-data'
        },

        /** @inheritdoc */
        initialize: function () {
            this._super();

            this.isVisible = model.isEnabled();
            this.isRequired = model.isRequired();
            this.fieldLabel = model.config['field_label'];
            this.helpMessage = model.config['help_message'];
            this.options = model.config.options;
            this.value = model.value;
            this.error = model.error;
            this.isSaving = model.isSaving;

            if (this.isVisible) {
                this.value.subscribe(this.onChange, this);
            }

            return this;
        },

        /**
         * Validate and persist on every change so the value is kept during the whole checkout.
         */
        onChange: function () {
            if (model.validate()) {
                model.save();
            }
        }
    });
});
