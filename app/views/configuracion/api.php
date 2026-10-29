<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            
            <?php if(isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i> Credenciales de la API guardadas correctamente.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if(isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-x-circle-fill"></i> Error al guardar las credenciales.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/configuracion/update_api" method="POST">
                <?= Csrf::input() ?>
                
                <!-- Tarjeta: Configuración de la API -->
                <div class="card shadow border-0 mb-4" style="border-radius: 0.75rem;">
                    <div class="card-header bg-dark text-white py-3" style="border-top-left-radius: 0.75rem; border-top-right-radius: 0.75rem;">
                        <h5 class="mb-0"><i class="bi bi-cloud-fill"></i> Configuración de la API</h5>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-secondary mb-4" style="font-size: 0.95rem;">
                            Ingresa las credenciales de tu empresa para conectarte con la API SUNAT. Si aún no tienes, regístrate primero con 
                            <code class="px-2 py-1 bg-light rounded text-dark font-mono" style="font-size: 0.85rem;">POST /v1/registro</code>.
                        </p>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-uppercase text-secondary" style="font-size: 0.75rem; letter-spacing: 0.05em;">URL Base de la API</label>
                            <input type="text" name="sunat_api_url" id="sunat_api_url" class="form-control bg-light border-0 py-2" value="<?= htmlspecialchars($config->sunat_api_url ?? 'https://api.adminsaunatropical.com/api/v1') ?>" placeholder="https://apisunatv2.kodevo.es/api/v1" required>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Ejemplo: https://apisunatv2.kodevo.es/api/v1 o tu URL propia</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-uppercase text-secondary" style="font-size: 0.75rem; letter-spacing: 0.05em;">X-API-KEY</label>
                            <input type="text" name="sunat_api_key" id="sunat_api_key" class="form-control bg-light border-0 py-2 font-mono" value="<?= htmlspecialchars($config->sunat_api_key ?? '') ?>" placeholder="Tu api_key de 64 caracteres" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-uppercase text-secondary" style="font-size: 0.75rem; letter-spacing: 0.05em;">X-API-SECRET</label>
                            <input type="password" name="sunat_api_secret" id="sunat_api_secret" class="form-control bg-light border-0 py-2 font-mono" value="<?= htmlspecialchars($config->sunat_api_secret ?? '') ?>" placeholder="Tu api_secret" required>
                        </div>

                        <div class="mb-3 pt-3" style="border-top: 1px solid #f1f5f9;">
                            <label class="form-label fw-bold text-uppercase text-secondary" style="font-size: 0.75rem; letter-spacing: 0.05em;">Token Factiliza <span class="text-muted font-normal">(Consulta RUC / DNI)</span></label>
                            <input type="password" name="factiliza_api_token" id="factiliza_api_token" class="form-control bg-light border-0 py-2 font-mono" value="<?= htmlspecialchars($config->factiliza_api_token ?? '') ?>" placeholder="Bearer token de factiliza">
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Obtén tu token en <strong>app.factiliza.com</strong>. Se usa para buscar datos de RUC (SUNAT) y DNI (RENIEC).</small>
                        </div>

                        <p class="text-muted flex items-center gap-1 mb-4" style="font-size: 0.8rem;">
                            <i class="bi bi-exclamation-triangle"></i> Las credenciales se guardan de forma segura en la base de datos.
                        </p>

                        <div id="conexion-resultado" class="mb-3"></div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-bold" style="border-radius: 0.5rem;"><i class="bi bi-save"></i> Guardar</button>
                            <button type="button" id="btn-probar-conexion" class="btn btn-outline-secondary px-4 py-2 fw-bold" style="border-radius: 0.5rem;"><i class="bi bi-plug"></i> Probar conexión</button>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
const escapeApiHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
document.addEventListener('DOMContentLoaded', function() {
    var btnProbar = document.getElementById('btn-probar-conexion');
    if (btnProbar) {
        btnProbar.addEventListener('click', function() {
            var url = document.getElementById('sunat_api_url').value;
            var key = document.getElementById('sunat_api_key').value;
            var secret = document.getElementById('sunat_api_secret').value;
            var resultDiv = document.getElementById('conexion-resultado');
            var btn = this;
            
            if(!url || !key || !secret) {
                alert('Por favor complete la URL Base, API Key y API Secret antes de probar.');
                return;
            }
            
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Probando...';
            resultDiv.innerHTML = '';
            
            fetch('<?= BASE_URL ?>/configuracion/probar_conexion', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    csrf_token: <?= json_encode(Csrf::getToken()) ?>,
                    sunat_api_url: url,
                    sunat_api_key: key,
                    sunat_api_secret: secret
                })
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-plug"></i> Probar conexión';
                
                if(data.success) {
                    var emp = data.empresa;
                    resultDiv.innerHTML = `
                        <div class="p-3 mb-3 border-0 d-flex gap-2" style="background-color: #f0fdf4; color: #15803d; border-radius: 0.5rem;">
                            <i class="bi bi-check-circle-fill fs-5"></i>
                            <div>
                                <div class="fw-bold">Conexión exitosa</div>
                                <div class="mt-2" style="font-size: 0.85rem; line-height: 1.5;">
                                    <div><strong>Empresa:</strong> ${escapeApiHtml(emp.razon_social)}</div>
                                    <div><strong>RUC:</strong> ${escapeApiHtml(emp.ruc)}</div>
                                    <div><strong>Plan:</strong> ${escapeApiHtml(emp.plan)}</div>
                                    <div><strong>Entorno:</strong> ${escapeApiHtml(emp.entorno)}</div>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `
                        <div class="p-3 mb-3 border-0 d-flex gap-2" style="background-color: #fef2f2; color: #991b1b; border-radius: 0.5rem;">
                            <i class="bi bi-x-circle-fill fs-5"></i>
                            <div>
                                <div class="fw-bold">Error de conexión</div>
                                    <div class="mt-1" style="font-size: 0.85rem;">${escapeApiHtml(data.error)}</div>
                            </div>
                        </div>
                    `;
                }
            })
            .catch(function(err) {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-plug"></i> Probar conexión';
                resultDiv.innerHTML = `
                    <div class="p-3 mb-3 border-0 d-flex gap-2" style="background-color: #fef2f2; color: #991b1b; border-radius: 0.5rem;">
                        <i class="bi bi-x-circle-fill fs-5"></i>
                        <div>
                            <div class="fw-bold">Error de conexión</div>
                            <div class="mt-1" style="font-size: 0.85rem;">Error al comunicarse con el servidor.</div>
                        </div>
                    </div>
                `;
            });
        });
    }
});
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
