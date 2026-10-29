<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<?php
    $controlaStock = $producto->control_stock === 'MANUAL';
    $stockBajo = $controlaStock && (float)$producto->stock_actual <= (float)$producto->stock_minimo;
?>

<div class="container mt-4 mb-5">
    <header class="kardex-header">
        <div class="kardex-title">
            <a href="<?= BASE_URL ?>/inventario" class="kardex-back" aria-label="Volver a productos y stock"><i class="bi bi-arrow-left"></i></a>
            <div><p>Producto</p><h1><?= htmlspecialchars($producto->nombre) ?></h1></div>
        </div>
        <div class="kardex-header-actions">
            <?php if ($controlaStock): ?>
                <a href="<?= BASE_URL ?>/inventario/editar/<?= (int)$producto->id ?>" class="btn-kardex-primary"><i class="bi bi-arrow-left-right"></i> Registrar movimiento</a>
            <?php endif; ?>
            <?php if (Auth::hasRole(['ADMIN', 'CAJERO'])): ?>
                <div class="dropdown">
                    <button class="btn-kardex-more" type="button" data-bs-toggle="dropdown" aria-expanded="false">Más opciones <i class="bi bi-three-dots"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end kardex-menu">
                        <?php if ($producto->control_stock === 'RECETA'): ?><li><a class="dropdown-item" href="<?= BASE_URL ?>/recetas/editar/<?= (int)$producto->id ?>"><i class="bi bi-journal-text"></i> Editar receta</a></li><?php endif; ?>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/productos/editar/<?= (int)$producto->id ?>"><i class="bi bi-pencil"></i> Editar producto</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form action="<?= BASE_URL ?>/productos/eliminar/<?= (int)$producto->id ?>" method="POST" onsubmit="return confirm('¿Eliminar este producto?')"><?= Csrf::input() ?><button type="submit" class="dropdown-item kardex-menu-danger"><i class="bi bi-trash3"></i> Eliminar producto</button></form></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <section class="kardex-summary" aria-label="Resumen de stock">
        <div class="kardex-product-icon <?= $stockBajo ? 'is-low' : '' ?>">
            <?php if (!empty($producto->imagen)): ?><img src="<?= BASE_URL ?>/<?= htmlspecialchars($producto->imagen) ?>" alt=""><?php else: ?><i class="bi bi-box-seam"></i><?php endif; ?>
        </div>
        <div class="kardex-summary-main"><span>Stock actual</span><strong class="<?= $stockBajo ? 'is-low' : '' ?>"><?= $controlaStock ? floatval($producto->stock_actual) : '—' ?></strong><small><?= $controlaStock ? 'unidades disponibles' : 'Este producto no tiene stock manual' ?></small></div>
        <?php if ($controlaStock): ?><div class="kardex-summary-detail"><span>Stock mínimo</span><strong><?= floatval($producto->stock_minimo) ?></strong><small class="<?= $stockBajo ? 'is-alert' : '' ?>"><?= $stockBajo ? 'Requiere atención' : 'Nivel saludable' ?></small></div><?php endif; ?>
    </section>

    <section class="kardex-panel" aria-labelledby="kardex-title">
        <div class="kardex-panel-header"><div><h2 id="kardex-title">Kardex</h2><p>Historial de entradas y salidas de este producto.</p></div></div>
        <div class="table-responsive">
            <table class="kardex-table">
                <thead><tr><th>Fecha</th><th>Movimiento</th><th>Concepto</th><th class="text-center">Cantidad</th><th class="text-center">Stock final</th><th>Registrado por</th><th>Detalle</th></tr></thead>
                <tbody>
                    <?php if(empty($historial)): ?>
                        <tr><td colspan="7" class="kardex-empty"><i class="bi bi-clock-history"></i><span>Aún no hay movimientos registrados.</span></td></tr>
                    <?php else: foreach($historial as $mov): ?>
                        <tr>
                            <td class="kardex-date"><?= date('d/m/Y', strtotime($mov->fecha)) ?><small><?= date('H:i', strtotime($mov->fecha)) ?></small></td>
                            <td><span class="kardex-type <?= $mov->tipo_movimiento === 'ENTRADA' ? 'is-entry' : 'is-exit' ?>"><i class="bi <?= $mov->tipo_movimiento === 'ENTRADA' ? 'bi-arrow-down-left' : 'bi-arrow-up-right' ?>"></i><?= $mov->tipo_movimiento === 'ENTRADA' ? 'Entrada' : 'Salida' ?></span></td>
                            <td><?= htmlspecialchars($mov->concepto) ?></td>
                            <td class="text-center fw-bold <?= $mov->tipo_movimiento === 'ENTRADA' ? 'text-success' : 'text-danger' ?>"><?= ($mov->tipo_movimiento === 'ENTRADA' ? '+' : '−') . floatval($mov->cantidad) ?></td>
                            <td class="text-center fw-bold"><?= floatval($mov->stock_nuevo) ?></td>
                            <td><?= htmlspecialchars($mov->usuario ?? 'Sistema') ?></td>
                            <td class="kardex-detail"><?= !empty($mov->motivo) ? htmlspecialchars($mov->motivo) : '—' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<style>
.kardex-header{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:24px}.kardex-title,.kardex-header-actions{display:flex;align-items:center;gap:10px}.kardex-title p{margin:0 0 2px;color:var(--myn-muted);font-size:.78rem;font-weight:600}.kardex-title h1{margin:0;color:var(--myn-ink);font-size:1.55rem;font-weight:750;letter-spacing:-.03em}.kardex-back,.btn-kardex-more{display:inline-flex;align-items:center;justify-content:center;min-height:40px;border:1.5px solid var(--myn-border);border-radius:10px;background:var(--myn-surface);color:var(--myn-ink);text-decoration:none;font-weight:600;transition:.15s ease}.kardex-back{width:40px;font-size:1rem}.kardex-back:hover,.btn-kardex-more:hover{border-color:var(--myn-primary);color:var(--myn-primary-dark);background:var(--myn-primary-soft)}.btn-kardex-primary{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:0 15px;border-radius:10px;background:var(--myn-primary);color:#fff;text-decoration:none;font-size:.88rem;font-weight:700;transition:.15s ease}.btn-kardex-primary:hover{background:var(--myn-primary-dark);color:#fff;transform:translateY(-1px)}.btn-kardex-more{gap:7px;padding:0 12px;font-size:.85rem;cursor:pointer}.kardex-menu{min-width:190px;padding:6px;border:1px solid var(--myn-border);border-radius:10px;background:var(--myn-surface);box-shadow:var(--myn-shadow)}.kardex-menu .dropdown-item{display:flex;align-items:center;gap:9px;padding:8px 10px;border-radius:7px;color:var(--myn-ink);font-size:.86rem}.kardex-menu .dropdown-item:hover{background:var(--myn-field)}.kardex-menu-danger{color:var(--myn-danger)!important}.kardex-summary{display:flex;align-items:center;gap:16px;padding:18px 20px;border:1px solid var(--myn-border);border-radius:16px;background:var(--myn-surface);box-shadow:var(--myn-shadow);margin-bottom:18px}.kardex-product-icon{display:grid;place-items:center;width:52px;height:52px;flex:none;overflow:hidden;border:1px solid var(--myn-border);border-radius:13px;background:var(--myn-field);color:var(--myn-muted);font-size:1.4rem}.kardex-product-icon.is-low{border-color:var(--myn-danger);color:var(--myn-danger);background:var(--myn-danger-soft)}.kardex-product-icon img{width:100%;height:100%;object-fit:cover}.kardex-summary-main,.kardex-summary-detail{display:flex;flex-direction:column;min-width:145px}.kardex-summary-main span,.kardex-summary-detail span{color:var(--myn-muted);font-size:.78rem;font-weight:600}.kardex-summary-main strong{color:var(--myn-ink);font-size:1.65rem;line-height:1.1}.kardex-summary-main strong.is-low{color:var(--myn-danger)}.kardex-summary-detail{margin-left:auto;padding-left:24px;border-left:1px solid var(--myn-border)}.kardex-summary-detail strong{color:var(--myn-ink);font-size:1.15rem}.kardex-summary small{color:var(--myn-muted);font-size:.75rem}.kardex-summary small.is-alert{color:var(--myn-danger);font-weight:600}.kardex-panel{overflow:hidden;border:1px solid var(--myn-border);border-radius:16px;background:var(--myn-surface);box-shadow:var(--myn-shadow)}.kardex-panel-header{display:flex;justify-content:space-between;align-items:center;padding:17px 20px 14px;border-bottom:1px solid var(--myn-border)}.kardex-panel-header h2{margin:0;color:var(--myn-ink);font-size:1rem;font-weight:750}.kardex-panel-header p{margin:3px 0 0;color:var(--myn-muted);font-size:.8rem}.kardex-table{width:100%;border-collapse:collapse}.kardex-table th{padding:11px 14px;color:var(--myn-muted);font-size:.73rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;white-space:nowrap}.kardex-table td{padding:13px 14px;color:var(--myn-ink);font-size:.86rem;border-top:1px solid var(--myn-border);vertical-align:middle}.kardex-date{white-space:nowrap;font-weight:600}.kardex-date small{display:block;color:var(--myn-muted);font-weight:400}.kardex-type{display:inline-flex;align-items:center;gap:6px;padding:4px 8px;border-radius:999px;font-size:.76rem;font-weight:700}.kardex-type.is-entry{color:var(--myn-success);background:var(--myn-success-soft)}.kardex-type.is-exit{color:var(--myn-danger);background:var(--myn-danger-soft)}.kardex-detail{color:var(--myn-muted)!important;max-width:230px}.kardex-empty{height:190px;text-align:center;color:var(--myn-muted)!important}.kardex-empty i{display:block;margin-bottom:8px;font-size:1.6rem}.kardex-empty span{font-size:.9rem}@media(max-width:767px){.kardex-header{align-items:flex-start;flex-direction:column}.kardex-header-actions{width:100%}.btn-kardex-primary{flex:1}.kardex-summary{align-items:flex-start}.kardex-summary-detail{margin-left:0;padding-left:0;border-left:0}.kardex-table th:nth-child(3),.kardex-table td:nth-child(3),.kardex-table th:nth-child(6),.kardex-table td:nth-child(6),.kardex-table th:nth-child(7),.kardex-table td:nth-child(7){display:none}}
</style>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
