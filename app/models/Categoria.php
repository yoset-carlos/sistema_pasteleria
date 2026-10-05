<?php
// app/models/Categoria.php

class Categoria extends Model {
    
    public function getAllActive() {
        $stmt = $this->db->query("SELECT * FROM categorias WHERE estado = 1 ORDER BY nombre ASC");
        return $stmt->fetchAll();
    }

    public function getAll() {
        $stmt = $this->db->query("SELECT * FROM categorias ORDER BY nombre ASC");
        return $stmt->fetchAll();
    }

    public function create($data) {
        $sql = "INSERT INTO categorias (nombre, tipo_negocio, impresora_destino, estado) VALUES (?, ?, ?, 1)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['nombre'], 
            $data['tipo_negocio'], 
            $data['impresora_destino']
        ]);
    }

    public function delete($id) {
        // Soft delete
        $sql = "UPDATE categorias SET estado = 0 WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id]);
    }
}
