<?php

namespace App\Helpers;

/**
 * Helper para formatear números de forma inteligente
 * Especialmente útil para cantidades por peso (kg, gramos, etc.)
 */
class NumberFormatHelper
{
    /**
     * Unidades de medida que típicamente usan decimales (peso, volumen, etc.)
     */
    const UNIDADES_PESO = ['KGM', 'KG', 'GRM', 'GR', 'LTR', 'LT', 'MTR', 'MT', 'MTK', 'M2', 'MTQ', 'M3', 'TNE', 'TN'];

    /**
     * Formatear cantidad de forma inteligente
     * - Para unidades de peso/volumen: muestra hasta 3 decimales (sin ceros innecesarios)
     * - Para unidades enteras (NIU, UND): muestra enteros o hasta 2 decimales
     *
     * @param float|int $cantidad
     * @param string|null $unidad Código de unidad de medida
     * @param int $maxDecimales Máximo de decimales a mostrar (por defecto 3)
     * @return string
     */
    public static function formatCantidad($cantidad, ?string $unidad = null, int $maxDecimales = 3): string
    {
        if ($cantidad === null) {
            return '0';
        }

        $cantidad = (float) $cantidad;

        // Determinar decimales según tipo de unidad
        $unidadUpper = strtoupper($unidad ?? 'NIU');

        // Para unidades de peso/volumen, usar más decimales
        if (in_array($unidadUpper, self::UNIDADES_PESO)) {
            return self::formatDecimalesInteligente($cantidad, $maxDecimales);
        }

        // Para unidades enteras (NIU, UND, etc.)
        // Si es número entero, mostrar sin decimales
        if (floor($cantidad) == $cantidad) {
            return number_format($cantidad, 0, '.', ',');
        }

        // Si tiene decimales, mostrar hasta 2
        return self::formatDecimalesInteligente($cantidad, 2);
    }

    /**
     * Formatear número eliminando ceros innecesarios a la derecha
     *
     * @param float $numero
     * @param int $maxDecimales
     * @return string
     */
    public static function formatDecimalesInteligente(float $numero, int $maxDecimales = 3): string
    {
        // Formatear con máximo de decimales
        $formatted = number_format($numero, $maxDecimales, '.', ',');

        // Eliminar ceros innecesarios a la derecha del decimal
        $formatted = rtrim($formatted, '0');
        $formatted = rtrim($formatted, '.');

        return $formatted;
    }

    /**
     * Formatear precio/monto monetario (siempre 2 decimales)
     *
     * @param float|int $monto
     * @return string
     */
    public static function formatMonto($monto): string
    {
        if ($monto === null) {
            return '0.00';
        }

        return number_format((float) $monto, 2, '.', ',');
    }

    /**
     * Formatear precio unitario con más precisión si es necesario
     * Útil cuando el precio por kg tiene muchos decimales
     *
     * @param float|int $precio
     * @param int $maxDecimales
     * @return string
     */
    public static function formatPrecioUnitario($precio, int $maxDecimales = 4): string
    {
        if ($precio === null) {
            return '0.00';
        }

        $precio = (float) $precio;

        // Si el precio tiene más de 2 decimales significativos, mostrar más
        $formatted = number_format($precio, $maxDecimales, '.', ',');
        $formatted = rtrim($formatted, '0');

        // Asegurar mínimo 2 decimales para precios
        $parts = explode('.', $formatted);
        if (!isset($parts[1]) || strlen($parts[1]) < 2) {
            return number_format($precio, 2, '.', ',');
        }

        return $formatted;
    }

    /**
     * Calcular total de línea con alta precisión
     *
     * @param float $cantidad
     * @param float $precioUnitario
     * @param float $descuento
     * @return float
     */
    public static function calcularTotalLinea(float $cantidad, float $precioUnitario, float $descuento = 0): float
    {
        $subtotal = $cantidad * $precioUnitario;
        return round($subtotal - $descuento, 2);
    }

    /**
     * Obtener nombre de unidad de medida
     *
     * @param string $codigo
     * @return string
     */
    public static function getNombreUnidad(string $codigo): string
    {
        $unidades = [
            'NIU' => 'UND',
            'UND' => 'UND',
            'KGM' => 'KG',
            'KG' => 'KG',
            'GRM' => 'GR',
            'GR' => 'GR',
            'LTR' => 'LT',
            'LT' => 'LT',
            'MTR' => 'MT',
            'MT' => 'MT',
            'MTK' => 'M2',
            'M2' => 'M2',
            'MTQ' => 'M3',
            'M3' => 'M3',
            'TNE' => 'TN',
            'TN' => 'TN',
            'BX' => 'CAJA',
            'PK' => 'PAQ',
            'DZN' => 'DOC',
            'DOC' => 'DOC',
            'CEN' => 'CIENTO',
            'MIL' => 'MILLAR',
            'SET' => 'SET',
            'PR' => 'PAR',
        ];

        $codigoUpper = strtoupper($codigo);
        return $unidades[$codigoUpper] ?? $codigoUpper;
    }

    /**
     * Verificar si una unidad es de peso/volumen
     *
     * @param string $unidad
     * @return bool
     */
    public static function esUnidadPeso(string $unidad): bool
    {
        return in_array(strtoupper($unidad), self::UNIDADES_PESO);
    }
}
