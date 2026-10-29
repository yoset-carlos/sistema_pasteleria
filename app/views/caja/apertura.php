<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-header bg-dark text-white text-center">
                    <h4><i class="bi bi-wallet2"></i> Apertura: <?= htmlspecialchars((string)$caja->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h4>
                </div>
                <div class="card-body p-4">
                    <p class="text-center text-muted">Inicie su turno ingresando el dinero base en caja.</p>
                    
                    <form action="<?= BASE_URL ?>/caja/abrir" method="POST">
                        <?= Csrf::input() ?>
                        <input type="hidden" name="caja_id" value="<?= $caja->id ?>">
                        
                        <div class="mb-4">
                            <label class="form-label fs-5">Monto Inicial (S/)</label>
                            <input type="number" name="monto_inicial" class="form-control form-control-lg text-center fw-bold" step="0.01" value="0.00" required autofocus>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg">ABRIR CAJA</button>
                            <a href="<?= BASE_URL ?>/caja/historial?caja_id=<?= $caja->id ?>" class="btn btn-link text-secondary text-decoration-none text-center">
                                <i class="bi bi-clock-history"></i> Solo ver historial de esta caja
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
