<?php
// app/core/Auth.php

class Auth {
    public static function hasPermission($permission) {
        if (!Session::isLoggedIn()) return false;
        Session::requireLogin();
        if (Session::get('user_role') === 'ADMIN') return true;
        $stmt = Database::getInstance()->prepare('SELECT activo FROM usuario_permisos WHERE usuario_id = ? AND permiso = ?');
        $stmt->execute([(int)Session::get('user_id'), $permission]);
        return (int)$stmt->fetchColumn() === 1;
    }

    public static function requirePermission($permission) {
        if (!self::hasPermission($permission)) {
            http_response_code(403);
            exit('No tienes permiso para realizar esta acción.');
        }
    }

    // Una instalación existente conserva los accesos por rol hasta que el
    // administrador configure un permiso explícito para cada usuario.
    public static function hasModuleAccess($permission, $legacyRoles = ['ADMIN', 'CAJERO']) {
        if (!Session::isLoggedIn()) return false;
        Session::requireLogin();
        if (Session::get('user_role') === 'ADMIN') return true;
        $stmt = Database::getInstance()->prepare('SELECT activo FROM usuario_permisos WHERE usuario_id = ? AND permiso = ?');
        $stmt->execute([(int)Session::get('user_id'), $permission]);
        $value = $stmt->fetchColumn();
        return $value === false ? self::hasRole($legacyRoles) : (int)$value === 1;
    }

    public static function requireModuleAccess($permission, $legacyRoles = ['ADMIN', 'CAJERO']) {
        if (!self::hasModuleAccess($permission, $legacyRoles)) {
            http_response_code(403);
            exit('No tienes acceso a este módulo.');
        }
    }
    // Verificar si el usuario tiene un rol específico
    public static function hasRole($role) {
        if (!Session::isLoggedIn()) return false;
        Session::requireLogin();
        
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
