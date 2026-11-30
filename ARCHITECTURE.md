# Arquitectura y Documentación Técnica de Bridge PrestaShop

Documento de referencia para desarrolladores con la descripción de la arquitectura, flujo de ejecución y el catálogo completo de funciones implementadas en el módulo `bridgeprestashop`.

---

## 🏗️ 1. Arquitectura General y Flujo de Datos

El módulo sigue una arquitectura por capas desacoplada que garantiza que el proceso de checkout del comprador nunca se interrumpa ni se vuelva lento si el servicio de terceros experimenta demoras o fallos.

```
 [ Comprador finaliza pedido ]
               │
               ▼
   Hook: actionValidateOrder
               │
               ▼
┌────────────────────────────────────────────────────────┐
│ BridgePrestashop::hookActionValidateOrder()            │
└──────────────────────┬─────────────────────────────────┘
                       │
                       ▼
┌────────────────────────────────────────────────────────┐
│ OrderEventHandler::handleOrderCreated()                │
│  - Valida si el módulo está activo                     │
│  - Try/Catch global para proteger el checkout          │
└──────────────────────┬─────────────────────────────────┘
                       │
                       ▼
┌────────────────────────────────────────────────────────┐
│ OrderPayload::fromOrder()                              │
│  - Construye el JSON estandarizado con DTO             │
│  - Genera UUIDv4 único de entrega                      │
└──────────────────────┬─────────────────────────────────┘
                       │
                       ▼
┌────────────────────────────────────────────────────────┐
│ WebhookSender::send()                                  │
│  - Genera cabeceras (X-Bridge-Delivery, Timestamp)     │
│  - Calcula firma digital HMAC-SHA256                   │
│  - Envía POST vía GuzzleHttp (o fallback a cURL)       │
│  - Controla Timeout (por defecto 5s)                   │
└──────────────────────┬─────────────────────────────────┘
                       │
                       ▼
┌────────────────────────────────────────────────────────┐
│ BridgeLogger::log()                                    │
│  - Registra código HTTP y tiempo de respuesta en       │
│    PrestaShopLogger (Parámetros Avanzados > Registros) │
└────────────────────────────────────────────────────────┘
```

---

## 📁 2. Estructura de Archivos

```text
bridgeprestashop/
├── bridgeprestashop.php          # Clase principal del módulo y registro de hooks
├── composer.json                 # Definición de dependencias y autoloading PSR-4
├── index.php                     # Archivo de protección de navegación directa
├── README.md                     # Guía de instalación, payloads y ejemplos receptores
├── ARCHITECTURE.md               # Esta documentación técnica
└── src/
    ├── Config/
    │   └── ModuleConfig.php      # Constantes y gestión de configuración persistente
    ├── DTO/
    │   ├── PayloadInterface.php        # Contrato base para payloads de webhook
    │   ├── OrderPayload.php            # DTO de pedidos (order.created, order.status_updated, order.cancelled)
    │   ├── OrderReturnPayload.php      # DTO de devoluciones (order_return.created)
    │   ├── CustomerPayload.php         # DTO de clientes (customer.created)
    │   └── CustomerMessagePayload.php  # DTO de mensajes de cliente (customerMessage.created)
    ├── Enum/
    │   └── TipoPruebas.php       # Casos y etiquetas para el banco de pruebas interactivo
    ├── Handler/
    │   ├── OrderEventHandler.php               # Procesador de pedidos y cancelaciones
    │   ├── OrderReturnEventHandler.php         # Procesador de devoluciones de mercancía
    │   ├── CustomerEventHandler.php            # Procesador de registro de clientes
    │   └── CustomerMessageEventHandler.php     # Procesador de mensajes de contacto de pedidos
    ├── HttpClient/
    │   └── WebhookSender.php     # Cliente de transporte HTTP (Guzzle/cURL) y firmas HMAC
    └── Logger/
        └── BridgeLogger.php      # Canal de logging integrado en PrestaShop
```

---

## 🛠️ 3. Catálogo Detallado de Clases y Métodos

### 3.1. `BridgePrestashop` (`bridgeprestashop.php`)

Clase central que hereda de `Module` e interactúa con el ecosistema de PrestaShop.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct()` | Público | Define el identificador técnico (`bridgeprestashop`), versión (`1.0.0`), pestaña de administración y compatibilidad mínima con PrestaShop 9.0.0+. |
| `install()` | Público | Registra los hooks requeridos (`actionValidateOrder`, `actionOrderStatusPostUpdate`, `actionCartSave`, `actionCustomerAccountAdd`, `actionObjectCustomerMessageAddAfter`, `actionOrderReturn`, `actionObjectOrderReturnAddAfter`) e inicializa las opciones por defecto en la base de datos. |
| `uninstall()` | Público | Limpia las opciones del módulo en la tabla `ps_configuration` y completa la desinstalación. |
| `getContent()` | Público | Orquesta la pantalla del Backoffice: captura envíos de formulario, ejecuta pruebas manuales según el evento elegido y renderiza la vista. |
| `hookActionValidateOrder(array $params)` | Público | Escucha el hook disparado tras crear y validar un pedido en la tienda y lo delega a `OrderEventHandler`. |
| `hookActionOrderStatusPostUpdate(array $params)` | Público | Escucha cambios en el estado de un pedido (incluyendo cancelaciones) y lo delega a `OrderEventHandler`. |
| `hookActionCustomerAccountAdd(array $params)` | Público | Escucha la creación/registro de un nuevo cliente y lo delega a `CustomerEventHandler`. |
| `hookActionObjectCustomerMessageAddAfter(array $params)` | Público | Escucha la adición de mensajes directos de clientes en pedidos y lo delega a `CustomerMessageEventHandler`. |
| `hookActionOrderReturn(array $params)` | Público | Escucha la solicitud de devolución enviada por un comprador desde su cuenta y lo delega a `OrderReturnEventHandler`. |
| `hookActionObjectOrderReturnAddAfter(array $params)` | Público | Escucha la persistencia del objeto `OrderReturn` en base de datos y lo delega a `OrderReturnEventHandler`. |
| `processConfiguration()` | Privado | Sanitiza y persiste los valores enviados en el formulario del Backoffice (URL, token, timeout, switches). |
| `processTestWebhook(TipoPruebas $tipoPrueba)` | Privado | Envía un payload de prueba síncrono al endpoint configurado según el tipo seleccionado y devuelve un banner contextual con el código HTTP y milisegundos transcurridos. |
| `renderConfigurationForm()` | Privado | Construye el formulario visual usando el `HelperForm` oficial e inyecta el menú desplegable en el pie del panel. |
| `renderTestDropdownHtml()` | Privado | Renderiza el componente interactivo Bootstrap Dropdown (`dropup`) con las opciones de prueba de los 6 eventos. |

---

### 3.2. `BridgePrestashop\Config\ModuleConfig` (`src/Config/ModuleConfig.php`)

Maneja de forma tipada y centralizada las claves en la tabla `ps_configuration`.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `installDefaults()` | Estático | Guarda los valores iniciales predeterminados (timeout = 5s, SSL = true, token aleatorio generado). |
| `uninstall()` | Estático | Elimina todas las variables de configuración asociadas al módulo. |
| `isEnabled()` | Estático | Devuelve `true` si el switch del módulo está encendido. |
| `getWebhookUrl()` | Estático | Retorna la URL del webhook configurada. |
| `getSecretToken()` | Estático | Retorna la clave secreta compartida utilizada para la firma HMAC y el Bearer token. |
| `getTimeout()` | Estático | Retorna el tiempo máximo de espera en segundos para la conexión HTTP. |
| `isVerifySsl()` | Estático | Indica si se debe validar el certificado TLS/SSL del servidor de destino. |
| `shouldNotifyOrders()` | Estático | Indica si se deben notificar los pedidos/órdenes (`order.created`). Si está desactivado, los eventos de órdenes se descartan inmediatamente. |
| `shouldNotifyStatusChange()` | Estático | Indica si se deben notificar cambios de estado además de la creación. |
| `shouldNotifyCancellations()` | Estático | Indica si se deben notificar cancelaciones de pedidos (`order.cancelled`). |
| `shouldNotifyReturns()` | Estático | Indica si se deben notificar devoluciones de pedidos (`order_return.created`). |
| `shouldNotifyCustomerRegistration()` | Estático | Indica si se deben notificar los registros de nuevos clientes (`customer.created`). |
| `shouldNotifyCustomerMessage()` | Estático | Indica si se deben notificar los mensajes de clientes referentes a pedidos (`customerMessage.created`). |
| `shouldLogRequests()` | Estático | Indica si se deben almacenar registros de auditoría en PrestaShop. |
| `generateRandomToken(int $bytes = 32)` | Estático | Genera un token hexadecimal criptográficamente seguro usando `random_bytes()`. |

---

### 3.3. `BridgePrestashop\DTO\PayloadInterface` (`src/DTO/PayloadInterface.php`)

Contrato común para cualquier payload transmisible vía Webhook.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `toArray()` | Público | Retorna el payload como array asociativo. |
| `toJson()` | Público | Serializa el payload a formato JSON con opciones unescaped unicode y slashes. |
| `getEventName()` | Público | Retorna el nombre técnico del evento (`order.created`, `customer.created`, etc.). |
| `getEventId()` | Público | Retorna el UUIDv4 único del evento para trazabilidad e idempotencia. |

---

### 3.4. `BridgePrestashop\Enum\TipoPruebas` (`src/Enum/TipoPruebas.php`)

Enum tipado en PHP 8.1+ que cataloga los tipos de prueba emitibles desde el Backoffice.

| Caso / Valor | Evento Webhook Asociado | Descripción |
| :--- | :--- | :--- |
| `PEDIDO_NUEVO` (`'pedido_nuevo'`) | `order.created` | Simula la confirmación y pago de una nueva orden. |
| `PEDIDO_MODIFICADO` (`'pedido_modificado'`) | `order.status_updated` | Simula la actualización de estado de una orden existente. |
| `PEDIDO_CANCELADO` (`'pedido_cancelado'`) | `order.cancelled` | Simula el cambio de orden a estado Cancelado. |
| `DEVOLUCION_PEDIDO` (`'devolucion_pedido'`) | `order_return.created` | Simula una solicitud de devolución de mercancía con artículos asociados. |
| `CLIENTE_NUEVO` (`'cliente_nuevo'`) | `customer.created` | Simula el registro de una cuenta de cliente. |
| `MENSAJE_CLIENTE` (`'mensaje_cliente'`) | `customerMessage.created` | Simula el envío de un mensaje de contacto directo del comprador. |
| `label(): string` | - | Retorna la descripción legible del evento para alertas y banners del Backoffice. |

---

### 3.5. `BridgePrestashop\DTO\OrderPayload` (`src/DTO/OrderPayload.php`)

Encapsula y normaliza los datos del pedido en un formato JSON listo para consumo externo. Implementa `PayloadInterface`.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct(array $data)` | Público | Inicializa el DTO con la estructura de datos procesada. |
| `fromOrder(Order $order, string $eventName)` | Estático | Extrae la información completa del pedido: cliente enriquecido con tipo y grupos, totales, desglose de impuestos, direcciones normalizadas, método de pago, transportista y detalle de productos. Soporta eventos `order.created`, `order.status_updated` y `order.cancelled`. |
| `createTestPayload(string $eventName)` | Estático | Genera un payload representativo simulado (sin consultar base de datos real) para verificar la conexión desde el Backoffice según el evento solicitado. |
| `toArray()` | Público | Devuelve la representación en array asociativo de PHP. |
| `toJson()` | Público | Serializa los datos a JSON preservando acentos y caracteres especiales (`JSON_UNESCAPED_UNICODE \| JSON_UNESCAPED_SLASHES`). |
| `getEventName()` | Público | Retorna el nombre del evento. |
| `getEventId()` | Público | Retorna el UUIDv4 del evento. |
| `formatAddress(Address $address, int $idLang)` | Privado | Extrae y estandariza los campos de una dirección (calle, ciudad, estado, país, teléfonos, etc.). |
| `generateUuidV4()` | Privado | Genera un identificador único global (UUID versión 4) para asegurar idempotencia en el sistema receptor. |

---

### 3.6. `BridgePrestashop\DTO\OrderReturnPayload` (`src/DTO/OrderReturnPayload.php`)

Encapsula y normaliza los datos de solicitudes de devolución de mercancía (`OrderReturn`). Implementa `PayloadInterface`.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct(array $data)` | Público | Inicializa el DTO con los datos de la devolución. |
| `fromOrderReturn(OrderReturn $orderReturn, string $eventName)` | Estático | Normaliza la devolución: estado (`OrderReturnState`), motivo (`question`), orden relacionada, comprador y detalle de productos devueltos (`returned_items`). |
| `createTestPayload(string $eventName)` | Estático | Genera un payload representativo simulado de devolución con productos de muestra. |
| `toArray()` | Público | Devuelve la representación en array asociativo de PHP. |
| `toJson()` | Público | Serializa los datos a JSON. |
| `getEventName()` | Público | Retorna el nombre del evento (`order_return.created`). |
| `getEventId()` | Público | Retorna el identificador del evento (`ret_<id>_<timestamp>`). |

---

### 3.7. `BridgePrestashop\DTO\CustomerPayload` (`src/DTO/CustomerPayload.php`)

Encapsula y normaliza los datos de un cliente registrado. Implementa `PayloadInterface`.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct(array $data)` | Público | Inicializa el DTO con la estructura de datos procesada. |
| `fromCustomer(Customer $customer, string $eventName)` | Estático | Extrae los datos del cliente: datos personales, de contacto, de empresa/B2B (siret, ape, website), estado de cuenta, grupo predeterminado y grupos asociados. |
| `createTestPayload(string $eventName)` | Estático | Genera un payload representativo simulado de nuevo cliente. |
| `toArray()` | Público | Devuelve la representación en array asociativo de PHP. |
| `toJson()` | Público | Serializa los datos a JSON. |
| `getEventName()` | Público | Retorna el nombre del evento (`customer.created`). |
| `getEventId()` | Público | Retorna el UUIDv4 del evento. |

---

### 3.8. `BridgePrestashop\DTO\CustomerMessagePayload` (`src/DTO/CustomerMessagePayload.php`)

Encapsula y normaliza los mensajes enviados por clientes respecto a sus pedidos. Implementa `PayloadInterface`.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct(array $data)` | Público | Inicializa el DTO con la estructura de mensaje procesada. |
| `fromCustomerMessagePayload(CustomerMessage $message, string $eventName)` | Estático | Extrae el contenido del mensaje, IP, datos del comprador, orden vinculada y metadatos de hilo de conversación. |
| `createTestPayload(string $eventName)` | Estático | Genera un payload simulado de mensaje de cliente sin dependencias de base de datos. |
| `toArray()` | Público | Devuelve la representación en array asociativo de PHP. |
| `toJson()` | Público | Serializa los datos a JSON. |
| `getEventName()` | Público | Retorna el nombre del evento (`customerMessage.created`). |
| `getEventId()` | Público | Retorna el identificador del evento (`msg_<id>_<timestamp>`). |

---

### 3.9. `BridgePrestashop\HttpClient\WebhookSender` (`src/HttpClient/WebhookSender.php`)

Encargado del transporte HTTP, cálculo de seguridad criptográfica y tolerancia a fallos.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `send(PayloadInterface $payload, ?int $entityId)` | Público | Encola la petición vía `register_shutdown_function` para despacho no bloqueante post-respuesta HTTP al comprador. |
| `sendSync(PayloadInterface $payload, ?int $entityId)` | Público | Envío síncrono bloqueante utilizado por las pruebas de Backoffice para retornar código HTTP y duración de inmediato. |
| `sendTest(TipoPruebas $tipoPrueba)` | Público | Despacha la prueba síncrona según el caso seleccionado (`match`) y retorna métricas de latencia y estado. |
| `executeRequest(...)` | Público | Ejecuta el HTTP request (Guzzle o cURL) y registra los logs en PrestaShop. |
| `sendWithGuzzle(...)` | Privado | Envía vía `GuzzleHttp\Client` nativo de Symfony / PrestaShop 9. |
| `sendWithCurl(...)` | Privado | Fallback nativo utilizando la extensión `cURL`. |

---

### 3.10. `BridgePrestashop\Handler\OrderEventHandler` (`src/Handler/OrderEventHandler.php`)

Capa intermedia de control para procesar los eventos de negocio de pedidos y cancelaciones.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct(?WebhookSender $sender = null)` | Público | Permite inyección de dependencias para el cliente HTTP. |
| `handleOrderCreated(array $params)` | Público | Procesa `actionValidateOrder`, construye el payload y solicita el envío protegido con `try/catch`. |
| `handleOrderStatusUpdated(array $params)` | Público | Procesa `actionOrderStatusPostUpdate`. Si el estado coincide con `PS_OS_CANCELED`, dispara `order.cancelled`; de lo contrario, dispara `order.status_updated`. |

---

### 3.11. `BridgePrestashop\Handler\OrderReturnEventHandler` (`src/Handler/OrderReturnEventHandler.php`)

Capa intermedia de control para procesar solicitudes de devolución de mercancía.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct(?WebhookSender $sender = null)` | Público | Permite inyección de dependencias para el cliente HTTP. |
| `handleOrderReturn(array $params)` | Público | Captura `actionOrderReturn` y `actionObjectOrderReturnAddAfter`, valida la instancia de `OrderReturn` y despacha `order_return.created`. |

---

### 3.12. `BridgePrestashop\Handler\CustomerEventHandler` (`src/Handler/CustomerEventHandler.php`)

Capa intermedia de control para procesar los eventos de registro de usuarios.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct(?WebhookSender $sender = null)` | Público | Permite inyección de dependencias para el cliente HTTP. |
| `handleCustomerCreated(array $params)` | Público | Procesa `actionCustomerAccountAdd`, construye `CustomerPayload` y despacha `customer.created`. |

---

### 3.13. `BridgePrestashop\Handler\CustomerMessageEventHandler` (`src/Handler/CustomerMessageEventHandler.php`)

Capa intermedia de control para mensajes de clientes referentes a pedidos.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `__construct(?WebhookSender $sender = null)` | Público | Permite inyección de dependencias para el cliente HTTP. |
| `handleCustomerMessageCreated(array $params)` | Público | Procesa `actionObjectCustomerMessageAddAfter`. Descarta mensajes de empleados (`id_employee > 0`) y despacha `customerMessage.created`. |

---

### 3.14. `BridgePrestashop\Logger\BridgeLogger` (`src/Logger/BridgeLogger.php`)

Auditoría y trazabilidad en el Backoffice.

| Método | Tipo | Descripción |
| :--- | :--- | :--- |
| `log(string $message, int $severity, ?int $orderId)` | Estático | Guarda un registro en la tabla `ps_log` con prefijo `[BridgePrestashop]`. |
| `info(string $message, ?int $orderId)` | Estático | Registra envíos exitosos con tiempo de respuesta y código HTTP 2xx. |
| `warning(string $message, ?int $orderId)` | Estático | Registra alertas menores o configuración incompleta. |
| `error(string $message, ?int $orderId)` | Estático | Registra fallos de conexión, respuestas HTTP 4xx/5xx o timeouts. |

---

## 🛡️ 4. Principios y Buenas Prácticas Aplicadas

1. **No-Bloqueo de Checkout:** Ningún fallo externo (sitio caído, error 500, timeout) interrumpe la confirmación de compra del cliente en la tienda gracias a bloques `try/catch` globales y timeouts estrictos.
2. **Idempotencia:** Cada entrega lleva un `event_id` único en cabecera y en el cuerpo para que el receptor pueda descartar duplicados ante reintentos.
3. **Autenticación Doble:** Soporte simultáneo para `Authorization: Bearer <token>` y firma de integridad `X-Bridge-Signature: sha256=<hash>`.
4. **Compatibilidad Nativa PS9:** Compatible con PHP 8.1+, PHP 8.2 y PHP 8.3 con tipado estricto (`declare(strict_types=1);`) y namespaces PSR-4.
