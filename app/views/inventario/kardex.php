<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Kardex de Producto</h2>
            <h4 class="text-primary"><?= $producto->nombre ?></h4>
        </div>
        <a href="<?= BASE_URL ?>/inventario" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <div class="card shadow">
        <div class="card-header bg-light">
            <div class="row">
                <div class="col-md-6">
                    <strong>Stock Actual:</strong> 
                    <span class="badge bg-success fs-5"><?= floatval($producto->stock_actual) ?></span>
                </div>
                <div class="col-md-6 text-end">
                    <strong>Stock Mínimo:</strong> <?= floatval($producto->stock_minimo) ?>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Fecha/Hora</th>
                            <th>Tipo</th>
                            <th>Concepto</th>
                            <th>Ref</th>
                            <th class="text-center">Cant.</th>
                            <th class="text-center">Stock Ant.</th>
                            <th class="text-center">Stock Act.</th>
                            <th>Usuario</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($historial)): ?>
                            <tr><td colspan="9" class="text-center py-4">Sin movimientos registrados</td></tr>
                        <?php else: ?>
                            <?php foreach($historial as $mov): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($mov->fecha)) ?></td>
                                    <td>
                                        <?php if($mov->tipo_movimiento === 'ENTRADA'): ?>
                                            <span class="badge bg-success">ENTRADA</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">SALIDA</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $mov->concepto ?></td>
                                    <td>
                                        <?php if($mov->referencia_id): ?>
                                            <?php if($mov->concepto === 'VENTA'): ?>
                                                <a href="<?= BASE_URL ?>/ticket/venta/<?= $mov->referencia_id ?>" target="_blank">Ticket #<?= $mov->referencia_id ?></a>
                                            <?php else: ?>
                                                #<?= $mov->referencia_id ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center fw-bold">
                                        <?= ($mov->tipo_movimiento === 'ENTRADA' ? '+' : '-') . floatval($mov->cantidad) ?>
                                    </td>
                                    <td class="text-center"><?= floatval($mov->stock_anterior) ?></td>
                                    <td class="text-center table-active fw-bold"><?= floatval($mov->stock_nuevo) ?></td>
                                    <td><?= $mov->usuario ?></td>
                                    <td class="small text-muted"><?= !empty($mov->motivo) ? htmlspecialchars($mov->motivo) : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>