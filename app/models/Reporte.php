<?php
// app/models/Reporte.php

class Reporte extends Model {

    public function getResumenVentasPorOrigen($desde, $hasta, $cajaId = null) {
        $sql = "SELECT CASE WHEN v.origen = 'EXTERNA' THEN 'EXTERNA' ELSE 'POS' END AS origen,
                       COUNT(*) AS cantidad, COALESCE(SUM(v.total), 0) AS total
                FROM ventas v
                WHERE v.estado = 'PAGADA' AND DATE(v.fecha_emision) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " GROUP BY CASE WHEN v.origen = 'EXTERNA' THEN 'EXTERNA' ELSE 'POS' END";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $resumen = ['POS' => ['cantidad' => 0, 'total' => 0.0], 'EXTERNA' => ['cantidad' => 0, 'total' => 0.0]];
        foreach ($stmt->fetchAll() as $fila) {
            $resumen[$fila->origen] = ['cantidad' => (int)$fila->cantidad, 'total' => (float)$fila->total];
        }
        return $resumen;
    }
    
    public function getVentasPorDia($desde, $hasta, $cajaId = null) {
        $sql = "SELECT DATE(fecha_emision) as fecha, SUM(v.total) as total 
                FROM ventas v 
                WHERE v.estado = 'PAGADA' AND DATE(v.fecha_emision) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " GROUP BY DATE(v.fecha_emision) ORDER BY fecha ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getTopProductos($desde, $hasta, $cajaId = null) {
        $sql = "SELECT p.nombre, SUM(vd.cantidad) as cantidad, SUM(vd.subtotal) as total 
                FROM venta_detalles vd 
                JOIN ventas v ON vd.venta_id = v.id 
                JOIN productos p ON vd.producto_id = p.id
                WHERE v.estado = 'PAGADA' AND DATE(v.fecha_emision) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " GROUP BY p.id ORDER BY cantidad DESC, total DESC LIMIT 10";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDetalleVentas($desde, $hasta, $cajaId = null) {
        $sql = "SELECT v.id, v.fecha_emision, v.cliente_nombre, v.total, v.tipo_comprobante, v.correlativo, v.origen, v.sunat_estado, u.usuario as vendedor 
                FROM ventas v 
                JOIN usuarios u ON v.usuario_id = u.id
                WHERE v.estado = 'PAGADA' AND DATE(v.fecha_emision) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " ORDER BY DATE(v.fecha_emision) DESC, CAST(v.correlativo AS UNSIGNED) DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getProductosVendidos($desde, $hasta, $cajaId = null) {
        $sql = "SELECT p.nombre, c.nombre as categoria, c.tipo_negocio, SUM(vd.cantidad) as cantidad, SUM(vd.subtotal) as total 
                FROM venta_detalles vd 
                JOIN ventas v ON vd.venta_id = v.id 
                JOIN productos p ON vd.producto_id = p.id
                JOIN categorias c ON p.categoria_id = c.id
                WHERE v.estado = 'PAGADA' AND DATE(v.fecha_emision) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " GROUP BY p.id ORDER BY cantidad DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getProductosVendidosConDetalle($desde, $hasta, $cajaId = null) {
        $sql = "SELECT p.nombre, COALESCE(NULLIF(TRIM(vd.notas), ''), '-') as detalle, c.nombre as categoria, c.tipo_negocio, SUM(vd.cantidad) as cantidad, SUM(vd.subtotal) as total 
                FROM venta_detalles vd 
                JOIN ventas v ON vd.venta_id = v.id 
                JOIN productos p ON vd.producto_id = p.id
                JOIN categorias c ON p.categoria_id = c.id
                WHERE v.estado = 'PAGADA' AND DATE(v.fecha_emision) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " GROUP BY p.id, detalle ORDER BY cantidad DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDetalleCompletoVentas($desde, $hasta, $cajaId = null) {
        $sql = "SELECT v.id as venta_id, v.fecha_emision, v.tipo_comprobante, v.correlativo, 
                       p.nombre as producto_nombre, vd.cantidad, vd.precio_unitario, vd.subtotal,
                       vd.notas
                FROM ventas v
                JOIN venta_detalles vd ON v.id = vd.venta_id
                LEFT JOIN productos p ON vd.producto_id = p.id
                WHERE v.estado = 'PAGADA' AND DATE(v.fecha_emision) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " ORDER BY DATE(v.fecha_emision) DESC, CAST(v.correlativo AS UNSIGNED) DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getMovimientosInventario($desde, $hasta, $cajaId = null, $tipoNegocio = null, $categoriaId = null, $productoId = null, $tipoMovimiento = null) {
        $sql = "SELECT k.*, 
                       p.nombre as producto_nombre, 
                       p.precio_venta,
                       cat.nombre as categoria_nombre, 
                       cat.tipo_negocio, 
                       u.usuario as usuario_nombre,
                       ca.nombre as caja_nombre
                FROM kardex_productos k 
                JOIN productos p ON k.producto_id = p.id 
                JOIN categorias cat ON p.categoria_id = cat.id
                JOIN usuarios u ON k.usuario_id = u.id 
                LEFT JOIN ventas v ON k.referencia_id = v.id AND k.concepto IN ('VENTA', 'ANULACION')
                LEFT JOIN caja_sesiones cs ON v.caja_sesion_id = cs.id
                LEFT JOIN cajas ca ON cs.caja_id = ca.id
                WHERE DATE(k.fecha) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        
        if ($cajaId) {
            $sql .= " AND (ca.id = ? OR (ca.id IS NULL AND k.concepto NOT IN ('VENTA', 'ANULACION')))";
            $params[] = $cajaId;
        }
        if ($tipoNegocio) {
            $sql .= " AND cat.tipo_negocio = ?";
            $params[] = $tipoNegocio;
        }
        if ($categoriaId) {
            $sql .= " AND p.categoria_id = ?";
            $params[] = $categoriaId;
        }
        if ($productoId) {
            $sql .= " AND k.producto_id = ?";
            $params[] = $productoId;
        }
        if ($tipoMovimiento) {
            $sql .= " AND k.tipo_movimiento = ?";
            $params[] = $tipoMovimiento;
        }
        
        $sql .= " ORDER BY k.fecha DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getVentasPorMetodoPago($desde, $hasta, $cajaId = null) {
        $sql = "SELECT vp.metodo_pago, SUM(vp.monto) as total 
                FROM venta_pagos vp 
                JOIN ventas v ON vp.venta_id = v.id 
                WHERE v.estado = 'PAGADA' AND DATE(v.fecha_emision) BETWEEN ? AND ?";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " GROUP BY vp.metodo_pago";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getVentasMatriz($desde, $hasta, $cajaId = null) {
        $sql = "SELECT 
                    COALESCE(NULLIF(TRIM(vd.notas), ''), 'SIN ESPECIFICAR') as plato, 
                    p.nombre as tipo_menu, 
                    SUM(vd.cantidad) as cantidad, 
                    SUM(vd.subtotal) as total 
                FROM venta_detalles vd 
                JOIN ventas v ON vd.venta_id = v.id 
                JOIN productos p ON vd.producto_id = p.id
                JOIN categorias c ON p.categoria_id = c.id
                WHERE v.estado = 'PAGADA' 
                AND DATE(v.fecha_emision) BETWEEN ? AND ?
                AND (c.nombre IN ('Menú del Día', 'Desayunos', 'Desayuno') OR p.nombre LIKE '%Menu%' OR p.nombre LIKE '%Almuerzo%' OR p.nombre LIKE '%Segundo%' OR p.nombre LIKE '%Sopa%')";
        $params = [$desde, $hasta];
        if ($cajaId) {
            $sql .= " AND v.caja_sesion_id IN (SELECT id FROM caja_sesiones WHERE caja_id = ?)";
            $params[] = $cajaId;
        }
        $sql .= " GROUP BY plato, tipo_menu ORDER BY plato ASC, tipo_menu ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
