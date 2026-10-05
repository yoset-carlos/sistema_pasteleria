<?php
// app/models/Plato.php

class Plato extends Model {
    
    // Obtener todos los platos activos de la biblioteca
    public function getAll() {
        $sql = "SELECT * FROM platos WHERE estado = 1 ORDER BY tipo, nombre ASC";
        return $this->db->query($sql)->fetchAll();
    }

    // Buscar si ya existe para no duplicar en la biblioteca
    public function existe($nombre, $tipo) {
        $sql = "SELECT id FROM platos WHERE nombre = ? AND tipo = ? AND estado = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([trim($nombre), $tipo]);
        return $stmt->fetch();
    }

    // Crear nuevo plato en la biblioteca
    public function crear($nombre, $tipo) {
        if ($this->existe($nombre, $tipo)) {
            return false; // Ya existe
        }
        $sql = "INSERT INTO platos (nombre, tipo, estado) VALUES (?, ?, 1)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([trim($nombre), $tipo]);
    }

    // Eliminar (lógicamente) de la biblioteca
    public function eliminar($id) {
        $sql = "UPDATE platos SET estado = 0 WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id]);
    }
}
