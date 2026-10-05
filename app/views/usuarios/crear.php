<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card glass-card border-0 shadow-lg overflow-hidden">
                <div class="card-header border-0 py-3" style="background: linear-gradient(135deg, #4568dc, #b06ab3);">
                    <h5 class="mb-0 text-white fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Registrar Nuevo Empleado</h5>
                </div>
                <div class="card-body">
                    <?php if(isset($_GET['error']) && $_GET['error'] == 'usuario_existe'): ?>
                        <div class="alert alert-danger">El nombre de usuario ya está en uso.</div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL ?>/usuarios/crear" method="POST">
                        <?= Csrf::input() ?>
                        
                        <div class="mb-3">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" name="nombre" class="form-control" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Usuario (Login)</label>
                            <input type="text" name="usuario" class="form-control" required>
                            <small class="text-muted">Se usará para iniciar sesión</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Contraseña Inicial</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Rol</label>
                            <select name="rol" class="form-select">
                                <option value="CAJERO">Cajero (Ventas y Caja)</option>
                                <option value="MOZO">Mozo (Atención Mesas)</option>
                                <option value="ADMIN">Administrador (Total)</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success">Guardar Usuario</button>
                            <a href="<?= BASE_URL ?>/usuarios" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
