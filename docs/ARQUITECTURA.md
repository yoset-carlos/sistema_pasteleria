# Estructura del proyecto

## Aplicación que atiende el sitio

La entrada es `public/index.php`. Este archivo carga la configuración y las
clases básicas, inicia la sesión y entrega la petición a `app/core/Router.php`.
Apache dirige las solicitudes a ese archivo mediante `.htaccess` y
`public/.htaccess`.

El enrutador interpreta una dirección como `productos/editar/12` así:

- `productos`: `app/controllers/ProductosController.php`.
- `editar`: método público del controlador.
- `12`: parámetro enviado al método.

La dirección inicial utiliza `auth/login`. Los controladores usan modelos de
`app/models`, servicios compartidos de `app/core` y vistas de `app/views`.
Los archivos públicos (CSS, JavaScript e imágenes) están en `public/assets`.

## Código de facturación

El sistema MVC consulta la API externa de facturación mediante
`app/core/SunatService.php`. También existe código con espacios de nombres
`App\...` en `app/Http`, `app/Services`, `app/DTOs`, `app/Repositories` y
otras carpetas; varias de estas clases dependen de Laravel. El punto de entrada
actual no registra un cargador de Composer ni rutas para ese conjunto. Su
presencia no demuestra por sí sola que se pueda borrar: antes de moverlo o
retirarlo hay que confirmar su origen y sus posibles usos fuera de este sitio.
La carpeta `documentacion_facturacion` describe la API de facturación.

## Criterios para seguir ordenando

1. Mantener las direcciones y respuestas que usan las pantallas existentes.
2. Revisar llamadas directas, rutas dinámicas y usos desde JavaScript antes de
   retirar una función o archivo.
3. Separar en cada módulo la recepción de datos, las reglas de negocio y el
   acceso a la base de datos, con cambios pequeños y verificables.
4. Revisar ventas, caja, inventario y facturación con especial cuidado porque
   sus operaciones modifican datos y pueden comunicarse con servicios externos.
5. No añadir credenciales a la documentación ni a archivos públicos.

## Estado del ordenamiento

- Facturación: la ruta `facturacion` ofrece consulta de comprobantes y emisión
  de ventas reales fuera de caja. `app/Services/FacturacionService.php` comparte
  la emisión electrónica con el POS. Las rutas antiguas de `reportes/sunat`
  permanecen disponibles para enlaces existentes.
- Ventas: `ventas.origen` distingue POS y emisión externa. Una venta externa
  tiene `caja_sesion_id = NULL`; `Venta::registrar` no incrementa el acumulado
  de una sesión de caja en ese caso. Los permisos por usuario viven en
  `usuario_permisos`. La migración local aplicada está en
  `docs/migrations/2026-10-28-facturacion-independiente.sql`.
- Caja: el resumen del turno y la rendición usan `Caja::calcularRendicion` para
  mostrar el mismo efectivo esperado antes del cierre y al guardarlo. El
  detalle operativo, el formulario y el reporte se describen en
  `docs/FASE_2_CAJA.md`.
- Panel: el cajero ve primero su turno; las cifras globales, facturación y
  alertas de inventario dependen de sus permisos. El alcance se describe en
  `docs/FASE_3_PANEL.md`.
- Seguridad: `security_best_practices_report.md` contiene hallazgos separados.
  Sus correcciones requieren autorización específica.
- 2FA: la configuración global parte desactivada. Cada usuario puede vincular
  una aplicación TOTP desde `perfil`; el login solicita el código solo cuando
  la configuración global y la cuenta están activas. La clave local
  `app/config/.totp.key` cifra los secretos guardados en MySQL, se excluye de
  Git y debe respaldarse junto con la base. Si se pierde, un administrador
  tendrá que restablecer la vinculación de las cuentas afectadas.

- Base: punto de entrada y resolución de rutas ordenados; los errores de ruta
  responden con HTTP 404.
- Categorías: se retiró una consulta sin llamadas y un campo de edición que no
  participaba en el formulario; las operaciones actuales siguen siendo listar,
  crear y desactivar categorías.
- Pendiente: revisión de controladores, modelos, vistas y JavaScript por módulo.
- Pendiente: inventario y decisión sobre el código de Laravel y su integración.
- Pendiente: trasladar credenciales a configuración privada y rotarlas de forma
  coordinada con los servicios que las emiten.
