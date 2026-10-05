<?php
// app/models/Venta.php

class Venta extends Model {
    
    public function getById($id) {
        $sql = "SELECT v.*, u.usuario as cajero 
                FROM ventas v 
                JOIN usuarios u ON v.usuario_id = u.id 
                WHERE v.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getDetalles($id) {
        $sql = "SELECT vd.*, p.nombre, c.nombre as categoria_nombre, c.tipo_negocio 
                FROM venta_detalles vd 
                JOIN productos p ON vd.producto_id = p.id 
                JOIN categorias c ON p.categoria_id = c.id
                WHERE vd.venta_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    public function getPagos($id) {
        $sql = "SELECT * FROM venta_pagos WHERE venta_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    public function getLastByUsuario($usuarioId) {
        $sql = "SELECT id FROM ventas WHERE usuario_id = ? ORDER BY id DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$usuarioId]);
        return $stmt->fetchColumn();
    }

    // REGISTRAR VENTA COMPLETA (Transacción ACID)
    public function registrar($datos, $manejarTransaccion = true) {
        require_once APP_PATH . '/models/Producto.php';
        $prodModel = new Producto();
        $db = $this->db;
        
        try {
            if ($manejarTransaccion) { $db->beginTransaction(); }

            // 1. Validar Stock (para productos de pastelería)
            // Esto se haría iterando items y chequeando la tabla productos si control_stock='MANUAL'
            // Por simplicidad en este paso, asumimos validación frontend o stock infinito si no es estricto.

            // 2. Generar Correlativo
            if (!empty($datos['correlativo_override'])) {
                $correlativo = $datos['correlativo_override'];
            } elseif (!empty($datos['correlativo'])) {
                $correlativo = $datos['correlativo'];
            } else {
                $serieCorr = $datos['serie'] ?? null;
                if ($serieCorr) {
                    $stmtCorr = $db->prepare("SELECT COALESCE(MAX(CAST(correlativo AS UNSIGNED)), 0) + 1 FROM ventas WHERE serie = ?");
                    $stmtCorr->execute([$serieCorr]);
                } else {
                    $stmtCorr = $db->query("SELECT COALESCE(MAX(CAST(correlativo AS UNSIGNED)), 0) + 1 FROM ventas");
                }
                $correlativo = str_pad($stmtCorr->fetchColumn(), 8, '0', STR_PAD_LEFT);
            }

            // 3. Insertar Cabecera Venta
            $sqlVenta = "INSERT INTO ventas (caja_sesion_id, usuario_id, mesa_id, cliente_nombre, cliente_documento, tipo_comprobante, serie, correlativo, subtotal, igv, total, estado) 
                         VALUES (:caja_sesion_id, :usuario_id, :mesa_id, :cliente_nombre, :cliente_documento, :tipo_comprobante, :serie, :correlativo, :subtotal, :igv, :total, 'PAGADA')";
            
            $stmt = $db->prepare($sqlVenta);
            $stmt->execute([
                'caja_sesion_id' => $datos['caja_sesion_id'],
                'usuario_id' => $datos['usuario_id'],
                'mesa_id' => $datos['mesa_id'] ?? null,
                'cliente_nombre' => $datos['cliente_nombre'] ?? 'PUBLICO GENERAL',
                'cliente_documento' => $datos['cliente_documento'] ?? '00000000',
                'tipo_comprobante' => $datos['tipo_comprobante'] ?? 'TICKET',
                'serie' => $datos['serie'] ?? null,
                'correlativo' => $correlativo,
                'subtotal' => $datos['subtotal'],
                'igv' => $datos['igv'],
                'total' => $datos['total']
            ]);
            
            $ventaId = $db->lastInsertId();

            // 4. Insertar Detalles
            $sqlDetalle = "INSERT INTO venta_detalles (venta_id, producto_id, cantidad, precio_unitario, subtotal, notas) 
                           VALUES (?, ?, ?, ?, ?, ?)";
            $stmtDetalle = $db->prepare($sqlDetalle);

            foreach ($datos['items'] as $item) {
                $nota = isset($item['nota']) ? $item['nota'] : null;
                $stmtDetalle->execute([
                    $ventaId,
                    $item['id'],
                    $item['cantidad'],
                    $item['precio'],
                    $item['cantidad'] * $item['precio'],
                    $nota
                ]);
                
                // Verificar Tipo de Stock
                $stmtCheck = $db->prepare("SELECT control_stock FROM productos WHERE id = ?");
                $stmtCheck->execute([$item['id']]);
                $tipoStock = $stmtCheck->fetchColumn();

                if ($tipoStock === 'MANUAL') {
                    // 4.1 Descontar Stock Pastelería + Kardex
                    // Cálculo de cantidad a descontar (Entero o Fracción)
                    $cantidadDescontar = $item['cantidad'];
                    if (isset($item['is_fraction']) && $item['is_fraction']) {
                        $fracciones = (isset($item['fracciones_total']) && $item['fracciones_total'] > 0) ? $item['fracciones_total'] : 1;
                        $cantidadDescontar = $item['cantidad'] / $fracciones;
                    }

                    // USAR NUEVA LÓGICA ATÓMICA
                    $prodModel->registrarMovimiento(
                        $item['id'],
                        $cantidadDescontar,
                        'SALIDA',
                        'VENTA',
                        $datos['usuario_id'],
                        $ventaId
                    );
                } elseif ($tipoStock === 'RECETA') {
                    // 4.2 Descontar Insumos (Receta)
                    // Obtener ingredientes
                    $stmtReceta = $db->prepare("SELECT insumo_id, cantidad FROM recetas WHERE producto_id = ?");
                    $stmtReceta->execute([$item['id']]);
                    $ingredientes = $stmtReceta->fetchAll();

                    $stmtInsKardex = $db->prepare("INSERT INTO kardex_insumos (insumo_id, tipo_movimiento, concepto, cantidad, stock_anterior, stock_nuevo, fecha, usuario_id, referencia_id) VALUES (?, 'SALIDA', 'VENTA', ?, ?, ?, NOW(), ?, ?)");
                    $stmtUpdInsumo = $db->prepare("UPDATE insumos SET stock_actual = ? WHERE id = ?");

                    foreach ($ingredientes as $ing) {
                        $cantidadDesc = $ing->cantidad * $item['cantidad'];
                        
                        $stmtGetStock = $db->prepare("SELECT stock_actual FROM insumos WHERE id = ?");
                        $stmtGetStock->execute([$ing->insumo_id]);
                        $stockActualIns = $stmtGetStock->fetchColumn();

                        $nuevoStockIns = $stockActualIns - $cantidadDesc;

                        // Registrar Kardex Insumo
                        $stmtInsKardex->execute([
                            $ing->insumo_id,
                            $cantidadDesc,
                            $stockActualIns,
                            $nuevoStockIns,
                            $datos['usuario_id'],
                            $ventaId
                        ]);

                        // Actualizar Insumo
                        $stmtUpdInsumo->execute([$nuevoStockIns, $ing->insumo_id]);
                    }
                }
            }

            // 5. Insertar Pago(s)
            $sqlPago = "INSERT INTO venta_pagos (venta_id, metodo_pago, monto, referencia) VALUES (?, ?, ?, ?)";
            $stmtPago = $db->prepare($sqlPago);

            if (!empty($datos['pagos']) && is_array($datos['pagos'])) {
                foreach ($datos['pagos'] as $pago) {
                    $stmtPago->execute([
                        $ventaId,
                        $pago['metodo'],
                        $pago['monto'],
                        $pago['referencia'] ?? null
                    ]);
                }
            } else {
                // Compatibilidad hacia atrás
                $stmtPago->execute([
                    $ventaId,
                    $datos['metodo_pago'],
                    $datos['total'],
                    $datos['referencia_pago'] ?? null
                ]);
            }
            
            // 6. Actualizar Totales en Sesión de Caja (Acumulados)
            $sqlCaja = "UPDATE caja_sesiones SET total_ventas = total_ventas + ? WHERE id = ?";
            $stmtCaja = $db->prepare($sqlCaja);
            $stmtCaja->execute([$datos['total'], $datos['caja_sesion_id']]);

            if ($manejarTransaccion) { $db->commit(); }
            return ['success' => true, 'venta_id' => $ventaId, 'ticket' => $correlativo];

        } catch (Throwable $e) {
            if ($manejarTransaccion && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log("ERROR en Venta::registrar: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function anular($ventaId, $usuarioId, $manejarTransaccion = true) {
        require_once APP_PATH . '/models/Producto.php';
        $prodModel = new Producto();
        $db = $this->db;
        try {
            if ($manejarTransaccion) { $db->beginTransaction(); }
            
            // 1. Obtener Venta
            $stmt = $db->prepare("SELECT * FROM ventas WHERE id = ?");
            $stmt->execute([$ventaId]);
            $venta = $stmt->fetch();
            
            if(!$venta) throw new Exception("Venta no encontrada");
            if($venta->estado === 'ANULADA') throw new Exception("Ya está anulada");
            
            // 2. Cambiar Estado
            $db->prepare("UPDATE ventas SET estado = 'ANULADA' WHERE id = ?")->execute([$ventaId]);
            
            // 3. Revertir Caja (Solo si sigue abierta)
            $stmtCaja = $db->prepare("SELECT estado FROM caja_sesiones WHERE id = ?");
            $stmtCaja->execute([$venta->caja_sesion_id]);
            $estadoCaja = $stmtCaja->fetchColumn();
            
            if($estadoCaja === 'ABIERTA') {
                 $db->prepare("UPDATE caja_sesiones SET total_ventas = total_ventas - ? WHERE id = ?")
                    ->execute([$venta->total, $venta->caja_sesion_id]);
            }

            // 4. Revertir Stock y Enviar a Papelera
            // Preparar datos para Papelera
            $stmtUser = $db->prepare("SELECT usuario FROM usuarios WHERE id = ?");
            $stmtUser->execute([$usuarioId]);
            $nombreUsuario = $stmtUser->fetchColumn() ?: 'Desconocido';

            $nombreMesa = 'Venta Directa';
            if (!empty($venta->mesa_id)) {
                $stmtMesa = $db->prepare("SELECT nombre FROM mesas WHERE id = ?");
                $stmtMesa->execute([$venta->mesa_id]);
                if ($nMesa = $stmtMesa->fetchColumn()) $nombreMesa = $nMesa;
            }

            $stmtDet = $db->prepare("SELECT vd.*, p.nombre as producto_nombre FROM venta_detalles vd JOIN productos p ON vd.producto_id = p.id WHERE vd.venta_id = ?");
            $stmtDet->execute([$ventaId]);
            $detalles = $stmtDet->fetchAll();
            
            foreach($detalles as $d) {
                // Insertar en Papelera
                $db->prepare("INSERT INTO papelera_comandas (producto, cantidad, precio, mesa, usuario, motivo) VALUES (?, ?, ?, ?, ?, ?)")
                   ->execute([
                       $d->producto_nombre,
                       $d->cantidad, // Cantidad original
                       $d->precio_unitario,
                       $nombreMesa,
                       $nombreUsuario,
                       "Anulación Venta #" . ($venta->correlativo ?? $venta->id)
                   ]);
                // Verificar producto
                $stmtProd = $db->prepare("SELECT control_stock, stock_actual, fracciones_total, es_fraccionable FROM productos WHERE id = ?");
                $stmtProd->execute([$d->producto_id]);
                $prod = $stmtProd->fetch();
                
                if($prod && $prod->control_stock === 'MANUAL') {
                    $cantidadDevolver = $d->cantidad;
                    
                    // Detectar si fue fracción (buscando en nota)
                    $esFraccion = (strpos($d->notas ?? '', 'PORCIÓN') !== false);
                    if ($esFraccion && $prod->es_fraccionable) {
                         $fracciones = $prod->fracciones_total > 0 ? $prod->fracciones_total : 1;
                         $cantidadDevolver = $d->cantidad / $fracciones;
                    }
                    
                    // REVERSIÓN ATÓMICA
                    $prodModel->registrarMovimiento(
                        $d->producto_id,
                        $cantidadDevolver,
                        'ENTRADA',
                        'ANULACION',
                        $usuarioId,
                        $ventaId
                    );
                }
            }
            
            if ($manejarTransaccion) { $db->commit(); }
            return ['success' => true];
            
        } catch (Exception $e) {
            if ($manejarTransaccion && $db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function actualizarSunat($id, $estado, $mensaje) {
        $sql = "UPDATE ventas SET sunat_estado = ?, sunat_mensaje = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$estado, $mensaje, $id]);
    }

    // LISTAR VENTAS ELECTRÓNICAS SUNAT
    public function getVentasSunat($desde = null, $hasta = null) {
        $params = [];
        $where = "WHERE v.sunat_external_id IS NOT NULL";
        
        if ($desde && $hasta) {
            $where .= " AND DATE(v.fecha_emision) BETWEEN ? AND ?";
            $params[] = $desde;
            $params[] = $hasta;
        }

        $sql = "SELECT v.id, v.correlativo, v.fecha_emision as fecha_venta, v.cliente_nombre, v.total, 
                       v.sunat_estado, v.sunat_mensaje, v.sunat_external_id, u.usuario as cajero
                FROM ventas v
                JOIN usuarios u ON v.usuario_id = u.id
                $where
                ORDER BY v.id DESC";
                
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
