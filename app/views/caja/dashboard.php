<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/caja.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/caja.css') ?>">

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
                    <h6 class="mb-0 fw-bold">Otras cajas abiertas</h6>
                    <small>Los totales son independientes por cada caja. 
                        <?php foreach($otrasSesiones as $os): ?>
                            <a href="<?= BASE_URL ?>/caja?caja_id=<?= (int)$os->caja_id ?>" class="badge bg-dark text-decoration-none ms-1">Ver <?= htmlspecialchars((string)$os->caja_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                        <?php endforeach; ?>
                    </small>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <section class="caja-focus" aria-labelledby="cajaTitulo">
        <div class="caja-focus__head">
            <div>
                <p class="caja-focus__eyebrow">Turno abierto · sesión #<?= (int)$sesion->id ?></p>
                <h1 id="cajaTitulo"><?= htmlspecialchars((string)$sesion->caja_nombre, ENT_QUOTES, 'UTF-8') ?></h1>
                <p>Desde <?= date('d/m/Y H:i', strtotime($sesion->fecha_apertura)) ?> · Responsable: <?= htmlspecialchars((string)($sesion->usuario_nombre ?? 'Sin asignar'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <a href="<?= BASE_URL ?>/caja/historial" class="btn btn-outline-secondary"><i class="bi bi-clock-history" aria-hidden="true"></i> Historial</a>
        </div>
        <div class="caja-focus__amounts">
            <div class="caja-focus__primary"><span>Efectivo esperado para rendir</span><strong>S/ <?= number_format($rendicion['esperado'], 2) ?></strong><small>Inicial + ventas en efectivo + ingresos − salidas</small></div>
            <div><span>Ventas del turno</span><strong>S/ <?= number_format($rendicion['total_ventas'], 2) ?></strong><small>Todos los medios de pago</small></div>
            <div><span>Pagos no efectivos</span><strong>S/ <?= number_format($rendicion['ventas_no_efectivo'], 2) ?></strong><small>No forman parte del efectivo físico</small></div>
        </div>
        <div class="caja-focus__breakdown" aria-label="Cálculo del efectivo esperado">
            <span>Inicial <strong>S/ <?= number_format($rendicion['inicial'], 2) ?></strong></span>
            <span>Ventas efectivo <strong>+ S/ <?= number_format($rendicion['ventas_efectivo'], 2) ?></strong></span>
            <span>Ingresos <strong>+ S/ <?= number_format($rendicion['ingresos'], 2) ?></strong></span>
            <span>Salidas <strong>− S/ <?= number_format($rendicion['egresos'], 2) ?></strong></span>
        </div>
        <?php if ($puedeGestionar): ?>
        <div class="caja-focus__actions">
            <a href="<?= BASE_URL ?>/caja/nuevo_movimiento/INGRESO?sesion_id=<?= (int)$sesion->id ?>" class="btn btn-outline-primary"><i class="bi bi-plus-circle" aria-hidden="true"></i> Registrar ingreso</a>
            <a href="<?= BASE_URL ?>/caja/nuevo_movimiento/EGRESO?sesion_id=<?= (int)$sesion->id ?>" class="btn btn-outline-primary"><i class="bi bi-dash-circle" aria-hidden="true"></i> Registrar salida</a>
            <a href="<?= BASE_URL ?>/caja/preparar_cierre?sesion_id=<?= (int)$sesion->id ?>" class="btn btn-primary caja-focus__close"><i class="bi bi-check2-circle" aria-hidden="true"></i> Rendir y cerrar caja</a>
        </div>
        <?php else: ?>
        <p class="caja-focus__readonly">Solo el responsable del turno o un administrador puede registrar movimientos y rendir esta caja.</p>
        <?php endif; ?>
        <p class="caja-focus__note">Las ventas emitidas fuera de caja no se incluyen en este turno.</p>
    </section>

    <div class="row">
        <!-- COLUMNA IZQUIERDA: MOVIMIENTOS -->
        <div class="col-lg-8">

            <!-- Tabla Ventas del Día -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-receipt-cutoff"></i> Ventas del turno</h5>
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
                                    <td><?= htmlspecialchars((string)$venta->cliente_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                    <td>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted"><?= htmlspecialchars((string)$venta->metodos_pago, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small>
                                            <?php if($puedeGestionar): ?>
                                            <button class="btn btn-sm btn-link text-primary p-0 ms-2" 
                                                    onclick="editarPago(<?= (int)$venta->id ?>, <?= htmlspecialchars(json_encode((string)$venta->metodos_pago, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)"
                                                    title="Corregir Medio de Pago">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <?php endif; ?>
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
                                    <td><?= htmlspecialchars((string)$mov->descripcion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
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
