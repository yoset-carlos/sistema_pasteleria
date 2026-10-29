<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/caja.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/caja.css') ?>">

<div class="container caja-reporte mt-4">
    <div class="card shadow border-top border-4 border-<?= $sesion->diferencia == 0 ? 'success' : ($sesion->diferencia > 0 ? 'info' : 'danger') ?>">
        <div class="card-body text-center p-5">
            <h1 class="h2 mb-1">Rendición de caja completada</h1>
            <p class="text-muted mb-4"><?= htmlspecialchars((string)$sesion->caja_nombre, ENT_QUOTES, 'UTF-8') ?> · sesión #<?= (int)$sesion->id ?> · <?= date('d/m/Y H:i', strtotime($sesion->fecha_cierre)) ?></p>
            
            <div class="row justify-content-center mb-4">
                <div class="col-md-3">
                    <small class="text-muted">Esperado (Sistema)</small>
                    <h3>S/ <?= number_format($sesion->monto_calculado, 2) ?></h3>
                </div>
                <div class="col-md-3 border-start border-end">
                    <small class="text-muted">Declarado (Usuario)</small>
                    <h3>S/ <?= number_format($sesion->monto_real, 2) ?></h3>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Diferencia</small>
                    <h3 class="<?= $sesion->diferencia < 0 ? 'text-danger' : 'text-success' ?>">
                        S/ <?= number_format($sesion->diferencia, 2) ?>
                    </h3>
                    <?php if($sesion->diferencia < 0): ?>
                        <span class="badge bg-danger">FALTANTE</span>
                    <?php elseif($sesion->diferencia > 0): ?>
                        <span class="badge bg-info">SOBRANTE</span>
                    <?php else: ?>
                        <span class="badge bg-success">CUADRADO PERFECTO</span>
                    <?php endif; ?>
                </div>
            </div>

            <hr>

            <p class="text-start text-muted small">Esta rendición corresponde solo al turno de esta caja. No incluye boletas ni facturas emitidas fuera de caja.</p>

            <div class="row text-start mb-4">
                <div class="col-md-6">
                    <h5 class="mb-3">Resumen de Flujo (Efectivo)</h5>
                    <table class="table table-sm">
                        <tr>
                            <td>Monto Inicial (Apertura)</td>
                            <td class="text-end">S/ <?= number_format($sesion->monto_inicial, 2) ?></td>
                        </tr>
                        <tr>
                            <td>(+) Ventas en Efectivo</td>
                            <td class="text-end">
                                <?php 
                                    $ventasEfectivo = 0;
                                    foreach($pagos as $p) { if($p->metodo_pago === 'EFECTIVO') $ventasEfectivo = $p->total; }
                                    echo "S/ " . number_format($ventasEfectivo, 2);
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td>(+) Otros Ingresos</td>
                            <td class="text-end">S/ <?= number_format($sesion->total_ingresos, 2) ?></td>
                        </tr>
                        <tr class="text-danger">
                            <td>(-) Egresos / Gastos</td>
                            <td class="text-end">S/ <?= number_format($sesion->total_egresos, 2) ?></td>
                        </tr>
                        <tr class="table-light fw-bold">
                            <td>Total Esperado en Caja</td>
                            <td class="text-end">S/ <?= number_format($sesion->monto_calculado, 2) ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h5 class="mb-3">Detalle de Ventas (Por Medio)</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Método</th>
                                    <th>Cant.</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($pagos as $p): ?>
                                    <tr>
                                        <td><?= $p->metodo_pago ?></td>
                                        <td><?= $p->cantidad ?></td>
                                        <td>S/ <?= number_format($p->total, 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-4 no-print">
                <button onclick="window.print()" class="btn btn-outline-dark me-2"><i class="bi bi-printer"></i> Imprimir Reporte</button>
                <a href="<?= BASE_URL ?>/caja" class="btn btn-primary">Volver a cajas</a>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print { display: none; }
    .navbar { display: none; }
    body { 
        font-family: 'Courier New', Courier, monospace !important; 
        font-weight: 950 !important;
        color: #000 !important;
        text-shadow: 0.5px 0px 0px #000, -0.5px 0px 0px #000;
    }
    h2, h3, h5, table, td, th {
        font-weight: 950 !important;
        color: #000 !important;
        text-shadow: 0.5px 0px 0px #000, -0.5px 0px 0px #000;
    }
    .text-muted { color: #000 !important; }
    .badge { border: 1px solid #000 !important; color: #000 !important; text-shadow: none !important; }
}
</style>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
