<?php require APP_PATH . '/views/layouts/header.php'; ?>
<div class="container mt-4">
    <div class="row"><div class="col-md-8 offset-md-2">
        <div class="card shadow border-0 mb-4">
            <div class="card-header bg-dark text-white py-3"><h1 class="h5 mb-0">Configuración de API</h1></div>
            <div class="card-body p-4">
                <p>Las credenciales se configuran en el archivo privado <code>.env</code> del servidor.</p>
                <?php $sunatLista = SUNAT_API_URL !== '' && SUNAT_API_KEY !== '' && SUNAT_API_SECRET !== ''; ?>
                <p><strong>Facturación:</strong> <?= $sunatLista ? 'variables configuradas' : 'faltan variables en .env' ?>.</p>
                <p><strong>Factiliza:</strong> <?= FACTILIZA_API_URL !== '' && FACTILIZA_API_TOKEN !== '' ? 'variables configuradas' : 'faltan variables en .env' ?>.</p>
                <p class="text-muted mb-0">El estado indica si los campos están completos; no verifica la conexión ni la validez de las credenciales.</p>
            </div>
        </div>
    </div></div>
</div>
<?php require APP_PATH . '/views/layouts/footer.php'; ?>