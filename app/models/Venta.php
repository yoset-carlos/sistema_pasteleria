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
            $origen = $datos['origen'] ?? 'POS';
            $cajaSesionId = $datos['caja_sesion_id'] ?? null;
            if (!in_array($origen, ['POS', 'EXTERNA'], true)
                || ($origen === 'POS' && $cajaSesionId === null)
                || ($origen === 'EXTERNA' && $cajaSesionId !== null)) {
                throw new InvalidArgumentException('El origen de la venta y la sesión de caja no coinciden.');
            }
            if ($manejarTransaccion) { $db->beginTransaction(); }

            // 1. Validar Stock (para productos de pastelería)
            // Esto se haría iterando items y chequeando la tabla productos si control_stock='MANUAL'
            // Por simplicidad en este paso, asumimos validación frontend o stock infinito si no es estricto.

            // 2. Reservar correlativo en una fila por serie. La migración
            // 2026-10-28-ventas-correlativo-atomico.sql crea esta tabla y la
            // restricción única que convierte una colisión en error transaccional.
            $correlativo = $this->reservarCorrelativo($datos['serie'] ?? null);

            // 3. Insertar Cabecera Venta
            $sqlVenta = "INSERT INTO ventas (caja_sesion_id, origen, usuario_id, mesa_id, cliente_nombre, cliente_documento, tipo_comprobante, serie, correlativo, subtotal, igv, total, estado) 
                         VALUES (:caja_sesion_id, :origen, :usuario_id, :mesa_id, :cliente_nombre, :cliente_documento, :tipo_comprobante, :serie, :correlativo, :subtotal, :igv, :total, 'PAGADA')";
            
            $stmt = $db->prepare($sqlVenta);
            $stmt->execute([
                'caja_sesion_id' => $datos['caja_sesion_id'],
                'origen' => $datos['origen'] ?? 'POS',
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
                    // USAR NUEVA LÓGICA ATÓMICA
                    if (!$prodModel->registrarMovimiento(
                        $item['id'],
                        $item['cantidad'],
                        'SALIDA',
                        'VENTA',
                        $datos['usuario_id'],
                        $ventaId
                    )) {
                        throw new RuntimeException('No se pudo descontar el stock.');
                    }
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
            if ($datos['caja_sesion_id'] !== null) {
                $sqlCaja = "UPDATE caja_sesiones SET total_ventas = total_ventas + ? WHERE id = ?";
                $stmtCaja = $db->prepare($sqlCaja);
                $stmtCaja->execute([$datos['total'], $datos['caja_sesion_id']]);
            }

            if ($manejarTransaccion) { $db->commit(); }
            return ['success' => true, 'venta_id' => $ventaId, 'ticket' => $correlativo];

        } catch (Throwable $e) {
            if ($manejarTransaccion && $db->inTransaction()) {
                $db->rollBack();
            }
            $referencia = bin2hex(random_bytes(4));
            $driverCode = $e instanceof PDOException ? (int)($e->errorInfo[1] ?? 0) : 0;
            $mensaje = match (true) {
                $e->getMessage() === 'No se pudo descontar el stock.' => 'No se pudo descontar el stock. Revisa la disponibilidad del producto.',
                $e->getMessage() === 'La serie alcanzó el límite de correlativos.' => 'La serie alcanzó el límite de correlativos. Solicita al administrador revisar la numeración.',
                in_array($driverCode, [1146, 1054], true) => 'La estructura de la base de datos está incompleta o desactualizada. Solicita al administrador revisar las migraciones.',
                $driverCode === 1062 => 'La operación entra en conflicto con un registro existente. Solicita al administrador revisar la numeración.',
                in_array($driverCode, [1451, 1452], true) => 'No se pudo relacionar la operación con un registro necesario. Solicita al administrador revisar los datos vinculados.',
                in_array($driverCode, [1205, 1213], true) => 'La base de datos está ocupada. Espera unos segundos y vuelve a intentarlo.',
                default => 'No se pudo guardar la venta. Comunica la referencia al administrador.',
            };
            error_log('Venta::registrar referencia=' . $referencia . ' tipo=' . get_class($e) . ' sqlstate=' . ($e instanceof PDOException ? $e->getCode() : 'n/a') . ' mysql=' . $driverCode);
            return ['success' => false, 'error' => $mensaje . ' Referencia: ' . $referencia . '.'];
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
                $stmtProd = $db->prepare("SELECT control_stock FROM productos WHERE id = ?");
                $stmtProd->execute([$d->producto_id]);
                $prod = $stmtProd->fetch();
                
                if($prod && $prod->control_stock === 'MANUAL') {
                    // REVERSIÓN ATÓMICA
                    if (!$prodModel->registrarMovimiento(
                        $d->producto_id,
                        $d->cantidad,
                        'ENTRADA',
                        'ANULACION',
                        $usuarioId,
                        $ventaId
                    )) {
                        throw new RuntimeException('No se pudo revertir el stock.');
                    }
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

    private function reservarCorrelativo(?string $serie): string {
        $scope = $serie ?: 'TICKET';
        $insert = $this->db->prepare(
            'INSERT INTO venta_correlativos (serie, ultimo) VALUES (?, 0) ON DUPLICATE KEY UPDATE serie = VALUES(serie)'
        );
        $insert->execute([$scope]);
        $advance = $this->db->prepare(
            'UPDATE venta_correlativos SET ultimo = LAST_INSERT_ID(ultimo + 1) WHERE serie = ?'
        );
        $advance->execute([$scope]);
        if ($advance->rowCount() !== 1) {
            throw new RuntimeException('No se pudo reservar el correlativo.');
        }
        $next = (int)$this->db->query('SELECT LAST_INSERT_ID()')->fetchColumn();
        if ($next < 1 || $next > 99999999) {
            throw new RuntimeException('La serie alcanzó el límite de correlativos.');
        }
        return str_pad((string)$next, 8, '0', STR_PAD_LEFT);
    }

    public function actualizarSunat($id, $estado, $mensaje) {
        $sql = "UPDATE ventas SET sunat_estado = ?, sunat_mensaje = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$estado, $mensaje, $id]);
    }

    public function getByExternalId($tipo, $id) {
        $codigo = $tipo === 'facturas' ? '01' : '03';
        $stmt = $this->db->prepare('SELECT * FROM ventas WHERE sunat_external_id = ? LIMIT 1');
        $stmt->execute([$codigo . '_' . (int)$id]);
        return $stmt->fetch();
    }

    public function actualizarEstadoPorExternalId($tipo, $id, $estado, $mensaje) {
        $codigo = $tipo === 'facturas' ? '01' : '03';
        $stmt = $this->db->prepare('UPDATE ventas SET sunat_estado = ?, sunat_mensaje = ? WHERE sunat_external_id = ?');
        return $stmt->execute([$estado, $mensaje, $codigo . '_' . (int)$id]);
    }

    public function getSinVinculoFiscal(): array {
        return $this->db->query("SELECT v.id, v.fecha_emision, v.cliente_nombre, v.cliente_documento, v.tipo_comprobante, v.serie, v.total, v.sunat_estado, v.sunat_mensaje, u.usuario AS emisor
            FROM ventas v JOIN usuarios u ON u.id = v.usuario_id
            WHERE v.origen = 'EXTERNA' AND v.estado = 'PAGADA' AND v.sunat_external_id IS NULL
              AND v.sunat_estado IN ('ERROR', 'REQUIERE_REVISION')
            ORDER BY v.id DESC LIMIT 100")->fetchAll();
    }

    public function vincularExternalId(int $ventaId, string $tipo, int $id, string $estado): bool {
        $externalId = ($tipo === 'facturas' ? '01' : '03') . '_' . $id;
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM ventas WHERE sunat_external_id = ?');
        $stmt->execute([$externalId]);
        if ((int)$stmt->fetchColumn() > 0) return false;
        $stmt = $this->db->prepare("UPDATE ventas SET sunat_external_id = ?, sunat_estado = ?, sunat_mensaje = 'Documento conciliado con la API' WHERE id = ? AND origen = 'EXTERNA' AND estado = 'PAGADA' AND sunat_external_id IS NULL");
        $stmt->execute([$externalId, $estado, $ventaId]);
        return $stmt->rowCount() === 1;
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
