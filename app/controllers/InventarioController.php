<?php
// app/controllers/InventarioController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Producto.php';
require_once APP_PATH . '/core/Audit.php';
require_once APP_PATH . '/core/Csrf.php';

class InventarioController extends Controller {

    public function __construct() {
        Session::requireLogin();
        Auth::requireModuleAccess('inventario.acceso');
    }

    public function index() {
        $prodModel = new Producto();
        // Obtener todos los productos para gestionar inventario
        $productos = $prodModel->getAllActive();
        usort($productos, function ($a, $b) {
            $prioridad = function ($producto) {
                if ($producto->control_stock !== 'MANUAL') return 2;
                return (float)$producto->stock_actual <= (float)$producto->stock_minimo ? 0 : 1;
            };
            return ($prioridad($a) <=> $prioridad($b)) ?: strcasecmp($a->nombre, $b->nombre);
        });
        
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

}
