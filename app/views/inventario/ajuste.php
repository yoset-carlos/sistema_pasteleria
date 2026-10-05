<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-6 offset-md-3">
            <div class="card glass-card border-0 shadow-lg overflow-hidden">
                <div class="card-header border-0 py-3" style="background: linear-gradient(135deg, var(--bakery-pink), var(--bakery-coral));">
                    <h4 class="mb-0 text-white fw-bold"><i class="bi bi-pencil-square me-2"></i>Ajustar Stock: <?= $producto->nombre ?></h4>
                </div>
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/inventario/ajuste" method="POST">
                        <?= Csrf::input() ?>
                        <input type="hidden" name="producto_id" value="<?= $producto->id ?>">

                        <div class="alert alert-info">
                            <strong>Stock Actual:</strong> <?= floatval($producto->stock_actual) ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tipo de Movimiento</label>
                            <select name="tipo" class="form-select" required autofocus>
                                <option value="ENTRADA">ENTRADA (Compra/Producción)</option>
                                <option value="SALIDA">SALIDA (Merma/Vencimiento)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Cantidad</label>
                            <input type="number" name="cantidad" class="form-control" min="0.01" step="0.01" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Motivo / Observación <small class="text-muted">(opcional)</small></label>
                            <textarea name="motivo" class="form-control" rows="2" placeholder="Ej: Compra a proveedor, Merma por vencimiento, Ajuste de inventario..."></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Guardar Ajuste</button>
                            <a href="<?= BASE_URL ?>/inventario" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
