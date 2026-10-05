<?php
// app/controllers/CategoriasController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Categoria.php';

class CategoriasController extends Controller {

    public function __construct() {
        Session::requireLogin();
        Auth::requireRole(['ADMIN', 'CAJERO']);
    }

    public function index() {
        $this->view('categorias/index');
    }

    public function ajax_list() {
        $model = new Categoria();
        $this->json($model->getAllActive());
    }

    public function ajax_create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);

            if (empty($data['nombre'])) {
                $this->json(['success' => false, 'error' => 'Nombre requerido']);
                return;
            }

            $catData = [
                'nombre' => $data['nombre'],
                'tipo_negocio' => $data['tipo_negocio'] ?? 'OTRO',
                'impresora_destino' => $data['impresora_destino'] ?? 'NINGUNA'
            ];

            $model = new Categoria();
            if ($model->create($catData)) {
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error al crear']);
            }
        }
    }

    public function ajax_delete() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);

            if (empty($data['id'])) {
                $this->json(['success' => false, 'error' => 'ID requerido']);
                return;
            }

            $model = new Categoria();
            if ($model->delete($data['id'])) {
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error al eliminar']);
            }
        }
    }
}
