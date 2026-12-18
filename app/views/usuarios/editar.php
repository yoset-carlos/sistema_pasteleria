<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera / Breadcrumb -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <a href="<?= BASE_URL ?>/usuarios" class="carta-back-btn" aria-label="Volver a usuarios">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h2 class="fw-bold mb-0" style="font-size:1.5rem; letter-spacing:-.03em;">Datos y permisos</h2>
                <small class="text-muted">Gestiona datos generales, roles y permisos de acceso</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= BASE_URL ?>/usuarios/reset_password/<?= $usuario->id ?>" class="carta-btn-cancel text-decoration-none d-inline-flex align-items-center gap-2">
                <i class="bi bi-key-fill text-warning"></i> Cambiar contraseña
            </a>
        </div>
    </div>

    <?php if (isset($_GET['success']) && $_GET['success'] === 'totp_reset'): ?>
        <div class="myn-alert myn-alert--success mb-4">
            <i class="bi bi-check-circle-fill"></i>
            La verificación en dos pasos (2FA) ha sido restablecida exitosamente.
        </div>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/usuarios/editar/<?= $usuario->id ?>" method="POST">
        <?= Csrf::input() ?>

        <div class="row g-4">
            <!-- Columna Izquierda: Datos Principales -->
            <div class="col-lg-6">
                <!-- Tarjeta Perfil -->
                <div class="myn-form-panel mb-4">
                    <div class="myn-form-panel-title">
                        <i class="bi bi-person-badge"></i> Perfil y Credenciales
                    </div>
                    <div class="myn-form-panel-body">
                        <!-- User Card Preview -->
                        <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-4" style="background:var(--myn-field); border:1px solid var(--myn-border);">
                            <div class="usr-avatar" style="width:48px; height:48px; font-size:1.1rem; background:<?= match($usuario->rol) { 'ADMIN' => 'var(--myn-primary)', 'MOZO' => 'var(--myn-info)', default => 'var(--myn-success)' } ?>;">
                                <?= strtoupper(substr($usuario->nombre_completo, 0, 2)) ?>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-bold" style="font-size:1rem; color:var(--myn-ink);"><?= htmlspecialchars($usuario->nombre_completo) ?></div>
                                <span class="carta-code">@<?= htmlspecialchars($usuario->usuario) ?></span>
                            </div>
                            <span class="carta-badge <?= match($usuario->rol) { 'ADMIN' => 'carta-badge--dark', 'MOZO' => 'carta-badge--info', default => 'carta-badge--success' } ?>">
                                <?= htmlspecialchars($usuario->rol) ?>
                            </span>
                        </div>

                        <div class="mb-3">
                            <label class="myn-label">Nombre Completo <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" class="myn-input" value="<?= htmlspecialchars($usuario->nombre_completo) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="myn-label">Usuario / Login</label>
                            <input type="text" class="myn-input" value="<?= htmlspecialchars($usuario->usuario) ?>" disabled style="opacity:.7; cursor:not-allowed;">
                            <small class="text-muted mt-1 d-block" style="font-size:.78rem;">El identificador de usuario no puede ser modificado.</small>
                        </div>

                        <div class="mb-4">
                            <label class="myn-label">Rol del Usuario <span class="text-danger">*</span></label>
                            <select name="rol" class="myn-input" id="cboRolUsuario">
                                <option value="CAJERO" <?= $usuario->rol === 'CAJERO' ? 'selected' : '' ?>>Cajero (Ventas y Caja)</option>
                                <option value="MOZO" <?= $usuario->rol === 'MOZO' ? 'selected' : '' ?>>Mozo (Atención Mesas)</option>
                                <option value="ADMIN" <?= $usuario->rol === 'ADMIN' ? 'selected' : '' ?>>Administrador (Control Total)</option>
                            </select>
                        </div>

                        <div class="p-3 rounded-3" style="background:var(--myn-field); border:1px solid var(--myn-border);">
                            <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 m-0">
                                <div>
                                    <label class="form-check-label fw-bold mb-0 cursor-pointer" for="estadoCheck">Usuario Activo</label>
                                    <div class="text-muted" style="font-size:.78rem;">Controla si el usuario puede iniciar sesión.</div>
                                </div>
                                <input class="form-check-input ms-3 cursor-pointer" type="checkbox" name="estado" id="estadoCheck" <?= $usuario->estado ? 'checked' : '' ?> style="width:2.5rem; height:1.4rem;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2FA / Seguridad si aplica -->
                <?php if (!empty($usuario->totp_habilitado)): ?>
                    <div class="myn-form-panel mb-4" style="border-color:rgba(220,53,69,.25);">
                        <div class="myn-form-panel-title text-danger" style="background:rgba(220,53,69,.04);">
                            <i class="bi bi-shield-lock-fill text-danger"></i> Autenticación 2FA Activa
                        </div>
                        <div class="myn-form-panel-body">
                            <p class="text-muted small mb-3">Este usuario tiene configurada la verificación en dos pasos. Si perdió su celular o autenticador, puedes restablecerlo.</p>
                            <button type="submit" form="formResetTotp" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold" onclick="return confirm('¿Restablecer la verificación en dos pasos de este usuario?');">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Restablecer 2FA
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Columna Derecha: Permisos Detallados -->
            <div class="col-lg-6">
                <!-- Permisos Facturación -->
                <div class="myn-form-panel mb-4">
                    <div class="myn-form-panel-title">
                        <i class="bi bi-receipt"></i> Permisos de Facturación
                    </div>
                    <div class="myn-form-panel-body">
                        <p class="text-muted small mb-3">El administrador siempre tiene acceso completo, independientemente de estos interruptores. Para los demás roles, activa los permisos necesarios y guarda los cambios.</p>
                        
                        <div class="permiso-switch-item mb-2">
                            <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 m-0">
                                <div>
                                    <label class="form-check-label fw-bold mb-0 cursor-pointer" for="permisoEmitir">Emitir boletas y facturas fuera de caja</label>
                                    <div class="text-muted" style="font-size:.78rem;">Permite generar comprobantes tributarios desde cualquier punto</div>
                                </div>
                                <input class="form-check-input ms-3 cursor-pointer" type="checkbox" name="permisos[facturacion.emitir_externa]" id="permisoEmitir" value="1" <?= !empty($permisosActivos['facturacion.emitir_externa']) ? 'checked' : '' ?> style="width:2.3rem; height:1.3rem;">
                            </div>
                        </div>

                        <div class="permiso-switch-item">
                            <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 m-0">
                                <div>
                                    <label class="form-check-label fw-bold mb-0 cursor-pointer" for="permisoAnular">Solicitar anulación de comprobantes</label>
                                    <div class="text-muted" style="font-size:.78rem;">Permite emitir comunicaciones de baja y notas de crédito</div>
                                </div>
                                <input class="form-check-input ms-3 cursor-pointer" type="checkbox" name="permisos[facturacion.anular]" id="permisoAnular" value="1" <?= !empty($permisosActivos['facturacion.anular']) ? 'checked' : '' ?> style="width:2.3rem; height:1.3rem;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Permisos Módulos -->
                <div class="myn-form-panel mb-4">
                    <div class="myn-form-panel-title">
                        <i class="bi bi-grid-fill"></i> Acceso a Módulos del Sistema
                    </div>
                    <div class="myn-form-panel-body">
                        <p class="text-muted small mb-3">Activa los accesos que necesita el usuario. Reportes requiere además el rol de administrador o cajero. Los cambios se aplican al guardar.</p>

                        <?php 
                        $modulos = [
                            'caja.acceso' => ['Caja y Rendición', 'Apertura, cierre y movimientos de caja diaria', 'bi-wallet2', 'permisoCaja'],
                            'inventario.acceso' => ['Productos y stock', 'Kardex y ajustes de existencias', 'bi-boxes', 'permisoInventario'],
                            'reportes.acceso' => ['Reportes y Métricas', 'Consulta de estadísticas, ventas y cierres', 'bi-graph-up-arrow', 'permisoReportes']
                        ];
                        foreach ($modulos as $permiso => [$etiqueta, $desc, $icono, $campo]): 
                            $activo = ($permisosActivos[$permiso] ?? in_array($usuario->rol, ['ADMIN', 'CAJERO'], true));
                        ?>
                            <div class="permiso-switch-item mb-2">
                                <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 m-0">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="permiso-icon"><i class="bi <?= $icono ?>"></i></div>
                                        <div>
                                            <label class="form-check-label fw-bold mb-0 cursor-pointer" for="<?= $campo ?>"><?= htmlspecialchars($etiqueta) ?></label>
                                            <div class="text-muted" style="font-size:.78rem;"><?= htmlspecialchars($desc) ?></div>
                                        </div>
                                    </div>
                                    <input class="form-check-input ms-3 cursor-pointer" type="checkbox" name="permisos[<?= htmlspecialchars($permiso) ?>]" id="<?= $campo ?>" value="1" <?= $activo ? 'checked' : '' ?> style="width:2.3rem; height:1.3rem;">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Botones Guardar -->
                <div class="d-flex align-items-center justify-content-end gap-2 pt-2">
                    <a href="<?= BASE_URL ?>/usuarios" class="carta-btn-cancel text-decoration-none">Cancelar</a>
                    <button type="submit" class="btn btn-carta-primary">
                        <i class="bi bi-check-lg me-1"></i> Guardar Cambios
                    </button>
                </div>
            </div>
        </div>
    </form>

    <?php if (!empty($usuario->totp_habilitado)): ?>
        <form id="formResetTotp" action="<?= BASE_URL ?>/usuarios/reset_totp/<?= (int)$usuario->id ?>" method="POST" style="display:none;">
            <?= Csrf::input() ?>
        </form>
    <?php endif; ?>

</div>

<style>
/* Botón regresar */
.carta-back-btn {
    width:38px; height:38px; border-radius:10px; border:1.5px solid var(--myn-border);
    background:var(--myn-surface); color:var(--myn-ink); display:grid; place-items:center;
    font-size:1.1rem; text-decoration:none; transition:background .15s, border-color .15s, transform .15s;
    box-shadow:var(--myn-shadow); flex:none;
}
.carta-back-btn:hover { background:var(--myn-field); border-color:var(--myn-muted); transform:translateX(-2px); color:var(--myn-ink); }

/* Paneles */
.myn-form-panel {
    background:var(--myn-surface); border:1px solid var(--myn-border);
    border-radius:16px; overflow:hidden; box-shadow:var(--myn-shadow);
}
.myn-form-panel-title {
    padding:.9rem 1.25rem; font-size:.88rem; font-weight:700;
    color:var(--myn-ink); border-bottom:1px solid var(--myn-border);
    display:flex; align-items:center; gap:8px; background:rgba(0,0,0,.015);
}
.myn-form-panel-title i { color:var(--myn-primary); font-size:1rem; }
.myn-form-panel-body { padding:1.4rem; }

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

/* Avatar y badges */
.usr-avatar {
    border-radius:50%; display:grid; place-items:center;
    font-weight:800; color:#fff; flex:none; letter-spacing:.02em;
    box-shadow:0 2px 6px rgba(0,0,0,.1);
}
.carta-code { font-family:"IBM Plex Mono",monospace; font-size:.82rem; color:var(--myn-muted); }

.carta-badge { display:inline-flex; align-items:center; padding:.26rem .7rem; border-radius:999px; font-size:.78rem; font-weight:700; }
.carta-badge--success { background:var(--myn-success-soft); color:var(--myn-success); }
.carta-badge--info    { background:var(--myn-info-soft);    color:var(--myn-info); }
.carta-badge--dark    { background:var(--myn-field);        color:var(--myn-ink); border:1px solid var(--myn-border); }

/* Permisos switch item */
.permiso-switch-item {
    background:var(--myn-field); border:1px solid var(--myn-border);
    border-radius:12px; padding:.9rem 1rem; transition:border-color .15s;
}
.permiso-switch-item:hover { border-color:var(--myn-primary); }
.permiso-icon {
    width:32px; height:32px; border-radius:8px; display:grid; place-items:center;
    background:var(--myn-surface); border:1px solid var(--myn-border);
    color:var(--myn-primary-dark); font-size:.95rem; flex:none;
}

/* Botones */
.btn-carta-primary {
    background:var(--myn-primary); color:#fff; border:none; border-radius:10px;
    padding:.65rem 1.4rem; font-size:.9rem; font-weight:600; letter-spacing:-.01em;
    transition:background .18s, transform .15s, box-shadow .15s; cursor:pointer;
}
.btn-carta-primary:hover { background:var(--myn-primary-dark); color:#fff; transform:translateY(-1px); box-shadow:0 4px 14px rgba(var(--myn-primary-rgb),.35); }

.carta-btn-cancel {
    background:var(--myn-field); color:var(--myn-ink); border:1.5px solid var(--myn-border);
    border-radius:10px; padding:.65rem 1.25rem; font-size:.9rem; font-weight:600;
    transition:background .15s, border-color .15s;
}
.carta-btn-cancel:hover { background:var(--myn-surface); border-color:var(--myn-muted); color:var(--myn-ink); }

.myn-alert { display:flex; align-items:center; gap:10px; padding:.75rem 1rem; border-radius:10px; font-size:.9rem; font-weight:500; }
.myn-alert--success { background:var(--myn-success-soft); color:var(--myn-success); border:1px solid rgba(46,125,50,.2); }
</style>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
