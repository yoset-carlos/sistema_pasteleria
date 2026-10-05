<?php
// app/models/Mesa.php

class Mesa extends Model {
    
    // ... (métodos anteriores getAll, getById, iniciarPedido)

    public function getAll() {
        // Solo mostramos saldo pendiente de items NO pagados y mesas ACTIVAS
        $sql = "SELECT m.*, 
                (SELECT SUM(pd.cantidad * pd.precio_unitario) 
                 FROM pedidos_temporales p 
                 JOIN pedido_detalles pd ON p.id = pd.pedido_id 
                 WHERE p.mesa_id = m.id AND p.estado = 'ABIERTO' AND pd.pagado = 0) as total_consumo
                FROM mesas m
                WHERE m.activa = 1";
        return $this->db->query($sql)->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM mesas WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getPedidoActivo($mesaId) {
        $sql = "SELECT * FROM pedidos_temporales WHERE mesa_id = ? AND estado = 'ABIERTO' LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$mesaId]);
        return $stmt->fetch();
    }
    
    public function iniciarPedido($mesaId, $usuarioId) {
        $sql = "INSERT INTO pedidos_temporales (mesa_id, usuario_id, inicio, estado) VALUES (?, ?, NOW(), 'ABIERTO')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$mesaId, $usuarioId]);
        return $this->db->lastInsertId();
    }

    public function agregarItemsPedido($pedidoId, $items) {
        $sql = "INSERT INTO pedido_detalles (pedido_id, producto_id, cantidad, precio_unitario, comanda_enviada, pagado, notas) VALUES (?, ?, ?, ?, 0, 0, ?)";
        $stmt = $this->db->prepare($sql);
        
        foreach($items as $item) {
            $nota = isset($item['nota']) ? $item['nota'] : null;
            $stmt->execute([$pedidoId, $item['id'], $item['cantidad'], $item['precio'], $nota]);
        }
        $this->db->prepare("UPDATE mesas SET estado = 'OCUPADA' WHERE id = (SELECT mesa_id FROM pedidos_temporales WHERE id = ?)")->execute([$pedidoId]);
    }

    // Método modificado para verificar si queda algo pendiente
    public function verificarEstadoMesa($mesaId) {
        // Buscar si hay items sin pagar en el pedido abierto
        $sql = "SELECT count(*) as pendientes 
                FROM pedido_detalles pd 
                JOIN pedidos_temporales p ON pd.pedido_id = p.id 
                WHERE p.mesa_id = ? AND p.estado = 'ABIERTO' AND pd.pagado = 0";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$mesaId]);
        $res = $stmt->fetch();

        if ($res->pendientes == 0) {
            // Si no queda nada, cerramos la mesa
            $this->cerrarPedido($mesaId);
            return true; // Mesa cerrada
        }
        return false; // Mesa sigue abierta
    }

    public function cerrarPedido($mesaId) {
         $this->db->prepare("UPDATE pedidos_temporales SET estado = 'CERRADO', fin = NOW() WHERE mesa_id = ? AND estado = 'ABIERTO'")->execute([$mesaId]);
         $this->db->prepare("UPDATE mesas SET estado = 'LIBRE' WHERE id = ?")->execute([$mesaId]);
    }

    public function create($nombre) {
        $sql = "INSERT INTO mesas (nombre, estado, activa) VALUES (?, 'LIBRE', 1)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$nombre]);
    }
    
    // Marcar items específicos como pagados
    public function marcarItemsPagados($pedidoId, $itemIds) {
        if(empty($itemIds)) return;
        // itemIds es array de IDs de la tabla pedido_detalles
        $marks = str_repeat('?,', count($itemIds) - 1) . '?';
        $sql = "UPDATE pedido_detalles SET pagado = 1 WHERE id IN ($marks) AND pedido_id = ?";
        $params = array_merge($itemIds, [$pedidoId]);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function desactivar($id) {
        try {
            // Verificar si hay pedidos abiertos
            $sqlCheck = "SELECT COUNT(*) as cuenta FROM pedidos_temporales WHERE mesa_id = ? AND estado = 'ABIERTO'";
            $stmtCheck = $this->db->prepare($sqlCheck);
            $stmtCheck->execute([$id]);
            $res = $stmtCheck->fetch();

            if ($res && $res->cuenta > 0) {
                return false;
            }

            // Marcamos como inactiva (Soft Delete)
            $sql = "UPDATE mesas SET activa = 0 WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$id]);
        } catch (Exception $e) {
            // Log error if needed
            return false;
        }
    }
}