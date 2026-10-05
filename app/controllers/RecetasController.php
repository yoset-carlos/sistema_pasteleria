<?php
// app/controllers/RecetasController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Receta.php';
require_once APP_PATH . '/models/Producto.php';
require_once APP_PATH . '/models/Insumo.php';

class RecetasController extends Controller {

    public function __construct() {
        Session::requireLogin();
    }

    public function editar($productoId) {
        $recetaModel = new Receta();
        $prodModel = new Producto(); // Necesitamos instanciar modelo genérico para getById
        $insumoModel = new Insumo();

        // Obtener producto (usamos método genérico query)
        $producto = Database::getInstance()->query("SELECT * FROM productos WHERE id = $productoId")->fetch();
        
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
            $recetaModel = new Receta();
            $recetaModel->addInsumo(
                $_POST['producto_id'],
                $_POST['insumo_id'],
                $_POST['cantidad']
            );
            $this->redirect('recetas/editar/' . $_POST['producto_id']);
        }
    }

    public function eliminar($id, $productoId) {
        $recetaModel = new Receta();
        $recetaModel->removeInsumo($id);
        $this->redirect('recetas/editar/' . $productoId);
    }
}
