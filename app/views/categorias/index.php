<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1" style="font-size:1.6rem; letter-spacing:-.03em;">Categorías</h2>
            <p class="text-muted mb-0 small">Organiza la carta, menú del día y rutas de comanda de cocina y bar</p>
        </div>
        <button type="button" class="btn btn-carta-primary d-inline-flex align-items-center gap-2" onclick="abrirModalCrear()">
            <i class="bi bi-plus-lg"></i> Nueva categoría
        </button>
    </div>

    <!-- Tabs del Catálogo -->
    <div class="carta-tabs mb-4">
        <a href="<?= BASE_URL ?>/productos" class="carta-tab">Productos</a>
        <a href="<?= BASE_URL ?>/categorias" class="carta-tab carta-tab--active">Categorías</a>
        <a href="<?= BASE_URL ?>/menu_diario" class="carta-tab">Menú diario</a>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="myn-stat-card">
                <div class="myn-stat-icon" style="background:var(--myn-primary-soft); color:var(--myn-primary-dark);">
                    <i class="bi bi-tags-fill"></i>
                </div>
                <div>
                    <div class="myn-stat-label">Total categorías</div>
                    <div class="myn-stat-value" id="statTotalCategorias">0</div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="myn-stat-card">
                <div class="myn-stat-icon" style="background:var(--myn-success-soft); color:var(--myn-success);">
                    <i class="bi bi-box-seam-fill"></i>
                </div>
                <div>
                    <div class="myn-stat-label">Productos asociados</div>
                    <div class="myn-stat-value" id="statTotalProductos">0</div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="myn-stat-card">
                <div class="myn-stat-icon" style="background:var(--myn-info-soft); color:var(--myn-info);">
                    <i class="bi bi-printer-fill"></i>
                </div>
                <div>
                    <div class="myn-stat-label">Rutas de comanda</div>
                    <div class="myn-stat-value" id="statTotalComandas">0</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alertas dinámicas -->
    <div id="alertaContenedor" style="display:none;" class="mb-3"></div>

    <!-- Toolbar de Filtros y Búsqueda -->
    <div class="carta-toolbar mb-3">
        <div class="carta-search">
            <i class="bi bi-search carta-search-icon"></i>
            <input type="text" id="busquedaCategoria" class="carta-search-input" placeholder="Buscar categoría...">
        </div>
        <select id="filtroTipo" class="carta-select">
            <option value="">Todos los tipos</option>
            <option value="RESTAURANTE">Restaurante</option>
            <option value="CAFETERIA">Cafetería</option>
            <option value="PASTELERIA">Pastelería</option>
            <option value="OTRO">Otro</option>
        </select>
        <select id="filtroImpresora" class="carta-select">
            <option value="">Todas las impresoras</option>
            <option value="COCINA">Cocina</option>
            <option value="BAR">Bar</option>
            <option value="DESPACHO">Despacho</option>
            <option value="NINGUNA">Ninguna</option>
        </select>
    </div>

    <!-- Tabla de Categorías -->
    <div class="carta-table-wrap">
        <table class="carta-table" id="tablaCategoriasMain">
            <thead>
                <tr>
                    <th class="col-num">N°</th>
                    <th>Categoría</th>
                    <th>Tipo de Negocio</th>
                    <th>Impresora / Comanda</th>
                    <th>Productos</th>
                    <th class="col-acciones"></th>
                </tr>
            </thead>
            <tbody id="tablaCategorias">
                <tr>
                    <td colspan="6" class="carta-empty">
                        <div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div>
                        <span>Cargando categorías...</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL CRUD: CREAR / EDITAR CATEGORÍA                           -->
<!-- ============================================================== -->
<div class="modal fade" id="modalCategoria" tabindex="-1" aria-labelledby="modalCategoriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content myn-modal-card">
            <div class="modal-header myn-modal-header">
                <div class="d-flex align-items-center gap-2">
                    <div class="myn-modal-icon-badge" id="modalCatIconBadge" style="background:var(--myn-primary-soft); color:var(--myn-primary-dark);">
                        <i class="bi bi-tag-fill"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalCategoriaLabel">Nueva Categoría</h5>
                        <small class="text-muted" id="modalCategoriaSub">Agrega una nueva clasificación para tus productos</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="frmCategoria" onsubmit="event.preventDefault(); guardarCategoria();">
                <input type="hidden" id="catId" value="">
                
                <div class="modal-body myn-modal-body">
                    <div id="modalCatAlert" class="alert alert-danger py-2 small" style="display:none;"></div>

                    <div class="mb-3">
                        <label class="myn-label">Nombre de la Categoría <span class="text-danger">*</span></label>
                        <div class="myn-input-group">
                            <span class="myn-input-prefix"><i class="bi bi-tag"></i></span>
                            <input type="text" class="myn-input myn-input--prefixed" id="catNombre" placeholder="Ej: Bebidas Calientes, Pasteles..." required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="myn-label">Tipo de Negocio <span class="text-danger">*</span></label>
                        <select class="myn-input" id="catTipo" required>
                            <option value="RESTAURANTE">Restaurante</option>
                            <option value="CAFETERIA">Cafetería</option>
                            <option value="PASTELERIA">Pastelería</option>
                            <option value="OTRO">Otro</option>
                        </select>
                        <small class="text-muted mt-1 d-block" style="font-size:.78rem;">Ayuda a filtrar la carta y organizar los turnos de venta.</small>
                    </div>

                    <div class="mb-2">
                        <label class="myn-label">Impresora de Comanda / Destino</label>
                        <select class="myn-input" id="catImpresora">
                            <option value="NINGUNA">Ninguna (Sin comanda automática)</option>
                            <option value="COCINA">Cocina (Ticket de preparación)</option>
                            <option value="BAR">Bar (Ticket de bebidas)</option>
                            <option value="DESPACHO">Despacho (Ticket de entrega)</option>
                        </select>
                        <small class="text-muted mt-1 d-block" style="font-size:.78rem;">Al ordenar desde el POS o mesas, el ticket irá a esta área.</small>
                    </div>
                </div>

                <div class="modal-footer myn-modal-footer">
                    <button type="button" class="carta-btn-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-carta-primary" id="btnGuardarCat">
                        <i class="bi bi-check-lg me-1"></i> Guardar Categoría
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: CONFIRMAR ELIMINACIÓN                                   -->
<!-- ============================================================== -->
<div class="modal fade" id="modalEliminarCat" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content myn-modal-card text-center p-3">
            <div class="modal-body py-4">
                <div class="mx-auto mb-3" style="width:52px; height:52px; border-radius:50%; background:var(--myn-danger-soft); color:var(--myn-danger); display:grid; place-items:center; font-size:1.5rem;">
                    <i class="bi bi-trash3-fill"></i>
                </div>
                <h5 class="fw-bold mb-2 text-dark">¿Eliminar categoría?</h5>
                <p class="text-muted small mb-1">Se dará de baja la categoría: <strong id="eliminarCatNombre" class="text-dark"></strong></p>
                <div id="eliminarCatWarn" class="mt-2 text-danger small fw-bold" style="display:none;"></div>
            </div>
            <div class="d-flex justify-content-center gap-2">
                <button type="button" class="carta-btn-cancel px-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger rounded-3 px-3 fw-bold" id="btnConfirmarEliminar">
                    Sí, eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos del patrón Carta / Restaurante */
.btn-carta-primary {
    background:var(--myn-primary); color:#fff; border:none; border-radius:10px;
    padding:.55rem 1.25rem; font-size:.9rem; font-weight:600; letter-spacing:-.01em;
    transition:background .18s, transform .15s, box-shadow .15s; text-decoration:none; white-space:nowrap;
    cursor:pointer;
}
.btn-carta-primary:hover { background:var(--myn-primary-dark); color:#fff; transform:translateY(-1px); box-shadow:0 4px 14px rgba(var(--myn-primary-rgb),.35); }

.carta-btn-cancel {
    background:var(--myn-field); color:var(--myn-ink); border:1.5px solid var(--myn-border);
    border-radius:10px; padding:.55rem 1.1rem; font-size:.88rem; font-weight:600;
    transition:background .15s, border-color .15s; cursor:pointer;
}
.carta-btn-cancel:hover { background:var(--myn-surface); border-color:var(--myn-muted); }

/* Tabs */
.carta-tabs {
    display:inline-flex; background:var(--myn-surface); border:1px solid var(--myn-border);
    border-radius:12px; padding:4px; gap:4px; box-shadow:var(--myn-shadow);
}
.carta-tab {
    padding:.45rem 1.1rem; font-size:.85rem; font-weight:600; color:var(--myn-muted);
    border-radius:8px; text-decoration:none; transition:all .15s;
}
.carta-tab:hover { color:var(--myn-ink); background:var(--myn-field); }
.carta-tab--active { background:var(--myn-primary); color:#fff !important; }

/* Stats cards */
.myn-stat-card {
    background:var(--myn-surface); border:1px solid var(--myn-border); border-radius:14px;
    padding:1rem 1.2rem; display:flex; align-items:center; gap:14px;
    box-shadow:var(--myn-shadow);
}
.myn-stat-icon { width:46px; height:46px; border-radius:12px; display:grid; place-items:center; font-size:1.3rem; flex:none; }
.myn-stat-label { font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.07em; color:var(--myn-muted); }
.myn-stat-value { font-size:1.7rem; font-weight:800; line-height:1.1; color:var(--myn-ink); letter-spacing:-.03em; }

/* Toolbar filtros */
.carta-toolbar {
    display:flex; align-items:center; gap:12px; flex-wrap:wrap;
    background:var(--myn-surface); border:1px solid var(--myn-border);
    border-radius:12px; padding:.75rem 1rem; box-shadow:var(--myn-shadow);
}
.carta-search { position:relative; flex:1; min-width:200px; }
.carta-search-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--myn-muted); font-size:.9rem; }
.carta-search-input {
    width:100%; height:38px; padding-left:34px; padding-right:12px;
    background:var(--myn-field); border:1px solid var(--myn-border); border-radius:8px;
    font-size:.88rem; color:var(--myn-ink); outline:none; transition:border-color .15s, box-shadow .15s;
}
.carta-search-input:focus { border-color:var(--myn-primary); box-shadow:0 0 0 3px rgba(var(--myn-primary-rgb),.15); }
.carta-select {
    height:38px; padding:0 28px 0 12px; background:var(--myn-field);
    border:1px solid var(--myn-border); border-radius:8px; font-size:.88rem;
    color:var(--myn-ink); outline:none; cursor:pointer;
}

/* Tabla */
.carta-table-wrap {
    background:var(--myn-surface); border-radius:16px; border:1px solid var(--myn-border);
    overflow:hidden; box-shadow:var(--myn-shadow);
}
.carta-table { width:100%; border-collapse:collapse; }
.carta-table thead tr { border-bottom:1.5px solid var(--myn-border); background:rgba(0,0,0,.015); }
.carta-table thead th {
    padding:.9rem 1rem; font-size:.78rem; font-weight:700;
    text-transform:uppercase; letter-spacing:.07em; color:var(--myn-muted); white-space:nowrap;
}
.carta-table .col-num { width:52px; text-align:center; padding-left:1.2rem; }
.carta-table .col-acciones { width:1%; white-space:nowrap; padding-right:1.2rem; }
.carta-row { border-bottom:1px solid var(--myn-border); transition:background .15s; }
.carta-row:last-child { border-bottom:none; }
.carta-row:hover { background:var(--myn-field); }
.carta-row td { padding:.8rem 1rem; font-size:.9rem; color:var(--myn-ink); vertical-align:middle; }
.carta-row .col-num { text-align:center; padding-left:1.2rem; color:var(--myn-muted); font-weight:600; font-size:.85rem; }

/* Celda categoría */
.cat-cell { display:flex; align-items:center; gap:12px; }
.cat-avatar {
    width:38px; height:38px; border-radius:10px; display:grid; place-items:center;
    font-size:1.1rem; flex:none; box-shadow:0 2px 6px rgba(0,0,0,.08);
}
.cat-name { font-weight:700; font-size:.92rem; color:var(--myn-ink); }

/* Badges */
.carta-badge { display:inline-flex; align-items:center; padding:.26rem .7rem; border-radius:999px; font-size:.78rem; font-weight:700; }
.carta-badge--success { background:var(--myn-success-soft); color:var(--myn-success); }
.carta-badge--info    { background:var(--myn-info-soft);    color:var(--myn-info); }
.carta-badge--warning { background:var(--myn-warning-soft); color:var(--myn-warning); }
.carta-badge--dark    { background:var(--myn-field);        color:var(--myn-ink); border:1px solid var(--myn-border); }

.prod-count-pill {
    display:inline-flex; align-items:center; gap:6px; padding:.25rem .75rem;
    border-radius:8px; font-size:.82rem; font-weight:600;
    background:var(--myn-field); border:1px solid var(--myn-border); color:var(--myn-ink);
}

/* Acciones en tabla */
.carta-actions { display:flex; align-items:center; gap:6px; justify-content:flex-end; }
.carta-btn-edit {
    display:inline-flex; align-items:center; padding:.35rem .85rem; border-radius:8px;
    font-size:.82rem; font-weight:600; color:var(--myn-ink); background:var(--myn-field);
    border:1.5px solid var(--myn-border); cursor:pointer;
    transition:background .15s, border-color .15s, color .15s; white-space:nowrap;
}
.carta-btn-edit:hover { background:var(--myn-primary-soft); border-color:var(--myn-primary); color:var(--myn-primary-dark); }
.carta-btn-icon {
    display:inline-flex; align-items:center; justify-content:center;
    width:34px; height:34px; border-radius:8px; font-size:.9rem;
    color:var(--myn-muted); background:var(--myn-field);
    border:1.5px solid var(--myn-border); cursor:pointer;
    transition:background .15s, border-color .15s, color .15s, transform .1s;
}
.carta-btn-icon:hover { background:var(--myn-danger-soft); border-color:var(--myn-danger); color:var(--myn-danger); transform:translateY(-1px); }

.carta-empty { text-align:center; padding:3.5rem 1rem; color:var(--myn-muted); }
.carta-empty i { font-size:2.2rem; display:block; margin-bottom:.6rem; }

/* Modales */
.myn-modal-card {
    background:var(--myn-surface); border:1px solid var(--myn-border);
    border-radius:18px; box-shadow:0 24px 60px rgba(0,0,0,.18);
    overflow:hidden;
}
.myn-modal-header {
    padding:1.25rem 1.5rem; border-bottom:1px solid var(--myn-border);
    background:var(--myn-surface);
}
.myn-modal-icon-badge {
    width:42px; height:42px; border-radius:12px; display:grid;
    place-items:center; font-size:1.25rem; flex:none;
}
.myn-modal-body {
    padding:1.5rem; background:var(--myn-surface);
}
.myn-modal-footer {
    padding:1rem 1.5rem; border-top:1px solid var(--myn-border);
    background:var(--myn-surface); display:flex; justify-content:flex-end; gap:8px;
}
.myn-label {
    display:block; font-size:.82rem; font-weight:700; color:var(--myn-ink);
    margin-bottom:.35rem; letter-spacing:-.01em;
}
.myn-input {
    width:100%; height:42px; padding:.45rem .85rem; font-size:.9rem;
    color:var(--myn-ink); background:var(--myn-field);
    border:1.5px solid var(--myn-border); border-radius:10px;
    outline:none; transition:border-color .15s, box-shadow .15s;
}
.myn-input:focus { border-color:var(--myn-primary); box-shadow:0 0 0 3px rgba(var(--myn-primary-rgb),.15); }
.myn-input-group { position:relative; }
.myn-input-prefix {
    position:absolute; left:12px; top:50%; transform:translateY(-50%);
    color:var(--myn-muted); font-size:1rem; pointer-events:none;
}
.myn-input--prefixed { padding-left:36px; }

.myn-alert { display:flex; align-items:center; gap:10px; padding:.75rem 1rem; border-radius:10px; font-size:.9rem; font-weight:500; }
.myn-alert--success { background:var(--myn-success-soft); color:var(--myn-success); border:1px solid rgba(46,125,50,.2); }
.myn-alert--danger  { background:var(--myn-danger-soft);  color:var(--myn-danger);  border:1px solid rgba(198,40,40,.2); }
</style>

<script>
const CATEGORIAS_CSRF_TOKEN = '<?= Csrf::getToken() ?>';
let listaCategoriasData = [];
let modalCatInstance = null;
let modalEliminarInstance = null;
let catAEliminarId = null;

const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));

document.addEventListener('DOMContentLoaded', () => {
    modalCatInstance = new bootstrap.Modal(document.getElementById('modalCategoria'));
    modalEliminarInstance = new bootstrap.Modal(document.getElementById('modalEliminarCat'));
    
    cargarCategorias();

    document.getElementById('busquedaCategoria').addEventListener('input', renderTabla);
    document.getElementById('filtroTipo').addEventListener('change', renderTabla);
    document.getElementById('filtroImpresora').addEventListener('change', renderTabla);

    document.getElementById('btnConfirmarEliminar').addEventListener('click', ejecutarEliminacion);
});

function mostrarAlerta(msg, tipo = 'success') {
    const cont = document.getElementById('alertaContenedor');
    const icono = (tipo === 'success') ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
    cont.className = `myn-alert myn-alert--${tipo} mb-3`;
    cont.innerHTML = `<i class="bi ${icono}"></i> <span>${escapeHtml(msg)}</span>`;
    cont.style.display = 'flex';
    setTimeout(() => { cont.style.display = 'none'; }, 4500);
}

function cargarCategorias() {
    fetch('<?= BASE_URL ?>/categorias/ajax_list')
    .then(r => { if (!r.ok) throw new Error(); return r.json(); })
    .then(data => {
        listaCategoriasData = Array.isArray(data) ? data : [];
        actualizarMetricas();
        renderTabla();
    })
    .catch(() => {
        document.getElementById('tablaCategorias').innerHTML = `
            <tr>
                <td colspan="6" class="carta-empty text-danger">
                    <i class="bi bi-exclamation-circle"></i>
                    <span>No se pudieron cargar las categorías. Intenta recargar la página.</span>
                </td>
            </tr>`;
    });
}

function actualizarMetricas() {
    const total = listaCategoriasData.length;
    let totalProds = 0;
    let totalComandas = 0;

    listaCategoriasData.forEach(c => {
        totalProds += parseInt(c.total_productos || 0, 10);
        if (c.impresora_destino && c.impresora_destino !== 'NINGUNA') {
            totalComandas++;
        }
    });

    document.getElementById('statTotalCategorias').textContent = total;
    document.getElementById('statTotalProductos').textContent = totalProds;
    document.getElementById('statTotalComandas').textContent = totalComandas;
}

function renderTabla() {
    const q = (document.getElementById('busquedaCategoria').value || '').trim().toLowerCase();
    const filtroTipo = document.getElementById('filtroTipo').value;
    const filtroImpresora = document.getElementById('filtroImpresora').value;
    const tbody = document.getElementById('tablaCategorias');

    const filtrados = listaCategoriasData.filter(c => {
        const nom = (c.nombre || '').toLowerCase();
        const matchQ = !q || nom.includes(q);
        const matchTipo = !filtroTipo || c.tipo_negocio === filtroTipo;
        const matchImp = !filtroImpresora || (c.impresora_destino || 'NINGUNA') === filtroImpresora;
        return matchQ && matchTipo && matchImp;
    });

    tbody.innerHTML = '';

    if (filtrados.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="carta-empty">
                    <i class="bi bi-tags"></i>
                    <span>${listaCategoriasData.length === 0 ? 'Aún no hay categorías registradas.' : 'No se encontraron categorías con los filtros aplicados.'}</span>
                </td>
            </tr>`;
        return;
    }

    filtrados.forEach((cat, index) => {
        const tr = document.createElement('tr');
        tr.className = 'carta-row';

        // Icono y color según tipo de negocio
        let icon = 'bi-tags';
        let iconBg = 'var(--myn-primary-soft)';
        let iconColor = 'var(--myn-primary-dark)';

        if (cat.tipo_negocio === 'PASTELERIA') {
            icon = 'bi-cake2';
            iconBg = 'rgba(233, 30, 99, 0.12)';
            iconColor = '#e91e63';
        } else if (cat.tipo_negocio === 'CAFETERIA') {
            icon = 'bi-cup-hot';
            iconBg = 'rgba(121, 85, 72, 0.12)';
            iconColor = '#795548';
        } else if (cat.tipo_negocio === 'RESTAURANTE') {
            icon = 'bi-egg-fried';
            iconBg = 'rgba(255, 152, 0, 0.12)';
            iconColor = '#f57c00';
        }

        // Impresora badge
        let impBadge = `<span class="carta-badge carta-badge--dark"><i class="bi bi-dash me-1"></i>Ninguna</span>`;
        if (cat.impresora_destino === 'COCINA') {
            impBadge = `<span class="carta-badge carta-badge--warning"><i class="bi bi-fire me-1"></i>Cocina</span>`;
        } else if (cat.impresora_destino === 'BAR') {
            impBadge = `<span class="carta-badge carta-badge--info"><i class="bi bi-cup-straw me-1"></i>Bar</span>`;
        } else if (cat.impresora_destino === 'DESPACHO') {
            impBadge = `<span class="carta-badge carta-badge--success"><i class="bi bi-bag-check me-1"></i>Despacho</span>`;
        }

        const totalProds = parseInt(cat.total_productos || 0, 10);

        tr.innerHTML = `
            <td class="col-num">${index + 1}</td>
            <td>
                <div class="cat-cell">
                    <div class="cat-avatar" style="background:${iconBg}; color:${iconColor};">
                        <i class="bi ${icon}"></i>
                    </div>
                    <div>
                        <span class="cat-name">${escapeHtml(cat.nombre)}</span>
                    </div>
                </div>
            </td>
            <td>
                <span class="carta-badge carta-badge--dark">${escapeHtml(cat.tipo_negocio)}</span>
            </td>
            <td>${impBadge}</td>
            <td>
                <span class="prod-count-pill">
                    <i class="bi bi-box-seam text-muted"></i>
                    ${totalProds} ${totalProds === 1 ? 'producto' : 'productos'}
                </span>
            </td>
            <td class="col-acciones">
                <div class="carta-actions">
                    <button type="button" class="carta-btn-edit" onclick="abrirModalEditar(${cat.id})">
                        <i class="bi bi-pencil me-1"></i> Editar
                    </button>
                    <button type="button" class="carta-btn-icon" title="Eliminar categoría" onclick="abrirModalEliminar(${cat.id}, '${escapeHtml(cat.nombre).replace(/'/g, "\\'")}', ${totalProds})">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function abrirModalCrear() {
    document.getElementById('frmCategoria').reset();
    document.getElementById('catId').value = '';
    document.getElementById('modalCatAlert').style.display = 'none';

    document.getElementById('modalCategoriaLabel').textContent = 'Nueva Categoría';
    document.getElementById('modalCategoriaSub').textContent = 'Agrega una nueva clasificación para tus productos';
    document.getElementById('btnGuardarCat').innerHTML = '<i class="bi bi-check-lg me-1"></i> Guardar Categoría';

    modalCatInstance.show();
    setTimeout(() => { document.getElementById('catNombre').focus(); }, 300);
}

function abrirModalEditar(id) {
    const cat = listaCategoriasData.find(c => c.id == id);
    if (!cat) return;

    document.getElementById('frmCategoria').reset();
    document.getElementById('catId').value = cat.id;
    document.getElementById('modalCatAlert').style.display = 'none';

    document.getElementById('modalCategoriaLabel').textContent = 'Editar Categoría';
    document.getElementById('modalCategoriaSub').textContent = 'Modifica los datos y área de impresión de la categoría';
    document.getElementById('btnGuardarCat').innerHTML = '<i class="bi bi-check-lg me-1"></i> Guardar Cambios';

    document.getElementById('catNombre').value = cat.nombre || '';
    document.getElementById('catTipo').value = cat.tipo_negocio || 'OTRO';
    document.getElementById('catImpresora').value = cat.impresora_destino || 'NINGUNA';

    modalCatInstance.show();
    setTimeout(() => { document.getElementById('catNombre').focus(); }, 300);
}

function guardarCategoria() {
    const id = document.getElementById('catId').value;
    const nombre = document.getElementById('catNombre').value.trim();
    const tipo_negocio = document.getElementById('catTipo').value;
    const impresora_destino = document.getElementById('catImpresora').value;
    const alertBox = document.getElementById('modalCatAlert');

    if (!nombre) {
        alertBox.textContent = 'El nombre de la categoría es obligatorio.';
        alertBox.style.display = 'block';
        return;
    }

    const isEdit = Boolean(id);
    const url = isEdit ? '<?= BASE_URL ?>/categorias/ajax_update' : '<?= BASE_URL ?>/categorias/ajax_create';
    const payload = {
        csrf_token: CATEGORIAS_CSRF_TOKEN,
        nombre,
        tipo_negocio,
        impresora_destino
    };
    if (isEdit) payload.id = id;

    const btn = document.getElementById('btnGuardarCat');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = originalText;

        if (res.success) {
            modalCatInstance.hide();
            cargarCategorias();
            mostrarAlerta(isEdit ? 'Categoría actualizada correctamente.' : 'Categoría creada con éxito.', 'success');
        } else {
            alertBox.textContent = res.error || 'Ocurrió un error al procesar la categoría.';
            alertBox.style.display = 'block';
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        alertBox.textContent = 'Error de conexión con el servidor.';
        alertBox.style.display = 'block';
    });
}

function abrirModalEliminar(id, nombre, totalProds) {
    catAEliminarId = id;
    document.getElementById('eliminarCatNombre').textContent = nombre;
    
    const warnBox = document.getElementById('eliminarCatWarn');
    if (totalProds > 0) {
        warnBox.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i> Advertencia: Esta categoría tiene <strong>${totalProds}</strong> producto(s) asignados.`;
        warnBox.style.display = 'block';
    } else {
        warnBox.style.display = 'none';
    }

    modalEliminarInstance.show();
}

function ejecutarEliminacion() {
    if (!catAEliminarId) return;

    const btn = document.getElementById('btnConfirmarEliminar');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Eliminando...';

    fetch('<?= BASE_URL ?>/categorias/ajax_delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: catAEliminarId, csrf_token: CATEGORIAS_CSRF_TOKEN })
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = 'Sí, eliminar';
        modalEliminarInstance.hide();

        if (res.success) {
            cargarCategorias();
            mostrarAlerta('Categoría eliminada exitosamente.', 'success');
        } else {
            mostrarAlerta(res.error || 'No se pudo eliminar la categoría.', 'danger');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = 'Sí, eliminar';
        modalEliminarInstance.hide();
        mostrarAlerta('Error de conexión al eliminar categoría.', 'danger');
    });
}
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
