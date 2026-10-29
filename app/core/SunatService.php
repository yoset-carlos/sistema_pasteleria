<?php
// app/core/SunatService.php

class SunatService {
    private $apiUrl;
    private $apiKey;
    private $apiSecret;

    public function __construct() {
        $url = null;
        $key = null;
        $secret = null;
        
        try {
            if (class_exists('Database')) {
                $db = Database::getInstance();
                $stmt = $db->query("SELECT sunat_api_url, sunat_api_key, sunat_api_secret FROM configuracion LIMIT 1");
                $config = $stmt->fetch();
                if ($config) {
                    $url = $config->sunat_api_url ?? null;
                    $key = $config->sunat_api_key ?? null;
                    $secret = $config->sunat_api_secret ?? null;
                }
            }
        } catch (\Exception $e) {
            // Fallback to constants
        }
        
        $url = $url ?: (defined('SUNAT_API_URL') ? SUNAT_API_URL : 'https://apisunatv2.kodevo.es/api/v1');
        $key = $key ?: (defined('SUNAT_API_KEY') ? SUNAT_API_KEY : '');
        $secret = $secret ?: (defined('SUNAT_API_SECRET') ? SUNAT_API_SECRET : '');

        $this->apiUrl   = rtrim($url, '/');
        $this->apiKey    = $key;
        $this->apiSecret = $secret;
    }

    // ─── Cabeceras de autenticación ──────────────────────────────────────────
    private function authHeaders() {
        return [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-Api-Key: '    . $this->apiKey,
            'X-Api-Secret: ' . $this->apiSecret,
        ];
    }

    /**
     * Comprueba la firma del webhook entrante sin exponer el secreto al
     * controlador. La firma siempre cubre el cuerpo crudo recibido.
     */
    public function verificarFirmaWebhook(string $cuerpoCrudo, string $firma): bool {
        if ($cuerpoCrudo === '' || $firma === '' || $this->apiSecret === '') {
            return false;
        }
        $esperada = 'sha256=' . hash_hmac('sha256', $cuerpoCrudo, $this->apiSecret);
        return hash_equals($esperada, $firma);
    }

    // ─── Emitir comprobante (Factura o Boleta) ───────────────────────────────
    /**
     * @param array  $ventaData  Datos formateados para la API
     * @param string $tipo       '01' (Factura) | '03' (Boleta)
     * @return array
     */
    public function enviarComprobante(array $ventaData, string $tipo = '03', ?string $idempotencyKey = null): array {
        $endpoint = ($tipo === '01') ? '/facturas' : '/boletas';

        $headers = $idempotencyKey === null ? [] : ['Idempotency-Key: ' . $idempotencyKey];
        $response = $this->makeRequest('POST', $endpoint, $ventaData, $headers);

        if (!empty($response['success'])) {
            $docId = $response['data']['id'] ?? null;
            if ($docId) {
                $estado = strtolower((string)($response['data']['sunat']['estado']
                    ?? $response['data']['sunat_status']
                    ?? $response['data']['estado_sunat']
                    ?? 'pendiente'));

                $response['sunat_external_id'] = $docId;
                $response['doc_creado']        = true;
                $response['sunat_estado']      = strtoupper($estado);
                $response['sunat_aceptado']    = $estado === 'aceptado';
                $response['message']           = $response['message']
                    ?: ($response['data']['sunat']['estado'] ?? $estado);
            }
        }

        return $response;
    }

    // ─── Listar comprobantes desde la API ────────────────────────────────────
    /**
     * @param array $filtros  ['estado' => '', 'buscar' => '', 'page' => 1]
     * @return array          ['success' => bool, 'docs' => [...], 'error' => '']
     */
    public function listarFacturas(array $filtros = []): array {
        return $this->listarDocumentos('/facturas', $filtros);
    }

    public function listarBoletas(array $filtros = []): array {
        return $this->listarDocumentos('/boletas', $filtros);
    }

    /**
     * Reencola un comprobante rechazado para enviarlo nuevamente a SUNAT.
     * La API externa mantiene la validación definitiva del estado del documento.
     */
    public function reenviarDocumento(string $tipo, int $id): array {
        if (!in_array($tipo, ['facturas', 'boletas'], true) || $id < 1) {
            return [
                'success' => false,
                'message' => 'Tipo de comprobante o identificador inválido.',
                'http_code' => 400,
            ];
        }

        return $this->makeRequest('POST', "/{$tipo}/{$id}/reenviar");
    }

    /**
     * Solicita la anulación fiscal usando el procedimiento que corresponde al
     * tipo de comprobante. Las facturas usan comunicación de baja y las
     * boletas un resumen diario en modo anulación.
     */
    public function anularDocumento(string $tipo, array $documento, string $motivo): array {
        $id = (int)($documento['id'] ?? 0);
        $fecha = substr((string)($documento['fecha_emision'] ?? ''), 0, 10);
        $serie = strtoupper(trim((string)($documento['serie'] ?? '')));
        $correlativo = trim((string)($documento['correlativo'] ?? ''));
        if (($serie === '' || $correlativo === '') && !empty($documento['numero_completo'])) {
            $partesNumero = explode('-', (string)$documento['numero_completo'], 2);
            $serie = $serie !== '' ? $serie : strtoupper(trim($partesNumero[0] ?? ''));
            $correlativo = $correlativo !== '' ? $correlativo : trim($partesNumero[1] ?? '');
        }

        if ($id < 1 || $fecha === '' || $motivo === '') {
            return ['success' => false, 'message' => 'Faltan datos del comprobante para solicitar la anulación.', 'http_code' => 422];
        }

        if ($tipo === 'facturas') {
            if ($serie === '' || $correlativo === '') {
                return ['success' => false, 'message' => 'La factura no tiene serie o correlativo válido.', 'http_code' => 422];
            }

            return $this->makeRequest('POST', '/anulaciones', [
                'fecha_generacion' => $fecha,
                'fecha_comunicacion' => date('Y-m-d'),
                'detalles' => [[
                    'tipo_documento' => '01',
                    'serie' => $serie,
                    'correlativo' => $correlativo,
                    'motivo' => $motivo,
                ]],
            ]);
        }

        if ($tipo === 'boletas') {
            return $this->makeRequest('POST', '/resumenes', [
                'fecha_resumen' => $fecha,
                'anular' => [[
                    'id' => $id,
                    'motivo' => $motivo,
                    'tipo_documento' => '03',
                ]],
            ]);
        }

        return ['success' => false, 'message' => 'Tipo de comprobante no compatible con anulación.', 'http_code' => 400];
    }

    private function listarDocumentos(string $endpoint, array $filtros): array {
        $params = [];
        if (!empty($filtros['estado'])) {
            $estado = strtolower((string)$filtros['estado']);

            // La API desplegada y la documentación histórica usan nombres
            // distintos. Enviar los alias mantiene compatibilidad durante la migración.
            $params['estado_sunat'] = strtoupper($estado);
            $params['sunat_status'] = $estado;
            $params['estado'] = $estado;
        }
        if (!empty($filtros['buscar'])) {
            $params['search'] = $filtros['buscar'];
            $params['buscar'] = $filtros['buscar'];
        }
        if (!empty($filtros['fecha_desde'])) {
            $params['fecha_desde'] = $filtros['fecha_desde'];
            $params['desde'] = $filtros['fecha_desde'];
        }
        if (!empty($filtros['fecha_hasta'])) {
            $params['fecha_hasta'] = $filtros['fecha_hasta'];
            $params['hasta'] = $filtros['fecha_hasta'];
        }
        if (!empty($filtros['page'])) {
            $params['page'] = max(1, (int)$filtros['page']);
        }
        if (!empty($filtros['por_pagina'])) {
            $porPagina = min(100, max(1, (int)$filtros['por_pagina']));
            $params['per_page'] = $porPagina;
            $params['por_pagina'] = $porPagina;
        }

        // La documentación de la API permite ordenar por fecha. El API local
        // ignora estos parámetros y conserva su orden descendente por ID.
        $params['ordenar_por'] = 'fecha_emision';
        $params['orden'] = 'desc';

        $qs = $params ? '?' . http_build_query($params) : '';
        $res = $this->makeRequest('GET', $endpoint . $qs);

        if (!empty($res['success'])) {
            $datos = $res['data'] ?? [];
            // La API puede devolver {datos:{datos,paginacion}} o
            // {data:[...],pagination}. Se normalizan ambos contratos.
            $docs = isset($datos['datos']) ? $datos['datos'] : (array)$datos;
            $paginacion = $datos['paginacion']
                ?? $datos['pagination']
                ?? $res['pagination']
                ?? null;

            return [
                'success' => true,
                'docs' => $docs,
                'paginacion' => $this->normalizarPaginacion($paginacion),
            ];
        }

        return [
            'success' => false,
            'docs'    => [],
            'error'   => $res['message'] ?? ('HTTP ' . ($res['http_code'] ?? '?')),
        ];
    }

    private function normalizarPaginacion($paginacion): ?array {
        if (!is_array($paginacion)) {
            return null;
        }

        return [
            'pagina_actual' => max(1, (int)($paginacion['pagina_actual'] ?? $paginacion['current_page'] ?? 1)),
            'ultima_pagina' => max(1, (int)($paginacion['ultima_pagina'] ?? $paginacion['last_page'] ?? 1)),
            'por_pagina' => max(1, (int)($paginacion['por_pagina'] ?? $paginacion['per_page'] ?? count($paginacion['data'] ?? []) ?: 15)),
            'total' => max(0, (int)($paginacion['total'] ?? 0)),
        ];
    }

    // ─── Descargar archivo y devolver contenido (para ZIP) ────────────────────
    /**
     * Descarga el archivo desde la API y devuelve el contenido binario.
     *
     * @param string $tipo    'facturas' | 'boletas'
     * @param int    $id      ID del documento en la API
     * @param string $archivo 'pdf' | 'xml' | 'cdr'
     * @param string $format  'a4' | '80mm'  (solo para pdf)
     * @return array ['success' => bool, 'content' => string, 'filename' => string, 'error' => string]
     */
    public function descargarArchivo(string $tipo, int $id, string $archivo, string $format = 'a4'): array {
        $endpoint = "/{$tipo}/{$id}/{$archivo}";
        if ($archivo === 'pdf') {
            $fmt = ($format === '80mm') ? 'ticket-80' : (($format === '58mm') ? 'ticket-58' : 'a4');
            $endpoint .= '?format=' . urlencode($fmt);
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $this->apiUrl . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $this->authHeaders(),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $content  = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $err      = curl_error($curl);
        curl_close($curl);

        if ($err || $httpCode !== 200) {
            return ['success' => false, 'content' => '', 'filename' => '', 'error' => $err ?: 'HTTP ' . $httpCode];
        }

        $docLabel = strtoupper(rtrim($tipo, 's'));
        $nombre = "{$docLabel}-{$id}";

        if ($archivo === 'pdf') {
            $filename = "{$nombre}.pdf";
        } elseif ($archivo === 'xml') {
            $filename = "{$nombre}.xml";
        } elseif ($archivo === 'cdr') {
            $filename = "R-{$nombre}.zip";
        } else {
            $filename = "{$nombre}.{$archivo}";
        }

        return ['success' => true, 'content' => $content, 'filename' => $filename, 'error' => ''];
    }

    // ─── Proxy de descarga (PDF / XML / CDR) ─────────────────────────────────
    /**
     * Descarga el archivo desde la API y lo envía directamente al navegador.
     *
     * @param string $tipo    'facturas' | 'boletas'
     * @param int    $id      ID del documento en la API
     * @param string $archivo 'pdf' | 'xml' | 'cdr'
     * @param string $format  'a4' | '80mm'  (solo para pdf)
     */
    public function proxyDescarga(string $tipo, int $id, string $archivo, string $format = 'a4'): void {
        $endpoint = "/{$tipo}/{$id}/{$archivo}";
        if ($archivo === 'pdf') {
            if ($format === '80mm') {
                $format = 'ticket-80';
            } elseif ($format === '58mm') {
                $format = 'ticket-58';
            }
            $endpoint .= '?format=' . urlencode($format);
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $this->apiUrl . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $this->authHeaders(),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $content  = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $err      = curl_error($curl);
        curl_close($curl);

        if ($err || $httpCode !== 200) {
            http_response_code(502);
            header('Content-Type: application/json');
            echo json_encode(['error' => $err ?: 'HTTP ' . $httpCode]);
            return;
        }

        // Nombre de archivo sugerido
        $docLabel = strtoupper(rtrim($tipo, 's')); // facturas → FACTURA
        $nombre   = "{$docLabel}-{$id}";

        if ($archivo === 'pdf') {
            header('Content-Type: application/pdf');
            header("Content-Disposition: inline; filename=\"{$nombre}.pdf\"");
        } elseif ($archivo === 'xml') {
            header('Content-Type: application/xml');
            header("Content-Disposition: attachment; filename=\"{$nombre}.xml\"");
        } elseif ($archivo === 'cdr') {
            header('Content-Type: application/zip');
            header("Content-Disposition: attachment; filename=\"R-{$nombre}.zip\"");
        }

        header('Content-Length: ' . strlen($content));
        echo $content;
    }

    // ─── Consultar estado de un documento ────────────────────────────────────
    public function consultarEstado(string $tipo, int $id): array {
        $endpoint = "/{$tipo}/{$id}";
        return $this->makeRequest('GET', $endpoint);
    }

    // ─── HTTP helper ─────────────────────────────────────────────────────────
    private function makeRequest(string $method, string $endpoint, array $data = [], array $extraHeaders = []): array {
        $url  = $this->apiUrl . $endpoint;
        $curl = curl_init();

        $options = [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => array_merge($this->authHeaders(), $extraHeaders),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        if (in_array($method, ['POST', 'PUT', 'PATCH']) && !empty($data)) {
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
        }

        curl_setopt_array($curl, $options);

        $response = curl_exec($curl);
        $err      = curl_error($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($err) {
            return ['success' => false, 'message' => 'Error cURL: ' . $err, 'http_code' => 0];
        }

        $decoded = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success'      => false,
                'message'      => 'Respuesta no JSON (HTTP ' . $httpCode . ')',
                'raw_response' => substr($response, 0, 500),
                'http_code'    => $httpCode,
            ];
        }

        // Normalizar formato de la API: { estado, mensaje, datos } → { success, message, data }
        $normalized = [
            'success'   => ($decoded['estado'] ?? '') === 'exito' || ($decoded['success'] ?? false) === true,
            'message'   => $decoded['mensaje']  ?? ($decoded['message'] ?? ''),
            'data'      => $decoded['datos']    ?? ($decoded['data']    ?? null),
            'errors'    => $decoded['errores']  ?? ($decoded['errors']  ?? null),
            'pagination' => $decoded['paginacion'] ?? ($decoded['pagination'] ?? null),
            'http_code' => $httpCode,
            'meta'      => $decoded['meta']     ?? null,
        ];

        return $normalized;
    }

    public function testConnection(string $url, string $key, string $secret): array {
        $oldUrl = $this->apiUrl;
        $oldKey = $this->apiKey;
        $oldSecret = $this->apiSecret;
        
        $this->apiUrl = rtrim($url, '/');
        $this->apiKey = $key;
        $this->apiSecret = $secret;
        
        $response = $this->makeRequest('GET', '/empresa');
        
        $this->apiUrl = $oldUrl;
        $this->apiKey = $oldKey;
        $this->apiSecret = $oldSecret;
        
        return $response;
    }
}
