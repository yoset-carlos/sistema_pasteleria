<article class="myn-panel dashboard-stock-panel">
    <header class="myn-panel-header"><div><h2>Por reponer</h2><p>Productos con stock mínimo o agotado.</p></div><a href="<?= BASE_URL ?>/inventario">Inventario</a></header>
    <?php if ($stock_bajo): ?>
    <ul class="dashboard-stock-list" role="list">
        <?php foreach ($stock_bajo as $producto): ?>
        <li>
            <span><?= htmlspecialchars((string)$producto->nombre) ?></span>
            <strong class="<?= (float)$producto->stock_actual <= 0 ? 'is-empty' : '' ?>"><?= number_format((float)$producto->stock_actual, 0) ?> / mín. <?= number_format((float)$producto->stock_minimo, 0) ?></strong>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php else: ?>
    <p class="dashboard-empty">No hay productos por debajo de su stock mínimo.</p>
    <?php endif; ?>
</article>
