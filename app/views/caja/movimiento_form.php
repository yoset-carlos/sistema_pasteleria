<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-<?= $tipo === 'INGRESO' ? 'success' : 'danger' ?> text-white">
                    <h4 class="mb-0">
                        <?= $tipo === 'INGRESO' ? 'Registrar Entrada de Dinero' : 'Registrar Salida de Dinero' ?>
                    </h4>
                </div>
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/caja/movimiento" method="POST">
                        <?= Csrf::input() ?>
                        <input type="hidden" name="sesion_id" value="<?= $sesion_id ?>">
                        <input type="hidden" name="tipo" value="<?= $tipo ?>">

                        <div class="mb-3">
                            <label class="form-label">Monto (S/)</label>
                            <input type="number" name="monto" class="form-control form-control-lg" step="0.01" required autofocus>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Motivo / Descripción</label>
                            <textarea name="descripcion" class="form-control" rows="3" required placeholder="<?= $tipo === 'INGRESO' ? 'Ej: Sencillo inicial extra' : 'Ej: Pago proveedor, taxi...' ?>"></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-<?= $tipo === 'INGRESO' ? 'success' : 'danger' ?> btn-lg">
                                Guardar Movimiento
                            </button>
                            <a href="<?= BASE_URL ?>/caja" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
