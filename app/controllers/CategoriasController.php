<?php
// app/controllers/CategoriasController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/models/Categoria.php';

class CategoriasController extends Controller {

    public function __construct() {
        Auth::requireRole(['ADMIN', 'CAJERO']);
    }

    public function index() {
        $this->view('categorias/index');
    }

    public function ajax_list() {
        $model = new Categoria();
        $this->json($model->getAllWithProductCount());
    }

    public function ajax_get($id = null) {
        if (!$id) {
            $this->json(['success' => false, 'error' => 'ID no proporcionado']);
            return;
        }
        $model = new Categoria();
        $categoria = $model->getById($id);
        if ($categoria) {
            $this->json(['success' => true, 'data' => $categoria]);
        } else {
            $this->json(['success' => false, 'error' => 'Categoría no encontrada']);
        }
    }

    public function ajax_create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            Csrf::verifyJson($data);

            if (empty(trim($data['nombre'] ?? ''))) {
                $this->json(['success' => false, 'error' => 'El nombre de la categoría es obligatorio']);
                return;
            }

            $catData = [
                'nombre' => trim($data['nombre']),
                'tipo_negocio' => $data['tipo_negocio'] ?? 'OTRO',
                'impresora_destino' => $data['impresora_destino'] ?? 'NINGUNA'
            ];

            $model = new Categoria();
            if ($model->create($catData)) {
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error al guardar la categoría']);
            }
        }
    }

    public function ajax_update() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            Csrf::verifyJson($data);

            if (empty($data['id'])) {
                $this->json(['success' => false, 'error' => 'ID de categoría requerido']);
                return;
            }

            if (empty(trim($data['nombre'] ?? ''))) {
                $this->json(['success' => false, 'error' => 'El nombre de la categoría es obligatorio']);
                return;
            }

            $catData = [
                'nombre' => trim($data['nombre']),
                'tipo_negocio' => $data['tipo_negocio'] ?? 'OTRO',
                'impresora_destino' => $data['impresora_destino'] ?? 'NINGUNA'
            ];

            $model = new Categoria();
            if ($model->update((int)$data['id'], $catData)) {
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error al actualizar la categoría']);
            }
        }
    }

    public function ajax_delete() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            Csrf::verifyJson($data);

            if (empty($data['id'])) {
                $this->json(['success' => false, 'error' => 'ID de categoría requerido']);
                return;
            }

            $model = new Categoria();
            if ($model->delete((int)$data['id'])) {
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error al eliminar la categoría']);
            }
        }
    }
}
