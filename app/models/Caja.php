<?php
// app/models/Caja.php

class Caja extends Model {
    
    // Obtener todas las cajas disponibles
    public function getAllCajas() {
        $stmt = $this->db->query("SELECT * FROM cajas WHERE estado = 1");
        return $stmt->fetchAll();
    }

    // Obtener sesión activa (ABIERTA) del usuario
    // Si se pasa cajaId, busca específicamente esa. Si no, busca cualquiera abierta por el usuario.
    public function getSesionAbierta($usuarioId, $cajaId = null) {
        $sql = "SELECT s.*, c.nombre as caja_nombre 
                FROM caja_sesiones s 
                JOIN cajas c ON s.caja_id = c.id
                WHERE s.usuario_id = ? AND s.estado = 'ABIERTA'";
        
        $params = [$usuarioId];
        
        if ($cajaId) {
            $sql .= " AND s.caja_id = ?";
            $params[] = $cajaId;
        }
        
        $sql .= " ORDER BY s.id DESC LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    // Obtener la sesión abierta más reciente de una caja, sin limitar por usuario.
    // Se usa para mostrar el estado real de la caja en el selector.
    public function getSesionAbiertaEnCaja($cajaId) {
        $sql = "SELECT s.*, c.nombre as caja_nombre, u.usuario as usuario_nombre
                FROM caja_sesiones s
                JOIN cajas c ON s.caja_id = c.id
                JOIN usuarios u ON s.usuario_id = u.id
                WHERE s.caja_id = ? AND s.estado = 'ABIERTA'
                ORDER BY s.id DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$cajaId]);
        return $stmt->fetch();
    }
    
    // DEPRECADO: Feature de auto-apertura eliminada por control de caja
    // Este método ya NO debe usarse. Las ventas requieren apertura manual de caja.
    // Comentado el 2026-02-13 para obligar apertura manual
    /*
    public function abrirCajaAuto($usuarioId, $monto) {
        // Por defecto abre la caja 1 (Restaurante) si no se especifica
        return $this->abrir($usuarioId, $monto, 1);
    }
    */

    public function abrir($usuarioId, $monto, $cajaId) {
        $sql = "INSERT INTO caja_sesiones (caja_id, usuario_id, fecha_apertura, monto_inicial, estado) 
                VALUES (?, ?, NOW(), ?, 'ABIERTA')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$cajaId, $usuarioId, $monto]);
        return $this->db->lastInsertId();
    }

    public function registrarMovimiento($sesionId, $tipo, $monto, $descripcion, $usuarioId) {
        $sql = "INSERT INTO caja_movimientos (caja_sesion_id, tipo, monto, descripcion, usuario_id, fecha) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sesionId, $tipo, $monto, $descripcion, $usuarioId]);

        // Actualizar totales en cabecera para acceso rápido
        if ($tipo === 'INGRESO') {
            $upd = "UPDATE caja_sesiones SET total_ingresos = total_ingresos + ? WHERE id = ?";
        } else {
            $upd = "UPDATE caja_sesiones SET total_egresos = total_egresos + ? WHERE id = ?";
        }
        $this->db->prepare($upd)->execute([$monto, $sesionId]);
    }

    public function getMovimientos($sesionId) {
        $sql = "SELECT * FROM caja_movimientos WHERE caja_sesion_id = ? ORDER BY id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sesionId]);
        return $stmt->fetchAll();
    }

    // Resumen de ventas agrupadas por método de pago (Efectivo, Tarjeta...)
    public function getResumenSesion($sesionId) {
        $sql = "SELECT vp.metodo_pago, SUM(vp.monto) as total, COUNT(DISTINCT v.id) as cantidad
                FROM venta_pagos vp 
                JOIN ventas v ON vp.venta_id = v.id 
                WHERE v.caja_sesion_id = ? AND v.estado = 'PAGADA'
                GROUP BY vp.metodo_pago";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sesionId]);
        $results = $stmt->fetchAll();
        
        $resumen = [];
        foreach($results as $r) {
            $resumen[$r->metodo_pago] = [
                'total' => (float)$r->total,
                'cantidad' => (int)$r->cantidad
            ];
        }
        return $resumen;
    }

    public static function calcularRendicion(object $sesion, array $resumen): array {
        $efectivo = (float)($resumen['EFECTIVO']['total'] ?? 0);
        $totalVentas = 0.0;
        foreach ($resumen as $pago) $totalVentas += (float)$pago['total'];
        $inicial = (float)$sesion->monto_inicial;
        $ingresos = (float)$sesion->total_ingresos;
        $egresos = (float)$sesion->total_egresos;
        return [
            'inicial' => $inicial,
            'ventas_efectivo' => $efectivo,
            'ventas_no_efectivo' => $totalVentas - $efectivo,
            'total_ventas' => $totalVentas,
            'ingresos' => $ingresos,
            'egresos' => $egresos,
            'esperado' => $inicial + $efectivo + $ingresos - $egresos,
        ];
    }
    
    // Versión detallada para reporte
    public function getResumenPagos($sesionId) {
        $sql = "SELECT vp.metodo_pago, COUNT(*) as cantidad, SUM(vp.monto) as total 
                FROM venta_pagos vp 
                JOIN ventas v ON vp.venta_id = v.id 
                WHERE v.caja_sesion_id = ? AND v.estado = 'PAGADA'
                GROUP BY vp.metodo_pago";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sesionId]);
        return $stmt->fetchAll();
    }

    // Obtener lista de ventas individuales para el dashboard
    // Una venta pertenece a una sola sesión de caja.
    // Las ventas mixtas se registran en Restaurante; Pastelería recibe su parte
    // mediante transferencia (caja_movimientos), no como venta separada.
    public function getVentasSesion($sesionId) {
        $sql = "SELECT 
                    v.id,
                    v.fecha_emision,
                    v.total,
                    v.cliente_nombre,
                    CASE 
                        WHEN COUNT(vp.id) > 1 THEN GROUP_CONCAT(vp.metodo_pago, ': S/', vp.monto SEPARATOR ', ')
                        ELSE MAX(vp.metodo_pago)
                    END as metodos_pago
                FROM ventas v
                LEFT JOIN venta_pagos vp ON v.id = vp.venta_id
                WHERE v.caja_sesion_id = ? AND v.estado = 'PAGADA'
                GROUP BY v.id
                ORDER BY v.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sesionId]);
        return $stmt->fetchAll();
    }

    public function cerrarSesion($sesionId, $montoFisico) {
        // Calcular totales finales sistema
        $sesion = $this->getSesionById($sesionId);
        $rendicion = self::calcularRendicion($sesion, $this->getResumenSesion($sesionId));
        $esperado = $rendicion['esperado'];
        
        $diferencia = $montoFisico - $esperado;

        $sql = "UPDATE caja_sesiones SET 
                fecha_cierre = NOW(), 
                estado = 'CERRADA',
                total_ventas = ?, 
                monto_calculado = ?, 
                monto_real = ?, 
                diferencia = ? 
                WHERE id = ?";
        
        $this->db->prepare($sql)->execute([
            $rendicion['total_ventas'],
            $esperado,
            $montoFisico,
            $diferencia,
            $sesionId
        ]);

        return ['esperado' => $esperado, 'diferencia' => $diferencia];
    }

    public function actualizarMedioPago($ventaId, $nuevoMetodo, $sesionId) {
        if (!in_array($nuevoMetodo, ['EFECTIVO', 'TARJETA', 'YAPE', 'PLIN', 'TRANSFERENCIA'], true)) return false;
        // En este sistema simplificado, asumimos un solo pago por venta o actualizamos todos
        // Para ser más precisos, borramos pagos previos y creamos uno nuevo con el total
        $db = $this->db;
        try {
            $db->beginTransaction();

            // Obtener el total de la venta original para no perderlo
            $stmt = $db->prepare("SELECT total, caja_sesion_id FROM ventas WHERE id = ? FOR UPDATE");
            $stmt->execute([$ventaId]);
            $venta = $stmt->fetch();

            if (!$venta || (int)$venta->caja_sesion_id !== (int)$sesionId) {
                throw new RuntimeException('La venta no pertenece a esta sesión de caja.');
            }
            $total = $venta->total;

            // Borrar pagos anteriores
            $db->prepare("DELETE FROM venta_pagos WHERE venta_id = ?")->execute([$ventaId]);

            // Insertar nuevo pago
            $sql = "INSERT INTO venta_pagos (venta_id, metodo_pago, monto, referencia) VALUES (?, ?, ?, NULL)";
            $db->prepare($sql)->execute([$ventaId, $nuevoMetodo, $total]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            return false;
        }
    }

    public function getSesionById($id) {
        $stmt = $this->db->prepare("SELECT s.*, c.nombre AS caja_nombre FROM caja_sesiones s JOIN cajas c ON c.id = s.caja_id WHERE s.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getHistorialSesiones($filtros = []) {
        $sql = "SELECT s.*, c.nombre as caja_nombre, u.usuario as usuario_nombre 
                FROM caja_sesiones s 
                JOIN cajas c ON s.caja_id = c.id
                JOIN usuarios u ON s.usuario_id = u.id
                WHERE 1=1";
        
        $params = [];

        if (!empty($filtros['fecha_inicio'])) {
            $sql .= " AND (DATE(s.fecha_apertura) >= ? OR DATE(s.fecha_cierre) >= ?)";
            $params[] = $filtros['fecha_inicio'];
            $params[] = $filtros['fecha_inicio'];
        }

        if (!empty($filtros['fecha_fin'])) {
            $sql .= " AND (DATE(s.fecha_apertura) <= ? OR DATE(s.fecha_cierre) <= ?)";
            $params[] = $filtros['fecha_fin'];
            $params[] = $filtros['fecha_fin'];
        }

        if (!empty($filtros['usuario_id'])) {
            $sql .= " AND s.usuario_id = ?";
            $params[] = $filtros['usuario_id'];
        }

        if (!empty($filtros['caja_id'])) {
            $sql .= " AND s.caja_id = ?";
            $params[] = $filtros['caja_id'];
        }

        $sql .= " ORDER BY s.id DESC";

        if (!empty($filtros['limit'])) {
            $sql .= " LIMIT " . intval($filtros['limit']);
        } else {
            $sql .= " LIMIT 50";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Registrar transferencia entre cajas por venta mixta
    // Se ejecuta dentro de la transacción iniciada por el caller
    public function registrarTransferenciaMixta($sesionOrigenId, $sesionDestinoId, $monto, $descripcion, $usuarioId) {
        $this->registrarMovimiento($sesionOrigenId, 'EGRESO', $monto, "Transf. a Pastelería ({$descripcion})", $usuarioId);
        $this->registrarMovimiento($sesionDestinoId, 'INGRESO', $monto, "Transf. de Restaurante ({$descripcion})", $usuarioId);
    }

    // Revertir transferencia entre cajas (anulación de venta mixta)
    // Se ejecuta dentro de la transacción iniciada por el caller
    public function revertirTransferenciaMixta($sesionOrigenId, $sesionDestinoId, $monto, $descripcion, $usuarioId) {
        $this->registrarMovimiento($sesionOrigenId, 'INGRESO', $monto, "REVERSIÓN - Transf. a Pastelería ({$descripcion})", $usuarioId);
        $this->registrarMovimiento($sesionDestinoId, 'EGRESO', $monto, "REVERSIÓN - Transf. de Restaurante ({$descripcion})", $usuarioId);
    }
}
