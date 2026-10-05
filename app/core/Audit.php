<?php
// app/core/Audit.php

class Audit {
    // Registrar evento de auditoría
    public static function log($accion, $tabla = null, $registro_id = null, $detalle = null) {
        $db = Database::getInstance();
        $usuario_id = Session::get('user_id') ?? 0; // 0 si es acción del sistema o login fallido

        try {
            $stmt = $db->prepare("INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, detalle, ip_origen) VALUES (?, ?, ?, ?, ?, ?)");
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
            $stmt->execute([$usuario_id, $accion, $tabla, $registro_id, $detalle, $ip]);
        } catch (Exception $e) {
            // Si falla la auditoría, no detener el sistema, pero loguear en archivo
            error_log("Error Auditoría: " . $e->getMessage());
        }
    }
}
