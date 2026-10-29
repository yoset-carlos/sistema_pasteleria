<?php
// app/controllers/AuthController.php

require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/models/Usuario.php';
require_once APP_PATH . '/core/Audit.php';
require_once APP_PATH . '/Services/TotpService.php';
require_once APP_PATH . '/core/LoginThrottle.php';

class AuthController extends Controller {

    public function login() {
        if (Session::isLoggedIn()) {
            $this->redirect('dashboard');
        }
        $this->view('auth/login');
    }

    public function authenticate() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
            
            // Validar CSRF
            $token = $_POST['csrf_token'] ?? '';
            Csrf::verify($token);

            $usuario = trim($_POST['usuario'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($usuario) || empty($password)) {
                $this->view('auth/login', ['error' => 'Complete todos los campos']);
                return;
            }

            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            if (LoginThrottle::isBlocked($usuario, $ip)) {
                http_response_code(429);
                $this->view('auth/login', ['error' => 'Demasiados intentos. Intenta nuevamente en 15 minutos.']);
                return;
            }

            $userModel = new Usuario();
            $user = $userModel->findByUsername($usuario);

            if ($user && password_verify($password, $user->password)) {
                if ($user->estado == 0) {
                    LoginThrottle::recordFailure($usuario, $ip);
                    $this->view('auth/login', ['error' => 'Usuario inactivo']);
                    return;
                }

                // Crear sesión
                LoginThrottle::clear($usuario, $ip);
                session_regenerate_id(true);
                if ($user->totp_habilitado) {
                    if (!$user->totp_secreto_cifrado || !TotpService::isAvailable()) {
                        http_response_code(503);
                        $this->view('auth/login', ['error' => 'La verificación en dos pasos no está disponible temporalmente.']);
                        return;
                    }
                    $_SESSION['pending_totp_user_id'] = (int)$user->id;
                    $_SESSION['pending_totp_started'] = time();
                    $_SESSION['pending_totp_attempts'] = 0;
                    $this->redirect('auth/verify_totp');
                }
                Session::set('user_id', $user->id);
                Session::set('user_name', $user->nombre_completo);
                Session::set('user_role', $user->rol);

                // Auditoría
                Audit::log('LOGIN', 'usuarios', $user->id, 'Inicio de sesión exitoso');

                $this->redirect('dashboard');
            } else {
                LoginThrottle::recordFailure($usuario, $ip);
                $this->view('auth/login', ['error' => 'Credenciales incorrectas']);
            }
            } catch (RuntimeException $e) {
                error_log('No se pudo completar el inicio de sesión: ' . $e->getMessage());
                http_response_code(503);
                $this->view('auth/login', ['error' => 'El inicio de sesión no está disponible temporalmente.']);
            }
        }
    }

    public function verify_totp() {
        $userId = (int)($_SESSION['pending_totp_user_id'] ?? 0);
        $started = (int)($_SESSION['pending_totp_started'] ?? 0);
        if ($userId <= 0 || $started <= 0 || time() - $started > 300) {
            unset($_SESSION['pending_totp_user_id'], $_SESSION['pending_totp_started'], $_SESSION['pending_totp_attempts']);
            $this->redirect('auth/login');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->view('auth/verify_totp', ['error' => null]);
            return;
        }
        Csrf::verify($_POST['csrf_token'] ?? '');
        $attempts = (int)($_SESSION['pending_totp_attempts'] ?? 0) + 1;
        $_SESSION['pending_totp_attempts'] = $attempts;
        if ($attempts > 5) {
            unset($_SESSION['pending_totp_user_id'], $_SESSION['pending_totp_started'], $_SESSION['pending_totp_attempts']);
            $this->redirect('auth/login');
        }
        $user = (new Usuario())->getById($userId);
        $code = trim((string)($_POST['codigo'] ?? ''));
        if (!$user || !$user->estado || !$user->totp_habilitado || !$user->totp_secreto_cifrado || !TotpService::isAvailable()
            || !TotpService::verify(TotpService::decrypt($user->totp_secreto_cifrado), $code)) {
            $this->view('auth/verify_totp', ['error' => 'Código incorrecto o vencido.']);
            return;
        }
        session_regenerate_id(true);
        unset($_SESSION['pending_totp_user_id'], $_SESSION['pending_totp_started'], $_SESSION['pending_totp_attempts']);
        Session::set('user_id', $user->id);
        Session::set('user_name', $user->nombre_completo);
        Session::set('user_role', $user->rol);
        Audit::log('LOGIN', 'usuarios', $user->id, 'Inicio de sesión con 2FA');
        $this->redirect('dashboard');
    }

    public function logout() {
        if (Session::isLoggedIn()) {
            Audit::log('LOGOUT', 'usuarios', Session::get('user_id'), 'Cierre de sesión');
        }
        Session::destroy();
        $this->redirect('auth/login');
    }
}
