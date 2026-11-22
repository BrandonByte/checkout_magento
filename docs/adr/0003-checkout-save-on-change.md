# 0003 — Checkout: save on change through REST + mixin that waits before placing the order

## Context
The value must be kept during the whole checkout (including page reloads) and validated on the client with clear
messages.

## Decision
- UI component (`js/view/additional-data`) in the `beforeMethods` region of the payment step, added through layout XML.
- Configuration and current value provided by a `ConfigProviderInterface` (`window.checkoutConfig`).
- Every change is validated and **saved on the quote** through the module's REST endpoints (`/carts/mine/...` or
  `/guest-carts/:id/...`). On reload, the config provider returns the stored value.
- Validator registered in `additional-payment-validators` (runs before the `placeOrder` of any payment method).
- **Mixin** on `Magento_Checkout/js/action/place-order` that waits for a pending save to finish, avoiding the race
  "I change the value and click Place Order immediately".

## Alternatives
- **Send the value as a `PaymentInterface` extension attribute** in the place-order payload + a server plugin:
  couples the data to the payment method, requires plugins and does not persist the value before the last step.
- **localStorage / customer-data**: lost across devices and does not leave the data on the quote for other channels.

## Consequences
- (+) The quote always reflects the selection; REST, GraphQL and the storefront share the same state.
- (+) No plugins in the payment flow.
- (−) One REST request per change (acceptable: it is a select and changes rarely).
