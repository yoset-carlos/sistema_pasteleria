<?php

require_once dirname(__DIR__) . '/app/core/SalePricing.php';

$catalog = [
    1 => (object)['id' => 1, 'estado' => 1, 'precio_venta' => '12.50'],
    2 => (object)['id' => 2, 'estado' => 1, 'precio_venta' => '3.00'],
];
$lookup = static fn(int $id) => $catalog[$id] ?? null;
$base = [
    'items' => [['id' => 1, 'cantidad' => 2, 'precio' => 12.50]],
    'total' => 25.00,
    'pagos' => [['metodo' => 'EFECTIVO', 'monto' => 30.00]],
];
$result = SalePricing::normalize($base, $lookup, false);
if ((float)$result['total'] !== 25.0 || (float)$result['pagos'][0]['monto'] !== 25.0) {
    throw new RuntimeException('El servidor debe calcular la venta y separar el vuelto.');
}

$rejected = static function (array $request) use ($lookup): void {
    try {
        SalePricing::normalize($request, $lookup, false);
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException('Se aceptó una venta manipulada.');
};
$underpriced = $base;
$underpriced['items'][0]['precio'] = 1.00;
$underpriced['total'] = 2.00;
$rejected($underpriced);
$wrongTotal = $base;
$wrongTotal['total'] = 24.00;
$rejected($wrongTotal);
$unknownProduct = $base;
$unknownProduct['items'][0]['id'] = 999;
$rejected($unknownProduct);
$unpaid = $base;
$unpaid['pagos'][0]['monto'] = 20.00;
$rejected($unpaid);
$duplicate = $base;
$duplicate['items'][0]['cantidad'] = 0;
$rejected($duplicate);

echo "SalePricing: OK\n";
