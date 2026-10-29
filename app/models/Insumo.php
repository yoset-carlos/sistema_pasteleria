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

    public function getById(int $id) {
        $stmt = $this->db->prepare('SELECT * FROM insumos WHERE id = ? AND estado = 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function registrarCompra(int $insumoId, float $cantidad, float $costoTotal, int $usuarioId): bool {
        if ($insumoId < 1 || $usuarioId < 1 || $cantidad <= 0 || $costoTotal < 0) {
            throw new InvalidArgumentException('Compra de insumo inválida.');
        }
        $ownTransaction = !$this->db->inTransaction();
        try {
            if ($ownTransaction) $this->db->beginTransaction();
            $stmtInsumo = $this->db->prepare('SELECT stock_actual, costo_promedio FROM insumos WHERE id = ? AND estado = 1 FOR UPDATE');
            $stmtInsumo->execute([$insumoId]);
            $insumo = $stmtInsumo->fetch();
            if (!$insumo) throw new RuntimeException('Insumo no encontrado.');

            $stockAnterior = (float)$insumo->stock_actual;
            $stockNuevo = $stockAnterior + $cantidad;
            $costoUnitario = $costoTotal / $cantidad;
            $costoPromedio = (($stockAnterior * (float)$insumo->costo_promedio) + $costoTotal) / $stockNuevo;

            $stmtUpdate = $this->db->prepare('UPDATE insumos SET stock_actual = ?, costo_promedio = ? WHERE id = ?');
            $stmtUpdate->execute([$stockNuevo, $costoPromedio, $insumoId]);
            $stmtKardex = $this->db->prepare("INSERT INTO kardex_insumos (insumo_id, tipo_movimiento, concepto, cantidad, stock_anterior, stock_nuevo, costo_unitario, fecha, usuario_id) 
                VALUES (?, 'ENTRADA', 'COMPRA', ?, ?, ?, ?, NOW(), ?)");
            $stmtKardex->execute([$insumoId, $cantidad, $stockAnterior, $stockNuevo, $costoUnitario, $usuarioId]);
            if ($ownTransaction) $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($ownTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
