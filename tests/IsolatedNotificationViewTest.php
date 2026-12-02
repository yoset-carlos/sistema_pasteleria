<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/config.php';
if (DB_NAME !== 'sistemap_security_test_20261028') throw new RuntimeException('Configure la base sintética en .env antes de ejecutar esta prueba.');
require_once APP_PATH . '/core/Database.php';
require_once APP_PATH . '/core/Model.php';
require_once APP_PATH . '/core/Session.php';
require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/NotificacionFacturacion.php';

$db = Database::getInstance();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'sistemap_security_test_20261028') {
    throw new RuntimeException('La prueba se negó a usar una base que no es aislada.');
}

$userId = null;
$ventaId = null;
try {
    $db->prepare("INSERT INTO usuarios (nombre_completo, usuario, password, rol, estado) VALUES (?, ?, ?, 'ADMIN', 1)")
        ->execute(['Administrador sintético', 'webhook_view_test', password_hash('synthetic-only', PASSWORD_DEFAULT)]);
    $userId = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO ventas (usuario_id, origen, tipo_comprobante, serie, correlativo, total, estado, sunat_external_id, sunat_estado)
                  VALUES (?, 'EXTERNA', 'BOLETA', 'BP01', '00000001', 10.00, 'PAGADA', '03_987654322', 'PENDIENTE')")
        ->execute([$userId]);
    $ventaId = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO notificaciones_facturacion (fingerprint, venta_id, evento, tipo_documento, documento_externo_id, sunat_estado, sunat_codigo, mensaje)
                  VALUES (?, ?, 'document.timeout_sunat', '03', 987654322, 'PENDIENTE', 'SUNAT_TIMEOUT', 'Prueba sintética de timeout')")
        ->execute([hash('sha256', 'webhook-view-timeout-test'), $ventaId]);

    $_SERVER['REQUEST_URI'] = '/notificaciones';
    $_SERVER['HTTP_HOST'] = 'localhost';
    Session::init();
    Session::set('user_id', $userId);
    Session::set('user_role', 'ADMIN');
    Session::set('user_name', 'Administrador sintético');
    $notificaciones = (new NotificacionFacturacion())->listar();
    ob_start();
    require APP_PATH . '/views/notificaciones/index.php';
    $html = ob_get_clean();
    $previewPath = getenv('NOTIFICATION_PREVIEW_PATH');
    if (is_string($previewPath) && $previewPath !== '') {
        $styles = '<style>' . file_get_contents(PUBLIC_PATH . '/assets/css/myn.css')
            . file_get_contents(PUBLIC_PATH . '/assets/css/theme.css')
            . file_get_contents(PUBLIC_PATH . '/assets/css/notificaciones.css') . '</style>';
        $html = str_replace('</head>', $styles . '</head>', $html);
        file_put_contents($previewPath, $html);
    }
    if (!str_contains($html, 'Notificaciones SUNAT') || !str_contains($html, 'Prueba sintética de timeout')
        || !str_contains($html, 'data-timeout="1"') || !str_contains($html, 'nf-resend')
        || !str_contains($html, 'myn-nav-count')
        || !str_contains($html, 'id="notificacion-')
        || !str_contains($html, 'id="fiscalToastRegion"')) {
        throw new RuntimeException('La interfaz no mostró la notificación o la acción de reenvío manual.');
    }
    echo "IsolatedNotificationView: OK (alerta, contador y acción timeout)\n";
} finally {
    if ($ventaId !== null) {
        $db->prepare('DELETE FROM notificaciones_facturacion WHERE venta_id = ?')->execute([$ventaId]);
        $db->prepare('DELETE FROM ventas WHERE id = ?')->execute([$ventaId]);
    }
    if ($userId !== null) $db->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$userId]);
}
