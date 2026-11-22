# 0005 — RabbitMQ with an operations table as source of truth and for idempotency

## Context
After the order is placed, a message must be published and processed in the background: validate, process,
record errors and never process the same operation twice. It must be visible in the admin.

## Decision
- Topic `acme.checkout_additional_data.order_placed` (AMQP, `magento` exchange) declared with the standard XML files
  (`communication`, `queue_publisher`, `queue_topology`, `queue_consumer`). Typed message
  `OrderPlacedMessageInterface` (order_id, increment_id, value).
- Published on `checkout_submit_all_after` (the last event of `placeOrder()`, for every channel; supports
  multishipping `orders`). It never breaks the checkout: errors → log.
- `acme_checkout_additional_data_operation` table with a **UNIQUE `order_id`** + FK to `sales_order` (CASCADE).
  The publisher creates the `pending` row **before** publishing, so the same order is never enqueued twice and a
  publishing failure is visible (`failed` + message).
- Consumer: validates the message against the persisted order (increment_id and value), **skips `complete`
  operations**, increments `attempts`, runs `ProcessorInterface` and stores `complete`/`failed` + `error_message` +
  date.
- It does not rethrow exceptions: Magento rejects, without requeueing, messages whose handler throws, so the row is
  the source of truth for retries.
- Default processing is `AddOrderComment` (internal order history comment). Replaceable through a preference
  (e.g. an ERP/WMS call).

## Alternatives
- `sales_model_service_quote_submit_success`: dispatched before the quote is saved; `checkout_submit_all_after`
  comes later and is safer.
- **Magento bulk/async operations** (`magento_operation`): designed for mass API operations; heavier and less
  readable for one message per order.
- Idempotency only through Magento's `MessageLock`: it protects against the same *message id*, not against
  duplicate publications.

## Consequences
- (+) Idempotency verified (duplicate message → "already processed", a single comment).
- (+) Admin grid built directly on the table.
- (−) No automatic retry yet (see "Future improvements" in the README).
- (−) Publishing is not transactional with the database; the consumer tolerates missing orders (marks `failed`).
