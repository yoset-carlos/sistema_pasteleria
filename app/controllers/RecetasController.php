<?php
// app/controllers/RecetasController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Receta.php';
require_once APP_PATH . '/models/Producto.php';
require_once APP_PATH . '/models/Insumo.php';
require_once APP_PATH . '/core/Csrf.php';

class RecetasController extends Controller {

    public function __construct() {
        Session::requireLogin();
        Auth::requireModuleAccess('inventario.acceso');
        http_response_code(404);
        exit('Módulo no disponible.');
    }

    public function editar($productoId) {
        $recetaModel = new Receta();
        $insumoModel = new Insumo();

        // Obtener producto (usamos método genérico query)
        if (!ctype_digit((string)$productoId)) {
            $this->redirect('productos');
        }
        $stmt = Database::getInstance()->prepare('SELECT * FROM productos WHERE id = ?');
        $stmt->execute([(int)$productoId]);
        $producto = $stmt->fetch();
        
        if (!$producto || $producto->control_stock !== 'RECETA') {
            $this->redirect('productos'); // O inventario
            return;
        }

        $ingredientes = $recetaModel->getByProducto($productoId);
        $todosInsumos = $insumoModel->getAll();

        $this->view('recetas/editar', [
            'producto' => $producto,
            'ingredientes' => $ingredientes,
            'insumos' => $todosInsumos
        ]);
    }

    public function agregar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token'] ?? '');
            $productoId = filter_var($_POST['producto_id'] ?? null, FILTER_VALIDATE_INT);
            $insumoId = filter_var($_POST['insumo_id'] ?? null, FILTER_VALIDATE_INT);
            $cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
            if (!$productoId || !$insumoId || !$cantidad || $cantidad <= 0) {
                $this->redirect('productos?error=datos_invalidos');
            }
            $producto = (new Producto())->getById((int)$productoId);
            $insumo = (new Insumo())->getById((int)$insumoId);
            if (!$producto || $producto->control_stock !== 'RECETA' || !$insumo) {
                $this->redirect('productos?error=datos_invalidos');
            }
            $recetaModel = new Receta();
            $recetaModel->addInsumo(
                $productoId,
                $insumoId,
                $cantidad
            );
            $this->redirect('recetas/editar/' . $productoId);
        }
    }

    public function eliminar($id, $productoId) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
        Csrf::verify($_POST['csrf_token'] ?? '');
        if (!ctype_digit((string)$id) || !ctype_digit((string)$productoId)) {
            $this->redirect('productos?error=datos_invalidos');
        }
        $recetaModel = new Receta();
        $recetaModel->removeInsumo((int)$id, (int)$productoId);
        $this->redirect('recetas/editar/' . (int)$productoId);
    }
}
