# 0002 — Server-side validation on `sales_model_service_quote_submit_before`

## Context
The rule (required / allowed value) must hold on **every** channel: storefront, REST and GraphQL.
Browser validation can be bypassed.

## Decision
- `Model/Validator` is the single source of rules (normalization, required, length, allowed values).
- Validation runs **on save** (`AdditionalDataManagement::save` service) and **when the order is placed**, through
  the `ValidateQuoteBeforeSubmit` observer on `sales_model_service_quote_submit_before`, which is dispatched inside
  `QuoteManagement::submitQuote()` for any channel.

## Alternatives
- **`before` plugins on `PaymentInformationManagement` and `GuestPaymentInformationManagement`**: they only cover the
  storefront REST checkout; GraphQL `placeOrder` and other flows are left out. They would also mean 2+ plugins.
- **Plugin on `QuoteManagement::placeOrder`**: covers everything, but a standard event already exists for this
  (the guidelines ask to avoid unnecessary plugins).

## Consequences
- (+) One rule, one checkpoint, every channel. Verified: with "Required" enabled the order is rejected with
  `"Delivery instructions" is a required field.`
- (−) If the merchant removes an option after a customer selected it, that cart fails at place order until the
  customer picks another one (intended: the current configuration wins).
