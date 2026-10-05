<?php
// app/core/Auth.php

class Auth {
    // Verificar si el usuario tiene un rol específico
    public static function hasRole($role) {
        if (!Session::isLoggedIn()) return false;
        
        $userRole = Session::get('user_role'); // 'ADMIN' o 'CAJERO'
        
        // Si es ADMIN, tiene acceso a todo
        if ($userRole === 'ADMIN') return true;
        
        // Si se pide un rol específico (string o array)
        if (is_array($role)) {
            return in_array($userRole, $role);
        }
        
        return $userRole === $role;
    }

    // Redirigir si no tiene permiso
    public static function requireRole($role) {
        Session::requireLogin();
        
        if (!self::hasRole($role)) {
            // Si no tiene permiso, enviar al dashboard con error o 403
            header('Location: ' . BASE_URL . '/dashboard?error=acceso_denegado');
            exit;
        }
    }
}
