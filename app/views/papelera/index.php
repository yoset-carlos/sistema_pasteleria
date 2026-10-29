<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4 fade-in">
        <div>
            <h2 class="display-6 fw-bold mb-1" style="color: var(--bakery-chocolate); font-family: 'Playfair Display';">Papelera de Comandas</h2>
            <p class="text-muted" style="font-family: 'Quicksand';">Historial de items eliminados de las mesas</p>
        </div>
        <a href="<?= BASE_URL ?>/mesas" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-arrow-left me-2"></i> Volver
        </a>
    </div>

    <div class="glass-card border-0 p-4 shadow-sm fade-in">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr style="font-family: 'Quicksand'; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px;">
                        <th>Fecha Elim.</th>
                        <th>Producto</th>
                        <th class="text-center">Cant.</th>
                        <th>Mesa</th>
                        <th>Usuario (Eliminó)</th>
                        <th>Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-trash3 display-4 d-block mb-3 opacity-25"></i>
                                No hay items eliminados recientemente.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($items as $item): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold text-dark"><?= date('d/m/Y', strtotime($item->fecha_eliminacion)) ?></span>
                                    <br>
                                    <small class="text-muted"><?= date('H:i A', strtotime($item->fecha_eliminacion)) ?></small>
                                </td>
                                <td>
                                    <span class="fw-bold" style="color: var(--bakery-coffee);"><?= htmlspecialchars((string)$item->producto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                    <br>
                                    <small class="text-muted">Precio: S/ <?= number_format($item->precio, 2) ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border"><?= $item->cantidad ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-white border text-secondary shadow-sm">
                                        <?= htmlspecialchars((string)$item->mesa, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                            <i class="bi bi-person text-secondary"></i>
                                        </div>
                                        <span class="small fw-bold"><?= htmlspecialchars((string)$item->usuario, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php if($item->motivo): ?>
                                        <span class="text-muted fst-italic small">"<?= htmlspecialchars((string)$item->motivo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"</span>
                                    <?php else: ?>
                                        <span class="text-muted opacity-50">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
