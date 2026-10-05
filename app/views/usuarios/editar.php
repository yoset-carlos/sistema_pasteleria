<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Editar Usuario</h5>
                </div>
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/usuarios/editar/<?= $usuario->id ?>" method="POST">
                        <?= Csrf::input() ?>
                        
                        <div class="mb-3">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($usuario->nombre_completo) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Usuario</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($usuario->usuario) ?>" disabled>
                            <small class="text-muted">El usuario no se puede cambiar</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Rol</label>
                            <select name="rol" class="form-select">
                                <option value="CAJERO" <?= $usuario->rol == 'CAJERO' ? 'selected' : '' ?>>Cajero</option>
                                <option value="MOZO" <?= $usuario->rol == 'MOZO' ? 'selected' : '' ?>>Mozo</option>
                                <option value="ADMIN" <?= $usuario->rol == 'ADMIN' ? 'selected' : '' ?>>Administrador</option>
                            </select>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="estado" id="estadoCheck" <?= $usuario->estado ? 'checked' : '' ?>>
                            <label class="form-check-label" for="estadoCheck">Usuario Activo (Permitir Acceso)</label>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                            <a href="<?= BASE_URL ?>/usuarios" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
