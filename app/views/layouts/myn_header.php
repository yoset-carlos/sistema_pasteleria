<?php
$requestPath = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
$basePath = trim((string)parse_url(BASE_URL, PHP_URL_PATH), '/');
if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
    $requestPath = trim(substr($requestPath, strlen($basePath)), '/');
}
$segments = $requestPath === '' ? [] : explode('/', $requestPath);
$module = $segments[0] ?? 'dashboard';
$submodule = $segments[1] ?? '';
$role = (string)Session::get('user_role');
$userName = (string)Session::get('user_name');
$initials = strtoupper(substr($userName !== '' ? $userName : 'MYN', 0, 2));
$notificacionesPendientes = 0;
$notificacionesUltimoId = 0;
if ($role === 'ADMIN') {
    require_once APP_PATH . '/models/NotificacionFacturacion.php';
    $modeloNotificaciones = new NotificacionFacturacion();
    $notificacionesPendientes = $modeloNotificaciones->contarPendientes();
    $notificacionesUltimoId = $modeloNotificaciones->ultimoId();
}
$pageNames = [
    'dashboard' => 'Inicio', 'pos' => 'Punto de venta', 'mesas' => 'Salón y mesas',
    'caja' => 'Caja y turnos', 'productos' => 'Productos', 'categorias' => 'Categorías',
    'inventario' => 'Inventario', 'insumos' => 'Insumos', 'recetas' => 'Recetas',
    'menu_diario' => 'Menú diario', 'reportes' => $submodule === 'sunat' ? 'Facturación electrónica' : 'Reportes',
    'facturacion' => 'Facturación',
    'perfil' => 'Seguridad de mi cuenta',
    'usuarios' => 'Usuarios', 'papelera' => 'Papelera', 'configuracion' => 'Configuración',
    'notificaciones' => 'Notificaciones SUNAT'
];
$pageTitle = $pageNames[$module] ?? 'MYN SYSTEMS';
$isActive = static fn(string $name, ?string $sub = null): string =>
    $module === $name && ($sub === null || $submodule === $sub) ? ' is-active' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#174675">
    <title><?= htmlspecialchars($pageTitle) ?> · MYN SYSTEMS</title>
    <script src="<?= BASE_URL ?>/assets/js/theme.js?v=<?= filemtime(PUBLIC_PATH . '/assets/js/theme.js') ?>"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/myn.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/myn.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/theme.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/theme.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/ui.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/ui.css') ?>">
    <?php if ($role === 'ADMIN'): ?><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/fiscal-toasts.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/fiscal-toasts.css') ?>"><?php endif; ?>
</head>
<body>
<div class="myn-app" id="mynApp">
    <div class="myn-overlay" data-sidebar-close></div>
    <?php require APP_PATH . '/views/layouts/myn_sidebar.php'; ?>
    <main class="myn-main">
        <header class="myn-topbar">
            <button class="myn-icon-button myn-sidebar-toggle d-none d-lg-inline-grid" type="button" data-sidebar-toggle aria-controls="mynSidebar" aria-label="Contraer menú" title="Contraer menú" aria-expanded="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="3" width="19" height="18" rx="2"/><path d="M7.5 3v18M15 8l-4 4 4 4"/></svg></button>
            <button class="myn-icon-button d-lg-none" type="button" data-sidebar-open aria-controls="mynSidebar" aria-label="Abrir menú" aria-expanded="false"><i class="bi bi-list"></i></button>
            <div class="myn-breadcrumb"><span>MYN</span><i class="bi bi-chevron-right"></i><strong><?= htmlspecialchars($pageTitle) ?></strong></div>
            <div class="myn-topbar-status"><span class="myn-online"><i></i>Sistema activo</span><span class="myn-date"><?= date('d/m/Y') ?></span><button class="myn-icon-button myn-theme-toggle" type="button" data-theme-toggle aria-label="Usar tema claro" title="Usar tema claro"><i class="bi bi-sun" aria-hidden="true"></i></button></div>
        </header>
        <div class="myn-content">
