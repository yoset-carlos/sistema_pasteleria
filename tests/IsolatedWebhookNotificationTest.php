<?php

declare(strict_types=1);

$testDatabase = 'sistemap_security_test_20261028';

require_once __DIR__ . '/../app/config/config.php';
if (DB_NAME !== 'sistemap_security_test_20261028') throw new RuntimeException('Configure la base sintética en .env antes de ejecutar esta prueba.');
require_once APP_PATH . '/core/Database.php';
require_once APP_PATH . '/core/Model.php';
require_once APP_PATH . '/models/NotificacionFacturacion.php';

if (DB_NAME !== $testDatabase) {
    throw new RuntimeException('Esta prueba solo puede usar la base sintética autorizada.');
}

$db = Database::getInstance();
$fingerprint = hash('sha256', 'isolated-webhook-notification-test');
$db->prepare('DELETE FROM notificaciones_facturacion WHERE fingerprint = ?')->execute([$fingerprint]);

try {
    $model = new NotificacionFacturacion();
    $event = [
        'fingerprint' => $fingerprint,
        'evento' => 'document.sent',
        'tipo' => '03',
        'documento_id' => 999999,
        'estado' => 'ACEPTADO',
        'codigo' => '0',
        'mensaje' => 'Resultado sintético de prueba',
    ];

    if (!$model->registrar($event, null)) throw new RuntimeException('No se registró la notificación sintética.');
    if ($model->registrar($event, null)) throw new RuntimeException('No se bloqueó el evento duplicado.');

    $stmt = $db->prepare('SELECT COUNT(*) FROM notificaciones_facturacion WHERE fingerprint = ?');
    $stmt->execute([$fingerprint]);
    if ((int)$stmt->fetchColumn() !== 1) throw new RuntimeException('La idempotencia no conservó una sola fila.');

    echo "IsolatedWebhookNotification: OK\n";
} finally {
    $db->prepare('DELETE FROM notificaciones_facturacion WHERE fingerprint = ?')->execute([$fingerprint]);
}
