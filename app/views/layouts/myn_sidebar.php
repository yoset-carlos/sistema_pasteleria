<?php
require_once APP_PATH . '/core/Auth.php';
$role = $role ?? (string)Session::get('user_role');
$userName = $userName ?? (string)Session::get('user_name');
$initials = $initials ?? strtoupper(substr($userName !== '' ? $userName : 'MYN', 0, 2));
$module = $module ?? 'dashboard';
$submodule = $submodule ?? '';
$isActive = $isActive ?? static fn(string $name, ?string $sub = null): string =>
    $module === $name && ($sub === null || $submodule === $sub) ? ' is-active' : '';
?>
<aside class="myn-sidebar" id="mynSidebar" aria-label="Navegación principal">
    <div class="myn-brand">
        <a href="<?= BASE_URL ?>/dashboard" class="myn-brand-link" aria-label="Ir al inicio">
            <span class="myn-brand-mark myn-brand-mark--logo"><img src="<?= BASE_URL ?>/assets/img/logos/sidebar_mark.png" alt="" aria-hidden="true" width="55" height="36"></span>
            <span class="myn-brand-copy"><strong>MYN Systems</strong></span>
        </a>
        <button class="myn-icon-button d-lg-none" type="button" data-sidebar-close aria-controls="mynSidebar" aria-label="Cerrar menú"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        <small class="myn-brand-subtitle">Gestión empresarial</small>
    </div>
    <nav class="myn-nav" aria-label="Secciones">
        <div class="myn-nav-group">
            <span class="myn-nav-label">Operación</span>
            <a class="myn-nav-link<?= $isActive('dashboard') ?>" href="<?= BASE_URL ?>/dashboard" aria-label="Inicio"><i class="bi bi-grid-1x2" aria-hidden="true"></i><span>Inicio</span></a>
            <a class="myn-nav-link<?= $isActive('pos') ?>" href="<?= BASE_URL ?>/pos" aria-label="Punto de venta"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i><span>Punto de venta</span></a>
            <a class="myn-nav-link<?= $isActive('mesas') ?>" href="<?= BASE_URL ?>/mesas" aria-label="Salón y mesas"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><span>Salón y mesas</span></a>
            <?php if (Auth::hasModuleAccess('caja.acceso')): ?><a class="myn-nav-link<?= $isActive('caja') ?>" href="<?= BASE_URL ?>/caja" aria-label="Caja y turnos"><i class="bi bi-cash-stack" aria-hidden="true"></i><span>Caja y turnos</span></a><?php endif; ?>
            <?php if (Auth::hasPermission('facturacion.emitir_externa')): ?><a class="myn-nav-link myn-nav-link--billing<?= $isActive('facturacion', 'emitir') ?>" href="<?= BASE_URL ?>/facturacion/emitir" aria-label="Emitir fuera de caja"><i class="bi bi-file-earmark-plus" aria-hidden="true"></i><span>Emitir fuera de caja</span></a><?php endif; ?>
        </div>
        <?php if ($role !== 'MOZO'): ?>
        <div class="myn-nav-group">
            <span class="myn-nav-label">Gestión</span>
            <a class="myn-nav-link<?= $isActive('productos') ?>" href="<?= BASE_URL ?>/productos" aria-label="Productos y stock"><i class="bi bi-box-seam" aria-hidden="true"></i><span>Productos y stock</span></a>
            <?php if (Auth::hasModuleAccess('reportes.acceso')): ?><a class="myn-nav-link<?= $isActive('reportes', '') ?>" href="<?= BASE_URL ?>/reportes" aria-label="Reportes"><i class="bi bi-bar-chart" aria-hidden="true"></i><span>Reportes</span></a><?php endif; ?>
            <?php if (Auth::hasPermission('facturacion.emitir_externa') || Auth::hasPermission('facturacion.anular')): ?><a class="myn-nav-link<?= $module === 'facturacion' && $submodule !== 'emitir' ? ' is-active' : '' ?>" href="<?= BASE_URL ?>/facturacion" aria-label="Facturación"><i class="bi bi-cloud-check" aria-hidden="true"></i><span>Facturación</span></a><?php endif; ?>
            <?php if ($role === 'ADMIN'): ?><a class="myn-nav-link<?= $isActive('notificaciones') ?>" href="<?= BASE_URL ?>/notificaciones" aria-label="Notificaciones SUNAT"><i class="bi bi-bell" aria-hidden="true"></i><span>Notificaciones</span><?php if (($notificacionesPendientes ?? 0) > 0): ?><small class="myn-nav-count" aria-label="<?= (int)$notificacionesPendientes ?> sin leer"><?= (int)$notificacionesPendientes ?></small><?php endif; ?></a><?php endif; ?>
        </div>
        <div class="myn-nav-group">
            <span class="myn-nav-label">Administración</span>
            <?php if ($role === 'ADMIN'): ?><a class="myn-nav-link<?= $isActive('usuarios') ?>" href="<?= BASE_URL ?>/usuarios" aria-label="Usuarios"><i class="bi bi-people" aria-hidden="true"></i><span>Usuarios</span></a><?php endif; ?>
            <a class="myn-nav-link<?= $isActive('categorias') ?>" href="<?= BASE_URL ?>/categorias" aria-label="Categorías"><i class="bi bi-tags" aria-hidden="true"></i><span>Categorías</span></a>
            <?php if (Auth::hasRole(['ADMIN', 'CAJERO'])): ?><a class="myn-nav-link<?= $isActive('menu_diario') ?>" href="<?= BASE_URL ?>/menu_diario" aria-label="Menú diario"><i class="bi bi-calendar-check" aria-hidden="true"></i><span>Menú diario</span></a><?php endif; ?>
            <?php if ($role === 'ADMIN'): ?><a class="myn-nav-link<?= $isActive('configuracion') ?>" href="<?= BASE_URL ?>/configuracion" aria-label="Configuración"><i class="bi bi-sliders" aria-hidden="true"></i><span>Configuración</span></a><?php endif; ?>
        </div>
        <?php endif; ?>
    </nav>
    <div class="myn-user">
        <span class="myn-avatar" aria-hidden="true"><?= htmlspecialchars($initials) ?></span>
        <span class="myn-user-copy"><strong><?= htmlspecialchars($userName) ?></strong><small><?= htmlspecialchars(ucfirst(strtolower($role))) ?></small></span>
        <a class="myn-icon-button" href="<?= BASE_URL ?>/perfil" title="Seguridad de mi cuenta" aria-label="Seguridad de mi cuenta"><i class="bi bi-shield-lock" aria-hidden="true"></i></a>
        <a class="myn-icon-button" href="<?= BASE_URL ?>/auth/logout" title="Cerrar sesión" aria-label="Cerrar sesión"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></a>
    </div>
</aside>
