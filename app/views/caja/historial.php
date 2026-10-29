<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-clock-history text-secondary"></i> Historial de Cajas</h2>
            <p class="text-muted mb-0">Últimas 50 sesiones registradas</p>
        </div>
        <a href="<?= BASE_URL ?>/caja" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body bg-light">
            <!-- Botones de Filtro Rápido -->
            <div class="btn-group w-100 mb-3" role="group">
                <button type="button" class="btn btn-outline-secondary" onclick="setRango('hoy')">Hoy</button>
                <button type="button" class="btn btn-outline-secondary" onclick="setRango('semana')">Semana</button>
                <button type="button" class="btn btn-outline-secondary" onclick="setRango('mes')">Mes</button>
                <button type="button" class="btn btn-outline-secondary" onclick="setRango('bimestre')">Bimestre</button>
                <button type="button" class="btn btn-outline-secondary" onclick="setRango('trimestre')">Trimestre</button>
            </div>

            <form action="" method="GET" class="row g-3 align-items-end" id="filterForm">
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted">Desde</label>
                    <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?= $filtros['fecha_inicio'] ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted">Hasta</label>
                    <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?= $filtros['fecha_fin'] ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Cajero</label>
                    <select name="usuario_id" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <?php foreach($usuarios as $user): ?>
                            <option value="<?= $user->id ?>" <?= $filtros['usuario_id'] == $user->id ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)$user->usuario, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Caja</label>
                    <select name="caja_id" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        <?php foreach($cajas as $caja): ?>
                            <option value="<?= $caja->id ?>" <?= $filtros['caja_id'] == $caja->id ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)$caja->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid gap-2 d-flex">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="bi bi-funnel-fill"></i> Filtrar
                    </button>
                    <a href="<?= BASE_URL ?>/caja/historial" class="btn btn-outline-secondary btn-sm" title="Limpiar">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">#Sesión</th>
                            <th>Caja</th>
                            <th>Usuario</th>
                            <th>Apertura</th>
                            <th>Cierre</th>
                            <th class="text-end">Inicial</th>
                            <th class="text-end">Ventas</th>
                            <th class="text-end">Diferencia</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($historial as $sesion): ?>
                            <tr>
                                <td class="ps-4 fw-bold">#<?= $sesion->id ?></td>
                                <td><?= htmlspecialchars((string)$sesion->caja_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-initial rounded-circle bg-light text-primary me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-size:0.8rem">
                                            <?= strtoupper(substr($sesion->usuario_nombre, 0, 2)) ?>
                                        </div>
                                        <?= htmlspecialchars((string)$sesion->usuario_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </div>
                                </td>
                                <td>
                                    <div><?= date('d/m/Y', strtotime($sesion->fecha_apertura)) ?></div>
                                    <small class="text-muted"><?= date('H:i', strtotime($sesion->fecha_apertura)) ?></small>
                                </td>
                                <td>
                                    <?php if($sesion->fecha_cierre): ?>
                                        <div><?= date('d/m/Y', strtotime($sesion->fecha_cierre)) ?></div>
                                        <small class="text-muted"><?= date('H:i', strtotime($sesion->fecha_cierre)) ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">En Curso</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-muted">S/ <?= number_format($sesion->monto_inicial, 2) ?></td>
                                <td class="text-end fw-bold text-success">S/ <?= number_format($sesion->total_ventas, 2) ?></td>
                                <td class="text-end">
                                    <?php if($sesion->estado === 'CERRADA'): ?>
                                        <?php if($sesion->diferencia == 0): ?>
                                            <span class="badge bg-success rounded-pill">OK</span>
                                        <?php elseif($sesion->diferencia > 0): ?>
                                            <span class="text-primary fw-bold">+<?= number_format($sesion->diferencia, 2) ?></span>
                                        <?php else: ?>
                                            <span class="text-danger fw-bold"><?= number_format($sesion->diferencia, 2) ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-<?= $sesion->estado === 'ABIERTA' ? 'success' : 'secondary' ?>">
                                        <?= $sesion->estado ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="<?= BASE_URL ?>/caja/reporte/<?= $sesion->id ?>" class="btn btn-sm btn-outline-primary" title="Ver Reporte">
                                        <i class="bi bi-file-text"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($historial)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                                    No hay historial de cajas registrado.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


<script>
function setRango(tipo) {
    const hoy = new Date();
    let inicio, fin;

    // Función auxiliar para formatear a YYYY-MM-DD
    const formatDate = (date) => {
        const d = new Date(date);
        let month = '' + (d.getMonth() + 1);
        let day = '' + d.getDate();
        const year = d.getFullYear();

        if (month.length < 2) month = '0' + month;
        if (day.length < 2) day = '0' + day;

        return [year, month, day].join('-');
    }

    switch(tipo) {
        case 'hoy':
            inicio = hoy;
            fin = hoy;
            break;
        case 'semana':
            // Últimos 7 días incluyendo hoy
            inicio = new Date(hoy);
            inicio.setDate(hoy.getDate() - 6);
            fin = hoy;
            break;
        case 'mes':
            // Primer día del mes actual
            inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
            fin = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0); // Último día del mes
            break;
        case 'bimestre':
            // Mes actual y anterior (2 meses)
            inicio = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1);
            fin = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);
            break;
        case 'trimestre':
            // Mes actual y 2 anteriores (3 meses)
            inicio = new Date(hoy.getFullYear(), hoy.getMonth() - 2, 1);
            fin = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);
            break;
    }

    document.querySelector('input[name="fecha_inicio"]').value = formatDate(inicio);
    document.querySelector('input[name="fecha_fin"]').value = formatDate(fin);
    
    // Auto-enviar formulario
    document.getElementById('filterForm').submit();
}
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
