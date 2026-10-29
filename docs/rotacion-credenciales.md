# Rotación de credenciales

## Objetivo

Sustituir toda credencial que haya estado en código, copias locales, archivos de configuración o respaldos, sin exponer valores ni interrumpir la facturación.

## Estado local preparado

- La aplicación lee secretos desde variables de entorno antes de consultar `app/config/secrets.local.php`.
- El archivo local de secretos y el directorio de estado del limitador de inicio de sesión están excluidos de Git.
- Las reglas Apache bloquean archivos de respaldo, registros y extensiones sensibles desde la web.
- Existe un respaldo local histórico llamado `app.zip`. Trátalo como comprometido hasta que sea cifrado, retirado o destruido conforme a la política de respaldos.

## Secuencia de rotación

1. Designar una ventana de mantenimiento y un responsable técnico para cada sistema: hosting, MySQL, proveedor de facturación y repositorio.
2. Generar nuevas credenciales en cada proveedor. No reutilizar contraseñas ni claves antiguas.
3. Registrar las nuevas credenciales solamente en variables de entorno del hosting o en el archivo privado `app/config/secrets.local.php`. No incluir valores en archivos PHP versionables.
4. Restringir el acceso al archivo privado y a los respaldos al usuario con el que se ejecuta PHP y a administradores del servidor. Verificar primero la identidad del proceso PHP para no bloquear Laragon o cPanel.
5. Con datos ficticios y un proveedor simulado, comprobar inicio de sesión, lectura de catálogo y generación local de una venta. No emitir comprobantes reales durante esta verificación.
6. En una ventana controlada, validar una sola operación autorizada contra el proveedor real y confirmar el resultado desde el panel del proveedor.
7. Revocar las credenciales antiguas inmediatamente después de la verificación.
8. Retirar `app.zip` y cualquier copia histórica de los directorios publicados, respaldos accesibles y equipos de desarrollo. Conservar solo copias cifradas bajo la política de retención aprobada.
9. Revisar registros de acceso del hosting, MySQL, proveedor de facturación y GitHub desde la fecha de la posible exposición.

## Evidencia mínima de cierre

- Identificador de cada credencial rotada, sin mostrar su valor.
- Fecha, responsable y sistema afectado.
- Confirmación de revocación de la credencial anterior.
- Resultado de la prueba controlada.
- Ubicación de la copia cifrada o constancia de eliminación del respaldo histórico.

## Restricciones

La rotación de credenciales de MySQL, cPanel, GitHub y la API de facturación cambia sistemas externos. Debe realizarla un administrador autorizado en cada servicio. Este repositorio no contiene un remoto Git configurado actualmente, por lo que el historial remoto debe revisarse desde GitHub antes de cerrar el incidente.
