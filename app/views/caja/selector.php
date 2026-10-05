<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-5">
    <div class="row mb-4">
        <div class="col-12 text-center">
            <h1><i class="bi bi-wallet2 text-primary"></i> Control de Caja</h1>
            <p class="lead text-muted">Seleccione la caja que desea gestionar</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <?php foreach ($cajas as $c): ?>
            <div class="col-md-5 mb-4">
                <div class="card shadow-sm h-100 border-0">
                    <div class="card-body p-4 text-center">
                        <div class="mb-3">
                            <i class="bi bi-safe2 text-<?= isset($sesiones[$c->id]) ? 'success' : 'secondary' ?>" style="font-size: 4rem;"></i>
                        </div>
                        <h3 class="card-title"><?= $c->nombre ?></h3>
                        
                        <?php if (isset($sesiones[$c->id])): ?>
                            <?php $s = $sesiones[$c->id]; ?>
                            <div class="badge bg-success mb-3 p-2 px-3">
                                <i class="bi bi-unlock-fill"></i> ABIERTA
                            </div>
                            <p class="text-muted small">
                                Sesión #<?= $s->id ?><br>
                                Apertura: <?= date('H:i', strtotime($s->fecha_apertura)) ?><br>
                                Responsable: <?= htmlspecialchars($s->usuario_nombre, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <?php if ((int)$s->usuario_id === (int)Session::get('user_id')): ?>
                                <a href="<?= BASE_URL ?>/caja?caja_id=<?= $c->id ?>" class="btn btn-primary w-100 btn-lg mt-2">
                                    GESTIONAR CAJA
                                </a>
                            <?php else: ?>
                                <div class="alert alert-info py-2 mb-2 small">
                                    Esta caja tiene una sesión activa a cargo de otro usuario.
                                </div>
                                <?php if (strtoupper(Session::get('user_role')) === 'ADMIN'): ?>
                                    <a href="<?= BASE_URL ?>/caja/preparar_cierre?sesion_id=<?= (int)$s->id ?>" class="btn btn-danger w-100 mt-2">
                                        CERRAR CAJA
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (strtoupper(Session::get('user_role')) === 'ADMIN'): ?>
                                <div class="mt-2">
                                    <a href="<?= BASE_URL ?>/caja/historial?caja_id=<?= $c->id ?>" class="btn btn-link text-secondary text-decoration-none">
                                        <i class="bi bi-clock-history"></i> Historial de Caja
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="badge bg-secondary mb-3 p-2 px-3">
                                <i class="bi bi-lock-fill"></i> CERRADA
                            </div>
                            <p class="text-muted mb-4">Sin sesión activa en este turno.</p>
                            <div class="d-grid gap-2">
                                <a href="<?= BASE_URL ?>/caja?caja_id=<?= $c->id ?>" class="btn btn-outline-primary btn-lg">
                                    ABRIR CAJA
                                </a>
                                <a href="<?= BASE_URL ?>/caja/historial?caja_id=<?= $c->id ?>" class="btn btn-link text-secondary text-decoration-none">
                                    <i class="bi bi-clock-history"></i> Ver Historial
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
