<?php
// app/core/Session.php

class Session {
    private static bool $identityChecked = false;
    public static function init() {
        if (session_status() == PHP_SESSION_NONE) {
            // Configuración robusta de cookies de sesión
            $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
            
            $cookieParams = [
                'lifetime' => 0,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ];

            // HTTP_HOST puede incluir el puerto en desarrollo local. Ese valor
            // no es válido como dominio de cookie y hace que se pierda la sesión.
            $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
            if ($host && !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                $cookieParams['domain'] = $host;
            }

            session_set_cookie_params($cookieParams);

            session_start();
        }
    }

    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }

    public static function get($key) {
        return $_SESSION[$key] ?? null;
    }

    public static function destroy() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'],
            ]);
            session_destroy();
        }
        $_SESSION = [];
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }
        if (self::$identityChecked) return;
        try {
            $stmt = Database::getInstance()->prepare('SELECT rol, estado FROM usuarios WHERE id = ?');
            $stmt->execute([(int)self::get('user_id')]);
            $user = $stmt->fetch();
        } catch (Throwable $e) {
            error_log('No se pudo validar la sesión: ' . $e->getMessage());
            http_response_code(503);
            exit('El servicio no está disponible temporalmente.');
        }
        if (!$user || (int)$user->estado !== 1) {
            self::destroy();
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }
        self::set('user_role', $user->rol);
        self::$identityChecked = true;
    }
}
