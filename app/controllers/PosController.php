<?php
// app/controllers/PosController.php

// ... (código anterior)

class PosController extends Controller {

    // ... (__construct, index, get_products igual)
    public function __construct() {
        Session::requireLogin();
    }

    public function index() {
        require_once APP_PATH . '/models/Categoria.php';
        require_once APP_PATH . '/models/Producto.php';
        require_once APP_PATH . '/models/Mesa.php'; // Aseguramos incluir modelo

        $catModel = new Categoria();
        $prodModel = new Producto();
        $mesaModel = new Mesa();

        $mesaId = $_GET['mesa_id'] ?? null;
        $nombreMesa = null;
        
        // Si venimos de "Cobrar Parcial", recibimos items por URL o Session?
        // Mejor usamos localStorage en JS para pasar items de mesa a POS, 
        // o Session temporal. Por simplicidad, aquí cargamos vista normal.
        
        if($mesaId) {
            $mesa = $mesaModel->getById($mesaId);
            if($mesa) $nombreMesa = $mesa->nombre;
        }

        require_once APP_PATH . '/models/MenuDiario.php';
        $menuModel = new MenuDiario();
        $menuItems = $menuModel->getOpcionesHoy();
        
        // Agrupar por tipo para el POS
        $menuOptions = [
            'SOPA' => [],
            'ENTRADA' => [],
            'SEGUNDO' => [],
            'REFRESCO' => [],
            'DESAYUNO' => []
        ];

        if (!empty($menuItems)) {
            foreach($menuItems as $item) {
                $tipo = strtoupper($item->tipo); // Asegurar mayúsculas
                if(isset($menuOptions[$tipo])) {
                    $menuOptions[$tipo][] = ['nombre' => $item->nombre];
                } else {
                     // Fallback para tipos no definidos o nuevos
                     $menuOptions[$tipo] = [['nombre' => $item->nombre]];
                }
            }
        }

        $db = Database::getInstance();
        $nextBP01 = $db->query("SELECT COALESCE(MAX(CAST(correlativo AS UNSIGNED)), 0) + 1 FROM ventas WHERE serie = 'BP01'")->fetchColumn();
        $nextFP01 = $db->query("SELECT COALESCE(MAX(CAST(correlativo AS UNSIGNED)), 0) + 1 FROM ventas WHERE serie = 'FP01'")->fetchColumn();

        $data = [
            'categorias' => $catModel->getAllActive(),
            'productos' => $prodModel->getAllActive(),
            'user_name' => Session::get('user_name'),
            'mesa_id' => $mesaId,
            'mesa_nombre' => $nombreMesa,
            'menu_options' => $menuOptions,
            'nextCorrBP01' => str_pad($nextBP01, 8, '0', STR_PAD_LEFT),
            'nextCorrFP01' => str_pad($nextFP01, 8, '0', STR_PAD_LEFT)
        ];

        $this->view('pos/index', $data);
    }
    
    // ... (get_products)
    public function get_products() {
        require_once APP_PATH . '/models/Producto.php';
        $prodModel = new Producto();
        $this->json($prodModel->getAllActive());
    }

    // PROCESAR VENTA (MODIFICADO PARA COBRO PARCIAL)
    public function procesar_venta() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $json = file_get_contents('php://input');
                $data = json_decode($json, true);

                error_log("DEBUG VENTA RECIBIDA - correlativo_override: " . (isset($data['correlativo_override']) ? $data['correlativo_override'] : 'NULO/NO RECIBIDO'));

                // Validaciones básicas
                if (!$data || empty($data['items'])) {
                    $this->json(['success' => false, 'error' => 'Carrito vacío']);
                    return;
                }

                require_once APP_PATH . '/models/Caja.php';
                require_once APP_PATH . '/models/Venta.php';
                require_once APP_PATH . '/models/Mesa.php'; 
                require_once APP_PATH . '/models/Producto.php';

                $cajaModel = new Caja();
                $userId = Session::get('user_id');
                
                // NUEVA LÓGICA: Detectar tipos de negocio en la venta
                $prodModel = new Producto();
                $tieneRestaurante = false;
                $tienePasteleria = false;
                
                foreach($data['items'] as $item) {
                    // Validación de Stock
                    $prod = $prodModel->getById($item['id']);
                    if ($prod && $prod->control_stock === 'MANUAL') {
                        $stockActual = $prodModel->getStock($item['id']);
                        if ($stockActual < $item['cantidad']) {
                            $this->json(['success' => false, 'error' => "Stock insuficiente para: {$prod->nombre}. Disponible: {$stockActual}"]);
                            return;
                        }
                    }

                    // Detectar tipo de negocio
                    $p = $prodModel->getById($item['id']);
                    if ($p) {
                        // Ahora CAFETERIA también se cobra en CAJA PASTELERIA (ID 2)
                        if ($p->tipo_negocio === 'PASTELERIA' || $p->tipo_negocio === 'CAFETERIA') {
                            $tienePasteleria = true;
                        } else {
                            $tieneRestaurante = true;
                        }
                    }
                }

                // VALIDACIÓN DE CAJAS REQUERIDAS
                $esMixto = $tieneRestaurante && $tienePasteleria;
                
                // DEBUG: Log para verificar detección
                error_log("DEBUG VENTA - tieneRestaurante: " . ($tieneRestaurante ? 'SI' : 'NO'));
                error_log("DEBUG VENTA - tienePasteleria: " . ($tienePasteleria ? 'SI' : 'NO'));
                error_log("DEBUG VENTA - esMixto: " . ($esMixto ? 'SI' : 'NO'));
                
                // Verificar sesiones de caja según lo que se está vendiendo
                $sesionRestaurante = $tieneRestaurante ? $cajaModel->getSesionAbierta($userId, 1) : null;
                $sesionPasteleria = $tienePasteleria ? $cajaModel->getSesionAbierta($userId, 2) : null;
                
                // DEBUG: Log sesiones
                error_log("DEBUG VENTA - sesionRestaurante: " . ($sesionRestaurante ? 'ABIERTA (ID: ' . $sesionRestaurante->id . ')' : 'CERRADA'));
                error_log("DEBUG VENTA - sesionPasteleria: " . ($sesionPasteleria ? 'ABIERTA (ID: ' . $sesionPasteleria->id . ')' : 'CERRADA'));
                
                // Validar que las cajas necesarias estén abiertas
                if ($tieneRestaurante && !$sesionRestaurante) {
                    error_log("DEBUG VENTA - ERROR: Falta caja RESTAURANTE");
                    $this->json([
                        'success' => false,
                        'error' => 'Debe abrir la caja de RESTAURANTE para vender estos productos.',
                        'tipo' => 'caja_incorrecta',
                        'caja_requerida' => 'RESTAURANTE'
                    ]);
                    return;
                }
                
                if ($tienePasteleria && !$sesionPasteleria) {
                    $this->json([
                        'success' => false,
                        'error' => 'Debe abrir la caja de PASTELERÍA para vender estos productos.',
                        'tipo' => 'caja_incorrecta',
                        'caja_requerida' => 'PASTELERÍA'
                    ]);
                    return;
                }

                $ventaModel = new Venta();
                $db = Database::getInstance();
                
                if ($esMixto) {
                    // Calcular total de items de Pastelería/Cafetería para la transferencia
                    $totalPasteleria = 0;
                    foreach($data['items'] as $item) {
                        $p = $prodModel->getById($item['id']);
                        if ($p && ($p->tipo_negocio === 'PASTELERIA' || $p->tipo_negocio === 'CAFETERIA')) {
                            $totalPasteleria += $item['precio'] * $item['cantidad'];
                        }
                    }
                    
                    $ventaData = [
                        'caja_sesion_id' => $sesionRestaurante->id,
                        'usuario_id' => $userId,
                        'mesa_id' => !empty($data['mesa_id']) ? $data['mesa_id'] : null,
                        'cliente_nombre' => $data['cliente'] ?: 'PUBLICO GENERAL',
                        'cliente_documento' => $data['cliente_documento'] ?? '00000000',
                        'tipo_comprobante' => $data['tipo_comprobante'] ?? 'TICKET',
                        'serie' => $data['serie'] ?? null,
                        'subtotal' => $data['total'],
                        'igv' => 0.00,
                        'total' => $data['total'],
                        'items' => $data['items'],
                        'metodo_pago' => $data['metodo_pago'] ?? 'MIXTO',
                        'pagos' => $data['pagos'] ?? [],
                        'correlativo_override' => $data['correlativo'] ?? ($data['correlativo_override'] ?? null)
                    ];
                    
                    try {
                        $db->beginTransaction();
                        $resultado = $ventaModel->registrar($ventaData, false);
                        if (!$resultado['success']) throw new Exception($resultado['error']);
                        
                        $cajaModel->registrarTransferenciaMixta(
                            $sesionRestaurante->id,
                            $sesionPasteleria->id,
                            $totalPasteleria,
                            $resultado['ticket'],
                            $userId
                        );
                        
                        $db->commit();
                    } catch (Throwable $e) {
                        if ($db->inTransaction()) { $db->rollBack(); }
                        error_log("Error en venta mixta: " . $e->getMessage());
                        $this->json(['success' => false, 'error' => 'Error al procesar venta mixta: ' . $e->getMessage()]);
                        return;
                    }
                    
                    $this->json($resultado);
                    return;
                }
                
                // CASO: VENTA SIMPLE (solo un tipo de negocio)
                $cajaSesionId = $tienePasteleria ? ($sesionPasteleria->id ?? null) : ($sesionRestaurante->id ?? null);
                
                if (!$cajaSesionId) {
                    throw new Exception("No se pudo identificar una sesión de caja válida.");
                }

                $ventaData = [
                    'caja_sesion_id' => $cajaSesionId,
                    'usuario_id' => $userId,
                    'mesa_id' => !empty($data['mesa_id']) ? $data['mesa_id'] : null, 
                    'cliente_nombre' => $data['cliente'] ?: 'PUBLICO GENERAL',
                    'cliente_documento' => $data['cliente_documento'] ?? '00000000',
                    'tipo_comprobante' => $data['tipo_comprobante'] ?? 'TICKET',
                    'serie' => $data['serie'] ?? null,
                    'subtotal' => $data['total'],
                    'igv' => 0.00,
                    'total' => $data['total'],
                    'items' => $data['items'],
                    'metodo_pago' => $data['metodo_pago'] ?? 'MIXTO',
                    'pagos' => $data['pagos'] ?? [],
                    'correlativo_override' => $data['correlativo'] ?? ($data['correlativo_override'] ?? null)
                ];

                $resultado = $ventaModel->registrar($ventaData);
                
                // --- INTEGRACIÓN SUNAT (INICIO) ---
                if ($resultado['success'] && isset($resultado['venta_id'])) {
                    try {
                        $tipoComprobante = $data['tipo_comprobante'] ?? 'BOLETA';
                        
                        if ($tipoComprobante === 'BOLETA' || $tipoComprobante === 'FACTURA') {
                            require_once APP_PATH . '/core/SunatService.php';
                            $sunatService = new SunatService();
                            
                            $ventaFull = $ventaModel->getById($resultado['venta_id']);
                            $detallesFull = $ventaModel->getDetalles($resultado['venta_id']);

                            $serieSunat = $data['serie'] ?? (($tipoComprobante === 'FACTURA') ? 'FP01' : 'BP01');
                            $sunatData = [
                                "company_id"      => defined('SUNAT_COMPANY_ID') ? SUNAT_COMPANY_ID : 1,
                                "branch_id"       => 1,
                                "serie"           => $serieSunat,
                                "fecha_emision"   => date('Y-m-d'),
                                "metodo_envio"    => "individual",
                                "tipo_moneda"     => "PEN",
                                "forma_pago_tipo" => "Contado",
                                "cliente"         => [
                                    "tipo_doc"     => ($tipoComprobante === 'FACTURA') ? '6' : '1',
                                    "num_doc"      => !empty($data['cliente_documento']) ? $data['cliente_documento'] : '99999999',
                                    "razon_social" => !empty($data['cliente']) ? $data['cliente'] : 'CLIENTE GENERICO',
                                    "direccion"    => $data['cliente_direccion'] ?? '-'
                                ],
                                "items" => []
                            ];

                            foreach ($detallesFull as $det) {
                                $sunatData['items'][] = [
                                    "codigo"          => "PROD-" . $det->producto_id,
                                    "descripcion"     => $det->nombre,
                                    "unidad"          => "NIU",
                                    "cantidad"        => (float)$det->cantidad,
                                    "precio_unitario" => (float)$det->precio_unitario,
                                    "porcentaje_igv"  => 18,
                                    "tip_afe_igv"     => "10"
                                ];
                            }

                            // ENVIAR A SUNAT (crea documento + send-sunat automáticamente)
                            $tipoCodigo = ($tipoComprobante === 'FACTURA') ? '01' : '03';
                            $sunatResponse = $sunatService->enviarComprobante($sunatData, $tipoCodigo);

                            // Determinar estado según respuesta
                            $estadoSunat  = 'ERROR';
                            $mensajeSunat = 'Error desconocido';
                            $externalId   = $sunatResponse['sunat_external_id'] ?? null;

                            if (!empty($sunatResponse['sunat_aceptado'])) {
                                $estadoSunat  = 'ACEPTADO';
                                $mensajeSunat = $sunatResponse['message'] ?? 'Aceptado por SUNAT';
                            } elseif (!empty($sunatResponse['doc_creado'])) {
                                // Crear el documento no equivale a que SUNAT lo haya aceptado.
                                // La API puede dejarlo pendiente o encolado para procesamiento asíncrono.
                                $estadoApi = strtoupper((string)($sunatResponse['sunat_estado'] ?? 'PENDIENTE'));
                                $estadoSunat = in_array($estadoApi, ['PENDIENTE', 'ENVIADO', 'EN_COLA', 'PROCESANDO', 'RECHAZADO'], true)
                                    ? $estadoApi
                                    : 'PENDIENTE';
                                $mensajeSunat = $sunatResponse['message'] ?? 'Comprobante registrado para envío a SUNAT';
                            } else {
                                $mensajeSunat = $sunatResponse['message'] ?? ($sunatResponse['error'] ?? 'Error de conexión');
                                if (!empty($sunatResponse['errors'])) {
                                    if (is_array($sunatResponse['errors'])) {
                                        $detailedErrors = [];
                                        foreach ($sunatResponse['errors'] as $field => $messages) {
                                            $fieldLabel = is_numeric($field) ? '' : ($field . ': ');
                                            if (is_array($messages)) {
                                                $detailedErrors[] = $fieldLabel . implode(', ', $messages);
                                            } else {
                                                $detailedErrors[] = $fieldLabel . $messages;
                                            }
                                        }
                                        $mensajeSunat .= ' (Detalles: ' . implode(' | ', $detailedErrors) . ')';
                                    } elseif (is_string($sunatResponse['errors'])) {
                                        $mensajeSunat .= ' (Detalles: ' . $sunatResponse['errors'] . ')';
                                    }
                                }
                            }

                            // Actualizar estado en BD (estado + ID externo)
                            $ventaModel->actualizarSunat($resultado['venta_id'], $estadoSunat, $mensajeSunat);
                            if ($externalId) {
                                // Guardar el ID tipeado del documento en la API (01_ID o 03_ID)
                                $externalIdTyped = $tipoCodigo . '_' . $externalId;
                                $db = Database::getInstance();
                                $db->prepare("UPDATE ventas SET sunat_external_id = ? WHERE id = ?")
                                   ->execute([$externalIdTyped, $resultado['venta_id']]);
                            }

                            $resource = ($tipoCodigo === '01') ? 'invoices' : 'boletas';
                            $baseDocUrl = rtrim(SUNAT_API_URL, '/') . '/v1/' . $resource . '/' . $externalId;

                            $resultado['sunat'] = [
                                'estado'      => $estadoSunat,
                                'mensaje'     => $mensajeSunat,
                                'external_id' => $externalId,
                                'pdf_url'     => $externalId ? $baseDocUrl . '/download-pdf?format=80mm' : null,
                                'xml_url'     => $externalId ? $baseDocUrl . '/download-xml' : null,
                                'cdr_url'     => $externalId ? $baseDocUrl . '/download-cdr' : null,
                            ];
                        }
                    } catch (\Exception $e) {
                        error_log("Error Sunat: " . $e->getMessage());
                    }
                }
                // --- INTEGRACIÓN SUNAT (FIN) ---


                // LÓGICA DE COBRO PRE-PAGO (MESA)
                if($resultado['success'] && !empty($data['mesa_id']) && !empty($data['es_prepago'])) {
                     require_once APP_PATH . '/models/Mesa.php';
                     $mesaModel = new Mesa();
                     
                     // 1. Crear/Obtener Pedido en Mesa (para que salga Comanda y quede Ocupada)
                     $pedido = $mesaModel->getPedidoActivo($data['mesa_id']);
                     $pedidoId = $pedido ? $pedido->id : $mesaModel->iniciarPedido($data['mesa_id'], $userId);
                     
                     // 2. Agregar items como PAGADOS (pagado=1) y SIN COMANDA (comanda_enviada=0 para que se imprima)
                     // Nota: agregarItemsPedido por defecto pone comanda=0 y pagado=0.
                     // Necesitamos método custom o update manual.
                     // Usaremos agregarItemsPedido y luego update inmediato.
                     
                     $mesaModel->agregarItemsPedido($pedidoId, $data['items']);
                     
                     // Marcar como pagados los recién insertados (por simplicidad, todos los del pedido que sean 0 comanda)
                     // OJO: Si había otros items pendientes sin comanda, se mezclarían.
                     // Asumimos flujo limpio Pre-Pago: Llegas, pides, pagas.
                     
                     // Update pagado=1 where pedido_id = ? AND comanda_enviada = 0
                     // (Esto asume que lo que acabamos de agregar tiene comanda_enviada=0)
                     Database::getInstance()->prepare("UPDATE pedido_detalles SET pagado = 1 WHERE pedido_id = ? AND comanda_enviada = 0")->execute([$pedidoId]);
                     
                     $resultado['pedido_id'] = $pedidoId; // Para imprimir comanda
                }
                // LÓGICA COBRO FINAL (POST-PAGO)
                else if($resultado['success'] && !empty($data['mesa_id'])) {
                    $mesaModel = new Mesa();
                    
                    // Si enviamos "detalle_ids" (IDs de pedido_detalles), marcamos esos como pagados
                    // El JS del POS debe enviar estos IDs si vienen de una mesa.
                    // Como el JS actual del POS usa "producto_id", necesitamos saber qué registro específico de la mesa estamos pagando.
                    
                    // Para simplificar integración rápida sin reescribir todo el JS del POS:
                    // Asumiremos que si estamos cobrando una mesa, estamos pagando items.
                    // PERO, para cobro parcial exacto, necesitamos los IDs de 'pedido_detalles'.
                    
                    // PARCHE RÁPIDO:
                    // Si el item tiene una propiedad 'pedido_detalle_id', la usamos.
                    
                    $idsPagados = [];
                    foreach($data['items'] as $item) {
                        if(isset($item['pedido_detalle_id'])) {
                            $idsPagados[] = $item['pedido_detalle_id'];
                        }
                    }

                    if (!empty($idsPagados)) {
                        // Buscar el pedido ID
                        $pedido = $mesaModel->getPedidoActivo($data['mesa_id']);
                        if($pedido) {
                            $mesaModel->marcarItemsPagados($pedido->id, $idsPagados);
                        }
                    }

                    // Verificar si ya se pagó todo para liberar mesa
                    $mesaModel->verificarEstadoMesa($data['mesa_id']);
                }

                $this->json($resultado);
            } catch (Throwable $e) {
                error_log("FATAL ERROR en procesar_venta: " . $e->getMessage() . " en " . $e->getFile() . ":" . $e->getLine());
                $this->json(['success' => false, 'error' => 'Error interno del servidor: ' . $e->getMessage()]);
            }
        }
    }

    // GUARDAR PEDIDO TEMPORAL (MESA OCUPADA)
    public function guardar_pedido_mesa() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);

            if (empty($data['mesa_id']) || empty($data['items'])) {
                $this->json(['success' => false, 'error' => 'Datos incompletos']);
                return;
            }
            
            require_once APP_PATH . '/models/Mesa.php';

            $mesaModel = new Mesa();
            $pedido = $mesaModel->getPedidoActivo($data['mesa_id']);
            $pedidoId = $pedido ? $pedido->id : $mesaModel->iniciarPedido($data['mesa_id'], Session::get('user_id'));
            
            $mesaModel->agregarItemsPedido($pedidoId, $data['items']);
            $this->json(['success' => true, 'pedido_id' => $pedidoId]);
        }
    }

    // API PARA REIMPRIMIR ÚLTIMO TICKET
    public function ultimo_ticket() {
        require_once APP_PATH . '/models/Venta.php';
        $ventaModel = new Venta();
        $id = $ventaModel->getLastByUsuario(Session::get('user_id'));
        
        if ($id) {
            $this->json(['success' => true, 'id' => $id]);
        } else {
            $this->json(['success' => false, 'error' => 'No hay ventas recientes']);
        }
    }

    // NUEVO: CONSULTAR DNI/RUC EN FACTILIZA
    public function consultar_documento() {
        $doc = $_GET['doc'] ?? null;
        if (!$doc) {
            $this->json(['success' => false, 'message' => 'Documento no proporcionado']);
            return;
        }

        require_once APP_PATH . '/core/FactilizaService.php';
        $service = new FactilizaService();
        
        $len = strlen($doc);
        $resultado = null;

        if ($len === 8) {
            $resultado = $service->consultarDni($doc);
        } elseif ($len === 11) {
            $resultado = $service->consultarRuc($doc);
        } else {
            $this->json(['success' => false, 'message' => 'Documento inválido (DNI 8, RUC 11)']);
            return;
        }

        $this->json($resultado);
    }

    public function get_next_correlativo() {
        $serie = trim($_GET['serie'] ?? '');
        if (empty($serie)) {
            $this->json(['success' => false, 'error' => 'Serie no especificada']);
            return;
        }
        
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COALESCE(MAX(CAST(correlativo AS UNSIGNED)), 0) + 1 FROM ventas WHERE serie = ?");
        $stmt->execute([$serie]);
        $next = $stmt->fetchColumn();
        
        $this->json([
            'success' => true,
            'correlativo' => str_pad($next, 8, '0', STR_PAD_LEFT)
        ]);
    }
}
