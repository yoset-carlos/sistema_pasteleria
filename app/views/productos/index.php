<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<!-- Fondo Suave -->
<div class="position-fixed top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, #FFF8E7 0%, #FFB6C122 100%); z-index: -1;"></div>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1" style="color: var(--bakery-chocolate); font-family: 'Playfair Display';">Catálogo de Productos</h2>
            <p class="text-muted mb-0">Gestiona tus delicias y productos disponibles</p>
        </div>
        <a href="<?= BASE_URL ?>/productos/crear" class="btn btn-primary rounded-pill shadow-sm px-4">
            <i class="bi bi-plus-lg me-2"></i> Nuevo Producto
        </a>
    </div>

    <!-- Buscador Estilizado -->
    <div class="card glass-card border-0 mb-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="input-group input-group-lg">
                <span class="input-group-text bg-white border-0 ps-4"><i class="bi bi-search text-pink"></i></span>
                <input type="text" id="busqueda" class="form-control border-0 bg-white py-3 shadow-none" placeholder="Buscar por nombre, categoría o código..." style="font-size: 1rem;">
            </div>
        </div>
    </div>

    <div class="card glass-card border-0 shadow-lg" style="border-radius: 25px;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tablaProductos">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--bakery-pink);">
                            <th class="ps-4 py-3">Producto</th>
                            <th class="py-3">Categoría</th>
                            <th class="py-3">Precio</th>
                            <th class="py-3 text-center">Stock</th>
                            <th class="py-3 text-center">Tipo</th>
                            <th class="py-3 text-end pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <?php if(empty($productos)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-info-circle display-4 d-block mb-3"></i>
                                    No hay productos registrados aún.
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach($productos as $p): ?>
                            <tr class="product-row transition-all">
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="product-img-circle me-3 shadow-sm">
                                            <?php if(!empty($p->imagen)): ?>
                                                <img src="<?= BASE_URL ?>/<?= $p->imagen ?>" class="rounded-circle w-100 h-100 object-fit-cover">
                                            <?php else: ?>
                                                <i class="bi bi-box-seam text-pink fs-4"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark mb-0"><?= $p->nombre ?></div>
                                            <small class="text-muted font-monospace" style="font-size: 0.7rem;"><?= $p->codigo ?: 'SIN-CÓDIGO' ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-2" style="background-color: var(--bakery-lavender); color: var(--bakery-chocolate); font-weight: 500;">
                                        <?= $p->categoria_nombre ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold fs-5 text-chocolate">S/ <?= number_format($p->precio_venta, 2) ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if($p->control_stock == 'MANUAL'): ?>
                                        <?php if($p->stock_actual <= $p->stock_minimo): ?>
                                            <span class="badge bg-danger rounded-pill shadow-sm px-3 py-2"><?= floatval($p->stock_actual) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-mint rounded-pill shadow-sm px-3 py-2 text-dark"><?= floatval($p->stock_actual) ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted opacity-50"><i class="bi bi-infinity fs-4"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if($p->control_stock == 'MANUAL'): ?>
                                        <span class="text-secondary small"><i class="bi bi-box me-1"></i> Stock</span>
                                    <?php elseif($p->control_stock == 'RECETA'): ?>
                                        <span class="text-primary small"><i class="bi bi-list-check me-1"></i> Receta</span>
                                    <?php else: ?>
                                        <span class="text-success small"><i class="bi bi-check-circle me-1"></i> Libre</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex justify-content-end gap-2">
                                        <?php if($p->control_stock == 'RECETA'): ?>
                                            <a href="<?= BASE_URL ?>/recetas/editar/<?= $p->id ?>" class="btn btn-action btn-outline-info rounded-circle shadow-sm" title="Editar Receta">
                                                <i class="bi bi-bookmark-star-fill"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="<?= BASE_URL ?>/productos/editar/<?= $p->id ?>" 
                                           class="btn btn-action btn-outline-warning rounded-circle shadow-sm" 
                                           title="Editar Producto">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>

                                        <a href="<?= BASE_URL ?>/productos/eliminar/<?= $p->id ?>" 
                                           class="btn btn-action btn-outline-danger rounded-circle shadow-sm" 
                                           onclick="return confirm('¿Eliminar esta delicia del catálogo?')"
                                           title="Eliminar Producto">
                                            <i class="bi bi-trash-fill"></i>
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

<style>
    .text-pink { color: var(--bakery-pink); }
    .text-chocolate { color: var(--bakery-chocolate); }
    .bg-mint { background-color: #98FF98; }
    
    .product-img-circle {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: var(--bakery-bg);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        border: 2px solid white;
    }

    .btn-action {
        width: 38px;
        height: 38px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-width: 2px;
    }

    .transition-all {
        transition: all 0.3s ease;
    }

    .product-row:hover {
        background-color: rgba(255, 182, 193, 0.05) !important;
        transform: scale(1.01);
    }

    .font-monospace {
        font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
    }
</style>

<script>
// Buscador Simple Mejorado
document.getElementById('busqueda').addEventListener('keyup', function() {
    let filtro = this.value.toLowerCase();
    let filas = document.querySelectorAll('#tablaProductos tbody tr.product-row');

    filas.forEach(fila => {
        let texto = fila.innerText.toLowerCase();
        fila.style.display = texto.includes(filtro) ? '' : 'none';
        
        // Animación suave al aparecer/desaparecer si se quisiera, por ahora display simple
    });
});
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
