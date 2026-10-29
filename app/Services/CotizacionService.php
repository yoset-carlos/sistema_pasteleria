<?php

namespace App\Services;

use App\Models\Cotizacion;
use App\Models\Invoice;
use App\Models\Boleta;
use App\Models\Client;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class CotizacionService
{
    protected DocumentService $documentService;
    protected BancarizacionService $bancarizacionService;
    protected PdfService $pdfService;

    public function __construct(
        DocumentService $documentService,
        BancarizacionService $bancarizacionService,
        PdfService $pdfService
    ) {
        $this->documentService = $documentService;
        $this->bancarizacionService = $bancarizacionService;
        $this->pdfService = $pdfService;
    }

    /**
     * Crear una nueva cotización
     *
     * @param array $data Datos de la cotización
     * @return Cotizacion
     * @throws Exception
     */
    public function crear(array $data): Cotizacion
    {
        return DB::transaction(function () use ($data) {
            // Validar y obtener entidades
            $company = Company::findOrFail($data['company_id']);
            $branch = Branch::where('company_id', $company->id)
                           ->where('id', $data['branch_id'])
                           ->firstOrFail();

            // Crear o buscar cliente
            $client = $this->getOrCreateClient($data['client']);

            // Obtener siguiente correlativo para cotizaciones
            $serie = $data['serie'];
            $correlativo = $this->getNextCorrelativo($branch->id, $serie);

            // Preparar datos globales para cálculos
            $globalData = [
                'descuentos' => $data['descuentos'] ?? [],
                'anticipos' => [],
                'redondeo' => $data['redondeo'] ?? 0,
            ];

            // Copiar detalles para que sean modificados por referencia
            $detalles = $data['detalles'];

            // Calcular totales usando DocumentService (modifica $detalles por referencia)
            $totals = $this->documentService->calculateTotals($detalles, $globalData);

            // Calcular fecha de validez
            $diasValidez = $data['dias_validez'] ?? 15;
            $fechaEmision = Carbon::parse($data['fecha_emision']);
            $fechaValidez = $fechaEmision->copy()->addDays($diasValidez);

            // Generar leyendas
            $leyendas = $this->generateLegends($totals['mto_imp_venta'], $data['moneda'] ?? 'PEN');

            // Crear cotización
            $cotizacion = Cotizacion::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'client_id' => $client->id,
                'tipo_documento' => 'COT',
                'serie' => $serie,
                'correlativo' => $correlativo,
                'numero_completo' => $serie . '-' . $correlativo,
                'fecha_emision' => $fechaEmision->toDateString(),
                'fecha_validez' => $fechaValidez->toDateString(),
                'dias_validez' => $diasValidez,
                'ubl_version' => '2.1',
                'moneda' => $data['moneda'] ?? 'PEN',
                'tipo_operacion' => $data['tipo_operacion'] ?? '0101',
                'forma_pago_tipo' => $data['forma_pago_tipo'] ?? 'Contado',
                'forma_pago_cuotas' => $data['forma_pago_cuotas'] ?? null,
                // Montos calculados
                'valor_venta' => $totals['valor_venta'],
                'mto_oper_gravadas' => $totals['mto_oper_gravadas'],
                'mto_oper_exoneradas' => $totals['mto_oper_exoneradas'],
                'mto_oper_inafectas' => $totals['mto_oper_inafectas'],
                'mto_oper_exportacion' => $totals['mto_oper_exportacion'],
                'mto_oper_gratuitas' => $totals['mto_oper_gratuitas'],
                'mto_igv_gratuitas' => $totals['mto_igv_gratuitas'],
                'mto_igv' => $totals['mto_igv'],
                'mto_base_ivap' => $totals['mto_base_ivap'],
                'mto_ivap' => $totals['mto_ivap'],
                'mto_isc' => $totals['mto_isc'],
                'mto_icbper' => $totals['mto_icbper'],
                'mto_otros_tributos' => $totals['mto_otros_tributos'],
                'total_impuestos' => $totals['total_impuestos'],
                'sub_total' => $totals['sub_total'],
                'mto_imp_venta' => $totals['mto_imp_venta'],
                'mto_anticipos' => 0,
                'mto_descuentos' => $totals['mto_descuentos'] ?? 0,
                'descuento_global' => $totals['descuento_global'] ?? 0,
                'redondeo' => $totals['redondeo'] ?? 0,
                // Datos JSON
                'detalles' => $detalles,
                'leyendas' => $leyendas,
                'datos_adicionales' => $data['datos_adicionales'] ?? null,
                // Campos específicos de cotización
                'estado' => 'borrador',
                'condiciones' => $data['condiciones'] ?? null,
                'notas' => $data['notas'] ?? null,
                'contacto_cliente' => $data['contacto_cliente'] ?? null,
                'telefono_contacto' => $data['telefono_contacto'] ?? null,
                'email_contacto' => $data['email_contacto'] ?? null,
                'observaciones' => $data['observaciones'] ?? null,
                // Auditoría
                'usuario_creacion' => $data['usuario_creacion'] ?? null,
                'codigo_hash' => $this->generateHash(),
            ]);

            Log::info('Cotización creada exitosamente', [
                'cotizacion_id' => $cotizacion->id,
                'numero_completo' => $cotizacion->numero_completo,
                'monto' => $cotizacion->mto_imp_venta,
                'cliente' => $client->razon_social
            ]);

            return $cotizacion;
        });
    }

    /**
     * Actualizar una cotización existente
     *
     * @param Cotizacion $cotizacion
     * @param array $data
     * @return Cotizacion
     * @throws Exception
     */
    public function actualizar(Cotizacion $cotizacion, array $data): Cotizacion
    {
        if (!$cotizacion->puedeEditarse()) {
            throw new Exception("La cotización no puede ser editada. Estado actual: {$cotizacion->estado}");
        }

        return DB::transaction(function () use ($cotizacion, $data) {
            // Actualizar cliente si se proporciona
            if (!empty($data['client'])) {
                $client = $this->getOrCreateClient($data['client']);
                $cotizacion->client_id = $client->id;
            }

            // Recalcular totales si hay detalles
            if (!empty($data['detalles'])) {
                $globalData = [
                    'descuentos' => $data['descuentos'] ?? [],
                    'anticipos' => [],
                    'redondeo' => $data['redondeo'] ?? 0,
                ];

                // Copiar detalles para que sean modificados por referencia
                $detalles = $data['detalles'];

                // Calcular totales (modifica $detalles por referencia)
                $totals = $this->documentService->calculateTotals($detalles, $globalData);

                $cotizacion->fill([
                    'valor_venta' => $totals['valor_venta'],
                    'mto_oper_gravadas' => $totals['mto_oper_gravadas'],
                    'mto_oper_exoneradas' => $totals['mto_oper_exoneradas'],
                    'mto_oper_inafectas' => $totals['mto_oper_inafectas'],
                    'mto_oper_exportacion' => $totals['mto_oper_exportacion'],
                    'mto_oper_gratuitas' => $totals['mto_oper_gratuitas'],
                    'mto_igv_gratuitas' => $totals['mto_igv_gratuitas'],
                    'mto_igv' => $totals['mto_igv'],
                    'mto_base_ivap' => $totals['mto_base_ivap'],
                    'mto_ivap' => $totals['mto_ivap'],
                    'mto_isc' => $totals['mto_isc'],
                    'mto_icbper' => $totals['mto_icbper'],
                    'mto_otros_tributos' => $totals['mto_otros_tributos'],
                    'total_impuestos' => $totals['total_impuestos'],
                    'sub_total' => $totals['sub_total'],
                    'mto_imp_venta' => $totals['mto_imp_venta'],
                    'mto_descuentos' => $totals['mto_descuentos'] ?? 0,
                    'descuento_global' => $totals['descuento_global'] ?? 0,
                    'redondeo' => $totals['redondeo'] ?? 0,
                    'detalles' => $detalles,
                ]);
            }

            // Actualizar campos editables
            $camposEditables = [
                'dias_validez', 'moneda', 'tipo_operacion', 'forma_pago_tipo',
                'forma_pago_cuotas', 'condiciones', 'notas', 'contacto_cliente',
                'telefono_contacto', 'email_contacto', 'observaciones', 'datos_adicionales'
            ];

            foreach ($camposEditables as $campo) {
                if (array_key_exists($campo, $data)) {
                    $cotizacion->$campo = $data[$campo];
                }
            }

            // Recalcular fecha de validez si cambian los días
            if (isset($data['dias_validez'])) {
                $cotizacion->fecha_validez = Carbon::parse($cotizacion->fecha_emision)
                    ->addDays($data['dias_validez']);
            }

            $cotizacion->save();

            return $cotizacion->fresh();
        });
    }

    /**
     * Convertir una cotización a Factura o Boleta
     *
     * @param Cotizacion $cotizacion
     * @param array $options Opciones de conversión
     * @return array Resultado de la conversión
     * @throws Exception
     */
    public function convertir(Cotizacion $cotizacion, array $options): array
    {
        // Validar que la cotización puede ser convertida
        $this->validarConversion($cotizacion, $options);

        $tipoDocumento = $options['tipo_documento'];

        return DB::transaction(function () use ($cotizacion, $options, $tipoDocumento) {
            // Preparar datos del documento
            $datosDocumento = $this->prepararDatosDocumento($cotizacion, $options);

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

            // Marcar la cotización como convertida
            $this->marcarComoConvertida($cotizacion, $documento, $tipoTexto, $options['usuario_id'] ?? null);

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
                        'cotizacion_id' => $cotizacion->id,
                        'documento_id' => $documento->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            Log::info('Cotización convertida exitosamente', [
                'cotizacion_id' => $cotizacion->id,
                'cotizacion_numero' => $cotizacion->numero_completo,
                'documento_tipo' => $tipoNombre,
                'documento_id' => $documento->id,
                'documento_numero' => $documento->numero_completo,
                'monto' => $documento->mto_imp_venta
            ]);

            return [
                'success' => true,
                'documento_generado' => [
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
                ],
                'cotizacion_origen' => [
                    'id' => $cotizacion->id,
                    'numero_completo' => $cotizacion->numero_completo,
                    'estado' => 'convertida',
                    'monto' => (float) $cotizacion->mto_imp_venta,
                ],
                'sunat' => $resultadoSunat,
            ];
        });
    }

    /**
     * Validar que la cotización puede ser convertida
     *
     * @param Cotizacion $cotizacion
     * @param array $options
     * @throws Exception
     */
    protected function validarConversion(Cotizacion $cotizacion, array $options): void
    {
        // Validar que puede convertirse
        if (!$cotizacion->puedeConvertirse()) {
            throw new Exception(
                "La cotización {$cotizacion->numero_completo} no puede ser convertida. " .
                "Estado actual: {$cotizacion->estado}. Debe estar en estado 'aceptada' y vigente."
            );
        }

        // Validar que tenga cliente
        if (!$cotizacion->client) {
            throw new Exception("La cotización no tiene cliente asociado.");
        }

        // Validar tipo de documento del cliente según tipo de comprobante
        $tipoDocumento = $options['tipo_documento'];
        $tipoDocCliente = $cotizacion->client->tipo_documento;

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
        if (empty($cotizacion->detalles)) {
            throw new Exception("La cotización no tiene detalles/items.");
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
     * @param Cotizacion $cotizacion
     * @param array $options
     * @return array
     */
    protected function prepararDatosDocumento(Cotizacion $cotizacion, array $options): array
    {
        // Preparar datos del cliente
        $clientData = [
            'tipo_documento' => $cotizacion->client->tipo_documento,
            'numero_documento' => $cotizacion->client->numero_documento,
            'razon_social' => $cotizacion->client->razon_social,
            'nombre_comercial' => $cotizacion->client->nombre_comercial,
            'direccion' => $cotizacion->client->direccion,
            'ubigeo' => $cotizacion->client->ubigeo,
            'distrito' => $cotizacion->client->distrito,
            'provincia' => $cotizacion->client->provincia,
            'departamento' => $cotizacion->client->departamento,
            'telefono' => $cotizacion->client->telefono,
            'email' => $cotizacion->client->email,
        ];

        // Construir observaciones
        $observaciones = "Convertido de Cotización {$cotizacion->numero_completo}";
        if (!empty($options['observaciones'])) {
            $observaciones .= ". " . $options['observaciones'];
        }

        // Preparar detalles (ya calculados con IGV)
        $detalles = $cotizacion->detalles;

        // Preparar datos del documento
        $datosDocumento = [
            'company_id' => $cotizacion->company_id,
            'branch_id' => $cotizacion->branch_id,
            'serie' => $options['serie'],
            'fecha_emision' => $options['fecha_emision'] ?? now()->toDateString(),
            'moneda' => $cotizacion->moneda,
            'tipo_operacion' => $cotizacion->tipo_operacion ?? '0101',
            'forma_pago_tipo' => $options['forma_pago_tipo'] ?? $cotizacion->forma_pago_tipo ?? 'Contado',
            'client' => $clientData,
            'detalles' => $detalles,
            'observaciones' => $observaciones,
            'usuario_creacion' => $options['usuario_id'] ?? $cotizacion->usuario_creacion,
            // Referencia a la cotización origen
            'cotizacion_id' => $cotizacion->id,
        ];

        // Agregar cuotas si es crédito
        if (($options['forma_pago_tipo'] ?? $cotizacion->forma_pago_tipo) === 'Credito') {
            $datosDocumento['forma_pago_cuotas'] = $options['forma_pago_cuotas'] ?? $cotizacion->forma_pago_cuotas;
        }

        // Agregar medios de pago si se proporcionaron
        if (!empty($options['medios_pago'])) {
            $datosDocumento['medios_pago'] = $options['medios_pago'];
        }

        // Agregar bancarización (formato antiguo) si se proporcionó
        if (!empty($options['bancarizacion'])) {
            $datosDocumento['bancarizacion'] = $options['bancarizacion'];
        }

        return $datosDocumento;
    }

    /**
     * Marcar la cotización como convertida
     *
     * @param Cotizacion $cotizacion
     * @param Invoice|Boleta $documento
     * @param string $tipoDocumento 'invoice' o 'boleta'
     * @param string|null $usuarioId
     */
    protected function marcarComoConvertida(Cotizacion $cotizacion, $documento, string $tipoDocumento, ?string $usuarioId): void
    {
        $cotizacion->update([
            'estado' => 'convertida',
            'documento_convertido_tipo' => $tipoDocumento,
            'documento_convertido_id' => $documento->id,
            'fecha_conversion' => now(),
            'usuario_conversion' => $usuarioId,
        ]);
    }

    /**
     * Cambiar estado de cotización a "enviada"
     *
     * @param Cotizacion $cotizacion
     * @return Cotizacion
     * @throws Exception
     */
    public function enviar(Cotizacion $cotizacion): Cotizacion
    {
        if (!$cotizacion->puedeEnviarse()) {
            throw new Exception(
                "La cotización no puede ser enviada. Estado actual: {$cotizacion->estado}"
            );
        }

        $cotizacion->update(['estado' => 'enviada']);

        Log::info('Cotización enviada', [
            'cotizacion_id' => $cotizacion->id,
            'numero_completo' => $cotizacion->numero_completo
        ]);

        return $cotizacion->fresh();
    }

    /**
     * Cambiar estado de cotización a "aceptada"
     *
     * @param Cotizacion $cotizacion
     * @return Cotizacion
     * @throws Exception
     */
    public function aceptar(Cotizacion $cotizacion): Cotizacion
    {
        if (!$cotizacion->puedeAceptarse()) {
            throw new Exception(
                "La cotización no puede ser aceptada. Estado actual: {$cotizacion->estado}"
            );
        }

        $cotizacion->update(['estado' => 'aceptada']);

        Log::info('Cotización aceptada', [
            'cotizacion_id' => $cotizacion->id,
            'numero_completo' => $cotizacion->numero_completo
        ]);

        return $cotizacion->fresh();
    }

    /**
     * Cambiar estado de cotización a "rechazada"
     *
     * @param Cotizacion $cotizacion
     * @param string|null $motivo
     * @return Cotizacion
     * @throws Exception
     */
    public function rechazar(Cotizacion $cotizacion, ?string $motivo = null): Cotizacion
    {
        if (!$cotizacion->puedeRechazarse()) {
            throw new Exception(
                "La cotización no puede ser rechazada. Estado actual: {$cotizacion->estado}"
            );
        }

        $cotizacion->update([
            'estado' => 'rechazada',
            'motivo_rechazo' => $motivo,
            'fecha_rechazo' => now()
        ]);

        Log::info('Cotización rechazada', [
            'cotizacion_id' => $cotizacion->id,
            'numero_completo' => $cotizacion->numero_completo,
            'motivo' => $motivo
        ]);

        return $cotizacion->fresh();
    }

    /**
     * Duplicar una cotización existente
     *
     * @param Cotizacion $cotizacion
     * @param array $overrides Campos a sobreescribir
     * @return Cotizacion
     */
    public function duplicar(Cotizacion $cotizacion, array $overrides = []): Cotizacion
    {
        $datos = [
            'company_id' => $cotizacion->company_id,
            'branch_id' => $cotizacion->branch_id,
            'serie' => $overrides['serie'] ?? $cotizacion->serie,
            'fecha_emision' => $overrides['fecha_emision'] ?? now()->toDateString(),
            'dias_validez' => $overrides['dias_validez'] ?? $cotizacion->dias_validez,
            'moneda' => $cotizacion->moneda,
            'tipo_operacion' => $cotizacion->tipo_operacion,
            'forma_pago_tipo' => $cotizacion->forma_pago_tipo,
            'forma_pago_cuotas' => $cotizacion->forma_pago_cuotas,
            'client' => [
                'tipo_documento' => $cotizacion->client->tipo_documento,
                'numero_documento' => $cotizacion->client->numero_documento,
                'razon_social' => $cotizacion->client->razon_social,
                'nombre_comercial' => $cotizacion->client->nombre_comercial,
                'direccion' => $cotizacion->client->direccion,
                'ubigeo' => $cotizacion->client->ubigeo,
                'distrito' => $cotizacion->client->distrito,
                'provincia' => $cotizacion->client->provincia,
                'departamento' => $cotizacion->client->departamento,
                'telefono' => $cotizacion->client->telefono,
                'email' => $cotizacion->client->email,
            ],
            'detalles' => $this->prepararDetallesParaDuplicar($cotizacion->detalles),
            'condiciones' => $cotizacion->condiciones,
            'notas' => $cotizacion->notas,
            'contacto_cliente' => $cotizacion->contacto_cliente,
            'telefono_contacto' => $cotizacion->telefono_contacto,
            'email_contacto' => $cotizacion->email_contacto,
            'observaciones' => "Duplicado de {$cotizacion->numero_completo}",
            'usuario_creacion' => $overrides['usuario_creacion'] ?? $cotizacion->usuario_creacion,
        ];

        return $this->crear($datos);
    }

    /**
     * Preparar detalles para duplicar (remover campos calculados)
     */
    protected function prepararDetallesParaDuplicar(array $detalles): array
    {
        return array_map(function ($detalle) {
            return [
                'codigo' => $detalle['codigo'] ?? null,
                'codigo_producto_sunat' => $detalle['codigo_producto_sunat'] ?? null,
                'descripcion' => $detalle['descripcion'],
                'unidad' => $detalle['unidad'] ?? 'NIU',
                'cantidad' => $detalle['cantidad'],
                'mto_valor_unitario' => $detalle['mto_valor_unitario'] ?? null,
                'mto_precio_unitario' => $detalle['mto_precio_unitario'] ?? null,
                'tip_afe_igv' => $detalle['tip_afe_igv'] ?? '10',
                'porcentaje_igv' => $detalle['porcentaje_igv'] ?? 18,
                'descuentos' => $detalle['descuentos'] ?? null,
            ];
        }, $detalles);
    }

    /**
     * Marcar cotizaciones vencidas
     *
     * @param int|null $companyId
     * @return int Número de cotizaciones marcadas
     */
    public function marcarVencidas(?int $companyId = null): int
    {
        $query = Cotizacion::vencidas();

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $cotizacionesVencidas = $query->get();
        $count = 0;

        foreach ($cotizacionesVencidas as $cotizacion) {
            $cotizacion->update(['estado' => 'vencida']);
            $count++;
        }

        if ($count > 0) {
            Log::info("Se marcaron {$count} cotizaciones como vencidas", [
                'company_id' => $companyId
            ]);
        }

        return $count;
    }

    /**
     * Obtener cotizaciones pendientes de conversión
     *
     * @param int $companyId
     * @param int|null $branchId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function obtenerPendientesConversion(int $companyId, ?int $branchId = null)
    {
        $query = Cotizacion::with(['company', 'branch', 'client'])
            ->where('company_id', $companyId)
            ->pendientesConversion()
            ->orderBy('fecha_emision', 'desc');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get();
    }

    /**
     * Generar PDF de la cotización
     *
     * @param Cotizacion $cotizacion
     * @param string $formato 'a4' o 'ticket'
     * @return string Path del PDF generado
     */
    public function generarPdf(Cotizacion $cotizacion, string $formato = 'a4'): string
    {
        return $this->pdfService->generateCotizacionPdf($cotizacion, $formato);
    }

    /**
     * Obtener siguiente correlativo para cotizaciones
     *
     * @param int $branchId
     * @param string $serie
     * @return string
     */
    protected function getNextCorrelativo(int $branchId, string $serie): string
    {
        $ultimo = Cotizacion::where('branch_id', $branchId)
            ->where('serie', $serie)
            ->max('correlativo');

        $siguiente = $ultimo ? ((int) $ultimo + 1) : 1;

        return str_pad($siguiente, 8, '0', STR_PAD_LEFT);
    }

    /**
     * Crear o buscar cliente
     *
     * @param array $clientData
     * @return Client
     */
    protected function getOrCreateClient(array $clientData): Client
    {
        return Client::updateOrCreate(
            [
                'tipo_documento' => $clientData['tipo_documento'],
                'numero_documento' => $clientData['numero_documento'],
            ],
            [
                'razon_social' => $clientData['razon_social'],
                'nombre_comercial' => $clientData['nombre_comercial'] ?? null,
                'direccion' => $clientData['direccion'] ?? null,
                'ubigeo' => $clientData['ubigeo'] ?? null,
                'distrito' => $clientData['distrito'] ?? null,
                'provincia' => $clientData['provincia'] ?? null,
                'departamento' => $clientData['departamento'] ?? null,
                'telefono' => $clientData['telefono'] ?? null,
                'email' => $clientData['email'] ?? null,
            ]
        );
    }

    /**
     * Generar leyendas para la cotización
     */
    protected function generateLegends(float $total, string $moneda): array
    {
        $formatter = new \NumberFormatter('es_PE', \NumberFormatter::SPELLOUT);
        $entero = floor($total);
        $decimal = round(($total - $entero) * 100);

        $monedaTexto = $moneda === 'PEN' ? 'SOLES' : 'DÓLARES AMERICANOS';

        $textoTotal = strtoupper($formatter->format($entero)) . ' CON ' .
                      str_pad($decimal, 2, '0', STR_PAD_LEFT) . '/100 ' . $monedaTexto;

        return [
            [
                'code' => '1000',
                'value' => $textoTotal
            ]
        ];
    }

    /**
     * Generar hash único para la cotización
     */
    protected function generateHash(): string
    {
        return substr(md5(uniqid(mt_rand(), true)), 0, 20);
    }
}
