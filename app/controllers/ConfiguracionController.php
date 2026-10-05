<?php
// app/controllers/ConfiguracionController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Configuracion.php';
require_once APP_PATH . '/core/Audit.php';
require_once APP_PATH . '/core/Csrf.php';

class ConfiguracionController extends Controller {

    public function __construct() {
        Auth::requireRole('ADMIN');
    }

    public function index() {
        $model = new Configuracion();
        $config = $model->get();
        
        $this->view('configuracion/index', ['config' => $config]);
    }

    public function update() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);

            $data = [
                'empresa_nombre' => trim($_POST['empresa_nombre']),
                'ruc' => trim($_POST['ruc']),
                'direccion' => trim($_POST['direccion']),
                'telefono' => trim($_POST['telefono']),
                'email' => trim($_POST['email']),
                'igv_porcentaje' => floatval($_POST['igv_porcentaje']),
                'impuesto_incluido' => isset($_POST['impuesto_incluido']) ? 1 : 0,
                'sunat_api_url' => trim($_POST['sunat_api_url'] ?? ''),
                'sunat_api_key' => trim($_POST['sunat_api_key'] ?? ''),
                'sunat_api_secret' => trim($_POST['sunat_api_secret'] ?? ''),
                'factiliza_api_token' => trim($_POST['factiliza_api_token'] ?? '')
            ];
            
            // Manejo de logo (básico)
            if (!empty($_FILES['logo']['name'])) {
                $target_dir = ROOT_PATH . "/public/assets/img/";
                $filename = "logo_" . time() . ".png";
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_dir . $filename)) {
                    $data['logo_path'] = 'assets/img/' . $filename;
                }
            }

            $model = new Configuracion();
            if ($model->update($data)) {
                Audit::log('CONFIG', 'configuracion', 1, 'Actualización de datos de empresa');
                $this->redirect('configuracion?success=guardado');
            } else {
                $this->redirect('configuracion?error=fallo');
            }
        }
    }

    public function probar_conexion() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $input = json_decode($json, true);
            
            $url = $input['sunat_api_url'] ?? $_POST['sunat_api_url'] ?? '';
            $key = $input['sunat_api_key'] ?? $_POST['sunat_api_key'] ?? '';
            $secret = $input['sunat_api_secret'] ?? $_POST['sunat_api_secret'] ?? '';
            
            if (empty($url) || empty($key) || empty($secret)) {
                $this->json(['success' => false, 'error' => 'Faltan campos requeridos para la prueba.']);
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
                    'error' => $response['message'] ?? 'Error de conexión con la API de SUNAT.'
                ]);
            }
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
