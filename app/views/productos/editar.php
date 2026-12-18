<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera -->
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= BASE_URL ?>/productos" class="carta-back-btn">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0" style="font-size:1.5rem; letter-spacing:-.03em;">Editar producto</h2>
            <small class="text-muted"><?= htmlspecialchars($producto->nombre) ?></small>
        </div>
    </div>

    <form id="formActualizar" action="<?= BASE_URL ?>/productos/actualizar" method="POST" enctype="multipart/form-data">
        <?= Csrf::input() ?>
        <input type="hidden" name="id" value="<?= $producto->id ?>">

        <div class="row g-4">
            <!-- Columna principal -->
            <div class="col-lg-8">

                <!-- Informacion basica -->
                <div class="myn-form-panel mb-4">
                    <div class="myn-form-panel-title"><i class="bi bi-tag"></i> Informacion basica</div>
                    <div class="myn-form-panel-body">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="myn-label">Nombre del producto <span class="text-danger">*</span></label>
                                <input type="text" name="nombre" class="myn-input" value="<?= htmlspecialchars($producto->nombre) ?>" required>
                            </div>
                            <div class="col-md-5">
                                <label class="myn-label">Codigo / SKU</label>
                                <input type="text" name="codigo" class="myn-input" value="<?= htmlspecialchars($producto->codigo ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="myn-label">Categoria <span class="text-danger">*</span></label>
                                <select name="categoria_id" class="myn-input" required>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?= $cat->id ?>" <?= ($producto->categoria_id == $cat->id) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat->nombre) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="myn-label">Precio de venta (S/) <span class="text-danger">*</span></label>
                                <div class="myn-input-group">
                                    <span class="myn-input-prefix fw-bold">S/</span>
                                    <input type="number" name="precio_venta" class="myn-input myn-input--prefixed fw-bold" step="any" value="<?= $producto->precio_venta ?>" required>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="myn-label">Descripcion</label>
                                <textarea name="descripcion" class="myn-input" rows="2"><?= htmlspecialchars($producto->descripcion ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Inventario -->
                <div class="myn-form-panel mb-4">
                    <div class="myn-form-panel-title"><i class="bi bi-boxes"></i> Inventario y control</div>
                    <div class="myn-form-panel-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="myn-label">Metodo de control</label>
                                <select name="control_stock" class="myn-input" id="cboControlStock">
                                    <option value="NINGUNO" <?= ($producto->control_stock=='NINGUNO')?'selected':'' ?>>Ninguno</option>
                                    <option value="MANUAL"  <?= ($producto->control_stock=='MANUAL') ?'selected':'' ?>>Manual</option>
                                    <?php if ($producto->control_stock === 'RECETA'): ?><option value="RECETA" selected>Control anterior por receta</option><?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-4 div-stock-manual" style="display:<?= ($producto->control_stock=='MANUAL')?'block':'none' ?>;">
                                <label class="myn-label">Stock minimo</label>
                                <input type="number" name="stock_minimo" class="myn-input" value="<?= $producto->stock_minimo ?>" step="any">
                            </div>
                            <div class="col-md-4 div-stock-manual" style="display:<?= ($producto->control_stock=='MANUAL')?'block':'none' ?>;">
                                <label class="myn-label">Stock actual</label>
                                <input type="number" name="stock_actual" class="myn-input" value="<?= $producto->stock_actual ?>" step="any">
                            </div>
                            <div class="col-12 div-stock-manual" style="display:<?= ($producto->control_stock=='MANUAL')?'block':'none' ?>;">
                                <label class="myn-label">Motivo del cambio de stock <span class="text-muted fw-normal">(opcional)</span></label>
                                <textarea name="motivo_ajuste" class="myn-input" rows="1" placeholder="Ej: Correccion de inventario, merma detectada..."></textarea>
                            </div>
                        </div>                    </div>
                </div>

                <!-- Asistente de venta -->
                <div class="myn-form-panel mb-4">
                    <div class="myn-form-panel-title">
                        <i class="bi bi-ui-radios-grid"></i> Asistente de venta
                        <small class="myn-form-panel-hint">Opcional</small>
                    </div>
                    <div class="myn-form-panel-body">
                        <label class="myn-label">Configuracion de menu en POS</label>
                        <select name="config_menu" class="myn-input">
                            <option value="NINGUNO"      <?= ($producto->config_menu=='NINGUNO')      ?'selected':'' ?>>Producto individual</option>
                            <option value="MENU_COMPLETO" <?= ($producto->config_menu=='MENU_COMPLETO')?'selected':'' ?>>Menu completo</option>
                            <option value="SOLO_SOPA"    <?= ($producto->config_menu=='SOLO_SOPA')    ?'selected':'' ?>>Seleccion primer plato</option>
                            <option value="SOLO_SEGUNDO" <?= ($producto->config_menu=='SOLO_SEGUNDO') ?'selected':'' ?>>Seleccion segundo plato</option>
                            <option value="SOLO_DESAYUNO"<?= ($producto->config_menu=='SOLO_DESAYUNO')?'selected':'' ?>>Pack desayuno</option>
                        </select>
                        <small class="text-muted mt-1 d-block"><i class="bi bi-info-circle me-1"></i>Activa un modal de seleccion en el POS al vender este producto.</small>
                    </div>
                </div>

            </div>

            <!-- Lateral -->
            <div class="col-lg-4">
                <div class="myn-form-panel mb-4">
                    <div class="myn-form-panel-title"><i class="bi bi-image"></i> Imagen</div>
                    <div class="myn-form-panel-body text-center">
                        <input type="file" name="imagen" id="imgInp" class="d-none" accept="image/*">
                        <label for="imgInp" class="myn-img-uploader" id="imgLabel">
                            <?php if ($producto->imagen): ?>
                                <img id="imgPreviewImg" src="<?= BASE_URL ?>/<?= $producto->imagen ?>" class="myn-img-preview">
                                <div class="mt-2" style="font-size:.8rem; color:var(--myn-muted);">Clic para cambiar</div>
                            <?php else: ?>
                                <div id="imgPlaceholder">
                                    <i class="bi bi-cloud-arrow-up fs-2"></i>
                                    <div class="small mt-1">Subir imagen</div>
                                    <div class="text-muted" style="font-size:.75rem;">JPG, PNG, WEBP</div>
                                </div>
                                <img id="imgPreviewImg" src="" class="myn-img-preview d-none">
                            <?php endif; ?>
                        </label>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" id="btnActualizar" class="btn-carta-primary d-flex align-items-center justify-content-center gap-2 py-3">
                        <i class="bi bi-save2 fs-5"></i> Actualizar producto
                    </button>
                    <a href="<?= BASE_URL ?>/productos" class="carta-btn-edit d-flex align-items-center justify-content-center gap-2 py-3">
                        <i class="bi bi-x-lg"></i> Cancelar
                    </a>
                </div>
            </div>
        </div>

    </form>
</div>

<style>
.carta-back-btn {
    width:38px; height:38px; border-radius:9px; border:1.5px solid var(--myn-border);
    background:var(--myn-surface); color:var(--myn-ink); display:grid; place-items:center;
    text-decoration:none; font-size:1rem; flex:none;
    transition: background .15s, border-color .15s, color .15s;
}
.carta-back-btn:hover { background:var(--myn-field); color:var(--myn-primary); border-color:var(--myn-primary); }
.myn-form-panel { background:var(--myn-surface); border:1px solid var(--myn-border); border-radius:16px; overflow:hidden; }
.myn-form-panel-title {
    padding:.9rem 1.2rem; font-size:.85rem; font-weight:700;
    text-transform:uppercase; letter-spacing:.07em; color:var(--myn-muted);
    border-bottom:1px solid var(--myn-border); display:flex; align-items:center; gap:7px;
}
.myn-form-panel-hint {
    margin-left:auto; font-size:.75rem; font-weight:500; text-transform:none;
    letter-spacing:0; color:var(--myn-muted); background:var(--myn-field);
    padding:.15rem .6rem; border-radius:999px;
}
.myn-form-panel-body { padding:1.2rem; }
.myn-label { font-size:.85rem; font-weight:600; color:var(--myn-ink); display:block; margin-bottom:.4rem; }
.myn-input {
    width:100%; padding:.5rem .75rem;
    border:1.5px solid var(--myn-border); border-radius:9px;
    font-size:.9rem; background:var(--myn-surface); color:var(--myn-ink);
    outline:none; transition:border-color .18s, box-shadow .18s; font-family:inherit;
}
.myn-input:focus { border-color:var(--myn-primary); box-shadow:0 0 0 3px rgba(var(--myn-primary-rgb),.12); }
textarea.myn-input { resize:vertical; }
.myn-input-group { position:relative; display:flex; align-items:center; }
.myn-input-prefix { position:absolute; left:12px; font-size:.9rem; color:var(--myn-muted); pointer-events:none; z-index:1; }
.myn-input--prefixed { padding-left:2rem; }
.cursor-pointer { cursor:pointer; }
.myn-img-uploader {
    display:flex; flex-direction:column; align-items:center; justify-content:center;
    border:2px dashed var(--myn-border); border-radius:12px;
    padding:1.5rem 1rem; cursor:pointer; width:100%;
    color:var(--myn-muted); transition:border-color .18s, background .18s; min-height:140px;
}
.myn-img-uploader:hover { border-color:var(--myn-primary); background:var(--myn-primary-soft); }
.myn-img-preview { width:100%; max-height:160px; object-fit:cover; border-radius:10px; }
.btn-carta-primary {
    background:var(--myn-primary); color:#fff; border:none;
    border-radius:10px; padding:.55rem 1.2rem; font-size:.9rem;
    font-weight:600; cursor:pointer;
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

<script>
const cbo = document.getElementById('cboControlStock');
const divs = document.querySelectorAll('.div-stock-manual');
const inputPrecioVenta = document.querySelector('input[name="precio_venta"]');

function toggleVisibilidad() {
    const manual = cbo.value === 'MANUAL';
    divs.forEach(d => d.style.display = manual ? 'block' : 'none');
}
cbo.addEventListener('change', toggleVisibilidad);

const imgInp = document.getElementById('imgInp');
const imgPreviewImg = document.getElementById('imgPreviewImg');
const imgPlaceholder = document.getElementById('imgPlaceholder');
imgInp.onchange = () => {
    const [file] = imgInp.files;
    if (file) {
        imgPreviewImg.src = URL.createObjectURL(file);
        imgPreviewImg.classList.remove('d-none');
        if (imgPlaceholder) imgPlaceholder.classList.add('d-none');
    }
};

</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
