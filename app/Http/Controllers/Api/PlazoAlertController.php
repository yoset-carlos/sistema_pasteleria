<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PlazoAlertService;
use App\Services\PlazoSunatService;
use App\Models\PlazoAlert;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class PlazoAlertController extends Controller
{
    protected PlazoAlertService $alertService;
    protected PlazoSunatService $plazoService;

    public function __construct(PlazoAlertService $alertService, PlazoSunatService $plazoService)
    {
        $this->alertService = $alertService;
        $this->plazoService = $plazoService;
    }

    /**
     * Obtener alertas de plazos activas
     *
     * GET /api/v1/alertas-plazo
     *     ?company_id=1
     *     &nivel=urgente,vencido
     *     &tipo_documento=invoice,boleta
     *     &solo_pendientes=true
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');

            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'El parámetro company_id es requerido',
                ], 400);
            }

            $filtros = [
                'nivel' => $request->get('nivel'),
                'tipo_documento' => $request->get('tipo_documento'),
                'solo_pendientes' => $request->boolean('solo_pendientes'),
            ];

            $alertas = $this->alertService->getAlertasActivas((int) $companyId, $filtros);

            $mensaje = $this->generarMensaje($alertas['resumen']);

            return response()->json([
                'success' => true,
                'data' => $alertas,
                'message' => $mensaje,
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener alertas de plazos', [
                'company_id' => $request->get('company_id'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener las alertas de plazos',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener resumen de alertas para una empresa
     *
     * GET /api/v1/alertas-plazo/resumen?company_id=1
     */
    public function resumen(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');

            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'El parámetro company_id es requerido',
                ], 400);
            }

            $resumen = $this->alertService->getResumenAlertas((int) $companyId);

            return response()->json([
                'success' => true,
                'data' => $resumen,
                'message' => $this->generarMensaje($resumen),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener resumen de alertas',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener documentos pendientes por vencer (sin crear alertas)
     *
     * GET /api/v1/alertas-plazo/documentos-pendientes
     *     ?company_id=1
     *     &branch_id=1
     */
    public function documentosPendientes(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');

            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'El parámetro company_id es requerido',
                ], 400);
            }

            $branchId = $request->get('branch_id');

            $documentos = $this->alertService->getDocumentosPorVencer(
                (int) $companyId,
                $branchId ? (int) $branchId : null
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'fecha_consulta' => now()->toIso8601String(),
                    'resumen' => $documentos['resumen'],
                    'vencidos' => $documentos['vencidos'],
                    'urgentes' => $documentos['urgentes'],
                    'proximos' => $documentos['proximos'],
                ],
                'message' => $this->generarMensaje($documentos['resumen']),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener documentos pendientes',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verificar plazo de un documento específico
     *
     * GET /api/v1/alertas-plazo/verificar
     *     ?tipo_documento=01
     *     &fecha_emision=2026-01-28
     */
    public function verificarPlazo(Request $request): JsonResponse
    {
        try {
            $tipoDocumento = $request->get('tipo_documento');
            $fechaEmision = $request->get('fecha_emision');

            if (!$tipoDocumento || !$fechaEmision) {
                return response()->json([
                    'success' => false,
                    'message' => 'Los parámetros tipo_documento y fecha_emision son requeridos',
                ], 400);
            }

            $info = $this->plazoService->getInfoPlazo($tipoDocumento, $fechaEmision);

            return response()->json([
                'success' => true,
                'data' => $info,
                'message' => $info['mensaje'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar plazo',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener configuración de plazos SUNAT
     *
     * GET /api/v1/alertas-plazo/plazos-sunat
     */
    public function plazosSunat(): JsonResponse
    {
        try {
            $plazos = $this->plazoService->getTodosLosPlazos();

            return response()->json([
                'success' => true,
                'data' => [
                    'plazos' => $plazos,
                    'referencia_legal' => 'RS N° 000003-2023/SUNAT y modificatorias',
                    'nota' => 'Los plazos se cuentan en días calendario desde la fecha de emisión',
                ],
                'message' => 'Plazos SUNAT obtenidos correctamente',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener plazos SUNAT',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ejecutar verificación de alertas manualmente
     *
     * POST /api/v1/alertas-plazo/verificar-ahora
     *     ?company_id=1
     */
    public function verificarAhora(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');

            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'El parámetro company_id es requerido',
                ], 400);
            }

            $resultado = $this->alertService->procesarAlertasEmpresa((int) $companyId, false);

            return response()->json([
                'success' => true,
                'data' => $resultado,
                'message' => "Verificación completada: {$resultado['documentos_procesados']} documento(s) procesado(s), " .
                            "{$resultado['alertas_creadas']} alerta(s) creada(s)",
            ]);

        } catch (\Exception $e) {
            Log::error('Error al ejecutar verificación manual', [
                'company_id' => $request->get('company_id'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al ejecutar verificación',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Marcar una alerta como enviada/procesada
     *
     * POST /api/v1/alertas-plazo/{id}/marcar-enviada
     */
    public function marcarEnviada(int $id): JsonResponse
    {
        try {
            $alerta = PlazoAlert::findOrFail($id);
            $alerta->marcarComoEnviada();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $alerta->id,
                    'alerta_enviada_at' => $alerta->alerta_enviada_at,
                ],
                'message' => 'Alerta marcada como enviada',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al marcar alerta',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener historial de alertas
     *
     * GET /api/v1/alertas-plazo/historial
     *     ?company_id=1
     *     &fecha_desde=2026-01-01
     *     &fecha_hasta=2026-01-31
     */
    public function historial(Request $request): JsonResponse
    {
        try {
            $companyId = $request->get('company_id');

            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'El parámetro company_id es requerido',
                ], 400);
            }

            $query = PlazoAlert::byCompany((int) $companyId)
                ->orderBy('created_at', 'desc');

            if ($request->has('fecha_desde')) {
                $query->whereDate('created_at', '>=', $request->fecha_desde);
            }

            if ($request->has('fecha_hasta')) {
                $query->whereDate('created_at', '<=', $request->fecha_hasta);
            }

            if ($request->has('nivel')) {
                $query->byNivel($request->nivel);
            }

            $perPage = $request->get('per_page', 20);
            $alertas = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $alertas->items(),
                'pagination' => [
                    'current_page' => $alertas->currentPage(),
                    'last_page' => $alertas->lastPage(),
                    'per_page' => $alertas->perPage(),
                    'total' => $alertas->total(),
                ],
                'message' => 'Historial de alertas obtenido correctamente',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener historial',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generar mensaje según resumen
     */
    protected function generarMensaje(array $resumen): string
    {
        $total = $resumen['total_pendientes'] ?? $resumen['total'] ?? 0;
        $vencidos = $resumen['vencidos'] ?? 0;
        $urgentes = $resumen['urgentes'] ?? 0;

        if ($total === 0) {
            return 'No tiene documentos pendientes de envío a SUNAT';
        }

        $partes = [];
        if ($vencidos > 0) {
            $partes[] = "{$vencidos} vencido(s)";
        }
        if ($urgentes > 0) {
            $partes[] = "{$urgentes} urgente(s)";
        }

        $detalle = !empty($partes) ? ' (' . implode(', ', $partes) . ')' : '';

        return "Tiene {$total} documento(s) que requieren atención{$detalle}";
    }
}
