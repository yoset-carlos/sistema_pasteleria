<?php
// app/controllers/TicketController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Venta.php';
require_once APP_PATH . '/models/Configuracion.php';

class TicketController extends Controller {

    public function __construct() {
        Session::requireLogin();
    }

    // TICKET DE VENTA (CLIENTE)
    public function venta($id) {
        $ventaModel = new Venta();
        $configModel = new Configuracion();
        
        $venta = $ventaModel->getById($id);
        if (!$venta) die("Venta no encontrada");
        
        $detalles = $ventaModel->getDetalles($id);
        $pagos = $ventaModel->getPagos($id);
        $empresa = $configModel->get();
        
        $this->view('tickets/venta_80mm', [
            'venta' => $venta,
            'detalles' => $detalles,
            'pagos' => $pagos,
            'empresa' => $empresa
        ]);
    }

    // TICKET COMANDA (COCINA)
    public function comanda($pedidoId) {
        $db = Database::getInstance();
        
        // Cabecera Pedido
        $sql = "SELECT p.*, m.nombre as mesa_nombre, u.nombre_completo 
                FROM pedidos_temporales p 
                JOIN mesas m ON p.mesa_id = m.id 
                JOIN usuarios u ON p.usuario_id = u.id 
                WHERE p.id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$pedidoId]);
        $pedido = $stmt->fetch();
        
        if(!$pedido) die("Pedido no encontrado");

        // Objeto mesa y usuario para la vista
        $mesa = (object)['nombre' => $pedido->mesa_nombre];
        $usuario = (object)['nombre_completo' => $pedido->nombre_completo];

        // Detalles (Aquí idealmente filtraríamos solo los recién agregados si tuviéramos un lote,
        // pero por ahora imprimimos el pedido completo o asumimos que se gestiona por lotes).
        // Para evitar reimprimir lo viejo, en un sistema real se usa un campo 'impreso=0'.
        // Vamos a filtrar los que tengan comanda_enviada=0 (si lo actualizamos despues)
        // Ojo: En PosController insertamos comanda_enviada=0.
        
        $sqlDet = "SELECT pd.*, prod.nombre, c.nombre as categoria_nombre, c.tipo_negocio 
                   FROM pedido_detalles pd 
                   JOIN productos prod ON pd.producto_id = prod.id 
                   JOIN categorias c ON prod.categoria_id = c.id
                   WHERE pd.pedido_id = ? AND pd.comanda_enviada = 0";
        $stmtDet = $db->prepare($sqlDet);
        $stmtDet->execute([$pedidoId]);
        $detalles = $stmtDet->fetchAll();

        // Si no hay nuevos, imprimir todo por si es reimpresión (fallback)
        if(empty($detalles)) {
             $sqlDet = "SELECT pd.*, prod.nombre, c.nombre as categoria_nombre, c.tipo_negocio 
                   FROM pedido_detalles pd 
                   JOIN productos prod ON pd.producto_id = prod.id 
                   JOIN categorias c ON prod.categoria_id = c.id
                   WHERE pd.pedido_id = ?";
             $stmtDet = $db->prepare($sqlDet);
             $stmtDet->execute([$pedidoId]);
             $detalles = $stmtDet->fetchAll();
        } else {
            // Marcar como impresos
            $db->prepare("UPDATE pedido_detalles SET comanda_enviada = 1 WHERE pedido_id = ? AND comanda_enviada = 0")->execute([$pedidoId]);
        }

        $this->view('tickets/comanda_80mm', [
            'pedido' => $pedido,
            'mesa' => $mesa,
            'usuario' => $usuario,
            'detalles' => $detalles
        ]);
    }
    // TICKET COMANDA VENTA (COCINA DESDE POS)
    public function comanda_venta($ventaId) {
        $ventaModel = new Venta();
        
        $venta = $ventaModel->getById($ventaId);
        if (!$venta) die("Venta no encontrada");
        
        $detalles = $ventaModel->getDetalles($ventaId);
        
        $sunat_pdf = $_GET['sunat_pdf'] ?? null;
        
        $this->view('tickets/comanda_venta_80mm', [
            'venta' => $venta,
            'detalles' => $detalles,
            'sunat_pdf' => $sunat_pdf
        ]);
    }

    // PROXY PARA DESCARGAR DOCUMENTOS DE SUNAT (PDF, XML, CDR)
    public function proxy_sunat($ventaId, $tipoDoc = 'pdf') {
        $ventaModel = new Venta();
        $venta = $ventaModel->getById($ventaId);
        
        if (!$venta || empty($venta->sunat_external_id)) {
            die("Documento SUNAT no encontrado para esta venta.");
        }

        // El ID guardado tiene el formato: 01_123 (Factura) o 03_123 (Boleta)
        $parts = explode('_', $venta->sunat_external_id);
        if (count($parts) !== 2) {
            die("Formato de ID SUNAT inválido en base de datos.");
        }

        $tipoComprobante = $parts[0]; // 01 o 03
        $apiId = $parts[1];
        
        $resource = ($tipoComprobante === '01') ? 'facturas' : 'boletas';
        
        $endpoint = "/{$resource}/{$apiId}/{$tipoDoc}";
        if ($tipoDoc === 'pdf') {
            $format = $_GET['format'] ?? 'ticket-80';
            if ($format === '80mm') {
                $format = 'ticket-80';
            } elseif ($format === '58mm') {
                $format = 'ticket-58';
            }
            $endpoint .= "?format={$format}";
        }

        // Cargar credenciales desde BD
        $urlBase = null;
        $key = null;
        $secret = null;
        
        try {
            $db = Database::getInstance();
            $stmt = $db->query("SELECT sunat_api_url, sunat_api_key, sunat_api_secret FROM configuracion LIMIT 1");
            $config = $stmt->fetch();
            if ($config) {
                $urlBase = $config->sunat_api_url ?? null;
                $key = $config->sunat_api_key ?? null;
                $secret = $config->sunat_api_secret ?? null;
            }
        } catch (\Exception $e) {}

        $urlBase = $urlBase ?: (defined('SUNAT_API_URL') ? SUNAT_API_URL : 'https://apisunatv2.kodevo.es/api/v1');
        $key = $key ?: (defined('SUNAT_API_KEY') ? SUNAT_API_KEY : '');
        $secret = $secret ?: (defined('SUNAT_API_SECRET') ? SUNAT_API_SECRET : '');

        // Si la urlBase ya termina en /v1, no duplicarlo. Si no termina en /v1, agregarlo.
        $urlBaseTrimmed = rtrim($urlBase, '/');
        if (substr($urlBaseTrimmed, -3) !== '/v1') {
            $url = $urlBaseTrimmed . '/v1' . $endpoint;
        } else {
            $url = $urlBaseTrimmed . $endpoint;
        }
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'X-Api-Key: '    . $key,
                'X-Api-Secret: ' . $secret,
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        
        $content = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($httpCode == 200) {
            if ($tipoDoc === 'pdf') {
                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; filename="documento_sunat_venta_'.$ventaId.'.pdf"');
            } elseif ($tipoDoc === 'xml') {
                header('Content-Type: application/xml');
                header('Content-Disposition: attachment; filename="documento_sunat_venta_'.$ventaId.'.xml"');
            } elseif ($tipoDoc === 'cdr') {
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="cdr_sunat_venta_'.$ventaId.'.zip"');
            }
            echo $content;
        } else {
            $errorData = json_decode($content, true);
            $msg = $errorData['message'] ?? "Código HTTP: " . $httpCode;
            die("Error al descargar el documento de SUNAT: " . $msg);
        }
    }
}
