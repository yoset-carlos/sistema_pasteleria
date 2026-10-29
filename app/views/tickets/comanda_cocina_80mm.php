<?php
$numeroComanda = $numero_comanda ?? '';
$modoComanda = $modo_comanda ?? 'venta';
$mesaComanda = $mesa_comanda ?? null;
$responsableComanda = $responsable_comanda ?? 'Sistema';
$fechaComanda = $fecha_comanda ?? date('Y-m-d H:i:s');
$clienteComanda = $cliente_comanda ?? null;
$ticketComanda = $ticket_comanda ?? $numeroComanda;
$impresionIntegrada = ($_GET['embed'] ?? '') === '1';

$grupos = [];
foreach ($detalles as $detalle) {
    $nombreBase = preg_replace('/\s*\(.*\)$/', '', (string)$detalle->nombre);
    $clave = $detalle->producto_id . '_' . $detalle->precio_unitario . '_' . $nombreBase;

    if (!isset($grupos[$clave])) {
        $grupos[$clave] = (object)[
            'nombre' => $nombreBase,
            'precio_unitario' => (float)$detalle->precio_unitario,
            'cantidad' => 0,
            'notas' => [],
        ];
    }

    $grupos[$clave]->cantidad += (float)$detalle->cantidad;
    if (!empty($detalle->notas)) {
        foreach (explode(' | ', $detalle->notas) as $nota) {
            $nota = trim($nota);
            if ($nota !== '') {
                $grupos[$clave]->notas[$nota] = ($grupos[$clave]->notas[$nota] ?? 0) + (float)$detalle->cantidad;
            }
        }
    }
}

$formatearCantidad = static function ($cantidad) {
    return floor($cantidad) == $cantidad ? (string)(int)$cantidad : rtrim(rtrim(number_format($cantidad, 2, '.', ''), '0'), '.');
};

foreach ($grupos as $grupo) {
    uksort($grupo->notas, static function ($a, $b) {
        $prioridad = static function ($texto) {
            if (stripos($texto, 'SOPA') !== false) return 1;
            if (stripos($texto, 'ENTRADA') !== false) return 2;
            return 3;
        };

        $prioridadA = $prioridad($a);
        $prioridadB = $prioridad($b);
        return $prioridadA === $prioridadB ? strcasecmp($a, $b) : $prioridadA - $prioridadB;
    });
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comanda <?= htmlspecialchars((string)$numeroComanda, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/comanda.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/comanda.css') ?>">
</head>
<body<?= $impresionIntegrada ? '' : ' onload="setTimeout(function () { window.print(); }, 50)"' ?>>
    <article class="comanda-ticket comanda-ticket--<?= $modoComanda === 'pedido' ? 'pedido' : 'venta' ?>">
        <header class="comanda-ticket__header">
            <h1 class="comanda-ticket__title">Comanda</h1>
            <div class="comanda-ticket__mesa">Mesa</div>
        </header>

        <div class="comanda-ticket__separator-thick"></div>

        <div class="comanda-ticket__meta">
            <?php if ($mesaComanda !== null && $mesaComanda !== ''): ?>
                Mesa: <?= htmlspecialchars((string)$mesaComanda, ENT_QUOTES, 'UTF-8') ?><br>
            <?php endif; ?>
            Fecha: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($fechaComanda)), ENT_QUOTES, 'UTF-8') ?><br>
            <?= $modoComanda === 'pedido' ? 'Mozo' : 'Cajero' ?>: <?= htmlspecialchars((string)$responsableComanda, ENT_QUOTES, 'UTF-8') ?><br>
            <?php if ($modoComanda === 'venta' && $clienteComanda): ?>
                Cliente: <?= htmlspecialchars((string)$clienteComanda, ENT_QUOTES, 'UTF-8') ?><br>
            <?php endif; ?>
            Ticket: <?= htmlspecialchars((string)$ticketComanda, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <table class="comanda-ticket__table">
            <thead>
                <tr>
                    <th class="comanda-ticket__qty">CANT</th>
                    <th class="comanda-ticket__description">PRODUCTO</th>
                    <th class="comanda-ticket__price">PRECIO</th>
                    <th class="comanda-ticket__total-column">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php $totalGeneral = 0; ?>
                <?php foreach ($grupos as $grupo): ?>
                    <?php $subtotal = $grupo->cantidad * $grupo->precio_unitario; $totalGeneral += $subtotal; ?>
                    <tr>
                        <td class="comanda-ticket__qty"><?= htmlspecialchars($formatearCantidad($grupo->cantidad), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="comanda-ticket__description">
                            <span class="comanda-ticket__product"><?= htmlspecialchars((string)$grupo->nombre, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php foreach ($grupo->notas as $nota => $cantidadNota): ?>
                                <span class="comanda-ticket__detail">- <?= htmlspecialchars($formatearCantidad($cantidadNota) . ' ' . $nota, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endforeach; ?>
                        </td>
                        <td class="comanda-ticket__price"><?= number_format($grupo->precio_unitario, 2) ?></td>
                        <td class="comanda-ticket__total-column"><?= number_format($subtotal, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="comanda-ticket__separator-thin"></div>
        <div class="comanda-ticket__grand-total">TOTAL: S/ <?= number_format($totalGeneral, 2) ?></div>
        <footer class="comanda-ticket__footer">--- FIN DE IMPRESIÓN ---</footer>
    </article>
</body>
</html>
