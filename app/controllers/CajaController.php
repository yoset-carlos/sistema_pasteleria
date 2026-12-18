<?php
// app/controllers/CajaController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Caja.php';
require_once APP_PATH . '/core/Audit.php';
require_once APP_PATH . '/core/Csrf.php';

class CajaController extends Controller {

    public function __construct() {
        Session::requireLogin();
        Auth::requireModuleAccess('caja.acceso');
    }

    public function index() {
        $cajaModel = new Caja();
        $usuarioId = Session::get('user_id');
        $esAdmin = strtoupper((string)Session::get('user_role')) === 'ADMIN';
        
        $cajaId = $_GET['caja_id'] ?? null;
        
        // Si se pide una caja específica, buscar su sesión
        if ($cajaId) {
            // Una caja abierta pertenece al negocio, no exclusivamente al
            // usuario que inició el turno. Todos pueden consultarla; solo el
            // responsable o un administrador pueden gestionarla y cerrarla.
            $sesion = $cajaModel->getSesionAbiertaEnCaja($cajaId);
            if (!$sesion) {
                // Si no hay sesión abierta para esa caja, ir a apertura
                $caja = array_filter($cajaModel->getAllCajas(), function($c) use ($cajaId) { return $c->id == $cajaId; });
                $caja = reset($caja);
                $this->view('caja/apertura', ['caja' => $caja]);
                return;
            }

            // Si tiene caja, mostrar Dashboard de Caja
            $movimientos = $cajaModel->getMovimientos($sesion->id);
            $resumen = $cajaModel->getResumenSesion($sesion->id); 
            $rendicion = Caja::calcularRendicion($sesion, $resumen);
            $ventas = $cajaModel->getVentasSesion($sesion->id);
            
            $puedeGestionar = $esAdmin || (int)$sesion->usuario_id === (int)$usuarioId;

            // Mostrar las demás cajas abiertas, aunque las haya abierto otro usuario.
            $otrasSesiones = [];
            $todasCajas = $cajaModel->getAllCajas();
            foreach($todasCajas as $c) {
                if($c->id != $cajaId) {
                    $s = $cajaModel->getSesionAbiertaEnCaja($c->id);
                    if($s) $otrasSesiones[] = $s;
                }
            }

            $this->view('caja/dashboard', [
                'sesion' => $sesion,
                'movimientos' => $movimientos,
                'resumen' => $resumen,
                'rendicion' => $rendicion,
                'ventas' => $ventas,
                'otrasSesiones' => $otrasSesiones,
                'puedeGestionar' => $puedeGestionar
            ]);
            return;
        }

        // Si no se pide caja específica, mostrar selector o buscar la única abierta
        $cajas = $cajaModel->getAllCajas();
        $sesionesAbiertas = [];
        foreach($cajas as $c) {
            // El selector refleja el estado de la caja, aunque otro usuario
            // haya abierto la sesión.
            $s = $cajaModel->getSesionAbiertaEnCaja($c->id);
            if($s) $sesionesAbiertas[$c->id] = $s;
        }

        // Si solo hay una sesión abierta y no hay más cajas, redirigir? 
        // Mejor siempre mostrar el selector para que sea claro.
        $this->view('caja/selector', [
            'cajas' => $cajas,
            'sesiones' => $sesionesAbiertas
        ]);
    }

    public function nuevo_movimiento($tipo) {
        $cajaModel = new Caja();
        $sesionId = $_GET['sesion_id'] ?? null;
        
        if ($sesionId) {
             $sesion = $cajaModel->getSesionById($sesionId);
        } else {
             $sesion = $cajaModel->getSesionAbierta(Session::get('user_id'));
        }

        if(!$sesion || $sesion->estado !== 'ABIERTA') $this->redirect('caja');
        if ((int)$sesion->usuario_id !== (int)Session::get('user_id')
            && strtoupper((string)Session::get('user_role')) !== 'ADMIN') {
            $this->redirect('caja?error=acceso_denegado');
        }

        // Validar tipo
        $tipo = strtoupper($tipo);
        if(!in_array($tipo, ['INGRESO', 'EGRESO'])) $this->redirect('caja');

        $this->view('caja/movimiento_form', ['sesion_id' => $sesion->id, 'tipo' => $tipo]);
    }

    public function preparar_cierre() {
        $cajaModel = new Caja();
        $sesionId = $_GET['sesion_id'] ?? null;

        if ($sesionId) {
            $sesion = $cajaModel->getSesionById($sesionId);
        } else {
            $sesion = $cajaModel->getSesionAbierta(Session::get('user_id'));
        }

        if (!$sesion || $sesion->estado !== 'ABIERTA') $this->redirect('caja');
        if ((int)$sesion->usuario_id !== (int)Session::get('user_id')
            && strtoupper(Session::get('user_role')) !== 'ADMIN') {
            $this->redirect('dashboard?error=acceso_denegado');
        }

        $resumen = $cajaModel->getResumenSesion($sesion->id);
        $this->view('caja/cierre_form', [
            'sesion' => $sesion,
            'rendicion' => Caja::calcularRendicion($sesion, $resumen),
            'resumen' => $resumen,
        ]);
    }

    public function abrir() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            $monto = floatval($_POST['monto_inicial']);
            $cajaId = intval($_POST['caja_id']);
            
            $cajaModel = new Caja();
            // No permitir dos sesiones simultáneas en la misma caja,
            // independientemente del usuario que la haya abierto.
            if ($cajaModel->getSesionAbiertaEnCaja($cajaId)) {
                $this->redirect('caja?caja_id=' . $cajaId);
                return;
            }

            $cajaModel->abrir(Session::get('user_id'), $monto, $cajaId);
            Audit::log('APERTURA_CAJA', 'caja_sesiones', 0, "Monto inicial: $monto en caja $cajaId");
            
            $this->redirect('caja?caja_id=' . $cajaId);
        }
    }

    public function movimiento() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            
            $tipo = $_POST['tipo']; // INGRESO, EGRESO
            $monto = floatval($_POST['monto']);
            $desc = trim($_POST['descripcion']);
            $sesionId = $_POST['sesion_id'];

            if ($monto <= 0) {
                $this->redirect('caja?error=monto_invalido');
                return;
            }

            $cajaModel = new Caja();
            $sesion = $cajaModel->getSesionById($sesionId);
            if (!$sesion || $sesion->estado !== 'ABIERTA') {
                $this->redirect('caja?error=sesion_no_abierta');
                return;
            }
            if ((int)$sesion->usuario_id !== (int)Session::get('user_id')
                && strtoupper((string)Session::get('user_role')) !== 'ADMIN') {
                $this->redirect('caja?error=acceso_denegado');
                return;
            }
            $cajaModel->registrarMovimiento($sesionId, $tipo, $monto, $desc, Session::get('user_id'));
            
            Audit::log('MOVIMIENTO_CAJA', 'caja_movimientos', 0, "$tipo: $monto - $desc");
            $this->redirect('caja?caja_id=' . $sesion->caja_id . '&success=movimiento_ok');
        }
    }

    public function cerrar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            
            $sesionId = $_POST['sesion_id'];
            $montoFisico = floatval($_POST['monto_fisico']); // Lo que contó el cajero
            
            $cajaModel = new Caja();
            $sesion = $cajaModel->getSesionById($sesionId);
            if (!$sesion || $sesion->estado !== 'ABIERTA') {
                $this->redirect('caja?error=sesion_no_abierta');
                return;
            }
            if ((int)$sesion->usuario_id !== (int)Session::get('user_id')
                && strtoupper(Session::get('user_role')) !== 'ADMIN') {
                $this->redirect('dashboard?error=acceso_denegado');
                return;
            }

            $resultado = $cajaModel->cerrarSesion($sesionId, $montoFisico);
            
            $detalle = "Físico: $montoFisico. Diferencia: " . $resultado['diferencia'];
            if ((int)$sesion->usuario_id !== (int)Session::get('user_id')) {
                $detalle .= ". Cierre administrativo por usuario " . Session::get('user_id');
            }
            Audit::log('CIERRE_CAJA', 'caja_sesiones', $sesionId, $detalle);
            
            // Redirigir a vista de reporte final
            $this->redirect('caja/reporte/' . $sesionId);
        }
    }
    
    public function reporte($id) {
        $cajaModel = new Caja();
        $sesion = $cajaModel->getSesionById($id);
        
        // Validar que sea mi sesión o soy admin
        if ($sesion->usuario_id != Session::get('user_id') && Session::get('user_role') !== 'ADMIN') {
            $this->redirect('dashboard');
            return;
        }

        $movimientos = $cajaModel->getMovimientos($id);
        $resumenPagos = $cajaModel->getResumenPagos($id);

        // Solo lectura: nombre del cajero para el documento de cierre impreso.
        require_once APP_PATH . '/models/Usuario.php';
        $cajero = (new Usuario())->getById($sesion->usuario_id);

        $this->view('caja/reporte_cierre', [
            'sesion' => $sesion,
            'movimientos' => $movimientos,
            'pagos' => $resumenPagos,
            'cajeroNombre' => $cajero ? (string)($cajero->nombre_completo ?: $cajero->usuario) : ''
        ]);
    }

    public function actualizar_pago() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            
            $ventaId = $_POST['venta_id'];
            $nuevoMetodo = $_POST['nuevo_metodo_pago'];
            $sesionId = $_POST['sesion_id'];

            $cajaModel = new Caja();
            $sesion = $cajaModel->getSesionById($sesionId);
            if (!$sesion || $sesion->estado !== 'ABIERTA') {
                $this->redirect('caja?error=sesion_no_abierta');
                return;
            }
            if ((int)$sesion->usuario_id !== (int)Session::get('user_id')
                && strtoupper((string)Session::get('user_role')) !== 'ADMIN') {
                $this->redirect('caja?error=acceso_denegado');
                return;
            }
            if ($cajaModel->actualizarMedioPago($ventaId, $nuevoMetodo, $sesionId)) {
                $this->redirect('caja?caja_id=' . $sesion->caja_id . '&success=pago_actualizado');
            } else {
                $this->redirect('caja?caja_id=' . $sesionId . '&error=error_actualizar_pago');
            }
        }
    }

    public function historial() {
        $cajaModel = new Caja();
        
        // Filtros
        $filtros = [
            'fecha_inicio' => $_GET['fecha_inicio'] ?? date('Y-m-d', strtotime('-30 days')),
            'fecha_fin' => $_GET['fecha_fin'] ?? date('Y-m-d'),
            'usuario_id' => $_GET['usuario_id'] ?? '',
            'caja_id' => $_GET['caja_id'] ?? '',
            'limit' => 100
        ];

        $historial = $cajaModel->getHistorialSesiones($filtros);
        
        // Datos para selectores
        $cajas = $cajaModel->getAllCajas();
        
        require_once APP_PATH . '/models/Usuario.php';
        $usuarioModel = new Usuario();
        $usuarios = $usuarioModel->getAll();

        $this->view('caja/historial', [
            'historial' => $historial,
            'filtros' => $filtros,
            'cajas' => $cajas,
            'usuarios' => $usuarios
        ]);
    }
}
