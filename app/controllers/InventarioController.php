<?php
// app/controllers/InventarioController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Producto.php';
require_once APP_PATH . '/core/Audit.php';
require_once APP_PATH . '/core/Csrf.php';

class InventarioController extends Controller {

    public function __construct() {
        Session::requireLogin();
        Auth::requireRole(['ADMIN', 'CAJERO']); // Permitir que el cajero gestione stock/ajustes
    }

    public function index() {
        $prodModel = new Producto();
        // Obtener todos los productos para gestionar inventario/fraccionamiento
        $productos = $prodModel->getAllActive();
        
        $this->view('inventario/index', ['productos' => $productos]);
    }

    public function editar($id) {
        $prodModel = new Producto();
        // Reutilizamos getStock pero necesitamos info completa.
        // Mejor agregar un getById en modelo o usar query directa aquí simple
        $stmt = Database::getInstance()->prepare("SELECT * FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        $producto = $stmt->fetch();

        if(!$producto) {
            $this->redirect('inventario');
            return;
        }

        $this->view('inventario/ajuste', ['producto' => $producto]);
    }

    public function ajuste() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            
            $id = $_POST['producto_id'];
            $cantidad = floatval($_POST['cantidad']);
            $tipo = $_POST['tipo']; // 'ENTRADA' o 'SALIDA'
            $motivo = $_POST['motivo'] ?? '';

            if ($cantidad <= 0) {
                $this->redirect('inventario?error=cantidad_invalida');
                return;
            }

            $prodModel = new Producto();
            
            // Usar el motivo específico como concepto si se proporciona, de lo contrario usar genérico
            $concepto = !empty($motivo) ? strtoupper($motivo) : (($tipo === 'ENTRADA') ? 'PRODUCCION' : 'AJUSTE');

            // Usar nueva función que maneja Kardex
            $success = $prodModel->registrarMovimiento(
                $id, 
                $cantidad, 
                $tipo, 
                $concepto, 
                Session::get('user_id'), 
                null, // Referencia ID opcional
                $motivo
            );

            if (!$success) {
                $this->redirect('inventario?error=error_db');
                return;
            }

            // Auditoría (Aún útil para log general)
            Audit::log('AJUSTE_STOCK', 'productos', $id, "$tipo: $cantidad" . (!empty($motivo) ? ". Motivo: $motivo" : ""));

            $this->redirect('inventario?success=ajuste_realizado');
        }
    }

    public function kardex($id) {
        $prodModel = new Producto();
        
        // Obtener info producto
        $stmt = Database::getInstance()->prepare("SELECT * FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        $producto = $stmt->fetch();

        if(!$producto) {
            $this->redirect('inventario');
            return;
        }

        // Obtener historial
        $historial = $prodModel->getKardex($id);

        $this->view('inventario/kardex', [
            'producto' => $producto, 
            'historial' => $historial
        ]);
    }

    public function fraccionar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);

            $id_origen = $_POST['producto_origen_id'];
            $id_destino = $_POST['producto_destino_id'];
            $cantidad_resultado = floatval($_POST['cantidad_fracciones']);
            $precio_nuevo = floatval($_POST['precio_fraccion']);

            if ($id_origen == $id_destino) {
                $this->redirect('inventario?error=producto_igual');
                return;
            }

            if ($cantidad_resultado <= 0) {
                $this->redirect('inventario?error=cantidad_invalida');
                return;
            }

            $prodModel = new Producto();
            $db = Database::getInstance();

            try {
                $db->beginTransaction();

                // 1. Descontar 1 unidad del producto origen (La Torta)
                $prodModel->registrarMovimiento(
                    $id_origen,
                    1,
                    'SALIDA',
                    'AJUSTE', // Usamos AJUSTE o PRODUCCION
                    Session::get('user_id'),
                    null
                );

                // 2. Aumentar X unidades al producto destino (Las Porciones)
                $prodModel->registrarMovimiento(
                    $id_destino,
                    $cantidad_resultado,
                    'ENTRADA',
                    'PRODUCCION',
                    Session::get('user_id'),
                    null
                );

                // 3. Actualizar el precio del producto destino si se especificó
                if ($precio_nuevo > 0) {
                    $prodModel->updatePrice($id_destino, $precio_nuevo);
                }

                $db->commit();
                $this->redirect('inventario?success=fraccionamiento_ok');

            } catch (Exception $e) {
                $db->rollBack();
                $this->redirect('inventario?error=error_db');
            }
        }
    }
}
