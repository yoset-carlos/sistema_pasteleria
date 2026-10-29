<?php
// app/controllers/MenuDiarioController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/models/MenuDiario.php';
require_once APP_PATH . '/models/Plato.php';

class Menu_diarioController extends Controller {

    public function __construct() {
        Auth::requireRole(['ADMIN', 'CAJERO']);
    }

    public function index() {
        $this->view('menu_diario/index');
    }

    // --- MENÚ DE HOY (LO QUE SE VENDE HOY) ---

    public function ajax_get_today() {
        $model = new MenuDiario();
        $this->json($model->getOpcionesHoy());
    }

    public function ajax_save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            Auth::requireRole(['ADMIN', 'CAJERO']);
            Csrf::verifyJson($data);
            
            if (empty($data['tipo']) || empty($data['nombre'])) {
                $this->json(['success' => false, 'error' => 'Datos incompletos']);
                return;
            }

            $model = new MenuDiario();
            if ($model->guardarOpcion($data['tipo'], $data['nombre'])) {
                // Opcional: También guardar en biblioteca si no existe (Auto-aprendizaje)
                $platoModel = new Plato();
                $platoModel->crear($data['nombre'], $data['tipo']);
                
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error al guardar']);
            }
        }
    }

    public function ajax_delete() {
         if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            Auth::requireRole(['ADMIN', 'CAJERO']);
            Csrf::verifyJson($data);
            
            if (empty($data['id'])) {
                $this->json(['success' => false, 'error' => 'ID requerido']);
                return;
            }

            $model = new MenuDiario();
            if ($model->eliminarOpcion($data['id'])) {
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error al eliminar']);
            }
         }
    }

    // --- BIBLIOTECA DE PLATOS (CATÁLOGO) ---

    public function ajax_library_list() {
        $model = new Plato();
        $this->json($model->getAll());
    }

    public function ajax_library_create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            Auth::requireRole(['ADMIN', 'CAJERO']);
            Csrf::verifyJson($data);
            
            if (empty($data['nombre']) || empty($data['tipo'])) {
                $this->json(['success' => false, 'error' => 'Datos incompletos']);
                return;
            }

            $model = new Plato();
            if ($model->crear($data['nombre'], $data['tipo'])) {
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error o ya existe']);
            }
        }
    }
    
    public function ajax_library_delete() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
            Auth::requireRole(['ADMIN', 'CAJERO']);
            Csrf::verifyJson($data);
            
            if (empty($data['id'])) {
                $this->json(['success' => false, 'error' => 'ID requerido']);
                return;
            }

            $model = new Plato();
            if ($model->eliminar($data['id'])) {
                $this->json(['success' => true]);
            } else {
                $this->json(['success' => false, 'error' => 'Error al eliminar']);
            }
        }
    }
}
