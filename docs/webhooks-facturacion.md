# Webhooks de facturación

## Propósito

La API de facturación avisa al sistema cuando SUNAT cambia el estado de un
comprobante. Esto evita consultar la API continuamente. El webhook **no**
emite, anula ni reenvía comprobantes: solo actualiza el estado fiscal y crea
una notificación visible para administradores.

## Endpoint receptor

| Entorno | URL esperada |
| --- | --- |
| Local | `http://localhost/sistemap/public/webhooks/facturacion` |
| Producción | `https://adminvenami.com/webhooks/facturacion` |

El endpoint acepta únicamente `POST` y los eventos iniciales:

- `document.sent`
- `document.rejected`
- `document.timeout_sunat`

## Seguridad

La API firma el cuerpo crudo con el secreto de API de la empresa. El receptor
exige la cabecera `X-Signature` con el formato `sha256=<hmac>` y valida:

```php
$esperada = 'sha256=' . hash_hmac('sha256', $cuerpoCrudo, $apiSecret);
hash_equals($esperada, $firmaRecibida);
```

Un webhook con firma inválida recibe `401` y no modifica ventas. No copiar el
secreto en la URL, el código, formularios ni logs.

## Comportamiento de negocio

1. Se identifica la venta mediante `tipo_documento` + `document.id`, ya
   almacenados en `ventas.sunat_external_id`.
2. Se actualizan únicamente `sunat_estado` y `sunat_mensaje`.
3. Se registra una notificación idempotente sin almacenar el payload crudo.
4. Un rechazo o `document.timeout_sunat` muestra el botón **Reenviar** solo
   para administradores, si la alerta sigue siendo la más reciente y el estado
   local corresponde. El botón pide confirmación. El servidor consulta primero
   el estado actual en la API; solo reenvía si sigue rechazado o si está
   pendiente con código `SUNAT_TIMEOUT`. Tras la respuesta exitosa, la venta
   local pasa a `ENVIADO` mientras llega otro webhook.
5. Los eventos que no correspondan a una venta local quedan registrados como
   notificación sin vincular; nunca se enlazan por serie o importe de forma
   automática.

## Avisos Toast en el sistema

Mientras un administrador tenga el sistema abierto, el navegador mantiene una
conexión de eventos con el sistema. El receptor avisa en cuanto registra una
notificación nueva; la conexión revisa la base local cada medio segundo. Si el
hosting corta o almacena la transmisión, el navegador consulta cada dos
segundos como alternativa. Una boleta o factura
aceptada, rechazada o con timeout aparece como Toast. Al pulsarlo se abre la
notificación exacta. Los rechazos y timeout conservan la acción manual
**Reenviar** solo si sigue permitida por el estado actual. El Toast no ejecuta
esa acción ni consulta la API de facturación.

El aviso de aceptación desaparece después de diez segundos; el rechazo y el
timeout permanecen hasta que se cierren o se abra la notificación. El contador
del menú se actualiza con cada consulta. Si la pestaña está oculta, se consulta
de nuevo al volver a verla. No son notificaciones del sistema operativo: el
navegador debe tener abierta una pestaña del sistema.

En cPanel, comprobar que `text/event-stream` sale sin buffering ni compresión
intermedia. Cada pestaña visible de administrador ocupa una petición PHP
durante hasta veinte segundos; evaluar límites de procesos del plan de hosting
antes de ampliar el número de usuarios simultáneos. La consulta alternativa
funciona si el streaming no está disponible.

## Prueba local sin API externa

1. Aplicar `docs/migrations/2026-10-29-webhooks-facturacion.sql` únicamente
   en una base de pruebas con datos ficticios.
2. Configurar en el `.env` del entorno aislado el secreto sintético usado para
   firmar el ejemplo local. No usar credenciales de producción.
3. Enviar un `POST` a la URL local con un JSON sintético y una firma HMAC
   correcta calculada sobre los bytes exactos del JSON.
4. Confirmar que aparece una sola notificación y que la venta vinculada cambia
   solo de estado fiscal.
5. Repetir el mismo POST y confirmar que no se crea una alerta duplicada.
6. Alterar la firma y confirmar respuesta `401` sin cambios de base de datos.

No configurar `url_webhook` en la API ni ejecutar un reenvío durante estas
pruebas. Esa configuración debe hacerse después, con una URL HTTPS pública y
una autorización expresa.
