<?php
// app/models/Receta.php

class Receta extends Model {
    
    public function getByProducto($productoId) {
        $sql = "SELECT r.id, r.cantidad, i.nombre, i.unidad_medida, i.costo_promedio 
                FROM recetas r 
                JOIN insumos i ON r.insumo_id = i.id 
                WHERE r.producto_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$productoId]);
        return $stmt->fetchAll();
    }

    public function addInsumo($prodId, $insumoId, $cantidad) {
        // Verificar si ya existe para sumar o insertar
        // Por simplicidad, insertamos directo (asumiendo UI controla unicidad visualmente)
        $sql = "INSERT INTO recetas (producto_id, insumo_id, cantidad) VALUES (?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$prodId, $insumoId, $cantidad]);
    }

    public function removeInsumo($id, $productoId) {
        $this->db->prepare("DELETE FROM recetas WHERE id = ? AND producto_id = ?")->execute([$id, $productoId]);
    }
}
