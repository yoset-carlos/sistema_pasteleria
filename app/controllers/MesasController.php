<?php
// app/controllers/MesasController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Mesa.php';
require_once APP_PATH . '/core/Csrf.php';

class MesasController extends Controller {

    public function __construct() {
        Session::requireLogin();
    }

    public function index() {
        $mesaModel = new Mesa();
        $mesas = $mesaModel->getAll();
        $this->view('mesas/index', ['mesas' => $mesas]);
    }

    public function crear() {
        Auth::requireRole(['ADMIN', 'CAJERO']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            $nombre = trim($_POST['nombre']);
            
            if(!empty($nombre)) {
                $model = new Mesa();
                $model->create($nombre);
            }
            $this->redirect('mesas');
        } else {
            $this->view('mesas/crear');
        }
    }

    public function detalle($id) {
        $mesaModel = new Mesa();
        $mesa = $mesaModel->getById($id);
        $pedido = $mesaModel->getPedidoActivo($id);
        
        $items = [];
        if ($pedido) {
            // Solo traer items NO pagados para cobrar
            $sql = "SELECT pd.*, p.nombre as producto_nombre 
                    FROM pedido_detalles pd 
                    JOIN productos p ON pd.producto_id = p.id 
                    WHERE pd.pedido_id = ? AND pd.pagado = 0";
            $stmt = Database::getInstance()->prepare($sql);
            $stmt->execute([$pedido->id]);
            $items = $stmt->fetchAll();
        }

        $this->json([
            'mesa' => $mesa,
            'pedido' => $pedido,
            'items' => $items
        ]);
    }
    public function eliminar($id) {
        Auth::requireRole(['ADMIN', 'CAJERO']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
        Csrf::verify($_POST['csrf_token'] ?? '');
        $model = new Mesa();
        if ($model->desactivar($id)) {
            $this->redirect('mesas?success=eliminado');
        } else {
            $this->redirect('mesas?error=ocupada');
        }
    }

    // Nuevo método para eliminar item y enviar a papelera
    public function eliminar_item($id) {
        Auth::requireRole(['ADMIN', 'CAJERO']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token'] ?? '');
            $motivo = $_POST['motivo'] ?? 'Cancelado por usuario';
            
            try {
                $db = Database::getInstance();
                
                // 1. Obtener datos del item antes de borrar
                $sql = "SELECT pd.*, p.nombre as producto_nombre, m.nombre as mesa_nombre 
                        FROM pedido_detalles pd
                        JOIN productos p ON pd.producto_id = p.id
                        JOIN pedidos_temporales pt ON pd.pedido_id = pt.id
                        JOIN mesas m ON pt.mesa_id = m.id
                        WHERE pd.id = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$id]);
                $item = $stmt->fetch();
                
                if ($item) {
                    // 2. Insertar en Papelera using raw SQL for speed or create a Model. Raw SQL here is fine.
                    $sqlInsert = "INSERT INTO papelera_comandas (producto, cantidad, precio, mesa, usuario, motivo) 
                                  VALUES (?, ?, ?, ?, ?, ?)";
                    $stmtInsert = $db->prepare($sqlInsert);
                    $stmtInsert->execute([
                        $item->producto_nombre,
                        $item->cantidad,
                        $item->precio_unitario,
                        $item->mesa_nombre,
                        Session::get('user_name'), // Asumimos Session User Name available
                        $motivo
                    ]);
                    
                    // 3. Eliminar físicamente
                    $db->prepare("DELETE FROM pedido_detalles WHERE id = ?")->execute([$id]);
                    
                    $this->json(['success' => true]);
                } else {
                    $this->json(['success' => false, 'error' => 'Item no encontrado']);
                }
            } catch (Exception $e) {
                error_log('Error al eliminar item de mesa: ' . $e->getMessage());
                $this->json(['success' => false, 'error' => 'No se pudo eliminar el item.']);
            }
        }
    }
}
