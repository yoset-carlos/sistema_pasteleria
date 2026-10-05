<?php
// app/models/Insumo.php

class Insumo extends Model {
    
    public function getAll() {
        return $this->db->query("SELECT * FROM insumos WHERE estado = 1 ORDER BY nombre ASC")->fetchAll();
    }

    public function create($data) {
        $sql = "INSERT INTO insumos (nombre, unidad_medida, stock_minimo) VALUES (?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$data['nombre'], $data['unidad'], $data['stock_minimo']]);
    }

    public function registrarCompra($insumoId, $cantidad, $costoTotal, $usuarioId) {
        // 1. Registrar movimiento en Kardex
        $insumo = $this->db->query("SELECT stock_actual FROM insumos WHERE id = $insumoId")->fetch();
        $stockAnt = $insumo->stock_actual;
        $stockNuevo = $stockAnt + $cantidad;
        
        $sqlKardex = "INSERT INTO kardex_insumos (insumo_id, tipo_movimiento, concepto, cantidad, stock_anterior, stock_nuevo, costo_unitario, fecha, usuario_id) 
                      VALUES (?, 'ENTRADA', 'COMPRA', ?, ?, ?, ?, NOW(), ?)";
        
        $costoUnit = ($cantidad > 0) ? $costoTotal / $cantidad : 0;
        
        $stmt = $this->db->prepare($sqlKardex);
        $stmt->execute([$insumoId, $cantidad, $stockAnt, $stockNuevo, $costoUnit, $usuarioId]);
        
        // 2. Actualizar Stock Maestro
        $this->db->prepare("UPDATE insumos SET stock_actual = ? WHERE id = ?")->execute([$stockNuevo, $insumoId]);
    }
}
