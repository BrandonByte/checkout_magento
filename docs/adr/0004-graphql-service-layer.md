# 0004 — GraphQL with `cart_id` and a dedicated service layer

## Context
The requirements show `checkoutAdditionalData { ... }` and `updateCheckoutAdditionalData(value:)` without a cart.
Resolvers must not contain business logic and must validate the customer context.

## Decision
- Operations take a **masked `cart_id`**, like the rest of Magento's cart API
  (`cart(cart_id:)`, `setShippingMethodsOnCart(input: {cart_id})`). The core `snake_case` convention is kept
  (which is why the `ValidArgumentName` sniff is disabled in `phpcs.xml.dist`).
- Cart ownership and state: `Magento\QuoteGraphQl\Model\Cart\GetCartForUser` (guest vs customer, active cart, store).
- `Model/GraphQl/CartAdditionalDataService` orchestrates (resolver → domain service) and maps domain exceptions to
  `GraphQlInputException` / `GraphQlNoSuchEntityException`. `ContextReader` extracts customer/store.
- Thin resolvers. Extras: `Cart.checkout_additional_data` and `CustomerOrder.checkout_additional_data`.
- `@cache(cacheable: false)` on the query (cart data is never cacheable).

## Alternatives
- Resolve the "current" cart without `cart_id`: Magento GraphQL has no such concept for guests (there is no
  session), and for customers it would require an implicit `customerCart`, inconsistent with the core.

## Consequences
- (+) Same contract and security rules as the rest of the cart API. Verified: a guest querying a customer's cart
  receives `graphql-authorization`.
- (+) The service can be unit tested (it does not depend on generated context code).
- (−) Different shape from the conceptual example in the requirements (documented in the README).
