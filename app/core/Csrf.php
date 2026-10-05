<?php
// app/core/Csrf.php

class Csrf {
    // Generar token y guardarlo en sesión
    public static function getToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Verificar token enviado en formulario
    public static function verify($token) {
        if (!isset($_SESSION['csrf_token']) || empty($token) || $token !== $_SESSION['csrf_token']) {
            $msg = "Error de validación CSRF. ";
            if (empty($_SESSION)) {
                $msg .= "Parece que tu sesión ha expirado o las cookies están desactivadas en tu navegador. Por favor, recarga la página e intenta de nuevo.";
            } else {
                $msg .= "El token de seguridad no coincide. Por favor, recarga la página.";
            }
            die($msg);
        }
        return true;
    }
    
    // Generar input HTML oculto
    public static function input() {
        $token = self::getToken();
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}
