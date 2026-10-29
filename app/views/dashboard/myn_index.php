<?php require APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/dashboard.css') ?>">

<?php
$nombreDia = ucfirst((new DateTime($hoy))->format('l'));
$nombresDias = ['Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles', 'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado', 'Sunday' => 'Domingo'];
$nombreDia = $nombresDias[(new DateTime($hoy))->format('l')] ?? $nombreDia;
$maxVentaSemana = max(array_column($ventas_semana, 'total')) ?: 1;
$totalMediosPago = array_sum(array_map(static fn($medio) => (float)$medio->total, $medios_pago)) ?: 1;
$horaActual = (int)date('G');
$saludo = $horaActual < 12 ? 'Buenos días' : ($horaActual < 19 ? 'Buenas tardes' : 'Buenas noches');
$fechaLarga = $nombreDia . ', ' . date('d', strtotime($hoy)) . ' de ' . [
    1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
    7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
][(int)date('n', strtotime($hoy))];
$cajaAbierta = count($cajas_abiertas) > 0;
$estadoCajaTexto = $rol === 'CAJERO' && $puede_caja
    ? ($sesion_propia ? 'Tu caja está abierta' : 'Sin turno propio abierto')
    : ($puede_caja ? ($cajaAbierta ? 'Cajas abiertas: ' . count($cajas_abiertas) : 'No hay cajas abiertas') : 'Operación en curso');
?>

<div class="dashboard-shell">
<?php if (($_GET['error'] ?? '') === 'acceso_denegado'): ?>
<div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
    <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
    <div><strong>Tu sesión continúa activa.</strong> Esta opción requiere permisos de administrador.</div>
</div>
<?php endif; ?>

<section class="dashboard-greeting">
    <div>
        <h1><?= $saludo ?>, <?= htmlspecialchars((string)$user) ?></h1>
        <p><span><?= htmlspecialchars($fechaLarga) ?></span><span class="dashboard-cash-status<?= ($rol === 'CAJERO' ? (bool)$sesion_propia : $cajaAbierta) ? ' is-open' : '' ?>"><?= htmlspecialchars($estadoCajaTexto) ?></span></p>
    </div>
    <div class="dashboard-greeting-actions">
        <a href="<?= BASE_URL ?>/mesas"><i class="bi bi-table" aria-hidden="true"></i> Mesas</a>
        <?php if ($puede_caja): ?><a href="<?= BASE_URL ?>/caja"><i class="bi bi-wallet2" aria-hidden="true"></i> Caja</a><?php endif; ?>
        <a href="<?= BASE_URL ?>/pos"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i> Punto de venta</a>
        <?php if ($puede_emitir_externa): ?><a href="<?= BASE_URL ?>/facturacion/emitir"><i class="bi bi-file-earmark-plus" aria-hidden="true"></i> Emitir fuera de caja</a><?php endif; ?>
        <?php if ($puede_reportes): ?><a href="<?= BASE_URL ?>/reportes"><i class="bi bi-bar-chart-line" aria-hidden="true"></i> Reportes</a><?php endif; ?>
    </div>
</section>

<?php if ($rol === 'CAJERO' && $puede_caja): ?>
<section class="dashboard-shift" aria-labelledby="dashboardMiCaja">
    <div>
        <p class="dashboard-shift-label">Mi turno</p>
        <h2 id="dashboardMiCaja"><?= $sesion_propia ? htmlspecialchars((string)$sesion_propia->caja_nombre) : 'Aún no tienes una caja abierta' ?></h2>
        <p><?= $sesion_propia ? 'Efectivo esperado para rendir en tu turno.' : 'Abre una caja para comenzar y consultar la rendición de tu turno.' ?></p>
    </div>
    <?php if ($sesion_propia): ?>
    <strong>S/ <?= number_format($rendicion_propia['esperado'], 2) ?></strong>
    <a href="<?= BASE_URL ?>/caja?caja_id=<?= (int)$sesion_propia->caja_id ?>">Ver mi caja y rendición</a>
    <?php else: ?>
    <a href="<?= BASE_URL ?>/caja">Ir a cajas</a>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="myn-panel dashboard-now-panel" aria-labelledby="dashboardPendientes">
    <header class="myn-panel-header"><h2 id="dashboardPendientes"><?= $rol === 'CAJERO' ? 'Tu turno ahora' : ($rol === 'MOZO' ? 'Salón ahora' : 'Operación ahora') ?></h2></header>
    <div class="dashboard-now-list">
        <?php if ($puede_caja): ?><a href="<?= BASE_URL ?>/caja"><span>Cajas abiertas en el negocio</span><strong><?= count($cajas_abiertas) ?></strong><small><?= count($cajas_abiertas) ? 'Revisar turnos y rendiciones' : 'Abrir una caja para comenzar' ?></small></a><?php endif; ?>
        <a href="<?= BASE_URL ?>/mesas"><span>Pedidos en curso</span><strong><?= $pedidos_abiertos ?></strong><small><?= $pedidos_abiertos ? 'Revisar mesas activas' : 'No hay pedidos abiertos' ?></small></a>
        <a href="<?= BASE_URL ?>/mesas"><span>Comandas por enviar</span><strong><?= $comandas_pendientes ?></strong><small><?= $comandas_pendientes ? 'Pendientes de cocina' : 'Cocina al día' ?></small></a>
        <?php if ($puede_facturacion): ?><a href="<?= BASE_URL ?>/facturacion"><span>Documentos por revisar</span><strong><?= $documentos_en_proceso ?></strong><small><?= $documentos_en_proceso ? 'Ver comprobantes pendientes' : 'Sin pendientes de facturación' ?></small></a><?php endif; ?>
    </div>
</section>

<?php if ($puede_reportes): ?>
<section class="dashboard-metrics" aria-label="Indicadores del día">
    <article class="dashboard-metric dashboard-metric--primary">
        <span class="dashboard-metric-ghost"><i class="bi bi-cash-coin" aria-hidden="true"></i></span>
        <div class="dashboard-metric-head"><span class="dashboard-metric-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></span><p>Ventas del negocio hoy · <?= number_format($cantidad_ventas_hoy) ?> <?= $cantidad_ventas_hoy === 1 ? 'venta' : 'ventas' ?></p></div>
        <strong>S/ <?= number_format($ventas_hoy, 2) ?></strong>
        <span>Incluye emisiones fuera de caja: S/ <?= number_format($ventas_externas_hoy, 2) ?></span>
        <span class="dashboard-metric-line"><i style="width: <?= $ventas_hoy > 0 ? '100' : '0' ?>%"></i></span>
    </article>
    <article class="dashboard-metric">
        <span class="dashboard-metric-ghost"><i class="bi bi-clipboard2-check" aria-hidden="true"></i></span>
        <div class="dashboard-metric-head"><span class="dashboard-metric-icon"><i class="bi bi-clipboard2-check" aria-hidden="true"></i></span><p>Ticket promedio de hoy</p></div>
        <strong>S/ <?= number_format($ticket_promedio, 2) ?></strong>
        <span>Promedio de las ventas de hoy</span>
        <span class="dashboard-metric-line"><i style="width: <?= $ticket_promedio > 0 ? '100' : '0' ?>%"></i></span>
    </article>
    <article class="dashboard-metric">
        <span class="dashboard-metric-ghost"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
        <div class="dashboard-metric-head"><span class="dashboard-metric-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><p>Ventas del mes</p></div>
        <strong>S/ <?= number_format($ventas_mes, 2) ?></strong>
        <span>Acumulado desde el día 1</span>
        <span class="dashboard-metric-line"><i style="width: <?= $ventas_mes > 0 ? '100' : '0' ?>%"></i></span>
    </article>
    <article class="dashboard-metric">
        <span class="dashboard-metric-ghost"><i class="bi bi-table" aria-hidden="true"></i></span>
        <div class="dashboard-metric-head"><span class="dashboard-metric-icon"><i class="bi bi-table" aria-hidden="true"></i></span><p>Mesas ocupadas</p></div>
        <strong><?= $mesas_ocupadas ?> de <?= $mesas_total ?></strong>
        <span><?= $mesas_total ? round(($mesas_ocupadas / $mesas_total) * 100) : 0 ?>% del local · <?= max(0, $mesas_total - $mesas_ocupadas) ?> libres</span>
        <span class="dashboard-metric-line"><i style="width: <?= $mesas_total ? min(100, ($mesas_ocupadas / $mesas_total) * 100) : 0 ?>%"></i></span>
    </article>
</section>

<section class="dashboard-layout dashboard-layout--top">
    <article class="myn-panel dashboard-chart-panel">
        <header class="myn-panel-header">
            <div>
                <h2>Ventas de los últimos 7 días</h2>
                <p>Ventas del negocio por día, incluidas las emitidas fuera de caja.</p>
            </div>
            <strong>S/ <?= number_format(array_sum(array_column($ventas_semana, 'total')), 2) ?></strong>
        </header>
        <div class="dashboard-bars" role="img" aria-label="Ventas cobradas durante los últimos siete días">
            <?php foreach ($ventas_semana as $ventaDia): ?>
            <?php $altura = max(4, (int)round(($ventaDia['total'] / $maxVentaSemana) * 100)); ?>
            <div class="dashboard-bar-item" title="<?= htmlspecialchars($ventaDia['etiqueta']) ?>: S/ <?= number_format($ventaDia['total'], 2) ?>">
                <span class="dashboard-bar-value">S/ <?= number_format($ventaDia['total'], 0) ?></span>
                <span class="dashboard-bar-track"><span style="height: <?= $altura ?>%"></span></span>
                <span class="dashboard-bar-label"><?= htmlspecialchars($ventaDia['etiqueta']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </article>

</section>

<section class="dashboard-layout dashboard-layout--bottom">
    <article class="myn-panel dashboard-list-panel">
        <header class="myn-panel-header">
            <div><h2>Lo más vendido hoy</h2><p>Productos con más unidades vendidas.</p></div>
            <a href="<?= BASE_URL ?>/reportes">Ver reportes</a>
        </header>
        <?php if ($top_productos): ?>
        <ol class="dashboard-ranked-list">
            <?php foreach ($top_productos as $indice => $producto): ?>
            <li>
                <span class="dashboard-rank"><?= $indice + 1 ?></span>
                <span class="dashboard-list-name"><?= htmlspecialchars((string)$producto->nombre) ?></span>
                <span class="dashboard-list-detail"><?= number_format((float)$producto->cantidad, 0) ?> unid.</span>
                <strong>S/ <?= number_format((float)$producto->total, 2) ?></strong>
            </li>
            <?php endforeach; ?>
        </ol>
        <?php else: ?>
        <p class="dashboard-empty">Aquí aparecerán los productos más vendidos cuando se registren ventas.</p>
        <?php endif; ?>
    </article>

    <article class="myn-panel dashboard-payment-panel">
        <header class="myn-panel-header"><div><h2>Cómo pagaron hoy</h2><p>Todos los medios del negocio, incluidas ventas fuera de caja.</p></div></header>
        <?php if ($medios_pago): ?>
        <ul class="dashboard-payment-list" role="list">
            <?php foreach ($medios_pago as $medio): ?>
            <?php $porcentaje = max(2, ((float)$medio->total / $totalMediosPago) * 100); ?>
            <li>
                <div><span><?= htmlspecialchars(ucfirst(strtolower((string)$medio->metodo_pago))) ?></span><strong>S/ <?= number_format((float)$medio->total, 2) ?></strong></div>
                <span class="dashboard-payment-track"><span style="width: <?= number_format($porcentaje, 2, '.', '') ?>%"></span></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="dashboard-empty">Los medios de pago aparecerán con la primera venta del día.</p>
        <?php endif; ?>
    </article>

    <?php if ($puede_inventario) require APP_PATH . '/views/dashboard/_stock_panel.php'; ?>
</section>
<?php endif; ?>

<?php if (!$puede_reportes && $puede_inventario): ?>
<section class="dashboard-layout dashboard-layout--bottom" aria-label="Inventario">
    <?php require APP_PATH . '/views/dashboard/_stock_panel.php'; ?>
</section>
<?php endif; ?>

</div>

<?php require APP_PATH . '/views/layouts/footer.php'; ?>
