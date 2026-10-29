<?php

namespace App\Services;

use App\Models\PlazoAlert;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Boleta;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Retention;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * Servicio para gestionar alertas proactivas de plazos SUNAT
 */
class PlazoAlertService
{
    protected PlazoSunatService $plazoService;
    protected ?WebhookService $webhookService;

    public function __construct(PlazoSunatService $plazoService, WebhookService $webhookService = null)
    {
        $this->plazoService = $plazoService;
        $this->webhookService = $webhookService;
    }

    /**
     * Obtener documentos pendientes por vencer para una empresa
     */
    public function getDocumentosPorVencer(int $companyId, ?int $branchId = null): array
    {
        $documentos = [];

        // Facturas pendientes
        $facturas = $this->getFacturasPendientes($companyId, $branchId);
        $documentos = array_merge($documentos, $facturas);

        // Boletas pendientes
        $boletas = $this->getBoletasPendientes($companyId, $branchId);
        $documentos = array_merge($documentos, $boletas);

        // Notas de crédito pendientes
        $creditNotes = $this->getCreditNotesPendientes($companyId, $branchId);
        $documentos = array_merge($documentos, $creditNotes);

        // Notas de débito pendientes
        $debitNotes = $this->getDebitNotesPendientes($companyId, $branchId);
        $documentos = array_merge($documentos, $debitNotes);

        // Retenciones pendientes
        $retenciones = $this->getRetencionesPendientes($companyId, $branchId);
        $documentos = array_merge($documentos, $retenciones);

        // Clasificar por urgencia
        return $this->clasificarPorUrgencia($documentos);
    }

    /**
     * Obtener resumen de alertas pendientes para una empresa
     */
    public function getResumenAlertas(int $companyId): array
    {
        $alertas = PlazoAlert::byCompany($companyId)
            ->whereDate('created_at', '>=', now()->subDays(7))
            ->get();

        $vencidos = $alertas->where('nivel_urgencia', PlazoAlert::NIVEL_VENCIDO)->count();
        $urgentes = $alertas->where('nivel_urgencia', PlazoAlert::NIVEL_URGENTE)->count();
        $proximos = $alertas->where('nivel_urgencia', PlazoAlert::NIVEL_PROXIMO)->count();

        return [
            'total_pendientes' => $alertas->count(),
            'vencidos' => $vencidos,
            'urgentes' => $urgentes,
            'proximos' => $proximos,
            'requiere_accion_inmediata' => ($vencidos + $urgentes) > 0,
        ];
    }

    /**
     * Procesar alertas para todas las empresas activas
     */
    public function procesarAlertasGlobales(bool $dryRun = false): array
    {
        $resultados = [
            'empresas_procesadas' => 0,
            'alertas_creadas' => 0,
            'alertas_actualizadas' => 0,
            'webhooks_disparados' => 0,
            'errores' => [],
            'detalle_por_empresa' => [],
        ];

        // Obtener empresas activas
        $empresas = Company::where('activo', true)->get();

        foreach ($empresas as $empresa) {
            try {
                $resultado = $this->procesarAlertasEmpresa($empresa->id, $dryRun);
                $resultados['empresas_procesadas']++;
                $resultados['alertas_creadas'] += $resultado['alertas_creadas'];
                $resultados['alertas_actualizadas'] += $resultado['alertas_actualizadas'];
                $resultados['webhooks_disparados'] += $resultado['webhooks_disparados'];
                $resultados['detalle_por_empresa'][$empresa->id] = $resultado;

            } catch (\Exception $e) {
                $resultados['errores'][] = [
                    'company_id' => $empresa->id,
                    'error' => $e->getMessage(),
                ];
                Log::error('Error al procesar alertas para empresa', [
                    'company_id' => $empresa->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Procesamiento global de alertas completado', $resultados);

        return $resultados;
    }

    /**
     * Procesar alertas para una empresa específica
     */
    public function procesarAlertasEmpresa(int $companyId, bool $dryRun = false): array
    {
        $resultado = [
            'company_id' => $companyId,
            'alertas_creadas' => 0,
            'alertas_actualizadas' => 0,
            'webhooks_disparados' => 0,
            'documentos_procesados' => 0,
        ];

        // Obtener documentos por vencer
        $clasificacion = $this->getDocumentosPorVencer($companyId);

        // Procesar documentos urgentes y próximos
        $documentosAProcesar = array_merge(
            $clasificacion['vencidos'],
            $clasificacion['urgentes'],
            $clasificacion['proximos']
        );

        $alertasUrgentes = [];

        foreach ($documentosAProcesar as $documento) {
            $resultado['documentos_procesados']++;

            if ($dryRun) {
                continue;
            }

            // Crear o actualizar alerta
            $alerta = PlazoAlert::crearOActualizar([
                'company_id' => $companyId,
                'document_type' => $documento['tipo_documento'],
                'document_id' => $documento['id'],
                'numero_completo' => $documento['numero_completo'],
                'fecha_emision' => $documento['fecha_emision'],
                'fecha_limite' => $documento['fecha_limite'],
                'dias_restantes' => $documento['dias_restantes'],
                'nivel_urgencia' => $documento['nivel_urgencia'],
                'metadata' => [
                    'cliente' => $documento['cliente'] ?? null,
                    'monto' => $documento['monto'] ?? null,
                    'moneda' => $documento['moneda'] ?? null,
                ],
            ]);

            if ($alerta->wasRecentlyCreated) {
                $resultado['alertas_creadas']++;
            } else {
                $resultado['alertas_actualizadas']++;
            }

            // Acumular alertas urgentes para webhook
            if (in_array($documento['nivel_urgencia'], ['vencido', 'urgente']) && !$alerta->webhook_enviado) {
                $alertasUrgentes[] = $documento;
            }
        }

        // Disparar webhook si hay alertas urgentes
        if (!$dryRun && !empty($alertasUrgentes) && $this->webhookService) {
            $this->dispararWebhookAlertas($companyId, $alertasUrgentes);
            $resultado['webhooks_disparados']++;
        }

        return $resultado;
    }

    /**
     * Obtener alertas activas para una empresa (para API)
     */
    public function getAlertasActivas(int $companyId, array $filtros = []): array
    {
        $query = PlazoAlert::byCompany($companyId)
            ->with('company')
            ->orderBy('nivel_urgencia', 'asc')
            ->orderBy('dias_restantes', 'asc');

        // Filtrar por nivel de urgencia
        if (!empty($filtros['nivel'])) {
            $niveles = is_array($filtros['nivel']) ? $filtros['nivel'] : explode(',', $filtros['nivel']);
            $query->byNivel($niveles);
        }

        // Filtrar por tipo de documento
        if (!empty($filtros['tipo_documento'])) {
            $tipos = is_array($filtros['tipo_documento']) ? $filtros['tipo_documento'] : explode(',', $filtros['tipo_documento']);
            $query->byTipoDocumento($tipos);
        }

        // Solo pendientes de envío
        if ($filtros['solo_pendientes'] ?? false) {
            $query->pendientes();
        }

        $alertas = $query->get();

        // Agrupar por tipo de documento
        $porTipo = $alertas->groupBy('document_type')->map(function ($items, $tipo) {
            return [
                'total' => $items->count(),
                'vencidos' => $items->where('nivel_urgencia', 'vencido')->count(),
                'urgentes' => $items->where('nivel_urgencia', 'urgente')->count(),
                'proximos' => $items->where('nivel_urgencia', 'proximo')->count(),
            ];
        });

        return [
            'fecha_consulta' => now()->toIso8601String(),
            'resumen' => [
                'total_pendientes' => $alertas->count(),
                'vencidos' => $alertas->where('nivel_urgencia', 'vencido')->count(),
                'urgentes' => $alertas->where('nivel_urgencia', 'urgente')->count(),
                'proximos' => $alertas->where('nivel_urgencia', 'proximo')->count(),
                'requiere_accion_inmediata' => $alertas->whereIn('nivel_urgencia', ['vencido', 'urgente'])->count() > 0,
            ],
            'por_tipo_documento' => $porTipo,
            'documentos' => $alertas->map(function ($alerta) {
                return [
                    'tipo_documento' => $alerta->document_type,
                    'tipo_nombre' => $alerta->nombre_tipo_documento,
                    'id' => $alerta->document_id,
                    'numero_completo' => $alerta->numero_completo,
                    'fecha_emision' => $alerta->fecha_emision->format('Y-m-d'),
                    'fecha_limite' => $alerta->fecha_limite->format('Y-m-d'),
                    'plazo_maximo_dias' => $this->plazoService->getPlazo($this->getTipoDocCodigo($alerta->document_type)),
                    'dias_restantes' => $alerta->dias_restantes,
                    'nivel_urgencia' => $alerta->nivel_urgencia,
                    'color' => $alerta->color_urgencia,
                    'cliente' => $alerta->metadata['cliente'] ?? null,
                    'monto' => $alerta->metadata['monto'] ?? null,
                    'moneda' => $alerta->metadata['moneda'] ?? null,
                    'accion_requerida' => $alerta->accion_requerida,
                    'url_envio' => $alerta->url_envio,
                ];
            }),
        ];
    }

    /**
     * Generar resumen diario para webhook
     */
    public function generarResumenDiario(int $companyId): array
    {
        $alertas = $this->getAlertasActivas($companyId);

        return [
            'event' => 'plazo.resumen_diario',
            'timestamp' => now()->toIso8601String(),
            'company_id' => $companyId,
            'data' => $alertas,
            'mensaje' => $this->generarMensajeResumen($alertas['resumen']),
        ];
    }

    /**
     * Disparar webhook de alertas urgentes
     */
    protected function dispararWebhookAlertas(int $companyId, array $documentos): void
    {
        if (!$this->webhookService) {
            return;
        }

        $vencidos = array_filter($documentos, fn($d) => $d['nivel_urgencia'] === 'vencido');
        $urgentes = array_filter($documentos, fn($d) => $d['nivel_urgencia'] === 'urgente');

        $evento = count($vencidos) > 0 ? 'plazo.documento_vencido' : 'plazo.documento_urgente';

        try {
            $this->webhookService->trigger($companyId, $evento, [
                'resumen' => [
                    'total' => count($documentos),
                    'vencidos' => count($vencidos),
                    'urgentes' => count($urgentes),
                ],
                'documentos' => array_map(function ($doc) {
                    return [
                        'tipo' => $doc['tipo_documento'],
                        'id' => $doc['id'],
                        'numero' => $doc['numero_completo'],
                        'fecha_emision' => $doc['fecha_emision'],
                        'fecha_limite' => $doc['fecha_limite'],
                        'dias_restantes' => $doc['dias_restantes'],
                        'nivel' => $doc['nivel_urgencia'],
                    ];
                }, $documentos),
                'mensaje' => $this->generarMensajeAlerta(count($vencidos), count($urgentes)),
            ]);

            // Marcar alertas como webhook enviado
            PlazoAlert::byCompany($companyId)
                ->whereIn('document_id', array_column($documentos, 'id'))
                ->update(['webhook_enviado' => true]);

        } catch (\Exception $e) {
            Log::error('Error al disparar webhook de alertas', [
                'company_id' => $companyId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Obtener facturas pendientes de envío
     */
    protected function getFacturasPendientes(int $companyId, ?int $branchId = null): array
    {
        $query = Invoice::where('company_id', $companyId)
            ->where('estado_sunat', 'PENDIENTE')
            ->with('client');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get()->map(function ($factura) {
            $infoPlazo = $this->plazoService->getInfoPlazo('01', $factura->fecha_emision);

            return [
                'tipo_documento' => 'invoice',
                'tipo_codigo' => '01',
                'id' => $factura->id,
                'numero_completo' => $factura->numero_completo,
                'fecha_emision' => $factura->fecha_emision->format('Y-m-d'),
                'fecha_limite' => $infoPlazo['fecha_limite'],
                'dias_restantes' => $infoPlazo['dias_restantes'],
                'nivel_urgencia' => $this->mapearEstadoANivel($infoPlazo['estado']),
                'dentro_del_plazo' => $infoPlazo['dentro_del_plazo'],
                'cliente' => [
                    'razon_social' => $factura->client->razon_social ?? null,
                    'ruc' => $factura->client->numero_documento ?? null,
                ],
                'monto' => (float) $factura->mto_imp_venta,
                'moneda' => $factura->moneda,
            ];
        })->toArray();
    }

    /**
     * Obtener boletas pendientes de envío
     */
    protected function getBoletasPendientes(int $companyId, ?int $branchId = null): array
    {
        $query = Boleta::where('company_id', $companyId)
            ->where('estado_sunat', 'PENDIENTE')
            ->whereNull('daily_summary_id') // Sin resumen diario asignado
            ->with('client');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get()->map(function ($boleta) {
            $infoPlazo = $this->plazoService->getInfoPlazo('03', $boleta->fecha_emision);

            return [
                'tipo_documento' => 'boleta',
                'tipo_codigo' => '03',
                'id' => $boleta->id,
                'numero_completo' => $boleta->numero_completo,
                'fecha_emision' => $boleta->fecha_emision->format('Y-m-d'),
                'fecha_limite' => $infoPlazo['fecha_limite'],
                'dias_restantes' => $infoPlazo['dias_restantes'],
                'nivel_urgencia' => $this->mapearEstadoANivel($infoPlazo['estado']),
                'dentro_del_plazo' => $infoPlazo['dentro_del_plazo'],
                'cliente' => [
                    'razon_social' => $boleta->client->razon_social ?? null,
                    'documento' => $boleta->client->numero_documento ?? null,
                ],
                'monto' => (float) $boleta->mto_imp_venta,
                'moneda' => $boleta->moneda,
            ];
        })->toArray();
    }

    /**
     * Obtener notas de crédito pendientes
     */
    protected function getCreditNotesPendientes(int $companyId, ?int $branchId = null): array
    {
        $query = CreditNote::where('company_id', $companyId)
            ->where('estado_sunat', 'PENDIENTE')
            ->with('client');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get()->map(function ($nota) {
            $infoPlazo = $this->plazoService->getInfoPlazo('07', $nota->fecha_emision);

            return [
                'tipo_documento' => 'credit_note',
                'tipo_codigo' => '07',
                'id' => $nota->id,
                'numero_completo' => $nota->numero_completo,
                'fecha_emision' => $nota->fecha_emision->format('Y-m-d'),
                'fecha_limite' => $infoPlazo['fecha_limite'],
                'dias_restantes' => $infoPlazo['dias_restantes'],
                'nivel_urgencia' => $this->mapearEstadoANivel($infoPlazo['estado']),
                'dentro_del_plazo' => $infoPlazo['dentro_del_plazo'],
                'cliente' => [
                    'razon_social' => $nota->client->razon_social ?? null,
                    'ruc' => $nota->client->numero_documento ?? null,
                ],
                'monto' => (float) $nota->mto_imp_venta,
                'moneda' => $nota->moneda,
            ];
        })->toArray();
    }

    /**
     * Obtener notas de débito pendientes
     */
    protected function getDebitNotesPendientes(int $companyId, ?int $branchId = null): array
    {
        $query = DebitNote::where('company_id', $companyId)
            ->where('estado_sunat', 'PENDIENTE')
            ->with('client');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get()->map(function ($nota) {
            $infoPlazo = $this->plazoService->getInfoPlazo('08', $nota->fecha_emision);

            return [
                'tipo_documento' => 'debit_note',
                'tipo_codigo' => '08',
                'id' => $nota->id,
                'numero_completo' => $nota->numero_completo,
                'fecha_emision' => $nota->fecha_emision->format('Y-m-d'),
                'fecha_limite' => $infoPlazo['fecha_limite'],
                'dias_restantes' => $infoPlazo['dias_restantes'],
                'nivel_urgencia' => $this->mapearEstadoANivel($infoPlazo['estado']),
                'dentro_del_plazo' => $infoPlazo['dentro_del_plazo'],
                'cliente' => [
                    'razon_social' => $nota->client->razon_social ?? null,
                    'ruc' => $nota->client->numero_documento ?? null,
                ],
                'monto' => (float) $nota->mto_imp_venta,
                'moneda' => $nota->moneda,
            ];
        })->toArray();
    }

    /**
     * Obtener retenciones pendientes
     */
    protected function getRetencionesPendientes(int $companyId, ?int $branchId = null): array
    {
        if (!class_exists(Retention::class)) {
            return [];
        }

        $query = Retention::where('company_id', $companyId)
            ->where('estado_sunat', 'PENDIENTE')
            ->with('supplier');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->get()->map(function ($retencion) {
            $infoPlazo = $this->plazoService->getInfoPlazo('20', $retencion->fecha_emision);

            return [
                'tipo_documento' => 'retention',
                'tipo_codigo' => '20',
                'id' => $retencion->id,
                'numero_completo' => $retencion->numero_completo ?? $retencion->serie . '-' . $retencion->correlativo,
                'fecha_emision' => $retencion->fecha_emision->format('Y-m-d'),
                'fecha_limite' => $infoPlazo['fecha_limite'],
                'dias_restantes' => $infoPlazo['dias_restantes'],
                'nivel_urgencia' => $this->mapearEstadoANivel($infoPlazo['estado']),
                'dentro_del_plazo' => $infoPlazo['dentro_del_plazo'],
                'cliente' => [
                    'razon_social' => $retencion->supplier->razon_social ?? null,
                    'ruc' => $retencion->supplier->numero_documento ?? null,
                ],
                'monto' => (float) $retencion->mto_total_retenido,
                'moneda' => $retencion->moneda ?? 'PEN',
            ];
        })->toArray();
    }

    /**
     * Clasificar documentos por urgencia
     */
    protected function clasificarPorUrgencia(array $documentos): array
    {
        $clasificacion = [
            'vencidos' => [],
            'urgentes' => [],
            'proximos' => [],
            'normales' => [],
            'resumen' => [
                'total' => count($documentos),
                'vencidos' => 0,
                'urgentes' => 0,
                'proximos' => 0,
                'normales' => 0,
            ],
        ];

        foreach ($documentos as $documento) {
            $nivel = $documento['nivel_urgencia'];

            switch ($nivel) {
                case 'vencido':
                    $clasificacion['vencidos'][] = $documento;
                    $clasificacion['resumen']['vencidos']++;
                    break;
                case 'urgente':
                    $clasificacion['urgentes'][] = $documento;
                    $clasificacion['resumen']['urgentes']++;
                    break;
                case 'proximo_vencer':
                case 'proximo':
                    $documento['nivel_urgencia'] = 'proximo'; // Normalizar
                    $clasificacion['proximos'][] = $documento;
                    $clasificacion['resumen']['proximos']++;
                    break;
                default:
                    $clasificacion['normales'][] = $documento;
                    $clasificacion['resumen']['normales']++;
            }
        }

        return $clasificacion;
    }

    /**
     * Mapear estado del PlazoSunatService a nivel de alerta
     */
    protected function mapearEstadoANivel(string $estado): string
    {
        return match ($estado) {
            'vencido' => 'vencido',
            'urgente' => 'urgente',
            'proximo_vencer' => 'proximo',
            default => 'normal',
        };
    }

    /**
     * Obtener código de tipo de documento desde el nombre
     */
    protected function getTipoDocCodigo(string $tipo): string
    {
        $mapping = [
            'invoice' => '01',
            'boleta' => '03',
            'credit_note' => '07',
            'debit_note' => '08',
            'retention' => '20',
        ];

        return $mapping[$tipo] ?? '01';
    }

    /**
     * Generar mensaje de alerta
     */
    protected function generarMensajeAlerta(int $vencidos, int $urgentes): string
    {
        $partes = [];

        if ($vencidos > 0) {
            $partes[] = "{$vencidos} documento(s) con plazo VENCIDO";
        }

        if ($urgentes > 0) {
            $partes[] = "{$urgentes} documento(s) URGENTE(s) a enviar hoy";
        }

        return implode(' y ', $partes);
    }

    /**
     * Generar mensaje de resumen
     */
    protected function generarMensajeResumen(array $resumen): string
    {
        if ($resumen['total_pendientes'] === 0) {
            return 'No tiene documentos pendientes de envío a SUNAT';
        }

        $mensaje = "Tiene {$resumen['total_pendientes']} documento(s) pendiente(s)";

        if ($resumen['vencidos'] > 0) {
            $mensaje .= " ({$resumen['vencidos']} vencido(s))";
        }

        if ($resumen['urgentes'] > 0) {
            $mensaje .= " ({$resumen['urgentes']} urgente(s))";
        }

        return $mensaje;
    }

    /**
     * Limpiar alertas antiguas (más de 30 días)
     */
    public function limpiarAlertasAntiguas(int $dias = 30): int
    {
        return PlazoAlert::where('created_at', '<', now()->subDays($dias))
            ->whereNotNull('alerta_enviada_at')
            ->delete();
    }
}
