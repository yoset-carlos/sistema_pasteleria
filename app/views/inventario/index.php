<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold mb-0" style="font-size:1.6rem; letter-spacing:-.03em;">Productos y stock</h2>
        <a href="<?= BASE_URL ?>/productos/crear" class="btn btn-carta-primary d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-lg"></i> Nuevo producto
        </a>
    </div>

    <!-- Tabs -->
    <div class="carta-tabs mb-4">
        <a href="<?= BASE_URL ?>/productos" class="carta-tab carta-tab--active">Productos y stock</a>
        <a href="<?= BASE_URL ?>/categorias" class="carta-tab">Categorías</a>
        <a href="<?= BASE_URL ?>/menu_diario" class="carta-tab">Menú diario</a>
    </div>

    <!-- Alertas -->
    <?php if (isset($_GET['success'])): ?>
        <div class="myn-alert myn-alert--success mb-3">
            <i class="bi bi-check-circle-fill"></i> Movimiento registrado correctamente.
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="myn-alert myn-alert--danger mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i> No se pudo registrar el movimiento.
        </div>
    <?php endif; ?>

    <!-- Barra de herramientas -->
    <div class="carta-toolbar mb-3">
        <div class="carta-search">
            <i class="bi bi-search carta-search-icon"></i>
            <input type="text" id="busquedaInventario" class="carta-search-input" placeholder="Buscar producto...">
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
            <input type="checkbox" id="verStockBajo" class="carta-toggle-check">
            <span class="carta-toggle-slider"></span>
            <span class="carta-toggle-text">Solo stock bajo</span>
        </label>
    </div>

    <!-- Tabla -->
    <div class="carta-table-wrap">
        <table class="carta-table" id="tablaInventario">
            <thead>
                <tr>
                    <th class="col-num">N</th>
                    <th class="col-producto">Producto</th>
                    <th>Precio</th>
                    <th class="col-stock-act">Stock actual</th>
                    <th class="col-stock-min">Stock minimo</th>
                    <th class="col-categoria">Categoria</th>
                    <th class="col-estado">Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="7" class="carta-empty">
                            <i class="bi bi-boxes"></i>
                            <span>No hay productos con control de stock.</span>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($productos as $i => $p):
                    $controlaStock = $p->control_stock === 'MANUAL';
                    $stockBajo = $controlaStock && floatval($p->stock_actual) <= floatval($p->stock_minimo);
                ?>
                    <tr class="carta-row"
                        data-nombre="<?= strtolower(htmlspecialchars($p->nombre)) ?>"
                        data-categoria="<?= strtolower(htmlspecialchars($p->categoria_nombre ?? '')) ?>"
                        data-stock-bajo="<?= $stockBajo ? '1' : '0' ?>">

                        <td class="col-num"><?= $i + 1 ?></td>

                        <td class="col-producto">
                            <a href="<?= BASE_URL ?>/inventario/kardex/<?= (int)$p->id ?>" class="carta-prod-link" aria-label="Abrir detalle de <?= htmlspecialchars($p->nombre) ?>">
                            <div class="carta-prod-cell">
                                <div class="carta-prod-icon <?= $stockBajo ? 'carta-prod-icon--alert' : '' ?>">
                                    <?php if (!empty($p->imagen)): ?>
                                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars((string)$p->imagen, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="<?= htmlspecialchars((string)$p->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                    <?php else: ?>
                                        <i class="bi bi-box-seam"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="carta-prod-info">
                                    <span class="carta-prod-name"><?= htmlspecialchars($p->nombre) ?></span>
                                    <small class="carta-prod-sub"><?= htmlspecialchars($p->categoria_nombre ?? '') ?></small>
                                </div>
                                <i class="bi bi-chevron-right carta-prod-chevron" aria-hidden="true"></i>
                            </div>
                            </a>
                        </td>

                        <td>S/ <?= number_format((float)$p->precio_venta, 2) ?></td>
                        <td class="col-stock-act">
                            <span class="carta-stock-val <?= $stockBajo ? 'carta-stock-val--low' : '' ?>">
                                <?= $controlaStock ? floatval($p->stock_actual) : '—' ?>
                            </span>
                        </td>

                        <td class="col-stock-min">
                            <span class="carta-muted-val"><?= $controlaStock ? floatval($p->stock_minimo) : '—' ?></span>
                        </td>

                        <td class="col-categoria">
                            <span class="carta-category"><?= htmlspecialchars($p->categoria_nombre ?? '-') ?></span>
                        </td>

                        <td class="col-estado">
                            <?php if (!$controlaStock): ?>
                                <span class="carta-category">Sin control manual</span>
                            <?php elseif ($stockBajo): ?>
                                <span class="carta-badge carta-badge--danger">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Stock bajo
                                </span>
                            <?php else: ?>
                                <span class="carta-badge carta-badge--success">
                                    <i class="bi bi-check-circle-fill me-1"></i>OK
                                </span>
                            <?php endif; ?>
                        </td>

                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
/* Hereda estilos del patron carta definidos en productos */
.btn-carta-primary {
    background: var(--myn-primary); color: #fff; border: none;
    border-radius: 10px; padding: .55rem 1.2rem;
    font-size: .9rem; font-weight: 600; letter-spacing: -.01em;
    transition: background .18s ease, transform .15s ease, box-shadow .15s ease;
    text-decoration: none; white-space: nowrap;
}
.btn-carta-primary:hover {
    background: var(--myn-primary-dark); color: #fff;
    transform: translateY(-1px); box-shadow: 0 4px 14px rgba(var(--myn-primary-rgb),.35);
}
.carta-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
.carta-tab {
    padding: .45rem 1.1rem; border-radius: 999px;
    font-size: .875rem; font-weight: 600; text-decoration: none;
    border: 1.5px solid var(--myn-border); color: var(--myn-muted);
    background: transparent; transition: all .18s ease;
}
.carta-tab:hover { border-color: var(--myn-primary); color: var(--myn-primary); }
.carta-tab--active {
    background: var(--myn-primary) !important;
    border-color: var(--myn-primary) !important; color: #fff !important;
}
.carta-toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.carta-search { position: relative; flex: 1; min-width: 220px; }
.carta-search-icon {
    position: absolute; left: 12px; top: 50%;
    transform: translateY(-50%); color: var(--myn-muted);
    font-size: .9rem; pointer-events: none;
}
.carta-search-input {
    width: 100%; padding: .5rem .75rem .5rem 2.2rem;
    border: 1.5px solid var(--myn-border); border-radius: 10px;
    font-size: .9rem; background: var(--myn-surface); color: var(--myn-ink);
    outline: none; transition: border-color .18s ease, box-shadow .18s ease;
}
.carta-search-input:focus { border-color: var(--myn-primary); box-shadow: 0 0 0 3px rgba(var(--myn-primary-rgb),.12); }
.carta-select {
    padding: .5rem .9rem; border: 1.5px solid var(--myn-border);
    border-radius: 10px; font-size: .875rem; background: var(--myn-surface);
    color: var(--myn-ink); outline: none; cursor: pointer;
    transition: border-color .18s ease; min-width: 170px;
}
.carta-select:focus { border-color: var(--myn-primary); }
.carta-toggle-label {
    display: flex; align-items: center; gap: 8px; cursor: pointer;
    user-select: none; white-space: nowrap; font-size: .875rem; color: var(--myn-muted);
}
.carta-toggle-check { display: none; }
.carta-toggle-slider {
    width: 36px; height: 20px; background: var(--myn-border);
    border-radius: 999px; position: relative; transition: background .18s ease; flex: none;
}
.carta-toggle-slider::after {
    content: ''; position: absolute; width: 14px; height: 14px;
    background: #fff; border-radius: 50%; top: 3px; left: 3px;
    transition: transform .18s ease; box-shadow: 0 1px 3px rgba(0,0,0,.2);
}
.carta-toggle-check:checked + .carta-toggle-slider { background: var(--myn-primary); }
.carta-toggle-check:checked + .carta-toggle-slider::after { transform: translateX(16px); }
.carta-toggle-text { font-weight: 500; }
.carta-table-wrap {
    background: var(--myn-surface); border-radius: 16px;
    border: 1px solid var(--myn-border); overflow-x: auto; box-shadow: var(--myn-shadow);
}
.carta-table { width: 100%; border-collapse: collapse; }
.carta-table thead tr { border-bottom: 1.5px solid var(--myn-border); }
.carta-table thead th {
    padding: .9rem 1rem; font-size: .8rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .07em;
    color: var(--myn-muted); white-space: nowrap;
}
.carta-table .col-num { width: 52px; text-align: center; padding-left: 1.2rem; }
.carta-table .col-stock-act, .carta-table .col-stock-min { text-align: center; }
.carta-row { border-bottom: 1px solid var(--myn-border); transition: background .15s ease; }
.carta-row:last-child { border-bottom: none; }
.carta-row:hover { background: var(--myn-field); }
.carta-row td { padding: .8rem 1rem; font-size: .9rem; color: var(--myn-ink); vertical-align: middle; }
.carta-row .col-num { text-align: center; padding-left: 1.2rem; color: var(--myn-muted); font-weight: 600; font-size: .85rem; }
.carta-prod-cell { display: flex; align-items: center; gap: 12px; }
.carta-prod-link { display:block; color:inherit; text-decoration:none; }
.carta-prod-link:hover .carta-prod-name { color:var(--myn-primary-dark); }
.carta-prod-link:focus-visible { outline:3px solid var(--myn-primary); outline-offset:4px; border-radius:10px; }
.carta-prod-icon {
    width: 40px; height: 40px; border-radius: 10px;
    background: var(--myn-field); display: flex; align-items: center; justify-content: center;
    flex: none; overflow: hidden; font-size: 1.1rem;
    color: var(--myn-muted); border: 1px solid var(--myn-border);
}
.carta-prod-icon--alert { border-color: var(--myn-danger); color: var(--myn-danger); background: var(--myn-danger-soft); }
.carta-prod-icon img { width: 100%; height: 100%; object-fit: cover; }
.carta-prod-info { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.carta-prod-name { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 260px; }
.carta-prod-sub { font-size: .75rem; color: var(--myn-muted); }
.carta-prod-chevron { margin-left:auto; color:var(--myn-muted); font-size:.8rem; }
.carta-stock-val { font-weight: 700; font-size: 1rem; color: var(--myn-ink); }
.carta-stock-val--low { color: var(--myn-danger); }
.carta-muted-val { font-size: .9rem; color: var(--myn-muted); }
.carta-badge { display: inline-flex; align-items: center; padding: .25rem .7rem; border-radius: 999px; font-size: .78rem; font-weight: 700; }
.carta-badge--success { background: var(--myn-success-soft); color: var(--myn-success); }
.carta-badge--danger  { background: var(--myn-danger-soft);  color: var(--myn-danger);  }
.carta-category { font-size: .85rem; color: var(--myn-muted); font-weight: 500; }
.carta-empty { text-align: center; padding: 3.5rem 1rem; color: var(--myn-muted); }
.carta-empty i { font-size: 2.2rem; display: block; margin-bottom: .6rem; }

/* Alertas MYN */
.myn-alert {
    display: flex; align-items: center; gap: 10px;
    padding: .75rem 1rem; border-radius: 10px; font-size: .9rem; font-weight: 500;
}
.myn-alert--success { background: var(--myn-success-soft); color: var(--myn-success); }
.myn-alert--danger  { background: var(--myn-danger-soft);  color: var(--myn-danger); }
.myn-alert--info    { background: var(--myn-info-soft);    color: var(--myn-info); }

html[data-theme="dark"] .carta-search-input,
html[data-theme="dark"] .carta-select { background: var(--myn-field); color: var(--myn-ink); border-color: var(--myn-border); }

@media (max-width: 767px) {
    .carta-table .col-stock-min, .carta-table .col-categoria { display: none; }
    .carta-prod-name { max-width: 140px; }
    .carta-toolbar { flex-direction: column; align-items: stretch; }
    .carta-search { min-width: unset; }
}
</style>

<script>
(function () {
    const input  = document.getElementById('busquedaInventario');
    const select = document.getElementById('filtroCategoria');
    const toggle = document.getElementById('verStockBajo');
    const filas  = () => document.querySelectorAll('#tablaInventario tbody .carta-row');

    function filtrar() {
        const q = input.value.toLowerCase().trim();
        const cat = select.value.toLowerCase();
        const soloStockBajo = toggle.checked;
        filas().forEach(tr => {
            const nombre    = tr.dataset.nombre    || '';
            const categoria = tr.dataset.categoria || '';
            const esBajo    = tr.dataset.stockBajo === '1';
            const matchQ   = !q   || nombre.includes(q) || categoria.includes(q);
            const matchCat = !cat || categoria === cat;
            const matchSt  = !soloStockBajo || esBajo;
            tr.style.display = (matchQ && matchCat && matchSt) ? '' : 'none';
        });
    }
    input.addEventListener('input', filtrar);
    select.addEventListener('change', filtrar);
    toggle.addEventListener('change', filtrar);
})();

</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
