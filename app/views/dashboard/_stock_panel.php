<article class="myn-panel dash-panel dash-stock">
    <header class="dash-panel-header"><div><h2>Por reponer</h2><p>Productos con stock mínimo o agotado.</p></div><a class="dash-link" href="<?= BASE_URL ?>/inventario">Inventario <i class="bi bi-arrow-right" aria-hidden="true"></i></a></header>
    <?php if ($stock_bajo): ?>
    <ul class="dash-stock-list" role="list">
        <?php foreach ($stock_bajo as $producto): ?>
        <?php $agotado = (float)$producto->stock_actual <= 0; ?>
        <li class="<?= $agotado ? 'is-empty' : 'is-low' ?>">
            <span class="dash-stock-name"><?= htmlspecialchars((string)$producto->nombre) ?></span>
            <span class="dash-stock-badge"><?= $agotado ? 'Agotado' : 'Bajo' ?></span>
            <strong><?= number_format((float)$producto->stock_actual, 0) ?> <small>/ mín. <?= number_format((float)$producto->stock_minimo, 0) ?></small></strong>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php else: ?>
    <p class="dash-empty is-ok"><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Todo en orden: ningún producto está por debajo de su stock mínimo.</span></p>
    <?php endif; ?>
</article>
