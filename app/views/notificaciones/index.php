<?php require APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/notificaciones.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/notificaciones.css') ?>">
<section class="nf-shell" aria-labelledby="notificacionesTitulo">
    <header class="nf-head">
        <div>
            <p class="nf-kicker">Facturación electrónica</p>
            <h1 id="notificacionesTitulo">Notificaciones SUNAT</h1>
            <p>Estados recibidos y verificados desde la API. Los reenvíos requieren tu acción explícita.</p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/facturacion"><i class="bi bi-cloud-check me-1" aria-hidden="true"></i>Facturación</a>
    </header>

    <?php if (!$notificaciones): ?>
        <div class="nf-empty"><i class="bi bi-bell-slash" aria-hidden="true"></i><strong>No hay notificaciones fiscales.</strong><span>Cuando SUNAT responda, sus cambios de estado aparecerán aquí.</span></div>
    <?php else: ?>
        <div class="nf-list">
        <?php foreach ($notificaciones as $notificacion):
            $estado = strtoupper((string)$notificacion->sunat_estado);
            $esRechazado = $estado === 'RECHAZADO';
            $esTimeout = (string)$notificacion->evento === 'document.timeout_sunat';
            $esVigente = (int)$notificacion->ultimo_id === (int)$notificacion->id
                && $notificacion->venta_id !== null
                && strtoupper((string)$notificacion->venta_sunat_estado) === ($esTimeout ? 'PENDIENTE' : 'RECHAZADO');
            $clase = $estado === 'ACEPTADO' ? 'nf-item--success' : ($esRechazado || $estado === 'ERROR' ? 'nf-item--danger' : 'nf-item--warning');
            $tipoApi = (string)$notificacion->tipo_documento === '01' ? 'facturas' : 'boletas';
        ?>
            <article id="notificacion-<?= (int)$notificacion->id ?>" class="nf-item <?= $clase ?><?= $notificacion->leida_en === null ? ' is-unread' : '' ?>">
                <div class="nf-state" aria-hidden="true"><i class="bi <?= $estado === 'ACEPTADO' ? 'bi-check-lg' : ($esRechazado ? 'bi-exclamation-lg' : 'bi-clock') ?>"></i></div>
                <div class="nf-copy">
                    <div class="nf-title-row"><h2><?= htmlspecialchars($estado) ?></h2><time datetime="<?= htmlspecialchars((string)$notificacion->recibida_en) ?>"><?= htmlspecialchars((string)$notificacion->recibida_en) ?></time></div>
                    <p class="nf-documento"><?= htmlspecialchars((string)$notificacion->tipo_documento) ?> · documento API #<?= (int)$notificacion->documento_externo_id ?><?php if ($notificacion->serie): ?> · <?= htmlspecialchars((string)$notificacion->serie) ?>-<?= htmlspecialchars((string)$notificacion->correlativo) ?><?php endif; ?></p>
                    <p class="nf-message"><?= htmlspecialchars((string)$notificacion->mensaje) ?></p>
                </div>
                <div class="nf-actions">
                    <?php if ($esVigente && ($esRechazado || $esTimeout)): ?>
                        <button class="btn <?= $esTimeout ? 'btn-warning' : 'btn-danger' ?> nf-resend" type="button" data-tipo="<?= $tipoApi ?>" data-id="<?= (int)$notificacion->documento_externo_id ?>" data-timeout="<?= $esTimeout ? '1' : '0' ?>">Reenviar</button>
                    <?php endif; ?>
                    <?php if ($notificacion->leida_en === null): ?>
                        <form method="post" action="<?= BASE_URL ?>/notificaciones/marcar_leida/<?= (int)$notificacion->id ?>"><?= Csrf::input() ?><button class="btn btn-outline-secondary" type="submit">Marcar leída</button></form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<script>
document.querySelectorAll('.nf-resend').forEach((button) => {
    button.addEventListener('click', async () => {
        const motivo = button.dataset.timeout === '1' ? 'SUNAT no respondió tras los reintentos.' : 'SUNAT rechazó el comprobante.';
        if (!confirm(`${motivo} Se consultará el estado actual y, si corresponde, se solicitará un reenvío. ¿Continuar?`)) return;
        button.disabled = true;
        try {
            const response = await fetch(`${<?= json_encode(BASE_URL) ?>/facturacion/reenviar_sunat/${button.dataset.tipo}/${button.dataset.id}`, {
                method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({csrf_token: <?= json_encode(Csrf::getToken()) ?>})
            });
            const result = await response.json();
            alert(result.message || (result.success ? 'Reenvío solicitado.' : 'No se pudo solicitar el reenvío.'));
            if (result.success) window.location.reload();
        } catch (error) {
            alert('No se pudo solicitar el reenvío. Inténtalo nuevamente.');
        } finally { button.disabled = false; }
    });
});
</script>
<?php require APP_PATH . '/views/layouts/footer.php'; ?>
