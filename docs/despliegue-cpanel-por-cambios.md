# Despliegue seguro en cPanel

Esta guía sirve para publicar cambios del sistema sin sobrescribir secretos,
sin ejecutar SQL accidentalmente y con una forma clara de volver atrás.

## Regla principal

El directorio público del dominio debe apuntar a `public/` dentro del proyecto.
No publiques la raíz completa como DocumentRoot. Las carpetas `app/`, `docs/`,
`tests/` y `tools/` no deben poder abrirse desde Internet.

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

En producción, los secretos deben existir como variables de entorno o como
`app/config/secrets.local.php`, creado directamente en el servidor y con
permisos de lectura solo para PHP y administradores.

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
| Secretos | `app/config/config.php`, `.gitignore` | Conservar `secrets.local.php` y rotar valores fuera del ZIP. |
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
| `app/config/secrets.local.php` | `0640` o más restrictivo | Solo PHP y administración. |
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

No realices `git push`, cambios de DNS ni emisiones fiscales como parte de la
subida de archivos. Esas operaciones requieren una autorización y verificación
separadas.
