<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold" style="color: var(--bakery-chocolate);"><i class="bi bi-box-seam"></i> Inventario Pastelería</h2>
        <a href="<?= BASE_URL ?>/productos/crear" class="btn btn-primary rounded-pill shadow-sm">
            <i class="bi bi-plus-lg"></i> Nuevo Producto
        </a>
    </div>

    <!-- Buscador Estilizado -->
    <div class="card glass-card border-0 mb-4 p-2">
        <div class="input-group">
            <span class="input-group-text bg-transparent border-0"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="busquedaInventario" class="form-control border-0 bg-transparent shadow-none" placeholder="Buscar en inventario...">
        </div>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">Ajuste realizado correctamente.</div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">Error al procesar el ajuste.</div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Control de Stock</h5>
            <span class="badge bg-danger">Rojo = Stock Bajo</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="tablaInventario">
                    <thead class="table-light">
                        <tr>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th class="text-center">Stock Actual</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($productos as $p): ?>
                            <tr class="<?= $p->stock_actual <= $p->stock_minimo ? 'table-danger' : '' ?>">
                                <td><?= $p->nombre ?></td>
                                <td><?= $p->categoria_nombre ?></td>
                                <td class="text-center fw-bold fs-5">
                                    <?= floatval($p->stock_actual) ?>
                                    <?php if($p->stock_actual <= $p->stock_minimo): ?>
                                        <i class="bi bi-exclamation-circle-fill text-danger" title="Stock Bajo"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <?php 
                                        // Mostrar botón solo si la categoría es de Tortas o Pastelería
                                        $catNombre = strtoupper($p->categoria_nombre);
                                        if (strpos($catNombre, 'TORTA') !== false || strpos($catNombre, 'PASTEL') !== false): 
                                        ?>
                                            <button type="button" class="btn btn-sm btn-warning" 
                                                    onclick="abrirModalFraccionar(<?= $p->id ?>, '<?= htmlspecialchars($p->nombre) ?>', <?= $p->precio_venta ?>)"
                                                    title="Fraccionar en Porciones">
                                                <i class="bi bi-scissors"></i> Fraccionar
                                            </button>
                                        <?php endif; ?>

                                        <a href="<?= BASE_URL ?>/inventario/editar/<?= $p->id ?>" class="btn btn-sm btn-outline-primary" title="Ajustar Stock">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>/inventario/kardex/<?= $p->id ?>" class="btn btn-sm btn-outline-dark" title="Ver Movimientos">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Fraccionar -->
<div class="modal fade" id="modalFraccionar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Fraccionar: <span id="lblProductoOrigen" class="fw-bold"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= BASE_URL ?>/inventario/fraccionar" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= Csrf::getToken() ?>">
                    <input type="hidden" name="producto_origen_id" id="producto_origen_id">

                    <div class="mb-3">
                        <label class="form-label">Producto Destino (La Porción)</label>
                        <select name="producto_destino_id" class="form-select" required>
                            <option value="">-- Seleccione el producto porción --</option>
                            <?php foreach($productos as $p): ?>
                                <option value="<?= $p->id ?>"><?= $p->nombre ?> (Actual: S/ <?= $p->precio_venta ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">El stock de este producto aumentará.</div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Cantidad de Porciones</label>
                            <input type="number" step="0.01" name="cantidad_fracciones" id="cantidad_fracciones" class="form-control" required placeholder="Ej: 8, 12">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Precio por Porción (S/)</label>
                            <input type="number" step="0.01" name="precio_fraccion" id="precio_fraccion" class="form-control" required placeholder="0.00">
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <strong>Proyección:</strong><br>
                        Total Esperado: <span id="lblTotalProyeccion" class="fw-bold">S/ 0.00</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Confirmar Fraccionamiento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function abrirModalFraccionar(id, nombre, precioActual) {
    document.getElementById('producto_origen_id').value = id;
    document.getElementById('lblProductoOrigen').innerText = nombre;
    
    var myModal = new bootstrap.Modal(document.getElementById('modalFraccionar'));
    myModal.show();
}

// Cálculo simple de proyección en tiempo real
const inputCant = document.getElementById('cantidad_fracciones');
const inputPrecio = document.getElementById('precio_fraccion');
const lblTotal = document.getElementById('lblTotalProyeccion');

function calcularProyeccion() {
    const cant = parseFloat(inputCant.value) || 0;
    const precio = parseFloat(inputPrecio.value) || 0;
    const total = cant * precio;
    lblTotal.innerText = 'S/ ' + total.toFixed(2);
}

inputCant.addEventListener('input', calcularProyeccion);
inputPrecio.addEventListener('input', calcularProyeccion);

// Buscador Inventario
document.getElementById('busquedaInventario').addEventListener('keyup', function() {
    let filtro = this.value.toLowerCase();
    let filas = document.querySelectorAll('#tablaInventario tbody tr');

    filas.forEach(fila => {
        let texto = fila.innerText.toLowerCase();
        fila.style.display = texto.includes(filtro) ? '' : 'none';
    });
});
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>