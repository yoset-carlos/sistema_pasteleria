<?php

require_once APP_PATH . '/core/WebhookFacturacion.php';
require_once APP_PATH . '/core/SunatService.php';
require_once APP_PATH . '/models/Venta.php';
require_once APP_PATH . '/models/NotificacionFacturacion.php';

class WebhooksController extends Controller
{
    /** Endpoint público: POST /webhooks/facturacion */
    public function facturacion(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->responder(405, ['success' => false, 'message' => 'Método no permitido.']);
        }

        $contentLength = filter_var($_SERVER['CONTENT_LENGTH'] ?? null, FILTER_VALIDATE_INT);
        if ($contentLength !== false && $contentLength !== null && $contentLength > 65536) {
            $this->responder(413, ['success' => false, 'message' => 'Webhook demasiado grande.']);
        }

        $cuerpo = file_get_contents('php://input');
        if (is_string($cuerpo) && strlen($cuerpo) > 65536) {
            $this->responder(413, ['success' => false, 'message' => 'Webhook demasiado grande.']);
        }
        $firma = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
        if (!is_string($cuerpo) || !is_string($firma)) {
            $this->responder(400, ['success' => false, 'message' => 'Solicitud inválida.']);
        }

        $sunat = new SunatService();
        if (!$sunat->verificarFirmaWebhook($cuerpo, $firma)) {
            error_log('Webhook de facturación rechazado: firma inválida.');
            $this->responder(401, ['success' => false, 'message' => 'Firma inválida.']);
        }

        try {
            $evento = WebhookFacturacion::interpretar($cuerpo);
            $db = Database::getInstance();
            $db->beginTransaction();

            $externalId = $evento['tipo'] . '_' . $evento['documento_id'];
            $stmt = $db->prepare('SELECT id, sunat_estado FROM ventas WHERE sunat_external_id = ? FOR UPDATE');
            $stmt->execute([$externalId]);
            $ventasVinculadas = $stmt->fetchAll();
            if (count($ventasVinculadas) > 1) {
                throw new RuntimeException('Documento externo vinculado a varias ventas; requiere conciliación.');
            }
            $venta = $ventasVinculadas[0] ?? null;
            $notificaciones = new NotificacionFacturacion();
            $creada = $notificaciones->registrar($evento, $venta ? (int)$venta->id : null);

            if ($creada && $venta) {
                // Una entrega retrasada no puede regresar un documento aceptado
                // a pendiente/rechazado. Las ventas y la caja quedan intactas.
                $previo = strtoupper((string)$venta->sunat_estado);
                if ($previo !== 'ACEPTADO' || $evento['estado'] === 'ACEPTADO') {
                    $update = $db->prepare('UPDATE ventas SET sunat_estado = ?, sunat_mensaje = ? WHERE id = ?');
                    $update->execute([$evento['estado'], $evento['mensaje'], (int)$venta->id]);
                }
            }
            $db->commit();
        } catch (InvalidArgumentException $e) {
            $this->responder(422, ['success' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('No se pudo procesar webhook de facturación: ' . $e->getMessage());
            $this->responder(503, ['success' => false, 'message' => 'No se pudo registrar el webhook.']);
        }

        // No se llama a SUNAT ni se reenvía nada desde un webhook.
        $this->responder(204, null);
    }

    private function responder(int $status, ?array $body): void
    {
        http_response_code($status);
        if ($body !== null) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        exit;
    }
}
