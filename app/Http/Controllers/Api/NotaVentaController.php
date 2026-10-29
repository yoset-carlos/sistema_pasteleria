<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HandlesPdfGeneration;
use App\Http\Requests\NotaVenta\StoreNotaVentaRequest;
use App\Http\Requests\NotaVenta\ConvertirNotaVentaRequest;
use App\Services\DocumentService;
use App\Services\FileService;
use App\Services\NotaVentaConversionService;
use App\Models\NotaVenta;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class NotaVentaController extends Controller
{
    use HandlesPdfGeneration;

    protected $documentService;
    protected $fileService;
    protected $conversionService;

    public function __construct(
        DocumentService $documentService,
        FileService $fileService,
        NotaVentaConversionService $conversionService
    ) {
        $this->documentService = $documentService;
        $this->fileService = $fileService;
        $this->conversionService = $conversionService;
    }

    /**
     * Listar Notas de Venta con filtros
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = NotaVenta::with(['company', 'branch', 'client']);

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

            if ($request->has('estado_conversion')) {
                $query->where('estado_conversion', $request->estado_conversion);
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

            // Ordenamiento por id descendente (último registrado primero)
            $query->orderBy('id', 'desc');

            // Paginación
            $perPage = $request->get('per_page', 15);
            $notasVenta = $query->paginate($perPage);

            // Optimizar respuesta para listado
            $data = collect($notasVenta->items())->map(function ($notaVenta) {
                return [
                    'id' => $notaVenta->id,
                    'company_id' => $notaVenta->company_id,
                    'branch_id' => $notaVenta->branch_id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'serie' => $notaVenta->serie,
                    'correlativo' => $notaVenta->correlativo,
                    'fecha_emision' => $notaVenta->fecha_emision,
                    'fecha_vencimiento' => $notaVenta->fecha_vencimiento,
                    'moneda' => $notaVenta->moneda,
                    'cliente' => [
                        'tipo_documento' => $notaVenta->client->tipo_documento ?? null,
                        'numero_documento' => $notaVenta->client->numero_documento ?? null,
                        'razon_social' => $notaVenta->client->razon_social ?? null,
                    ],
                    'totales' => [
                        'gravada' => (float) $notaVenta->mto_oper_gravadas,
                        'igv' => (float) $notaVenta->mto_igv,
                        'total' => (float) $notaVenta->mto_imp_venta,
                    ],
                    'archivos' => [
                        'pdf_existe' => !empty($notaVenta->ruta_pdf),
                    ],
                    'conversion' => [
                        'estado' => $notaVenta->estado_conversion ?? 'pendiente',
                        'documento_tipo' => $notaVenta->documento_convertido_tipo,
                        'documento_numero' => $notaVenta->numero_documento_convertido,
                    ],

                    'usuario_creacion' => $notaVenta->usuario_creacion,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'current_page' => $notasVenta->currentPage(),
                    'last_page' => $notasVenta->lastPage(),
                    'per_page' => $notasVenta->perPage(),
                    'total' => $notasVenta->total(),
                ],
                'message' => 'Notas de venta obtenidas correctamente'
            ]);

        } catch (\Exception $e) {
            Log::error('Error al listar notas de venta', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener las notas de venta',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Crear nueva Nota de Venta
     */
    public function store(StoreNotaVentaRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $notaVenta = $this->documentService->createNotaVenta($validated);

            // Cargar relaciones necesarias
            $notaVenta->load(['company', 'branch', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Nota de Venta creada exitosamente',
                'data' => [
                    'id' => $notaVenta->id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'serie' => $notaVenta->serie,
                    'correlativo' => $notaVenta->correlativo,
                    'fecha_emision' => $notaVenta->fecha_emision,
                    'fecha_vencimiento' => $notaVenta->fecha_vencimiento,
                    'hora_emision' => $notaVenta->hora_emision,
                    'tipo_doc' => $notaVenta->tipo_doc,
                    'moneda' => $notaVenta->moneda,
                    'tipo_cambio' => (float) $notaVenta->tipo_cambio,
                    'empresa' => [
                        'ruc' => $notaVenta->company->ruc,
                        'razon_social' => $notaVenta->company->razon_social,
                    ],
                    'sucursal' => [
                        'id' => $notaVenta->branch->id,
                        'codigo' => $notaVenta->branch->codigo,
                        'nombre' => $notaVenta->branch->nombre,
                    ],
                    'cliente' => [
                        'tipo_documento' => $notaVenta->client->tipo_documento,
                        'numero_documento' => $notaVenta->client->numero_documento,
                        'razon_social' => $notaVenta->client->razon_social,
                    ],
                    'totales' => [
                        'gravada' => (float) $notaVenta->mto_oper_gravadas,
                        'inafecta' => (float) $notaVenta->mto_oper_inafectas,
                        'exonerada' => (float) $notaVenta->mto_oper_exoneradas,
                        'gratuita' => (float) $notaVenta->mto_oper_gratuitas,
                        'igv' => (float) $notaVenta->mto_igv,
                        'total_impuestos' => (float) $notaVenta->mto_total_impuestos,
                        'total' => (float) $notaVenta->mto_imp_venta,
                    ],
                    'detalles' => $notaVenta->detalles ?? [],
                    'leyendas' => $notaVenta->leyendas ?? [],
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error al crear nota de venta', [
                'error' => $e->getMessage(),
                'data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al crear la nota de venta',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ver detalle de una Nota de Venta
     */
    public function show($id): JsonResponse
    {
        try {
            $notaVenta = NotaVenta::with(['company', 'branch', 'client'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $notaVenta->id,
                    'company_id' => $notaVenta->company_id,
                    'branch_id' => $notaVenta->branch_id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'serie' => $notaVenta->serie,
                    'correlativo' => $notaVenta->correlativo,
                    'fecha_emision' => $notaVenta->fecha_emision,
                    'fecha_vencimiento' => $notaVenta->fecha_vencimiento,
                    'hora_emision' => $notaVenta->hora_emision,
                    'tipo_doc' => $notaVenta->tipo_doc,
                    'moneda' => $notaVenta->moneda,
                    'tipo_cambio' => (float) $notaVenta->tipo_cambio,
                    'observaciones' => $notaVenta->observaciones,
                    'empresa' => [
                        'ruc' => $notaVenta->company->ruc,
                        'razon_social' => $notaVenta->company->razon_social,
                        'nombre_comercial' => $notaVenta->company->nombre_comercial,
                        'direccion' => $notaVenta->company->direccion,
                        'ubigeo' => $notaVenta->company->ubigeo,
                        'departamento' => $notaVenta->company->departamento,
                        'provincia' => $notaVenta->company->provincia,
                        'distrito' => $notaVenta->company->distrito,
                    ],
                    'sucursal' => [
                        'id' => $notaVenta->branch->id,
                        'codigo' => $notaVenta->branch->codigo,
                        'nombre' => $notaVenta->branch->nombre,
                        'direccion' => $notaVenta->branch->direccion,
                        'ubigeo' => $notaVenta->branch->ubigeo,
                        'departamento' => $notaVenta->branch->departamento,
                        'provincia' => $notaVenta->branch->provincia,
                        'distrito' => $notaVenta->branch->distrito,
                    ],
                    'cliente' => [
                        'tipo_documento' => $notaVenta->client->tipo_documento,
                        'numero_documento' => $notaVenta->client->numero_documento,
                        'razon_social' => $notaVenta->client->razon_social,
                        'direccion' => $notaVenta->client->direccion,
                        'email' => $notaVenta->client->email,
                        'telefono' => $notaVenta->client->telefono,
                    ],
                    'totales' => [
                        'gravada' => (float) $notaVenta->mto_oper_gravadas,
                        'inafecta' => (float) $notaVenta->mto_oper_inafectas,
                        'exonerada' => (float) $notaVenta->mto_oper_exoneradas,
                        'gratuita' => (float) $notaVenta->mto_oper_gratuitas,
                        'exportacion' => (float) $notaVenta->mto_oper_exportacion,
                        'igv' => (float) $notaVenta->mto_igv,
                        'isc' => (float) $notaVenta->mto_isc,
                        'icbper' => (float) $notaVenta->mto_icbper,
                        'otros_cargos' => (float) $notaVenta->mto_otros_cargos,
                        'total_impuestos' => (float) $notaVenta->mto_total_impuestos,
                        'valor_venta' => (float) $notaVenta->mto_valor_venta,
                        'precio_venta' => (float) $notaVenta->mto_precio_venta,
                        'descuentos' => (float) $notaVenta->mto_descuentos,
                        'total' => (float) $notaVenta->mto_imp_venta,
                        'redondeo' => (float) $notaVenta->mto_redondeo,
                    ],
                    'detalles' => $notaVenta->detalles ?? [],
                    'leyendas' => $notaVenta->leyendas ?? [],
                    'archivos' => [
                        'pdf' => $notaVenta->ruta_pdf,
                        'pdf_existe' => !empty($notaVenta->ruta_pdf),
                    ],
                    'conversion' => [
                        'estado' => $notaVenta->estado_conversion ?? 'pendiente',
                        'documento_tipo' => $notaVenta->documento_convertido_tipo,
                        'documento_id' => $notaVenta->documento_convertido_id,
                        'documento_numero' => $notaVenta->numero_documento_convertido,
                        'fecha' => $notaVenta->fecha_conversion,
                    ],
                    'created_at' => $notaVenta->created_at,
                    'updated_at' => $notaVenta->updated_at,
                ],
                'message' => 'Nota de venta obtenida correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Nota de Venta no encontrada',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Actualizar Nota de Venta
     */
    public function update(StoreNotaVentaRequest $request, $id): JsonResponse
    {
        try {
            $validated = $request->validated();

            $notaVenta = $this->documentService->updateNotaVenta($id, $validated);

            // Cargar relaciones necesarias
            $notaVenta->load(['company', 'branch', 'client']);

            return response()->json([
                'success' => true,
                'message' => 'Nota de Venta actualizada exitosamente',
                'data' => [
                    'id' => $notaVenta->id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'serie' => $notaVenta->serie,
                    'correlativo' => $notaVenta->correlativo,
                    'fecha_emision' => $notaVenta->fecha_emision,
                    'fecha_vencimiento' => $notaVenta->fecha_vencimiento,
                    'hora_emision' => $notaVenta->hora_emision,
                    'tipo_doc' => $notaVenta->tipo_doc,
                    'moneda' => $notaVenta->moneda,
                    'tipo_cambio' => (float) $notaVenta->tipo_cambio,
                    'empresa' => [
                        'ruc' => $notaVenta->company->ruc,
                        'razon_social' => $notaVenta->company->razon_social,
                    ],
                    'sucursal' => [
                        'id' => $notaVenta->branch->id,
                        'codigo' => $notaVenta->branch->codigo,
                        'nombre' => $notaVenta->branch->nombre,
                    ],
                    'cliente' => [
                        'tipo_documento' => $notaVenta->client->tipo_documento,
                        'numero_documento' => $notaVenta->client->numero_documento,
                        'razon_social' => $notaVenta->client->razon_social,
                    ],
                    'totales' => [
                        'gravada' => (float) $notaVenta->mto_oper_gravadas,
                        'inafecta' => (float) $notaVenta->mto_oper_inafectas,
                        'exonerada' => (float) $notaVenta->mto_oper_exoneradas,
                        'gratuita' => (float) $notaVenta->mto_oper_gratuitas,
                        'igv' => (float) $notaVenta->mto_igv,
                        'total_impuestos' => (float) $notaVenta->mto_total_impuestos,
                        'total' => (float) $notaVenta->mto_imp_venta,
                    ],
                    'detalles' => $notaVenta->detalles ?? [],
                    'leyendas' => $notaVenta->leyendas ?? [],
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error al actualizar nota de venta', [
                'id' => $id,
                'error' => $e->getMessage(),
                'data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la nota de venta',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Eliminar Nota de Venta (soft delete)
     */
    public function destroy($id): JsonResponse
    {
        try {
            $notaVenta = NotaVenta::findOrFail($id);

            // Verificar que no esté convertida
            if ($notaVenta->estaConvertida()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar una nota de venta que ya fue convertida a documento.',
                ], 400);
            }

            $notaVenta->delete();

            return response()->json([
                'success' => true,
                'message' => 'Nota de Venta eliminada exitosamente',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la nota de venta',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generar PDF
     */
    public function generatePdf($id, Request $request): JsonResponse
    {
        try {
            $notaVenta = NotaVenta::with(['company', 'branch', 'client'])
                ->findOrFail($id);

            return $this->generateDocumentPdf($notaVenta, 'nota-venta', $request);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar PDF',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Descargar PDF
     */
    public function downloadPdf($id, Request $request)
    {
        try {
            $notaVenta = NotaVenta::with(['company', 'branch', 'client'])
                ->findOrFail($id);

            return $this->downloadDocumentPdf($notaVenta, $request);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al descargar PDF',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // CONVERSIÓN A FACTURA/BOLETA
    // ============================================

    /**
     * Convertir Nota de Venta a Factura o Boleta
     */
    public function convertir(ConvertirNotaVentaRequest $request, $id): JsonResponse
    {
        try {
            $notaVenta = NotaVenta::with(['company', 'branch', 'client'])
                ->findOrFail($id);

            $options = $request->validated();
            $resultado = $this->conversionService->convertir($notaVenta, $options);

            $tipoDocNombre = $options['tipo_documento'] === '01' ? 'Factura' : 'Boleta';

            return response()->json([
                'success' => true,
                'message' => "Nota de venta convertida exitosamente a {$tipoDocNombre} {$resultado['documento_generado']['numero_completo']}",
                'data' => $resultado
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error al convertir nota de venta', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al convertir la nota de venta',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Revertir conversión de Nota de Venta
     */
    public function revertirConversion($id): JsonResponse
    {
        try {
            $notaVenta = NotaVenta::findOrFail($id);

            $resultado = $this->conversionService->revertirConversion($notaVenta);

            return response()->json([
                'success' => true,
                'message' => $resultado['message'],
                'data' => $resultado
            ]);

        } catch (\Exception $e) {
            Log::error('Error al revertir conversión', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al revertir la conversión',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Listar Notas de Venta pendientes de conversión
     */
    public function pendientesConversion(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');
            $branchId = $request->get('branch_id');

            $notasVenta = $this->conversionService->obtenerPendientesConversion(
                $companyId,
                $branchId
            );

            $data = $notasVenta->map(function ($notaVenta) {
                return [
                    'id' => $notaVenta->id,
                    'company_id' => $notaVenta->company_id,
                    'branch_id' => $notaVenta->branch_id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'fecha_emision' => $notaVenta->fecha_emision,
                    'moneda' => $notaVenta->moneda,
                    'cliente' => [
                        'tipo_documento' => $notaVenta->client->tipo_documento ?? null,
                        'numero_documento' => $notaVenta->client->numero_documento ?? null,
                        'razon_social' => $notaVenta->client->razon_social ?? null,
                    ],
                    'totales' => [
                        'total' => (float) $notaVenta->mto_imp_venta,
                    ],
                    'puede_ser_factura' => ($notaVenta->client->tipo_documento ?? '') === '6',
                    'puede_ser_boleta' => true,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'total' => $data->count(),
                'message' => 'Notas de venta pendientes obtenidas correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener notas de venta pendientes',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener historial de conversiones
     */
    public function historialConversiones(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');
            $branchId = $request->get('branch_id');

            $historial = $this->conversionService->obtenerHistorialConversiones(
                $companyId,
                $branchId
            );

            return response()->json([
                'success' => true,
                'data' => $historial,
                'total' => $historial->count(),
                'message' => 'Historial de conversiones obtenido correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener historial de conversiones',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ver información de conversión de una nota de venta
     */
    public function verConversion($id): JsonResponse
    {
        try {
            $notaVenta = NotaVenta::with(['company', 'branch', 'client'])
                ->findOrFail($id);

            $data = [
                'nota_venta' => [
                    'id' => $notaVenta->id,
                    'numero_completo' => $notaVenta->numero_completo,
                    'fecha_emision' => $notaVenta->fecha_emision,
                    'monto' => (float) $notaVenta->mto_imp_venta,
                ],
                'estado_conversion' => $notaVenta->estado_conversion,
                'puede_convertirse' => $notaVenta->puedeConvertirse(),
            ];

            if ($notaVenta->estaConvertida()) {
                $data['documento_convertido'] = [
                    'tipo' => $notaVenta->documento_convertido_tipo,
                    'id' => $notaVenta->documento_convertido_id,
                    'numero_completo' => $notaVenta->numero_documento_convertido,
                ];
                $data['conversion'] = [
                    'fecha' => $notaVenta->fecha_conversion,
                    'usuario' => $notaVenta->usuario_conversion,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'Información de conversión obtenida correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Nota de venta no encontrada',
                'error' => $e->getMessage(),
            ], 404);
        }
    }
}
