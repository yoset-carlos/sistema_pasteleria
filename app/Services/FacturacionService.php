<?php

// Emisión electrónica compartida por el POS y la facturación fuera de caja.
class FacturacionService {
    private const IGV_PORCENTAJE = 18;

    public static function desglosarIgvIncluido(int $totalCentimos): array {
        if ($totalCentimos < 0) throw new InvalidArgumentException('El total no puede ser negativo.');
        $subtotalCentimos = (int)round($totalCentimos * 100 / (100 + self::IGV_PORCENTAJE), 0, PHP_ROUND_HALF_UP);
        return [
            'subtotal' => $subtotalCentimos / 100,
            'igv' => ($totalCentimos - $subtotalCentimos) / 100,
            'total' => $totalCentimos / 100,
        ];
    }

    public function emitirComprobanteSunat(array &$resultado, array $data, Venta $ventaModel) {
        if (empty($resultado['success']) || empty($resultado['venta_id'])) {
            return;
        }

        $tipoComprobante = $data['tipo_comprobante'] ?? 'TICKET';
        if (!in_array($tipoComprobante, ['BOLETA', 'FACTURA'], true)) {
            return;
        }

        $ventaId = (int)$resultado['venta_id'];
        $tipoCodigo = $tipoComprobante === 'FACTURA' ? '01' : '03';
        $externalId = null;

        try {
            require_once APP_PATH . '/core/SunatService.php';
            $sunatService = new SunatService();
            $detallesFull = $ventaModel->getDetalles($ventaId);
            $serieSunat = $data['serie'] ?? ($tipoComprobante === 'FACTURA' ? 'FP01' : 'BP01');

            $sunatData = [
                'company_id' => defined('SUNAT_COMPANY_ID') ? SUNAT_COMPANY_ID : 1,
                'branch_id' => 1,
                'serie' => $serieSunat,
                'fecha_emision' => date('Y-m-d'),
                'metodo_envio' => 'individual',
                'tipo_moneda' => 'PEN',
                'forma_pago_tipo' => 'Contado',
                'cliente' => [
                    'tipo_doc' => $tipoComprobante === 'FACTURA' ? '6' : '1',
                    'num_doc' => !empty($data['cliente_documento']) ? $data['cliente_documento'] : '99999999',
                    'razon_social' => !empty($data['cliente']) ? $data['cliente'] : 'CLIENTE GENERICO',
                    'direccion' => $data['cliente_direccion'] ?? '-',
                ],
                'items' => [],
            ];

            foreach ($detallesFull as $detalle) {
                $sunatData['items'][] = [
                    'codigo' => 'PROD-' . $detalle->producto_id,
                    'descripcion' => $detalle->nombre,
                    'unidad' => 'NIU',
                    'cantidad' => (float)$detalle->cantidad,
                    'precio_unitario' => (float)$detalle->precio_unitario,
                    'porcentaje_igv' => self::IGV_PORCENTAJE,
                    'tip_afe_igv' => '10',
                ];
            }

            // La misma venta conserva su clave durante reintentos: la API
            // devuelve el comprobante original y evita una doble emisión.
            $idempotencyKey = hash('sha256', 'sistemap:'
                . (defined('SUNAT_COMPANY_ID') ? SUNAT_COMPANY_ID : 1) . ':venta:' . $ventaId);
            $sunatResponse = $sunatService->enviarComprobante($sunatData, $tipoCodigo, $idempotencyKey);
            $externalId = $sunatResponse['sunat_external_id'] ?? null;
            $httpCode = (int)($sunatResponse['http_code'] ?? 0);
            $estadoSunat = ($httpCode < 400 || $httpCode >= 500 || in_array($httpCode, [408, 429], true)) ? 'REQUIERE_REVISION' : 'ERROR';
            $mensajeSunat = $sunatResponse['message'] ?? ($sunatResponse['error'] ?? 'La API no devolvió un resultado de emisión.');

            if (!empty($sunatResponse['sunat_aceptado'])) {
                $estadoSunat = 'ACEPTADO';
                $mensajeSunat = $sunatResponse['message'] ?? 'Aceptado por SUNAT';
            } elseif (!empty($sunatResponse['doc_creado'])) {
                $estadoApi = strtoupper((string)($sunatResponse['sunat_estado'] ?? 'PENDIENTE'));
                $estadoSunat = in_array($estadoApi, ['PENDIENTE', 'ENVIADO', 'EN_COLA', 'PROCESANDO', 'RECHAZADO'], true)
                    ? $estadoApi
                    : 'PENDIENTE';
                $mensajeSunat = $sunatResponse['message'] ?? 'Comprobante registrado para envío a SUNAT';
            } elseif (!empty($sunatResponse['errors'])) {
                $errores = $sunatResponse['errors'];
                if (is_array($errores)) {
                    $detalleErrores = [];
                    foreach ($errores as $campo => $mensajes) {
                        $etiqueta = is_numeric($campo) ? '' : ($campo . ': ');
                        $detalleErrores[] = $etiqueta . (is_array($mensajes) ? implode(', ', $mensajes) : $mensajes);
                    }
                    $mensajeSunat .= ' (Detalles: ' . implode(' | ', $detalleErrores) . ')';
                } elseif (is_string($errores)) {
                    $mensajeSunat .= ' (Detalles: ' . $errores . ')';
                }
            }

            $ventaModel->actualizarSunat($ventaId, $estadoSunat, $mensajeSunat);
            if ($externalId) {
                $externalIdTyped = $tipoCodigo . '_' . $externalId;
                Database::getInstance()->prepare('UPDATE ventas SET sunat_external_id = ? WHERE id = ?')
                    ->execute([$externalIdTyped, $ventaId]);
            }

            $resource = $tipoCodigo === '01' ? 'facturas' : 'boletas';
            $baseDocUrl = rtrim(SUNAT_API_URL, '/') . '/' . $resource . '/' . rawurlencode((string)$externalId);
            $resultado['sunat'] = [
                'estado' => $estadoSunat,
                'mensaje' => $mensajeSunat,
                'external_id' => $externalId,
                'pdf_url' => $externalId ? $baseDocUrl . '/pdf?format=ticket-80' : null,
                'xml_url' => $externalId ? $baseDocUrl . '/xml' : null,
                'cdr_url' => $externalId ? $baseDocUrl . '/cdr' : null,
            ];
        } catch (Throwable $e) {
            $mensajeSunat = 'No se pudo confirmar el envío. Revisa el documento en la API antes de intentar otra emisión. Venta local N.º ' . $ventaId . '.';
            error_log('Error SUNAT en venta ' . $ventaId . ': ' . $e->getMessage());

            try {
                $ventaModel->actualizarSunat($ventaId, 'REQUIERE_REVISION', $mensajeSunat);
            } catch (Throwable $errorRegistro) {
                error_log('No se pudo guardar el error SUNAT de la venta ' . $ventaId . ': ' . $errorRegistro->getMessage());
            }

            $resultado['sunat'] = [
                'estado' => 'REQUIERE_REVISION',
                'mensaje' => $mensajeSunat,
                'external_id' => $externalId,
                'pdf_url' => null,
                'xml_url' => null,
                'cdr_url' => null,
            ];
        }
    }

    public function coincideConVenta(array $documento, object $venta, array $detalles): bool
    {
        $tipo = $venta->tipo_comprobante === 'FACTURA' ? '01' : '03';
        $cliente = $documento['cliente'] ?? [];
        $documentoCliente = (string)($cliente['num_doc'] ?? $documento['client_num_doc'] ?? '');
        $total = $documento['totales']['total'] ?? $documento['mto_imp_venta'] ?? null;
        $fecha = substr((string)($documento['fecha_emision'] ?? ''), 0, 10);
        $itemsApi = $documento['items'] ?? null;
        if ((string)($documento['tipo_documento'] ?? '') !== $tipo
            || strtoupper((string)($documento['serie'] ?? '')) !== strtoupper((string)$venta->serie)
            || $documentoCliente !== (string)$venta->cliente_documento
            || $fecha !== substr((string)$venta->fecha_emision, 0, 10)
            || !is_numeric($total) || abs((int)round((float)$total * 100) - (int)round((float)$venta->total * 100)) > 1
            || !is_array($itemsApi) || count($itemsApi) !== count($detalles)) return false;

        $esperados = [];
        foreach ($detalles as $detalle) {
            $esperados['PROD-' . (int)$detalle->producto_id] = [
                'cantidad' => (float)$detalle->cantidad,
                'precio' => (int)round((float)$detalle->precio_unitario * 100),
            ];
        }
        foreach ($itemsApi as $item) {
            if (!is_array($item)) return false;
            $codigo = (string)($item['codigo'] ?? '');
            if (!isset($esperados[$codigo])
                || abs((float)($item['cantidad'] ?? 0) - $esperados[$codigo]['cantidad']) > 0.0001
                || (int)round((float)($item['precio_unitario'] ?? 0) * 100) !== $esperados[$codigo]['precio']) return false;
            unset($esperados[$codigo]);
        }
        return $esperados === [];
    }
}
