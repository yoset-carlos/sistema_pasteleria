<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HandlesPdfGeneration;
use App\Http\Requests\Cotizacion\StoreCotizacionRequest;
use App\Http\Requests\Cotizacion\ConvertirCotizacionRequest;
use App\Services\CotizacionService;
use App\Services\FileService;
use App\Models\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class CotizacionController extends Controller
{
    use HandlesPdfGeneration;

    protected CotizacionService $cotizacionService;
    protected FileService $fileService;

    public function __construct(
        CotizacionService $cotizacionService,
        FileService $fileService
    ) {
        $this->cotizacionService = $cotizacionService;
        $this->fileService = $fileService;
    }

    /**
     * Listar Cotizaciones con filtros
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Cotizacion::with(['company', 'branch', 'client']);

            // Filtros por company_id y branch_id (query params)
            if ($request->has('company_id')) {
                $query->where('company_id', $request->company_id);
            }

            if ($request->has('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }

            // Filtros adicionales
            if ($request->has('client_id')) {
                $query->where('client_id', $request->client_id);
            }

            if ($request->has('fecha_desde') && $request->has('fecha_hasta')) {
                $query->byDateRange($request->fecha_desde, $request->fecha_hasta);
            }

            if ($request->has('serie')) {
                $query->where('serie', $request->serie);
            }

            if ($request->has('numero')) {
                $query->where('numero_completo', 'like', '%' . $request->numero . '%');
            }

            if ($request->has('estado')) {
                $query->byEstado($request->estado);
            }

            if ($request->has('moneda')) {
                $query->where('moneda', $request->moneda);
            }

            // Búsqueda de texto en múltiples campos (para búsqueda en tiempo real)
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('numero_completo', 'like', "%{$search}%")
                      ->orWhere('serie', 'like', "%{$search}%")
                      ->orWhereHas('client', function ($q2) use ($search) {
                          $q2->where('razon_social', 'like', "%{$search}%")
                             ->orWhere('numero_documento', 'like', "%{$search}%")
                             ->orWhere('direccion', 'like', "%{$search}%");
                      });
                });
            }

            // Filtros especiales
            if ($request->boolean('solo_vigentes')) {
                $query->vigentes();
            }

            if ($request->boolean('solo_vencidas')) {
                $query->vencidas();
            }

            if ($request->boolean('pendientes_conversion')) {
                $query->pendientesConversion();
            }

            // Ordenamiento por id descendente (último registrado primero)
            $query->orderBy('id', 'desc');

            // Paginación
            $perPage = $request->get('per_page', 15);
            $cotizaciones = $query->paginate($perPage);

            // Optimizar respuesta para listado
            $data = collect($cotizaciones->items())->map(function ($cotizacion) {
                return [
                    'id' => $cotizacion->id,
                    'company_id' => $cotizacion->company_id,
                    'branch_id' => $cotizacion->branch_id,
                    'numero_completo' => $cotizacion->numero_completo,
                    'serie' => $cotizacion->serie,
                    'correlativo' => $cotizacion->correlativo,
                    'fecha_emision' => $cotizacion->fecha_emision->format('Y-m-d'),
                    'fecha_validez' => $cotizacion->fecha_validez?->format('Y-m-d'),
                    'dias_validez' => $cotizacion->dias_validez,
                    'dias_restantes' => $cotizacion->dias_restantes,
                    'moneda' => $cotizacion->moneda,
                    'estado' => $cotizacion->estado,
                    'estado_color' => $cotizacion->estado_color,
                    'esta_vigente' => $cotizacion->esta_vigente,
                    'cliente' => [
                        'tipo_documento' => $cotizacion->client->tipo_documento ?? null,
                        'numero_documento' => $cotizacion->client->numero_documento ?? null,
                        'razon_social' => $cotizacion->client->razon_social ?? null,
                    ],
                    'totales' => [
                        'gravada' => (float) $cotizacion->mto_oper_gravadas,
                        'igv' => (float) $cotizacion->mto_igv,
                        'total' => (float) $cotizacion->mto_imp_venta,
                    ],
                    'archivos' => [
                        'pdf_existe' => !empty($cotizacion->pdf_path),
                    ],
                    'conversion' => $cotizacion->estaConvertida() ? [
                        'documento_tipo' => $cotizacion->documento_convertido_tipo,
                        'documento_numero' => $cotizacion->numero_documento_convertido,
                        'fecha' => $cotizacion->fecha_conversion?->format('Y-m-d H:i:s'),
                    ] : null,

                    'usuario_creacion' => $cotizacion->usuario_creacion,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'current_page' => $cotizaciones->currentPage(),
                    'last_page' => $cotizaciones->lastPage(),
                    'per_page' => $cotizaciones->perPage(),
                    'total' => $cotizaciones->total(),
                ],
                'message' => 'Cotizaciones obtenidas correctamente'
            ]);

        } catch (\Exception $e) {
            Log::error('Error al listar cotizaciones', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener las cotizaciones',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Crear nueva Cotización
     */
    public function store(StoreCotizacionRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $cotizacion = $this->cotizacionService->crear($validated);

            // Cargar relaciones necesarias
            $cotizacion->load(['company', 'branch', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Cotización creada exitosamente',
                'data' => $this->formatCotizacionResponse($cotizacion),
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error al crear cotización', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al crear la cotización',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mostrar detalle de una Cotización
     */
    public function show($id): JsonResponse
    {
        try {
            $cotizacion = Cotizacion::with(['company', 'branch', 'client'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $this->formatCotizacionResponse($cotizacion),
                'message' => 'Cotización obtenida correctamente'
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener cotización', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener la cotización',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Actualizar una Cotización
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $cotizacion = Cotizacion::findOrFail($id);

            $data = $request->all();

            $cotizacion = $this->cotizacionService->actualizar($cotizacion, $data);

            $cotizacion->load(['company', 'branch', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Cotización actualizada exitosamente',
                'data' => $this->formatCotizacionResponse($cotizacion),
            ]);

        } catch (\Exception $e) {
            Log::error('Error al actualizar cotización', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la cotización',
                'error' => $e->getMessage(),
            ], $e->getCode() === 400 ? 400 : 500);
        }
    }

    /**
     * Eliminar una Cotización (soft delete)
     */
    public function destroy($id): JsonResponse
    {
        try {
            $cotizacion = Cotizacion::findOrFail($id);

            if ($cotizacion->estaConvertida()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar una cotización que ya fue convertida a documento.',
                ], 400);
            }

            $cotizacion->delete();

            return response()->json([
                'success' => true,
                'message' => 'Cotización eliminada exitosamente',
            ]);

        } catch (\Exception $e) {
            Log::error('Error al eliminar cotización', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la cotización',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Convertir cotización a Factura o Boleta
     */
    public function convertir(ConvertirCotizacionRequest $request, $id): JsonResponse
    {
        try {
            $cotizacion = Cotizacion::with(['company', 'branch', 'client'])
                ->findOrFail($id);

            $resultado = $this->cotizacionService->convertir(
                $cotizacion,
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => "Cotización convertida a {$resultado['documento_generado']['tipo']} exitosamente",
                'data' => $resultado,
            ]);

        } catch (\Exception $e) {
            Log::error('Error al convertir cotización', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al convertir la cotización',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Cambiar estado a "enviada"
     */
    public function enviar($id): JsonResponse
    {
        try {
            $cotizacion = Cotizacion::findOrFail($id);

            $cotizacion = $this->cotizacionService->enviar($cotizacion);

            return response()->json([
                'success' => true,
                'message' => 'Cotización marcada como enviada',
                'data' => [
                    'id' => $cotizacion->id,
                    'numero_completo' => $cotizacion->numero_completo,
                    'estado' => $cotizacion->estado,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar la cotización',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Cambiar estado a "aceptada"
     */
    public function aceptar($id): JsonResponse
    {
        try {
            $cotizacion = Cotizacion::findOrFail($id);

            $cotizacion = $this->cotizacionService->aceptar($cotizacion);

            return response()->json([
                'success' => true,
                'message' => 'Cotización aceptada',
                'data' => [
                    'id' => $cotizacion->id,
                    'numero_completo' => $cotizacion->numero_completo,
                    'estado' => $cotizacion->estado,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al aceptar la cotización',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Cambiar estado a "rechazada"
     */
    public function rechazar(Request $request, $id): JsonResponse
    {
        try {
            $cotizacion = Cotizacion::findOrFail($id);

            $cotizacion = $this->cotizacionService->rechazar(
                $cotizacion,
                $request->input('motivo')
            );

            return response()->json([
                'success' => true,
                'message' => 'Cotización rechazada',
                'data' => [
                    'id' => $cotizacion->id,
                    'numero_completo' => $cotizacion->numero_completo,
                    'estado' => $cotizacion->estado,
                    'motivo_rechazo' => $cotizacion->motivo_rechazo,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al rechazar la cotización',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Duplicar una cotización
     */
    public function duplicar(Request $request, $id): JsonResponse
    {
        try {
            $cotizacion = Cotizacion::with(['client'])
                ->findOrFail($id);

            $options = $request->only(['serie', 'fecha_emision', 'dias_validez', 'usuario_creacion', 'company_id', 'branch_id']);

            $nuevaCotizacion = $this->cotizacionService->duplicar($cotizacion, $options);

            $nuevaCotizacion->load(['company', 'branch', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Cotización duplicada exitosamente',
                'data' => $this->formatCotizacionResponse($nuevaCotizacion),
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al duplicar la cotización',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener cotizaciones pendientes de conversión
     */
    public function pendientesConversion(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');
            $branchId = $request->get('branch_id');

            $cotizaciones = $this->cotizacionService->obtenerPendientesConversion(
                $companyId,
                $branchId
            );

            $data = $cotizaciones->map(function ($cotizacion) {
                return [
                    'id' => $cotizacion->id,
                    'company_id' => $cotizacion->company_id,
                    'branch_id' => $cotizacion->branch_id,
                    'numero_completo' => $cotizacion->numero_completo,
                    'fecha_emision' => $cotizacion->fecha_emision->format('Y-m-d'),
                    'fecha_validez' => $cotizacion->fecha_validez?->format('Y-m-d'),
                    'dias_restantes' => $cotizacion->dias_restantes,
                    'moneda' => $cotizacion->moneda,
                    'monto' => (float) $cotizacion->mto_imp_venta,
                    'cliente' => [
                        'tipo_documento' => $cotizacion->client->tipo_documento ?? null,
                        'numero_documento' => $cotizacion->client->numero_documento ?? null,
                        'razon_social' => $cotizacion->client->razon_social ?? null,
                    ],
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'total' => $data->count(),
                'message' => 'Cotizaciones pendientes obtenidas correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener cotizaciones pendientes',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener cotizaciones vigentes (próximas a vencer)
     */
    public function vigentes(Request $request): JsonResponse
    {
        try {
            $query = Cotizacion::with(['company', 'branch', 'client'])
                ->vigentes()
                ->orderBy('id', 'desc');

            // Filtros por company_id y branch_id
            if ($request->has('company_id')) {
                $query->where('company_id', $request->company_id);
            }

            if ($request->has('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }

            // Filtrar por días restantes
            if ($request->has('dias_max')) {
                $query->whereDate('fecha_validez', '<=', now()->addDays($request->dias_max));
            }

            $cotizaciones = $query->get();

            $data = $cotizaciones->map(function ($cotizacion) {
                return [
                    'id' => $cotizacion->id,
                    'company_id' => $cotizacion->company_id,
                    'branch_id' => $cotizacion->branch_id,
                    'numero_completo' => $cotizacion->numero_completo,
                    'fecha_emision' => $cotizacion->fecha_emision->format('Y-m-d'),
                    'fecha_validez' => $cotizacion->fecha_validez?->format('Y-m-d'),
                    'dias_restantes' => $cotizacion->dias_restantes,
                    'estado' => $cotizacion->estado,
                    'moneda' => $cotizacion->moneda,
                    'monto' => (float) $cotizacion->mto_imp_venta,
                    'cliente' => [
                        'numero_documento' => $cotizacion->client->numero_documento ?? null,
                        'razon_social' => $cotizacion->client->razon_social ?? null,
                    ],
                    'puede_convertirse' => $cotizacion->puedeConvertirse(),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'total' => $data->count(),
                'message' => 'Cotizaciones vigentes obtenidas correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener cotizaciones vigentes',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Marcar cotizaciones vencidas (para ejecutar via cron/scheduler)
     */
    public function marcarVencidas(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');

            $count = $this->cotizacionService->marcarVencidas($companyId);

            return response()->json([
                'success' => true,
                'message' => "Se marcaron {$count} cotizaciones como vencidas",
                'cotizaciones_vencidas' => $count,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al marcar cotizaciones vencidas',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Descargar PDF de cotización
     */
    public function descargarPdf($id, Request $request): mixed
    {
        try {
            $cotizacion = Cotizacion::with(['company', 'branch', 'client'])
                ->findOrFail($id);

            $formato = $request->get('formato', 'a4');

            // Generar o recuperar PDF
            $pdfPath = $this->cotizacionService->generarPdf($cotizacion, $formato);

            if (!file_exists($pdfPath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El archivo PDF no existe',
                ], 404);
            }

            $filename = "Cotizacion_{$cotizacion->numero_completo}.pdf";

            return response()->download($pdfPath, $filename, [
                'Content-Type' => 'application/pdf',
            ]);

        } catch (\Exception $e) {
            Log::error('Error al descargar PDF de cotización', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al generar el PDF',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de cotizaciones
     */
    public function estadisticas(Request $request): JsonResponse
    {
        try {
            $query = Cotizacion::query();

            // Filtros por company_id y branch_id
            if ($request->has('company_id')) {
                $query->where('company_id', $request->company_id);
            }

            if ($request->has('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }

            // Filtro de fecha
            $fechaDesde = $request->get('fecha_desde', now()->startOfMonth()->toDateString());
            $fechaHasta = $request->get('fecha_hasta', now()->toDateString());
            $query->byDateRange($fechaDesde, $fechaHasta);

            // Calcular estadísticas
            $total = (clone $query)->count();
            $convertidas = (clone $query)->where('estado', 'convertida')->count();
            $aceptadas = (clone $query)->where('estado', 'aceptada')->count();
            $rechazadas = (clone $query)->where('estado', 'rechazada')->count();
            $vencidas = (clone $query)->where('estado', 'vencida')->count();
            $pendientes = (clone $query)->whereIn('estado', ['borrador', 'enviada'])->count();

            $montoTotal = (clone $query)->sum('mto_imp_venta');
            $montoConvertido = (clone $query)->where('estado', 'convertida')->sum('mto_imp_venta');

            $tasaConversion = $total > 0 ? round(($convertidas / $total) * 100, 2) : 0;

            return response()->json([
                'success' => true,
                'data' => [
                    'periodo' => [
                        'desde' => $fechaDesde,
                        'hasta' => $fechaHasta,
                    ],
                    'cantidades' => [
                        'total' => $total,
                        'convertidas' => $convertidas,
                        'aceptadas' => $aceptadas,
                        'rechazadas' => $rechazadas,
                        'vencidas' => $vencidas,
                        'pendientes' => $pendientes,
                    ],
                    'montos' => [
                        'total_cotizado' => (float) $montoTotal,
                        'total_convertido' => (float) $montoConvertido,
                    ],
                    'metricas' => [
                        'tasa_conversion' => $tasaConversion,
                    ],
                ],
                'message' => 'Estadísticas obtenidas correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Formatear respuesta de cotización completa
     */
    protected function formatCotizacionResponse(Cotizacion $cotizacion): array
    {
        return [
            'id' => $cotizacion->id,
            'company_id' => $cotizacion->company_id,
            'branch_id' => $cotizacion->branch_id,
            'numero_completo' => $cotizacion->numero_completo,
            'serie' => $cotizacion->serie,
            'correlativo' => $cotizacion->correlativo,
            'tipo_documento' => $cotizacion->tipo_documento,
            'fecha_emision' => $cotizacion->fecha_emision->format('Y-m-d'),
            'fecha_validez' => $cotizacion->fecha_validez?->format('Y-m-d'),
            'dias_validez' => $cotizacion->dias_validez,
            'dias_restantes' => $cotizacion->dias_restantes,
            'esta_vigente' => $cotizacion->esta_vigente,
            'moneda' => $cotizacion->moneda,
            'tipo_operacion' => $cotizacion->tipo_operacion,
            'estado' => $cotizacion->estado,
            'estado_color' => $cotizacion->estado_color,
            'forma_pago' => [
                'tipo' => $cotizacion->forma_pago_tipo,
                'cuotas' => $cotizacion->forma_pago_cuotas,
            ],
            'empresa' => [
                'id' => $cotizacion->company->id,
                'ruc' => $cotizacion->company->ruc,
                'razon_social' => $cotizacion->company->razon_social,
            ],
            'sucursal' => [
                'id' => $cotizacion->branch->id,
                'codigo' => $cotizacion->branch->codigo ?? null,
                'nombre' => $cotizacion->branch->nombre ?? 'Principal',
            ],
            'cliente' => [
                'id' => $cotizacion->client->id ?? null,
                'tipo_documento' => $cotizacion->client->tipo_documento ?? null,
                'numero_documento' => $cotizacion->client->numero_documento ?? null,
                'razon_social' => $cotizacion->client->razon_social ?? null,
                'direccion' => $cotizacion->client->direccion ?? null,
                'email' => $cotizacion->client->email ?? null,
                'telefono' => $cotizacion->client->telefono ?? null,
            ],
            'contacto' => [
                'nombre' => $cotizacion->contacto_cliente,
                'telefono' => $cotizacion->telefono_contacto,
                'email' => $cotizacion->email_contacto,
            ],
            'detalles' => $cotizacion->detalles,
            'totales' => [
                'valor_venta' => (float) $cotizacion->valor_venta,
                'mto_oper_gravadas' => (float) $cotizacion->mto_oper_gravadas,
                'mto_oper_exoneradas' => (float) $cotizacion->mto_oper_exoneradas,
                'mto_oper_inafectas' => (float) $cotizacion->mto_oper_inafectas,
                'mto_oper_gratuitas' => (float) $cotizacion->mto_oper_gratuitas,
                'mto_igv' => (float) $cotizacion->mto_igv,
                'mto_isc' => (float) $cotizacion->mto_isc,
                'mto_icbper' => (float) $cotizacion->mto_icbper,
                'total_impuestos' => (float) $cotizacion->total_impuestos,
                'sub_total' => (float) $cotizacion->sub_total,
                'mto_descuentos' => (float) $cotizacion->mto_descuentos,
                'mto_imp_venta' => (float) $cotizacion->mto_imp_venta,
            ],
            'leyendas' => $cotizacion->leyendas,
            'condiciones' => $cotizacion->condiciones,
            'notas' => $cotizacion->notas,
            'observaciones' => $cotizacion->observaciones,
            'datos_adicionales' => $cotizacion->datos_adicionales,
            'archivos' => [
                'pdf_path' => $cotizacion->pdf_path,
            ],
            'conversion' => $cotizacion->estaConvertida() ? [
                'documento_tipo' => $cotizacion->documento_convertido_tipo,
                'documento_id' => $cotizacion->documento_convertido_id,
                'documento_numero' => $cotizacion->numero_documento_convertido,
                'fecha' => $cotizacion->fecha_conversion?->format('Y-m-d H:i:s'),
                'usuario' => $cotizacion->usuario_conversion,
            ] : null,
            'puede_editarse' => $cotizacion->puedeEditarse(),
            'puede_convertirse' => $cotizacion->puedeConvertirse(),
            'puede_enviarse' => $cotizacion->puedeEnviarse(),
            'puede_aceptarse' => $cotizacion->puedeAceptarse(),
            'puede_rechazarse' => $cotizacion->puedeRechazarse(),
            'auditoria' => [
                'usuario_creacion' => $cotizacion->usuario_creacion,
                'codigo_hash' => $cotizacion->codigo_hash,
                'created_at' => $cotizacion->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $cotizacion->updated_at?->format('Y-m-d H:i:s'),
            ],
        ];
    }
}
