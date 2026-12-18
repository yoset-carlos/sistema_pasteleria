<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera / Breadcrumb -->
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= BASE_URL ?>/usuarios" class="carta-back-btn">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0" style="font-size:1.5rem; letter-spacing:-.03em;">Registrar Nuevo Usuario</h2>
            <small class="text-muted">Crea una cuenta para un empleado del local</small>
        </div>
    </div>

    <?php if (isset($_GET['error']) && $_GET['error'] == 'usuario_existe'): ?>
        <div class="myn-alert myn-alert--danger mb-4">
            <i class="bi bi-exclamation-triangle-fill"></i>
            El nombre de usuario (login) ya está en uso. Por favor elige otro.
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <form action="<?= BASE_URL ?>/usuarios/crear" method="POST">
                <?= Csrf::input() ?>

                <div class="myn-form-panel mb-4">
                    <div class="myn-form-panel-title">
                        <i class="bi bi-person-badge"></i> Datos de Acceso y Perfil
                    </div>
                    <div class="myn-form-panel-body">
                        <div class="mb-3">
                            <label class="myn-label">Nombre Completo <span class="text-danger">*</span></label>
                            <div class="myn-input-group">
                                <span class="myn-input-prefix"><i class="bi bi-person"></i></span>
                                <input type="text" name="nombre" class="myn-input myn-input--prefixed" placeholder="Ej: Juan Pérez Morales" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="myn-label">Usuario / Login <span class="text-danger">*</span></label>
                            <div class="myn-input-group">
                                <span class="myn-input-prefix"><i class="bi bi-at"></i></span>
                                <input type="text" name="usuario" class="myn-input myn-input--prefixed" placeholder="ej: jperez" required autocomplete="off">
                            </div>
                            <small class="text-muted mt-1 d-block" style="font-size:.78rem;">Identificador único para iniciar sesión en caja, POS o panel.</small>
                        </div>

                        <div class="mb-4">
                            <label class="myn-label">Contraseña Inicial <span class="text-danger">*</span></label>
                            <div class="myn-input-group">
                                <input type="password" name="password" id="passInput" class="myn-input" style="padding-right:42px;" placeholder="Mínimo 4 caracteres" required autocomplete="new-password">
                                <button class="myn-input-suffix-btn" type="button" onclick="togglePassVisibility('passInput', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="myn-label">Rol del Usuario <span class="text-danger">*</span></label>
                            <div class="row g-3">
                                <div class="col-4">
                                    <label class="role-selector-card">
                                        <input type="radio" name="rol" value="CAJERO" checked>
                                        <div class="role-selector-content">
                                            <i class="bi bi-cash-stack"></i>
                                            <span class="role-title">Cajero</span>
                                            <small class="role-desc">Ventas, cobros y caja</small>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-4">
                                    <label class="role-selector-card">
                                        <input type="radio" name="rol" value="MOZO">
                                        <div class="role-selector-content">
                                            <i class="bi bi-cup-straw"></i>
                                            <span class="role-title">Mozo</span>
                                            <small class="role-desc">Atención de mesas y pedidos</small>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-4">
                                    <label class="role-selector-card">
                                        <input type="radio" name="rol" value="ADMIN">
                                        <div class="role-selector-content">
                                            <i class="bi bi-shield-check"></i>
                                            <span class="role-title">Admin</span>
                                            <small class="role-desc">Control total del sistema</small>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-end gap-2">
                    <a href="<?= BASE_URL ?>/usuarios" class="carta-btn-cancel text-decoration-none">Cancelar</a>
                    <button type="submit" class="btn btn-carta-primary">
                        <i class="bi bi-check-lg me-1"></i> Guardar Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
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

/* Paneles de formulario */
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

/* Selector de Rol */
.role-selector-card { display:block; cursor:pointer; margin:0; }
.role-selector-card input[type="radio"] { display:none; }
.role-selector-content {
    border:1.5px solid var(--myn-border); border-radius:12px; padding:1rem .6rem;
    text-align:center; background:var(--myn-field); transition:all .18s;
}
.role-selector-content i { font-size:1.5rem; display:block; margin-bottom:.35rem; color:var(--myn-muted); }
.role-selector-content .role-title { display:block; font-weight:700; font-size:.88rem; color:var(--myn-ink); }
.role-selector-content .role-desc { font-size:.72rem; color:var(--myn-muted); display:block; margin-top:.2rem; line-height:1.2; }
.role-selector-card input[type="radio"]:checked + .role-selector-content {
    border-color:var(--myn-primary); background:var(--myn-primary-soft);
    box-shadow:0 0 0 2px var(--myn-primary);
}
.role-selector-card input[type="radio"]:checked + .role-selector-content i { color:var(--myn-primary-dark); }
.role-selector-card input[type="radio"]:checked + .role-selector-content .role-title { color:var(--myn-primary-dark); }

.myn-alert { display:flex; align-items:center; gap:10px; padding:.75rem 1rem; border-radius:10px; font-size:.9rem; font-weight:500; }
.myn-alert--danger { background:var(--myn-danger-soft); color:var(--myn-danger); border:1px solid rgba(198,40,40,.2); }
</style>

<script>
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
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
