# Fase 3: panel de inicio por rol

## Cambios

- El cajero ve primero su caja abierta y el efectivo esperado para rendir.
  Desde allí entra directamente al detalle del turno. Si no tiene una sesión
  propia, el panel indica cómo abrirla.
- La operación inmediata sigue visible para todos los roles: pedidos y
  comandas; las cajas y los documentos fiscales aparecen según los permisos.
- Los indicadores del negocio, el gráfico de ventas de siete días y los
  medios de pago se muestran a quienes tienen acceso a reportes. Sus importes
  incluyen las ventas fuera de caja y así se indica en la pantalla.
- El acceso directo a emisión independiente aparece con su permiso. Las
  alertas de stock aparecen con acceso a inventario.
- El panel consulta importes de reportes, inventario y facturación solo para
  usuarios que pueden ver esas secciones.

## Verificación

- Pasó `php -l` en el controlador y las vistas modificadas.
- Las consultas nuevas de emisión externa y documentos pendientes se
  ejecutaron en modo de solo lectura contra la base local.
- No se modificaron ventas, cajas ni comprobantes durante la verificación.
