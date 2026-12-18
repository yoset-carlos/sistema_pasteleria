# Auditoría del sistema — 18/12/2026

| Revisión | Resultado |
|---|---|
| Sintaxis PHP (268 archivos) | Sin errores |
| Enlaces de vistas y JS → controlador/método | 87 rutas, todas existen |
| Vistas requeridas por controladores (51) | Todas existen |
| Recursos CSS / JS / imágenes referenciados | Ninguno falta |
| JS vs. HTML modificado (menú, inicio) | Selectores intactos |
| Migraciones aplicadas en `paste_recuperada` | 6 de 6 (TOTP aplicada hoy) |
| Consultas SQL vs. tablas/columnas reales | Sin discrepancias |
| Pruebas automáticas (no aisladas) | 4/4 OK |
| 100 rutas sin sesión | 98 redirigen al login, 2 públicas 200, ningún 500 |
| 44 pantallas con sesión simulada (ADMIN y CAJERO) | Todas cargan con datos reales, sin avisos ni errores |

## Corregido
- **Configuración / Perfil**: faltaban 4 columnas de 2FA → migración aplicada (con respaldo).
- **Direcciones incompletas** (`/productos/editar`, `/inventario/kardex`, `/caja/reporte`, `/mesas/detalle`, `/ticket/venta` sin id): mostraban un error fatal con la ruta del servidor → ahora responden 404 "Faltan datos en la dirección solicitada" (`app/core/Router.php`).

## Observaciones (sin cambios)
- `/insumos` y `/recetas` están desactivados a propósito en su controlador ("Módulo no disponible").
- `GET /auth/authenticate` muestra una página en blanco (solo acepta POST); inofensivo.
- Las 8 pruebas `Isolated*` requieren la base sintética `sistemap_security_test_20261028`; no se ejecutaron.
- No se verificó la consola del navegador con sesión real (el panel no tiene sesión iniciada).

## Segunda pasada — con sesión real (ADMIN), 18/12/2026
- 36 pantallas y endpoints abiertos con la sesión del usuario: todos 200, sin errores PHP ni SQL.
- Recorrido visual sin errores de consola: Inicio, POS (carrito agregar/quitar, sin cobrar), Mesas (detalle), Caja, Historial, Rendición #77 (nueva ventana de impresión + vista previa), Productos, Editar producto, Inventario, Categorías (modal nueva), Menú diario, Reportes (gráficos y detalle de ticket), Facturación, SUNAT, Notificaciones (canal en vivo responde), Usuarios, Configuración, Perfil, Papelera.
- Corregido: textos con fuente Quicksand (Mesas, Papelera) salían con serifa porque esa fuente no se carga → ahora usan la fuente del sistema (`ui.css`).
- No se ejecutaron acciones que guardan datos (ventas, cierres, altas, ediciones, envíos a SUNAT).

## Tercera pasada — flujos que guardan datos (autorizado por el usuario)
Caja usada: **Caja Restaurante, sesión #83** (la sesión #82 de Pastelería, abierta, no se tocó).

| Flujo | Resultado |
|---|---|
| Abrir caja | OK (monto inicial quedó S/ 0.02 por error de tipeo en la prueba) |
| Venta TICKET efectivo S/ 1.00 (taper) | OK · venta 4153, ticket 00004106, pago registrado, sin envío a SUNAT |
| Pedido en Mesa 13 → cobro | OK · mesa pasó a OCUPADA y volvió a LIBRE · venta 4154, ticket 00004107 |
| Ingreso S/ 0.50 y salida S/ 0.30 | OK |
| Rendir y cerrar caja (declarado S/ 2.22) | OK · cuadrado, cálculos correctos (0.02 + 2.00 + 0.50 − 0.30) |
| Imprimir cierre (ticket con movimientos y explicación) | OK |
| Categoría: crear → editar → eliminar | OK (id 12, dada de baja) |
| Producto: crear → editar precio → eliminar | OK (id 200, dado de baja) |
| Protección CSRF | OK · una eliminación sin token fue rechazada |

Corregido en esta pasada:
- Ventana de cobro del POS: encabezado "CAJA" con fondo blanco fijo y texto casi invisible → ahora usa los colores del tema (`myn-pos.css`).
- Rendición de caja en modo oscuro: la diferencia salía en blanco en vez de verde/rojo → corregido (`ui.css`).

Observaciones (sin cambios):
- Para ADMIN la lista de Productos (vista de inventario) no tiene botón Eliminar; ya era así antes del rediseño.
- El botón de la ventana de cobro dice siempre "RESOLVER PENDIENTES", aunque el pago ya esté completo (texto original).
- Datos de prueba que quedaron en la base: ventas 4153 y 4154 (S/ 2.00 en total), sesión de caja #83 y sus 2 movimientos, y la categoría 12 y el producto 200 dados de baja.
