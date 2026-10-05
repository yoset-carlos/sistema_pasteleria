<?php

namespace App\Console\Commands;

use App\Services\PlazoAlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckPlazoAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'plazos:check
                            {--company= : ID de empresa específica}
                            {--dry-run : Simular sin crear alertas ni enviar notificaciones}
                            {--detailed : Mostrar información detallada}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verificar documentos pendientes y crear alertas de plazos SUNAT';

    protected PlazoAlertService $alertService;

    public function __construct(PlazoAlertService $alertService)
    {
        parent::__construct();
        $this->alertService = $alertService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $companyId = $this->option('company');
        $dryRun = $this->option('dry-run');
        $verbose = $this->option('detailed');

        $this->info('===========================================');
        $this->info('  VERIFICACIÓN DE PLAZOS SUNAT');
        $this->info('===========================================');

        if ($dryRun) {
            $this->warn('MODO SIMULACIÓN: No se crearán alertas ni se enviarán notificaciones');
        }

        $startTime = microtime(true);

        try {
            if ($companyId) {
                $this->info("Procesando empresa ID: {$companyId}");
                $resultado = $this->alertService->procesarAlertasEmpresa((int) $companyId, $dryRun);
                $this->mostrarResultadoEmpresa($resultado, $verbose);
            } else {
                $this->info('Procesando todas las empresas activas...');
                $resultado = $this->alertService->procesarAlertasGlobales($dryRun);
                $this->mostrarResultadoGlobal($resultado, $verbose);
            }

            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);

            $this->newLine();
            $this->info("Proceso completado en {$duration} segundos");

            Log::channel('plazos')->info('Verificación de plazos ejecutada', [
                'company_id' => $companyId,
                'dry_run' => $dryRun,
                'duration' => $duration,
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error: {$e->getMessage()}");

            Log::channel('plazos')->error('Error en verificación de plazos', [
                'company_id' => $companyId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }
    }

    /**
     * Mostrar resultado de una empresa
     */
    protected function mostrarResultadoEmpresa(array $resultado, bool $verbose): void
    {
        $this->newLine();
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Documentos procesados', $resultado['documentos_procesados']],
                ['Alertas creadas', $resultado['alertas_creadas']],
                ['Alertas actualizadas', $resultado['alertas_actualizadas']],
                ['Webhooks disparados', $resultado['webhooks_disparados']],
            ]
        );

        if ($resultado['documentos_procesados'] > 0) {
            $this->warn("Se encontraron {$resultado['documentos_procesados']} documento(s) pendiente(s)");
        } else {
            $this->info('No hay documentos pendientes que requieran alerta');
        }
    }

    /**
     * Mostrar resultado global
     */
    protected function mostrarResultadoGlobal(array $resultado, bool $verbose): void
    {
        $this->newLine();
        $this->info('RESUMEN GLOBAL');
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Empresas procesadas', $resultado['empresas_procesadas']],
                ['Total alertas creadas', $resultado['alertas_creadas']],
                ['Total alertas actualizadas', $resultado['alertas_actualizadas']],
                ['Webhooks disparados', $resultado['webhooks_disparados']],
                ['Errores', count($resultado['errores'])],
            ]
        );

        // Mostrar errores si los hay
        if (!empty($resultado['errores'])) {
            $this->newLine();
            $this->error('ERRORES ENCONTRADOS:');
            foreach ($resultado['errores'] as $error) {
                $this->line("  - Empresa {$error['company_id']}: {$error['error']}");
            }
        }

        // Mostrar detalle por empresa si es verbose
        if ($verbose && !empty($resultado['detalle_por_empresa'])) {
            $this->newLine();
            $this->info('DETALLE POR EMPRESA:');

            $rows = [];
            foreach ($resultado['detalle_por_empresa'] as $companyId => $detalle) {
                $rows[] = [
                    $companyId,
                    $detalle['documentos_procesados'],
                    $detalle['alertas_creadas'],
                    $detalle['alertas_actualizadas'],
                    $detalle['webhooks_disparados'],
                ];
            }

            $this->table(
                ['Empresa ID', 'Docs Proc.', 'Creadas', 'Actualizadas', 'Webhooks'],
                $rows
            );
        }
    }
}
