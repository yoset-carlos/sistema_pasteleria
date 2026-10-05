<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<!-- Fondo Suave -->
<div class="position-fixed top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, #FFF8E7 0%, #FFB6C122 100%); z-index: -1;"></div>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-9">
            <div class="card glass-card border-0 shadow-lg" style="border-radius: 30px; overflow: hidden;">
                <!-- Header con Gradiente Bakery -->
                <div class="card-header border-0 p-4" style="background: linear-gradient(to right, var(--bakery-pink), var(--bakery-peach));">
                    <div class="d-flex align-items-center">
                        <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm me-3" style="width: 50px; height: 50px;">
                            <i class="bi bi-cake2 text-danger fs-3"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold text-white">Nuevo Producto</h4>
                            <small class="text-white-50">Crea una nueva delicia para tu catálogo</small>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php if(isset($_GET['error'])): ?>
                        <div class="alert border-0 bg-danger bg-opacity-10 text-danger rounded-4 mb-4">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> Por favor complete todos los campos marcados con *.
                        </div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL ?>/productos/guardar" method="POST" enctype="multipart/form-data">
                        
                        <div class="section-title mb-3">
                            <span class="badge bg-pink-light text-pink rounded-pill px-3 py-2">1. Información Básica</span>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-7">
                                <label class="form-label fw-bold" style="font-family: 'Quicksand';">Nombre del Producto <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0"><i class="bi bi-pencil-square text-pink"></i></span>
                                    <input type="text" name="nombre" class="form-control" placeholder="Ej: Pastel de Fresa" required autofocus>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold">Código / SKU (Opcional)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0"><i class="bi bi-upc-scan text-pink"></i></span>
                                    <input type="text" name="codigo" class="form-control" placeholder="EAN13 o SKU">
                                </div>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Categoría <span class="text-danger">*</span></label>
                                <select name="categoria_id" class="form-select" required>
                                    <option value="">Seleccione una categoría...</option>
                                    <?php foreach($categorias as $cat): ?>
                                        <option value="<?= $cat->id ?>"><?= $cat->nombre ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Precio de Venta (S/) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0 fw-bold">S/</span>
                                    <input type="number" name="precio_venta" class="form-control fw-bold" step="any" placeholder="0.00" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Descripción Corta</label>
                            <textarea name="descripcion" class="form-control" rows="2" placeholder="Detalles de los ingredientes o preparación..."></textarea>
                        </div>

                        <div class="section-title mb-3 mt-5">
                            <span class="badge bg-mint-light text-success rounded-pill px-3 py-2">2. Inventario y Control</span>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Método de Inventario</label>
                                <select name="control_stock" class="form-select" id="cboControlStock">
                                    <option value="NINGUNO">Ninguno (A demanda)</option>
                                    <option value="MANUAL">Manual (Unidades fijas)</option>
                                    <option value="RECETA">Receta (Descuenta insumos)</option>
                                </select>
                            </div>
                            <div class="col-md-4 div-stock-manual" style="display:none;">
                                <label class="form-label fw-bold">Stock Inicial</label>
                                <input type="number" name="stock_inicial" class="form-control" value="0" step="any">
                            </div>
                            <div class="col-md-4 div-stock-manual" style="display:none;">
                                <label class="form-label fw-bold">Aviso de Stock Mínimo</label>
                                <input type="number" name="stock_minimo" class="form-control" value="5" step="any">
                            </div>
                        </div>

                        <!-- Nuevo Campo: Motivo para Carga Inicial -->
                        <div class="row g-4 mb-4 div-stock-manual" style="display:none;">
                            <div class="col-md-12">
                                <label class="form-label fw-bold text-pink"><i class="bi bi-info-circle me-1"></i> Motivo de Carga Inicial</label>
                                <input type="text" name="motivo_ajuste" class="form-control border-pink-light" placeholder="Ej: Inventario inicial, compra de stock..." value="INVENTARIO_INICIAL">
                            </div>
                        </div>

                        <!-- Configuración Menú -->
                        <div class="row g-4 mb-4">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Asistente de Venta (Opcional)</label>
                                <div class="card bg-light border-0 p-3 rounded-4 shadow-sm h-100">
                                    <div class="d-flex align-items-center mb-2">
                                        <select name="config_menu" class="form-select border-0 shadow-none bg-white">
                                            <option value="NINGUNO">Producto Individual</option>
                                            <option value="MENU_COMPLETO">Combo/Menú Completo</option>
                                            <option value="SOLO_SOPA">Selección de Primer Plato</option>
                                            <option value="SOLO_SEGUNDO">Selección de Segundo Plato</option>
                                            <option value="SOLO_DESAYUNO">Pack Desayuno</option>
                                        </select>
                                    </div>
                                    <small class="text-muted"><i class="bi bi-info-circle me-1"></i> Esto activará un modal de selección cuando se venda este producto en el POS.</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Imagen del Producto</label>
                                <div class="card bg-light border-0 p-3 rounded-4 shadow-sm text-center">
                                    <input type="file" name="imagen" id="imgInp" class="form-control d-none" accept="image/*">
                                    <label for="imgInp" class="cursor-pointer mb-0">
                                        <i class="bi bi-image fs-1 text-pink-light"></i>
                                        <div class="small text-muted mt-1">Elegir Archivo</div>
                                    </label>
                                    <div id="imgPreview" class="mt-2 d-none">
                                        <img src="" class="rounded-circle shadow-sm object-fit-cover" style="width: 60px; height: 60px;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sección de Fraccionamiento (Tortas) -->
                        <div class="card border-warning bg-warning bg-opacity-10 mb-4 p-3 rounded-4" id="cardFraccionamiento" style="display:none; border-style: dashed !important;">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="chkFraccionable" name="es_fraccionable" value="1">
                                <label class="form-check-label fw-bold" for="chkFraccionable">¿Este producto se vende por porciones? (Ej: Tortas)</label>
                            </div>
                            <div class="row g-3" id="divCamposFraccion" style="display:none;">
                                <div class="col-6">
                                    <label class="small fw-bold">Número de porciones</label>
                                    <input type="number" name="fracciones_total" class="form-control" value="12" min="2" disabled>
                                </div>
                                <div class="col-6">
                                    <label class="small fw-bold">Precio por Porción (S/)</label>
                                    <input type="number" name="precio_fraccion" class="form-control" step="any" placeholder="0.00" disabled>
                                </div>
                            </div>
                        </div>

                        <hr class="my-5 opacity-25">

                        <div class="d-flex flex-column flex-md-row gap-3">
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill flex-grow-1 shadow">
                                <i class="bi bi-check-lg me-2"></i> Guardar delicia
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

    // Inputs para cálculo automático
    const inputFracciones = document.querySelector('input[name="fracciones_total"]');
    const inputPrecioFraccion = document.querySelector('input[name="precio_fraccion"]');
    const inputPrecioVenta = document.querySelector('input[name="precio_venta"]');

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

    cbo.addEventListener('change', () => {
        if(cbo.value === 'MANUAL') {
            divs.forEach(d => d.style.display = 'block');
            cardFraccion.style.display = 'block'; // Mostrar opción de tortas
        } else {
            divs.forEach(d => d.style.display = 'none');
            cardFraccion.style.display = 'none'; // Ocultar si no es manual
            chkFrac.checked = false;
            divFrac.style.display = 'none';
            inputFracciones.disabled = true;
            inputPrecioFraccion.disabled = true;
        }
    });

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
    const imgPreview = document.getElementById('imgPreview');
    const previewImg = imgPreview.querySelector('img');

    imgInp.onchange = evt => {
        const [file] = imgInp.files
        if (file) {
            previewImg.src = URL.createObjectURL(file)
            imgPreview.classList.remove('d-none');
        }
    }
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>