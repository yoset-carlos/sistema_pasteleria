<?php
// app/controllers/InsumosController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Insumo.php';

class InsumosController extends Controller {

    public function __construct() {
        Auth::requireRole('ADMIN');
    }

    public function index() {
        $model = new Insumo();
        $insumos = $model->getAll();
        $this->view('insumos/index', ['insumos' => $insumos]);
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'nombre' => $_POST['nombre'],
                'unidad' => $_POST['unidad'],
                'stock_minimo' => $_POST['stock_minimo']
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
            $id = $_POST['insumo_id'];
            $cantidad = $_POST['cantidad'];
            $costo = $_POST['costo'];
            
            $model->registrarCompra($id, $cantidad, $costo, Session::get('user_id'));
            $this->redirect('insumos?success=compra');
        }
    }
}
