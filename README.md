# Acme_CheckoutAdditionalData

A Magento 2 module that adds **configurable additional information to the checkout**, validates it on the client
and the server, persists it on the cart and the order, exposes it through **GraphQL** and processes it
**asynchronously with RabbitMQ**. It ships with an admin grid, automated tests and a GitHub Actions CI pipeline.

[![CI](https://github.com/BrandonByte/checkout_magento/actions/workflows/ci.yml/badge.svg)](https://github.com/BrandonByte/checkout_magento/actions/workflows/ci.yml)

---

## Contents

- [Goal](#goal)
- [Features](#features)
- [Architecture](#architecture)
- [Flow diagram](#flow-diagram)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [API: GraphQL and REST](#api-graphql-and-rest)
- [RabbitMQ configuration](#rabbitmq-configuration)
- [Administration](#administration)
- [Running the tests](#running-the-tests)
- [PHPStan and coding standard](#phpstan-and-coding-standard)
- [CI/CD](#cicd)
- [Technical decisions](#technical-decisions)
- [Known limitations](#known-limitations)
- [Future improvements](#future-improvements)

## Goal

Extend the standard checkout **without touching the core**, with a decoupled and configurable solution that
demonstrates the patterns recommended for Magento 2: service contracts, repositories, declarative schema, extension
attributes, system configuration, ACL, GraphQL with a service layer, message queues, UI components and tests.

Demo use case: **delivery instructions** ("Leave at the front door", "Deliver to reception / concierge",
"Call me before delivery"). The options are configurable from the admin.

## Features

| Area | What it includes |
|------|------------------|
| Configuration | *Stores → Configuration → Acme → Checkout Additional Data*: enable the module, show in checkout, required, label, help message and **available values** (validated dynamic rows). Default/website/store scope. |
| Checkout | Field in the payment step (before the payment methods), shown only when enabled; client-side validation; saved on the quote on every change and kept across reloads; server errors displayed on the field. |
| Server validation | A single source of rules (`Model\Validator`), applied on save and right before the order is created, for **every channel** (storefront, REST, GraphQL). |
| Persistence | Column on `quote` and `sales_order`, extension attribute on `OrderInterface`, Quote → Order copy via `fieldset.xml`. |
| API | GraphQL (`checkoutAdditionalData`, `updateCheckoutAdditionalData`, fields on `Cart` and `CustomerOrder`) and REST (customer, guest and admin). |
| Asynchronous | RabbitMQ message when the order is placed; consumer with validation, idempotency, error recording and a dedicated log. |
| Admin | *Sales → Operations → Checkout Additional Data* grid with filters, sorting, paging and a link to the order; block on the order view. |
| Quality | 64 unit tests, 14 integration tests, PHPStan level 6, Magento2 coding standard and a CI pipeline. |
| i18n | `en_US` and `es_MX`. |

## Architecture

```
app/code/Acme/CheckoutAdditionalData
├── Api/                         Service contracts (@api)
│   ├── AdditionalDataManagementInterface        get/save by quote id
│   ├── GuestAdditionalDataManagementInterface   get/save by masked id
│   ├── OperationRepositoryInterface
│   └── Data/  AdditionalData · Option · Operation · OperationSearchResults · OrderPlacedMessage
├── Model/
│   ├── Config                   Typed access to configuration (ScopeConfig, no hardcoded values)
│   ├── Validator                Business rules (single source)
│   ├── AdditionalDataManagement Domain service (quote)  ── GuestAdditionalDataManagement (adapter)
│   ├── AdditionalDataBuilder    DTO = value + configuration (shared by REST, GraphQL and checkout)
│   ├── OrderValueReader         Single reader of the order value
│   ├── Checkout/ConfigProvider  window.checkoutConfig
│   ├── GraphQl/                 CartAdditionalDataService · Formatter · ContextReader
│   ├── Resolver/                Thin resolvers (no business logic)
│   ├── Queue/                   OrderPlacedPublisher · Consumer · ProcessorInterface · Processor/AddOrderComment
│   ├── Operation(+Repository, ResourceModel, Collection, Grid\Collection)
│   └── Config/Backend/AllowedValues  Validation of the dynamic rows
├── Observer/                    ValidateQuoteBeforeSubmit · PublishOrderPlaced
├── Plugin/Sales/OrderRepositoryPlugin   (only plugin: extension attribute ⇄ column)
├── ViewModel/Order/AdditionalData       Admin order view
├── Controller/Adminhtml · Ui/ · Block/Adminhtml (config frontend model)
├── Setup/Patch/Data/AddDefaultAllowedValues
├── etc/   module · di · events · acl · config · adminhtml/{system,menu,routes} · db_schema · fieldset ·
│          extension_attributes · webapi · schema.graphqls · communication · queue_{publisher,topology,consumer}
├── view/  frontend (layout, requirejs mixin, KO component) · adminhtml (layout, template, ui_component)
└── Test/  Unit · Integration · Fixture
```

Principles applied:

- **Layers**: presentation (JS component, resolvers, controller, ViewModel) → services (`Api/*`, `GraphQl/*Service`)
  → domain (`Validator`, `Config`, `Builder`) → persistence (repositories, resource models, declarative schema).
- **Dependency injection everywhere**, no direct `ObjectManager`; generated factories; dedicated logger as a
  `virtualType`.
- **Plugins/observers only where needed**: 1 plugin (order extension attributes) and 2 observers (validation on
  `submit_before`, publishing on `checkout_submit_all_after`).
- **No SQL in controllers/blocks**; the only direct connection access is in the data patch (where it is allowed).
- **Cache**: configuration comes from ScopeConfig (`config` cache type); parsed options are memoized per store;
  the GraphQL query is marked `@cache(cacheable: false)` because it returns cart data.

## Flow diagram

```mermaid
sequenceDiagram
    autonumber
    actor C as Customer
    participant UI as Checkout (KO + mixin)
    participant API as REST / GraphQL
    participant S as AdditionalDataManagement
    participant Q as Quote (acme_additional_data)
    participant M as QuoteManagement::placeOrder
    participant O as Order (sales_order)
    participant P as OrderPlacedPublisher
    participant T as acme_..._operation
    participant R as RabbitMQ
    participant W as Consumer

    C->>UI: selects an option
    UI->>UI: client-side validation
    UI->>API: PUT /carts/{mine|guest}/acme-additional-data
    API->>S: save(cartId, value)
    S->>S: Validator (configured rules)
    S->>Q: stores the value
    C->>UI: Place Order
    UI->>UI: additional-validators + wait for pending save
    UI->>M: payment-information (place order)
    M->>M: submit_before → ValidateQuoteBeforeSubmit
    M->>O: fieldset.xml copies the value (plugin persists it)
    M->>P: checkout_submit_all_after
    P->>T: INSERT pending (order_id UNIQUE)
    P->>R: publish acme.checkout_additional_data.order_placed
    R->>W: message
    W->>T: already complete? → skip (idempotency)
    W->>O: validate message against the order
    W->>O: processing (order history comment)
    W->>T: complete | failed + error + processed_at
```

High-level flow, as described in the requirements:

```mermaid
flowchart TD
    A[Customer] --> B[Checkout]
    B --> C[Place Order]
    C --> D[Magento Order]
    D --> E[Message Queue<br/>RabbitMQ]
    E --> F[Consumer]
    F --> G[Additional Processing<br/>order comment]
    F -. errors / status .-> H[(acme_checkout_additional_data_operation)]
    H --> I[Admin Grid]
```

## Requirements

| Component | Version |
|-----------|---------|
| Magento Open Source | 2.4.7+ (developed and tested on **2.4.9**) |
| PHP | 8.3 |
| MySQL / MariaDB | MariaDB 10.6 (or MySQL 8) |
| OpenSearch | 2.12 |
| RabbitMQ | 3.13 |
| Redis | 7.2 |
| Composer | 2 |
| Docker | Warden 0.15 for development (see the Traefik note) |

## Installation

### Warden environment

```bash
git clone <repo> checkout_magento && cd checkout_magento
warden env up                     # services defined in .env
warden shell
composer install                  # requires repo.magento.com credentials in auth.json
bin/magento setup:install ...     # see the Warden guide (DB, OpenSearch, AMQP, Redis)
bin/magento module:enable Acme_CheckoutAdditionalData
bin/magento setup:upgrade
bin/magento cache:flush
```

> **Docker ≥ 29 + Warden 0.15**: the Traefik shipped with Warden (2.2) cannot connect to Docker 29, so every site
> returns 404. Fix: create `~/.warden/docker-compose.yml` with
> `services: { traefik: { image: traefik:v2.11 } }` and run `warden svc up`. Do not use Traefik v3: it changes the
> rule syntax that Warden's labels rely on.

### Existing project

Copy the module to `app/code/Acme/CheckoutAdditionalData` (or install it as the
`acme/module-checkout-additional-data` package) and run:

```bash
bin/magento module:enable Acme_CheckoutAdditionalData
bin/magento setup:upgrade
bin/magento cache:flush
```

`setup:upgrade` creates the columns, the operations table and the RabbitMQ queue, and seeds the default values.

## Configuration

*Stores → Configuration → Acme → Checkout Additional Data* (ACL `Acme_CheckoutAdditionalData::config`).

| Field | Path | Scope | Default |
|-------|------|-------|---------|
| Enable Module | `acme_checkout_additional_data/general/enabled` | website | Yes |
| Show in Checkout | `acme_checkout_additional_data/checkout/enabled` | website | Yes |
| Required | `acme_checkout_additional_data/checkout/is_required` | website | No |
| Field Label | `acme_checkout_additional_data/checkout/label` | store | Delivery instructions |
| Help Message | `acme_checkout_additional_data/checkout/help_message` | store | Let us know how… |
| Available Values | `acme_checkout_additional_data/checkout/allowed_values` | store | 3 values (data patch) |

- *Available Values*: rows with a **Code** (stored on the order; `[a-z][a-z0-9_]*`, unique) and a **Label**
  (shown to the customer).
- Disabling *Enable Module* hides the field, stops validation and stops publishing messages.
- From the CLI: `bin/magento config:set acme_checkout_additional_data/checkout/is_required 1`.

## API: GraphQL and REST

### GraphQL

Every operation takes the **masked `cart_id`**, like the rest of Magento's cart API
(see [ADR 0004](docs/adr/0004-graphql-service-layer.md)). Customers must send `Authorization: Bearer <token>`.

**Query**

```graphql
query {
  checkoutAdditionalData(cart_id: "gIbR8P8emuOlC4agQJJcmBjME7PQaFpH") {
    value
    value_label
    is_enabled
    is_required
    label
    help_message
    options { value label }
  }
}
```

```json
{
  "data": {
    "checkoutAdditionalData": {
      "value": null,
      "value_label": null,
      "is_enabled": true,
      "is_required": false,
      "label": "Delivery instructions",
      "help_message": "Let us know how you would like to receive your order.",
      "options": [
        { "value": "front_door", "label": "Leave at the front door" },
        { "value": "reception", "label": "Deliver to reception / concierge" },
        { "value": "call_before", "label": "Call me before delivery" }
      ]
    }
  }
}
```

**Mutation**

```graphql
mutation {
  updateCheckoutAdditionalData(input: { cart_id: "gIbR8P8emuOlC4agQJJcmBjME7PQaFpH", value: "front_door" }) {
    success
    value
    checkout_additional_data { value value_label }
  }
}
```

```json
{ "data": { "updateCheckoutAdditionalData": {
  "success": true, "value": "front_door",
  "checkout_additional_data": { "value": "front_door", "value_label": "Leave at the front door" } } } }
```

An empty `value` (`""`) clears the data (when it is not required).

**Additional fields**

```graphql
{ cart(cart_id: "...") { checkout_additional_data { value value_label } } }
{ customer { orders { items { number checkout_additional_data { value value_label } } } } }
```

**Errors**

| Case | `extensions.category` | Message |
|------|------------------------|---------|
| Value not allowed | `graphql-input` | `The value "hack" is not allowed for "Delivery instructions".` |
| Required and empty | `graphql-input` | `"Delivery instructions" is a required field.` |
| Module disabled | `graphql-input` | `Checkout additional data is not available for this store.` |
| Empty `cart_id` | `graphql-input` | `Required parameter "cart_id" is missing.` |
| Unknown cart | `graphql-no-such-entity` | `Could not find a cart with ID "..."` |
| Another user's cart | `graphql-authorization` | `The current user cannot perform operations on cart "..."` |

### REST

| Method | Route | Access |
|--------|-------|--------|
| GET / PUT | `/rest/V1/carts/mine/acme-additional-data` | customer (token) |
| GET / PUT | `/rest/V1/guest-carts/:cartId/acme-additional-data` | guest (masked id) |
| GET | `/rest/V1/carts/:cartId/acme-additional-data` | admin (`Magento_Cart::manage`) |

```bash
curl -X PUT https://app.magentocustom.test/rest/V1/guest-carts/<maskedId>/acme-additional-data \
  -H 'Content-Type: application/json' -d '{"value":"reception"}'
```

The value is also exposed by `GET /rest/V1/orders/:id` as `extension_attributes.acme_additional_data`.

## RabbitMQ configuration

| Item | Value |
|------|-------|
| Connection | `amqp` (defined in `app/etc/env.php` → `queue.amqp`) |
| Exchange | `magento` (topic) |
| Topic / queue | `acme.checkout_additional_data.order_placed` |
| Consumer | `acme.checkout_additional_data.order_placed` |
| Message | `Acme\CheckoutAdditionalData\Api\Data\OrderPlacedMessageInterface` (`order_id`, `increment_id`, `value`) |

```php
// app/etc/env.php
'queue' => [
    'amqp' => ['host' => 'rabbitmq', 'port' => '5672', 'user' => 'guest', 'password' => 'guest', 'virtualhost' => '/'],
],
```

```bash
bin/magento queue:consumers:list | grep acme
bin/magento queue:consumers:start acme.checkout_additional_data.order_placed --max-messages=100
```

- Without `--max-messages` the consumer keeps listening indefinitely (daemon / supervisor mode).
- In production: `cron_consumers_runner` in `env.php`, or one supervised process per consumer.
- Log: `var/log/acme_checkout_additional_data.log`. RabbitMQ management UI in Warden: `https://rabbitmq.<domain>`.
- Idempotency: each order has at most one operation (`order_id` UNIQUE) and the consumer skips `complete` ones.

## Administration

- **Sales → Operations → Checkout Additional Data** (ACL `Acme_CheckoutAdditionalData::operations`): ID, order,
  email, total, order status, value, **processing status** (pending / processing / complete / failed), attempts,
  **error message**, created and **processed** dates. Text, range, status and date filters; sorting; paging;
  configurable columns; *View Order* action.
- **Order view**: "Checkout Additional Data" block with the label and the stored code, plus the
  "(processed asynchronously)" comment in the order history once the consumer has processed it.

## Running the tests

From the Magento root (with Warden: `warden shell`).

### Unit tests

```bash
vendor/bin/phpunit -c app/code/Acme/CheckoutAdditionalData/phpunit.xml.dist --testdox
```

They cover: Validator, Config, the allowed-values backend model, Builder, the services (customer and guest), the
order value reader, the GraphQL service and formatter, the publisher, the consumer, the processor and the observers.

### Integration tests

They use Magento's integration framework with **their own database and RabbitMQ virtual host**, so test messages
never reach the development consumer. One-time setup:

```bash
# MariaDB (as root)
CREATE DATABASE magento_integration_tests;
GRANT ALL PRIVILEGES ON magento_integration_tests.* TO 'magento'@'%';
# RabbitMQ
rabbitmqctl add_vhost magento_integration_tests
rabbitmqctl set_permissions -p magento_integration_tests guest ".*" ".*" ".*"
```

```bash
vendor/bin/phpunit -c app/code/Acme/CheckoutAdditionalData/Test/Integration/phpunit.xml.dist --testdox
```

- Sandbox parameters: `Test/Integration/etc/sandbox-install-config.php` (`ACME_IT_*` variables; defaults = Warden).
- The first run installs a sandbox (~10 min); later runs reuse it (`TESTS_CLEANUP=disabled`).
- They cover: Quote → Order and the extension attribute on `get`/`getList`, the server-side required rule, the
  service (persistence, invalid value, module disabled), the repository (CRUD, search, uniqueness), the queue
  (registration → consumer → idempotency → tampered message) and GraphQL through the real controller.

## PHPStan and coding standard

```bash
vendor/bin/phpstan analyse -c phpstan.neon.dist     # level 6, includes Magento's PHPStan configuration
vendor/bin/phpcs                                    # uses phpcs.xml.dist (Magento2 standard)
```

`phpcs.xml.dist` applies `Magento2` to `php, phtml, graphqls, xml` with two justified adjustments: no line-length
limit for XML (layouts/UI components with fully-qualified class names) and `snake_case` `cart_id` arguments, as in
the core.

## CI/CD

Workflow `.github/workflows/ci.yml`, triggered on **push** and **pull_request**.

```mermaid
flowchart LR
    A[Checkout] --> B[Install Composer<br/>dependencies]
    B --> C[PHP syntax<br/>validation]
    C --> D[PHPUnit<br/>unit]
    C --> E[PHPStan]
    C --> F[Magento coding<br/>standard]
    D & E & F --> G[Build Docker environment<br/>+ integration tests]
    G --> H{CI Result}
```

| Job | What it checks | How it reports |
|-----|----------------|----------------|
| Install Composer dependencies | `composer install` + `composer validate` | job log |
| PHP syntax validation | `php -l` over the whole module | annotation per file |
| PHPUnit (unit) | unit tests | testdox + JUnit artifact |
| PHPStan | static analysis, level 6 | PR annotations |
| Magento coding standard | PHPCS Magento2 | PR annotations (cs2pr) |
| Build Docker environment & integration tests | `docker/ci` (same versions as Warden) + integration tests | testdox + JUnit + service logs on failure |
| CI Result | aggregates every job | summary on the run page; fails if any job failed |

**Repository setup**

1. *Settings → Secrets and variables → Actions*: `MAGENTO_PUBLIC_KEY` and `MAGENTO_PRIVATE_KEY`
   (repo.magento.com access keys).
2. *Settings → Branches → Branch protection* for `main`: require the **CI Result** check, so a pull request
   cannot be merged when any validation fails.

Reproduce the `docker` job locally:

```bash
docker compose -f docker/ci/docker-compose.yml up -d --build --wait
docker compose -f docker/ci/docker-compose.yml exec php \
  vendor/bin/phpunit -c app/code/Acme/CheckoutAdditionalData/Test/Integration/phpunit.xml.dist
docker compose -f docker/ci/docker-compose.yml down -v
```

## Technical decisions

Summary; the details (context, alternatives and consequences) are in [`docs/adr/`](docs/adr/README.md).

| Decision | Why |
|----------|-----|
| Column on `quote`/`sales_order` + extension attribute + `fieldset.xml` ([0001](docs/adr/0001-persist-on-quote-and-order.md)) | Standard Quote → Order conversion mechanism, with no code and no SQL; a single value does not justify a dedicated table. |
| Validation on `sales_model_service_quote_submit_before` ([0002](docs/adr/0002-server-validation-observer.md)) | One observer covers every channel, instead of one plugin per payment endpoint. |
| Save on change + mixin that waits ([0003](docs/adr/0003-checkout-save-on-change.md)) | The quote always reflects the selection, and there are no plugins in the payment flow. |
| GraphQL with `cart_id` + dedicated service ([0004](docs/adr/0004-graphql-service-layer.md)) | Same contract and security as the core cart API; resolvers without logic. |
| Operations table as the source of truth ([0005](docs/adr/0005-queue-and-idempotency.md)) | Idempotency through a UNIQUE `order_id`, visible errors and a grid without complex joins. |
| CI split into jobs + Docker environment matching Warden ([0006](docs/adr/0006-ci-and-docker-environment.md)) | Each failure is identified by its job; integration runs are reproducible locally. |

## Known limitations

- **A single field**, of type select. Free text or several fields would require extending the model (see ADR 0001).
- **No automatic retry**: a `failed` operation is recorded but is not requeued automatically.
- If the merchant **removes an option** that a cart had already selected, that cart must pick another one before
  the order can be placed (the current configuration wins).
- The value is **not shown in emails** nor on the customer's order view in the storefront (admin/API only).
- The label shown in admin/API is resolved with the **current** configuration (the code is stored, not the label).
- Pull requests from **forks** do not receive the repo.magento.com secrets, so CI cannot install dependencies.
- Development environment: Warden 0.15 needs the Traefik override with Docker 29 (see Installation). On 2.4.9 the
  "Feed" indexers of `module-data-exporter` can corrupt the `system_config_snapshot` flag after a full
  `indexer:reindex` (`DELETE FROM flag WHERE flag_code='system_config_snapshot'` + `app:config:import`).

## Future improvements

- Retries with backoff, a **Retry** mass action in the grid and a dead-letter queue.
- Show the value in transactional emails, in the storefront "My Orders" page and in invoice PDFs.
- Also store the label on the order to preserve the historical text.
- Configurable field types (text, textarea, date) and several fields per store.
- API-functional tests (GraphQL/REST over HTTP) and MFTF/Playwright tests for the checkout.
- Consumer metrics (processed/failed) and alerts.
- Publish the module as a standalone Composer package with its own pipeline.
