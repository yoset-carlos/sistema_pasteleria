<?php

require_once __DIR__ . '/../app/core/WebhookFacturacion.php';

function webhookAssert(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

$body = json_encode([
    'event' => 'document.sent',
    'document' => [
        'id' => 42,
        'tipo_documento' => '03',
        'sunat_status' => 'aceptado',
        'sunat_code' => '0',
        'sunat_description' => 'Documento aceptado',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$secret = 'prueba-webhook-sintetica';
$signature = 'sha256=' . hash_hmac('sha256', $body, $secret);

webhookAssert(WebhookFacturacion::verificarFirma($body, $signature, $secret), 'La firma válida fue rechazada.');
webhookAssert(!WebhookFacturacion::verificarFirma($body, $signature . 'x', $secret), 'La firma alterada fue aceptada.');

$event = WebhookFacturacion::interpretar($body);
webhookAssert($event['tipo'] === '03' && $event['documento_id'] === 42, 'No se interpretó el documento.');
webhookAssert($event['estado'] === 'ACEPTADO', 'No se normalizó el estado.');
webhookAssert(WebhookFacturacion::tipoApi($event['tipo']) === 'boletas', 'No se resolvió el recurso de API.');

try {
    WebhookFacturacion::interpretar('{"event":"document.status_updated","document":{"id":1,"tipo_documento":"03","sunat_status":"aceptado"}}');
    throw new RuntimeException('Se aceptó un evento fuera del alcance inicial.');
} catch (InvalidArgumentException $expected) {
}

echo "WebhookFacturacion: OK\n";
