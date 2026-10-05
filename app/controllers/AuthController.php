<?php
// app/controllers/AuthController.php

require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/models/Usuario.php';
require_once APP_PATH . '/core/Audit.php';

class AuthController extends Controller {

    public function login() {
        if (Session::isLoggedIn()) {
            $this->redirect('dashboard');
        }
        $this->view('auth/login');
    }

    public function authenticate() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            
            // Validar CSRF
            $token = $_POST['csrf_token'] ?? '';
            Csrf::verify($token);

            $usuario = trim($_POST['usuario'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($usuario) || empty($password)) {
                $this->view('auth/login', ['error' => 'Complete todos los campos']);
                return;
            }

            $userModel = new Usuario();
            $user = $userModel->findByUsername($usuario);

            if ($user && password_verify($password, $user->password)) {
                if ($user->estado == 0) {
                    $this->view('auth/login', ['error' => 'Usuario inactivo']);
                    return;
                }

                // Crear sesión
                Session::set('user_id', $user->id);
                Session::set('user_name', $user->nombre_completo);
                Session::set('user_role', $user->rol);

                // Auditoría
                Audit::log('LOGIN', 'usuarios', $user->id, 'Inicio de sesión exitoso');

                $this->redirect('dashboard');
            } else {
                $this->view('auth/login', ['error' => 'Credenciales incorrectas']);
            }
        }
    }

    public function logout() {
        if (Session::isLoggedIn()) {
            Audit::log('LOGOUT', 'usuarios', Session::get('user_id'), 'Cierre de sesión');
        }
        Session::destroy();
        $this->redirect('auth/login');
    }
}
