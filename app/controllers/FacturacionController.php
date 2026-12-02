<?php

// Mantiene disponibles las rutas anteriores de ReportesController mientras
// Facturación adquiere una entrada propia en la navegación.
require_once APP_PATH . '/controllers/ReportesController.php';
require_once APP_PATH . '/models/Venta.php';
require_once APP_PATH . '/models/Producto.php';
require_once APP_PATH . '/Services/FacturacionService.php';
require_once APP_PATH . '/core/Audit.php';

class FacturacionController extends Controller
{
    public function __construct()
    {
        Session::requireLogin();
        if (!Auth::hasPermission('facturacion.emitir_externa') && !Auth::hasPermission('facturacion.anular')) {
            http_response_code(403);
            exit('No tienes acceso a Facturación.');
        }
    }

    public function index()
    {
        (new ReportesController(true))->sunat();
    }

    public function anular_sunat($tipo, $id)
    {
        Auth::requirePermission('facturacion.anular');
        (new ReportesController(true))->anular_sunat($tipo, $id);
    }

    public function reenviar_sunat($tipo, $id)
    {
        Auth::requireRole('ADMIN');
        (new ReportesController())->reenviar_sunat($tipo, $id);
    }

    public function sunat_proxy($tipo, $id, $archivo)
    {
        (new ReportesController(true))->sunat_proxy($tipo, $id, $archivo);
    }

    public function actualizar_estado($tipo, $id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); $this->json(['success' => false, 'message' => 'Método no permitido.']); }
        $payload = json_decode(file_get_contents('php://input'), true);
        $token = is_array($payload) ? ($payload['csrf_token'] ?? '') : '';
        if (!is_string($token) || !hash_equals(Csrf::getToken(), $token)) {
            http_response_code(419);
            $this->json(['success' => false, 'message' => 'La sesión expiró. Recarga la página.']);
        }
        if (!in_array($tipo, ['boletas', 'facturas'], true) || !ctype_digit((string)$id) || (int)$id < 1) {
            http_response_code(400);
            $this->json(['success' => false, 'message' => 'Comprobante inválido.']);
        }
        require_once APP_PATH . '/core/SunatService.php';
        $respuesta = (new SunatService())->consultarEstado($tipo, (int)$id);
        if (empty($respuesta['success'])) {
            http_response_code(502);
            $this->json(['success' => false, 'message' => 'No se pudo consultar el estado del comprobante.']);
        }
        $documento = $respuesta['data'] ?? [];
        if (isset($documento['datos']) && is_array($documento['datos'])) $documento = $documento['datos'];
        if (!is_array($documento)) {
            http_response_code(502);
            $this->json(['success' => false, 'message' => 'La API devolvió un documento inválido.']);
        }
        $estado = strtoupper((string)($documento['sunat']['estado'] ?? $documento['sunat_status'] ?? $documento['estado_sunat'] ?? ''));
        $permitidos = ['PENDIENTE', 'ENVIADO', 'EN_COLA', 'PROCESANDO', 'ACEPTADO', 'RECHAZADO', 'ERROR', 'ANULADO', 'ANULACION_EN_PROCESO'];
        if (!in_array($estado, $permitidos, true)) {
            http_response_code(502);
            $this->json(['success' => false, 'message' => 'La API no devolvió un estado reconocido.']);
        }
        $ventaModel = new Venta();
        $ventaLocal = $ventaModel->getByExternalId($tipo, (int)$id);
        if ($ventaLocal) {
            if (strtoupper((string)$ventaLocal->sunat_estado) === 'ANULACION_EN_PROCESO' && $estado === 'ACEPTADO') {
                $this->json(['success' => true, 'message' => 'SUNAT aún muestra el comprobante aceptado. La solicitud de anulación sigue pendiente; la venta y la caja no se modificaron.']);
            }
            $ventaModel->actualizarEstadoPorExternalId($tipo, (int)$id, $estado, 'Estado consultado en SUNAT: ' . $estado . '.');
            Audit::log('SINCRONIZAR_CPE', 'ventas', (int)$ventaLocal->id, 'Estado fiscal: ' . $estado);
        }
        $this->json(['success' => true, 'message' => $ventaLocal
            ? 'Estado local actualizado a ' . $estado . '. La venta y la caja no se modificaron.'
            : 'Estado SUNAT: ' . $estado . '. No hay una venta local vinculada.']);
    }

    public function pendientes()
    {
        Auth::requireRole('ADMIN');
        $this->view('facturacion/pendientes', ['ventas' => (new Venta())->getSinVinculoFiscal()]);
    }

    public function conciliar()
    {
        Auth::requireRole('ADMIN');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
        Csrf::verify($_POST['csrf_token'] ?? '');
        $ventaId = filter_var($_POST['venta_id'] ?? null, FILTER_VALIDATE_INT);
        $documentoId = filter_var($_POST['documento_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$ventaId || !$documentoId || $ventaId < 1 || $documentoId < 1) $this->redirect('facturacion/pendientes?error=datos');
        $ventaModel = new Venta();
        $venta = $ventaModel->getById($ventaId);
        if (!$venta || $venta->origen !== 'EXTERNA' || $venta->estado !== 'PAGADA'
            || $venta->sunat_external_id !== null
            || !in_array($venta->sunat_estado, ['ERROR', 'REQUIERE_REVISION'], true)) {
            $this->redirect('facturacion/pendientes?error=datos');
        }
        $tipo = $venta->tipo_comprobante === 'FACTURA' ? 'facturas' : 'boletas';
        require_once APP_PATH . '/core/SunatService.php';
        $respuesta = (new SunatService())->consultarEstado($tipo, $documentoId);
        if (empty($respuesta['success'])) $this->redirect('facturacion/pendientes?error=api');
        $documento = $respuesta['data'] ?? [];
        if (isset($documento['datos']) && is_array($documento['datos'])) $documento = $documento['datos'];
        if (!is_array($documento) || !(new FacturacionService())->coincideConVenta($documento, $venta, $ventaModel->getDetalles($ventaId))) {
            $this->redirect('facturacion/pendientes?error=no_coincide');
        }
        $estado = strtoupper((string)($documento['sunat']['estado'] ?? $documento['sunat_status'] ?? $documento['estado_sunat'] ?? 'PENDIENTE'));
        if (!in_array($estado, ['PENDIENTE', 'ENVIADO', 'EN_COLA', 'PROCESANDO', 'ACEPTADO', 'RECHAZADO', 'ANULADO', 'ANULACION_EN_PROCESO'], true)) {
            $this->redirect('facturacion/pendientes?error=api');
        }
        if (!$ventaModel->vincularExternalId($ventaId, $tipo, $documentoId, $estado)) {
            $this->redirect('facturacion/pendientes?error=duplicado');
        }
        Audit::log('CONCILIAR_CPE', 'ventas', $ventaId, 'Documento externo ' . $documentoId . ' vinculado');
        $this->redirect('facturacion/pendientes?success=conciliado');
    }

    public function descartar_fallida()
    {
        Auth::requireRole('ADMIN');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
        Csrf::verify($_POST['csrf_token'] ?? '');
        if (($_POST['verificado_en_api'] ?? '') !== '1') $this->redirect('facturacion/pendientes?error=confirmacion');
        $ventaId = filter_var($_POST['venta_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$ventaId || $ventaId < 1) $this->redirect('facturacion/pendientes?error=datos');
        $ventaModel = new Venta();
        $db = Database::getInstance();
        try {
            $db->beginTransaction();
            $stmt = $db->prepare('SELECT * FROM ventas WHERE id = ? FOR UPDATE');
            $stmt->execute([$ventaId]);
            $venta = $stmt->fetch();
            if (!$venta || $venta->origen !== 'EXTERNA' || $venta->estado !== 'PAGADA'
                || $venta->sunat_external_id !== null || $venta->sunat_estado !== 'ERROR') {
                throw new RuntimeException('La venta ya cambió.');
            }
            $resultado = $ventaModel->anular($ventaId, (int)Session::get('user_id'), false);
            if (empty($resultado['success'])) throw new RuntimeException('No se pudo descartar la venta.');
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('No se pudo descartar emisión fallida ' . $ventaId . ': ' . $e->getMessage());
            $this->redirect('facturacion/pendientes?error=datos');
        }
        Audit::log('DESCARTAR_EMISION_FALLIDA', 'ventas', $ventaId, 'Venta sin comprobante externo descartada y stock revertido');
        $this->redirect('facturacion/pendientes?success=descartado');
    }

    public function emitir()
    {
        Auth::requirePermission('facturacion.emitir_externa');
        $productos = (new Producto())->getAllActive();
        $seriesIniciales = ['BOLETA' => 'BP01', 'FACTURA' => 'FP01'];
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['facturacion_form_nonce'] = bin2hex(random_bytes(16));
            $this->view('facturacion/emitir', ['productos' => $productos, 'error' => null, 'seriesIniciales' => $seriesIniciales]);
            return;
        }

        $token = $_POST['csrf_token'] ?? '';
        $nonce = $_POST['form_nonce'] ?? '';
        if (!is_string($token) || !hash_equals(Csrf::getToken(), $token)
            || !is_string($nonce) || !hash_equals($_SESSION['facturacion_form_nonce'] ?? '', $nonce)) {
            http_response_code(419);
            exit('La sesión del formulario expiró. Recarga la página.');
        }
        unset($_SESSION['facturacion_form_nonce']);

        $ventaRegistradaId = null;
        try {
            $tipo = $_POST['tipo_comprobante'] ?? '';
            $serie = is_string($_POST['serie'] ?? null) ? strtoupper(trim($_POST['serie'])) : '';
            $documento = trim((string)($_POST['cliente_documento'] ?? ''));
            $cliente = trim((string)($_POST['cliente_nombre'] ?? ''));
            if (!is_string($_POST['cliente_direccion'] ?? '')) {
                throw new InvalidArgumentException('La dirección del cliente no es válida.');
            }
            $direccion = trim($_POST['cliente_direccion'] ?? '');
            if (mb_strlen($direccion) > 255) {
                throw new InvalidArgumentException('La dirección del cliente no puede superar los 255 caracteres.');
            }
            $metodo = $_POST['metodo_pago'] ?? '';
            if (!in_array($tipo, ['BOLETA', 'FACTURA'], true)
                || !in_array($metodo, ['EFECTIVO', 'TARJETA', 'YAPE', 'PLIN', 'TRANSFERENCIA'], true)) {
                throw new InvalidArgumentException('Elige un tipo de comprobante y un medio de cobro válidos.');
            }
            $prefijoSerie = $tipo === 'FACTURA' ? 'F' : 'B';
            if (!preg_match('/^' . $prefijoSerie . '[A-Z0-9]{3}$/', $serie)) {
                throw new InvalidArgumentException('Revisa la serie. Debe tener cuatro caracteres y empezar con ' . $prefijoSerie . '.');
            }
            if (($tipo === 'FACTURA' && !preg_match('/^\d{11}$/', $documento))
                || ($tipo === 'BOLETA' && !preg_match('/^\d{8}$/', $documento))
                || $cliente === '' || mb_strlen($cliente) > 100) {
                throw new InvalidArgumentException('Revisa el nombre y el documento del cliente (DNI de 8 dígitos o RUC de 11).');
            }

            $ids = $_POST['producto_id'] ?? [];
            $cantidades = $_POST['cantidad'] ?? [];
            if (!is_array($ids) || !is_array($cantidades) || count($ids) !== count($cantidades) || count($ids) < 1 || count($ids) > 20) {
                throw new InvalidArgumentException('Agrega entre 1 y 20 productos.');
            }
            $catalogo = [];
            foreach ($productos as $producto) $catalogo[(int)$producto->id] = $producto;
            $itemsPorId = [];
            foreach ($ids as $indice => $id) {
                $id = filter_var($id, FILTER_VALIDATE_INT);
                $cantidad = filter_var($cantidades[$indice], FILTER_VALIDATE_INT);
                if (!$id || !$cantidad || $cantidad < 1 || $cantidad > 999 || !isset($catalogo[$id])) {
                    throw new InvalidArgumentException('Revisa los productos y sus cantidades.');
                }
                $itemsPorId[$id] = ($itemsPorId[$id] ?? 0) + $cantidad;
            }
            $items = [];
            $totalCentimos = 0;
            foreach ($itemsPorId as $id => $cantidad) {
                $producto = $catalogo[$id];
                if ($producto->control_stock === 'MANUAL' && (float)$producto->stock_actual < $cantidad) {
                    throw new InvalidArgumentException('Stock insuficiente para ' . $producto->nombre . '.');
                }
                $precio = (float)$producto->precio_venta;
                if ($precio <= 0) throw new InvalidArgumentException('El producto ' . $producto->nombre . ' no tiene un precio válido.');
                $totalCentimos += (int)round($precio * 100) * $cantidad;
                $items[] = ['id' => $id, 'cantidad' => $cantidad, 'precio' => $precio];
            }
            $totales = FacturacionService::desglosarIgvIncluido($totalCentimos);
            $venta = new Venta();
            $resultado = $venta->registrar([
                'caja_sesion_id' => null, 'origen' => 'EXTERNA',
                'usuario_id' => (int)Session::get('user_id'),
                'cliente_nombre' => $cliente, 'cliente_documento' => $documento,
                'tipo_comprobante' => $tipo, 'serie' => $serie,
                'subtotal' => $totales['subtotal'], 'igv' => $totales['igv'], 'total' => $totales['total'],
                'items' => $items, 'metodo_pago' => $metodo,
                'referencia_pago' => trim((string)($_POST['referencia_pago'] ?? '')),
            ]);
            if (empty($resultado['success'])) {
                $_SESSION['facturacion_form_nonce'] = bin2hex(random_bytes(16));
                $this->view('facturacion/emitir', ['productos' => $productos, 'error' => $resultado['error'] ?? 'No se pudo guardar la venta. Contacta al administrador.', 'seriesIniciales' => $seriesIniciales]);
                return;
            }
            $ventaRegistradaId = (int)$resultado['venta_id'];
            (new FacturacionService())->emitirComprobanteSunat($resultado, [
                'tipo_comprobante' => $tipo, 'serie' => $serie,
                'cliente' => $cliente, 'cliente_documento' => $documento,
                'cliente_direccion' => $direccion,
            ], $venta);
            Audit::log('EMISION_EXTERNA', 'ventas', (int)$resultado['venta_id'], 'Comprobante ' . $tipo . ' fuera de caja; estado SUNAT: ' . ($resultado['sunat']['estado'] ?? 'SIN_RESPUESTA'));
            $_SESSION['facturacion_abrir_comprobante'] = (int)$resultado['venta_id'];
            $this->redirect('facturacion/resultado/' . (int)$resultado['venta_id']);
        } catch (Throwable $e) {
            error_log('Emisión fuera de caja: ' . $e->getMessage());
            if ($ventaRegistradaId !== null) {
                $_SESSION['facturacion_abrir_comprobante'] = $ventaRegistradaId;
                $this->redirect('facturacion/resultado/' . $ventaRegistradaId);
            }
            $_SESSION['facturacion_form_nonce'] = bin2hex(random_bytes(16));
            $this->view('facturacion/emitir', ['productos' => $productos, 'error' => $e instanceof InvalidArgumentException ? $e->getMessage() : 'No se pudo registrar la operación. Revisa los datos y vuelve a intentarlo.', 'seriesIniciales' => $seriesIniciales]);
        }
    }

    public function resultado($id)
    {
        Auth::requirePermission('facturacion.emitir_externa');
        if (!ctype_digit((string)$id)) { http_response_code(404); exit('Operación no encontrada.'); }
        $venta = (new Venta())->getById((int)$id);
        if (!$venta || ($venta->origen ?? '') !== 'EXTERNA') { http_response_code(404); exit('Operación no encontrada.'); }
        $abrirComprobante = (int)($_SESSION['facturacion_abrir_comprobante'] ?? 0) === (int)$id;
        if ($abrirComprobante) unset($_SESSION['facturacion_abrir_comprobante']);
        $pdfUrl = null;
        if (preg_match('/^(01|03)_([1-9][0-9]*)$/', (string)($venta->sunat_external_id ?? ''), $coincidencia)) {
            $tipoApi = $coincidencia[1] === '01' ? 'facturas' : 'boletas';
            $pdfUrl = BASE_URL . '/facturacion/sunat_proxy/' . $tipoApi . '/' . $coincidencia[2] . '/pdf?format=80mm';
        }
        $this->view('facturacion/resultado', ['venta' => $venta, 'pdfUrl' => $pdfUrl, 'abrirComprobante' => $abrirComprobante && $pdfUrl !== null]);
    }
}
