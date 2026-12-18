<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera -->
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= BASE_URL ?>/inventario" class="carta-back-btn">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0" style="font-size:1.5rem; letter-spacing:-.03em;">Registrar movimiento</h2>
            <small class="text-muted"><?= htmlspecialchars($producto->nombre) ?></small>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

            <!-- Info actual del producto -->
            <div class="myn-form-panel mb-4">
                <div class="myn-form-panel-title"><i class="bi bi-info-circle"></i> Stock actual</div>
                <div class="myn-form-panel-body">
                    <div class="d-flex align-items-center gap-3">
                        <div class="carta-prod-icon-lg">
                            <?php if (!empty($producto->imagen)): ?>
                                <img src="<?= BASE_URL ?>/<?= $producto->imagen ?>" alt="">
                            <?php else: ?>
                                <i class="bi bi-box-seam"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="fw-bold fs-5"><?= htmlspecialchars($producto->nombre) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($producto->categoria_nombre ?? '') ?></div>
                        </div>
                        <div class="ms-auto text-end">
                            <div class="fw-bold" style="font-size:2rem; line-height:1; color:var(--myn-ink);"><?= floatval($producto->stock_actual) ?></div>
                            <small class="text-muted">unidades</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulario de movimiento -->
            <div class="myn-form-panel">
                <div class="myn-form-panel-title"><i class="bi bi-sliders2"></i> Registrar movimiento</div>
                <div class="myn-form-panel-body">
                    <form action="<?= BASE_URL ?>/inventario/ajuste" method="POST">
                        <?= Csrf::input() ?>
                        <input type="hidden" name="producto_id" value="<?= $producto->id ?>">

                        <div class="mb-3">
                            <label class="myn-label">Tipo de movimiento</label>
                            <div class="myn-radio-group">
                                <label class="myn-radio-opt myn-radio-opt--entrada">
                                    <input type="radio" name="tipo" value="ENTRADA" checked class="myn-radio">
                                    <span class="myn-radio-icon"><i class="bi bi-arrow-down-circle-fill"></i></span>
                                    <span>
                                        <strong>Entrada</strong>
                                        <small>Compra / Produccion</small>
                                    </span>
                                </label>
                                <label class="myn-radio-opt myn-radio-opt--salida">
                                    <input type="radio" name="tipo" value="SALIDA" class="myn-radio">
                                    <span class="myn-radio-icon"><i class="bi bi-arrow-up-circle-fill"></i></span>
                                    <span>
                                        <strong>Salida</strong>
                                        <small>Merma / Vencimiento</small>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="myn-label">Cantidad</label>
                            <input type="number" name="cantidad" class="myn-input" min="0.01" step="0.01" required autofocus placeholder="0">
                        </div>

                        <div class="mb-4">
                            <label class="myn-label">Motivo / Observacion <span class="text-muted fw-normal">(opcional)</span></label>
                            <textarea name="motivo" class="myn-input" rows="2" placeholder="Ej: Compra a proveedor, Merma por vencimiento..."></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn-carta-primary d-flex align-items-center justify-content-center gap-2 py-3">
                                <i class="bi bi-check-lg fs-5"></i> Registrar movimiento
                            </button>
                            <a href="<?= BASE_URL ?>/inventario" class="carta-btn-edit d-flex align-items-center justify-content-center gap-2 py-3">
                                <i class="bi bi-x-lg"></i> Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
.carta-back-btn {
    width:38px; height:38px; border-radius:9px; border:1.5px solid var(--myn-border);
    background:var(--myn-surface); color:var(--myn-ink); display:grid; place-items:center;
    text-decoration:none; font-size:1rem; flex:none;
    transition:background .15s, border-color .15s, color .15s;
}
.carta-back-btn:hover { background:var(--myn-field); color:var(--myn-primary); border-color:var(--myn-primary); }
.myn-form-panel { background:var(--myn-surface); border:1px solid var(--myn-border); border-radius:16px; overflow:hidden; }
.myn-form-panel-title {
    padding:.9rem 1.2rem; font-size:.85rem; font-weight:700;
    text-transform:uppercase; letter-spacing:.07em; color:var(--myn-muted);
    border-bottom:1px solid var(--myn-border); display:flex; align-items:center; gap:7px;
}
.myn-form-panel-body { padding:1.2rem; }
.myn-label { font-size:.85rem; font-weight:600; color:var(--myn-ink); display:block; margin-bottom:.4rem; }
.myn-input {
    width:100%; padding:.5rem .75rem; border:1.5px solid var(--myn-border); border-radius:9px;
    font-size:.9rem; background:var(--myn-surface); color:var(--myn-ink);
    outline:none; transition:border-color .18s, box-shadow .18s; font-family:inherit;
}
.myn-input:focus { border-color:var(--myn-primary); box-shadow:0 0 0 3px rgba(var(--myn-primary-rgb),.12); }
textarea.myn-input { resize:vertical; }

/* Radio options de tipo */
.myn-radio-group { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.myn-radio-opt {
    display:flex; align-items:center; gap:10px;
    border:1.5px solid var(--myn-border); border-radius:10px; padding:.75rem;
    cursor:pointer; transition:border-color .18s, background .18s; user-select:none;
}
.myn-radio-opt span strong { display:block; font-size:.9rem; }
.myn-radio-opt span small { color:var(--myn-muted); font-size:.75rem; }
.myn-radio { display:none; }
.myn-radio-icon { font-size:1.4rem; flex:none; }
.myn-radio-opt--entrada:has(.myn-radio:checked) { border-color:var(--myn-success); background:var(--myn-success-soft); }
.myn-radio-opt--entrada .myn-radio-icon { color:var(--myn-success); }
.myn-radio-opt--salida:has(.myn-radio:checked) { border-color:var(--myn-danger); background:var(--myn-danger-soft); }
.myn-radio-opt--salida .myn-radio-icon { color:var(--myn-danger); }

/* Icono del producto grande */
.carta-prod-icon-lg {
    width:52px; height:52px; border-radius:12px;
    background:var(--myn-field); display:flex; align-items:center; justify-content:center;
    flex:none; overflow:hidden; font-size:1.4rem; color:var(--myn-muted);
    border:1px solid var(--myn-border);
}
.carta-prod-icon-lg img { width:100%; height:100%; object-fit:cover; }

.btn-carta-primary {
    background:var(--myn-primary); color:#fff; border:none; border-radius:10px;
    padding:.55rem 1.2rem; font-size:.9rem; font-weight:600; cursor:pointer;
    transition:background .18s, transform .15s; text-decoration:none;
}
.btn-carta-primary:hover { background:var(--myn-primary-dark); color:#fff; }
.carta-btn-edit {
    display:inline-flex; align-items:center; padding:.35rem .85rem; border-radius:8px;
    font-size:.82rem; font-weight:600; color:var(--myn-ink); background:var(--myn-field);
    border:1.5px solid var(--myn-border); text-decoration:none; cursor:pointer;
    transition:background .15s, border-color .15s, color .15s;
}
.carta-btn-edit:hover { background:var(--myn-primary-soft); border-color:var(--myn-primary); color:var(--myn-primary-dark); }
html[data-theme="dark"] .myn-input { background:var(--myn-field); color:var(--myn-ink); border-color:var(--myn-border); }
</style>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
