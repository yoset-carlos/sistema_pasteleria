<?php require_once APP_PATH . '/views/layouts/header.php'; 
// Calcular total actual en caja (Efectivo)
$efectivoVentas = $resumen['EFECTIVO']['total'] ?? 0;
$saldoActual = $sesion->monto_inicial + $sesion->total_ingresos - $sesion->total_egresos + $efectivoVentas;
?>

<div class="container mt-4">
    
    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php if($_GET['success'] == 'pago_actualizado'): ?>
                Medio de pago actualizado correctamente.
            <?php elseif($_GET['success'] == 'movimiento_ok'): ?>
                Movimiento registrado exitosamente.
            <?php else: ?>
                Operación exitosa.
            <?php endif; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Error al procesar la solicitud.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if(!empty($otrasSesiones)): ?>
        <div class="alert alert-warning border-0 shadow-sm mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-info-square-fill fs-3 me-3"></i>
                <div>
                    <h6 class="mb-0 fw-bold">Atención: Tienes otras cajas abiertas</h6>
                    <small>Recuerda que los totales son independientes por cada caja. 
                        <?php foreach($otrasSesiones as $os): ?>
                            <a href="<?= BASE_URL ?>/caja?caja_id=<?= $os->caja_id ?>" class="badge bg-dark text-decoration-none ms-1">Ver <?= $os->caja_nombre ?></a>
                        <?php endforeach; ?>
                    </small>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Encabezado -->
    <div class="row mb-4 align-items-center">
        <div class="col-md-8">
            <h2><i class="bi bi-cash-stack text-success"></i> <?= $sesion->caja_nombre ?></h2>
            <p class="text-muted mb-0">Sesión #<?= $sesion->id ?> | Apertura: <?= date('d/m/Y H:i', strtotime($sesion->fecha_apertura)) ?></p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= BASE_URL ?>/caja/historial" class="btn btn-outline-secondary mb-2">
                <i class="bi bi-clock-history"></i> Historial
            </a>
            <div class="d-flex justify-content-end gap-4">
                <div class="text-end">
                    <small class="text-muted d-block">Monto Inicial</small>
                    <h4 class="text-primary mb-0 fw-bold">S/ <?= number_format($sesion->monto_inicial, 2) ?></h4>
                </div>
                <!-- Separador vertical visual opcional
                <div style="border-left: 1px solid #ddd; margin: 0 10px;"></div>
                -->
                <div class="text-end">
                    <small class="text-muted d-block">Efectivo en Caja</small>
                    <h3 class="text-success mb-0 fw-bold">S/ <?= number_format($saldoActual, 2) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Botones de Acción (ARRIBA) -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex gap-3">
                <a href="<?= BASE_URL ?>/caja/nuevo_movimiento/INGRESO?sesion_id=<?= $sesion->id ?>" class="btn btn-success btn-lg flex-fill py-3 shadow-sm">
                    <i class="bi bi-plus-circle-fill me-2" style="font-size: 1.3rem;"></i>
                    <span class="fw-bold">Entrada Dinero</span>
                </a>
                <a href="<?= BASE_URL ?>/caja/nuevo_movimiento/EGRESO?sesion_id=<?= $sesion->id ?>" class="btn btn-danger btn-lg flex-fill py-3 shadow-sm">
                    <i class="bi bi-dash-circle-fill me-2" style="font-size: 1.3rem;"></i>
                    <span class="fw-bold">Salida / Gasto</span>
                </a>
            </div>
        </div>
    </div>

    <!-- NUEVA SECCIÓN: Resumen Actual de Caja -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow border-0">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0"><i class="bi bi-pie-chart-fill text-primary"></i> Resumen del Día</h5>
                </div>
                <div class="card-body p-4">
                    <?php 
                    // Calcular contadores
                    $totalDigital = 0;
                    $yapeCount = 0;
                    $yaped = 0;
                    $efectivoCount = 0;
                    
                    foreach($resumen as $metodo => $info) {
                        $monto = $info['total'];
                        $cant = $info['cantidad'];
                        
                        if(strtoupper($metodo) === 'YAPE' || strtoupper($metodo) === 'PLIN' || strtoupper($metodo) === 'TARJETA') {
                            $totalDigital += $monto;
                            $yapeCount += $cant;
                        } elseif(strtoupper($metodo) === 'EFECTIVO') {
                            $efectivoCount = $cant;
                        }
                    }
                    
                    $totalVendido = array_sum(array_column($ventas, 'total'));
                    ?>
                    
                    <!-- Cards de Métodos de Pago -->
                    <div class="row g-3 mb-4">
                        <!-- Card Efectivo -->
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100" style="border-left: 5px solid #4CAF50 !important;">
                                <div class="card-body text-center py-4">
                                    <div class="mb-2">
                                        <i class="bi bi-cash-stack text-success" style="font-size: 2.5rem;"></i>
                                    </div>
                                    <h6 class="text-muted text-uppercase mb-2" style="font-size: 0.75rem; letter-spacing: 1px;">Efectivo</h6>
                                    <h2 class="fw-bold text-success mb-2" style="font-size: 2.5rem;">S/ <?= number_format($efectivoVentas, 2) ?></h2>
                                    <p class="text-muted mb-0"><i class="bi bi-receipt"></i> <?= $efectivoCount ?> ventas</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Yape -->
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100" style="border-left: 5px solid #9C27B0 !important;">
                                <div class="card-body text-center py-4">
                                    <div class="mb-2">
                                        <i class="bi bi-phone-fill" style="font-size: 2.5rem; color: #9C27B0;"></i>
                                    </div>
                                    <h6 class="text-muted text-uppercase mb-2" style="font-size: 0.75rem; letter-spacing: 1px;">Yape</h6>
                                    <h2 class="fw-bold mb-2" style="font-size: 2.5rem; color: #9C27B0;">S/ <?= number_format($totalDigital, 2) ?></h2>
                                    <p class="text-muted mb-0"><i class="bi bi-receipt"></i> <?= $yapeCount ?> ventas</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card Total Vendido -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, #FFF9C4 0%, #FFF59D 100%);">
                                <div class="card-body text-center py-3">
                                    <div class="d-flex justify-content-center align-items-center gap-3">
                                        <i class="bi bi-wallet2-fill" style="font-size: 2rem; color: #F57C00;"></i>
                                        <div>
                                            <h6 class="text-uppercase mb-1" style="font-size: 0.8rem; color: #666; letter-spacing: 1px;">Total Vendido Hoy</h6>
                                            <h3 class="fw-bold mb-0" style="color: #E65100;">S/ <?= number_format($totalVendido, 2) ?></h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Desglose Detallado de Efectivo (Colapsable) -->
                    <div class="accordion" id="detalleEfectivo">
                        <div class="accordion-item border-0 shadow-sm">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDetalle">
                                    <i class="bi bi-list-ul me-2"></i> <strong>Detalle de Efectivo en Caja</strong>
                                </button>
                            </h2>
                            <div id="collapseDetalle" class="accordion-collapse collapse" data-bs-parent="#detalleEfectivo">
                                <div class="accordion-body">
                                    <table class="table table-sm table-borderless mb-3">
                                        <tr>
                                            <td class="text-muted">• Monto Inicial:</td>
                                            <td class="text-end fw-bold">S/ <?= number_format($sesion->monto_inicial, 2) ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">• Ventas Efectivo:</td>
                                            <td class="text-end text-success fw-bold">+S/ <?= number_format($efectivoVentas, 2) ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">• Ingresos Extra:</td>
                                            <td class="text-end text-success fw-bold">+S/ <?= number_format($sesion->total_ingresos, 2) ?></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">• Egresos/Gastos:</td>
                                            <td class="text-end text-danger fw-bold">-S/ <?= number_format($sesion->total_egresos, 2) ?></td>
                                        </tr>
                                        <tr class="border-top">
                                            <td class="fw-bold pt-2">✅ DEBE HABER EN CAJA:</td>
                                            <td class="text-end text-success fw-bold fs-5 pt-2">S/ <?= number_format($saldoActual, 2) ?></td>
                                        </tr>
                                    </table>
                                    
                                    <div class="alert alert-success mb-0">
                                        <small><i class="bi bi-info-circle"></i> Este es el dinero físico que debe estar en caja</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Mensaje sobre Pagos Digitales -->
                    <?php if($totalDigital > 0): ?>
                    <div class="alert alert-info mt-3 mb-0">
                        <i class="bi bi-exclamation-circle"></i> <strong>Importante:</strong> El dinero de Yape (S/ <?= number_format($totalDigital, 2) ?>) NO está en caja física. Son pagos electrónicos.
                    </div>
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- COLUMNA IZQUIERDA: MOVIMIENTOS -->
        <div class="col-lg-8">

            <!-- Tabla Ventas del Día -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-receipt-cutoff"></i> Ventas del Día</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Hora</th>
                                <th>Ticket</th>
                                <th>Cliente</th>
                                <th>Pago</th>
                                <th class="text-end">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($ventas as $venta): ?>
                                <tr>
                                    <td><?= date('H:i', strtotime($venta->fecha_emision)) ?></td>
                                    <td><span class="badge bg-secondary">#<?= $venta->id ?></span></td>
                                    <td><?= $venta->cliente_nombre ?></td>
                                    <td>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted"><?= $venta->metodos_pago ?></small>
                                            <button class="btn btn-sm btn-link text-primary p-0 ms-2" 
                                                    onclick="editarPago(<?= $venta->id ?>, '<?= $venta->metodos_pago ?>')"
                                                    title="Corregir Medio de Pago">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold">S/ <?= number_format($venta->total, 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($ventas)): ?>
                                <tr><td colspan="5" class="text-center text-muted">Sin ventas aún</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if(!empty($ventas)): ?>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="text-end fw-bold">TOTAL:</td>
                                <td class="text-end fw-bold fs-5 text-success">
                                    S/ <?= number_format(array_sum(array_column($ventas, 'total')), 2) ?>
                                </td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Tabla Movimientos Extras -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-arrow-left-right"></i> Movimientos Extras</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Hora</th>
                                <th>Tipo</th>
                                <th>Descripción</th>
                                <th class="text-end">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($movimientos as $mov): ?>
                                <tr>
                                    <td><?= date('H:i', strtotime($mov->fecha)) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $mov->tipo == 'INGRESO' ? 'success' : 'danger' ?>">
                                            <?= $mov->tipo ?>
                                        </span>
                                    </td>
                                    <td><?= $mov->descripcion ?></td>
                                    <td class="text-end fw-bold">S/ <?= number_format($mov->monto, 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($movimientos)): ?>
                                <tr><td colspan="4" class="text-center text-muted">Sin movimientos extras</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: RESUMEN Y CIERRE -->
        <div class="col-lg-4">
            <!-- Resumen Ventas -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Ventas por Medio de Pago</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <?php foreach($resumen as $metodo => $info): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-circle-fill small me-2 text-primary"></i> <?= $metodo ?> (<?= $info['cantidad'] ?>)</span>
                                <span class="fw-bold">S/ <?= number_format($info['total'], 2) ?></span>
                            </li>
                        <?php endforeach; ?>
                        <?php if(empty($resumen)): ?>
                            <li class="list-group-item text-center text-muted">No hay ventas registradas</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Boton Cierre -->
            <div class="d-grid gap-2">
                <a href="<?= BASE_URL ?>/caja/preparar_cierre?sesion_id=<?= $sesion->id ?>" class="btn btn-danger btn-lg">
                    <i class="bi bi-lock-fill"></i> CERRAR CAJA
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Editar Pago -->
<div class="modal fade" id="modalEditarPago" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Corregir Medio de Pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= BASE_URL ?>/caja/actualizar_pago" method="POST">
                <input type="hidden" name="csrf_token" value="<?= Csrf::getToken() ?>">
                <input type="hidden" name="sesion_id" value="<?= $sesion->id ?>">
                <input type="hidden" name="venta_id" id="edit_venta_id">
                
                <div class="modal-body">
                    <p>Selecciona el medio de pago correcto para esta venta:</p>
                    <div class="mb-3">
                        <label class="form-label">Nuevo Medio de Pago</label>
                        <select name="nuevo_metodo_pago" class="form-select" required>
                            <option value="EFECTIVO">EFECTIVO</option>
                            <option value="YAPE">YAPE</option>
                            <option value="PLIN">PLIN</option>
                            <option value="TARJETA">TARJETA</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ingreso -->
<div class="modal fade" id="modalIngreso" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= BASE_URL ?>/caja/movimiento" method="POST">
            <?= Csrf::input() ?>
            <input type="hidden" name="sesion_id" value="<?= $sesion->id ?>">
            <input type="hidden" name="tipo" value="INGRESO">
            <div class="modal-content">
                <div class="modal-header bg-success text-white"><h5 class="modal-title">Registrar Ingreso</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label>Monto</label><input type="number" name="monto" class="form-control" step="0.01" required></div>
                    <div class="mb-3"><label>Descripción</label><input type="text" name="descripcion" class="form-control" placeholder="Ej: Sencillo inicial" required></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-success">Guardar</button></div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Egreso -->
<div class="modal fade" id="modalEgreso" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= BASE_URL ?>/caja/movimiento" method="POST">
            <?= Csrf::input() ?>
            <input type="hidden" name="sesion_id" value="<?= $sesion->id ?>">
            <input type="hidden" name="tipo" value="EGRESO">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white"><h5 class="modal-title">Registrar Salida</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label>Monto</label><input type="number" name="monto" class="form-control" step="0.01" required></div>
                    <div class="mb-3"><label>Motivo</label><input type="text" name="descripcion" class="form-control" placeholder="Ej: Pago proveedor, taxi..." required></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-danger">Guardar</button></div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Cierre (Arqueo Ciego) -->
<div class="modal fade" id="modalCierre" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog">
        <form action="<?= BASE_URL ?>/caja/cerrar" method="POST">
            <?= Csrf::input() ?>
            <input type="hidden" name="sesion_id" value="<?= $sesion->id ?>">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white"><h5 class="modal-title">Cierre de Caja</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Una vez cerrada, no podrá realizar más ventas en este turno.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Dinero Físico en Caja (Efectivo)</label>
                        <input type="number" name="monto_fisico" class="form-control form-control-lg" step="0.01" required placeholder="0.00">
                        <small class="text-muted">Cuente billetes y monedas e ingrese el total.</small>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-dark w-100 py-3">CONFIRMAR CIERRE</button></div>
            </div>
        </form>
    </div>
</div>

<script>
function editarPago(ventaId, metodoActual) {
    document.getElementById('edit_venta_id').value = ventaId;
    
    // Intentar seleccionar el método actual si es posible
    // Si el metodoActual es complejo (ej: "EFECTIVO: S/10, YAPE: S/10"), esto no funcionará perfecto, 
    // pero el usuario puede cambiarlo.
    
    // Limpiamos strings complejos para intentar matchear
    let metodoSimple = metodoActual.split(':')[0].trim();
    
    const select = document.querySelector('select[name="nuevo_metodo_pago"]');
    // Para simplificar, buscamos si el string contiene alguna de las opciones
    if (metodoActual.includes('EFECTIVO')) select.value = 'EFECTIVO';
    else if (metodoActual.includes('YAPE')) select.value = 'YAPE';
    else if (metodoActual.includes('PLIN')) select.value = 'PLIN';
    else if (metodoActual.includes('TARJETA')) select.value = 'TARJETA';
    else select.value = 'EFECTIVO';

    const modal = new bootstrap.Modal(document.getElementById('modalEditarPago'));
    modal.show();
}
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
