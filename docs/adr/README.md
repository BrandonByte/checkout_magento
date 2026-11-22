# Architecture Decision Records

Architecture decisions of `Acme_CheckoutAdditionalData`. Format: context → decision → alternatives → consequences.

| # | Decision | Status |
|---|----------|--------|
| [0001](0001-persist-on-quote-and-order.md) | Persist the value as a column on `quote`/`sales_order` + extension attribute | Accepted |
| [0002](0002-server-validation-observer.md) | Server-side validation on `sales_model_service_quote_submit_before` | Accepted |
| [0003](0003-checkout-save-on-change.md) | Checkout: save on change through REST + mixin that waits before placing the order | Accepted |
| [0004](0004-graphql-service-layer.md) | GraphQL with `cart_id` and a dedicated service layer | Accepted |
| [0005](0005-queue-and-idempotency.md) | RabbitMQ with an operations table as source of truth and for idempotency | Accepted |
| [0006](0006-ci-and-docker-environment.md) | CI split into stages and a Docker environment matching Warden | Accepted |
