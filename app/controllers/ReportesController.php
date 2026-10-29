<?php
// app/controllers/ReportesController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Reporte.php';
require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/core/Audit.php';

class ReportesController extends Controller {

    public function __construct(bool $soloFacturacion = false) {
        Session::requireLogin();
        if (!$soloFacturacion) Auth::requireRole(['ADMIN', 'CAJERO']);
    }

    public function index() {
        Auth::requireModuleAccess('reportes.acceso');
        // Ajuste: El día cambia a las 11:00 PM (1h de offset)
        $ahoraConOffset = strtotime('+1 hour');
        $fechaInicio = $_GET['desde'] ?? date('Y-m-d', strtotime('-7 days', $ahoraConOffset));
        $fechaFin = $_GET['hasta'] ?? date('Y-m-d', $ahoraConOffset);
        $cajaId = !empty($_GET['caja_id']) ? (int)$_GET['caja_id'] : null;
        $tipoNegocio = !empty($_GET['tipo_negocio']) ? $_GET['tipo_negocio'] : null;
        $categoriaId = !empty($_GET['categoria_id']) ? (int)$_GET['categoria_id'] : null;
        $productoId = !empty($_GET['producto_id']) ? (int)$_GET['producto_id'] : null;
        $tipoMovimiento = !empty($_GET['tipo_movimiento']) ? $_GET['tipo_movimiento'] : null;
        
        $model = new Reporte();
        
        // Datos para Gráficos
        $ventasPorDia = $model->getVentasPorDia($fechaInicio, $fechaFin, $cajaId);
        $topProductos = $model->getTopProductos($fechaInicio, $fechaFin, $cajaId);
        
        // Datos para Tabla Detallada
        $detalleVentas = $model->getDetalleVentas($fechaInicio, $fechaFin, $cajaId);
        $resumenOrigen = $model->getResumenVentasPorOrigen($fechaInicio, $fechaFin, $cajaId);

        $productosVendidos = $model->getProductosVendidos($fechaInicio, $fechaFin, $cajaId);
        // Nuevo: Datos con Detalle para Ranking Restaurante
        $productosVendidosDetalle = $model->getProductosVendidosConDetalle($fechaInicio, $fechaFin, $cajaId);

        $detalleItems = $model->getDetalleCompletoVentas($fechaInicio, $fechaFin, $cajaId);

        // KARDEX UNIFICADO: Todos los movimientos de inventario
        $movimientosInventario = $model->getMovimientosInventario(
            $fechaInicio, $fechaFin, $cajaId, $tipoNegocio, $categoriaId, $productoId, $tipoMovimiento
        );

        // Lista de cajas para filtro
        require_once APP_PATH . '/models/Caja.php';
        $cajaModel = new Caja();
        $cajasLista = $cajaModel->getAllCajas();

        // Datos para Stock Actual (Inventario Completo)
        require_once APP_PATH . '/models/Producto.php';
        $prodModel = new Producto();
        $todosLosProductos = $prodModel->getAllActive();

        // Categorías y productos para filtros de inventario
        $categoriasLista = Database::getInstance()->query("SELECT * FROM categorias WHERE estado = 1 ORDER BY nombre")->fetchAll();
        $productosLista = $prodModel->getAllActive();

        // Datos para Cierre de Caja (Metodos de Pago)
        $totalesPago = $model->getVentasPorMetodoPago($fechaInicio, $fechaFin, $cajaId);

        // Datos para Matriz de Platos (Reporte Colorido)
        $datosMatriz = $model->getVentasMatriz($fechaInicio, $fechaFin, $cajaId);
        
        $this->view('reportes/index', [
            'desde' => $fechaInicio,
            'hasta' => $fechaFin,
            'cajas' => $cajasLista,
            'caja_selected' => $cajaId,
            'tipo_negocio' => $tipoNegocio,
            'categoria_id' => $categoriaId,
            'producto_id' => $productoId,
            'tipo_movimiento' => $tipoMovimiento,
            'categorias' => $categoriasLista,
            'productos' => $productosLista,
            'ventas_dia' => $ventasPorDia,
            'top_prod' => $topProductos,
            'detalle' => $detalleVentas,
            'resumen_origen' => $resumenOrigen,
            'productos_vendidos' => $productosVendidos,
            'productos_vendidos_detalle' => $productosVendidosDetalle,
            'detalle_items' => $detalleItems,
            'movimientos_inventario' => $movimientosInventario,
            'todos_productos' => $todosLosProductos,
            'totales_pago' => $totalesPago,
            'datos_matriz' => $datosMatriz
        ]);
    }

    public function sunat() {
        if (!Auth::hasPermission('facturacion.emitir_externa') && !Auth::hasPermission('facturacion.anular')) {
            http_response_code(403);
            exit('No tienes acceso a Facturación.');
        }
        require_once APP_PATH . '/core/SunatService.php';
        $sunat = new SunatService();

        // Filtros desde URL
        $filtros = [
            'estado' => strtolower(trim($_GET['estado'] ?? '')),
            'buscar' => trim($_GET['buscar'] ?? ''),
            'tipo'   => $_GET['tipo']   ?? 'todos',
            'fecha_desde' => trim($_GET['fecha_desde'] ?? ''),
            'fecha_hasta' => trim($_GET['fecha_hasta'] ?? ''),
            'page' => max(1, (int)($_GET['page'] ?? 1)),
            'por_pagina' => min(100, max(15, (int)($_GET['por_pagina'] ?? 30))),
        ];

        if (!in_array($filtros['tipo'], ['todos', 'boletas', 'facturas'], true)) {
            $filtros['tipo'] = 'todos';
        }
        if (!in_array($filtros['estado'], ['', 'pendiente', 'enviado', 'en_cola', 'procesando', 'aceptado', 'rechazado', 'error', 'anulado', 'anulacion_en_proceso'], true)) {
            $filtros['estado'] = '';
        }

        $filtroError = $this->validarRangoFechasSunat($filtros['fecha_desde'], $filtros['fecha_hasta']);
        if ($filtroError) {
            $this->view('reportes/sunat', [
                'docs' => [],
                'filtros' => $filtros,
                'apiError' => null,
                'filterError' => $filtroError,
                'monto_total' => 0.0,
                'paginacion' => $this->paginacionVacia($filtros['page'], $filtros['por_pagina']),
                'csrfToken' => Csrf::getToken(),
                'canResend' => Session::get('user_role') === 'ADMIN',
                'canCancel' => Auth::hasPermission('facturacion.anular'),
                'canEmit' => Auth::hasPermission('facturacion.emitir_externa'),
            ]);
            return;
        }

        $resultado = $this->obtenerListadoSunat($sunat, $filtros);
        $todos = $resultado['docs'];
        $paginacion = $resultado['paginacion'];
        $filtros['page'] = $paginacion['pagina_actual'];

        $apiError = $resultado['error'];

        // Monto de los comprobantes aceptados en la página actual.
        $montoTotal = array_reduce($todos, function ($carry, $d) {
            $estado = $this->estadoSunatDocumento($d);
            if ($estado === 'aceptado') {
                return $carry + (float)($d['totales']['total'] ?? $d['mto_imp_venta'] ?? $d['monto_total'] ?? 0);
            }
            return $carry;
        }, 0.0);

        $this->view('reportes/sunat', [
            'docs'        => $todos,
            'filtros'     => $filtros,
            'apiError'    => $apiError,
            'filterError' => null,
            'monto_total' => $montoTotal,
            'paginacion'  => $paginacion,
            'csrfToken'   => Csrf::getToken(),
            'canResend'   => Session::get('user_role') === 'ADMIN',
            'canCancel'   => Auth::hasPermission('facturacion.anular'),
            'canEmit'     => Auth::hasPermission('facturacion.emitir_externa'),
        ]);
    }

    /**
     * Obtiene una página ordenada de comprobantes. Para "todos" realiza una
     * mezcla ordenada de boletas y facturas sin perder registros entre páginas.
     */
    private function obtenerListadoSunat(SunatService $sunat, array $filtros): array {
        if ($filtros['tipo'] !== 'todos') {
            $respuesta = $filtros['tipo'] === 'boletas'
                ? $sunat->listarBoletas($filtros)
                : $sunat->listarFacturas($filtros);

            $docs = [];
            foreach ($respuesta['docs'] ?? [] as $documento) {
                $documento['_tipo'] = $filtros['tipo'];
                $docs[] = $documento;
            }

            $paginacion = $respuesta['paginacion'] ?? $this->paginacionDeDocumentos($docs, $filtros);
            return [
                'docs' => $docs,
                'paginacion' => $paginacion,
                'error' => $respuesta['error'] ?? null,
            ];
        }

        return $this->obtenerPaginaCombinadaSunat($sunat, $filtros);
    }

    private function obtenerPaginaCombinadaSunat(SunatService $sunat, array $filtros): array {
        $fuentes = [];
        foreach (['boletas', 'facturas'] as $tipo) {
            $respuesta = $this->solicitarLoteSunat($sunat, $tipo, $filtros, 1);
            $paginacion = $respuesta['paginacion'] ?? null;
            $fuentes[$tipo] = [
                'docs' => $respuesta['docs'] ?? [],
                'indice' => 0,
                'pagina' => 1,
                'ultima_pagina' => $paginacion['ultima_pagina'] ?? 1,
                'total' => $paginacion['total'] ?? count($respuesta['docs'] ?? []),
                'agotada' => false,
                'error' => $respuesta['error'] ?? null,
            ];
        }

        $total = $fuentes['boletas']['total'] + $fuentes['facturas']['total'];
        $ultimaPagina = max(1, (int)ceil($total / $filtros['por_pagina']));
        $paginaActual = min($filtros['page'], $ultimaPagina);
        $porOmitir = ($paginaActual - 1) * $filtros['por_pagina'];
        $docs = [];

        while (count($docs) < $filtros['por_pagina']) {
            foreach (['boletas', 'facturas'] as $tipo) {
                while (
                    $fuentes[$tipo]['indice'] >= count($fuentes[$tipo]['docs'])
                    && !$fuentes[$tipo]['agotada']
                ) {
                    if ($fuentes[$tipo]['pagina'] >= $fuentes[$tipo]['ultima_pagina']) {
                        $fuentes[$tipo]['agotada'] = true;
                        break;
                    }

                    $fuentes[$tipo]['pagina']++;
                    $respuesta = $this->solicitarLoteSunat($sunat, $tipo, $filtros, $fuentes[$tipo]['pagina']);
                    if (!empty($respuesta['error'])) {
                        $fuentes[$tipo]['error'] = $respuesta['error'];
                        $fuentes[$tipo]['agotada'] = true;
                        break;
                    }

                    $fuentes[$tipo]['docs'] = $respuesta['docs'] ?? [];
                    $fuentes[$tipo]['indice'] = 0;
                    $fuentes[$tipo]['ultima_pagina'] = $respuesta['paginacion']['ultima_pagina'] ?? $fuentes[$tipo]['pagina'];
                    if (empty($fuentes[$tipo]['docs'])) {
                        $fuentes[$tipo]['agotada'] = true;
                    }
                }
            }

            $tipoSeleccionado = $this->siguienteTipoPorFecha($fuentes);
            if ($tipoSeleccionado === null) {
                break;
            }

            $documento = $fuentes[$tipoSeleccionado]['docs'][$fuentes[$tipoSeleccionado]['indice']++];
            if ($porOmitir > 0) {
                $porOmitir--;
                continue;
            }

            $documento['_tipo'] = $tipoSeleccionado;
            $docs[] = $documento;
        }

        $errores = array_filter(array_column($fuentes, 'error'));
        return [
            'docs' => $docs,
            'paginacion' => [
                'pagina_actual' => $paginaActual,
                'ultima_pagina' => $ultimaPagina,
                'por_pagina' => $filtros['por_pagina'],
                'total' => $total,
            ],
            'error' => $errores ? implode(' | ', array_unique($errores)) : null,
        ];
    }

    private function solicitarLoteSunat(SunatService $sunat, string $tipo, array $filtros, int $pagina): array {
        $filtros['page'] = $pagina;
        $filtros['por_pagina'] = 100;

        return $tipo === 'boletas'
            ? $sunat->listarBoletas($filtros)
            : $sunat->listarFacturas($filtros);
    }

    private function siguienteTipoPorFecha(array $fuentes): ?string {
        $mejorTipo = null;
        $mejorFecha = '';
        $mejorId = 0;

        foreach (['boletas', 'facturas'] as $tipo) {
            if ($fuentes[$tipo]['indice'] >= count($fuentes[$tipo]['docs'])) {
                continue;
            }

            $documento = $fuentes[$tipo]['docs'][$fuentes[$tipo]['indice']];
            $fecha = (string)($documento['fecha_emision'] ?? '');
            $id = (int)($documento['id'] ?? 0);
            if ($mejorTipo === null || $fecha > $mejorFecha || ($fecha === $mejorFecha && $id > $mejorId)) {
                $mejorTipo = $tipo;
                $mejorFecha = $fecha;
                $mejorId = $id;
            }
        }

        return $mejorTipo;
    }

    private function paginacionDeDocumentos(array $docs, array $filtros): array {
        return [
            'pagina_actual' => $filtros['page'],
            'ultima_pagina' => 1,
            'por_pagina' => $filtros['por_pagina'],
            'total' => count($docs),
        ];
    }

    private function paginacionVacia(int $pagina, int $porPagina): array {
        return [
            'pagina_actual' => $pagina,
            'ultima_pagina' => 1,
            'por_pagina' => $porPagina,
            'total' => 0,
        ];
    }

    private function validarRangoFechasSunat(string $desde, string $hasta): ?string {
        foreach (['fecha desde' => $desde, 'fecha hasta' => $hasta] as $etiqueta => $fecha) {
            if ($fecha !== '' && !$this->esFechaIsoValida($fecha)) {
                return "La {$etiqueta} debe tener el formato AAAA-MM-DD.";
            }
        }

        if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
            return 'La fecha desde no puede ser posterior a la fecha hasta.';
        }

        return null;
    }

    private function esFechaIsoValida(string $fecha): bool {
        $date = DateTime::createFromFormat('!Y-m-d', $fecha);
        return $date !== false && $date->format('Y-m-d') === $fecha;
    }

    private function estadoSunatDocumento(array $documento): string {
        return strtolower((string)($documento['sunat']['estado']
            ?? $documento['sunat_status']
            ?? $documento['estado_sunat']
            ?? 'pendiente'));
    }

    public function reenviar_sunat($tipo, $id) {
        Session::requireLogin();
        Auth::requireRole(['ADMIN']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            $this->json(['success' => false, 'message' => 'Método no permitido.']);
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $token = is_array($payload) ? ($payload['csrf_token'] ?? '') : '';
        if (!is_string($token) || !hash_equals(Csrf::getToken(), $token)) {
            http_response_code(419);
            $this->json(['success' => false, 'message' => 'La sesión de seguridad expiró. Recarga la página e inténtalo nuevamente.']);
        }

        if (!in_array($tipo, ['boletas', 'facturas'], true) || !ctype_digit((string)$id) || (int)$id < 1) {
            http_response_code(400);
            $this->json(['success' => false, 'message' => 'Comprobante inválido.']);
        }

        require_once APP_PATH . '/core/SunatService.php';
        $sunat = new SunatService();
        $consulta = $sunat->consultarEstado($tipo, (int)$id);
        if (empty($consulta['success'])) {
            http_response_code(502);
            $this->json(['success' => false, 'message' => $consulta['message'] ?? 'No se pudo verificar el estado actual en SUNAT.']);
        }

        $documento = $consulta['data'] ?? [];
        if (isset($documento['datos']) && is_array($documento['datos'])) {
            $documento = $documento['datos'];
        }
        $estadoActual = is_array($documento) ? $this->estadoSunatDocumento($documento) : '';
        $codigoActual = is_array($documento) ? strtoupper(trim((string)($documento['sunat']['codigo']
            ?? $documento['sunat_code'] ?? ''))) : '';
        $esTimeout = $estadoActual === 'pendiente' && $codigoActual === 'SUNAT_TIMEOUT';
        if ($estadoActual !== 'rechazado' && !$esTimeout) {
            http_response_code(422);
            $this->json(['success' => false, 'message' => 'Solo se pueden reenviar comprobantes rechazados o pendientes con código SUNAT_TIMEOUT.']);
        }

        $respuesta = $sunat->reenviarDocumento($tipo, (int)$id);
        if (empty($respuesta['success'])) {
            $codigoHttp = (int)($respuesta['http_code'] ?? 502);
            http_response_code($codigoHttp >= 400 ? $codigoHttp : 502);
            $this->json(['success' => false, 'message' => $respuesta['message'] ?? 'SUNAT no pudo recibir el reenvío.']);
        }

        $externalId = ($tipo === 'facturas' ? '01_' : '03_') . (int)$id;
        $db = Database::getInstance();
        $count = $db->prepare('SELECT COUNT(*) FROM ventas WHERE sunat_external_id = ?');
        $count->execute([$externalId]);
        if ((int)$count->fetchColumn() === 1) {
            $update = $db->prepare("UPDATE ventas SET sunat_estado = 'ENVIADO', sunat_mensaje = 'Reenvío solicitado; pendiente de respuesta de SUNAT.' WHERE sunat_external_id = ? AND sunat_estado IN ('RECHAZADO', 'PENDIENTE')");
            $update->execute([$externalId]);
        }

        $nuevoEstado = $this->estadoSunatDocumento(is_array($respuesta['data'] ?? null) ? $respuesta['data'] : []);
        error_log(sprintf(
            'SUNAT reenviar: usuario=%s tipo=%s documento=%d estado_previo=%s estado_nuevo=%s',
            (string)Session::get('user_id'),
            $tipo,
            (int)$id,
            $esTimeout ? 'SUNAT_TIMEOUT' : 'rechazado',
            $nuevoEstado ?: 'pendiente'
        ));

        $this->json([
            'success' => true,
            'message' => 'El comprobante fue reenviado a SUNAT. Se actualizará cuando SUNAT responda.',
            'data' => [
                'id' => (int)$id,
                'tipo' => $tipo,
                'estado_sunat' => $nuevoEstado ?: 'pendiente',
            ],
        ]);
    }

    public function anular_sunat($tipo, $id) {
        Session::requireLogin();
        Auth::requirePermission('facturacion.anular');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            $this->json(['success' => false, 'message' => 'Método no permitido.']);
        }

        $payload = json_decode(file_get_contents('php://input'), true);
        $token = is_array($payload) ? ($payload['csrf_token'] ?? '') : '';
        $motivo = trim((string)(is_array($payload) ? ($payload['motivo'] ?? '') : ''));
        if (!is_string($token) || !hash_equals(Csrf::getToken(), $token)) {
            http_response_code(419);
            $this->json(['success' => false, 'message' => 'La sesión de seguridad expiró. Recarga la página.']);
        }
        if (!in_array($tipo, ['boletas', 'facturas'], true) || !ctype_digit((string)$id) || (int)$id < 1) {
            http_response_code(400);
            $this->json(['success' => false, 'message' => 'Comprobante inválido.']);
        }
        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 255) {
            http_response_code(422);
            $this->json(['success' => false, 'message' => 'Indica un motivo claro de 5 a 255 caracteres.']);
        }

        require_once APP_PATH . '/core/SunatService.php';
        $sunat = new SunatService();
        $consulta = $sunat->consultarEstado($tipo, (int)$id);
        if (empty($consulta['success'])) {
            http_response_code(502);
            $this->json(['success' => false, 'message' => $consulta['message'] ?? 'No se pudo verificar el comprobante.']);
        }

        $documento = $consulta['data'] ?? [];
        if (isset($documento['datos']) && is_array($documento['datos'])) {
            $documento = $documento['datos'];
        }
        if (!is_array($documento) || $this->estadoSunatDocumento($documento) !== 'aceptado') {
            http_response_code(422);
            $this->json(['success' => false, 'message' => 'Solo se puede solicitar la anulación de un comprobante aceptado.']);
        }
        $documento['id'] = (int)$id;

        require_once APP_PATH . '/models/Venta.php';
        $ventaModel = new Venta();
        $ventaLocal = $ventaModel->getByExternalId($tipo, (int)$id);
        if ($ventaLocal && strtoupper((string)$ventaLocal->sunat_estado) === 'ANULACION_EN_PROCESO') {
            http_response_code(409);
            $this->json(['success' => false, 'message' => 'La anulación ya fue solicitada. Actualiza el estado antes de volver a intentarlo.']);
        }

        $respuesta = $sunat->anularDocumento($tipo, $documento, $motivo);
        if (empty($respuesta['success'])) {
            $codigo = (int)($respuesta['http_code'] ?? 502);
            http_response_code($codigo >= 400 ? $codigo : 502);
            $this->json(['success' => false, 'message' => $respuesta['message'] ?? 'No se pudo registrar la solicitud de anulación.']);
        }

        Audit::log('ANULACION_CPE_SOLICITADA', 'ventas', $ventaLocal ? (int)$ventaLocal->id : null, 'Tipo ' . $tipo . ', documento externo ' . (int)$id);

        if ($ventaLocal) {
            try {
                $ventaModel->actualizarEstadoPorExternalId($tipo, (int)$id, 'ANULACION_EN_PROCESO', 'Solicitud de anulación registrada. Pendiente de confirmación de SUNAT.');
            } catch (Throwable $e) {
                error_log('Anulación fiscal aceptada, pero no se guardó el estado local de la venta ' . (int)$ventaLocal->id . ': ' . $e->getMessage());
                $this->json(['success' => true, 'message' => 'La solicitud llegó a SUNAT, pero no se pudo actualizar el estado local. Usa Actualizar estado; no vuelvas a solicitar la anulación.']);
            }
        }

        error_log(sprintf(
            'SUNAT anular: usuario=%s tipo=%s documento=%d motivo=%s',
            (string)Session::get('user_id'),
            $tipo,
            (int)$id,
            $motivo
        ));

        $this->json([
            'success' => true,
            'message' => $tipo === 'facturas'
                ? 'La comunicación de baja fue registrada. SUNAT la procesará de forma asíncrona.'
                : 'La boleta fue incluida en un resumen diario de anulación.',
        ]);
    }

    // ─── Proxy de descarga: evita CORS al descargar PDF/XML/CDR desde la API ─
    public function sunat_proxy($tipo, $id, $archivo) {
        if (!Auth::hasPermission('facturacion.emitir_externa') && !Auth::hasPermission('facturacion.anular')) {
            http_response_code(403);
            exit('No tienes acceso a Facturación.');
        }
        require_once APP_PATH . '/core/SunatService.php';

        // Validar parámetros
        $tiposValidos    = ['boletas', 'facturas', 'notas-credito', 'notas-debito'];
        $archivosValidos = ['pdf', 'xml', 'cdr'];

        if (!in_array($tipo, $tiposValidos) || !in_array($archivo, $archivosValidos) || !ctype_digit((string)$id)) {
            http_response_code(400);
            echo json_encode(['error' => 'Parámetros inválidos']);
            return;
        }

        $format = $_GET['format'] ?? 'a4'; // 'a4' | '80mm'

        $sunat = new SunatService();
        $sunat->proxyDescarga($tipo, (int)$id, $archivo, $format);
    }

    public function exportar() {
        // Lógica Dompdf se implementará en el siguiente paso o aquí mismo si es simple
        // Por ahora lo dejamos para el paso 15 (Tickets y PDFs)
    }

    public function anular() {
        Auth::requireModuleAccess('reportes.acceso');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            Csrf::verifyJson($data);
            $id = $data['id'] ?? null;
            
            if (!$id) {
                $this->json(['success' => false, 'error' => 'ID de venta no proporcionado']);
                return;
            }
            
            require_once APP_PATH . '/models/Venta.php';
            require_once APP_PATH . '/models/Caja.php';
            $ventaModel = new Venta();
            $cajaModel = new Caja();
            $db = Database::getInstance();
            
            try {
                $ventaInfo = $ventaModel->getById($id);
                if (!$ventaInfo) throw new Exception('Venta no encontrada.');
                if ($ventaInfo->tipo_comprobante !== 'TICKET' || ($ventaInfo->origen ?? 'POS') !== 'POS') {
                    $this->json(['success' => false, 'error' => 'Gestiona este comprobante desde Facturación.']);
                }
                $correlativo_original = $ventaInfo->correlativo ?? $id;
                $usuarioId = Session::get('user_id');

                // Detectar si es venta mixta (items de >1 tipo_negocio)
                $stmt = $db->prepare("SELECT COUNT(DISTINCT c.tipo_negocio) as tipos,
                                             COALESCE(SUM(CASE WHEN c.tipo_negocio IN ('PASTELERIA','CAFETERIA') THEN vd.subtotal ELSE 0 END), 0) as monto_pasteleria
                                      FROM venta_detalles vd
                                      JOIN productos p ON vd.producto_id = p.id
                                      JOIN categorias c ON p.categoria_id = c.id
                                      WHERE vd.venta_id = ?");
                $stmt->execute([$id]);
                $info = $stmt->fetch();
                $esMixta = ($info && $info->tipos > 1);

                if ($esMixta) {
                    $montoPast = (float)$info->monto_pasteleria;
                    $sesionRestId = $ventaInfo->caja_sesion_id;

                    // Buscar sesión abierta de Pastelería del mismo usuario para la reversión
                    $sesionPast = $cajaModel->getSesionAbiertaEnCaja(2);
                    if (!$sesionPast) throw new Exception("Debe tener la caja de Pastelería abierta para anular una venta mixta.");

                    $db->beginTransaction();
                    $resultado = $ventaModel->anular($id, $usuarioId, false);
                    if (!$resultado['success']) throw new Exception($resultado['error']);

                    $cajaModel->revertirTransferenciaMixta(
                        $sesionRestId,
                        $sesionPast->id,
                        $montoPast,
                        $correlativo_original,
                        $usuarioId
                    );

                    $db->commit();
                } else {
                    $resultado = $ventaModel->anular($id, $usuarioId);
                }

                if($resultado['success']) {
                    $this->json([
                        'success' => true,
                        'correlativo_original' => $correlativo_original
                    ]);
                } else {
                    $this->json(['success' => false, 'error' => $resultado['error']]);
                }
            } catch (Exception $e) {
                if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
                error_log('Error al anular venta: ' . $e->getMessage());
                $this->json(['success' => false, 'error' => 'No se pudo anular la venta.']);
            }
        }
    }

    public function ajax_get_detalles($id) {
        Auth::requireModuleAccess('reportes.acceso');
        require_once APP_PATH . '/models/Venta.php';
        
        $ventaModel = new Venta();
        $venta = $ventaModel->getById($id);
        $detalles = $ventaModel->getDetalles($id);
        $db = Database::getInstance();

        $items = [];
        foreach($detalles as $d) {
             // Obtener info extra del producto
             $stmt = $db->prepare("SELECT control_stock, stock_actual FROM productos WHERE id = ?");
             $stmt->execute([$d->producto_id]);
             $prod = $stmt->fetch();
             
             $items[] = [
                'id' => $d->producto_id,
                'nombre' => $d->nombre, 
                'precio' => (float)$d->precio_unitario,
                'cantidad' => (int)$d->cantidad,
                'control_stock' => $prod ? $prod->control_stock : 'NINGUNO',
                'stock_max' => $prod ? (float)$prod->stock_actual : 999,
                'nota' => $d->notas
             ];
        }
        
        $this->json([
            'success' => true, 
            'items' => $items,
            'correlativo_original' => $venta->correlativo ?? ($venta->id ?? null)
        ]);
    }

    public function exportar_zip() {
        Session::requireLogin();
        Auth::requireRole(['ADMIN', 'CAJERO']);

        require_once APP_PATH . '/core/SunatService.php';
        $sunat = new SunatService();

        // Mismos filtros que sunat()
        $filtros = [
            'estado' => $_GET['estado'] ?? '',
            'buscar' => $_GET['buscar'] ?? '',
            'tipo'   => $_GET['tipo']   ?? 'todos',
            'fecha_desde' => $_GET['fecha_desde'] ?? '',
            'fecha_hasta' => $_GET['fecha_hasta'] ?? '',
        ];

        // Consultar API respetando filtros
        $boletas  = ['docs' => [], 'error' => null];
        $facturas = ['docs' => [], 'error' => null];

        if ($filtros['tipo'] === 'todos' || $filtros['tipo'] === 'boletas') {
            $r = $sunat->listarBoletas($filtros);
            $boletas['docs']  = $r['docs']  ?? [];
            $boletas['error'] = $r['error'] ?? null;
        }
        if ($filtros['tipo'] === 'todos' || $filtros['tipo'] === 'facturas') {
            $r = $sunat->listarFacturas($filtros);
            $facturas['docs']  = $r['docs']  ?? [];
            $facturas['error'] = $r['error'] ?? null;
        }

        // Combinar
        $todos = [];
        foreach ($boletas['docs']  as $d) { $d['_tipo'] = 'boletas';  $todos[] = $d; }
        foreach ($facturas['docs'] as $d) { $d['_tipo'] = 'facturas'; $todos[] = $d; }

        usort($todos, function ($a, $b) {
            return strcmp($b['fecha_emision'] ?? '', $a['fecha_emision'] ?? '');
        });

        if (empty($todos)) {
            header('Location: ' . BASE_URL . '/reportes/sunat?tipo=' . urlencode($filtros['tipo']) . '&estado=' . urlencode($filtros['estado']) . '&buscar=' . urlencode($filtros['buscar']) . '&error=no_docs');
            exit;
        }

        // Crear ZIP temporal
        $tmpDir = sys_get_temp_dir();
        $zipFilename = 'Comprobantes_' . date('Y-m-d') . '.zip';
        $zipPath = $tmpDir . '/' . $zipFilename;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            echo 'Error al crear el archivo ZIP.';
            exit;
        }

        // Generar CSV con fputcsv para escape correcto
        $csvHandle = fopen('php://memory', 'r+');
        fputs($csvHandle, "\xEF\xBB\xBF"); // BOM UTF-8
        fputcsv($csvHandle, ['Número', 'Serie', 'Correlativo', 'Tipo', 'Fecha', 'Cliente', 'Documento', 'Total', 'Estado SUNAT', 'PDF', 'XML', 'CDR']);

        $totalDocs = count($todos);
        $processed = 0;

        foreach ($todos as $d) {
            $tipo      = $d['_tipo'] ?? 'boletas';
            $docId     = (int)($d['id'] ?? 0);
            $serie     = $d['serie'] ?? '';
            $correl    = $d['correlativo'] ?? '';
            $numero    = $d['numero_completo'] ?? ($serie . '-' . $correl);
            $fecha     = substr($d['fecha_emision'] ?? '', 0, 10);
            $cliente   = $d['cliente']['razon_social'] ?? $d['client_razon_social'] ?? '-';
            $docCliente = $d['cliente']['numero_documento'] ?? $d['client_numero_documento'] ?? '-';
            $total     = $d['totales']['total'] ?? $d['mto_imp_venta'] ?? $d['monto_total'] ?? 0;
            $estadoStr = strtolower($d['sunat']['estado'] ?? $d['sunat_status'] ?? 'pendiente');
            $tipoLabel = ($tipo === 'facturas') ? 'FACTURA' : 'BOLETA';

            $tienePdf = false;
            $tieneXml = false;
            $tieneCdr = false;

            if ($docId) {
                // PDF
                $resPdf = $sunat->descargarArchivo($tipo, $docId, 'pdf', 'a4');
                if ($resPdf['success']) {
                    $zip->addFromString('PDF/' . $resPdf['filename'], $resPdf['content']);
                    $tienePdf = true;
                } else {
                    error_log("ExportarZIP: PDF {$numero}: {$resPdf['error']}");
                }

                // XML
                $resXml = $sunat->descargarArchivo($tipo, $docId, 'xml');
                if ($resXml['success']) {
                    $zip->addFromString('XML/' . $resXml['filename'], $resXml['content']);
                    $tieneXml = true;
                } else {
                    error_log("ExportarZIP: XML {$numero}: {$resXml['error']}");
                }

                // CDR (solo si aceptado/rechazado)
                if (in_array($estadoStr, ['aceptado', 'rechazado'])) {
                    $resCdr = $sunat->descargarArchivo($tipo, $docId, 'cdr');
                    if ($resCdr['success']) {
                        $zip->addFromString('CDR/' . $resCdr['filename'], $resCdr['content']);
                        $tieneCdr = true;
                    } else {
                        error_log("ExportarZIP: CDR {$numero}: {$resCdr['error']}");
                    }
                }
            }

            // CSV row
            fputcsv($csvHandle, [
                $numero,
                $serie,
                $correl,
                $tipoLabel,
                $fecha,
                $cliente,
                $docCliente,
                number_format((float)$total, 2, '.', ''),
                strtoupper($estadoStr),
                $tienePdf ? 'OK' : 'FALTA',
                $tieneXml ? 'OK' : 'FALTA',
                $tieneCdr ? 'OK' : 'FALTA',
            ]);

            $processed++;

            // Liberar memoria cada 500 docs
            if ($processed % 500 === 0) {
                gc_collect_cycles();
            }
        }

        // Agregar CSV al ZIP
        rewind($csvHandle);
        $csvContent = stream_get_contents($csvHandle);
        fclose($csvHandle);
        $zip->addFromString('resumen.csv', $csvContent);
        $zip->close();

        // Descargar ZIP
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
        header('Content-Length: ' . filesize($zipPath));
        header('Pragma: no-cache');
        header('Expires: 0');
        readfile($zipPath);

        // Eliminar ZIP temporal
        unlink($zipPath);
        exit;
    }

    public function sunat_login() {
        http_response_code(410);
        exit('Esta ruta ya no está disponible.');
    }

}
