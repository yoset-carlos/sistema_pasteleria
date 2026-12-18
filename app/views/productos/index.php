<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold mb-0" style="font-size:1.6rem; letter-spacing:-.03em;">Productos</h2>
        <a href="<?= BASE_URL ?>/productos/crear" class="btn btn-carta-primary d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-lg"></i> Agregar producto
        </a>
    </div>

    <!-- Tabs -->
    <div class="carta-tabs mb-4">
        <a href="<?= BASE_URL ?>/productos" class="carta-tab carta-tab--active">Productos</a>
        <a href="<?= BASE_URL ?>/categorias" class="carta-tab">Categorias</a>
        <a href="<?= BASE_URL ?>/menu_diario" class="carta-tab">Menu diario</a>
    </div>

    <!-- Barra de herramientas -->
    <div class="carta-toolbar mb-3">
        <div class="carta-search">
            <i class="bi bi-search carta-search-icon"></i>
            <input type="text" id="busqueda" class="carta-search-input" placeholder="Buscar producto">
        </div>
        <select id="filtroCategoria" class="carta-select">
            <option value="">Todas las categorias</option>
            <?php
            $categoriasUnicas = [];
            foreach ($productos as $p) {
                if (!empty($p->categoria_nombre) && !in_array($p->categoria_nombre, $categoriasUnicas)) {
                    $categoriasUnicas[] = $p->categoria_nombre;
                }
            }
            sort($categoriasUnicas);
            foreach ($categoriasUnicas as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="carta-toggle-label">
            <input type="checkbox" id="verSinStock" class="carta-toggle-check">
            <span class="carta-toggle-slider"></span>
            <span class="carta-toggle-text">Ver sin stock</span>
        </label>
    </div>

    <!-- Tabla principal -->
    <div class="carta-table-wrap">
        <table class="carta-table" id="tablaProductos">
            <thead>
                <tr>
                    <th class="col-num">N</th>
                    <th class="col-producto">Producto</th>
                    <th class="col-precio">Precio</th>
                    <th class="col-stock">Stock</th>
                    <th class="col-categoria">Categoria</th>
                    <th class="col-codigo">Codigo</th>
                    <th class="col-acciones"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="7" class="carta-empty">
                            <i class="bi bi-box-seam"></i>
                            <span>No hay productos registrados aun.</span>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($productos as $i => $p): ?>
                    <tr class="carta-row"
                        data-nombre="<?= strtolower(htmlspecialchars($p->nombre)) ?>"
                        data-categoria="<?= strtolower(htmlspecialchars($p->categoria_nombre ?? '')) ?>"
                        data-codigo="<?= strtolower(htmlspecialchars($p->codigo ?? '')) ?>"
                        data-sin-stock="<?= ($p->control_stock === 'MANUAL' && floatval($p->stock_actual) <= 0) ? '1' : '0' ?>">

                        <td class="col-num"><?= $i + 1 ?></td>

                        <td class="col-producto">
                            <div class="carta-prod-cell">
                                <div class="carta-prod-icon">
                                    <?php if (!empty($p->imagen)): ?>
                                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars((string)$p->imagen, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="<?= htmlspecialchars((string)$p->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                    <?php else: ?>
                                        <i class="bi bi-box-seam"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="carta-prod-info">
                                    <span class="carta-prod-name"><?= htmlspecialchars($p->nombre) ?></span>
                                    <?php if ($p->control_stock === 'RECETA'): ?>
                                        <small class="carta-prod-sub">Control anterior por receta</small>
                                    <?php elseif ($p->control_stock === 'MANUAL'): ?>
                                        <small class="carta-prod-sub"><i class="bi bi-box me-1"></i>Control de stock</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>

                        <td class="col-precio">
                            <span class="carta-price">S/ <?= number_format($p->precio_venta, 2) ?></span>
                        </td>

                        <td class="col-stock">
                            <?php if ($p->control_stock === 'MANUAL'): ?>
                                <?php if (floatval($p->stock_actual) <= floatval($p->stock_minimo)): ?>
                                    <span class="carta-badge carta-badge--danger"><?= floatval($p->stock_actual) ?></span>
                                <?php else: ?>
                                    <span class="carta-badge carta-badge--success"><?= floatval($p->stock_actual) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <i class="bi bi-infinity text-muted" title="Sin limite"></i>
                            <?php endif; ?>
                        </td>

                        <td class="col-categoria">
                            <span class="carta-category"><?= htmlspecialchars($p->categoria_nombre ?? '-') ?></span>
                        </td>

                        <td class="col-codigo">
                            <span class="carta-code"><?= htmlspecialchars($p->codigo ?: '-') ?></span>
                        </td>

                        <td class="col-acciones">
                            <div class="carta-actions">
                                <a href="<?= BASE_URL ?>/productos/editar/<?= $p->id ?>" class="carta-btn-edit" title="Editar Producto">
                                    <i class="bi bi-pencil me-1"></i> Editar
                                </a>
                                <form action="<?= BASE_URL ?>/productos/eliminar/<?= (int)$p->id ?>" method="POST" onsubmit="return confirm('Eliminar este producto?')">
                                    <?= Csrf::input() ?>
                                    <button type="submit" class="carta-btn-delete" title="Eliminar"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.btn-carta-primary {
    background: var(--myn-primary);
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: .55rem 1.2rem;
    font-size: .9rem;
    font-weight: 600;
    letter-spacing: -.01em;
    transition: background .18s ease, transform .15s ease, box-shadow .15s ease;
    text-decoration: none;
    white-space: nowrap;
}
.btn-carta-primary:hover {
    background: var(--myn-primary-dark);
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(var(--myn-primary-rgb),.35);
}
.carta-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
.carta-tab {
    padding: .45rem 1.1rem;
    border-radius: 999px;
    font-size: .875rem;
    font-weight: 600;
    text-decoration: none;
    border: 1.5px solid var(--myn-border);
    color: var(--myn-muted);
    background: transparent;
    transition: all .18s ease;
}
.carta-tab:hover { border-color: var(--myn-primary); color: var(--myn-primary); }
.carta-tab--active {
    background: var(--myn-primary) !important;
    border-color: var(--myn-primary) !important;
    color: #fff !important;
}
.carta-toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.carta-search { position: relative; flex: 1; min-width: 220px; }
.carta-search-icon {
    position: absolute; left: 12px; top: 50%;
    transform: translateY(-50%);
    color: var(--myn-muted); font-size: .9rem; pointer-events: none;
}
.carta-search-input {
    width: 100%;
    padding: .5rem .75rem .5rem 2.2rem;
    border: 1.5px solid var(--myn-border);
    border-radius: 10px;
    font-size: .9rem;
    background: var(--myn-surface);
    color: var(--myn-ink);
    outline: none;
    transition: border-color .18s ease, box-shadow .18s ease;
}
.carta-search-input:focus {
    border-color: var(--myn-primary);
    box-shadow: 0 0 0 3px rgba(var(--myn-primary-rgb),.12);
}
.carta-select {
    padding: .5rem .9rem;
    border: 1.5px solid var(--myn-border);
    border-radius: 10px;
    font-size: .875rem;
    background: var(--myn-surface);
    color: var(--myn-ink);
    outline: none;
    cursor: pointer;
    transition: border-color .18s ease;
    min-width: 170px;
}
.carta-select:focus { border-color: var(--myn-primary); }
.carta-toggle-label {
    display: flex; align-items: center; gap: 8px;
    cursor: pointer; user-select: none; white-space: nowrap;
    font-size: .875rem; color: var(--myn-muted);
}
.carta-toggle-check { display: none; }
.carta-toggle-slider {
    width: 36px; height: 20px;
    background: var(--myn-border);
    border-radius: 999px; position: relative;
    transition: background .18s ease; flex: none;
}
.carta-toggle-slider::after {
    content: ''; position: absolute;
    width: 14px; height: 14px; background: #fff;
    border-radius: 50%; top: 3px; left: 3px;
    transition: transform .18s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,.2);
}
.carta-toggle-check:checked + .carta-toggle-slider { background: var(--myn-primary); }
.carta-toggle-check:checked + .carta-toggle-slider::after { transform: translateX(16px); }
.carta-toggle-text { font-weight: 500; }
.carta-table-wrap {
    background: var(--myn-surface);
    border-radius: 16px;
    border: 1px solid var(--myn-border);
    overflow: hidden;
    box-shadow: var(--myn-shadow);
}
.carta-table { width: 100%; border-collapse: collapse; }
.carta-table thead tr { border-bottom: 1.5px solid var(--myn-border); }
.carta-table thead th {
    padding: .9rem 1rem;
    font-size: .8rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .07em;
    color: var(--myn-muted); white-space: nowrap;
}
.carta-table .col-num  { width: 52px; text-align: center; padding-left: 1.2rem; }
.carta-table .col-precio { text-align: right; }
.carta-table .col-stock  { text-align: center; }
.carta-table .col-acciones { width: 1%; white-space: nowrap; padding-right: 1.2rem; }
.carta-row { border-bottom: 1px solid var(--myn-border); transition: background .15s ease; }
.carta-row:last-child { border-bottom: none; }
.carta-row:hover { background: var(--myn-field); }
.carta-row td { padding: .8rem 1rem; font-size: .9rem; color: var(--myn-ink); vertical-align: middle; }
.carta-row .col-num { text-align: center; padding-left: 1.2rem; color: var(--myn-muted); font-weight: 600; font-size: .85rem; }
.carta-prod-cell { display: flex; align-items: center; gap: 12px; }
.carta-prod-icon {
    width: 40px; height: 40px; border-radius: 10px;
    background: var(--myn-field);
    display: flex; align-items: center; justify-content: center;
    flex: none; overflow: hidden; font-size: 1.1rem;
    color: var(--myn-muted); border: 1px solid var(--myn-border);
}
.carta-prod-icon img { width: 100%; height: 100%; object-fit: cover; }
.carta-prod-info { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.carta-prod-name { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 260px; }
.carta-prod-sub  { font-size: .75rem; color: var(--myn-muted); }
.carta-price { font-weight: 700; font-size: .95rem; color: var(--myn-ink); }
.carta-badge { display: inline-block; padding: .2rem .65rem; border-radius: 999px; font-size: .8rem; font-weight: 700; }
.carta-badge--success { background: var(--myn-success-soft); color: var(--myn-success); }
.carta-badge--danger  { background: var(--myn-danger-soft);  color: var(--myn-danger);  }
.carta-category { font-size: .85rem; color: var(--myn-muted); font-weight: 500; }
.carta-code { font-family: "IBM Plex Mono", monospace; font-size: .8rem; color: var(--myn-muted); }
.carta-actions { display: flex; align-items: center; gap: 6px; justify-content: flex-end; }
.carta-btn-edit {
    display: inline-flex; align-items: center;
    padding: .35rem .85rem; border-radius: 8px;
    font-size: .82rem; font-weight: 600;
    color: var(--myn-ink); background: var(--myn-field);
    border: 1.5px solid var(--myn-border);
    text-decoration: none;
    transition: background .15s ease, border-color .15s ease, color .15s ease;
    white-space: nowrap;
}
.carta-btn-edit:hover { background: var(--myn-primary-soft); border-color: var(--myn-primary); color: var(--myn-primary-dark); }
.carta-btn-delete {
    display: inline-flex; align-items: center; justify-content: center;
    width: 34px; height: 34px; border-radius: 8px; font-size: .9rem;
    color: var(--myn-muted); background: transparent;
    border: 1.5px solid var(--myn-border); text-decoration: none;
    transition: background .15s ease, border-color .15s ease, color .15s ease;
}
.carta-btn-delete:hover { background: var(--myn-danger-soft); border-color: var(--myn-danger); color: var(--myn-danger); }
.carta-empty { text-align: center; padding: 3.5rem 1rem; color: var(--myn-muted); }
.carta-empty i { font-size: 2.2rem; display: block; margin-bottom: .6rem; }
html[data-theme="dark"] .carta-search-input,
html[data-theme="dark"] .carta-select { background: var(--myn-field); color: var(--myn-ink); border-color: var(--myn-border); }
@media (max-width: 767px) {
    .carta-table .col-codigo, .carta-table .col-stock { display: none; }
    .carta-prod-name { max-width: 140px; }
    .carta-toolbar { flex-direction: column; align-items: stretch; }
    .carta-search { min-width: unset; }
}
</style>

<script>
(function () {
    const input  = document.getElementById('busqueda');
    const select = document.getElementById('filtroCategoria');
    const toggle = document.getElementById('verSinStock');
    const filas  = () => document.querySelectorAll('#tablaProductos tbody .carta-row');
    function filtrar() {
        const q = input.value.toLowerCase().trim();
        const cat = select.value.toLowerCase();
        const sinStock = toggle.checked;
        filas().forEach(tr => {
            const nombre    = tr.dataset.nombre   || '';
            const categoria = tr.dataset.categoria || '';
            const codigo    = tr.dataset.codigo    || '';
            const esSinStock = tr.dataset.sinStock === '1';
            const matchQ   = !q   || nombre.includes(q) || categoria.includes(q) || codigo.includes(q);
            const matchCat = !cat || categoria === cat;
            const matchSt  = !sinStock || esSinStock;
            tr.style.display = (matchQ && matchCat && matchSt) ? '' : 'none';
        });
    }
    input.addEventListener('input', filtrar);
    select.addEventListener('change', filtrar);
    toggle.addEventListener('change', filtrar);
})();
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
