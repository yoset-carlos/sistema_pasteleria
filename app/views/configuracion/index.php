<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            
            <?php if(isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i> Configuración guardada correctamente.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if(isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-excell-circle-fill"></i> Error al guardar la configuración.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/configuracion/update" method="POST" enctype="multipart/form-data">
                <?= Csrf::input() ?>
                
                <!-- Tarjeta 1: Configuración del Negocio -->
                <div class="card shadow border-0 mb-4" style="border-radius: 0.75rem;">
                    <div class="card-header bg-primary text-white py-3" style="border-top-left-radius: 0.75rem; border-top-right-radius: 0.75rem;">
                        <h5 class="mb-0"><i class="bi bi-gear-fill"></i> Configuración del Negocio</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Razón Social / Nombre</label>
                                <input type="text" name="empresa_nombre" class="form-control" value="<?= htmlspecialchars($config->empresa_nombre) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">RUC / NIT</label>
                                <input type="text" name="ruc" class="form-control" value="<?= htmlspecialchars($config->ruc) ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Dirección</label>
                            <input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($config->direccion) ?>">
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Teléfono</label>
                                <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($config->telefono) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($config->email) ?>">
                            </div>
                        </div>

                        <hr class="my-4" style="border-color: #f1f5f9;">
                        <h6 class="text-secondary fw-bold mb-3">Impuestos y Precios</h6>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">IGV (%)</label>
                                <input type="number" step="0.01" name="igv_porcentaje" class="form-control" value="<?= htmlspecialchars($config->igv_porcentaje) ?>">
                                <small class="text-muted">Por defecto 0.00</small>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" name="impuesto_incluido" id="taxInc" <?= $config->impuesto_incluido ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-bold" for="taxInc">
                                        Precios incluyen IGV
                                    </label>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4" style="border-color: #f1f5f9;">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Logo (Opcional)</label>
                            <input type="file" name="logo" class="form-control" accept="image/png, image/jpeg">
                            <?php if($config->logo_path): ?>
                                <div class="mt-3">
                                    <img src="<?= BASE_URL ?>/<?= $config->logo_path ?>" alt="Logo actual" class="img-thumbnail" height="60" style="max-height: 60px;">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-success px-4 py-2 fw-bold" style="border-radius: 0.5rem;"><i class="bi bi-save"></i> Guardar Cambios</button>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
