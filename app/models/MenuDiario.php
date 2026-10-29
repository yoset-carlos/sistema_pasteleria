<?php
// app/models/MenuDiario.php

class MenuDiario extends Model {
    
    public function getOpcionesHoy() {
        // Obtener menú de hoy
        $fecha = date('Y-m-d');
        $sql = "SELECT * FROM menu_diario WHERE fecha = ? AND estado = 1 ORDER BY tipo, nombre ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$fecha]);
        return $stmt->fetchAll();
    }

    public function guardarOpcion($tipo, $nombre) {
        $fecha = date('Y-m-d');
        // Verificar si existe algo parecido hoy para no duplicar
        $sqlCheck = "SELECT id FROM menu_diario WHERE fecha = ? AND tipo = ? AND nombre = ? AND estado = 1";
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute([$fecha, $tipo, $nombre]);
        
        if ($stmtCheck->fetch()) {
            return true; // Ya existe
        }

        $sql = "INSERT INTO menu_diario (fecha, tipo, nombre, estado) VALUES (?, ?, ?, 1)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$fecha, $tipo, $nombre]);
    }

    public function eliminarOpcion($id) {
        $sql = "UPDATE menu_diario SET estado = 0 WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id]);
    }
}
