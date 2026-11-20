# Progreso — Acme_CheckoutAdditionalData

> Archivo de seguimiento para retomar el desarrollo entre sesiones.
> Al retomar: leer este archivo, revisar la fase "EN CURSO" y continuar desde el primer item sin marcar.

## Contexto del entorno

- Proyecto Magento **2.4.9** (PHP 8.3) en Warden: `warden env up`, `warden shell`.
- URL: https://app.checkout_magento.test
- Servicios: MariaDB 10.6, OpenSearch 2.12, Redis 7.2, RabbitMQ 3.13, Varnish 7.5.
- Magento ya instalado (`app/etc/env.php` con AMQP configurado).
- Módulo: `app/code/Acme/CheckoutAdditionalData` (`Acme_CheckoutAdditionalData`).
- Repo Git: raíz del proyecto (vendor/, generated/, var/ ignorados).

## Decisiones de diseño (resumen; detalle en docs/adr/)

| Tema | Decisión |
|------|----------|
| Dato capturado | Un campo `value` (select con opciones configurables en admin, dynamic rows) |
| Config paths | `acme_checkout_additional_data/general/enabled`, `.../checkout/{enabled,is_required,label,help_message,allowed_values}` |
| Persistencia | Columna `acme_additional_data` varchar(64) en `quote` y `sales_order` (declarative schema) + extension attribute en `OrderInterface` |
| Quote → Order | `fieldset.xml` copia a extension attribute del order → plugin `beforeSave` de OrderRepository lo escribe en la columna |
| Servicio | `Api\AdditionalDataManagementInterface` (+ Guest con masked id). Validación en `Model\Validator` |
| Checkout | Componente UI en paso de pago (`afterMethods`), config vía `ConfigProviderInterface`, guarda en quote al cambiar (REST); mixin de place-order espera el guardado pendiente |
| Validación servidor | Observer `sales_model_service_quote_submit_before` (cubre storefront, REST y GraphQL) + validación en el servicio al guardar. Sin plugins en el flujo de pago |
| GraphQL | `checkoutAdditionalData(cart_id)` / `updateCheckoutAdditionalData(input)`; resolvers delegan al servicio |
| Cola | Topic `acme.checkout_additional_data.order_placed`, AMQP, observer `sales_model_service_quote_submit_success` |
| Idempotencia | Tabla `acme_checkout_additional_data_operation` con `order_id` UNIQUE + estado |
| Admin | Grid UI component en Sales → Checkout Additional Data Operations; valor visible en vista de pedido (ViewModel) |

## Fases

### Fase 1 — Esqueleto, repo y configuración ✅
- [x] `.gitignore` + `git init`
- [x] `registration.php`, `etc/module.xml`, `composer.json` del módulo
- [x] `etc/acl.xml`, `etc/adminhtml/system.xml`, `etc/config.xml`
- [x] `Model/Config.php` (lectura de configuración, sin valores hardcodeados)
- [x] Backend/source model para valores permitidos (dynamic rows)
- [x] Data patch con valores por defecto
- [x] `setup:upgrade` y verificación en admin

### Fase 2 — Service contracts y persistencia ✅
- [x] `Api/Data/AdditionalDataInterface` + `OptionInterface` + DTOs (`Model/Data/*`)
- [x] `Api/AdditionalDataManagementInterface` + `GuestAdditionalDataManagementInterface`
- [x] `Model/Validator` (InputException con mensajes traducibles) + `Model/AdditionalDataBuilder`
- [x] `etc/db_schema.xml` (quote, sales_order) + whitelist
- [x] `etc/extension_attributes.xml` (OrderInterface)
- [x] `etc/fieldset.xml` Quote → Order
- [x] Plugin OrderRepository (get/getList hidratan; beforeSave persiste la columna)
- [x] Observer `sales_model_service_quote_submit_before` = validación servidor para TODOS los canales
- [x] `etc/webapi.xml` (mine, guest, admin GET)

### Fase 3 — Checkout frontend ✅ (falta prueba visual en navegador)
- [x] `Model/Checkout/ConfigProvider` + `etc/frontend/di.xml` (CompositeConfigProvider)
- [x] `view/frontend/layout/checkout_index_index.xml` (región `beforeMethods` del paso de pago)
- [x] Componente JS `js/view/additional-data` + modelo `js/model/additional-data` + template KO
- [x] Guardado vía REST al cambiar (mine / guest-carts) con manejo de error del servidor
- [x] Mixin `Magento_Checkout/js/action/place-order`: espera el guardado pendiente
- [x] Validador cliente registrado en `additional-payment-validators`
- [x] i18n `en_US.csv`, `es_MX.csv`
- [x] Vista del pedido (admin): bloque en `order_additional_info` + `ViewModel/Order/AdditionalData`
- [ ] **Prueba visual en navegador** (bloqueada por entorno, ver bitácora)

### Fase 4 — GraphQL ✅
- [x] `etc/schema.graphqls`: `checkoutAdditionalData(cart_id)`, `updateCheckoutAdditionalData(input)`,
      campos `Cart.checkout_additional_data` y `CustomerOrder.checkout_additional_data`
- [x] `Model/GraphQl/CartAdditionalDataService` (contexto vía `GetCartForUser`, mapeo de excepciones) + `Formatter`
- [x] Resolvers delgados (`Model/Resolver/*`) sin lógica de negocio
- [ ] Probar `CustomerOrder.checkout_additional_data` con un pedido de cliente (pendiente, Fase 7)

### Fase 5 — Procesamiento asíncrono (RabbitMQ) ⏳ SIGUIENTE
- [ ] Entidad Operation: interface, modelo, resource, collection, repository
- [ ] `communication.xml`, `queue_publisher.xml`, `queue_topology.xml`, `queue_consumer.xml`
- [ ] Publisher + observer `sales_model_service_quote_submit_success`
- [ ] Consumer (validación, procesamiento, logging, idempotencia)
- [ ] Logger dedicado (`var/log/acme_checkout_additional_data.log`)

### Fase 6 — Administración
- [ ] Menú + ACL + controller index
- [ ] UI listing (filtros, ordenamiento, paginación)

### Fase 7 — Tests
- [ ] Unit: Validator, Config, Management, GraphQL services, Consumer
- [ ] Integration: persistencia, Quote→Order, Repository, API, consumer
- [ ] `phpunit.xml.dist` del módulo

### Fase 8 — Calidad, CI y documentación
- [ ] `phpstan.neon`, configuración PHPCS (Magento2 standard)
- [ ] `.github/workflows/ci.yml`
- [ ] `README.md` completo
- [ ] `docs/adr/*.md`

## Bitácora

- 2026-11-18: Magento 2.4.9 copiado a webroot e instalado. Plan creado. Inicia Fase 1.
- 2026-11-18: Fase 1 completa. Módulo habilitado, config admin verificada (estructura + validación backend),
  data patch siembra 3 valores (front_door, reception, call_before). phpcs Magento2: 0 errores
  (1 warning de longitud en system.xml por el nombre de clase del frontend_model, aceptado).
  Nota: tras el data patch hay que hacer `bin/magento cache:flush config` para ver los valores.
- 2026-11-18: Fase 2 completa. REST probado (guest): GET/PUT válido/inválido/vacío, carrito inexistente, mine sin token.
  Copia Quote→Order verificada (fieldset → ext attr → beforeSave → columna). Falta prueba e2e de place order (Fase 7).
- ⚠️ ENTORNO: Traefik de Warden (v2.2.11) no conecta con Docker ("Provider connection error") → el sitio da 404 en el
  navegador. Probar mientras tanto con `warden env exec php-fpm curl -H "Host: app.checkout_magento.test"
  -H "X-Forwarded-Proto: https" http://nginx/...`. Solución probable: actualizar Warden (`warden svc pull && warden svc up`)
  o compatibilidad de API de Docker. Resolver antes de la Fase 3 (prueba visual del checkout).
- 2026-11-19: Fase 3 y 4 completas (sin commit, el usuario las revisará/probará primero).
  * E2E REST invitado: pedidos 000000001 (sin valor), 000000002 (reception), 000000004 (call_before);
    con `is_required=1` y sin valor el pedido se rechaza: "Delivery instructions" is a required field.
  * Checkout renderizado (curl con sesión): jsLayout incluye componente + validador; `window.checkoutConfig`
    incluye `acmeCheckoutAdditionalData`; mixin presente en requirejs-config.
  * GraphQL probado: query, mutation válida/inválida, `cart.checkout_additional_data`, carrito inexistente,
    cart_id vacío, cliente (token) y guest leyendo carrito de cliente → graphql-authorization.
  * phpcs Magento2 en php/phtml/graphqls: 0 issues (solo warnings de longitud en XML de layout/di).
- ⚠️ ENTORNO (hallazgos 2026-11-19):
  1. Existía `generated/metadata` (setup:di:compile) → Magento ignoraba di.xml nuevos. Se borró `generated/*`.
     En modo developer NO compilar; si se compila, volver a borrar `generated/metadata` tras cambiar di.xml.
  2. Base URL quedó en `http://localhost/` y NO se puede poner `https://app.checkout_magento.test/`:
     Magento rechaza el guion bajo en el hostname. Solución: cambiar `TRAEFIK_DOMAIN=checkout-magento.test`
     en `.env`, `warden env up`, y `bin/magento config:set web/{unsecure,secure}/base_url https://app.checkout-magento.test/`.
  3. Traefik sigue sin conectar con Docker (ver arriba).
  Para pruebas por CLI se usa `curl -H "Host: localhost" http://nginx/...` dentro de php-fpm.
- Datos de prueba creados: producto simple `acme-test-product` (id 1, stock 100), clientes `acme.test.*@example.com`
  (password `Passw0rd!Acme`), pedidos 1–4.
