<?php
// app/controllers/ProductosController.php (Básico para listar y llegar a Recetas)

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Producto.php';
require_once APP_PATH . '/core/Csrf.php';

class ProductosController extends Controller {

    public function __construct() {
        Session::requireLogin();
        // Permitir ver a MOZO? No, user pidió solo POS. POS usa get_products que está en POS Controller?
        // Ah, PosController llama a ProductoModel. 
        // ProductosController es para gestión (CRUD). Mozo no debe gestionar.
        Auth::requireRole(['ADMIN', 'CAJERO']);
    }

    public function index() {
        $model = new Producto();
        $productos = $model->getAllActive(); 
        $this->view('productos/index', ['productos' => $productos]);
    }

    public function crear() {
        require_once APP_PATH . '/models/Categoria.php';
        $catModel = new Categoria();
        $categorias = $catModel->getAllActive();
        $this->view('productos/crear', ['categorias' => $categorias]);
    }

    public function guardar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validaciones básicas
            if (empty($_POST['nombre']) || empty($_POST['categoria_id']) || empty($_POST['precio_venta'])) {
                $this->redirect('productos/crear?error=campos_vacios');
                return;
            }

            $data = [
                'categoria_id' => $_POST['categoria_id'],
                'codigo' => $_POST['codigo'],
                'nombre' => $_POST['nombre'],
                'descripcion' => $_POST['descripcion'],
                'precio_venta' => str_replace(',', '.', $_POST['precio_venta']),
                'control_stock' => $_POST['control_stock'], // MANUAL, RECETA, NINGUNO
                'stock_minimo' => str_replace(',', '.', $_POST['stock_minimo']),
                'stock_actual' => ($_POST['control_stock'] === 'MANUAL') ? str_replace(',', '.', ($_POST['stock_inicial'] ?? 0)) : 0,
                'es_fraccionable' => isset($_POST['es_fraccionable']) ? 1 : 0,
                'fracciones_total' => $_POST['fracciones_total'] ?? 1,
                'precio_fraccion' => str_replace(',', '.', ($_POST['precio_fraccion'] ?? 0.00)), 
                'config_menu' => $_POST['config_menu'] ?? 'NINGUNO',
                'imagen' => null 
            ];

            // Manejo de Imagen (Básico)
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
                $filename = 'assets/img/prod_' . time() . '.' . $ext;
                $target = PUBLIC_PATH . '/' . $filename;
                if(move_uploaded_file($_FILES['imagen']['tmp_name'], $target)) {
                    $data['imagen'] = $filename;
                }
            }

            $model = new Producto();
            $newId = $model->create($data);

            if ($newId) {
                // El modelo ya maneja el registro del movimiento inicial si es MANUAL
            }
            
            $this->redirect('productos?success=creado');
        }
    }

    public function eliminar($id) {
        $model = new Producto();
        if ($model->delete($id)) {
            $this->redirect('productos?success=eliminado');
        } else {
            $this->redirect('productos?error=no_eliminado');
        }
    }

    public function editar($id) {
        $model = new Producto();
        $producto = $model->getById($id);
        
        if (!$producto) {
            $this->redirect('productos?error=no_encontrado');
            return;
        }

        require_once APP_PATH . '/models/Categoria.php';
        $catModel = new Categoria();
        $categorias = $catModel->getAllActive();

        $this->view('productos/editar', ['producto' => $producto, 'categorias' => $categorias]);
    }

    public function actualizar() {
        // Log de emergencia directo a archivo
        $logFile = 'C:/xampp/htdocs/sistema/debug_actualizar.txt';
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - ACTUALIZAR LLAMADO\n", FILE_APPEND);
        file_put_contents($logFile, "REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
        file_put_contents($logFile, "POST: " . print_r($_POST, true) . "\n", FILE_APPEND);
        
        error_log("=== ACTUALIZAR PRODUCTO INICIADO ===");
        error_log("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            error_log("POST recibido. Datos: " . print_r($_POST, true));
            
            try {
                // Verificar CSRF
                if (!isset($_POST['csrf_token'])) {
                    error_log("ERROR: No se recibió csrf_token");
                    $this->redirect('productos?error=csrf_missing');
                    return;
                }
                
                Csrf::verify($_POST['csrf_token']);
                error_log("CSRF verificado correctamente");
                
                $id = $_POST['id'];
                error_log("ID del producto a actualizar: " . $id);
                
                $model = new Producto();
                $productoAnterior = $model->getById($id);

                // IMPORTANTE: No actualizamos el stock directamente vía update().
                // Mantenemos el stock anterior en el array $data para que el update no lo cambie.
                // El cambio real se hará vía registrarMovimiento más abajo.
                $stockInput = str_replace(',', '.', ($_POST['stock_actual'] ?? 0));
                
                $data = [
                    'id' => $id,
                    'categoria_id' => $_POST['categoria_id'],
                    'codigo' => $_POST['codigo'],
                    'nombre' => $_POST['nombre'],
                    'descripcion' => $_POST['descripcion'],
                    'precio_venta' => str_replace(',', '.', $_POST['precio_venta']),
                    'control_stock' => $_POST['control_stock'],
                    'stock_minimo' => str_replace(',', '.', $_POST['stock_minimo']),
                    'stock_actual' => $productoAnterior->stock_actual, // MANTENER ANTERIOR
                    'es_fraccionable' => isset($_POST['es_fraccionable']) ? 1 : 0,
                    'fracciones_total' => $_POST['fracciones_total'] ?? 1,
                    'precio_fraccion' => str_replace(',', '.', ($_POST['precio_fraccion'] ?? 0.00)), 
                    'config_menu' => $_POST['config_menu'] ?? 'NINGUNO',
                    'imagen' => null
                ];
                
                error_log("Datos preparados para actualizar: " . print_r($data, true));

                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    error_log("Procesando imagen subida");
                    $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
                    $filename = 'assets/img/prod_' . time() . '.' . $ext;
                    $target = PUBLIC_PATH . '/' . $filename;
                    if(move_uploaded_file($_FILES['imagen']['tmp_name'], $target)) {
                        $data['imagen'] = $filename;
                        error_log("Imagen guardada: " . $filename);
                    }
                }

                // $model y $productoAnterior ya definidos arriba
                
                $stockAnterior = (float)$productoAnterior->stock_actual;
                $stockNuevo = (float)$stockInput; // Usar el input capturado
                $motivo = !empty($_POST['motivo_ajuste']) ? $_POST['motivo_ajuste'] : 'ACTUALIZACION_PRODUCTO';

                error_log("Intentando actualizar producto...");
                $updateResult = $model->update($data);
                error_log("Resultado de update: " . ($updateResult ? 'TRUE' : 'FALSE'));
                
                if($updateResult) {
                    error_log("Actualización exitosa");
                    
                    // Si el stock cambió manualmente, registrar en Kardex
                    if ($data['control_stock'] === 'MANUAL' && $stockAnterior != $stockNuevo) {
                        error_log("Registrando movimiento en Kardex");
                        $diferencia = abs($stockNuevo - $stockAnterior);
                        $tipoMov = ($stockNuevo > $stockAnterior) ? 'ENTRADA' : 'SALIDA';
                        
                        $model->registrarMovimiento(
                            $id,
                            $diferencia,
                            $tipoMov,
                            strtoupper($motivo),
                            Session::get('user_id'),
                            null,
                            $motivo
                        );
                        error_log("Movimiento registrado en Kardex");
                    }
                    
                    error_log("Redirigiendo a productos con success");
                    $this->redirect('productos?success=actualizado');
                } else {
                    error_log("ERROR: update() retornó FALSE");
                    $this->redirect('productos/editar/' . $id . '?error=fallo_actualizacion');
                }
            } catch (Exception $e) {
                error_log("EXCEPCIÓN en actualizar: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
                $this->redirect('productos/editar/' . $id . '?error=' . urlencode($e->getMessage()));
            }
        } else {
            error_log("No es POST request");
        }
        error_log("=== ACTUALIZAR PRODUCTO FINALIZADO ===");
    }
}
