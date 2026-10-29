<?php
// app/models/Categoria.php

class Categoria extends Model {
    
    public function getAllActive() {
        $stmt = $this->db->query("SELECT * FROM categorias WHERE estado = 1 ORDER BY nombre ASC");
        return $stmt->fetchAll();
    }

    public function getAllWithProductCount() {
        $sql = "SELECT c.*, COUNT(p.id) as total_productos 
                FROM categorias c 
                LEFT JOIN productos p ON p.categoria_id = c.id AND p.estado = 1 
                WHERE c.estado = 1 
                GROUP BY c.id 
                ORDER BY c.nombre ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM categorias WHERE id = ? AND estado = 1");
        $stmt->execute([(int)$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO categorias (nombre, tipo_negocio, impresora_destino, estado) VALUES (?, ?, ?, 1)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            trim($data['nombre']), 
            $data['tipo_negocio'] ?? 'OTRO', 
            $data['impresora_destino'] ?? 'NINGUNA'
        ]);
    }

    public function update($id, $data) {
        $sql = "UPDATE categorias 
                SET nombre = ?, tipo_negocio = ?, impresora_destino = ? 
                WHERE id = ? AND estado = 1";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            trim($data['nombre']),
            $data['tipo_negocio'] ?? 'OTRO',
            $data['impresora_destino'] ?? 'NINGUNA',
            (int)$id
        ]);
    }

    public function countProducts($id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM productos WHERE categoria_id = ? AND estado = 1");
        $stmt->execute([(int)$id]);
        return (int)$stmt->fetchColumn();
    }

    public function delete($id) {
        // Soft delete
        $sql = "UPDATE categorias SET estado = 0 WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([(int)$id]);
    }
}
