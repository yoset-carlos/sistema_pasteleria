<?php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/models/NotificacionFacturacion.php';

class NotificacionesController extends Controller
{
    public function __construct()
    {
        Session::requireLogin();
        Auth::requireRole('ADMIN');
    }

    public function index(): void
    {
        $this->view('notificaciones/index', ['notificaciones' => (new NotificacionFacturacion())->listar()]);
    }

    public function nuevas(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            http_response_code(405);
            exit;
        }
        $ultimoId = $this->leerCursor();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($this->datosDesde(new NotificacionFacturacion(), $ultimoId), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function eventos(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            http_response_code(405);
            exit;
        }
        $ultimoId = $this->leerCursor();
        $modelo = new NotificacionFacturacion();

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, private');
        header('X-Accel-Buffering: no');
        header('X-Content-Type-Options: nosniff');
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        while (ob_get_level() > 0 && ob_end_flush()) {}
        echo "retry: 500\nevent: listo\ndata: {}\n\n";
        flush();

        $inicio = microtime(true);
        $ultimoLatido = $inicio;
        while (microtime(true) - $inicio < 20 && !connection_aborted()) {
            if ($modelo->ultimoId() > $ultimoId) {
                $datos = $this->datosDesde($modelo, $ultimoId);
                if ($datos['notificaciones'] !== []) {
                    echo "event: notificaciones\n";
                    echo 'data: ' . json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                    flush();
                    return;
                }
            }
            if (microtime(true) - $ultimoLatido >= 5) {
                echo ": latido\n\n";
                flush();
                $ultimoLatido = microtime(true);
            }
            usleep(500000);
        }
    }

    private function leerCursor(): int
    {
        $ultimoId = filter_input(INPUT_GET, 'desde', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($ultimoId === false || $ultimoId === null) {
            http_response_code(400);
            exit;
        }
        return $ultimoId;
    }

    private function datosDesde(NotificacionFacturacion $modelo, int $ultimoId): array
    {
        $nuevas = [];
        foreach ($modelo->nuevasDesde($ultimoId) as $notificacion) {
            $nuevas[] = [
                'id' => (int)$notificacion->id,
                'evento' => (string)$notificacion->evento,
                'tipo' => (string)$notificacion->tipo_documento,
                'estado' => (string)$notificacion->sunat_estado,
                'serie' => (string)($notificacion->serie ?? ''),
                'correlativo' => (string)($notificacion->correlativo ?? ''),
                'vigente' => $notificacion->venta_id === null
                    || strtoupper((string)$notificacion->venta_sunat_estado) === (
                        (string)$notificacion->evento === 'document.timeout_sunat'
                            ? 'PENDIENTE' : strtoupper((string)$notificacion->sunat_estado)
                    ),
            ];
        }
        return ['notificaciones' => $nuevas, 'sin_leer' => $modelo->contarPendientes()];
    }

    public function marcar_leida($id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !ctype_digit((string)$id) || (int)$id < 1) {
            http_response_code(405);
            exit('Solicitud inválida.');
        }
        Csrf::verify($_POST['csrf_token'] ?? '');
        (new NotificacionFacturacion())->marcarLeida((int)$id);
        $this->redirect('notificaciones');
    }
}
