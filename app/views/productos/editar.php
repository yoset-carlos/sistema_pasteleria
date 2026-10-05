<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<!-- Fondo Suave -->
<div class="position-fixed top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, #FFF8E7 0%, #FFB6C122 100%); z-index: -1;"></div>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="card glass-card border-0 shadow-lg" style="border-radius: 30px; overflow: hidden;">
                <!-- Header con Gradiente Bakery (Naranja/Amarillo para Editar) -->
                <div class="card-header border-0 p-4" style="background: linear-gradient(to right, #ff9a9e, #fecfef);">
                    <div class="d-flex align-items-center">
                        <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm me-3" style="width: 50px; height: 50px;">
                            <i class="bi bi-pencil-square text-warning fs-3"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold text-white">Editar Producto</h4>
                            <small class="text-white-50">Modifica los detalles de esta delicia</small>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4 p-md-5">
                    <form id="formActualizar" action="<?= BASE_URL ?>/productos/actualizar" method="POST" enctype="multipart/form-data">
                        <?= Csrf::input() ?>
                        <input type="hidden" name="id" value="<?= $producto->id ?>">
                        
                        <div class="section-title mb-3">
                            <span class="badge bg-pink-light text-pink rounded-pill px-3 py-2">1. Información Básica</span>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-7">
                                <label class="form-label fw-bold">Nombre del Producto <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0"><i class="bi bi-pencil-square text-pink"></i></span>
                                    <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($producto->nombre) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold">Código / SKU</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0"><i class="bi bi-upc-scan text-pink"></i></span>
                                    <input type="text" name="codigo" class="form-control" value="<?= htmlspecialchars($producto->codigo ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Categoría <span class="text-danger">*</span></label>
                                <select name="categoria_id" class="form-select" required>
                                    <?php foreach($categorias as $cat): ?>
                                        <option value="<?= $cat->id ?>" <?= ($producto->categoria_id == $cat->id) ? 'selected' : '' ?>>
                                            <?= $cat->nombre ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Precio de Venta (S/) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0 fw-bold">S/</span>
                                    <input type="number" name="precio_venta" class="form-control fw-bold" step="any" value="<?= $producto->precio_venta ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Descripción</label>
                            <textarea name="descripcion" class="form-control" rows="2"><?= htmlspecialchars($producto->descripcion ?? '') ?></textarea>
                        </div>

                        <div class="section-title mb-3 mt-5">
                            <span class="badge bg-mint-light text-success rounded-pill px-3 py-2">2. Inventario y Control</span>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Método de Inventario</label>
                                <select name="control_stock" class="form-select" id="cboControlStock">
                                    <option value="NINGUNO" <?= ($producto->control_stock == 'NINGUNO') ? 'selected' : '' ?>>Ninguno</option>
                                    <option value="MANUAL" <?= ($producto->control_stock == 'MANUAL') ? 'selected' : '' ?>>Manual</option>
                                    <option value="RECETA" <?= ($producto->control_stock == 'RECETA') ? 'selected' : '' ?>>Receta</option>
                                </select>
                            </div>
                            <div class="col-md-4 div-stock-manual" style="display:<?= ($producto->control_stock == 'MANUAL') ? 'block' : 'none' ?>;">
                                <label class="form-label fw-bold">Stock Mínimo</label>
                                <input type="number" name="stock_minimo" class="form-control" value="<?= $producto->stock_minimo ?>" step="any">
                            </div>
                            <div class="col-md-4 div-stock-manual" style="display:<?= ($producto->control_stock == 'MANUAL') ? 'block' : 'none' ?>;">
                                <label class="form-label fw-bold">Stock Actual</label>
                                <input type="number" name="stock_actual" class="form-control" value="<?= $producto->stock_actual ?>" step="any">
                            </div>
                        </div>

                        <!-- Nuevo Campo: Motivo del Ajuste (Solo si cambia el stock) -->
                        <div class="row g-4 mb-4 div-stock-manual" style="display:<?= ($producto->control_stock == 'MANUAL') ? 'block' : 'none' ?>;">
                            <div class="col-md-12">
                                <label class="form-label fw-bold text-pink"><i class="bi bi-info-circle me-1"></i> Motivo del cambio de stock (Opcional)</label>
                                <textarea name="motivo_ajuste" class="form-control border-pink-light" rows="1" placeholder="Ej: Corrección de inventario, merma detectada..."></textarea>
                                <small class="text-muted">Si cambias el stock manual, escribe aquí el porqué para el reporte.</small>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Asistente de Venta</label>
                                <select name="config_menu" class="form-select border-info p-3 rounded-4 shadow-sm">
                                    <option value="NINGUNO" <?= ($producto->config_menu == 'NINGUNO') ? 'selected' : '' ?>>Producto Individual</option>
                                    <option value="MENU_COMPLETO" <?= ($producto->config_menu == 'MENU_COMPLETO') ? 'selected' : '' ?>>Menú Completo</option>
                                    <option value="SOLO_SOPA" <?= ($producto->config_menu == 'SOLO_SOPA') ? 'selected' : '' ?>>Selección de Primer Plato</option>
                                    <option value="SOLO_SEGUNDO" <?= ($producto->config_menu == 'SOLO_SEGUNDO') ? 'selected' : '' ?>>Selección de Segundo Plato</option>
                                    <option value="SOLO_DESAYUNO" <?= ($producto->config_menu == 'SOLO_DESAYUNO') ? 'selected' : '' ?>>Pack Desayuno</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Imagen del Producto</label>
                                <div class="card bg-light border-0 p-3 rounded-4 shadow-sm text-center">
                                    <input type="file" name="imagen" id="imgInp" class="form-control d-none" accept="image/*">
                                    <label for="imgInp" class="cursor-pointer mb-0">
                                        <?php if($producto->imagen): ?>
                                            <img src="<?= BASE_URL ?>/<?= $producto->imagen ?>" id="previewImg" class="rounded-circle shadow-sm object-fit-cover" style="width: 60px; height: 60px;">
                                            <div class="small text-pink mt-1">Cambiar Foto</div>
                                        <?php else: ?>
                                            <i class="bi bi-image fs-1 text-pink-light"></i>
                                            <div class="small text-muted mt-1">Subir Foto</div>
                                        <?php endif; ?>
                                    </label>
                                    <div id="newPreview" class="mt-2 d-none">
                                        <span class="badge bg-success rounded-pill mb-1">Nueva</span>
                                        <img src="" class="rounded-circle shadow-sm object-fit-cover d-block mx-auto" style="width: 60px; height: 60px;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card border-warning bg-warning bg-opacity-10 mb-4 p-3 rounded-4" id="cardFraccionamiento" style="display:<?= ($producto->control_stock == 'MANUAL') ? 'block' : 'none' ?>; border-style: dashed !important;">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="chkFraccionable" name="es_fraccionable" value="1" <?= ($producto->es_fraccionable) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-bold" for="chkFraccionable">¿Este producto se vende por porciones? (Ej: Tortas)</label>
                            </div>
                            <div class="row g-3" id="divCamposFraccion" style="display:<?= ($producto->es_fraccionable) ? 'flex' : 'none' ?>;">
                                <div class="col-6">
                                    <label class="small fw-bold">Número de porciones</label>
                                    <input type="number" name="fracciones_total" class="form-control" value="<?= $producto->fracciones_total ?>" min="2" <?= (!$producto->es_fraccionable) ? 'disabled' : '' ?>>
                                </div>
                                <div class="col-6">
                                    <label class="small fw-bold">Precio por Porción (S/)</label>
                                    <input type="number" name="precio_fraccion" class="form-control" step="any" value="<?= $producto->precio_fraccion ?>" <?= (!$producto->es_fraccionable) ? 'disabled' : '' ?>>
                                </div>
                            </div>
                        </div>

                        <hr class="my-5 opacity-25">

                        <div class="d-flex flex-column flex-md-row gap-3">
                            <button type="submit" id="btnActualizar" class="btn btn-warning btn-lg rounded-pill flex-grow-1 shadow text-white fw-bold">
                                <i class="bi bi-save2 me-2"></i> Actualizar Producto
                            </button>
                            <a href="<?= BASE_URL ?>/productos" class="btn btn-light btn-lg rounded-pill px-4">
                                <i class="bi bi-x-lg me-2"></i> Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-pink-light { background-color: #ffeef2; }
    .bg-mint-light { background-color: #e2fdf2; }
    .text-pink { color: var(--bakery-pink); }
    .text-pink-light { color: #ffccd5; }
    .cursor-pointer { cursor: pointer; }
    .object-fit-cover { object-fit: cover; }
    
    .form-label {
        color: var(--bakery-chocolate);
        margin-bottom: 0.5rem;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--bakery-pink);
        box-shadow: 0 0 0 0.25rem rgba(255, 182, 193, 0.2);
    }
</style>

<script>
    const cbo = document.getElementById('cboControlStock');
    const divs = document.querySelectorAll('.div-stock-manual');
    const cardFraccion = document.getElementById('cardFraccionamiento');
    const chkFrac = document.getElementById('chkFraccionable');
    const divFrac = document.getElementById('divCamposFraccion');
    
    const inputFracciones = document.querySelector('input[name="fracciones_total"]');
    const inputPrecioFraccion = document.querySelector('input[name="precio_fraccion"]');
    const inputPrecioVenta = document.querySelector('input[name="precio_venta"]');

    function toggleVisibilidad() {
        if(cbo.value === 'MANUAL') {
            divs.forEach(d => d.style.display = 'block');
            cardFraccion.style.display = 'block';
        } else {
            divs.forEach(d => d.style.display = 'none');
            cardFraccion.style.display = 'none';
            // Desactivar y ocultar campos de fraccionamiento
            chkFrac.checked = false;
            divFrac.style.display = 'none';
            inputFracciones.disabled = true;
            inputPrecioFraccion.disabled = true;
        }
    }

    function calcularPrecioTotal() {
        if(chkFrac.checked) {
            const porciones = parseFloat(inputFracciones.value) || 0;
            const precioPorcion = parseFloat(inputPrecioFraccion.value) || 0;
            
            if(porciones > 0 && precioPorcion > 0) {
                const total = porciones * precioPorcion;
                inputPrecioVenta.value = total.toFixed(2);
            }
        }
    }

    cbo.addEventListener('change', toggleVisibilidad);
    
    chkFrac.addEventListener('change', () => {
        const isChecked = chkFrac.checked;
        divFrac.style.display = isChecked ? 'flex' : 'none';
        inputFracciones.disabled = !isChecked;
        inputPrecioFraccion.disabled = !isChecked;
        calcularPrecioTotal();
    });

    inputFracciones.addEventListener('input', calcularPrecioTotal);
    inputPrecioFraccion.addEventListener('input', calcularPrecioTotal);

    // Preview de Imagen
    const imgInp = document.getElementById('imgInp');
    const newPreview = document.getElementById('newPreview');
    const newImg = newPreview.querySelector('img');

    imgInp.onchange = evt => {
        const [file] = imgInp.files
        if (file) {
            newImg.src = URL.createObjectURL(file)
            newPreview.classList.remove('d-none');
            // Ocultar original si existe preview actual
            const currentImg = document.getElementById('previewImg');
            if(currentImg) currentImg.style.opacity = '0.3';
        }
    }

    // DEBUGGING DEL FORMULARIO
    const form = document.getElementById('formActualizar');
    const btnActualizar = document.getElementById('btnActualizar');
    
    console.log('Form element:', form);
    console.log('Button element:', btnActualizar);
    console.log('Form action:', form ? form.action : 'NO FORM');
    console.log('Form method:', form ? form.method : 'NO FORM');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            console.log('=== FORM SUBMIT EVENT TRIGGERED ===');
            console.log('Event:', e);
            console.log('Form data check:');
            const formData = new FormData(form);
            for (let [key, value] of formData.entries()) {
                console.log(key + ':', value);
            }
            console.log('=== ALLOWING FORM SUBMISSION ===');
            // NO prevenir - dejar que se envíe
            // e.preventDefault();
        });
    }
    
    if (btnActualizar) {
        btnActualizar.addEventListener('click', function(e) {
            console.log('=== BUTTON CLICKED ===');
            console.log('Button type:', this.type);
        });
    }
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
