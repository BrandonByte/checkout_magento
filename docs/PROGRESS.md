# Progreso — Acme_CheckoutAdditionalData

> Archivo de seguimiento para retomar el desarrollo entre sesiones.
> Al retomar: leer este archivo, revisar la fase "EN CURSO" y continuar desde el primer item sin marcar.

## Contexto del entorno

- Proyecto Magento **2.4.9** (PHP 8.3) en Warden: `warden env up`, `warden shell`.
- URL: https://app.magentocustom.test (TRAEFIK_DOMAIN cambiado por el usuario el 2026-11-20; env Warden `magentocustom`)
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

### Fase 5 — Procesamiento asíncrono (RabbitMQ) ✅
- [x] Entidad Operation: `Api/Data/OperationInterface`, `OperationSearchResultsInterface`, `OperationRepositoryInterface`,
      `Model/Operation`, ResourceModel, Collection, `Model/OperationRepository`
- [x] Tabla `acme_checkout_additional_data_operation` (order_id UNIQUE + FK a sales_order, índices status/created_at)
- [x] `communication.xml`, `queue_publisher.xml`, `queue_topology.xml`, `queue_consumer.xml` (AMQP, exchange `magento`)
- [x] `Model/Queue/OrderPlacedPublisher` (crea operación `pending` y publica) + observer `checkout_submit_all_after`
      (se usa este evento y no `sales_model_service_quote_submit_success`: es el último de `placeOrder()`)
- [x] `Model/Queue/Consumer` (valida mensaje vs pedido, idempotencia por estado `complete`, registra error)
- [x] `Model/Queue/ProcessorInterface` + `Processor/AddOrderComment` (comentario interno en el historial del pedido)
- [x] Logger dedicado (virtualType Monolog) → `var/log/acme_checkout_additional_data.log`

### Fase 6 — Administración ✅ (falta prueba visual en navegador)
- [x] Menú Sales → Operations → Checkout Additional Data, ACL `Acme_CheckoutAdditionalData::operations`
- [x] Ruta admin + `Controller/Adminhtml/Operation/Index`
- [x] UI listing `acme_checkout_additional_data_operation_listing`: filtros (texto, rango, select, fechas),
      ordenamiento, paginación, bookmarks, columnas; join con `sales_order` (email, total, estado);
      acción "View Order"; `Model/Source/OperationStatus`

### Fase 7 — Tests ⏳ SIGUIENTE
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
- 2026-11-20: Fase 5 y 6 completas (sin commit; el usuario revisará/probará).
  * E2E cola: pedido con valor → operación `pending` + 1 mensaje en RabbitMQ → consumer → `complete`,
    comentario "Delivery instructions: Deliver to reception / concierge (processed asynchronously)" en el pedido.
    Pedido sin valor → no se publica.
  * Casos borde (mensajes publicados a mano): duplicado → "already processed, skipped" (sigue 1 comentario);
    valor que no coincide con el pedido → `failed` con error; order_id 0 → error en log.
  * Grid: componente se construye; data provider con filtro `status=failed` + orden por fecha devuelve la fila
    con columnas del join. Menú, ruta y ACL verificados. phpcs: 0 issues.
  * Probar consumer: `bin/magento queue:consumers:start acme.checkout_additional_data.order_placed --max-messages=10`
    (usar `--max-messages`, si no se queda escuchando indefinidamente).
- ⚠️ ENTORNO (hallazgos 2026-11-20):
  1. Al renombrar el env a `magentocustom` la BD es nueva: se perdieron los datos de prueba anteriores.
     Se recreó el producto `acme-test-product` (id 1). Pedidos actuales: 000000001 (reception), 000000002 (sin valor).
  2. BUG del core (magento/module-data-exporter, indexers "Feed"): cada `indexer:reindex` completo escribe
     `{"lockedBy":"full reindex(legacy)(PID)"}` en el flag `system_config_snapshot` → todas las peticiones fallan con
     "The configuration file has changed". Arreglo: `DELETE FROM flag WHERE flag_code='system_config_snapshot';`
     y `bin/magento app:config:import`. (No es del módulo.)
  3. Traefik 2.2.11 sigue sin conectar: Docker 29.9.3 exige API mínima 1.40 y Traefik 2.2 usa una más vieja.
     Solución: actualizar Warden (trae Traefik nuevo) o en `/etc/docker/daemon.json` poner
     `{"min-api-version": "1.24"}` y reiniciar Docker; luego `warden svc up`.
  4. `kill` de una tarea `warden env exec` NO mata el proceso dentro del contenedor (quedó un consumer vivo).
- 2026-11-20: ✅ TRAEFIK RESUELTO. Causa: Warden 0.15.0 usa `traefik:2.2`, incompatible con Docker 29.9.3.
  Solución: override global `~/.warden/docker-compose.yml` con `services.traefik.image: traefik:v2.11`
  (v2.11.63; negocia API 1.56 y mantiene la sintaxis v2 de HostRegexp que usan las labels de Warden; NO usar v3)
  + `warden svc up`. Verificado desde el host: tienda, producto, JS del módulo, admin, RabbitMQ y dashboard → 200.
  Ya se puede hacer la prueba visual de checkout (Fase 3) y del grid (Fase 6).
