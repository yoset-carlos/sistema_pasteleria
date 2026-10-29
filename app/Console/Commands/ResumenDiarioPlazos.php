<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\PlazoAlertService;
use App\Services\WebhookService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ResumenDiarioPlazos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'plazos:resumen-diario
                            {--company= : ID de empresa específica}
                            {--dry-run : Simular sin enviar notificaciones}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generar y enviar resumen diario de plazos SUNAT a todas las empresas';

    protected PlazoAlertService $alertService;
    protected ?WebhookService $webhookService;

    public function __construct(PlazoAlertService $alertService, WebhookService $webhookService = null)
    {
        parent::__construct();
        $this->alertService = $alertService;
        $this->webhookService = $webhookService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $companyId = $this->option('company');
        $dryRun = $this->option('dry-run');

        $this->info('===========================================');
        $this->info('  RESUMEN DIARIO DE PLAZOS SUNAT');
        $this->info('  Fecha: ' . now()->format('Y-m-d H:i:s'));
        $this->info('===========================================');

        if ($dryRun) {
            $this->warn('MODO SIMULACIÓN: No se enviarán notificaciones');
        }

        $startTime = microtime(true);
        $resultados = [
            'empresas_procesadas' => 0,
            'resumenes_enviados' => 0,
            'errores' => [],
        ];

        try {
            if ($companyId) {
                $empresas = Company::where('id', $companyId)->where('activo', true)->get();
            } else {
                $empresas = Company::where('activo', true)->get();
            }

            $this->info("Procesando {$empresas->count()} empresa(s)...");
            $this->newLine();

            $bar = $this->output->createProgressBar($empresas->count());
            $bar->start();

            foreach ($empresas as $empresa) {
                try {
                    $resumen = $this->procesarEmpresa($empresa, $dryRun);
                    $resultados['empresas_procesadas']++;

                    if ($resumen['enviado']) {
                        $resultados['resumenes_enviados']++;
                    }

                } catch (\Exception $e) {
                    $resultados['errores'][] = [
                        'company_id' => $empresa->id,
                        'razon_social' => $empresa->razon_social,
                        'error' => $e->getMessage(),
                    ];

                    Log::channel('plazos')->error('Error al generar resumen diario', [
                        'company_id' => $empresa->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine(2);

            $this->mostrarResultados($resultados);

            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);

            $this->info("Proceso completado en {$duration} segundos");

            Log::channel('plazos')->info('Resumen diario ejecutado', [
                'empresas_procesadas' => $resultados['empresas_procesadas'],
                'resumenes_enviados' => $resultados['resumenes_enviados'],
                'errores' => count($resultados['errores']),
                'duration' => $duration,
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error general: {$e->getMessage()}");

            Log::channel('plazos')->error('Error general en resumen diario', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }
    }

    /**
     * Procesar resumen para una empresa
     */
    protected function procesarEmpresa(Company $empresa, bool $dryRun): array
    {
        $resumen = $this->alertService->generarResumenDiario($empresa->id);

        $resultado = [
            'company_id' => $empresa->id,
            'razon_social' => $empresa->razon_social,
            'total_pendientes' => $resumen['data']['resumen']['total_pendientes'] ?? 0,
            'vencidos' => $resumen['data']['resumen']['vencidos'] ?? 0,
            'urgentes' => $resumen['data']['resumen']['urgentes'] ?? 0,
            'enviado' => false,
        ];

        // Solo enviar webhook si hay documentos pendientes
        if ($resultado['total_pendientes'] > 0 && !$dryRun && $this->webhookService) {
            try {
                $this->webhookService->trigger($empresa->id, 'plazo.resumen_diario', $resumen['data']);
                $resultado['enviado'] = true;
            } catch (\Exception $e) {
                Log::channel('plazos')->warning('No se pudo enviar webhook de resumen', [
                    'company_id' => $empresa->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $resultado;
    }

    /**
     * Mostrar resultados del proceso
     */
    protected function mostrarResultados(array $resultados): void
    {
        $this->info('RESUMEN DEL PROCESO');
        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Empresas procesadas', $resultados['empresas_procesadas']],
                ['Resúmenes enviados', $resultados['resumenes_enviados']],
                ['Errores', count($resultados['errores'])],
            ]
        );

        if (!empty($resultados['errores'])) {
            $this->newLine();
            $this->error('ERRORES ENCONTRADOS:');
            foreach ($resultados['errores'] as $error) {
                $this->line("  - [{$error['company_id']}] {$error['razon_social']}: {$error['error']}");
            }
        }
    }
}
