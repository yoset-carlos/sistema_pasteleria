<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/comanda.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/comanda.css') ?>">
<!-- Cargar Chart.js desde CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>

<style>
@media print {
    .no-print { display: none !important; }
    .navbar { display: none !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: white !important; font-size: 7pt; color: black !important; }
    .container { max-width: 100% !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
    table { width: 100% !important; border-collapse: collapse !important; font-weight: 700; }
    table th { 
        font-weight: 950 !important; 
        text-transform: uppercase; 
        color: #000 !important;
        text-shadow: 0.5px 0px 0px #000, -0.5px 0px 0px #000; /* Simulate extra thickness */
        background-color: transparent !important;
    }
    table td { font-weight: 700 !important; color: #000 !important; }
    table, th, td { border: 1.5px solid #000 !important; }
    
    /* Forzar visibilidad del reporte detallado */
    .d-print-block { display: block !important; visibility: visible !important; }
    .d-print-none { display: none !important; }
}

/* Estilos extra para UX */
.btn-danger { transition: transform 0.2s; }
.btn-danger:active { transform: scale(0.95); }
.reporte-resumen { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border: 1px solid var(--myn-border); border-radius: 14px; background: var(--myn-surface); overflow: hidden; }
.reporte-resumen > div { padding: 1rem 1.2rem; border-right: 1px solid var(--myn-border); }
.reporte-resumen > div:last-child { border-right: 0; }
.reporte-resumen span, .reporte-resumen small { display: block; color: var(--myn-muted); }
.reporte-resumen strong { display: block; font-size: 1.35rem; color: var(--myn-ink); }
@media (max-width: 700px) { .reporte-resumen { grid-template-columns: 1fr; } .reporte-resumen > div { border-right: 0; border-bottom: 1px solid var(--myn-border); } .reporte-resumen > div:last-child { border-bottom: 0; } }
</style>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h2><i class="bi bi-bar-chart-line"></i> Reportes y Estadísticas</h2>
        <button class="btn btn-primary btn-lg shadow-sm" onclick="window.print()" id="btnImprimirReporte">
            <i class="bi bi-printer-fill"></i> Imprimir Reporte Detallado
        </button>
    </div>

    <!-- Título para Impresión -->
    <div class="d-none d-print-block text-center mb-4">
        <h2>REPORTE DETALLADO DE VENTAS</h2>
        <p class="mb-0">Rango: <?= date('d/m/Y', strtotime($desde)) ?> hasta <?= date('d/m/Y', strtotime($hasta)) ?></p>
        <hr>
    </div>

    <!-- Filtros -->
    <div class="card mb-4 no-print">
        <div class="card-body">
            <form action="" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Desde</label>
                    <input type="date" name="desde" class="form-control" value="<?= $desde ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Hasta</label>
                    <input type="date" name="hasta" class="form-control" value="<?= $hasta ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Caja</label>
                    <select name="caja_id" class="form-select">
                        <option value="">Todas</option>
                        <?php foreach($cajas as $c): ?>
                            <option value="<?= (int)$c->id ?>" <?= ($caja_selected == $c->id) ? 'selected' : '' ?>><?= htmlspecialchars((string)$c->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                </div>
                <div class="col-md-12 mt-2">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-secondary" onclick="setRango('hoy')">Hoy</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="setRango('semana')">Semana</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="setRango('mes')">Mes</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="setRango('bimestre')">Bimestre</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="setRango('trimestre')">Trimestre</button>
                    </div>
                </div>
                <div class="col-12"><small class="text-muted">Los siguientes filtros se aplican solo a los movimientos de inventario.</small></div>
                <!-- Filtros específicos de Inventario -->
                <div class="col-md-3">
                    <label class="form-label">Negocio</label>
                    <select name="tipo_negocio" class="form-select">
                        <option value="">Todos</option>
                        <option value="RESTAURANTE" <?= ($tipo_negocio === 'RESTAURANTE') ? 'selected' : '' ?>>Restaurante</option>
                        <option value="PASTELERIA" <?= ($tipo_negocio === 'PASTELERIA') ? 'selected' : '' ?>>Pastelería</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Categoría</label>
                    <select name="categoria_id" class="form-select">
                        <option value="">Todas</option>
                        <?php foreach($categorias as $cat): ?>
                            <option value="<?= (int)$cat->id ?>" <?= ($categoria_id == $cat->id) ? 'selected' : '' ?>><?= htmlspecialchars((string)$cat->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Producto</label>
                    <select name="producto_id" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach($productos as $p): ?>
                            <option value="<?= (int)$p->id ?>" <?= ($producto_id == $p->id) ? 'selected' : '' ?>><?= htmlspecialchars((string)$p->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tipo Movimiento</label>
                    <select name="tipo_movimiento" class="form-select">
                        <option value="">Todos</option>
                        <option value="ENTRADA" <?= ($tipo_movimiento === 'ENTRADA') ? 'selected' : '' ?>>Entrada</option>
                        <option value="SALIDA" <?= ($tipo_movimiento === 'SALIDA') ? 'selected' : '' ?>>Salida</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php $totalVentasResumen = $resumen_origen['POS']['total'] + $resumen_origen['EXTERNA']['total']; ?>
    <section class="mb-4 no-print" aria-label="Resumen de ventas del periodo">
        <div class="reporte-resumen">
            <div><span>Ventas del periodo</span><strong>S/ <?= number_format($totalVentasResumen, 2) ?></strong><small>Ventas registradas como pagadas</small></div>
            <div><span>Ventas del POS</span><strong>S/ <?= number_format($resumen_origen['POS']['total'], 2) ?></strong><small><?= $resumen_origen['POS']['cantidad'] ?> ventas</small></div>
            <div><span>Emitido fuera de caja</span><strong>S/ <?= number_format($resumen_origen['EXTERNA']['total'], 2) ?></strong><small><?= $resumen_origen['EXTERNA']['cantidad'] ?> ventas</small></div>
        </div>
        <p class="small text-muted mt-2 mb-0"><?= $caja_selected ? 'Al seleccionar una caja se muestran sus ventas; las emisiones fuera de caja no pertenecen a ella.' : 'El total incluye las emisiones fuera de caja. No representa el efectivo a rendir; consulta Caja y turnos para la rendición.' ?></p>
    </section>

    <!-- Gráficos -->
    <div class="row mb-4 no-print">
        <!-- Ventas por Día -->
        <div class="col-md-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Ventas diarias (S/) <small class="text-muted fw-normal"><?= $caja_selected ? '· caja seleccionada' : '· incluye emisiones fuera de caja' ?></small></div>
                <div class="card-body">
                    <canvas id="chartVentas"></canvas>
                </div>
            </div>
        </div>
        <!-- Top Productos -->
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Top 10 Productos</div>
                <div class="card-body">
                    <canvas id="chartTop"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Detalles Tabulados -->
    <div class="card shadow-sm no-print">
        <div class="card-header bg-white p-0">
            <ul class="nav nav-tabs card-header-tabs m-0" id="reporteTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active py-3 px-4 border-0 border-bottom border-primary border-3" id="ventas-tab" data-bs-toggle="tab" data-bs-target="#ventas" type="button" role="tab">
                        <i class="bi bi-receipt"></i> Detalle de Ventas
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 px-4" id="productos-tab" data-bs-toggle="tab" data-bs-target="#productos" type="button" role="tab">
                        <i class="bi bi-box-seam"></i> Productos Vendidos
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 px-4" id="ajustes-tab" data-bs-toggle="tab" data-bs-target="#ajustes" type="button" role="tab">
                        <i class="bi bi-arrow-down-up"></i> Ingresos y Salidas
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 px-4" id="stock-tab" data-bs-toggle="tab" data-bs-target="#stock" type="button" role="tab">
                        <i class="bi bi-boxes"></i> Stock Actual
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="reporteTabsContent">
                
                <!-- TAB VENTAS -->
                <div class="tab-pane fade show active" id="ventas" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha/Hora</th>
                                    <th>Comprobante</th>
                                    <th>Cliente</th>
                                    <th>Vendedor</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-center no-print">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $totalPeriodo = 0;
                                foreach($detalle as $v): 
                                    $totalPeriodo += $v->total;
                                ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($v->fecha_emision)) ?></td>
                                        <td><?= htmlspecialchars((string)$v->tipo_comprobante) ?> - <?= htmlspecialchars((string)$v->correlativo) ?><?php if (($v->origen ?? 'POS') === 'EXTERNA'): ?><span class="badge bg-info text-dark ms-1">Fuera de caja</span><?php endif; ?><?php if (!empty($v->sunat_estado) && $v->tipo_comprobante !== 'TICKET'): ?><span class="badge bg-secondary ms-1"><?= htmlspecialchars((string)$v->sunat_estado) ?></span><?php endif; ?></td>
                                        <td><?= htmlspecialchars((string)$v->cliente_nombre) ?></td>
                                        <td><?= htmlspecialchars((string)$v->vendedor) ?></td>
                                        <td class="text-end">S/ <?= number_format($v->total, 2) ?></td>
                                         <td class="text-center no-print">
                                            <button class="btn btn-sm btn-outline-info" onclick="verDetalleTicket(<?= $v->id ?>, '<?= $v->tipo_comprobante ?> - <?= $v->correlativo ?>')" title="Ver Detalle">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-dark ms-1" onclick="imprimirComandaEnPagina('<?= BASE_URL ?>/ticket/comanda_venta/<?= $v->id ?>').catch(() => {})" title="Imprimir">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                            <?php if ($v->tipo_comprobante === 'TICKET' && ($v->origen ?? 'POS') === 'POS'): ?>
                                                <button class="btn btn-sm btn-outline-warning ms-1" onclick="reajustarVenta(<?= (int)$v->id ?>)" title="Anular y corregir en POS"><i class="bi bi-arrow-counterclockwise"></i></button>
                                            <?php elseif (Auth::hasPermission('facturacion.anular')): ?>
                                                <a class="btn btn-sm btn-outline-warning ms-1" href="<?= BASE_URL ?>/facturacion?buscar=<?= rawurlencode((string)$v->correlativo) ?>" title="Gestionar comprobante en Facturación"><i class="bi bi-receipt"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($detalle)): ?><tr><td colspan="6" class="text-center py-4">No hay ventas para los filtros seleccionados.</td></tr><?php endif; ?>
                            </tbody>
                            <tfoot class="table-dark">
                                <tr>
                                    <td colspan="4" class="text-end fw-bold">TOTAL PERIODO:</td>
                                    <td class="text-end fw-bold">S/ <?= number_format($totalPeriodo, 2) ?></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- TAB PRODUCTOS -->
                <div class="tab-pane fade" id="productos" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Producto</th>
                                    <th>Categoría</th>
                                    <th class="text-center">Cant. Vendida</th>
                                    <th class="text-end">Total Generado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($productos_vendidos)): ?>
                                    <tr><td colspan="5" class="text-center py-4">No hay ventas en este periodo.</td></tr>
                                <?php else: ?>
                                    <?php $rank = 1; foreach($productos_vendidos as $p): ?>
                                    <tr <?= ($rank <= 3) ? 'class="table-warning"' : '' ?>>
                                        <td class="fw-bold"><?= $rank++ ?>°</td>
                                        <td><?= htmlspecialchars((string)$p->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars((string)$p->categoria, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                                        <td class="text-center fw-bold"><?= $p->cantidad ?></td>
                                        <td class="text-end">S/ <?= number_format($p->total, 2) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB INVENTARIO (KARDEX COMPLETO) -->
                <div class="tab-pane fade" id="ajustes" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0" id="tablaInventario">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha / Hora</th>
                                    <th>Producto</th>
                                    <th>Categoría</th>
                                    <th>Negocio</th>
                                    <th>Tipo</th>
                                    <th>Cantidad</th>
                                    <th>Stock Anterior</th>
                                    <th>Stock Actual</th>
                                    <th>Usuario</th>
                                    <th>Caja</th>
                                    <th>Motivo / Observación</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($movimientos_inventario)): ?>
                                    <tr><td colspan="11" class="text-center py-4">No hay movimientos de inventario en este periodo.</td></tr>
                                <?php else: ?>
                                    <?php foreach($movimientos_inventario as $m): ?>
                                    <tr>
                                        <td class="text-nowrap small"><?= date('d/m/Y H:i', strtotime($m->fecha)) ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars((string)$m->producto_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars((string)$m->categoria_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                                        <td><span class="badge bg-<?= $m->tipo_negocio === 'RESTAURANTE' ? 'primary' : 'success' ?>"><?= $m->tipo_negocio ?></span></td>
                                        <td>
                                            <?php if($m->tipo_movimiento === 'ENTRADA'): ?>
                                                <span class="badge bg-success">ENTRADA</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">SALIDA</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center fw-bold"><?= (float)$m->cantidad ?></td>
                                        <td class="text-center"><?= (float)$m->stock_anterior ?></td>
                                        <td class="text-center fw-bold"><?= (float)$m->stock_nuevo ?></td>
                                        <td class="small"><?= htmlspecialchars((string)$m->usuario_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td class="small"><?= htmlspecialchars((string)($m->caja_nombre ?? '-'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td class="small text-muted">
                                            <span class="fw-bold text-uppercase"><?= $m->concepto ?></span>
                                            <?php if($m->motivo): ?> — <?= htmlspecialchars($m->motivo) ?><?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-2 text-muted small">
                        Total: <?= count($movimientos_inventario) ?> movimientos
                    </div>
                </div>
                </div>

                <!-- TAB STOCK ACTUAL -->
                <div class="tab-pane fade" id="stock" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Producto</th>
                                    <th>Categoría</th>
                                    <th class="text-end">Precio (S/)</th>
                                    <th class="text-center">Stock Actual</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($todos_productos as $tp): ?>
                                    <tr class="<?= $tp->stock_actual <= $tp->stock_minimo ? 'table-danger' : '' ?>">
                                        <td><?= htmlspecialchars((string)$tp->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string)$tp->categoria_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td class="text-end fw-bold"><?= number_format($tp->precio_venta, 2) ?></td>
                                        <td class="text-center fw-bold fs-5">
                                            <?= floatval($tp->stock_actual) ?>
                                            <?php if($tp->stock_actual <= $tp->stock_minimo): ?>
                                                <i class="bi bi-exclamation-circle-fill text-danger small" title="Stock Bajo"></i>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div> <!-- tab-content -->
        </div> <!-- card-body -->
    </div> <!-- card shadow-sm no-print -->

    <!-- SECCIÓN EXCLUSIVA PARA IMPRESIÓN (DETALLADA) -->
    <div class="d-none d-print-block">
        <?php 
        $currentVentaId = null;
        $granTotalItems = 0;
        ?>
        <div class="container-fluid">
            <!-- TITULO Y RANGO -->
            <div class="text-center mb-4">
                <h2 class="fw-bold">REPORTE DETALLADO DE VENTAS</h2>
                <p class="mb-0">Rango: <?= date('d/m/Y', strtotime($desde)) ?> hasta <?= date('d/m/Y', strtotime($hasta)) ?></p>
                <p class="mb-0"><?= $caja_selected ? 'Ventas de la caja seleccionada; no incluye emisiones fuera de caja.' : 'Incluye ventas del POS y emisiones fuera de caja.' ?></p>
                <p class="mb-0">POS: S/ <?= number_format($resumen_origen['POS']['total'], 2) ?> | Fuera de caja: S/ <?= number_format($resumen_origen['EXTERNA']['total'], 2) ?> | Total de ventas: S/ <?= number_format($totalVentasResumen, 2) ?></p>
                <hr>
            </div>

            <!-- 1. DETALLE DE VENTAS POR TICKET (Restaurado) -->
            <?php 
            $currentVentaId = null;
            $granTotalItems = 0;
            ?>
            <h4 class="text-center fw-bold">DETALLE DE VENTAS POR TICKET</h4>
            <table class="table table-bordered table-sm mt-3" style="font-size: 0.65rem;">
                <thead class="table-dark">
                    <tr>
                        <th>Ticket / Fecha</th>
                        <th>Producto</th>
                        <th class="text-center">Cant.</th>
                        <th class="text-end">P. Unit</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($detalle_items)): ?>
                        <tr><td colspan="5" class="text-center py-4">No hay detalles para este periodo.</td></tr>
                    <?php else: ?>
                        <?php foreach($detalle_items as $item): ?>
                            <?php if($currentVentaId !== $item->venta_id): 
                                $currentVentaId = $item->venta_id;
                            ?>
                                <tr class="table-light">
                                    <td colspan="5" class="fw-bold pt-3 pb-2">
                                        <i class="bi bi-receipt"></i> <?= htmlspecialchars((string)$item->tipo_comprobante, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> - <?= htmlspecialchars((string)$item->correlativo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> 
                                        | <?= date('d/m/Y H:i', strtotime($item->fecha_emision)) ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td class="text-muted small"><?= htmlspecialchars((string)$item->correlativo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td>
                                    <?= htmlspecialchars((string)($item->producto_nombre ?? 'Producto no encontrado'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    <?php if($item->notas): ?>
                                        <div class="fw-bold text-dark mt-1" style="font-size: 0.85rem; text-transform: uppercase;">
                                            <?= htmlspecialchars((string)$item->notas, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold" style="font-size: 0.8rem;"><?= (float)$item->cantidad ?></td>
                                <td class="text-end fw-bold" style="font-size: 0.8rem;">S/ <?= number_format($item->precio_unitario, 2) ?></td>
                                <td class="text-end fw-bold" style="font-size: 0.8rem;">S/ <?= number_format($item->subtotal, 2) ?></td>
                            </tr>
                            <?php $granTotalItems += (float)$item->subtotal; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-dark">
                        <td colspan="4" class="text-end fw-bold" style="font-size: 0.85rem;">TOTAL GENERAL DEL PERIODO:</td>
                        <td class="text-end fw-bold" style="font-size: 0.85rem;">S/ <?= number_format($granTotalItems, 2) ?></td>
                    </tr>
                </tfoot>
            </table>

            <!-- 2. RANKING: RESTAURANTE (GENERAL) -->
            <div class="mt-5" style="page-break-before: always;">
                <h4 class="text-center fw-bold" style="color: #4a3b32;">RANKING: RESTAURANTE (GENERAL)</h4>
                <table class="table table-bordered table-sm mt-3" style="font-size: 0.75rem; border-color: #000;">
                    <thead>
                        <tr style="border-bottom: 2px solid #000;">
                            <th style="width: 40px; font-weight: 950;">#</th>
                            <th style="font-weight: 950;">PRODUCTO</th>
                            <th style="font-weight: 950;">CATEGORÍA</th>
                            <th class="text-center" style="font-weight: 950; width: 80px;">CANT.</th>
                            <th class="text-end" style="font-weight: 950; width: 100px;">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Ranking GENERAL (Sin Detalles)
                        $rankingRestGeneral = array_filter($productos_vendidos, function($p) { 
                            return $p->tipo_negocio === 'RESTAURANTE' || in_array($p->categoria, ['Desayunos', 'Desayuno', 'Menú del Día']);
                        });
                        
                        // Custom Sort: Completo -> Basico -> Desayunos -> Others
                        usort($rankingRestGeneral, function($a, $b) {
                            $prio = function($name) {
                                $n = strtolower($name);
                                if (str_contains($n, 'completo')) return 1;
                                if (str_contains($n, 'basico') || str_contains($n, 'básico')) return 2;
                                if (str_contains($n, 'desayuno')) return 3;
                                return 99;
                            };
                            
                            $pa = $prio($a->nombre);
                            $pb = $prio($b->nombre);
                            
                            if ($pa === $pb) return $b->cantidad - $a->cantidad; // Tie-break by qty
                            return $pa - $pb;
                        });

                        if(empty($rankingRestGeneral)): ?>
                            <tr><td colspan="5" class="text-center">Sin datos.</td></tr>
                        <?php else: ?>
                            <?php $rank = 1; foreach($rankingRestGeneral as $p): ?>
                            <tr>
                                <td class="fw-bold"><?= $rank++ ?></td>
                                <td class="fw-bold"><?= htmlspecialchars((string)$p->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)$p->categoria, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td class="text-center fw-bold"><?= $p->cantidad ?></td>
                                <td class="text-end fw-bold">S/ <?= number_format($p->total, 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot style="border-top: 2px solid #000;">
                        <tr>
                            <td colspan="3" class="text-end fw-bold">TOTAL:</td>
                            <td class="text-center fw-bold"><?= array_sum(array_column($rankingRestGeneral, 'cantidad')) ?></td>
                            <td class="text-end fw-bold">S/ <?= number_format(array_sum(array_column($rankingRestGeneral, 'total')), 2) ?></td>
                        </tr>
                    </tfoot>
                </table>

                <!-- 2.1 RANKING: DETALLE / SEGUNDOS (MATRIZ) -->
                <h4 class="text-center fw-bold mt-5" style="color: #4a3b32;">RANKING: DETALLE / SEGUNDOS</h4>
                <?php
                // 1. Preparar Datos para Matriz
                $rankingRestDetalle = array_filter($productos_vendidos_detalle, function($p) { 
                    $cats = ['Desayunos', 'Desayuno', 'Menú del Día', 'Extras'];
                    return $p->tipo_negocio === 'RESTAURANTE' || in_array($p->categoria, $cats);
                });

                $matrix = [];
                $columns = []; 
                $rows = [];    
                $rowTotalsMoney = []; // Total dinero por fila
                $grandTotalQty = 0;
                $grandTotalMoney = 0;

                // Construcción de la Matriz
                foreach ($rankingRestDetalle as $p) {
                    // 1. Limpieza del Segundo / Fila
                    $raw = $p->detalle;
                    $parts = explode('|', $raw);
                    $cleanParts = [];
                    foreach($parts as $part) {
                         $part = trim($part);
                         $pLower = strtolower($part);
                         if (empty($part) || $part === '-') continue;
                         if (str_contains($pLower, 'sopa')) continue;
                         if (str_contains($pLower, 'entrada')) continue;
                         if (str_contains($pLower, 'refresco')) continue;
                         if (str_contains($pLower, 'bebida')) continue;
                         $cleanParts[] = $part;
                    }
                    // Si no hay detalle (ej. Lomo Saltado sin nota), usar el nombre del producto
                    $segundoName = !empty($cleanParts) ? implode(' | ', $cleanParts) : $p->nombre;
                    
                    // 2. Definición de Columna (Agrupación)
                    $colName = $p->nombre;
                    if ($p->categoria === 'Desayunos') {
                        $colName = 'DESAYUNOS';
                    } elseif ($p->categoria === 'Extras') {
                        $colName = 'EXTRAS';
                    }
                    
                    // Inicializar
                    if (!isset($matrix[$segundoName])) $matrix[$segundoName] = [];
                    if (!isset($matrix[$segundoName][$colName])) $matrix[$segundoName][$colName] = 0;
                    if (!isset($rowTotalsMoney[$segundoName])) $rowTotalsMoney[$segundoName] = 0;

                    // Acumular
                    $matrix[$segundoName][$colName] += $p->cantidad;
                    $rowTotalsMoney[$segundoName] += $p->total;

                    // Track Columns & Rows
                    $columns[$colName] = ($columns[$colName] ?? 0) + $p->cantidad;
                    $rows[$segundoName] = ($rows[$segundoName] ?? 0) + $p->cantidad;
                    
                    $grandTotalQty += $p->cantidad;
                    $grandTotalMoney += $p->total;
                }
                
                // Ordenar Columnas: Completo -> Basico -> Desayunos -> Extras -> Otros
                uksort($columns, function($a, $b) {
                    $prio = function($n) {
                        $n = strtolower($n);
                        if (str_contains($n, 'completo')) return 1;
                        if (str_contains($n, 'basico') || str_contains($n, 'básico')) return 2;
                        if (str_contains($n, 'desayuno')) return 3;
                        if (str_contains($n, 'extra')) return 4;
                        return 99;
                    };
                    return $prio($a) - $prio($b);
                });
                
                // Ordenar Filas (Por cantidad total desc)
                arsort($rows);
                ?>

                <table class="table table-bordered table-sm mt-3" style="font-size: 0.70rem; border-color: #000;">
                    <thead>
                        <tr style="border-bottom: 2px solid #000; background-color: #f8f9fa;">
                            <th style="font-weight: 950; vertical-align: middle;">SEGUNDOS / PLATOS</th>
                            <?php 
                            // Mapeo de Abreviaturas
                            $abbr = [
                                'Almuerzo Completo' => 'MENU<br>COMPLETO',
                                'Almuerzo Básico' => 'MENU<br>BASICO',
                                'DESAYUNOS' => 'DESAY.',
                                'DESAYUNO' => 'DESAY.',
                                'EXTRAS' => 'EXTRAS'
                            ];
                            foreach(array_keys($columns) as $colName): 
                                $displayName = $abbr[$colName] ?? strtoupper($colName);
                            ?>
                                <th class="text-center" style="font-weight: 950; min-width: 60px; line-height: 1.1;"><?= $displayName ?></th>
                            <?php endforeach; ?>
                            <th class="text-center bg-light" style="font-weight: 950; border-left: 2px solid #000;">CANT.</th>
                            <th class="text-end bg-light" style="font-weight: 950;">TOTAL S/</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($matrix)): ?>
                            <tr><td colspan="<?= count($columns) + 3 ?>" class="text-center">Sin datos.</td></tr>
                        <?php else: ?>
                            <?php foreach(array_keys($rows) as $segundo): ?>
                                <tr>
                                    <td class="fw-bold text-uppercase"><?= $segundo ?></td>
                                    <?php foreach(array_keys($columns) as $col): ?>
                                        <td class="text-center">
                                            <?= isset($matrix[$segundo][$col]) && $matrix[$segundo][$col] > 0 ? $matrix[$segundo][$col] : '-' ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="text-center fw-bold bg-light" style="border-left: 2px solid #000;">
                                        <?= $rows[$segundo] ?>
                                    </td>
                                    <td class="text-end fw-bold bg-light">
                                        <?= number_format($rowTotalsMoney[$segundo], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot style="border-top: 2px solid #000;">
                        <tr style="background-color: #e9ecef;">
                            <td class="text-end fw-bold">TOTALES:</td>
                            <?php foreach($columns as $colName => $qty): ?>
                                <td class="text-center fw-bold"><?= $qty ?></td>
                            <?php endforeach; ?>
                            <td class="text-center fw-bold fs-6" style="border-left: 2px solid #000;"><?= $grandTotalQty ?></td>
                            <td class="text-end fw-bold fs-6">S/ <?= number_format($grandTotalMoney, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- 3. RANKING: PASTELERÍA -->
            <h4 class="text-center fw-bold mt-5" style="color: #4a3b32;">RANKING: PASTELERÍA</h4>
            <table class="table table-bordered table-sm mt-3" style="font-size: 0.75rem; border-color: #000;">
                <thead>
                    <tr style="border-bottom: 2px solid #000;">
                        <th style="width: 40px; font-weight: 950;">#</th>
                        <th style="font-weight: 950;">PRODUCTO</th>
                        <th style="font-weight: 950;">CATEGORÍA</th>
                        <th class="text-center" style="font-weight: 950; width: 80px;">CANT.</th>
                        <th class="text-end" style="font-weight: 950; width: 100px;">TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rankingPast = array_filter($productos_vendidos, function($p) { 
                        return in_array($p->tipo_negocio, ['PASTELERIA', 'CAFETERIA']) && !in_array($p->categoria, ['Desayunos', 'Desayuno', 'Menú del Día']); 
                    });
                    if(empty($rankingPast)): ?>
                        <tr><td colspan="5" class="text-center">Sin datos.</td></tr>
                    <?php else: ?>
                        <?php $rank = 1; foreach($rankingPast as $p): ?>
                        <tr>
                            <td class="fw-bold"><?= $rank++ ?></td>
                            <td class="fw-bold"><?= htmlspecialchars((string)$p->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)$p->categoria, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td class="text-center fw-bold"><?= $p->cantidad ?></td>
                            <td class="text-end fw-bold">S/ <?= number_format($p->total, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot style="border-top: 2px solid #000;">
                    <tr>
                        <td colspan="3" class="text-end fw-bold">TOTAL:</td>
                        <td class="text-center fw-bold"><?= array_sum(array_column($rankingPast, 'cantidad')) ?></td>
                        <td class="text-end fw-bold">S/ <?= number_format(array_sum(array_column($rankingPast, 'total')), 2) ?></td>
                    </tr>
                </tfoot>
            </table>

            <!-- 4. KARDEX COMPLETO (INGRESOS Y SALIDAS DE INVENTARIO) -->
            <div class="mt-5" style="page-break-before: always;">
                <h4 class="text-center fw-bold">KARDEX — INGRESOS Y SALIDAS DE INVENTARIO</h4>
                <p class="text-center small mb-2">
                    <?php if($tipo_negocio): ?>Negocio: <?= $tipo_negocio ?> | <?php endif; ?>
                    <?php if($categoria_id): ?>Categoría filtrada | <?php endif; ?>
                    <?php if($producto_id): ?>Producto filtrado | <?php endif; ?>
                    <?php if($tipo_movimiento): ?>Tipo: <?= $tipo_movimiento ?> | <?php endif; ?>
                    Total: <?= count($movimientos_inventario) ?> movimientos
                </p>
                <table class="table table-bordered table-sm mt-3" style="font-size: 0.6rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha/Hora</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Negocio</th>
                            <th>Tipo</th>
                            <th class="text-center">Cant.</th>
                            <th class="text-center">St. Ant.</th>
                            <th class="text-center">St. Act.</th>
                            <th>Usuario</th>
                            <th>Caja</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($movimientos_inventario)): ?>
                            <tr><td colspan="11" class="text-center">Sin movimientos.</td></tr>
                        <?php else: ?>
                            <?php foreach($movimientos_inventario as $m): ?>
                            <tr>
                                <td><?= date('d/m H:i', strtotime($m->fecha)) ?></td>
                                <td><?= htmlspecialchars((string)$m->producto_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)$m->categoria_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= $m->tipo_negocio ?></td>
                                <td><?= $m->tipo_movimiento ?></td>
                                <td class="text-center"><?= (float)$m->cantidad ?></td>
                                <td class="text-center"><?= (float)$m->stock_anterior ?></td>
                                <td class="text-center"><?= (float)$m->stock_nuevo ?></td>
                                <td><?= htmlspecialchars((string)$m->usuario_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($m->caja_nombre ?? '-'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td class="text-uppercase"><?= htmlspecialchars((string)($m->concepto . ($m->motivo ? ': ' . $m->motivo : '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div> <!-- CIERRE CONTAINER PRINCIPAL (ABIERTO EN LINEA 5) -->

<!-- Modal Detalle de Ticket -->
<div class="modal fade" id="modalDetalleTicket" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title"><i class="bi bi-receipt"></i> Detalle: <span id="lblTicketNombre"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Producto</th>
                            <th class="text-center">Cant.</th>
                            <th class="text-end pe-3">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="listaDetalleTicket">
                        <!-- Se llena con JS -->
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>



<script>
const escapeReporteHtml = value => String(value).replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
function reajustarVenta(id) {
    if(!confirm('¿Desea ANULAR esta venta y cargar los productos al POS para corregirla?\n\nEsta acción devolverá el stock y anulará el ingreso en caja.')) return;

    // Mostrar feedback visual (Toast)
    mostrarToast('Iniciando proceso de reajuste...');

    // 1. Obtener detalles primero (para asegurar que podemos copiarlos)
    fetch('<?= BASE_URL ?>/reportes/ajax_get_detalles/' + id)
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            const items = data.items;
            
            // 2. Proceder a anular
            fetch('<?= BASE_URL ?>/reportes/anular', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id, csrf_token: '<?= Csrf::getToken() ?>'})
            })
            .then(r => {
                if (!r.ok) throw new Error('Error de servidor (' + r.status + ')');
                return r.json();
            })
            .then(res => {
                if(res.success) {
                    mostrarToast('Venta anulada. Redirigiendo al POS...', 'success');
                    sessionStorage.setItem('pos_cart_import', JSON.stringify(items));
                    if (res.correlativo_original) {
                        sessionStorage.setItem('pos_edit_correlativo', res.correlativo_original);
                    }
                    window.location.href = '<?= BASE_URL ?>/pos';
                } else {
                    alert('Error: ' + (res.error || 'No se pudo anular'));
                }
            })
            .catch(err => {
                console.error(err);
                alert('Error de red o servidor: ' + err.message);
            });
            
        } else {
            alert('No se pudieron recuperar los detalles de la venta.');
        }
    })
    .catch(err => alert('Error obteniendo detalles: ' + err));
}


// Encapsular inicialización de gráficos para esperar a que Chart.js cargue
window.addEventListener('load', function() {
    console.log("[Reports Debug] Iniciando renderizado de gráficos...");

    if (typeof Chart === 'undefined') {
        console.error("[Reports Debug] Error: Chart.js no se cargó correctamente desde el CDN.");
        return;
    }

    // Registro Global de Plugin de Etiquetas (con precaución)
    if (typeof ChartDataLabels !== 'undefined') {
        Chart.register(ChartDataLabels);
    } else {
        console.warn("[Reports Debug] Advertencia: ChartDataLabels no está disponible.");
    }

    // Preparar datos PHP para JS (inyectados por PHP)
    const ventasData = <?= json_encode($ventas_dia) ?>;
    const topData = <?= json_encode($top_prod) ?>;
    const reportCharts = [];
    const chartPalette = () => document.documentElement.dataset.theme === 'dark'
        ? { text: '#a7b6c9', grid: '#26364f', primary: '#5586b8' }
        : { text: '#52647c', grid: '#d5dfed', primary: '#174675' };
    Chart.defaults.color = chartPalette().text;
    Chart.defaults.borderColor = chartPalette().grid;

    // 1. Gráfico de Ventas
    const canvasVentas = document.getElementById('chartVentas');
    if (canvasVentas) {
        const ctxVentas = canvasVentas.getContext('2d');
        reportCharts.push(new Chart(ctxVentas, {
            type: 'bar',
            data: {
                labels: ventasData.map(item => item.fecha),
                datasets: [{
                    label: 'Total Vendido (S/)',
                    data: ventasData.map(item => item.total),
                    backgroundColor: chartPalette().primary + 'bf',
                    borderColor: chartPalette().primary,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, ticks: { color: chartPalette().text }, grid: { color: chartPalette().grid } }, x: { ticks: { color: chartPalette().text }, grid: { color: chartPalette().grid } } },
                plugins: {
                    datalabels: {
                        display: true,
                        anchor: 'end',
                        align: 'top',
                        color: chartPalette().text,
                        font: { weight: 'bold' },
                        formatter: (value) => 'S/ ' + parseFloat(value).toFixed(2)
                    }
                }
            }
        }));
    }

    // 2. Gráfico Top Productos
    const canvasTop = document.getElementById('chartTop');
    if (canvasTop) {
        const ctxTop = canvasTop.getContext('2d');
        reportCharts.push(new Chart(ctxTop, {
            type: 'doughnut',
            data: {
                labels: topData.map(item => item.nombre),
                datasets: [{
                    data: topData.map(item => item.cantidad),
                    backgroundColor: [
                        chartPalette().primary, '#3987e5', '#19a976', '#9085e9', '#d55181',
                        '#ffc359', '#58b1c9', '#b574f4', '#ef8976', '#88b1cc'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: { 
                    legend: { position: 'bottom', labels: { color: chartPalette().text } },
                    datalabels: {
                        color: '#fff',
                        font: { weight: 'bold', size: 12 },
                        formatter: (value, ctx) => {
                            let sum = 0;
                            let dataArr = ctx.chart.data.datasets[0].data;
                            dataArr.forEach(data => { sum += parseFloat(data); });
                            let percentage = sum > 0 ? (value * 100 / sum).toFixed(1) + "%" : "0%";
                            return value + "\n(" + percentage + ")";
                        },
                        textAlign: 'center'
                    }
                }
            }
        }));
    }
    window.addEventListener('sistemap:themechange', () => {
        const palette = chartPalette();
        Chart.defaults.color = palette.text;
        Chart.defaults.borderColor = palette.grid;
        reportCharts.forEach((chart) => {
            if (chart.options.scales) {
                Object.values(chart.options.scales).forEach((axis) => {
                    axis.ticks.color = palette.text;
                    axis.grid.color = palette.grid;
                });
            }
            if (chart.options.plugins.legend) chart.options.plugins.legend.labels.color = palette.text;
            if (chart.options.plugins.datalabels && chart.config.type === 'bar') chart.options.plugins.datalabels.color = palette.text;
            chart.update();
        });
    });
    
    console.log("[Reports Debug] Gráficos renderizados con éxito.");
});

function verDetalleTicket(id, nombre) {
    document.getElementById('lblTicketNombre').innerText = nombre;
    const lista = document.getElementById('listaDetalleTicket');
    lista.innerHTML = '<tr><td colspan="3" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div> Cargando...</td></tr>';
    
    let modal = new bootstrap.Modal(document.getElementById('modalDetalleTicket'));
    modal.show();

    fetch('<?= BASE_URL ?>/reportes/ajax_get_detalles/' + id)
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            lista.innerHTML = '';
            let total = 0;
            data.items.forEach(item => {
                total += item.precio * item.cantidad;
                lista.innerHTML += `
                    <tr>
                         <td class="ps-3">${escapeReporteHtml(item.nombre)} <br><small class="text-muted">${escapeReporteHtml(item.nota || '')}</small></td>
                        <td class="text-center">${item.cantidad}</td>
                        <td class="text-end pe-3">S/ ${(item.precio * item.cantidad).toFixed(2)}</td>
                    </tr>
                `;
            });
            lista.innerHTML += `
                <tr class="table-dark">
                    <td colspan="2" class="text-end fw-bold">TOTAL:</td>
                    <td class="text-end fw-bold pe-3">S/ ${total.toFixed(2)}</td>
                </tr>
            `;
        } else {
            lista.innerHTML = '<tr><td colspan="3" class="text-center text-danger">Error al cargar datos</td></tr>';
        }
    })
    .catch(err => {
        lista.innerHTML = '<tr><td colspan="3" class="text-center text-danger">Error de red</td></tr>';
    });
}

function setRango(tipo) {
    // Ajuste: El día cambia a las 11:00 PM (sumamos 1 hora al tiempo local)
    const ahora = new Date();
    const hoy = new Date(ahora.getTime() + (1 * 60 * 60 * 1000));
    
    let desde, hasta;

    // Función auxiliar para formato YYYY-MM-DD local
    const format = (d) => {
        let month = '' + (d.getMonth() + 1);
        let day = '' + d.getDate();
        let year = d.getFullYear();
        if (month.length < 2) month = '0' + month;
        if (day.length < 2) day = '0' + day;
        return [year, month, day].join('-');
    };

    hasta = format(hoy);

    if (tipo === 'hoy') {
        desde = hasta;
    } else if (tipo === 'semana') {
        const d = new Date(hoy);
        d.setDate(d.getDate() - 6); // Hace 6 días hasta hoy = Últimos 7 días
        desde = format(d);
    } else if (tipo === 'mes') {
        desde = format(new Date(hoy.getFullYear(), hoy.getMonth(), 1));
    } else if (tipo === 'bimestre') {
        let m = hoy.getMonth();
        let startM = m - (m % 2);
        desde = format(new Date(hoy.getFullYear(), startM, 1));
    } else if (tipo === 'trimestre') {
        let m = hoy.getMonth();
        let startM = m - (m % 3);
        desde = format(new Date(hoy.getFullYear(), startM, 1));
    }

    const form = document.querySelector('form');
    form.querySelector('input[name="desde"]').value = desde;
    form.querySelector('input[name="hasta"]').value = hasta;
    form.submit();
}

// Utilidad para Toasts de Bootstrap
function mostrarToast(mensaje, tipo = 'primary') {
    // Si no existe el contenedor, lo creamos
    let container = document.getElementById('toast-container');
    if(!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        container.style.zIndex = '1100';
        document.body.appendChild(container);
    }

    const id = 'toast-' + Date.now();
    const html = `
        <div id="${id}" class="toast align-items-center text-white bg-${tipo} border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi bi-info-circle me-2"></i> ${escapeReporteHtml(mensaje)}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', html);
    const toastEl = document.getElementById(id);
    const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
    toast.show();
    
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}
</script>

<div id="zonaImpresionComanda" class="comanda-print-zone" aria-hidden="true"></div>
<script src="<?= BASE_URL ?>/assets/js/comanda-print.js?v=<?= filemtime(PUBLIC_PATH . '/assets/js/comanda-print.js') ?>"></script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
