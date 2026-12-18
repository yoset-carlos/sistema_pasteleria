<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4 mb-5">

    <!-- Cabecera / Breadcrumb -->
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= BASE_URL ?>/usuarios" class="carta-back-btn">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0" style="font-size:1.5rem; letter-spacing:-.03em;">Cambiar Contraseña</h2>
            <small class="text-muted">Establece una nueva clave de acceso para el usuario</small>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="myn-form-panel mb-4">
                <div class="myn-form-panel-title">
                    <i class="bi bi-shield-lock"></i> Credenciales de Acceso
                </div>
                <div class="myn-form-panel-body">
                    <!-- User Preview -->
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

                    <form action="<?= BASE_URL ?>/usuarios/reset_password/<?= $usuario->id ?>" method="POST">
                        <?= Csrf::input() ?>

                        <div class="mb-4">
                            <label class="myn-label">Nueva Contraseña <span class="text-danger">*</span></label>
                            <div class="myn-input-group">
                                <input type="password" name="password" id="passResetSingle" class="myn-input" style="padding-right:42px;" placeholder="Ingresa la nueva clave" required autofocus autocomplete="new-password">
                                <button class="myn-input-suffix-btn" type="button" onclick="togglePassVisibility('passResetSingle', this)">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <small class="text-muted mt-1 d-block" style="font-size:.78rem;">
                                <i class="bi bi-info-circle me-1"></i>El cambio tendrá efecto inmediato. El usuario podrá iniciar sesión con esta nueva contraseña.
                            </small>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <a href="<?= BASE_URL ?>/usuarios" class="carta-btn-cancel text-decoration-none">Cancelar</a>
                            <button type="submit" class="btn btn-carta-primary">
                                <i class="bi bi-check-lg me-1"></i> Actualizar Contraseña
                            </button>
                        </div>
                    </form>
                </div>
            </div>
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
.myn-input-group { position:relative; }
.myn-input-suffix-btn {
    position:absolute; right:10px; top:50%; transform:translateY(-50%);
    background:transparent; border:none; color:var(--myn-muted);
    font-size:1.1rem; padding:4px 6px; cursor:pointer; border-radius:6px;
    display:grid; place-items:center; transition:color .15s;
}
.myn-input-suffix-btn:hover { color:var(--myn-primary); }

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
