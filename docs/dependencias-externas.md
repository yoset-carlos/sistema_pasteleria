# Dependencias externas del navegador

## Estado actual

| Recurso | Uso | Estado | Acción antes de producción |
| --- | --- | --- | --- |
| Bootstrap CSS y bundle | Vistas generales y POS | Versión 5.3.0 fijada desde jsDelivr | Autoalojar o añadir SRI verificado. |
| Bootstrap Icons | Iconos de interfaz | Versión 1.10.0 fijada desde jsDelivr | Autoalojar o añadir SRI verificado. |
| Chart.js | Gráficos de reportes | Versión 4.5.1 fijada | Autoalojar o añadir SRI verificado. |
| chartjs-plugin-datalabels | Etiquetas de gráficos | Versión 2.2.0 fijada | Autoalojar o añadir SRI verificado. |
| Google Fonts | Tipografía | Carga remota de fuentes | Descargar fuentes con licencia compatible o aceptar la conexión a Google. |
| Imagen de Flaticon | Logotipo de una plantilla heredada | Imagen remota | Sustituir por un activo propio en `public/assets/img/`. |

## Regla para autoalojar una dependencia

1. Descargar la versión exacta desde el proyecto oficial en un equipo de
   desarrollo autorizado.
2. Guardar el archivo bajo `public/assets/vendor/NOMBRE/VERSION/`.
3. Registrar versión, URL original, fecha y hash SHA-384 en esta guía.
4. Cambiar todas las vistas que usan la URL remota por la ruta local.
5. Verificar en una ventana privada que la pantalla sigue funcionando sin
   conexión al CDN.
6. Mantener el archivo en el ZIP de despliegue y no modificarlo manualmente en
   cPanel.

## Regla para usar CDN con SRI

Cuando no sea posible autoalojar, cada etiqueta `script` o `link` debe incluir
una versión fija, `integrity` con un hash obtenido del proveedor oficial y
`crossorigin="anonymous"`. No uses URLs `latest`, rangos de versión ni hashes
calculados sobre archivos descargados de una fuente no verificada.

## Pendiente deliberado

No se descargaron ni instalaron dependencias durante la auditoría. Cambiar los
CDN por archivos locales requiere revisar el tamaño del paquete, las licencias
y la compatibilidad visual de Bootstrap, iconos y gráficos. Debe hacerse en una
entrega separada y probarse primero en `sistemap_security_test_20261028`.
