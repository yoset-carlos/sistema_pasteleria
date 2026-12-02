# Despliegue seguro en cPanel

Esta guía sirve para publicar cambios del sistema sin sobrescribir secretos,
sin ejecutar SQL accidentalmente y con una forma clara de volver atrás.

## Regla principal

El directorio público del dominio debe apuntar a `public/` dentro del proyecto.
No publiques la raíz completa como DocumentRoot. Las carpetas `app/`, `docs/`,
`tests/` y `tools/` no deben poder abrirse desde Internet.

Si el hosting obliga a usar `public_html/` como DocumentRoot y el proyecto está
allí con `app/` y `public/`, colocar el `.htaccess` de la raíz directamente en
`public_html/`. La regla excluye `public/` antes de reenviar rutas para evitar
una redirección interna repetida. En cPanel, activar «Show Hidden Files» para
verificar el archivo oculto. Si el dominio devuelve HTTP 500, revisar el registro
«Errors» de cPanel o `error_log` de esa carpeta; el código 500 por sí solo no
identifica la causa. No compartir líneas del registro que contengan secretos.

Estructura recomendada:

```text
/home/USUARIO/sistemap/           ← código de la aplicación
/home/USUARIO/sistemap/public/    ← DocumentRoot del dominio
```

## Antes de cada publicación

1. Crear una copia de seguridad de la base desde cPanel o phpMyAdmin.
2. Descargar o conservar la versión de código que está activa.
3. Confirmar que la versión de PHP configurada en cPanel es compatible con el
   proyecto. Usar PHP 8.1 o posterior si está disponible.
4. Preparar un ZIP del código sin los archivos privados indicados abajo.
5. No publicar durante una emisión de comprobantes o cierre de caja.

## Archivos que nunca se suben ni se sobrescriben

- `app/config/secrets.local.php`
- `app/config/.totp.key`
- `app/runtime/`
- `app.zip`
- `*.sql`, `*.bak`, `*.log`, `error_log`
- Copias de bases de datos, claves, tokens, certificados y capturas con datos.

El sistema lee la configuración privada únicamente desde `.env`, en la raíz del
proyecto y fuera de `public/`. Las variables del proceso, `secrets.local.php` y
las credenciales antiguas de la tabla `configuracion` no se usan para conectar
las APIs. Crear `.env` por separado en cada entorno; nunca incluirlo en el ZIP
ni en Git. La pantalla de configuración solo indica si las variables existen.

Para esta entrega, crear `.env` en la carpeta del proyecto, al mismo nivel que
`app/` y `public/`, con las claves de `.env.example`: `DB_HOST`, `DB_USER`,
`DB_PASS`, `DB_NAME`, `SUNAT_API_URL`, `SUNAT_API_KEY`, `SUNAT_API_SECRET`,
`SUNAT_API_TOKEN`, `FACTILIZA_API_URL` y `FACTILIZA_API_TOKEN`. Completar solo
las que correspondan al entorno; conservar los valores existentes de producción.
Probar el acceso de lectura para el usuario PHP y restringir el archivo a `0640`
o menos. El DocumentRoot debe apuntar a `public/` para impedir la descarga del
archivo. No crear `.env` dentro de `public/`.

Para habilitar el webhook, con respaldo previo, verificar en phpMyAdmin si ya
existe `notificaciones_facturacion`. Si no existe, ejecutar una sola vez
`docs/migrations/2026-10-29-webhooks-facturacion.sql` sobre la base correcta.
La migración no está dentro del ZIP. Si la tabla existe, comprobar su estructura
antes de continuar; no ejecutar de nuevo el `CREATE TABLE`. Tras publicar y
verificar el sistema, registrar `https://adminvenami.com/webhooks/facturacion`
en `url_webhook` de la empresa en la API y comprobar que procesa la cola de
webhooks. La URL depende de que el dominio apunte a `public/` en la raíz.

Al usar una carpeta de release nueva, conservar la clave `.totp.key`, las
imágenes y otros archivos subidos por los usuarios de la versión activa: no
deben sustituirse por copias de desarrollo. Mantener el directorio de cargas
persistente y verificar sus permisos antes de cambiar el DocumentRoot.

## Método de subida recomendado

1. En el Administrador de archivos, crea una carpeta nueva, por ejemplo
   `sistemap-release-AAAAMMDD`.
2. Sube allí el ZIP de código y extráelo.
3. Copia o configura los secretos privados en la nueva carpeta. No los incluyas
   dentro del ZIP.
4. Comprueba que `public/index.php`, `app/` y `.htaccess` existen en la nueva
   carpeta.
5. Ejecuta primero las migraciones requeridas, siguiendo la sección siguiente.
6. Cambia el DocumentRoot del dominio a `sistemap-release-AAAAMMDD/public/`.
7. Conserva la carpeta de la versión anterior hasta terminar la verificación.

Este método permite volver atrás cambiando el DocumentRoot a la carpeta anterior.
No elimines una versión hasta confirmar ventas, caja, sesión e impresión.

### Crear el paquete de subida

Desde PowerShell, en la raíz del proyecto, ejecuta:

```powershell
pwsh -File .\tools\New-CpanelRelease.ps1
```

El script crea un ZIP y una carpeta de inspección dentro de `releases/`. Solo
incluye `app/`, `public/`, `assets/` y `.htaccess`; excluye secretos, claves,
archivos SQL, logs, respaldos, pruebas y herramientas. Revisa
`release-manifest.sha256` antes de subir el ZIP a cPanel.

## Migraciones SQL

Las migraciones ubicadas en `docs/migrations/` no se ejecutan al subir archivos.
Ejecuta cada una manualmente en phpMyAdmin, una por una, en este orden:

1. Abre la base correcta y confirma su nombre antes de ejecutar SQL.
2. Ejecuta primero las consultas de diagnóstico incluidas en la migración.
3. Si el diagnóstico muestra duplicados o errores, detente. No borres ni edites
   comprobantes automáticamente.
4. Ejecuta el bloque de creación o modificación.
5. Guarda una captura o registro del resultado, sin incluir datos personales.

### Migración de correlativos

Para [2026-10-28-ventas-correlativo-atomico.sql](migrations/2026-10-28-ventas-correlativo-atomico.sql):

- ejecuta el diagnóstico de vínculos fiscales duplicados;
- crea `venta_correlativos`;
- carga los máximos por serie;
- no elimina ni altera ventas existentes;
- si aparecen vínculos fiscales duplicados, concílialos con la API antes de
  cambiar datos históricos.

La migración ya se ejecutó en la base local de desarrollo. Debe ejecutarse por
separado en producción y en cualquier entorno de prueba.

## Cambios de seguridad de esta entrega

| Área | Archivos principales | Acción al publicar |
| --- | --- | --- |
| Secretos | `app/config/config.php`, `.gitignore` | Configurar `.env` fuera del DocumentRoot y rotar valores fuera del ZIP. |
| Sesiones y acceso | `app/core/Session.php`, `app/core/LoginThrottle.php`, controladores | Confirmar inicio/cierre de sesión por HTTPS. Dar permiso de escritura a `app/runtime/` solo al usuario PHP. |
| Ventas y stock | `app/core/SalePricing.php`, `app/models/Venta.php`, `app/models/Producto.php` | Aplicar antes la migración de correlativos. Probar una venta autorizada después del despliegue. |
| Facturación | `app/core/SunatService.php`, `app/Services/FacturacionService.php` | Confirmar las credenciales y no repetir comprobantes por fallos de red; el cliente ahora envía una clave de idempotencia por venta. |
| Archivos | `app/core/ImageUpload.php`, `public/assets/img/.htaccess` | Verificar que `public/assets/img/` permite escritura de PHP y no ejecuta scripts. |
| PHP y Apache | `.htaccess`, `public/.htaccess`, `public/.user.ini` | Subir los tres archivos y comprobar que cPanel permite `mod_rewrite`, `mod_headers` y `.user.ini`. |
| Pruebas | `tests/` | No publicar estas pruebas en el DocumentRoot. Si se conservan en el proyecto, deben quedar fuera de `public/`. |

## Permisos recomendados

| Ruta | Permiso inicial | Finalidad |
| --- | --- | --- |
| Directorios de código | `0755` | Lectura y ejecución por PHP. |
| Archivos PHP, CSS y JS | `0644` | Lectura por PHP y servidor web. |
| `.env` | `0640` o más restrictivo | Solo PHP y administración; fuera del DocumentRoot. |
| `app/config/.totp.key` | `0640` o más restrictivo | Conserva el acceso a secretos TOTP cifrados. |
| `app/runtime/` | `0750` o `0770` según usuario PHP | Limitador de inicio de sesión. |
| `public/assets/img/` | `0755` o `0775` según usuario PHP | Subidas de imágenes validadas. |

No uses `0777` salvo una prueba temporal y controlada. Si PHP no puede escribir,
ajusta el propietario o grupo antes de ampliar permisos.

## Verificación después de publicar

1. Abrir el inicio de sesión con una ventana privada y comprobar HTTPS.
2. Confirmar que una URL inexistente muestra una página controlada, sin rutas ni
   errores PHP.
3. Confirmar que `/.env`, `/app.zip`, `/error_log` y archivos `.sql` devuelven
   acceso denegado.
4. Iniciar sesión con cada rol y comprobar que cada uno solo ve sus módulos.
5. Subir una imagen JPG o PNG de prueba y confirmar que un archivo PHP renombrado
   es rechazado.
6. En una caja autorizada, realizar una venta de prueba con un producto no fiscal
   o dentro del procedimiento contable aprobado.
7. Para facturación electrónica, usar primero el entorno de pruebas del proveedor
   si existe. En producción, emitir solo una operación expresamente autorizada.
8. Revisar el log del servidor y confirmar que no aparecen secretos ni errores
   repetidos.

## Registro para futuros cambios

Cada cambio debe añadir una fila antes de publicarse:

| Fecha | Cambio | Archivos | SQL requerido | Verificación | Responsable |
| --- | --- | --- | --- | --- | --- |
| 2026-10-28 | Refuerzo de seguridad inicial | Ver tabla anterior | `2026-10-28-ventas-correlativo-atomico.sql` | Lista posterior al despliegue | Pendiente |
| 2026-10-29 | Notificaciones de facturación, Toast y reenvío manual | `app/controllers/NotificacionesController.php`, `app/controllers/WebhooksController.php`, `app/core/WebhookFacturacion.php`, `app/core/SunatService.php`, `app/controllers/ReportesController.php`, `app/models/NotificacionFacturacion.php`, `app/views/notificaciones/`, `app/views/layouts/myn_header.php`, `app/views/layouts/myn_footer.php`, `app/views/layouts/myn_sidebar.php`, `public/assets/css/notificaciones.css`, `public/assets/css/fiscal-toasts.css`, `public/assets/css/myn.css`, `public/assets/js/fiscal-toasts.js` | `2026-10-29-webhooks-facturacion.sql` | Revisar la interfaz y el Toast de aceptación, rechazo y timeout con datos ficticios; probar firma, duplicados y permisos en entorno aislado antes de configurar el webhook público. Consultar `docs/webhooks-facturacion.md`. | Pendiente |
| 2026-10-29 | Avisos en tiempo real | `app/controllers/NotificacionesController.php`, `public/assets/js/fiscal-toasts.js` | Ninguno adicional | Verificar que cPanel transmite `text/event-stream` sin buffering y que la alternativa de dos segundos funciona; revisar límites de procesos PHP. | Pendiente |
| 2026-10-29 | Configuración exclusiva por .env y diagnóstico de emisión | `app/config/config.php`, `app/core/SunatService.php`, `app/core/FactilizaService.php`, `app/controllers/TicketController.php`, `app/controllers/ConfiguracionController.php`, `app/controllers/FacturacionController.php`, `app/models/Venta.php`, `app/views/configuracion/api.php` | Ninguno adicional | Crear y completar .env de producción antes de actualizar; verificar descargas y mensajes con servicios simulados. | Pendiente |

No realices `git push`, cambios de DNS ni emisiones fiscales como parte de la
subida de archivos. Esas operaciones requieren una autorización y verificación
separadas.
