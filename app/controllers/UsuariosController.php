<?php
// app/controllers/UsuariosController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Usuario.php';
require_once APP_PATH . '/core/Csrf.php';

class UsuariosController extends Controller {

    public function __construct() {
        Auth::requireRole('ADMIN');
    }

    public function index() {
        $model = new Usuario();
        $usuarios = $model->getAll();
        $this->view('usuarios/index', ['usuarios' => $usuarios]);
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            
            $data = [
                'nombre' => trim($_POST['nombre']),
                'usuario' => trim($_POST['usuario']),
                'password' => $_POST['password'],
                'rol' => $_POST['rol']
            ];

            $model = new Usuario();
            if ($model->exists($data['usuario'])) {
                $this->redirect('usuarios/nuevo?error=usuario_existe');
                return;
            }

            $model->create($data['nombre'], $data['usuario'], $data['password'], $data['rol']);
            $this->redirect('usuarios?success=creado');
        } else {
            $this->view('usuarios/crear');
        }
    }

    public function editar($id) {
        $model = new Usuario();
        $usuario = $model->getById($id);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            
            $nombre = trim($_POST['nombre']);
            $rol = $_POST['rol'];
            $estado = isset($_POST['estado']) ? 1 : 0;

            // Evitar desactivarse a uno mismo si es el único admin (básico)
            if ($id == Session::get('user_id') && $estado == 0) {
                 $this->redirect('usuarios?error=auto_desactivar');
                 return;
            }

            $model->update($id, $nombre, $rol, $estado);
            $this->redirect('usuarios?success=actualizado');
        } else {
            $this->view('usuarios/editar', ['usuario' => $usuario]);
        }
    }

    public function reset_password($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            $newPass = $_POST['password'];
            
            $model = new Usuario();
            $model->updatePassword($id, $newPass);
            $this->redirect('usuarios?success=clave_cambiada');
        } else {
            $model = new Usuario();
            $usuario = $model->getById($id);
            $this->view('usuarios/reset_password', ['usuario' => $usuario]);
        }
    }
}
