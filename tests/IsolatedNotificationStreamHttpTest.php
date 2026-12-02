<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/config.php';
if (DB_NAME !== 'sistemap_security_test_20261028') throw new RuntimeException('Configure la base sintética en .env antes de ejecutar esta prueba.');
require_once APP_PATH . '/core/Database.php';

$db = Database::getInstance();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'sistemap_security_test_20261028') {
    throw new RuntimeException('La prueba se negó a usar una base que no es aislada.');
}

$userId = null;
$notificationId = null;
$server = null;
$sessionId = 'notifstream' . bin2hex(random_bytes(8));
try {
    $cursor = (int)$db->query('SELECT COALESCE(MAX(id), 0) FROM notificaciones_facturacion')->fetchColumn();
    $db->prepare("INSERT INTO usuarios (nombre_completo, usuario, password, rol, estado) VALUES (?, ?, ?, 'ADMIN', 1)")
        ->execute(['Administrador sintético', 'notification_stream_test', password_hash('synthetic-only', PASSWORD_DEFAULT)]);
    $userId = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO notificaciones_facturacion
        (fingerprint, evento, tipo_documento, documento_externo_id, sunat_estado, mensaje)
        VALUES (?, 'document.sent', '03', 987654324, 'ACEPTADO', 'Prueba sintética')")
        ->execute([hash('sha256', $sessionId)]);
    $notificationId = (int)$db->lastInsertId();

    session_id($sessionId);
    session_start();
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = 'ADMIN';
    $_SESSION['user_name'] = 'Administrador sintético';
    session_write_close();

    $port = 18892;
    $command = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg(PUBLIC_PATH)
        . ' ' . escapeshellarg(PUBLIC_PATH . '/index.php');
    $server = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, ROOT_PATH);
    if (!is_resource($server)) throw new RuntimeException('No se pudo iniciar el servidor local.');
    foreach ($pipes as $pipe) fclose($pipe);
    usleep(500000);

    $curl = curl_init('http://127.0.0.1:' . $port . '/index.php?url=notificaciones/eventos&desde=' . $cursor);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Cookie: ' . session_name() . '=' . $sessionId, 'Accept: text/event-stream'],
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 5,
    ]);
    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $type = (string)curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
    $error = curl_error($curl);
    curl_close($curl);
    if ($error !== '' || $status !== 200 || !str_contains($type, 'text/event-stream')
        || !is_string($body) || !str_contains($body, 'event: notificaciones')
        || !str_contains($body, '"estado":"ACEPTADO"')
        || !str_contains($body, '"id":' . $notificationId)) {
        throw new RuntimeException('El flujo local no entregó el evento sintético de aceptación.');
    }
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($notificationId !== null) $db->prepare('DELETE FROM notificaciones_facturacion WHERE id = ?')->execute([$notificationId]);
    if ($userId !== null) $db->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$userId]);
    if (session_status() === PHP_SESSION_NONE) {
        session_id($sessionId);
        session_start();
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}
echo "IsolatedNotificationStreamHttp: OK (evento SSE de boleta aceptada)\n";
