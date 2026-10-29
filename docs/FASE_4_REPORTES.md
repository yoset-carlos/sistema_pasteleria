# Reportes: ventas por origen

El resumen muestra ventas pagadas del POS y ventas emitidas fuera de caja,
además de su total. Con una caja seleccionada, solo se incluyen ventas
asociadas a sus sesiones. La pantalla aclara que el total de ventas no es el
efectivo a rendir y que los filtros de negocio, categoría, producto y tipo de
movimiento solo afectan a los movimientos de inventario. La impresión incluye
el mismo desglose. La gestión de comprobantes sigue en Facturación.

Se verificó la sintaxis PHP y se comparó, en lectura, el resumen por origen con
las ventas diarias para todas las cajas y para una caja local. Los totales
coincidieron y la caja seleccionada no incluyó ventas externas. No se
modificaron ventas ni sesiones de caja durante la comprobación.
