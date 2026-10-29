<?php

final class SalePricing
{
    private const PAYMENT_METHODS = ['EFECTIVO', 'TARJETA', 'YAPE', 'PLIN', 'TRANSFERENCIA'];

    public static function normalize(array $request, callable $findProduct, bool $canEditPrice): array
    {
        $items = $request['items'] ?? null;
        if (!is_array($items) || count($items) < 1 || count($items) > 100) {
            throw new InvalidArgumentException('Agrega entre 1 y 100 productos.');
        }

        $normalized = [];
        $totalCents = 0;
        foreach ($items as $item) {
            if (!is_array($item)) throw new InvalidArgumentException('Producto inválido.');
            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['cantidad'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1 || !$quantity || $quantity < 1 || $quantity > 999) {
                throw new InvalidArgumentException('Revisa productos y cantidades.');
            }
            $product = $findProduct($id);
            if (!$product || (int)($product->estado ?? 0) !== 1) {
                throw new InvalidArgumentException('El producto ya no está disponible.');
            }
            $catalogCents = self::cents($product->precio_venta ?? null);
            if ($catalogCents < 1) throw new InvalidArgumentException('El producto no tiene un precio válido.');
            $requestedCents = array_key_exists('precio', $item) ? self::cents($item['precio']) : $catalogCents;
            if ($requestedCents < 1 || (!$canEditPrice && $requestedCents !== $catalogCents)) {
                throw new InvalidArgumentException('El precio del producto no coincide con el catálogo.');
            }
            $totalCents += $requestedCents * $quantity;
            if ($totalCents > 1000000000) throw new InvalidArgumentException('El total supera el límite permitido.');

            if (isset($item['nota']) && !is_string($item['nota'])) {
                throw new InvalidArgumentException('Nota de producto inválida.');
            }
            $note = trim($item['nota'] ?? '');
            if (mb_strlen($note) > 500) throw new InvalidArgumentException('La nota del producto es demasiado larga.');
            $line = ['id' => $id, 'cantidad' => $quantity, 'precio' => $requestedCents / 100, 'nota' => $note];
            if (isset($item['pedido_detalle_id'])) {
                $detailId = filter_var($item['pedido_detalle_id'], FILTER_VALIDATE_INT);
                if (!$detailId || $detailId < 1) throw new InvalidArgumentException('Detalle de pedido inválido.');
                $line['pedido_detalle_id'] = $detailId;
            }
            $normalized[] = $line;
        }

        if (array_key_exists('total', $request) && self::cents($request['total']) !== $totalCents) {
            throw new InvalidArgumentException('El total de la venta cambió. Actualiza el carrito.');
        }
        $payments = self::normalizePayments($request, $totalCents);
        return ['items' => $normalized, 'total' => $totalCents / 100, 'pagos' => $payments];
    }

    private static function normalizePayments(array $request, int $totalCents): array
    {
        $payments = $request['pagos'] ?? null;
        if ($payments === null || $payments === []) {
            $method = $request['metodo_pago'] ?? null;
            if (!in_array($method, self::PAYMENT_METHODS, true)) {
                throw new InvalidArgumentException('Selecciona un medio de pago válido.');
            }
            return [['metodo' => $method, 'monto' => $totalCents / 100]];
        }
        if (!is_array($payments) || count($payments) > 5) {
            throw new InvalidArgumentException('Pagos inválidos.');
        }
        $normalized = [];
        $nonCashCents = 0;
        $cashCents = 0;
        foreach ($payments as $payment) {
            if (!is_array($payment) || !in_array($payment['metodo'] ?? null, self::PAYMENT_METHODS, true)) {
                throw new InvalidArgumentException('Medio de pago inválido.');
            }
            $cents = self::cents($payment['monto'] ?? null);
            if ($cents < 1) throw new InvalidArgumentException('Monto de pago inválido.');
            $method = $payment['metodo'];
            if ($method === 'EFECTIVO') $cashCents += $cents;
            else $nonCashCents += $cents;
            $normalized[] = ['metodo' => $method, 'monto' => $cents / 100,
                'referencia' => trim((string)($payment['referencia'] ?? ''))];
        }
        if ($nonCashCents > $totalCents || $nonCashCents + $cashCents < $totalCents
            || ($cashCents === 0 && $nonCashCents !== $totalCents)) {
            throw new InvalidArgumentException('Los pagos no coinciden con el total.');
        }
        // El efectivo recibido puede incluir vuelto; solo se registra el importe de la venta.
        $cashToRecord = $totalCents - $nonCashCents;
        foreach ($normalized as &$payment) {
            if ($payment['metodo'] !== 'EFECTIVO') continue;
            $record = min(self::cents($payment['monto']), $cashToRecord);
            $payment['monto'] = $record / 100;
            $cashToRecord -= $record;
        }
        unset($payment);
        return array_values(array_filter($normalized, static fn(array $payment): bool => $payment['monto'] > 0));
    }

    private static function cents($value): int
    {
        if (!is_int($value) && !is_float($value) && !is_string($value)) {
            throw new InvalidArgumentException('Importe inválido.');
        }
        if (is_float($value)) {
            if (!is_finite($value) || abs($value - round($value, 2)) > 0.0000001) {
                throw new InvalidArgumentException('Importe inválido.');
            }
            $value = number_format($value, 2, '.', '');
        }
        $text = (string)$value;
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $text)) {
            throw new InvalidArgumentException('Importe inválido.');
        }
        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');
        if (strlen($whole) > 8) throw new InvalidArgumentException('Importe demasiado alto.');
        return (int)$whole * 100 + (int)str_pad($fraction, 2, '0');
    }
}
