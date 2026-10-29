# Fase 2: caja y rendición

## Cambios

- El detalle de una caja abierta muestra primero el efectivo esperado para
  rendir, el total de ventas del turno y los pagos no efectivos. El cajero
  encuentra allí mismo ingresos, salidas y la acción de rendir y cerrar.
- El efectivo esperado se calcula con el mismo método que utiliza el cierre:
  monto inicial + ventas en efectivo + ingresos − salidas. Las ventas fuera de
  caja no tienen sesión de caja y no entran en este cálculo.
- Antes de cerrar, el formulario muestra el desglose, recibe el efectivo
  contado y enseña la diferencia como caja cuadrada, sobrante o faltante.
- El reporte de cierre identifica la caja y la sesión, explica el alcance del
  turno y conserva la opción de impresión.

## Verificación

- Pasó `php -l` en modelo, controlador y vistas modificados.
- Una prueba de cálculo con ventas en efectivo y Yape, ingreso y salida
  confirmó que los pagos digitales se excluyen del efectivo esperado.
- En seis sesiones abiertas, una consulta de solo lectura confirmó que el
  cálculo nuevo coincide con la fórmula anterior del cierre.
- Pasó la revisión de sintaxis del JavaScript del formulario de cierre.
- No se cerró ninguna caja real durante esta fase.
