<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">Producto</h5>
                </div>
                <div class="card-body text-center">
                    <h3><?= htmlspecialchars((string)$producto->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
                    <p class="text-muted">Precio Venta: S/ <?= number_format($producto->precio_venta, 2) ?></p>
                    <a href="<?= BASE_URL ?>/productos" class="btn btn-outline-secondary btn-sm">Volver</a>
                </div>
            </div>

            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Agregar Ingrediente</h5>
                </div>
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/recetas/agregar" method="POST">
                        <?= Csrf::input() ?>
                        <input type="hidden" name="producto_id" value="<?= $producto->id ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Insumo</label>
                            <select name="insumo_id" class="form-select" required>
                                <option value="">Seleccione...</option>
                                <?php foreach($insumos as $i): ?>
                                    <option value="<?= (int)$i->id ?>"><?= htmlspecialchars((string)$i->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= htmlspecialchars((string)$i->unidad_medida, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Cantidad a descontar</label>
                            <input type="number" name="cantidad" class="form-control" step="0.0001" required>
                            <small class="text-muted">En la unidad del insumo (ej: 0.015 kg)</small>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Agregar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-white d-flex justify-content-between">
                    <h5 class="mb-0">Receta Actual (Ingredientes)</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Insumo</th>
                                <th>Cantidad</th>
                                <th>Costo Aprox.</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $costoTotal = 0;
                            foreach($ingredientes as $ing): 
                                $costoLinea = $ing->cantidad * $ing->costo_promedio;
                                $costoTotal += $costoLinea;
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars((string)$ing->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                    <td><?= floatval($ing->cantidad) ?> <?= htmlspecialchars((string)$ing->unidad_medida, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                    <td>S/ <?= number_format($costoLinea, 4) ?></td>
                                    <td class="text-end">
                                        <form action="<?= BASE_URL ?>/recetas/eliminar/<?= (int)$ing->id ?>/<?= (int)$producto->id ?>" method="POST" class="d-inline">
                                            <?= Csrf::input() ?>
                                            <button type="submit" class="btn btn-link text-danger p-0" aria-label="Eliminar ingrediente"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-light fw-bold">
                                <td colspan="2" class="text-end">COSTO TOTAL RECETA:</td>
                                <td colspan="2">S/ <?= number_format($costoTotal, 4) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
