<?php
// app/controllers/ConfiguracionController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Configuracion.php';
require_once APP_PATH . '/core/Audit.php';
require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/core/ImageUpload.php';
require_once APP_PATH . '/Services/TotpService.php';

class ConfiguracionController extends Controller {

    public function __construct() {
        Auth::requireRole('ADMIN');
    }

    public function index() {
        $model = new Configuracion();
        $config = $model->get();
        
        $this->view('configuracion/index', ['config' => $config, 'totpDisponible' => TotpService::isAvailable()]);
    }

    public function totp() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
        Csrf::verify($_POST['csrf_token'] ?? '');
        $activar = isset($_POST['totp_disponible']);
        if ($activar) TotpService::ensureKey();
        $stmt = Database::getInstance()->prepare('UPDATE configuracion SET totp_disponible = ? WHERE id = 1');
        $stmt->execute([$activar ? 1 : 0]);
        Audit::log('CONFIG_2FA', 'configuracion', 1, $activar ? '2FA disponible' : '2FA desactivado');
        $this->redirect('configuracion?success=guardado');
    }

    public function update() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);

            $model = new Configuracion();
            $current = $model->get();

            $data = [
                'empresa_nombre' => trim($_POST['empresa_nombre']),
                'ruc' => trim($_POST['ruc']),
                'direccion' => trim($_POST['direccion']),
                'telefono' => trim($_POST['telefono']),
                'email' => trim($_POST['email']),
                'igv_porcentaje' => floatval($_POST['igv_porcentaje']),
                'impuesto_incluido' => isset($_POST['impuesto_incluido']) ? 1 : 0,
                'sunat_api_url' => $current->sunat_api_url ?? '',
                'sunat_api_key' => $current->sunat_api_key ?? '',
                'sunat_api_secret' => $current->sunat_api_secret ?? '',
                'factiliza_api_token' => $current->factiliza_api_token ?? ''
            ];
            
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
                try {
                    $data['logo_path'] = ImageUpload::store($_FILES['logo'], 'logo');
                } catch (Throwable $e) {
                    $this->redirect('configuracion?error=imagen_invalida');
                }
            }

            if ($model->update($data)) {
                Audit::log('CONFIG', 'configuracion', 1, 'Actualización de datos de empresa');
                $this->redirect('configuracion?success=guardado');
            } else {
                $this->redirect('configuracion?error=fallo');
            }
        }
    }

    public function probar_conexion() {
        http_response_code(403);
        $this->json(['success' => false, 'error' => 'Las credenciales de API se configuran en el archivo .env.']);
    }

    public function api() {
        $this->view('configuracion/api');
    }

    public function update_api() {
        http_response_code(403);
        exit('Las credenciales de API se configuran en el archivo .env.');
    }
}
