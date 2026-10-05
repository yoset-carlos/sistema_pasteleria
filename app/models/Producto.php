<?php
// app/models/Producto.php

class Producto extends Model {
    
    public function getAllActive() {
        $sql = "SELECT p.*, c.nombre as categoria_nombre 
                FROM productos p 
                JOIN categorias c ON p.categoria_id = c.id 
                WHERE p.estado = 1 
                ORDER BY p.nombre ASC";
        return $this->db->query($sql)->fetchAll();
    }
    
    // Solo productos que manejan stock numérico
    public function getStockManual() {
        $sql = "SELECT p.*, c.nombre as categoria_nombre 
                FROM productos p 
                JOIN categorias c ON p.categoria_id = c.id 
                WHERE p.control_stock = 'MANUAL' AND p.estado = 1 
                ORDER BY p.nombre ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getStock($id) {
        $stmt = $this->db->prepare("SELECT stock_actual FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn(); 
    }

    public function updateStock($id, $cantidad, $tipo = 'ENTRADA') {
        $operador = ($tipo === 'ENTRADA') ? '+' : '-';
        $stmt = $this->db->prepare("UPDATE productos SET stock_actual = stock_actual $operador ? WHERE id = ?");
        $stmt->execute([$cantidad, $id]);
    }

    public function updatePrice($id, $precio) {
        $stmt = $this->db->prepare("UPDATE productos SET precio_venta = ? WHERE id = ?");
        $stmt->execute([$precio, $id]);
    }

    public function registrarMovimiento($productoId, $cantidad, $tipo, $concepto, $usuarioId, $referenciaId = null, $motivo = null) {
        try {
            // 1. Obtener stock anterior para el Kardex
            $stockAnterior = $this->getStock($productoId);

            // 2. Actualizar Producto de forma ATÓMICA
            $this->updateStock($productoId, $cantidad, $tipo);

            // 3. Obtener el nuevo stock resultante para el Kardex
            $stockNuevo = $this->getStock($productoId);

            // 4. Insertar Kardex
            $sql = "INSERT INTO kardex_productos (producto_id, tipo_movimiento, concepto, cantidad, stock_anterior, stock_nuevo, referencia_id, motivo, usuario_id, fecha) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$productoId, $tipo, $concepto, $cantidad, $stockAnterior, $stockNuevo, $referenciaId, $motivo, $usuarioId]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error en registrarMovimiento: " . $e->getMessage());
            return false;
        }
    }

    public function getKardex($productoId) {
        $sql = "SELECT k.*, u.usuario 
                FROM kardex_productos k 
                JOIN usuarios u ON k.usuario_id = u.id 
                WHERE k.producto_id = ? 
                ORDER BY k.fecha DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$productoId]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $sql = "INSERT INTO productos (categoria_id, codigo, nombre, descripcion, precio_venta, imagen, control_stock, stock_minimo, stock_actual, es_fraccionable, fracciones_total, precio_fraccion, config_menu, estado) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['categoria_id'],
            $data['codigo'] ?? null,
            $data['nombre'],
            $data['descripcion'] ?? null,
            $data['precio_venta'],
            $data['imagen'] ?? null,
            $data['control_stock'],
            $data['stock_minimo'] ?? 5.00,
            ($data['control_stock'] === 'MANUAL') ? 0 : ($data['stock_actual'] ?? 0.00), // Si es manual, insertamos 0 y dejamos que el kardex lo actualice
            $data['es_fraccionable'] ?? 0,
            $data['fracciones_total'] ?? 1,
            $data['precio_fraccion'] ?? 0.00,
            $data['config_menu'] ?? 'NINGUNO'
        ]);
        $id = $this->db->lastInsertId();

        // Registrar Kardex Inicial si corresponde
        if ($data['control_stock'] === 'MANUAL' && $data['stock_actual'] > 0) {
            $this->registrarMovimiento($id, $data['stock_actual'], 'ENTRADA', 'INVENTARIO_INICIAL', Session::get('user_id') ?? 1);
        }

        return $id;
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT p.*, c.tipo_negocio 
                                    FROM productos p 
                                    JOIN categorias c ON p.categoria_id = c.id 
                                    WHERE p.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function update($data) {
        try {
            $sql = "UPDATE productos SET 
                    categoria_id = ?, 
                    codigo = ?, 
                    nombre = ?, 
                    descripcion = ?, 
                    precio_venta = ?, 
                    control_stock = ?, 
                    stock_minimo = ?,
                    stock_actual = ?,
                    es_fraccionable = ?,
                    fracciones_total = ?,
                    precio_fraccion = ?,
                    config_menu = ?
                    WHERE id = ?";
            
            $params = [
                $data['categoria_id'],
                $data['codigo'] ?? null,
                $data['nombre'],
                $data['descripcion'] ?? null,
                $data['precio_venta'],
                $data['control_stock'],
                $data['stock_minimo'] ?? 5,
                $data['stock_actual'] ?? 0,
                $data['es_fraccionable'] ?? 0,
                $data['fracciones_total'] ?? 1,
                $data['precio_fraccion'] ?? 0.00,
                $data['config_menu'] ?? 'NINGUNO',
                $data['id']
            ];

            // Si hay imagen nueva, actualizarla aparte o incluirla en query
            if (!empty($data['imagen'])) {
                $sql = str_replace("WHERE id = ?", ", imagen = ? WHERE id = ?", $sql);
                // Re-slice params to insert image before ID
                $params = array_merge(array_slice($params, 0, -1), [$data['imagen'], $data['id']]);
            }

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute($params);
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                error_log("Error SQL actualizando producto ID {$data['id']}: " . print_r($errorInfo, true));
                throw new Exception("Error en base de datos: " . $errorInfo[2]);
            }
            
            return $result;
        } catch (Exception $e) {
            error_log("Excepción en Producto::update: " . $e->getMessage());
            throw $e;
        }
    }

    public function delete($id) {
        $stmt = $this->db->prepare("UPDATE productos SET estado = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }
}