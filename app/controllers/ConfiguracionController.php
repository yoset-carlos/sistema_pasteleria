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
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            $this->json(['success' => false, 'error' => 'Método no permitido.']);
        }
            $json = file_get_contents('php://input');
            $input = json_decode($json, true);
            Csrf::verifyJson($input);
            
            $url = $input['sunat_api_url'] ?? $_POST['sunat_api_url'] ?? '';
            $key = $input['sunat_api_key'] ?? $_POST['sunat_api_key'] ?? '';
            $secret = $input['sunat_api_secret'] ?? $_POST['sunat_api_secret'] ?? '';
            
            if (empty($url) || empty($key) || empty($secret)) {
                $this->json(['success' => false, 'error' => 'Faltan campos requeridos para la prueba.']);
                return;
            }
            $parsedUrl = parse_url($url);
            if (!is_array($parsedUrl) || ($parsedUrl['scheme'] ?? '') !== 'https'
                || empty($parsedUrl['host']) || isset($parsedUrl['user']) || isset($parsedUrl['pass'])) {
                $this->json(['success' => false, 'error' => 'La URL de la API debe usar HTTPS y un host válido.']);
                return;
            }
            
            require_once APP_PATH . '/core/SunatService.php';
            $sunatService = new SunatService();
            $response = $sunatService->testConnection($url, $key, $secret);
            
            if ($response['success']) {
                $this->json([
                    'success' => true,
                    'empresa' => $response['data']
                ]);
            } else {
                $this->json([
                    'success' => false,
                    'error' => 'No se pudo conectar con la API. Revisa la URL y las credenciales.'
                ]);
            }
    }

    public function api() {
        $model = new Configuracion();
        $config = $model->get();
        
        $this->view('configuracion/api', ['config' => $config]);
    }

    public function update_api() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);

            $model = new Configuracion();
            $current = $model->get();

            $data = [
                'empresa_nombre' => $current->empresa_nombre,
                'ruc' => $current->ruc,
                'direccion' => $current->direccion,
                'telefono' => $current->telefono,
                'email' => $current->email,
                'igv_porcentaje' => $current->igv_porcentaje,
                'impuesto_incluido' => $current->impuesto_incluido,
                'sunat_api_url' => trim($_POST['sunat_api_url'] ?? ''),
                'sunat_api_key' => trim($_POST['sunat_api_key'] ?? ''),
                'sunat_api_secret' => trim($_POST['sunat_api_secret'] ?? ''),
                'factiliza_api_token' => trim($_POST['factiliza_api_token'] ?? '')
            ];
            
            if ($model->update($data)) {
                Audit::log('CONFIG', 'configuracion', 1, 'Actualización de credenciales API');
                $this->redirect('configuracion/api?success=guardado');
            } else {
                $this->redirect('configuracion/api?error=fallo');
            }
        }
    }
}
