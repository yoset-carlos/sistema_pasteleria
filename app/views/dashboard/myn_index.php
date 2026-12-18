<?php require APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/dashboard.css') ?>">

<?php
$nombreDia = ucfirst((new DateTime($hoy))->format('l'));
$nombresDias = ['Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles', 'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado', 'Sunday' => 'Domingo'];
$nombreDia = $nombresDias[(new DateTime($hoy))->format('l')] ?? $nombreDia;
$maxVentaSemana = max(array_column($ventas_semana, 'total')) ?: 1;
$totalSemana = array_sum(array_column($ventas_semana, 'total'));
$totalMediosPago = array_sum(array_map(static fn($medio) => (float)$medio->total, $medios_pago)) ?: 1;
$horaActual = (int)date('G');
$saludo = $horaActual < 12 ? 'Buenos días' : ($horaActual < 19 ? 'Buenas tardes' : 'Buenas noches');
$fechaLarga = $nombreDia . ', ' . date('d', strtotime($hoy)) . ' de ' . [
    1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
    7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
][(int)date('n', strtotime($hoy))];
$cajaAbierta = count($cajas_abiertas) > 0;
$estadoAbierto = $rol === 'CAJERO' ? (bool)$sesion_propia : $cajaAbierta;
$estadoCajaTexto = $rol === 'CAJERO' && $puede_caja
    ? ($sesion_propia ? 'Tu caja está abierta' : 'Sin turno propio abierto')
    : ($puede_caja ? ($cajaAbierta ? 'Cajas abiertas: ' . count($cajas_abiertas) : 'No hay cajas abiertas') : 'Operación en curso');
$ocupacion = $mesas_total ? min(100, ($mesas_ocupadas / $mesas_total) * 100) : 0;
$tituloAtencion = $rol === 'CAJERO' ? 'Tu turno ahora' : ($rol === 'MOZO' ? 'Salón ahora' : 'Operación ahora');
?>

<div class="dashboard-shell">
<?php if (($_GET['error'] ?? '') === 'acceso_denegado'): ?>
<div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
    <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
    <div><strong>Tu sesión continúa activa.</strong> Esta opción requiere permisos de administrador.</div>
</div>
<?php endif; ?>

<!-- 1. Encabezado: quién, cuándo, estado y la acción principal destacada. -->
<section class="dash-hero">
    <div class="dash-hero-copy">
        <h1><?= $saludo ?>, <?= htmlspecialchars((string)$user) ?></h1>
        <p>
            <span><i class="bi bi-calendar-event" aria-hidden="true"></i> <?= htmlspecialchars($fechaLarga) ?></span>
            <span class="dash-status<?= $estadoAbierto ? ' is-open' : '' ?>"><?= htmlspecialchars($estadoCajaTexto) ?></span>
        </p>
    </div>
    <nav class="dash-actions" aria-label="Accesos rápidos">
        <a class="dash-action" href="<?= BASE_URL ?>/mesas"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><span>Mesas</span></a>
        <?php if ($puede_caja): ?><a class="dash-action" href="<?= BASE_URL ?>/caja"><i class="bi bi-wallet2" aria-hidden="true"></i><span>Caja</span></a><?php endif; ?>
        <?php if ($puede_emitir_externa): ?><a class="dash-action" href="<?= BASE_URL ?>/facturacion/emitir"><i class="bi bi-file-earmark-plus" aria-hidden="true"></i><span>Emitir fuera de caja</span></a><?php endif; ?>
        <?php if ($puede_reportes): ?><a class="dash-action" href="<?= BASE_URL ?>/reportes"><i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Reportes</span></a><?php endif; ?>
        <a class="dash-action dash-action--primary" href="<?= BASE_URL ?>/pos"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i><span>Punto de venta</span></a>
    </nav>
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

<?php if ($puede_reportes): ?>
<!-- 2. Resumen de hoy: cuatro cifras clave, la venta del día como protagonista. -->
<section class="dash-section" aria-labelledby="dashResumen">
    <h2 class="dash-section-title" id="dashResumen">Resumen de hoy</h2>
    <div class="dash-kpis">
        <article class="dash-kpi dash-kpi--hero">
            <div class="dash-kpi-head"><span class="dash-kpi-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></span><p>Ventas de hoy</p></div>
            <strong class="dash-kpi-value">S/ <?= number_format($ventas_hoy, 2) ?></strong>
            <p class="dash-kpi-meta"><?= number_format($cantidad_ventas_hoy) ?> <?= $cantidad_ventas_hoy === 1 ? 'venta' : 'ventas' ?> · fuera de caja S/ <?= number_format($ventas_externas_hoy, 2) ?></p>
        </article>
        <article class="dash-kpi">
            <div class="dash-kpi-head"><span class="dash-kpi-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span><p>Ticket promedio</p></div>
            <strong class="dash-kpi-value">S/ <?= number_format($ticket_promedio, 2) ?></strong>
            <p class="dash-kpi-meta">Gasto medio por venta hoy</p>
        </article>
        <article class="dash-kpi">
            <div class="dash-kpi-head"><span class="dash-kpi-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><p>Ventas del mes</p></div>
            <strong class="dash-kpi-value">S/ <?= number_format($ventas_mes, 2) ?></strong>
            <p class="dash-kpi-meta">Acumulado desde el día 1</p>
        </article>
        <article class="dash-kpi">
            <div class="dash-kpi-head"><span class="dash-kpi-icon"><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i></span><p>Mesas ocupadas</p></div>
            <strong class="dash-kpi-value"><?= $mesas_ocupadas ?> <small>de <?= $mesas_total ?></small></strong>
            <div class="dash-meter" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= round($ocupacion) ?>" aria-label="Ocupación del local"><span style="width: <?= number_format($ocupacion, 2, '.', '') ?>%"></span></div>
            <p class="dash-kpi-meta"><?= round($ocupacion) ?>% del local · <?= max(0, $mesas_total - $mesas_ocupadas) ?> libres</p>
        </article>
    </div>
</section>
<?php endif; ?>

<!-- 3. Lo que requiere atención: pendientes con estado visible. -->
<section class="dash-section" aria-labelledby="dashboardPendientes">
    <h2 class="dash-section-title" id="dashboardPendientes"><?= $tituloAtencion ?></h2>
    <div class="dash-tasks">
        <?php if ($puede_caja): ?>
        <a class="dash-task <?= $cajaAbierta ? 'is-ok' : 'is-alert' ?>" href="<?= BASE_URL ?>/caja">
            <span class="dash-task-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span>
            <span class="dash-task-body"><span class="dash-task-label">Cajas abiertas</span><small><?= $cajaAbierta ? 'Revisar turnos y rendiciones' : 'Abre una caja para comenzar' ?></small></span>
            <strong class="dash-task-count"><?= count($cajas_abiertas) ?></strong>
            <i class="bi bi-chevron-right dash-task-go" aria-hidden="true"></i>
        </a>
        <?php endif; ?>
        <a class="dash-task <?= $pedidos_abiertos ? 'is-info' : 'is-ok' ?>" href="<?= BASE_URL ?>/mesas">
            <span class="dash-task-icon"><i class="bi bi-cup-hot" aria-hidden="true"></i></span>
            <span class="dash-task-body"><span class="dash-task-label">Pedidos en curso</span><small><?= $pedidos_abiertos ? 'Revisar mesas activas' : 'No hay pedidos abiertos' ?></small></span>
            <strong class="dash-task-count"><?= $pedidos_abiertos ?></strong>
            <i class="bi bi-chevron-right dash-task-go" aria-hidden="true"></i>
        </a>
        <a class="dash-task <?= $comandas_pendientes ? 'is-alert' : 'is-ok' ?>" href="<?= BASE_URL ?>/mesas">
            <span class="dash-task-icon"><i class="bi bi-fire" aria-hidden="true"></i></span>
            <span class="dash-task-body"><span class="dash-task-label">Comandas por enviar</span><small><?= $comandas_pendientes ? 'Pendientes de cocina' : 'Cocina al día' ?></small></span>
            <strong class="dash-task-count"><?= $comandas_pendientes ?></strong>
            <i class="bi bi-chevron-right dash-task-go" aria-hidden="true"></i>
        </a>
        <?php if ($puede_facturacion): ?>
        <a class="dash-task <?= $documentos_en_proceso ? 'is-alert' : 'is-ok' ?>" href="<?= BASE_URL ?>/facturacion">
            <span class="dash-task-icon"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span>
            <span class="dash-task-body"><span class="dash-task-label">Documentos por revisar</span><small><?= $documentos_en_proceso ? 'Ver comprobantes pendientes' : 'Sin pendientes de facturación' ?></small></span>
            <strong class="dash-task-count"><?= $documentos_en_proceso ?></strong>
            <i class="bi bi-chevron-right dash-task-go" aria-hidden="true"></i>
        </a>
        <?php endif; ?>
    </div>
</section>

<?php if ($puede_reportes): ?>
<!-- 4. Tendencia de la semana. -->
<section class="myn-panel dash-panel dash-chart" aria-labelledby="dashSemana">
    <header class="dash-panel-header">
        <div>
            <h2 id="dashSemana">Ventas de los últimos 7 días</h2>
            <p>Incluye las ventas emitidas fuera de caja.</p>
        </div>
        <div class="dash-panel-total"><small>Total semana</small><strong>S/ <?= number_format($totalSemana, 2) ?></strong></div>
    </header>
    <div class="dash-bars<?= $totalSemana > 0 ? '' : ' is-empty' ?>" role="img" aria-label="Ventas cobradas durante los últimos siete días">
        <?php $ultimoDia = count($ventas_semana) - 1; ?>
        <?php foreach ($ventas_semana as $i => $ventaDia): ?>
        <?php $altura = max(3, (int)round(($ventaDia['total'] / $maxVentaSemana) * 100)); ?>
        <div class="dash-bar<?= $i === $ultimoDia ? ' is-today' : '' ?>" title="<?= htmlspecialchars($ventaDia['etiqueta']) ?>: S/ <?= number_format($ventaDia['total'], 2) ?>">
            <span class="dash-bar-value">S/ <?= number_format($ventaDia['total'], 0) ?></span>
            <span class="dash-bar-track"><span style="height: <?= $totalSemana > 0 ? $altura : 3 ?>%"></span></span>
            <span class="dash-bar-label"><?= $i === $ultimoDia ? 'Hoy' : htmlspecialchars($ventaDia['etiqueta']) ?></span>
        </div>
        <?php endforeach; ?>
        <?php if ($totalSemana <= 0): ?>
        <p class="dash-bars-empty"><i class="bi bi-graph-up" aria-hidden="true"></i> Aún no hay ventas esta semana. El gráfico se llenará con la primera venta.</p>
        <?php endif; ?>
    </div>
</section>

<!-- 5. Detalle del día. -->
<section class="dash-grid">
    <article class="myn-panel dash-panel">
        <header class="dash-panel-header">
            <div><h2>Lo más vendido hoy</h2><p>Productos con más unidades vendidas.</p></div>
            <a class="dash-link" href="<?= BASE_URL ?>/reportes">Ver reportes <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </header>
        <?php if ($top_productos): ?>
        <ol class="dash-rank">
            <?php foreach ($top_productos as $indice => $producto): ?>
            <li>
                <span class="dash-rank-pos"><?= $indice + 1 ?></span>
                <span class="dash-rank-name"><?= htmlspecialchars((string)$producto->nombre) ?><small><?= number_format((float)$producto->cantidad, 0) ?> unid.</small></span>
                <strong>S/ <?= number_format((float)$producto->total, 2) ?></strong>
            </li>
            <?php endforeach; ?>
        </ol>
        <?php else: ?>
        <p class="dash-empty"><i class="bi bi-bag-heart" aria-hidden="true"></i><span>Aquí aparecerán los productos más vendidos cuando se registren ventas.</span></p>
        <?php endif; ?>
    </article>

    <article class="myn-panel dash-panel">
        <header class="dash-panel-header"><div><h2>Cómo pagaron hoy</h2><p>Todos los medios, incluidas ventas fuera de caja.</p></div></header>
        <?php if ($medios_pago): ?>
        <ul class="dash-pay" role="list">
            <?php foreach ($medios_pago as $medio): ?>
            <?php $porcentaje = max(2, ((float)$medio->total / $totalMediosPago) * 100); ?>
            <li>
                <div><span><?= htmlspecialchars(ucfirst(strtolower((string)$medio->metodo_pago))) ?></span><strong>S/ <?= number_format((float)$medio->total, 2) ?></strong></div>
                <span class="dash-meter"><span style="width: <?= number_format($porcentaje, 2, '.', '') ?>%"></span></span>
                <small><?= number_format(((float)$medio->total / $totalMediosPago) * 100, 0) ?>% del total</small>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="dash-empty"><i class="bi bi-credit-card" aria-hidden="true"></i><span>Los medios de pago aparecerán con la primera venta del día.</span></p>
        <?php endif; ?>
    </article>

    <?php if ($puede_inventario) require APP_PATH . '/views/dashboard/_stock_panel.php'; ?>
</section>
<?php endif; ?>

<?php if (!$puede_reportes && $puede_inventario): ?>
<section class="dash-grid dash-grid--single" aria-label="Inventario">
    <?php require APP_PATH . '/views/dashboard/_stock_panel.php'; ?>
</section>
<?php endif; ?>

</div>

<?php require APP_PATH . '/views/layouts/footer.php'; ?>
