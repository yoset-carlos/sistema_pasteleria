# Verificación de producción en cPanel

## Archivos incluidos

- `public/.user.ini` desactiva errores mostrados, oculta la versión de PHP y
  endurece el manejo de sesiones para PHP-FPM/CGI.
- Las reglas `.htaccess` bloquean respaldos, archivos de configuración, SQL y
  registros tanto si el DocumentRoot es `public/` como si apunta al proyecto.

## Antes de publicar

1. Configurar el DocumentRoot del dominio en el directorio `public/`.
2. Confirmar que el sitio usa HTTPS y que el certificado cubre el dominio.
3. Cargar los secretos mediante variables de entorno o el archivo privado
   excluido de Git. No subir respaldos ni archivos ZIP al directorio publicado.
4. Verificar en el panel PHP que se aplicaron `display_errors=Off`,
   `log_errors=On`, `expose_php=Off`, `session.use_strict_mode=On` y
   `session.cookie_httponly=On`.
5. Mantener `session.cookie_secure` controlado por la aplicación: se activa
   cuando la solicitud llega por HTTPS y se mantiene desactivado en Laragon.
6. Configurar un archivo de log fuera del directorio público y comprobar que
   el usuario de PHP puede escribirlo.
7. Denegar listado de directorios en Apache/cPanel y confirmar que la regla
   está permitida por `AllowOverride`.
8. Desde una ventana privada, confirmar que URLs de archivos `.sql`, `.zip`,
   `.env`, `.log` y `error_log` devuelven acceso denegado.

## Verificación posterior

- Revisar cabeceras `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy` y `Permissions-Policy` desde el navegador o una herramienta
  HTTP autorizada.
- Confirmar que errores de aplicación se registran sin mostrar detalles en la
  página.
- Probar el inicio de sesión bajo HTTPS y validar que la cookie de sesión lleva
  `HttpOnly`, `SameSite=Lax` y `Secure`.

La configuración de cPanel y HTTPS no está disponible desde este repositorio;
estos pasos deben verificarse directamente en el hosting antes del despliegue.
