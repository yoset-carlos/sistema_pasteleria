<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow border-danger">
                <div class="card-header bg-dark text-white text-center">
                    <h4 class="mb-0"><i class="bi bi-lock-fill"></i> Arqueo y Cierre de Caja</h4>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-warning text-center">
                        <strong>¡Atención!</strong><br>
                        Al cerrar la caja, no podrá registrar más ventas en este turno.
                    </div>

                    <form action="<?= BASE_URL ?>/caja/cerrar" method="POST">
                        <?= Csrf::input() ?>
                        <input type="hidden" name="sesion_id" value="<?= $sesion_id ?>">

                        <div class="mb-4">
                            <label class="form-label fw-bold fs-5">Dinero Físico en Caja (Efectivo)</label>
                            <input type="number" name="monto_fisico" class="form-control form-control-lg text-center fw-bold" step="0.01" required placeholder="0.00" autofocus>
                            <div class="form-text text-center">Cuente billetes y monedas e ingrese el total.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-dark btn-lg">CONFIRMAR CIERRE</button>
                            <a href="<?= BASE_URL ?>/caja" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
