<?php

namespace App\Services;

use App\Models\NotaVenta;
use App\Models\Invoice;
use App\Models\Boleta;
use App\Models\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class NotaVentaConversionService
{
    protected DocumentService $documentService;
    protected BancarizacionService $bancarizacionService;

    public function __construct(
        DocumentService $documentService,
        BancarizacionService $bancarizacionService
    ) {
        $this->documentService = $documentService;
        $this->bancarizacionService = $bancarizacionService;
    }

    /**
     * Convertir una Nota de Venta a Factura o Boleta
     *
     * @param NotaVenta $notaVenta
     * @param array $options Opciones de conversión
     * @return array Resultado de la conversión
     * @throws Exception
     */
    public function convertir(NotaVenta $notaVenta, array $options): array
    {
        // Validar que la nota de venta puede ser convertida
        $this->validarConversion($notaVenta, $options);

        $tipoDocumento = $options['tipo_documento'];

        return DB::transaction(function () use ($notaVenta, $options, $tipoDocumento) {
            // Preparar datos del documento
            $datosDocumento = $this->prepararDatosDocumento($notaVenta, $options);

            // Crear el documento según el tipo
            if ($tipoDocumento === '01') {
                $documento = $this->documentService->createInvoice($datosDocumento);
                $tipoTexto = 'invoice';
                $tipoNombre = 'Factura';
            } else {
                $documento = $this->documentService->createBoleta($datosDocumento);
                $tipoTexto = 'boleta';
                $tipoNombre = 'Boleta';
            }

            // Marcar la nota de venta como convertida
            $this->marcarComoConvertida($notaVenta, $documento, $tipoTexto, $options['usuario_id'] ?? null);

            // Enviar a SUNAT si se solicitó
            $resultadoSunat = null;
            if ($options['enviar_sunat'] ?? false) {
                try {
                    if ($tipoDocumento === '01') {
                        $resultadoSunat = $this->documentService->sendToSunat($documento, 'invoice');
                    } else {
                        $resultadoSunat = $this->documentService->sendToSunat($documento, 'boleta');
                    }
                } catch (Exception $e) {
                    Log::warning('Error al enviar documento convertido a SUNAT', [
                        'nota_venta_id' => $notaVenta->id,
                        'documento_id' => $documento->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            Log::info('Nota de venta convertida exitosamente', [
                'nota_venta_id' => $notaVenta->id,
                'nota_venta_numero' => $notaVenta->numero_completo,
                'documento_tipo' => $tipoNombre,
                'documento_id' => $documento->id,
                'documento_numero' => $documento->numero_completo,
                'monto_original' => $notaVenta->mto_imp_venta,
                'monto_final' => $documento->mto_imp_venta
            ]);

            // Preparar datos del documento generado
            $documentoData = [
                'id' => $documento->id,
                'tipo' => $tipoNombre,
                'tipo_codigo' => $tipoDocumento,
                'numero_completo' => $documento->numero_completo,
                'serie' => $documento->serie,
                'correlativo' => $documento->correlativo,
                'fecha_emision' => $documento->fecha_emision,
                'moneda' => $documento->moneda,
                'mto_oper_gravadas' => (float) $documento->mto_oper_gravadas,
                'mto_igv' => (float) $documento->mto_igv,
                'mto_imp_venta' => (float) $documento->mto_imp_venta,
                'estado_sunat' => $documento->estado_sunat,
            ];

            // Agregar método de envío para boletas
            if ($tipoDocumento === '03') {
                $documentoData['metodo_envio'] = $documento->metodo_envio ?? 'resumen_diario';
            }

            return [
                'success' => true,
                'documento_generado' => $documentoData,
                'nota_venta_origen' => [
                    'id' => $notaVenta->id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'estado_conversion' => 'convertida',
                    'monto_original' => (float) $notaVenta->mto_imp_venta,
                ],
                'conversion' => [
                    'monto_original' => (float) $notaVenta->mto_imp_venta,
                    'igv_aplicado' => (float) $documento->mto_igv,
                    'monto_final' => (float) $documento->mto_imp_venta,
                    'porcentaje_igv' => $options['porcentaje_igv'] ?? 18,
                ],
                'sunat' => $resultadoSunat,
            ];
        });
    }

    /**
     * Validar que la nota de venta puede ser convertida
     *
     * @param NotaVenta $notaVenta
     * @param array $options
     * @throws Exception
     */
    protected function validarConversion(NotaVenta $notaVenta, array $options): void
    {
        // Validar que no esté ya convertida
        if (!$notaVenta->puedeConvertirse()) {
            throw new Exception(
                "La nota de venta {$notaVenta->numero_completo} ya fue convertida o anulada. " .
                "Estado actual: {$notaVenta->estado_conversion}"
            );
        }

        // Validar que tenga cliente
        if (!$notaVenta->client) {
            throw new Exception("La nota de venta no tiene cliente asociado.");
        }

        // Validar tipo de documento del cliente según tipo de comprobante
        $tipoDocumento = $options['tipo_documento'];
        $tipoDocCliente = $notaVenta->client->tipo_documento;

        if ($tipoDocumento === '01') {
            // Factura: requiere RUC (tipo 6)
            if ($tipoDocCliente !== '6') {
                throw new Exception(
                    "Para emitir una Factura, el cliente debe tener RUC (tipo documento 6). " .
                    "El cliente actual tiene tipo de documento: {$tipoDocCliente}"
                );
            }
        }

        // Validar que tenga detalles
        if (empty($notaVenta->detalles)) {
            throw new Exception("La nota de venta no tiene detalles/items.");
        }

        // Validar que la serie corresponda al tipo de documento
        $serie = $options['serie'];
        if ($tipoDocumento === '01' && !str_starts_with($serie, 'F')) {
            throw new Exception("Para facturas, la serie debe comenzar con F (ej: F001).");
        }
        if ($tipoDocumento === '03' && !str_starts_with($serie, 'B')) {
            throw new Exception("Para boletas, la serie debe comenzar con B (ej: B001).");
        }
    }

    /**
     * Preparar los datos del documento para crear factura/boleta
     *
     * @param NotaVenta $notaVenta
     * @param array $options
     * @return array
     */
    protected function prepararDatosDocumento(NotaVenta $notaVenta, array $options): array
    {
        $aplicarIgv = $options['aplicar_igv'] ?? true;
        $porcentajeIgv = $options['porcentaje_igv'] ?? 18;

        // Recalcular detalles con IGV si corresponde
        $detalles = $this->recalcularDetallesConIgv(
            $notaVenta->detalles,
            $aplicarIgv,
            $porcentajeIgv
        );

        // Preparar datos del cliente
        $clientData = [
            'tipo_documento' => $notaVenta->client->tipo_documento,
            'numero_documento' => $notaVenta->client->numero_documento,
            'razon_social' => $notaVenta->client->razon_social,
            'nombre_comercial' => $notaVenta->client->nombre_comercial,
            'direccion' => $notaVenta->client->direccion,
            'ubigeo' => $notaVenta->client->ubigeo,
            'distrito' => $notaVenta->client->distrito,
            'provincia' => $notaVenta->client->provincia,
            'departamento' => $notaVenta->client->departamento,
            'telefono' => $notaVenta->client->telefono,
            'email' => $notaVenta->client->email,
        ];

        // Construir observaciones
        $observaciones = "Convertido de Nota de Venta {$notaVenta->numero_completo}";
        if (!empty($options['observaciones'])) {
            $observaciones .= ". " . $options['observaciones'];
        }
        if (!empty($notaVenta->observaciones)) {
            $observaciones .= ". Obs. original: " . $notaVenta->observaciones;
        }

        // Preparar datos del documento
        $datosDocumento = [
            'company_id' => $notaVenta->company_id,
            'branch_id' => $notaVenta->branch_id,
            'serie' => $options['serie'],
            'fecha_emision' => $options['fecha_emision'] ?? now()->toDateString(),
            'moneda' => $notaVenta->moneda,
            'tipo_operacion' => '0101', // Venta interna
            'forma_pago_tipo' => $options['forma_pago_tipo'] ?? 'Contado',
            'client' => $clientData,
            'detalles' => $detalles,
            'observaciones' => $observaciones,
            'usuario_creacion' => $options['usuario_id'] ?? $notaVenta->usuario_creacion,
            // Referencia a la nota de venta origen
            'nota_venta_id' => $notaVenta->id,
        ];

        // Agregar cuotas si es crédito
        if (($options['forma_pago_tipo'] ?? 'Contado') === 'Credito' && !empty($options['forma_pago_cuotas'])) {
            $datosDocumento['forma_pago_cuotas'] = $options['forma_pago_cuotas'];
        }

        // Agregar medios de pago si se proporcionaron
        if (!empty($options['medios_pago'])) {
            $datosDocumento['medios_pago'] = $options['medios_pago'];
        }

        // Agregar método de envío para boletas
        if ($options['tipo_documento'] === '03' && !empty($options['metodo_envio'])) {
            $datosDocumento['metodo_envio'] = $options['metodo_envio'];
        }

        return $datosDocumento;
    }

    /**
     * Recalcular los detalles aplicando IGV
     *
     * @param array $detalles Detalles originales de la nota de venta
     * @param bool $aplicarIgv Si se debe aplicar IGV
     * @param float $porcentajeIgv Porcentaje de IGV a aplicar
     * @return array Detalles recalculados
     */
    protected function recalcularDetallesConIgv(array $detalles, bool $aplicarIgv, float $porcentajeIgv): array
    {
        $detallesConvertidos = [];

        foreach ($detalles as $detalle) {
            // Obtener el valor unitario original (sin IGV)
            $valorUnitario = (float) ($detalle['mto_valor_unitario'] ?? $detalle['precio_unitario'] ?? 0);
            $cantidad = (float) ($detalle['cantidad'] ?? 1);

            $detalleConvertido = [
                'codigo' => $detalle['codigo'] ?? null,
                'codigo_producto_sunat' => $detalle['codigo_producto_sunat'] ?? null,
                'descripcion' => $detalle['descripcion'],
                'unidad' => $detalle['unidad'] ?? 'NIU',
                'cantidad' => $cantidad,
                'mto_valor_unitario' => $valorUnitario,
            ];

            if ($aplicarIgv) {
                // Aplicar IGV (gravado)
                $detalleConvertido['tip_afe_igv'] = '10'; // Gravado - Operación Onerosa
                $detalleConvertido['porcentaje_igv'] = $porcentajeIgv;
            } else {
                // Mantener como inafecto
                $detalleConvertido['tip_afe_igv'] = '30'; // Inafecto
                $detalleConvertido['porcentaje_igv'] = 0;
            }

            // Agregar descuento si existe
            if (!empty($detalle['descuento']) && $detalle['descuento'] > 0) {
                $detalleConvertido['descuento'] = [
                    'tipo' => '00',
                    'factor' => round($detalle['descuento'] / ($valorUnitario * $cantidad), 5),
                    'monto' => $detalle['descuento'],
                    'base' => $valorUnitario * $cantidad,
                ];
            }

            $detallesConvertidos[] = $detalleConvertido;
        }

        return $detallesConvertidos;
    }

    /**
     * Marcar la nota de venta como convertida
     *
     * @param NotaVenta $notaVenta
     * @param Invoice|Boleta $documento
     * @param string $tipoDocumento 'invoice' o 'boleta'
     * @param string|null $usuarioId
     */
    protected function marcarComoConvertida(NotaVenta $notaVenta, $documento, string $tipoDocumento, ?string $usuarioId): void
    {
        $notaVenta->update([
            'estado_conversion' => 'convertida',
            'documento_convertido_tipo' => $tipoDocumento,
            'documento_convertido_id' => $documento->id,
            'fecha_conversion' => now(),
            'usuario_conversion' => $usuarioId,
        ]);
    }

    /**
     * Revertir una conversión (solo si el documento no fue enviado a SUNAT)
     *
     * @param NotaVenta $notaVenta
     * @return array
     * @throws Exception
     */
    public function revertirConversion(NotaVenta $notaVenta): array
    {
        if (!$notaVenta->estaConvertida()) {
            throw new Exception("La nota de venta no está convertida.");
        }

        // Obtener el documento convertido
        $documento = null;
        if ($notaVenta->documento_convertido_tipo === 'invoice') {
            $documento = Invoice::find($notaVenta->documento_convertido_id);
        } elseif ($notaVenta->documento_convertido_tipo === 'boleta') {
            $documento = Boleta::find($notaVenta->documento_convertido_id);
        }

        if (!$documento) {
            throw new Exception("No se encontró el documento convertido.");
        }

        // Verificar que no haya sido enviado a SUNAT
        if ($documento->estado_sunat !== 'PENDIENTE') {
            throw new Exception(
                "No se puede revertir la conversión porque el documento ya fue enviado a SUNAT. " .
                "Estado actual: {$documento->estado_sunat}"
            );
        }

        return DB::transaction(function () use ($notaVenta, $documento) {
            $numeroDocumento = $documento->numero_completo;

            // Eliminar el documento
            $documento->delete();

            // Revertir estado de la nota de venta
            $notaVenta->update([
                'estado_conversion' => 'pendiente',
                'documento_convertido_tipo' => null,
                'documento_convertido_id' => null,
                'fecha_conversion' => null,
                'usuario_conversion' => null,
            ]);

            Log::info('Conversión revertida exitosamente', [
                'nota_venta_id' => $notaVenta->id,
                'nota_venta_numero' => $notaVenta->numero_completo,
                'documento_eliminado' => $numeroDocumento
            ]);

            return [
                'success' => true,
                'nota_venta' => [
                    'id' => $notaVenta->id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'estado_conversion' => 'pendiente',
                ],
                'documento_eliminado' => $numeroDocumento,
                'message' => "Conversión revertida. El documento {$numeroDocumento} fue eliminado."
            ];
        });
    }

    /**
     * Obtener notas de venta pendientes de conversión
     *
     * @param int $companyId
     * @param int|null $branchId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function obtenerPendientesConversion(int $companyId, ?int $branchId = null)
    {
        $query = NotaVenta::with(['company', 'branch', 'client'])
            ->where('company_id', $companyId)
            ->pendienteConversion()
            ->orderBy('fecha_emision', 'desc');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get();
    }

    /**
     * Obtener historial de conversiones
     *
     * @param int $companyId
     * @param int|null $branchId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function obtenerHistorialConversiones(int $companyId, ?int $branchId = null)
    {
        $query = NotaVenta::with(['company', 'branch', 'client'])
            ->where('company_id', $companyId)
            ->convertida()
            ->orderBy('fecha_conversion', 'desc');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get()->map(function ($notaVenta) {
            $documentoNumero = $notaVenta->numero_documento_convertido;

            return [
                'nota_venta' => [
                    'id' => $notaVenta->id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'fecha_emision' => $notaVenta->fecha_emision,
                    'monto' => $notaVenta->mto_imp_venta,
                ],
                'documento_convertido' => [
                    'tipo' => $notaVenta->documento_convertido_tipo,
                    'id' => $notaVenta->documento_convertido_id,
                    'numero_completo' => $documentoNumero,
                ],
                'conversion' => [
                    'fecha' => $notaVenta->fecha_conversion,
                    'usuario' => $notaVenta->usuario_conversion,
                ],
                'cliente' => [
                    'numero_documento' => $notaVenta->client->numero_documento ?? null,
                    'razon_social' => $notaVenta->client->razon_social ?? null,
                ],
            ];
        });
    }
}
