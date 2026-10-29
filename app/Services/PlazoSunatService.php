<?php

namespace App\Services;

use Carbon\Carbon;
use Exception;

/**
 * Servicio para validar los plazos de envío a SUNAT según normativa vigente
 *
 * Referencia: RS N° 000003-2023/SUNAT y modificatorias
 *
 * PLAZOS DE ENVÍO:
 * - Factura y Notas (01, 07, 08): Fecha de emisión o hasta 3 días calendario después
 * - Boleta individual (03): Fecha de emisión o hasta 5 días calendario después
 * - Retención/Percepción: Hasta 7 días calendario desde la emisión
 * - Resumen Diario: Hasta 7 días calendario desde la fecha de emisión de las boletas
 * - Comunicación de Baja: Hasta 7 días calendario desde la fecha de emisión del documento
 */
class PlazoSunatService
{
    /**
     * Plazos máximos por tipo de documento (en días calendario)
     */
    const PLAZOS = [
        '01' => 3,  // Factura
        '03' => 5,  // Boleta individual
        '07' => 3,  // Nota de Crédito
        '08' => 3,  // Nota de Débito
        '09' => 7,  // Guía de Remisión
        '20' => 7,  // Retención
        '40' => 7,  // Percepción
        'resumen_diario' => 7,      // Resumen Diario de Boletas
        'comunicacion_baja' => 7,   // Comunicación de Baja
    ];

    /**
     * Nombres descriptivos de los tipos de documento
     */
    const NOMBRES_DOCUMENTO = [
        '01' => 'Factura',
        '03' => 'Boleta',
        '07' => 'Nota de Crédito',
        '08' => 'Nota de Débito',
        '09' => 'Guía de Remisión',
        '20' => 'Retención',
        '40' => 'Percepción',
        'resumen_diario' => 'Resumen Diario',
        'comunicacion_baja' => 'Comunicación de Baja',
    ];

    /**
     * Validar si un documento puede ser enviado a SUNAT según el plazo
     *
     * @param string $tipoDocumento Código del tipo de documento
     * @param string|Carbon $fechaEmision Fecha de emisión del documento
     * @param bool $forzarEnvio Si es true, permite envío fuera de plazo con advertencia
     * @return array ['puede_enviar' => bool, 'dias_transcurridos' => int, 'dias_restantes' => int, 'mensaje' => string, 'advertencia' => string|null]
     */
    public function validarPlazo(string $tipoDocumento, $fechaEmision, bool $forzarEnvio = false): array
    {
        $fechaEmision = Carbon::parse($fechaEmision)->startOfDay();
        $hoy = Carbon::now()->startOfDay();

        $plazoMaximo = $this->getPlazo($tipoDocumento);
        $nombreDoc = self::NOMBRES_DOCUMENTO[$tipoDocumento] ?? 'Documento';

        $diasTranscurridos = $fechaEmision->diffInDays($hoy);
        $diasRestantes = max(0, $plazoMaximo - $diasTranscurridos);
        $dentroDelPlazo = $diasTranscurridos <= $plazoMaximo;

        $resultado = [
            'puede_enviar' => $dentroDelPlazo || $forzarEnvio,
            'dias_transcurridos' => $diasTranscurridos,
            'dias_restantes' => $diasRestantes,
            'plazo_maximo' => $plazoMaximo,
            'dentro_del_plazo' => $dentroDelPlazo,
            'fecha_limite' => $fechaEmision->copy()->addDays($plazoMaximo)->format('Y-m-d'),
            'mensaje' => '',
            'advertencia' => null,
        ];

        if (!$dentroDelPlazo) {
            $resultado['mensaje'] = "PLAZO VENCIDO: El {$nombreDoc} con fecha de emisión {$fechaEmision->format('Y-m-d')} " .
                "ha superado el plazo de {$plazoMaximo} días calendario para envío a SUNAT. " .
                "Han transcurrido {$diasTranscurridos} días. " .
                "Según la normativa SUNAT (RS N° 000003-2023), este documento ya NO puede ser enviado.";

            if ($forzarEnvio) {
                $resultado['advertencia'] = "ADVERTENCIA: Se está forzando el envío fuera del plazo legal. " .
                    "SUNAT podría rechazar este documento o aplicar sanciones.";
            }
        } elseif ($diasRestantes <= 1) {
            $resultado['advertencia'] = "URGENTE: Este {$nombreDoc} está en el último día del plazo. " .
                "Fecha límite de envío: {$resultado['fecha_limite']}.";
        } elseif ($diasRestantes <= 2) {
            $resultado['advertencia'] = "PRÓXIMO A VENCER: Quedan {$diasRestantes} días para enviar este {$nombreDoc}. " .
                "Fecha límite: {$resultado['fecha_limite']}.";
        }

        return $resultado;
    }

    /**
     * Validar y lanzar excepción si el documento está fuera de plazo
     *
     * @param string $tipoDocumento
     * @param string|Carbon $fechaEmision
     * @param bool $forzarEnvio
     * @throws Exception si está fuera de plazo y no se fuerza el envío
     * @return array Resultado de validación con información del plazo
     */
    public function validarOLanzarExcepcion(string $tipoDocumento, $fechaEmision, bool $forzarEnvio = false): array
    {
        $resultado = $this->validarPlazo($tipoDocumento, $fechaEmision, $forzarEnvio);

        if (!$resultado['puede_enviar']) {
            throw new Exception($resultado['mensaje']);
        }

        return $resultado;
    }

    /**
     * Obtener el plazo máximo para un tipo de documento
     *
     * @param string $tipoDocumento
     * @return int Días calendario
     */
    public function getPlazo(string $tipoDocumento): int
    {
        return self::PLAZOS[$tipoDocumento] ?? 3; // Default 3 días
    }

    /**
     * Calcular información de plazo para mostrar al usuario
     *
     * @param string $tipoDocumento
     * @param string|Carbon $fechaEmision
     * @return array Información detallada del plazo
     */
    public function getInfoPlazo(string $tipoDocumento, $fechaEmision): array
    {
        $fechaEmision = Carbon::parse($fechaEmision)->startOfDay();
        $hoy = Carbon::now()->startOfDay();
        $plazoMaximo = $this->getPlazo($tipoDocumento);

        $diasTranscurridos = $fechaEmision->diffInDays($hoy);
        $diasRestantes = max(0, $plazoMaximo - $diasTranscurridos);
        $fechaLimite = $fechaEmision->copy()->addDays($plazoMaximo);
        $dentroDelPlazo = $diasTranscurridos <= $plazoMaximo;

        // Determinar estado
        $estado = 'normal';
        if (!$dentroDelPlazo) {
            $estado = 'vencido';
        } elseif ($diasRestantes <= 1) {
            $estado = 'urgente';
        } elseif ($diasRestantes <= 2) {
            $estado = 'proximo_vencer';
        }

        return [
            'tipo_documento' => $tipoDocumento,
            'nombre_documento' => self::NOMBRES_DOCUMENTO[$tipoDocumento] ?? 'Documento',
            'fecha_emision' => $fechaEmision->format('Y-m-d'),
            'fecha_limite' => $fechaLimite->format('Y-m-d'),
            'plazo_maximo_dias' => $plazoMaximo,
            'dias_transcurridos' => $diasTranscurridos,
            'dias_restantes' => $diasRestantes,
            'dentro_del_plazo' => $dentroDelPlazo,
            'estado' => $estado,
            'puede_enviar' => $dentroDelPlazo,
            'mensaje' => $this->getMensajeEstado($estado, $diasRestantes, $fechaLimite->format('Y-m-d')),
        ];
    }

    /**
     * Obtener mensaje según el estado del plazo
     */
    private function getMensajeEstado(string $estado, int $diasRestantes, string $fechaLimite): string
    {
        return match ($estado) {
            'vencido' => "PLAZO VENCIDO - No se puede enviar a SUNAT",
            'urgente' => "URGENTE - Último día para enviar (límite: {$fechaLimite})",
            'proximo_vencer' => "Quedan {$diasRestantes} días para enviar (límite: {$fechaLimite})",
            default => "Dentro del plazo - {$diasRestantes} días restantes",
        };
    }

    /**
     * Validar múltiples documentos y retornar los que están dentro del plazo
     *
     * @param array $documentos Array de documentos con 'tipo_documento' y 'fecha_emision'
     * @return array ['dentro_plazo' => [...], 'fuera_plazo' => [...], 'urgentes' => [...]]
     */
    public function clasificarPorPlazo(array $documentos): array
    {
        $dentroPlazo = [];
        $fueraPlazo = [];
        $urgentes = [];

        foreach ($documentos as $documento) {
            $tipoDoc = $documento['tipo_documento'] ?? '01';
            $fechaEmision = $documento['fecha_emision'] ?? now()->format('Y-m-d');

            $info = $this->getInfoPlazo($tipoDoc, $fechaEmision);

            $documentoConInfo = array_merge($documento, ['info_plazo' => $info]);

            if (!$info['dentro_del_plazo']) {
                $fueraPlazo[] = $documentoConInfo;
            } elseif ($info['estado'] === 'urgente') {
                $urgentes[] = $documentoConInfo;
                $dentroPlazo[] = $documentoConInfo;
            } else {
                $dentroPlazo[] = $documentoConInfo;
            }
        }

        return [
            'dentro_plazo' => $dentroPlazo,
            'fuera_plazo' => $fueraPlazo,
            'urgentes' => $urgentes,
            'resumen' => [
                'total' => count($documentos),
                'dentro_plazo' => count($dentroPlazo),
                'fuera_plazo' => count($fueraPlazo),
                'urgentes' => count($urgentes),
            ],
        ];
    }

    /**
     * Obtener todos los plazos configurados
     *
     * @return array
     */
    public function getTodosLosPlazos(): array
    {
        $plazos = [];

        foreach (self::PLAZOS as $tipo => $dias) {
            $plazos[] = [
                'codigo' => $tipo,
                'nombre' => self::NOMBRES_DOCUMENTO[$tipo] ?? $tipo,
                'plazo_dias' => $dias,
                'descripcion' => "Envío permitido hasta {$dias} días calendario desde la emisión",
            ];
        }

        return $plazos;
    }
}
