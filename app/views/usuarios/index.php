<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1" style="font-size:1.6rem; letter-spacing:-.03em;">Usuarios</h2>
            <p class="text-muted mb-0 small">Administra los accesos, roles y permisos de los empleados del sistema</p>
        </div>
        <button type="button" class="btn btn-carta-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalNuevoUsuario">
            <i class="bi bi-person-plus-fill"></i> Nuevo usuario
        </button>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="myn-stat-card">
                <div class="myn-stat-icon" style="background:var(--myn-info-soft); color:var(--myn-info);">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="myn-stat-label">Total usuarios</div>
                    <div class="myn-stat-value"><?= count($usuarios) ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="myn-stat-card">
                <div class="myn-stat-icon" style="background:var(--myn-success-soft); color:var(--myn-success);">
                    <i class="bi bi-person-check-fill"></i>
                </div>
                <div>
                    <div class="myn-stat-label">Activos</div>
                    <div class="myn-stat-value"><?= count(array_filter($usuarios, fn($u) => $u->estado == 1)) ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="myn-stat-card">
                <div class="myn-stat-icon" style="background:var(--myn-primary-soft); color:var(--myn-primary-dark);">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <div>
                    <div class="myn-stat-label">Administradores</div>
                    <div class="myn-stat-value"><?= count(array_filter($usuarios, fn($u) => $u->rol === 'ADMIN')) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mensajes / Alertas -->
    <?php if (isset($_GET['success'])): ?>
        <div class="myn-alert myn-alert--success mb-4">
            <i class="bi bi-check-circle-fill"></i>
            <?php 
                $msg = match($_GET['success']) {
                    'creado' => 'Usuario creado exitosamente.',
                    'actualizado' => 'Usuario actualizado correctamente.',
                    'clave_cambiada' => 'Contraseña modificada con éxito.',
                    default => 'Operación realizada con éxito.'
                };
                echo htmlspecialchars($msg);
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="myn-alert myn-alert--danger mb-4">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?php 
                $errMsg = match($_GET['error']) {
                    'auto_desactivar' => 'No puedes desactivar tu propia cuenta de administrador.',
                    'usuario_existe' => 'El nombre de usuario (login) ya se encuentra registrado.',
                    default => 'Ocurrió un error al procesar la solicitud.'
                };
                echo htmlspecialchars($errMsg);
            ?>
        </div>
    <?php endif; ?>

    <!-- Barra de Filtros / Búsqueda -->
    <div class="carta-toolbar mb-3">
        <div class="carta-search">
            <i class="bi bi-search carta-search-icon"></i>
            <input type="search" id="busquedaUsuario" class="carta-search-input" placeholder="Buscar por nombre o usuario..." aria-label="Buscar por nombre o usuario">
        </div>
        <select id="filtroRol" class="carta-select" aria-label="Filtrar por rol">
            <option value="">Todos los roles</option>
            <option value="ADMIN">Administrador</option>
            <option value="CAJERO">Cajero</option>
            <option value="MOZO">Mozo</option>
        </select>
        <select id="filtroEstado" class="carta-select" aria-label="Filtrar por estado">
            <option value="">Todos los estados</option>
            <option value="1">Activos</option>
            <option value="0">Inactivos</option>
        </select>
    </div>

    <!-- Tabla de Usuarios -->
    <div class="carta-table-wrap">
        <table class="carta-table" id="tablaUsuarios">
            <thead>
                <tr>
                    <th class="col-num">N°</th>
                    <th class="col-usuario">Usuario</th>
                    <th class="col-login">Login</th>
                    <th class="col-rol">Rol</th>
                    <th class="col-estado">Estado</th>
                    <th class="col-acciones"></th>
                </tr>
            </thead>
            <tbody id="usuariosTbody">
                <?php if (empty($usuarios)): ?>
                    <tr>
                        <td colspan="6" class="carta-empty">
                            <i class="bi bi-people"></i>
                            <span>No hay usuarios registrados.</span>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($usuarios as $i => $u): ?>
                    <tr class="carta-row" 
                        data-nombre="<?= htmlspecialchars(strtolower($u->nombre_completo)) ?>" 
                        data-login="<?= htmlspecialchars(strtolower($u->usuario)) ?>" 
                        data-rol="<?= htmlspecialchars($u->rol) ?>" 
                        data-estado="<?= (int)$u->estado ?>">
                        <td class="col-num"><?= $i + 1 ?></td>
                        <td class="col-usuario">
                            <div class="usr-cell">
                                <div class="usr-avatar" style="background:<?= match($u->rol) { 'ADMIN' => 'var(--myn-primary)', 'MOZO' => 'var(--myn-info)', default => 'var(--myn-success)' } ?>;">
                                    <?= strtoupper(substr($u->nombre_completo, 0, 2)) ?>
                                </div>
                                <div>
                                    <span class="usr-name"><?= htmlspecialchars($u->nombre_completo) ?></span>
                                    <small class="d-block text-muted d-md-none">@<?= htmlspecialchars($u->usuario) ?></small>
                                </div>
                            </div>
                        </td>
                        <td class="col-login">
                            <span class="carta-code">@<?= htmlspecialchars($u->usuario) ?></span>
                        </td>
                        <td class="col-rol">
                            <?php if ($u->rol === 'ADMIN'): ?>
                                <span class="carta-badge carta-badge--dark"><i class="bi bi-shield-lock me-1"></i> Admin</span>
                            <?php elseif ($u->rol === 'MOZO'): ?>
                                <span class="carta-badge carta-badge--info"><i class="bi bi-cup-straw me-1"></i> Mozo</span>
                            <?php else: ?>
                                <span class="carta-badge carta-badge--success"><i class="bi bi-cash me-1"></i> Cajero</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-estado">
                            <?php if ($u->estado): ?>
                                <span class="carta-badge carta-badge--success"><i class="bi bi-circle-fill me-1" style="font-size:.5rem;"></i>Activo</span>
                            <?php else: ?>
                                <span class="carta-badge carta-badge--danger"><i class="bi bi-circle-fill me-1" style="font-size:.5rem;"></i>Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-acciones">
                            <div class="carta-actions">
                                <button type="button" 
                                        class="carta-btn-icon" 
                                        title="Cambiar contraseña" 
                                        onclick="abrirModalReset(<?= (int)$u->id ?>, '<?= htmlspecialchars(addslashes($u->usuario)) ?>', '<?= htmlspecialchars(addslashes($u->nombre_completo)) ?>', '<?= match($u->rol) { 'ADMIN' => 'var(--myn-primary)', 'MOZO' => 'var(--myn-info)', default => 'var(--myn-success)' } ?>')">
                                    <i class="bi bi-key-fill"></i>
                                </button>
                                <button type="button" 
                                        class="carta-btn-edit" 
                                        onclick="abrirModalEditar(<?= (int)$u->id ?>, '<?= htmlspecialchars(addslashes($u->nombre_completo)) ?>', '<?= htmlspecialchars(addslashes($u->usuario)) ?>', '<?= htmlspecialchars($u->rol) ?>', <?= (int)$u->estado ?>, '<?= match($u->rol) { 'ADMIN' => 'var(--myn-primary)', 'MOZO' => 'var(--myn-info)', default => 'var(--myn-success)' } ?>')">
                                    <i class="bi bi-pencil me-1"></i> Editar
                                </button>
                                <a href="<?= BASE_URL ?>/usuarios/editar/<?= (int)$u->id ?>" class="carta-btn-edit" title="Permisos detallados y 2FA">
                                    <i class="bi bi-sliders me-1"></i> Permisos
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: NUEVO USUARIO                                           -->
<!-- ============================================================== -->
<div class="modal fade" id="modalNuevoUsuario" tabindex="-1" aria-labelledby="modalNuevoUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content myn-modal-card">
            <div class="modal-header myn-modal-header">
                <div class="d-flex align-items-center gap-2">
                    <div class="myn-modal-icon-badge" style="background:var(--myn-primary-soft); color:var(--myn-primary-dark);">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalNuevoUsuarioLabel">Registrar Nuevo Usuario</h5>
                        <small class="text-muted">Crea una cuenta para un empleado del local</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="<?= BASE_URL ?>/usuarios/crear" method="POST" id="formNuevoUsuario">
                <?= Csrf::input() ?>
                <div class="modal-body myn-modal-body">
                    <div class="mb-3">
                        <label class="myn-label">Nombre Completo <span class="text-danger">*</span></label>
                        <div class="myn-input-group">
                            <span class="myn-input-prefix"><i class="bi bi-person"></i></span>
                            <input type="text" name="nombre" class="myn-input myn-input--prefixed" placeholder="Ej: Juan Pérez Morales" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="myn-label">Nombre de Usuario (Login) <span class="text-danger">*</span></label>
                        <div class="myn-input-group">
                            <span class="myn-input-prefix"><i class="bi bi-at"></i></span>
                            <input type="text" name="usuario" class="myn-input myn-input--prefixed" placeholder="ej: jperez" required autocomplete="off">
                        </div>
                        <small class="text-muted mt-1 d-block" style="font-size:.78rem;">Se usará para iniciar sesión en el punto de venta y paneles.</small>
                    </div>

                    <div class="mb-3">
                        <label class="myn-label">Contraseña Inicial <span class="text-danger">*</span></label>
                        <div class="myn-input-group">
                            <input type="password" name="password" id="passNuevo" class="myn-input" style="padding-right:42px;" placeholder="Mínimo 4 caracteres" required autocomplete="new-password">
                            <button class="myn-input-suffix-btn" type="button" onclick="togglePassVisibility('passNuevo', this)">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="myn-label">Rol del Usuario <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-4">
                                <label class="role-selector-card">
                                    <input type="radio" name="rol" value="CAJERO" checked>
                                    <div class="role-selector-content">
                                        <i class="bi bi-cash-stack"></i>
                                        <span class="role-title">Cajero</span>
                                        <small class="role-desc">Ventas y caja</small>
                                    </div>
                                </label>
                            </div>
                            <div class="col-4">
                                <label class="role-selector-card">
                                    <input type="radio" name="rol" value="MOZO">
                                    <div class="role-selector-content">
                                        <i class="bi bi-cup-straw"></i>
                                        <span class="role-title">Mozo</span>
                                        <small class="role-desc">Atención mesas</small>
                                    </div>
                                </label>
                            </div>
                            <div class="col-4">
                                <label class="role-selector-card">
                                    <input type="radio" name="rol" value="ADMIN">
                                    <div class="role-selector-content">
                                        <i class="bi bi-shield-check"></i>
                                        <span class="role-title">Admin</span>
                                        <small class="role-desc">Control total</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer myn-modal-footer">
                    <button type="button" class="carta-btn-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-carta-primary">
                        <i class="bi bi-check-lg me-1"></i> Guardar Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: CAMBIAR CONTRASEÑA                                      -->
<!-- ============================================================== -->
<div class="modal fade" id="modalResetPassword" tabindex="-1" aria-labelledby="modalResetPasswordLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content myn-modal-card">
            <div class="modal-header myn-modal-header">
                <div class="d-flex align-items-center gap-2">
                    <div class="myn-modal-icon-badge" style="background:var(--myn-warning-soft); color:var(--myn-warning);">
                        <i class="bi bi-key-fill"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalResetPasswordLabel">Cambiar Contraseña</h5>
                        <small class="text-muted">Actualiza la clave de acceso para el usuario</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="" method="POST" id="formResetPassword">
                <?= Csrf::input() ?>
                <div class="modal-body myn-modal-body">
                    <!-- Preview Usuario -->
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background:var(--myn-field); border:1px solid var(--myn-border);">
                        <div class="usr-avatar" id="resetModalAvatar" style="width:42px; height:42px; font-size:1rem; background:var(--myn-primary);">
                            US
                        </div>
                        <div>
                            <div class="fw-bold text-dark" id="resetModalNombre">Usuario</div>
                            <span class="carta-code" id="resetModalLogin">@usuario</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="myn-label">Nueva Contraseña <span class="text-danger">*</span></label>
                        <div class="myn-input-group">
                            <input type="password" name="password" id="passReset" class="myn-input" style="padding-right:42px;" placeholder="Ingresa la nueva clave" required autocomplete="new-password">
                            <button class="myn-input-suffix-btn" type="button" onclick="togglePassVisibility('passReset', this)">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <small class="text-muted mt-1 d-block" style="font-size:.78rem;">El cambio tendrá efecto inmediato.</small>
                    </div>
                </div>
                <div class="modal-footer myn-modal-footer">
                    <button type="button" class="carta-btn-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-carta-primary">
                        <i class="bi bi-shield-check me-1"></i> Actualizar Contraseña
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: EDITAR USUARIO RÁPIDO                                   -->
<!-- ============================================================== -->
<div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-labelledby="modalEditarUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content myn-modal-card">
            <div class="modal-header myn-modal-header">
                <div class="d-flex align-items-center gap-2">
                    <div class="myn-modal-icon-badge" style="background:var(--myn-info-soft); color:var(--myn-info);">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalEditarUsuarioLabel">Editar Usuario</h5>
                        <small class="text-muted">Modifica datos básicos y estado</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="" method="POST" id="formEditarUsuario">
                <?= Csrf::input() ?>
                <div class="modal-body myn-modal-body">
                    <!-- Preview Usuario -->
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background:var(--myn-field); border:1px solid var(--myn-border);">
                        <div class="usr-avatar" id="editModalAvatar" style="width:40px; height:40px; background:var(--myn-primary);">
                            US
                        </div>
                        <div class="flex-grow-1">
                            <div class="small text-muted">Nombre de usuario (Login)</div>
                            <span class="carta-code fw-bold" id="editModalLogin">@usuario</span>
                        </div>
                        <span class="carta-badge carta-badge--dark" id="editModalRolBadge">Rol</span>
                    </div>

                    <div class="mb-3">
                        <label class="myn-label">Nombre Completo <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" id="editModalNombre" class="myn-input" required>
                    </div>

                    <div class="mb-3">
                        <label class="myn-label">Rol del Sistema</label>
                        <select name="rol" id="editModalRol" class="myn-input">
                            <option value="CAJERO">Cajero (Ventas y Caja)</option>
                            <option value="MOZO">Mozo (Atención Mesas)</option>
                            <option value="ADMIN">Administrador (Control Total)</option>
                        </select>
                    </div>

                    <div class="p-3 rounded-3 mb-3" style="background:var(--myn-field); border:1px solid var(--myn-border);">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 m-0">
                            <div>
                                <label class="form-check-label fw-bold mb-0 cursor-pointer" for="editModalEstado">Usuario Activo</label>
                                <div class="text-muted" style="font-size:.78rem;">Permite iniciar sesión y operar en el sistema</div>
                            </div>
                            <input class="form-check-input ms-3 cursor-pointer" type="checkbox" name="estado" value="1" id="editModalEstado" style="width:2.5rem; height:1.4rem;">
                        </div>
                    </div>

                    <div class="text-center pt-2">
                        <a href="#" id="editModalLinkAvanzado" class="small fw-bold text-decoration-none" style="color:var(--myn-primary-dark);">
                            <i class="bi bi-sliders me-1"></i> Configuración avanzada de permisos y 2FA &rarr;
                        </a>
                    </div>
                </div>
                <div class="modal-footer myn-modal-footer">
                    <button type="button" class="carta-btn-cancel" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-carta-primary">
                        <i class="bi bi-check-lg me-1"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Estilos globales y tokens */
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
    transition:background .15s, border-color .15s;
}
.carta-btn-cancel:hover { background:var(--myn-surface); border-color:var(--myn-muted); }

/* Stats cards */
.myn-stat-card {
    background:var(--myn-surface); border:1px solid var(--myn-border); border-radius:14px;
    padding:1rem 1.2rem; display:flex; align-items:center; gap:14px;
    box-shadow:var(--myn-shadow);
}
.myn-stat-icon { width:46px; height:46px; border-radius:12px; display:grid; place-items:center; font-size:1.3rem; flex:none; }
.myn-stat-label { font-size:.78rem; font-weight:600; text-transform:uppercase; letter-spacing:.07em; color:var(--myn-muted); }
.myn-stat-value { font-size:1.7rem; font-weight:800; line-height:1.1; color:var(--myn-ink); letter-spacing:-.03em; }

/* Barra toolbar filtros */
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

/* Avatar de usuario */
.usr-cell { display:flex; align-items:center; gap:12px; }
.usr-avatar {
    width:38px; height:38px; border-radius:50%; display:grid; place-items:center;
    font-size:.85rem; font-weight:800; color:#fff; flex:none; letter-spacing:.02em;
    box-shadow:0 2px 6px rgba(0,0,0,.1);
}
.usr-name { font-weight:600; font-size:.92rem; color:var(--myn-ink); }

/* Tabla patron restaurante */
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
.carta-code { font-family:"IBM Plex Mono",monospace; font-size:.82rem; color:var(--myn-muted); }

/* Badges */
.carta-badge { display:inline-flex; align-items:center; padding:.26rem .7rem; border-radius:999px; font-size:.78rem; font-weight:700; }
.carta-badge--success { background:var(--myn-success-soft); color:var(--myn-success); }
.carta-badge--danger  { background:var(--myn-danger-soft);  color:var(--myn-danger); }
.carta-badge--info    { background:var(--myn-info-soft);    color:var(--myn-info); }
.carta-badge--dark    { background:var(--myn-field);        color:var(--myn-ink); border:1px solid var(--myn-border); }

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
    border:1.5px solid var(--myn-border); text-decoration:none; cursor:pointer;
    transition:background .15s, border-color .15s, color .15s, transform .1s;
}
.carta-btn-icon:hover { background:var(--myn-warning-soft); border-color:#d4a017; color:#9a6500; transform:translateY(-1px); }
.carta-empty { text-align:center; padding:3.5rem 1rem; color:var(--myn-muted); }
.carta-empty i { font-size:2.2rem; display:block; margin-bottom:.6rem; }

/* Alert boxes */
.myn-alert { display:flex; align-items:center; gap:10px; padding:.75rem 1rem; border-radius:10px; font-size:.9rem; font-weight:500; }
.myn-alert--success { background:var(--myn-success-soft); color:var(--myn-success); border:1px solid rgba(46,125,50,.2); }
.myn-alert--danger  { background:var(--myn-danger-soft);  color:var(--myn-danger);  border:1px solid rgba(198,40,40,.2); }

/* ============================================================== */
/* ESTILOS DE LOS MODALES                                         */
/* ============================================================== */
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
.myn-input-suffix-btn {
    position:absolute; right:10px; top:50%; transform:translateY(-50%);
    background:transparent; border:none; color:var(--myn-muted);
    font-size:1.1rem; padding:4px 6px; cursor:pointer; border-radius:6px;
    display:grid; place-items:center; transition:color .15s;
}
.myn-input-suffix-btn:hover { color:var(--myn-primary); }

/* Selector de Rol visual tipo card */
.role-selector-card { display:block; cursor:pointer; margin:0; }
.role-selector-card input[type="radio"] { display:none; }
.role-selector-content {
    border:1.5px solid var(--myn-border); border-radius:10px; padding:.75rem .5rem;
    text-align:center; background:var(--myn-field); transition:all .18s;
}
.role-selector-content i { font-size:1.3rem; display:block; margin-bottom:.25rem; color:var(--myn-muted); }
.role-selector-content .role-title { display:block; font-weight:700; font-size:.82rem; color:var(--myn-ink); }
.role-selector-content .role-desc { font-size:.68rem; color:var(--myn-muted); display:block; line-height:1.2; }
.role-selector-card input[type="radio"]:checked + .role-selector-content {
    border-color:var(--myn-primary); background:var(--myn-primary-soft);
    box-shadow:0 0 0 2px var(--myn-primary);
}
.role-selector-card input[type="radio"]:checked + .role-selector-content i { color:var(--myn-primary-dark); }
.role-selector-card input[type="radio"]:checked + .role-selector-content .role-title { color:var(--myn-primary-dark); }

@media (max-width:767px) {
    .carta-table .col-login { display:none; }
}
</style>

<script>
// Filtro reactivo en vivo de usuarios
document.addEventListener('DOMContentLoaded', function() {
    const busqueda = document.getElementById('busquedaUsuario');
    const filtroRol = document.getElementById('filtroRol');
    const filtroEstado = document.getElementById('filtroEstado');
    const rows = document.querySelectorAll('#usuariosTbody .carta-row');

    function filtrar() {
        const q = (busqueda.value || '').trim().toLowerCase();
        const rol = filtroRol.value;
        const est = filtroEstado.value;

        rows.forEach(row => {
            const nombre = row.getAttribute('data-nombre') || '';
            const login = row.getAttribute('data-login') || '';
            const rowRol = row.getAttribute('data-rol') || '';
            const rowEstado = row.getAttribute('data-estado') || '';

            const matchQ = !q || nombre.includes(q) || login.includes(q);
            const matchRol = !rol || rowRol === rol;
            const matchEstado = !est || rowEstado === est;

            if (matchQ && matchRol && matchEstado) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    busqueda.addEventListener('input', filtrar);
    filtroRol.addEventListener('change', filtrar);
    filtroEstado.addEventListener('change', filtrar);
});

// Mostrar/Ocultar contraseña en inputs
function togglePassVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

// Abrir modal de reset contraseña
function abrirModalReset(id, login, nombre, avatarColor) {
    const form = document.getElementById('formResetPassword');
    form.action = '<?= BASE_URL ?>/usuarios/reset_password/' + id;
    
    document.getElementById('resetModalNombre').textContent = nombre;
    document.getElementById('resetModalLogin').textContent = '@' + login;
    
    const initials = nombre.substring(0, 2).toUpperCase();
    const avatar = document.getElementById('resetModalAvatar');
    avatar.textContent = initials;
    avatar.style.background = avatarColor;

    document.getElementById('passReset').value = '';
    
    new bootstrap.Modal(document.getElementById('modalResetPassword')).show();
}

// Abrir modal de edición rápida
function abrirModalEditar(id, nombre, login, rol, estado, avatarColor) {
    const form = document.getElementById('formEditarUsuario');
    form.action = '<?= BASE_URL ?>/usuarios/editar/' + id;

    document.getElementById('editModalNombre').value = nombre;
    document.getElementById('editModalLogin').textContent = '@' + login;
    document.getElementById('editModalRol').value = rol;
    document.getElementById('editModalRolBadge').textContent = rol;
    document.getElementById('editModalEstado').checked = (estado === 1);

    const initials = nombre.substring(0, 2).toUpperCase();
    const avatar = document.getElementById('editModalAvatar');
    avatar.textContent = initials;
    avatar.style.background = avatarColor;

    document.getElementById('editModalLinkAvanzado').href = '<?= BASE_URL ?>/usuarios/editar/' + id;

    new bootstrap.Modal(document.getElementById('modalEditarUsuario')).show();
}
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
