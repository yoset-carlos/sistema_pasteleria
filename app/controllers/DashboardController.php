<?php
// app/controllers/DashboardController.php

require_once APP_PATH . '/core/Auth.php';

class DashboardController extends Controller {

    public function __construct() {
        // Proteger todo el controlador
        Session::requireLogin();
    }

    public function index() {
        require_once APP_PATH . '/models/Reporte.php';
        require_once APP_PATH . '/models/Caja.php';

        $db = Database::getInstance();
        $reporteModel = new Reporte();
        $cajaModel = new Caja();
        $rol = (string)Session::get('user_role');
        $puedeCaja = Auth::hasModuleAccess('caja.acceso');
        $puedeReportes = Auth::hasModuleAccess('reportes.acceso') && $rol !== 'MOZO';
        $puedeInventario = Auth::hasModuleAccess('inventario.acceso') && $rol !== 'MOZO';
        $puedeFacturacion = Auth::hasPermission('facturacion.emitir_externa') || Auth::hasPermission('facturacion.anular');
        $puedeEmitirExterna = Auth::hasPermission('facturacion.emitir_externa');
        $hoy = date('Y-m-d');
        $inicioSemana = date('Y-m-d', strtotime('-6 days'));

        $ventasHoy = $puedeReportes ? $db->query("SELECT COALESCE(SUM(total), 0) AS total, COUNT(*) AS cantidad
            FROM ventas WHERE estado = 'PAGADA' AND DATE(fecha_emision) = CURDATE()")->fetch() : null;
        $ventasMes = $puedeReportes ? $db->query("SELECT COALESCE(SUM(total), 0) AS total
            FROM ventas WHERE estado = 'PAGADA' AND DATE(fecha_emision) >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetch() : null;
        $ventasExternasHoy = $puedeReportes ? (float)$db->query("SELECT COALESCE(SUM(total), 0) FROM ventas
            WHERE origen = 'EXTERNA' AND estado = 'PAGADA' AND DATE(fecha_emision) = CURDATE()")->fetchColumn() : 0.0;
        $mesas = $db->query("SELECT COUNT(*) AS total,
                COALESCE(SUM(estado = 'OCUPADA'), 0) AS ocupadas
            FROM mesas WHERE activa = 1")->fetch();
        $pedidosAbiertos = (int)$db->query("SELECT COUNT(*) FROM pedidos_temporales WHERE estado = 'ABIERTO'")->fetchColumn();
        $comandasPendientes = (int)$db->query("SELECT COUNT(*)
            FROM pedido_detalles pd
            JOIN pedidos_temporales pt ON pt.id = pd.pedido_id
            WHERE pt.estado = 'ABIERTO' AND pd.comanda_enviada = 0")->fetchColumn();
        $documentosEnProceso = $puedeFacturacion ? (int)$db->query("SELECT COUNT(*) FROM ventas
            WHERE sunat_external_id IS NOT NULL
              AND COALESCE(sunat_estado, '') NOT IN ('ACEPTADO', 'ANULADO')")->fetchColumn() : 0;
        $stockBajo = $puedeInventario ? $db->query("SELECT id, nombre, stock_actual, stock_minimo
            FROM productos
            WHERE control_stock = 'MANUAL' AND estado = 1 AND stock_actual <= stock_minimo
            ORDER BY stock_actual ASC, nombre ASC
            LIMIT 6")->fetchAll() : [];

        $ventasPorDiaRaw = $puedeReportes ? $reporteModel->getVentasPorDia($inicioSemana, $hoy) : [];
        $ventasPorDiaIndexadas = [];
        foreach ($ventasPorDiaRaw as $ventaDia) {
            $ventasPorDiaIndexadas[$ventaDia->fecha] = (float)$ventaDia->total;
        }
        $ventasSemana = [];
        for ($dias = 6; $dias >= 0; $dias--) {
            $fecha = date('Y-m-d', strtotime("-{$dias} days"));
            $ventasSemana[] = [
                'fecha' => $fecha,
                'etiqueta' => $dias === 0 ? 'Hoy' : date('d/m', strtotime($fecha)),
                'total' => $ventasPorDiaIndexadas[$fecha] ?? 0.0,
            ];
        }

        $mediosPago = $puedeReportes ? $reporteModel->getVentasPorMetodoPago($hoy, $hoy) : [];
        $topProductos = $puedeReportes ? array_slice($reporteModel->getTopProductos($hoy, $hoy), 0, 5) : [];
        $cajasAbiertas = $puedeCaja ? array_values(array_filter($cajaModel->getAllCajas(), function ($caja) use ($cajaModel) {
            return $cajaModel->getSesionAbiertaEnCaja($caja->id) !== false;
        })) : [];
        $sesionPropia = $puedeCaja && $rol === 'CAJERO' ? $cajaModel->getSesionAbierta((int)Session::get('user_id')) : null;
        $rendicionPropia = $sesionPropia ? Caja::calcularRendicion($sesionPropia, $cajaModel->getResumenSesion($sesionPropia->id)) : null;

        $data = [
            'user' => Session::get('user_name'),
            'rol' => Session::get('user_role'),
            'puede_caja' => $puedeCaja,
            'puede_reportes' => $puedeReportes,
            'puede_inventario' => $puedeInventario,
            'puede_facturacion' => $puedeFacturacion,
            'puede_emitir_externa' => $puedeEmitirExterna,
            'sesion_propia' => $sesionPropia,
            'rendicion_propia' => $rendicionPropia,
            'hoy' => $hoy,
            'ventas_hoy' => (float)($ventasHoy->total ?? 0),
            'cantidad_ventas_hoy' => (int)($ventasHoy->cantidad ?? 0),
            'ticket_promedio' => !empty($ventasHoy->cantidad) ? (float)$ventasHoy->total / (int)$ventasHoy->cantidad : 0.0,
            'ventas_mes' => (float)($ventasMes->total ?? 0),
            'ventas_externas_hoy' => $ventasExternasHoy,
            'mesas_ocupadas' => (int)($mesas->ocupadas ?? 0),
            'mesas_total' => (int)($mesas->total ?? 0),
            'pedidos_abiertos' => $pedidosAbiertos,
            'comandas_pendientes' => $comandasPendientes,
            'documentos_en_proceso' => $documentosEnProceso,
            'stock_bajo' => $stockBajo,
            'ventas_semana' => $ventasSemana,
            'medios_pago' => $mediosPago,
            'top_productos' => $topProductos,
            'cajas_abiertas' => $cajasAbiertas,
        ];
        
        $this->view('dashboard/index', $data);
    }
}
