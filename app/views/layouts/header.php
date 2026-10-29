<?php
require APP_PATH . '/views/layouts/myn_header.php';
return;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sweet POS - Sistema de Pastelería</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Quicksand:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="bg-light">
    
<!-- Navbar Glass Pro -->
<nav class="navbar navbar-expand-lg sticky-top mt-3 mx-lg-4 mx-2 glass-card border-0" style="z-index: 1000; padding: 0.6rem 1.2rem;">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="<?= BASE_URL ?>/dashboard" style="font-family: 'Playfair Display'; color: var(--luxury-dark); font-size: 1.6rem; letter-spacing: -0.5px;">
        <img src="https://cdn-icons-png.flaticon.com/512/1869/1869042.png" alt="Sweet POS Logo" class="me-2 shadow-sm rounded-circle bg-white p-1" style="width: 45px; height: 45px; border: 2px solid var(--bakery-pink);">
        <span class="d-none d-sm-inline">Sweet <span style="color: var(--bakery-pink); text-shadow: 1px 1px 0px rgba(0,0,0,0.02);">POS</span></span>
    </a>
    
    <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <i class="bi bi-list fs-2 text-pink"></i>
    </button>
    
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
        <li class="nav-item">
            <a class="nav-link px-3 py-2 rounded-pill d-flex align-items-center gap-2" href="<?= BASE_URL ?>/pos">
                <i class="bi bi-shop fs-5"></i> <span>Vender</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link px-3 py-2 rounded-pill d-flex align-items-center gap-2" href="<?= BASE_URL ?>/mesas">
                <i class="bi bi-grid-3x3-gap fs-5"></i> <span>Mesas</span>
            </a>
        </li>
    <?php if(Session::get('user_role') !== 'MOZO'): ?>
        <li class="nav-item">
            <a class="nav-link px-3 py-2 rounded-pill d-flex align-items-center gap-2" href="<?= BASE_URL ?>/productos">
                <i class="bi bi-box-seam fs-5"></i> <span>Productos</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link px-3 py-2 rounded-pill d-flex align-items-center gap-2" href="<?= BASE_URL ?>/inventario">
                <i class="bi bi-boxes fs-5"></i> <span>Inventario</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link px-3 py-2 rounded-pill d-flex align-items-center gap-2" href="<?= BASE_URL ?>/reportes">
                <i class="bi bi-bar-chart fs-5"></i> <span>Reportes</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link px-3 py-2 rounded-pill d-flex align-items-center gap-2" href="<?= BASE_URL ?>/facturacion">
                <i class="bi bi-cloud-arrow-up fs-5 text-primary"></i> <span>Facturación SUNAT</span>
            </a>
        </li>
    <?php endif; ?>

        <?php if(Session::get('user_role') !== 'MOZO'): ?>
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle px-3 py-2 rounded-pill d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
                <i class="bi bi-gear-fill fs-5"></i> <span>Ajustes</span>
            </a>
            <ul class="dropdown-menu glass-card border-0 shadow-xl mt-2 animate slideIn">
                <?php if(Session::get('user_role') === 'ADMIN'): ?>
                    <li><a class="dropdown-item py-2 px-4 rounded-3 mb-1" href="<?= BASE_URL ?>/usuarios"><i class="bi bi-people-fill me-2"></i> Usuarios</a></li>
                <?php endif; ?>
                
                <li><a class="dropdown-item py-2 px-4 rounded-3 mb-1" href="<?= BASE_URL ?>/categorias"><i class="bi bi-tags-fill me-2"></i> Categorías</a></li>
                <li><a class="dropdown-item py-2 px-4 rounded-3 mb-1" href="<?= BASE_URL ?>/menu_diario"><i class="bi bi-calendar-check me-2"></i> Configurar Menú</a></li>
                <li><a class="dropdown-item py-2 px-4 rounded-3 mb-1" href="<?= BASE_URL ?>/papelera"><i class="bi bi-trash3 me-2"></i> Papelera</a></li>
                
                <?php if(Session::get('user_role') === 'ADMIN'): ?>
                    <li><hr class="dropdown-divider opacity-25"></li>
                    <li><a class="dropdown-item py-2 px-4 rounded-3 mb-1" href="<?= BASE_URL ?>/configuracion"><i class="bi bi-sliders me-2"></i> Configuración</a></li>
                    <li><a class="dropdown-item py-2 px-4 rounded-3" href="<?= BASE_URL ?>/configuracion/api"><i class="bi bi-cloud-fill me-2"></i> Configuración API</a></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>
      </ul>
      
      <div class="user-profile ms-lg-3">
          <div class="d-flex align-items-center gap-2 bg-white bg-opacity-50 p-1 pe-3 rounded-pill shadow-sm border border-white">
            <div class="user-avatar bg-pink rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 38px; height: 38px;">
                <i class="bi bi-person-fill text-white fs-5"></i>
            </div>
            <div class="d-flex flex-column" style="line-height: 1;">
                <span style="font-size: 0.65rem; color: #888; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Panel <?= ucfirst(strtolower(Session::get('user_role'))) ?></span>
                <span class="fw-bold" style="color: var(--luxury-dark); font-size: 0.95rem;"><?= Session::get('user_name') ?></span>
            </div>
            <a href="<?= BASE_URL ?>/auth/logout" class="ms-2 text-danger opacity-75 hover-scale" title="Cerrar Sesión">
                <i class="bi bi-power fs-5"></i>
            </a>
          </div>
      </div>
    </div>
  </div>
</nav>

<style>
    .text-pink { color: var(--bakery-pink); }
    .bg-pink { background-color: var(--bakery-pink); }
    
    .nav-link {
        color: var(--bakery-coffee) !important;
        font-weight: 600;
        font-family: 'Quicksand';
        transition: all 0.3s cubic-bezier(0.23, 1, 0.32, 1);
        font-size: 0.95rem;
    }
    
    .nav-link:hover {
        background: rgba(255, 133, 161, 0.1);
        color: var(--bakery-pink) !important;
        transform: translateY(-2px);
    }
    
    .nav-link.active {
        background: var(--bakery-pink) !important;
        color: white !important;
        box-shadow: 0 8px 20px rgba(255, 133, 161, 0.3);
    }

    .dropdown-item {
        font-family: 'Quicksand';
        font-weight: 600;
        color: var(--bakery-coffee);
        transition: all 0.2s;
    }

    .dropdown-item:hover {
        background-color: var(--bakery-pink);
        color: white;
        transform: translateX(5px);
    }

    .hover-scale:hover {
        transform: scale(1.2);
        opacity: 1 !important;
    }

    .animate {
        animation-duration: 0.3s;
        animation-fill-mode: both;
    }

    @keyframes slideIn {
        from { transform: translateY(10px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
</style>

