<?php

/**
 * Valida y normaliza los webhooks emitidos por la API de facturación.
 * El HMAC se calcula sobre el cuerpo crudo; nunca sobre JSON reserializado.
 */
class WebhookFacturacion
{
    private const EVENTOS_PERMITIDOS = [
        'document.sent',
        'document.rejected',
        'document.timeout_sunat',
    ];

    private const ESTADOS_PERMITIDOS = [
        'ACEPTADO', 'RECHAZADO', 'PENDIENTE', 'ENVIADO', 'EN_COLA',
        'PROCESANDO', 'ERROR', 'ANULADO', 'ANULACION_EN_PROCESO',
    ];

    public static function verificarFirma(string $cuerpoCrudo, string $firma, string $apiSecret): bool
    {
        if ($cuerpoCrudo === '' || $firma === '' || $apiSecret === '') {
            return false;
        }

        $esperada = 'sha256=' . hash_hmac('sha256', $cuerpoCrudo, $apiSecret);
        return hash_equals($esperada, $firma);
    }

    /** @return array{evento:string,tipo:string,documento_id:int,estado:string,codigo:?string,mensaje:string,fingerprint:string} */
    public static function interpretar(string $cuerpoCrudo): array
    {
        try {
            $payload = json_decode($cuerpoCrudo, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('El cuerpo del webhook no es JSON válido.');
        }

        if (!is_array($payload) || !is_array($payload['document'] ?? null)) {
            throw new InvalidArgumentException('El webhook no contiene un documento válido.');
        }

        $evento = (string)($payload['event'] ?? '');
        if (!in_array($evento, self::EVENTOS_PERMITIDOS, true)) {
            throw new InvalidArgumentException('El evento recibido no está habilitado.');
        }

        $documento = $payload['document'];
        $tipo = (string)($documento['tipo_documento'] ?? '');
        $documentoId = filter_var($documento['id'] ?? null, FILTER_VALIDATE_INT);
        $estado = strtoupper(trim((string)($documento['sunat_status'] ?? '')));
        $codigo = trim((string)($documento['sunat_code'] ?? ''));
        $mensaje = trim((string)($documento['sunat_description'] ?? ''));

        if (!in_array($tipo, ['01', '03'], true) || !$documentoId || $documentoId < 1) {
            throw new InvalidArgumentException('El documento fiscal no es compatible con este sistema.');
        }
        if (!in_array($estado, self::ESTADOS_PERMITIDOS, true)) {
            throw new InvalidArgumentException('El estado fiscal recibido no es reconocido.');
        }

        // La API no expone un delivery_id estable. Esta clave evita alertas
        // repetidas para el mismo cambio de estado sin guardar el body ni PII.
        $fingerprint = hash('sha256', implode('|', [$evento, $tipo, $documentoId, $estado, $codigo, $mensaje]));

        return [
            'evento' => $evento,
            'tipo' => $tipo,
            'documento_id' => (int)$documentoId,
            'estado' => $estado,
            'codigo' => $codigo !== '' ? substr($codigo, 0, 50) : null,
            'mensaje' => $mensaje !== '' ? mb_substr($mensaje, 0, 1000) : 'Sin detalle proporcionado por SUNAT.',
            'fingerprint' => $fingerprint,
        ];
    }

    public static function tipoApi(string $tipo): string
    {
        return $tipo === '01' ? 'facturas' : 'boletas';
    }
}
