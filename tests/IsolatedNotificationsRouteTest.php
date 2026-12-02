<?php

declare(strict_types=1);

$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/sistemap/public/index.php';
$_SERVER['REQUEST_URI'] = '/sistemap/public/notificaciones';
$_GET['url'] = 'notificaciones';

require_once dirname(__DIR__) . '/app/config/config.php';
if (DB_NAME !== 'sistemap_security_test_20261028') throw new RuntimeException('Configure la base sintética en .env antes de ejecutar esta prueba.');
require_once APP_PATH . '/core/Database.php';

$db = Database::getInstance();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'sistemap_security_test_20261028') {
    throw new RuntimeException('La prueba se negó a usar una base que no es aislada.');
}

$userId = null;
try {
    $db->prepare("INSERT INTO usuarios (nombre_completo, usuario, password, rol, estado) VALUES (?, ?, ?, 'ADMIN', 1)")
        ->execute(['Administrador sintético', 'notifications_route_test', password_hash('synthetic-only', PASSWORD_DEFAULT)]);
    $userId = (int)$db->lastInsertId();

    session_id('notifroute' . bin2hex(random_bytes(8)));
    session_start();
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = 'ADMIN';
    $_SESSION['user_name'] = 'Administrador sintético';

    ob_start();
    require PUBLIC_PATH . '/index.php';
    $html = ob_get_clean();
    if (!str_contains($html, 'Notificaciones SUNAT') || !str_contains($html, 'fiscalToastRegion')) {
        throw new RuntimeException('La ruta real no pudo mostrar la página de notificaciones.');
    }
    echo "IsolatedNotificationsRoute: OK (ruta completa y clases cargadas)\n";
} finally {
    if (ob_get_level() > 0) ob_end_clean();
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
    if ($userId !== null) $db->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$userId]);
}
