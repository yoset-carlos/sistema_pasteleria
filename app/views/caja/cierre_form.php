<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/caja.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/caja.css') ?>">

<div class="container caja-rendicion my-4">
    <header class="caja-rendicion__head">
        <div>
            <p>Sesión #<?= (int)$sesion->id ?> · <?= htmlspecialchars((string)$sesion->caja_nombre, ENT_QUOTES, 'UTF-8') ?></p>
            <h1>Rendir y cerrar caja</h1>
            <span>Cuenta el efectivo físico y revisa la diferencia antes de confirmar.</span>
        </div>
        <a href="<?= BASE_URL ?>/caja?caja_id=<?= (int)$sesion->caja_id ?>" class="btn btn-outline-secondary">Volver al turno</a>
    </header>

    <div class="caja-rendicion__grid">
        <section class="caja-rendicion__panel" aria-labelledby="cajaResumenTitulo">
            <h2 id="cajaResumenTitulo">Efectivo esperado</h2>
            <p class="caja-rendicion__expected">S/ <?= number_format($rendicion['esperado'], 2) ?></p>
            <dl class="caja-rendicion__ledger">
                <div><dt>Monto inicial</dt><dd>S/ <?= number_format($rendicion['inicial'], 2) ?></dd></div>
                <div><dt>Ventas en efectivo</dt><dd>+ S/ <?= number_format($rendicion['ventas_efectivo'], 2) ?></dd></div>
                <div><dt>Otros ingresos</dt><dd>+ S/ <?= number_format($rendicion['ingresos'], 2) ?></dd></div>
                <div><dt>Salidas y gastos</dt><dd>− S/ <?= number_format($rendicion['egresos'], 2) ?></dd></div>
            </dl>
            <p class="caja-rendicion__aside">Pagos no efectivos: <strong>S/ <?= number_format($rendicion['ventas_no_efectivo'], 2) ?></strong>. No los incluyas en el conteo físico. Las ventas fuera de caja tampoco forman parte de este turno.</p>
        </section>

        <section class="caja-rendicion__panel" aria-labelledby="cajaConteoTitulo">
            <h2 id="cajaConteoTitulo">Efectivo contado</h2>
            <form action="<?= BASE_URL ?>/caja/cerrar" method="post" id="cajaCierreForm">
                <?= Csrf::input() ?>
                <input type="hidden" name="sesion_id" value="<?= (int)$sesion->id ?>">
                <label class="form-label fw-semibold" for="montoFisico">Total de billetes y monedas</label>
                <div class="input-group input-group-lg"><span class="input-group-text">S/</span><input type="number" id="montoFisico" name="monto_fisico" class="form-control" min="0" step="0.01" inputmode="decimal" required autofocus placeholder="0.00"></div>
                <p class="form-text">Ingresa el total contado, sin sumar Yape, Plin, tarjeta ni transferencias.</p>
                <div class="caja-rendicion__difference" id="cajaDiferencia" role="status" aria-live="polite" data-estado="sin-conteo">Ingresa el efectivo contado para ver la diferencia.</div>
                <label class="caja-rendicion__confirm"><input type="checkbox" id="cajaConfirmar" required><span>Revisé el conteo y confirmo el cierre de este turno.</span></label>
                <button type="submit" class="btn btn-primary btn-lg w-100" id="cajaCerrar">Cerrar turno y guardar rendición</button>
            </form>
        </section>
    </div>
</div>
<script>
(() => {
    const esperado = <?= (int)round($rendicion['esperado'] * 100) ?>;
    const monto = document.getElementById('montoFisico');
    const diferencia = document.getElementById('cajaDiferencia');
    const form = document.getElementById('cajaCierreForm');
    const enviar = document.getElementById('cajaCerrar');
    function actualizarDiferencia() {
        const valor = Number(monto.value);
        if (monto.value === '' || !Number.isFinite(valor) || valor < 0) {
            diferencia.dataset.estado = 'sin-conteo';
            diferencia.textContent = 'Ingresa el efectivo contado para ver la diferencia.';
            return;
        }
        const centimos = Math.round(valor * 100) - esperado;
        diferencia.dataset.estado = centimos === 0 ? 'cuadrado' : (centimos > 0 ? 'sobrante' : 'faltante');
        diferencia.textContent = centimos === 0 ? 'Caja cuadrada: sin diferencia.' : (centimos > 0 ? 'Sobrante: ' : 'Faltante: ') + 'S/ ' + (Math.abs(centimos) / 100).toFixed(2);
    }
    monto.addEventListener('input', actualizarDiferencia);
    form.addEventListener('submit', () => { enviar.disabled = true; });
})();
</script>
<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
