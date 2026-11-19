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

### Fase 3 — Checkout frontend ⏳
- [ ] `Model/Checkout/ConfigProvider` + di frontend
- [ ] `view/frontend/layout/checkout_index_index.xml`
- [ ] Componente JS + template KO + validación cliente
- [ ] Guardado vía REST al cambiar (`/V1/carts/mine|guest-carts/:id/acme-additional-data`)
- [ ] Mixin place-order: espera a que termine el guardado pendiente antes de colocar el pedido
- [ ] Validador cliente registrado en `Magento_Checkout/js/model/payment/additional-validators`
- [ ] i18n `en_US.csv`, `es_MX.csv`
- [ ] Vista del pedido (admin) con ViewModel

### Fase 4 — GraphQL
- [ ] `etc/schema.graphqls`
- [ ] Resolvers query y mutation (delegan al servicio)

### Fase 5 — Procesamiento asíncrono (RabbitMQ)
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
