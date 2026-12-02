<?php

declare(strict_types=1);

// Prueba HTTP real del receptor, limitada a la base sintética y loopback.
const WEBHOOK_TEST_DB = 'sistemap_security_test_20261028';
require_once dirname(__DIR__) . '/app/config/config.php';
if (DB_NAME !== 'sistemap_security_test_20261028') throw new RuntimeException('Configure la base sintética en .env antes de ejecutar esta prueba.');
if (SUNAT_API_SECRET !== 'webhook-http-synthetic-secret') throw new RuntimeException('Configure el secreto sintético en .env antes de ejecutar esta prueba.');

$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET, DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== WEBHOOK_TEST_DB) {
    throw new RuntimeException('La prueba se negó a usar una base que no es aislada.');
}
if ((int)$pdo->query('SELECT COUNT(*) FROM configuracion')->fetchColumn() !== 0) {
    throw new RuntimeException('La configuración de la base sintética debe estar vacía para esta prueba.');
}

$userId = null;
$ventaId = null;
$server = null;
$externalId = '03_987654321';
$port = 18891;
$url = 'http://127.0.0.1:' . $port . '/index.php?url=webhooks/facturacion';

$request = static function (string $body, string $signature) use ($url): int {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Signature: ' . $signature],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 5,
    ]);
    curl_exec($curl);
    $error = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($error !== '') throw new RuntimeException('Fallo de conexión local: ' . $error);
    return $status;
};

try {
    $pdo->prepare("INSERT INTO usuarios (nombre_completo, usuario, password, rol, estado) VALUES (?, ?, ?, 'ADMIN', 1)")
        ->execute(['Usuario sintético webhook', 'webhook_http_test', password_hash('synthetic-only', PASSWORD_DEFAULT)]);
    $userId = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO ventas (usuario_id, origen, tipo_comprobante, serie, correlativo, total, estado, sunat_external_id, sunat_estado)
                   VALUES (?, 'EXTERNA', 'BOLETA', 'BP01', '00000001', 10.00, 'PAGADA', ?, 'PENDIENTE')")
        ->execute([$userId, $externalId]);
    $ventaId = (int)$pdo->lastInsertId();

    $command = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg(PUBLIC_PATH)
        . ' ' . escapeshellarg(PUBLIC_PATH . '/index.php');
    $server = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, ROOT_PATH);
    if (!is_resource($server)) throw new RuntimeException('No se pudo iniciar el servidor local.');
    foreach ($pipes as $pipe) fclose($pipe);
    usleep(500000);

    $body = json_encode([
        'event' => 'document.sent',
        'document' => ['id' => 987654321, 'tipo_documento' => '03', 'sunat_status' => 'aceptado',
            'sunat_code' => '0', 'sunat_description' => 'Aceptado en prueba sintética'],
        'timestamp' => '2026-10-29T12:00:00-05:00',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $signature = 'sha256=' . hash_hmac('sha256', $body, 'webhook-http-synthetic-secret');
    if ($request($body, $signature) !== 204) throw new RuntimeException('El webhook firmado no respondió 204.');
    if ($request($body, $signature) !== 204) throw new RuntimeException('El webhook duplicado no respondió 204.');
    if ($request($body, 'sha256=' . str_repeat('0', 64)) !== 401) throw new RuntimeException('La firma inválida no fue rechazada.');

    $stmt = $pdo->prepare('SELECT sunat_estado FROM ventas WHERE id = ?');
    $stmt->execute([$ventaId]);
    if ($stmt->fetchColumn() !== 'ACEPTADO') throw new RuntimeException('La venta sintética no quedó aceptada.');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notificaciones_facturacion WHERE venta_id = ?');
    $stmt->execute([$ventaId]);
    if ((int)$stmt->fetchColumn() !== 1) throw new RuntimeException('El evento duplicado creó más de una alerta.');
    echo "IsolatedWebhookHttp: OK (204, 204, 401; venta aceptada; una alerta)\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($ventaId !== null) {
        $pdo->prepare('DELETE FROM notificaciones_facturacion WHERE venta_id = ?')->execute([$ventaId]);
        $pdo->prepare('DELETE FROM ventas WHERE id = ?')->execute([$ventaId]);
    }
    if ($userId !== null) $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$userId]);
}
