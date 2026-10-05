<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-basket"></i> Gestión de Insumos</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevo">
            <i class="bi bi-plus-lg"></i> Nuevo Insumo
        </button>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Listado de Insumos</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nombre</th>
                                <th>Unidad</th>
                                <th>Stock Actual</th>
                                <th>Mínimo</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($insumos as $i): ?>
                                <tr>
                                    <td><?= $i->nombre ?></td>
                                    <td><?= $i->unidad_medida ?></td>
                                    <td class="fw-bold <?= $i->stock_actual <= $i->stock_minimo ? 'text-danger' : 'text-success' ?>">
                                        <?= floatval($i->stock_actual) ?>
                                    </td>
                                    <td><?= floatval($i->stock_minimo) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-success" onclick="abrirCompra(<?= $i->id ?>, '<?= $i->nombre ?>')">
                                            <i class="bi bi-cart-plus"></i> Comprar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card bg-light">
                <div class="card-body">
                    <h6><i class="bi bi-info-circle"></i> Ayuda</h6>
                    <p class="small text-muted">Registre aquí los ingredientes (Carne, Arroz, Café, Leche) para controlar sus recetas. Use el botón "Comprar" para registrar ingresos de mercadería.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Nuevo Insumo -->
<div class="modal fade" id="modalNuevo" tabindex="-1">
  <div class="modal-dialog">
    <form action="<?= BASE_URL ?>/insumos/crear" method="POST">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Registrar Insumo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
            <label>Nombre</label>
            <input type="text" name="nombre" class="form-control" required>
        </div>
        <div class="row">
            <div class="col-6 mb-3">
                <label>Unidad</label>
                <select name="unidad" class="form-select">
                    <option value="kg">Kilogramos (kg)</option>
                    <option value="gr">Gramos (gr)</option>
                    <option value="lt">Litros (lt)</option>
                    <option value="ml">Mililitros (ml)</option>
                    <option value="und">Unidades (und)</option>
                </select>
            </div>
            <div class="col-6 mb-3">
                <label>Stock Mínimo</label>
                <input type="number" name="stock_minimo" class="form-control" step="0.01" value="1">
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </div>
    </form>
  </div>
</div>

<!-- Modal Compra Rápida -->
<div class="modal fade" id="modalCompra" tabindex="-1">
  <div class="modal-dialog">
    <form action="<?= BASE_URL ?>/insumos/compra" method="POST">
    <input type="hidden" name="insumo_id" id="compra_insumo_id">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Registrar Compra: <span id="lblInsumoCompra"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
            <label>Cantidad a Ingresar</label>
            <input type="number" name="cantidad" class="form-control" step="0.01" required>
        </div>
        <div class="mb-3">
            <label>Costo Total (S/)</label>
            <input type="number" name="costo" class="form-control" step="0.01" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-success">Registrar Ingreso</button>
      </div>
    </div>
    </form>
  </div>
</div>

<script>
function abrirCompra(id, nombre) {
    document.getElementById('compra_insumo_id').value = id;
    document.getElementById('lblInsumoCompra').innerText = nombre;
    new bootstrap.Modal(document.getElementById('modalCompra')).show();
}
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
