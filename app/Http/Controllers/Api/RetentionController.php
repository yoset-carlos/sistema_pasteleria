<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HandlesPdfGeneration;
use App\Services\DocumentService;
use App\Services\FileService;
use App\Services\PlazoSunatService;
use App\Models\Retention;
use App\Http\Requests\StoreRetentionRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class RetentionController extends Controller
{
    use HandlesPdfGeneration;
    
    protected $documentService;
    protected $fileService;

    public function __construct(DocumentService $documentService, FileService $fileService)
    {
        $this->documentService = $documentService;
        $this->fileService = $fileService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $query = Retention::with(['company', 'branch', 'proveedor']);

            // Filtros
            if ($request->has('company_id')) {
                $query->where('company_id', $request->company_id);
            }

            if ($request->has('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }

            if ($request->has('estado_sunat')) {
                $query->where('estado_sunat', $request->estado_sunat);
            }

            if ($request->has('fecha_desde') && $request->has('fecha_hasta')) {
                $query->whereBetween('fecha_emision', [
                    $request->fecha_desde,
                    $request->fecha_hasta
                ]);
            }

            if ($request->has('serie')) {
                $query->where('serie', $request->serie);
            }

            if ($request->has('proveedor_id')) {
                $query->where('proveedor_id', $request->proveedor_id);
            }

            if ($request->has('moneda')) {
                $query->where('moneda', $request->moneda);
            }

            // Filtro por número (búsqueda parcial)
            if ($request->has('numero')) {
                $query->where('numero_completo', 'like', '%' . $request->numero . '%');
            }

            // Búsqueda de texto en múltiples campos (para búsqueda en tiempo real)
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('numero_completo', 'like', "%{$search}%")
                      ->orWhere('serie', 'like', "%{$search}%")
                      ->orWhereHas('proveedor', function ($q2) use ($search) {
                          $q2->where('razon_social', 'like', "%{$search}%")
                             ->orWhere('numero_documento', 'like', "%{$search}%")
                             ->orWhere('direccion', 'like', "%{$search}%");
                      });
                });
            }

            $perPage = $request->get('per_page', 15);
            $retentions = $query->orderBy('id', 'desc')->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $retentions
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener las retenciones: ' . $e->getMessage()
            ], 500);
        }
    }

    public function store(StoreRetentionRequest $request): JsonResponse
    {
        try {
            $retention = $this->documentService->createRetention($request->validated());
            
            return response()->json([
                'success' => true,
                'message' => 'Comprobante de retención creado exitosamente',
                'data' => $retention->load(['company', 'branch', 'proveedor'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el comprobante de retención: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $retention = Retention::with(['company', 'branch', 'proveedor'])->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $retention
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Comprobante de retención no encontrado'
            ], 404);
        }
    }

    public function sendToSunat($id): JsonResponse
    {
        try {
            $retention = Retention::with(['company', 'proveedor'])->findOrFail($id);

            // Validar que no haya sido ACEPTADO (permitir reenvío de RECHAZADOS y PENDIENTES)
            if ($retention->estado_sunat === 'ACEPTADO') {
                return response()->json([
                    'success' => false,
                    'message' => 'El comprobante de retención ya fue aceptado por SUNAT'
                ], 400);
            }

            // Validar plazo de envío (7 días calendario para retenciones)
            $plazoService = app(PlazoSunatService::class);
            $validacionPlazo = $plazoService->validarPlazo('20', $retention->fecha_emision);

            if (!$validacionPlazo['puede_enviar']) {
                return response()->json([
                    'success' => false,
                    'message' => $validacionPlazo['mensaje'],
                    'data' => [
                        'id' => $retention->id,
                        'numero_completo' => $retention->numero_completo ?? $retention->serie . '-' . $retention->correlativo,
                        'fecha_emision' => $retention->fecha_emision,
                        'dias_transcurridos' => $validacionPlazo['dias_transcurridos'],
                        'plazo_maximo' => $validacionPlazo['plazo_maximo'],
                        'fecha_limite' => $validacionPlazo['fecha_limite'],
                    ],
                    'error_code' => 'PLAZO_VENCIDO'
                ], 400);
            }

            // Advertencia si está próximo a vencer
            $advertenciaPlazo = $validacionPlazo['advertencia'];

            $result = $this->documentService->sendRetentionToSunat($retention);

            return response()->json([
                'success' => true,
                'message' => 'Comprobante de retención enviado a SUNAT',
                'data' => $result,
                'advertencia_plazo' => $advertenciaPlazo
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar a SUNAT: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function downloadXml($id)
    {
        try {
            $retention = Retention::findOrFail($id);
            return $this->fileService->downloadXml($retention, 'retention');

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al descargar XML: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadCdr($id)
    {
        try {
            $retention = Retention::findOrFail($id);
            return $this->fileService->downloadCdr($retention, 'retention');

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al descargar CDR: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadPdf(Request $request, $id)
    {
        try {
            $retention = Retention::with(['company'])->findOrFail($id);
            return $this->downloadDocumentPdf($retention, $request);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al descargar PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    public function generatePdf(Request $request, $id): JsonResponse
    {
        try {
            $retention = Retention::with(['company'])->findOrFail($id);
            return $this->generateDocumentPdf($retention, 'retention', $request);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar PDF de retención',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}