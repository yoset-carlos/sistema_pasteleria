# Informe de seguridad del sistema MYN

Fecha: 28 de octubre de 2026. Revisión estática del MVC PHP activo y del JavaScript del POS. No se ejecutaron pruebas de intrusión. Los hallazgos son independientes del rediseño funcional y no se corrigieron.

## Estado actual

| Área | Evidencia y estado |
| --- | --- |
| Autenticación | `Usuario::create` y `updatePassword` usan `password_hash` (`app/models/Usuario.php:30,41`); el login usa `password_verify` y regenera el ID de sesión (`app/controllers/AuthController.php:35,42`). El logout destruye la sesión (`app/controllers/AuthController.php:57-62`). La cookie es HttpOnly, SameSite=Lax y Secure bajo HTTPS (`app/core/Session.php:8-27`). No se observa expiración por inactividad ni límite de intentos en el MVC activo. |
| Autorización | `Auth::requireRole` valida roles en el servidor (`app/core/Auth.php:37`). Los permisos nuevos de Facturación se consultan en el servidor (`app/core/Auth.php:5-18`). La cobertura de controladores antiguos es desigual; ver hallazgos. |
| CSRF | Login, caja, usuarios y varias acciones de configuración verifican token. `PosController::procesar_venta` y algunas acciones de recetas no lo verifican (`app/controllers/PosController.php:85`, `app/controllers/RecetasController.php:38,50`). La nueva emisión independiente sí verifica token y nonce. |
| XSS | Varias vistas escapan salida con `htmlspecialchars`. El POS también inserta texto dinámico con `innerHTML` (`public/assets/js/pos.js:706,715,727`); requiere revisar el origen y saneamiento de esos valores. |
| Inyección SQL | La mayoría de modelos revisados usa consultas preparadas. `RecetasController::editar` interpola un parámetro de ruta en SQL (`app/controllers/RecetasController.php:21`). |
| Secretos | `app/config/config.php:31-35` contiene credenciales y token de una API en texto claro. No se incluyen los valores en este informe. No se confirmó si están presentes en un repositorio remoto. |
| Aislamiento entre negocios | El MVC revisado usa una base configurada de forma global y un identificador de empresa para la API (`app/config/config.php:11-14,37`). El usuario confirmó una base de datos por negocio; no se requiere aislamiento por tenant dentro de las consultas de esta instalación. El aislamiento entre bases, credenciales y respaldos deberá verificarse en cada despliegue. |
| Datos personales | Se guardan nombre y documento del cliente (`app/models/Venta.php:78-91`), datos de usuarios (`app/models/Usuario.php:5-17`) e IP de auditoría (`app/core/Audit.php:11`). No se encontró evidencia de cifrado de estos campos en la aplicación ni de una política de retención. El control de acceso y el respaldo del servidor deben verificarse en despliegue. |

## Hallazgos críticos

### SEG-11 — El proxy antiguo de comprobantes del POS no verifica TLS

- **Evidencia:** `app/controllers/TicketController.php`, método `proxy_sunat`, configura `CURLOPT_SSL_VERIFYPEER` y `CURLOPT_SSL_VERIFYHOST` en `false` al descargar PDF, XML o CDR.
- **Impacto:** una conexión interceptada podría exponer credenciales de la API o alterar el archivo entregado al usuario.
- **Corrección propuesta:** migrar ese proxy al cliente `SunatService` que ya verifica TLS y comprobar la impresión del POS.
- **Estado:** pendiente de autorización específica. El nuevo visor de emisión fuera de caja usa `facturacion/sunat_proxy`, que ya verifica TLS.

### SEG-10 — Verificación TLS del cliente de Factiliza (corregida)

- **Evidencia original:** `app/core/FactilizaService.php` configuraba `CURLOPT_SSL_VERIFYPEER` y `CURLOPT_SSL_VERIFYHOST` en `false` en las consultas de DNI y RUC.
- **Impacto:** una conexión interceptada podría exponer el token de Factiliza o devolver datos de identidad alterados. La nueva pantalla de emisión fuera de caja reutiliza la consulta que ya usa el POS.
- **Corrección propuesta:** activar la verificación del certificado y del nombre del servidor, y comprobar la conexión con el paquete CA de Laragon.
- **Estado:** corregido con autorización específica del usuario el 28/10/2026. La conexión verifica certificado y nombre del servidor; una solicitud GET sin credenciales completó TLS correctamente (HTTP 404 de la ruta base).

### SEG-09 — Verificación TLS del cliente de facturación (corregida)

- **Evidencia original:** `app/core/SunatService.php:258-259,313-314,369-370` configuraba `CURLOPT_SSL_VERIFYPEER` y `CURLOPT_SSL_VERIFYHOST` en `false`.
- **Impacto:** una conexión interceptada podría exponer credenciales de API o alterar las respuestas de emisión y consulta.
- **Corrección propuesta:** habilitar ambas verificaciones y configurar el almacén de certificados confiables del servidor; comprobar conectividad en el entorno de prueba antes de desplegar.
- **Estado:** corregido con autorización específica del usuario el 28/10/2026. Las tres conexiones del cliente verifican el certificado y el nombre del servidor; una solicitud GET de solo lectura a la API configurada completó TLS correctamente (HTTP 404 de la ruta base).

### SEG-01 — Credenciales de API en código

- **Evidencia:** constantes con llave, secreto y token en `app/config/config.php:31-35`.
- **Impacto:** cualquier persona con acceso al archivo o a una copia del proyecto podría usar esas credenciales.
- **Corrección propuesta:** retirar secretos del código, cargarlos desde configuración privada y rotarlos con el proveedor. Verificar copias y repositorios antes de decidir cómo limpiar historial.
- **Estado:** pendiente de autorización para corregir.

## Hallazgos altos

### SEG-13 — Cambios al menú diario accesibles a cualquier usuario autenticado

- **Evidencia:** `Menu_diarioController` exige sesión, pero no comprueba rol ni permiso en sus acciones de creación y eliminación.
- **Impacto:** una cuenta autenticada puede modificar platos o el menú del día mediante solicitudes directas, aunque la navegación no le muestre esa opción.
- **Corrección propuesta:** definir quién debe gestionar el menú y validar el permiso en el servidor, sin impedir la consulta que necesita el POS.
- **Estado:** pendiente de autorización específica.

### SEG-12 — Las sesiones activas conservan el rol y estado anterior

- **Evidencia:** `Session::requireLogin` comprueba solo el identificador en sesión; el estado y el rol se consultan al ingresar y el rol se guarda en sesión.
- **Impacto:** desactivar un usuario o reducir su rol no revoca inmediatamente una sesión ya iniciada; esa sesión puede conservar el acceso anterior hasta que termine.
- **Corrección propuesta:** verificar el estado y la vigencia de permisos o invalidar sesiones cuando un administrador cambie acceso o rol; revisar el impacto en cajas compartidas antes de implementar.
- **Estado:** pendiente de autorización específica; la corrección afecta el comportamiento de sesiones.

### SEG-02 — Consulta SQL con parámetro de ruta interpolado

- **Evidencia:** `app/controllers/RecetasController.php:21` construye `SELECT * FROM productos WHERE id = $productoId`.
- **Impacto:** un usuario autenticado podría alterar la consulta mediante el valor de la ruta, según la configuración efectiva de PDO y la base.
- **Corrección propuesta:** validar el identificador como entero positivo y usar consulta preparada.
- **Estado:** pendiente de autorización para corregir.

### SEG-03 — Acciones antiguas sin verificación CSRF uniforme

- **Evidencia:** `app/controllers/PosController.php:85` recibe la venta por POST; `app/controllers/RecetasController.php:38,50` modifican recetas sin token visible en esos métodos.
- **Evidencia adicional:** `InsumosController::crear` y `InsumosController::compra` aceptan POST sin comprobar un token CSRF; sus formularios tampoco lo incluyen.
- **Evidencia adicional:** `MesasController::eliminar` cambia datos mediante una ruta GET y `eliminar_item` recibe POST sin verificar token CSRF. Requieren revisión y corrección autorizada.
- **Evidencia adicional:** las acciones de modificación en `Menu_diarioController` y `CategoriasController` no muestran verificación CSRF en sus métodos; revisar sus llamadas y exigir token tras autorización.
- **Impacto:** una sesión activa podría ejecutar acciones no deseadas si otra vía consigue enviar solicitudes válidas. SameSite=Lax reduce algunos casos, pero no sustituye una verificación por acción.
- **Corrección propuesta:** revisar los formularios y llamadas JavaScript correspondientes y exigir token en cada operación que modifica datos.
- **Estado:** pendiente de autorización para corregir.

### SEG-04 — Endpoint de login SUNAT con comportamiento sensible

- **Evidencia:** `app/controllers/ReportesController.php:766-797` acepta credenciales con valores predeterminados y escribe el token recibido en `config.php`; no se observa verificación CSRF en ese método.
- **Impacto:** usuarios con acceso al controlador de reportes podrían activar o modificar una conexión externa y el archivo de configuración.
- **Corrección propuesta:** restringir la operación a administración, retirar valores predeterminados, exigir CSRF y guardar tokens fuera del código fuente.
- **Estado:** pendiente de autorización para corregir.

### SEG-08 — Datos de negocio impresos sin escape en vistas

- **Evidencia:** `app/views/inventario/index.php:45-46,61,102` inserta nombres de productos directamente en HTML y en un atributo `onclick`; `app/views/caja/dashboard.php:254,257,260` inserta datos de cliente y medios de pago sin escape contextual.
- **Evidencia adicional:** `app/views/insumos/index.php` muestra nombres sin escape y los inserta en el JavaScript del botón de compra.
- **Evidencia adicional:** la ventana de gestión en `app/views/mesas/index.php` imprime nombres de mesa sin escape y los inserta en un manejador JavaScript inline.
- **Evidencia adicional:** el detalle de pedidos de `app/views/mesas/index.php` inserta nombres de productos procedentes del servidor en `innerHTML` sin escape contextual.
- **Evidencia adicional:** las vistas de menú diario y categorías insertan nombres provenientes del servidor en HTML dinámico sin escape contextual.
- **Impacto:** si un usuario puede guardar esos valores, el contenido podría ejecutarse como HTML o JavaScript cuando otro usuario abra la pantalla. La concatenación dentro de `onclick` requiere tratamiento distinto del escape HTML.
- **Corrección propuesta:** escapar texto y atributos según contexto; retirar datos variables de manejadores inline y usar `data-*` más `addEventListener`.
- **Estado:** pendiente de autorización para corregir.

## Hallazgos medios

### SEG-05 — Sin límite de intentos ni expiración por inactividad visible

- **Evidencia:** `app/controllers/AuthController.php:17-54` verifica credenciales sin contador o espera; `app/core/Session.php:5-50` no registra última actividad.
- **Impacto:** aumenta la exposición frente a intentos repetidos y sesiones abiertas en equipos compartidos.
- **Corrección propuesta:** límite progresivo de intentos y expiración por inactividad configurables, con un flujo claro para el cajero.
- **Estado:** pendiente de autorización para corregir.

### SEG-06 — Inserción de HTML dinámico en POS

- **Evidencia:** `public/assets/js/pos.js:706,715,727` concatena valores de menú en `innerHTML`.
- **Impacto:** si esos nombres provienen de datos que un usuario puede editar y no se escapan antes, podrían ejecutarse scripts en el navegador de otro usuario. Se requiere trazar el origen completo para confirmar explotabilidad.
- **Corrección propuesta:** construir nodos DOM y usar `textContent` para texto de negocio.
- **Estado:** pendiente de autorización para corregir.

### SEG-07 — Recuperación y auditoría parciales

- **Evidencia:** solo se observa restablecimiento de contraseña por administrador (`app/controllers/UsuariosController.php:85-97`); el login registra accesos exitosos y logout (`app/controllers/AuthController.php:48,59`), pero no fallos.
- **Impacto:** dificulta recuperar cuentas sin administrador y detectar intentos de acceso indebido.
- **Corrección propuesta:** definir primero la política de recuperación y qué eventos deben auditarse, sin cambiar el login hasta aprobarla.
- **Estado:** decisión de producto pendiente.

## Decisiones de arquitectura de seguridad

- Los permisos activables se ampliarán a caja, inventario y reportes, además de Facturación. Su incorporación debe conservar inicialmente los accesos actuales y permitir al administrador cambiarlos después.
- El 2FA opcional con aplicación TOTP ya está implementado desde Configuración y Perfil. La migración local quedó aplicada con la opción desactivada de forma predeterminada. La clave privada de cifrado se genera al habilitar la opción y debe respaldarse fuera de Git.
- La auditoría abarcará intentos fallidos de ingreso, emisión, anulación, cambios de permisos y cierre de caja. Queda por definir el plazo de conservación.
- La recuperación de contraseñas seguirá a cargo del administrador.
- Cada negocio tendrá una instalación y una base de datos propias. El aislamiento multitenant dentro de una sola base no forma parte del alcance actual.

No se aplicaron las correcciones SEG-01 a SEG-07 durante esta revisión.
