# Fase 1: facturación fuera de caja

## Objetivo

Registrar ventas reales y emitir boletas o facturas sin afectar la sesión de
caja del cajero. La venta, el pago, el stock y el estado fiscal deben poder
revisarse por separado.

## Implementado

- La emisión independiente crea una venta `EXTERNA` con
  `caja_sesion_id = NULL`. Registra pago y movimiento de stock, sin sumar al
  acumulado de caja.
- Los precios de catálogo se tratan como importes con IGV incluido. El
  usuario confirmó que todos los productos emitidos usan 18 %; el subtotal y
  el IGV locales se desglosan de ese total en céntimos.
- Facturación tiene una pantalla propia de emisión, consulta y anulación de
  comprobantes. El administrador activa los permisos por usuario. La ruta
  antigua de consulta y las descargas también comprueban esos permisos.
- «Emitir fuera de caja» tiene acceso directo en el grupo Operación del menú,
  visible a los usuarios con permiso de emisión. El formulario consulta DNI
  o RUC con la misma integración de Factiliza que usa el POS; si la consulta
  falla, permite ingresar los datos manualmente.
- El formulario permite elegir la serie de boleta o factura y recuerda la
  última serie válida por usuario y tipo de comprobante en ese navegador.
  El correlativo oficial lo asigna la API; no se introduce en el formulario.
- El resultado distingue el identificador de la venta local del correlativo
  oficial que asigna la API.
- Después de una emisión con documento vinculado, la pantalla de resultado
  abre el PDF de boleta o factura en un visor de 80 mm con opción de imprimir,
  reintentar la carga y volver a abrirlo. La ruta de Facturación descarga el
  archivo con verificación TLS.
- Si la respuesta de emisión es incierta, la venta queda en
  `REQUIERE_REVISION`, para evitar que se vuelva a emitir desde el formulario.
- Un administrador puede conciliar un documento existente de la API solo si
  coinciden tipo, serie, fecha, cliente, importe y detalle. Puede descartar
  una venta con error definitivo tras confirmar que el documento no existe
  en la API; esa operación revierte el stock.
- La solicitud de anulación fiscal queda como `ANULACION_EN_PROCESO` hasta
  consultar de nuevo el estado. Esta acción no anula la venta comercial ni
  altera caja o stock.

## Verificación local

- `php -l` pasó en los controladores, modelo, servicio y vistas modificados.
- Una prueba sintética confirmó la conciliación de un documento coincidente y
  el rechazo de un precio diferente.
- Cuatro importes concretos verificaron el desglose de IGV incluido. También
  se comprobó que subtotal más IGV coincide con cada total entre S/ 0 y
  S/ 100, y que se rechazan importes negativos.
- No se emitió ni anuló ningún comprobante real durante esta verificación.
- El acceso a MySQL requirió salir del entorno restringido. Se comprobó en
  modo de solo lectura la presencia de las columnas de ventas usadas por esta
  fase. El flujo de escritura aún requiere prueba funcional.
- Tras la autorización específica del usuario, se activó la verificación TLS
  del cliente de facturación. PHP puede leer el paquete de certificados de
  Laragon y una solicitud GET sin credenciales a la API completó la conexión
  HTTPS; la ruta base respondió HTTP 404.
- Tras una segunda autorización específica, también se activó la verificación
  TLS de Factiliza. Una solicitud GET sin credenciales completó HTTPS; la ruta
  base respondió HTTP 404. No se consultaron datos personales durante la prueba.

## Antes de probar con una emisión real

1. En el entorno operativo, probar una venta de bajo importe con un producto
   controlado: verificar documento en la API, venta y pago locales, kardex,
   acumulado de caja intacto y consulta del estado fiscal.

La fila actual de `configuracion` conserva `igv_porcentaje = 0` aunque
`impuesto_incluido = 1`. La emisión independiente usa la regla del 18 % que
el usuario confirmó y no depende de ese campo. Ajustar la configuración
general podría afectar otros flujos y no forma parte de esta fase.

## Límite de alcance

La emisión independiente representa una venta real cobrada fuera del turno
del cajero. No es un mecanismo para crear comprobantes sin operación comercial.

El POS antiguo todavía registra `subtotal = total` e `igv = 0`, incluso
cuando envía boletas y facturas a la API con IGV 18 %. La alineación contable
del POS requiere revisar también sus cálculos y pagos mixtos antes de cambiar
ese flujo; no está resuelta por el desglose de la emisión independiente.
