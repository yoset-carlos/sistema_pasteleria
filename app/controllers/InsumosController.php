<?php
// app/controllers/InsumosController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Insumo.php';
require_once APP_PATH . '/core/Csrf.php';

class InsumosController extends Controller {

    public function __construct() {
        Session::requireLogin();
        Auth::requireModuleAccess('inventario.acceso');
        http_response_code(404);
        exit('Módulo no disponible.');
    }

    public function index() {
        $model = new Insumo();
        $insumos = $model->getAll();
        $this->view('insumos/index', ['insumos' => $insumos]);
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token'] ?? '');
            $nombre = trim((string)($_POST['nombre'] ?? ''));
            $unidad = (string)($_POST['unidad'] ?? '');
            $stockMinimo = filter_var($_POST['stock_minimo'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($nombre === '' || mb_strlen($nombre) > 100 || !in_array($unidad, ['kg', 'gr', 'lt', 'ml', 'und'], true)
                || $stockMinimo === false || $stockMinimo < 0) {
                $this->redirect('insumos?error=datos_invalidos');
            }
            $data = [
                'nombre' => $nombre,
                'unidad' => $unidad,
                'stock_minimo' => $stockMinimo
            ];
            
            $model = new Insumo();
            $model->create($data);
            $this->redirect('insumos');
        }
    }
    
    // Vista simple para compras (aumentar stock insumos)
    public function compra() {
        $model = new Insumo();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token'] ?? '');
            $id = filter_var($_POST['insumo_id'] ?? null, FILTER_VALIDATE_INT);
            $cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
            $costo = filter_var($_POST['costo'] ?? null, FILTER_VALIDATE_FLOAT);
            if (!$id || $cantidad === false || $cantidad <= 0 || $costo === false || $costo < 0) {
                $this->redirect('insumos?error=datos_invalidos');
            }
            
            $model->registrarCompra((int)$id, (float)$cantidad, (float)$costo, (int)Session::get('user_id'));
            $this->redirect('insumos?success=compra');
        }
    }
}
