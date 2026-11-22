# 0001 — Persist the value as a column on `quote` and `sales_order` + extension attribute

## Context
The data captured at checkout must live on the cart, survive the Quote → Order conversion and be available
through the API for integrations, without direct SQL or core changes.

## Decision
- `acme_additional_data` column (`varchar(64)`, nullable) on `quote` and `sales_order` through **declarative schema**.
- Quote → Order copy with **`fieldset.xml`** (`sales_convert_quote` → `to_order`): the standard mechanism used by
  `Quote\Address\ToOrder::convert()`.
- **Extension attribute** `acme_additional_data` on `OrderInterface`, hydrated/persisted by a plugin on
  `OrderRepositoryInterface` (`afterGet`, `afterGetList`, `beforeSave`).

Non-obvious detail: since `Order` has no `setAcmeAdditionalData()` method, `DataObject\Copy` writes the value to
the *extension attribute* (not the column). `OrderService::place()` calls `OrderRepository::save()` and the
plugin's `beforeSave` moves it to the column. An integration test covers this.

## Alternatives
- **Dedicated table** `acme_quote_data`/`acme_order_data` with a FK: more flexible for many fields, but requires its
  own repository, joins in grids and observers to copy during the conversion. Excessive for a single value.
- **Observer on `sales_model_service_quote_submit_before`** to copy the value: it works, but `fieldset.xml` is the
  declarative path Magento provides and needs no code.

## Consequences
- (+) No code for the conversion; the value is stored in `sales_order` and exposed by the order API.
- (+) A single reader (`Model/OrderValueReader`) avoids duplicating the column/extension attribute logic.
- (−) One plugin on `OrderRepository` (required: Magento does not hydrate extension attributes from columns).
- (−) Adding more fields means more columns; if they grow, migrate to a dedicated table.
