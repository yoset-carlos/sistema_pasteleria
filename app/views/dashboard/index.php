<?php
require APP_PATH . '/views/dashboard/myn_index.php';
return;
?>
<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<?php if(($_GET['error'] ?? '') === 'acceso_denegado'): ?>
    <div class="container-fluid mt-3" style="position: relative; z-index: 2;">
        <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-shield-exclamation me-2" aria-hidden="true"></i>
            <strong>Tu sesión continúa activa.</strong> Esta opción requiere permisos de administrador.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar aviso"></button>
        </div>
    </div>
<?php endif; ?>

<!-- Fondo Hero Pro con URL Absoluta -->
<style>
    /* Forzar transparencia para ver el fondo */
    html, body {
        background-color: transparent !important;
        background-image: none !important;
    }
    
    body::before {
        content: "";
        position: fixed;
        top: -5%;
        left: -5%;
        width: 110vw;
        height: 110vh;
        background: url('<?= BASE_URL ?>/assets/img/bakery-premium-bg.png') no-repeat center center;
        background-size: cover;
        z-index: -10;
        filter: brightness(0.65);
        animation: professionalFlow 80s cubic-bezier(0.445, 0.05, 0.55, 0.95) infinite alternate;
    }

    @keyframes professionalFlow {
        0% { transform: scale(1) translate(0, 0); }
        50% { transform: scale(1.07) translate(-0.5%, -0.5%); }
        100% { transform: scale(1.12) translate(-1%, -1%); }
    }
    
    .hero-overlay-fix {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: linear-gradient(to bottom, rgba(0,0,0,0.3), transparent, rgba(0,0,0,0.5));
        z-index: -9;
        pointer-events: none;
    }
    
    .glass-texture-fix {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: url('data:image/svg+xml,<svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg"><filter id="noiseFilter"><feTurbulence type="fractalNoise" baseFrequency="0.65" numOctaves="3" stitchTiles="stitch"/></filter><rect width="100%" height="100%" filter="url(%23noiseFilter)"/></svg>');
        opacity: 0.04;
        z-index: -8;
        pointer-events: none;
    }
</style>

<div class="hero-overlay-fix"></div>
<div class="glass-texture-fix"></div>

<div class="container-fluid mt-4 animate-view-entry" style="position: relative; z-index: 1;">
    <div class="row mb-5 py-4 rounded-4" style="background: rgba(0,0,0,0.25); backdrop-filter: blur(5px); border: 1px solid rgba(255,255,255,0.1);">
        <div class="col-md-12 text-center text-white">
            <h2 class="display-3 fw-bold mb-0" style="text-shadow: 0 4px 15px rgba(0,0,0,0.5); font-family: 'Playfair Display'; color: #ffffff !important;">
                ¡Bienvenido, <?= htmlspecialchars($user) ?>! 🧁
            </h2>
            <p class="fs-4 mt-2" style="font-family: 'Quicksand'; letter-spacing: 2px; text-shadow: 0 2px 10px rgba(0,0,0,0.5); font-weight: 600; color: #f8f9fa !important;">PANEL DE CONTROL - <?= ucfirst(strtolower(Session::get('user_role'))) ?></p>
        </div>
    </div>
    
    <div class="row justify-content-center g-4 px-4">
        <!-- Acceso Rápido a POS -->
        <div class="col-md-4">
            <div class="dashboard-card h-100 text-center p-5 position-relative" onclick="location.href='<?= BASE_URL ?>/pos'">
                <div class="circle-deco top-right"></div>
                <div class="circle-deco bottom-left"></div>
                
                <div class="icon-wrapper mb-4 text-primary">
                    <i class="bi bi-shop-window display-1"></i>
                </div>
                <h3 class="fw-bold text-dark mb-3">Punto de Venta</h3>
                <p class="text-muted mb-4">Ventas rápidas, pedidos y take-away.</p>
                <button class="btn btn-primary rounded-pill px-5 py-3 fs-5 shadow-sm">abrir POS</button>
            </div>
        </div>

        <!-- Acceso a Mesas -->
        <div class="col-md-4">
            <div class="dashboard-card h-100 text-center p-5 position-relative" onclick="location.href='<?= BASE_URL ?>/mesas'">
                <div class="circle-deco top-left bg-success opacity-25"></div>
                
                <div class="icon-wrapper mb-4 text-success">
                    <i class="bi bi-grid-3x3-gap-fill display-1"></i>
                </div>
                <h3 class="fw-bold text-dark mb-3">Salón y Mesas</h3>
                <p class="text-muted mb-4">Mapa de mesas, pedidos y atención.</p>
                <button class="btn btn-success rounded-pill px-5 py-3 fs-5 shadow-sm">Ver Salón</button>
            </div>
        </div>

        <!-- Acceso a Caja -->
        <?php if(Session::get('user_role') !== 'MOZO'): ?>
        <div class="col-md-4">
            <div class="dashboard-card h-100 text-center p-5 position-relative" onclick="location.href='<?= BASE_URL ?>/caja'">
                <div class="circle-deco bottom-right bg-warning opacity-25"></div>
                <div class="icon-wrapper mb-4 text-warning">
                    <i class="bi bi-cash-coin display-1"></i>
                </div>
                <h3 class="fw-bold text-dark mb-3">Caja y Turnos</h3>
                <p class="text-muted mb-4">Apertura, cierre y control de dinero.</p>
                <button class="btn btn-warning text-white rounded-pill px-5 py-3 fs-5 shadow-sm">Gestionar</button>
            </div>
        </div>
        <?php endif; ?>

        </div>
    </div>
</div>



<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
