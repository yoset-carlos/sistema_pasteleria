<?php

require_once APP_PATH . '/models/Usuario.php';
require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/core/Audit.php';
require_once APP_PATH . '/Services/TotpService.php';

class PerfilController extends Controller
{
    public function __construct() { Session::requireLogin(); }

    public function index()
    {
        $usuario = (new Usuario())->getById((int)Session::get('user_id'));
        $this->view('perfil/index', ['usuario' => $usuario, 'disponible' => TotpService::isAvailable()]);
    }

    public function activar_totp()
    {
        if (!TotpService::isAvailable()) { http_response_code(403); exit('La verificación en dos pasos está desactivada.'); }
        $usuario = (new Usuario())->getById((int)Session::get('user_id'));
        if ($usuario->totp_habilitado) $this->redirect('perfil');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token'] ?? '');
            $secret = $_SESSION['totp_setup_secret'] ?? null;
            $intentos = (int)($_SESSION['totp_setup_attempts'] ?? 0);
            if (!is_string($secret) || $intentos >= 5) $this->redirect('perfil');
            if (!TotpService::verify($secret, trim((string)($_POST['codigo'] ?? '')))) {
                $_SESSION['totp_setup_attempts'] = $intentos + 1;
                $this->view('perfil/activar_totp', ['secret' => $secret, 'error' => 'El código no coincide. Revisa la hora del dispositivo e inténtalo de nuevo.']);
                return;
            }
            $stmt = Database::getInstance()->prepare('UPDATE usuarios SET totp_habilitado = 1, totp_secreto_cifrado = ?, totp_confirmado_en = NOW() WHERE id = ?');
            $stmt->execute([TotpService::encrypt($secret), (int)$usuario->id]);
            unset($_SESSION['totp_setup_secret'], $_SESSION['totp_setup_attempts']);
            Audit::log('ALTA_2FA', 'usuarios', (int)$usuario->id, 'Aplicación autenticadora vinculada');
            $this->redirect('perfil?success=totp');
        }
        $_SESSION['totp_setup_secret'] = TotpService::newSecret();
        $_SESSION['totp_setup_attempts'] = 0;
        $this->view('perfil/activar_totp', ['secret' => $_SESSION['totp_setup_secret'], 'error' => null]);
    }

    public function desactivar_totp()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Método no permitido.'); }
        Csrf::verify($_POST['csrf_token'] ?? '');
        $usuario = (new Usuario())->getById((int)Session::get('user_id'));
        if (!$usuario->totp_habilitado || !$usuario->totp_secreto_cifrado) $this->redirect('perfil');
        $bloqueadoHasta = (int)($_SESSION['totp_disable_blocked_until'] ?? 0);
        if ($bloqueadoHasta > time()) { http_response_code(429); exit('Espera unos minutos antes de volver a intentarlo.'); }
        $secret = TotpService::decrypt($usuario->totp_secreto_cifrado);
        if (!TotpService::verify($secret, trim((string)($_POST['codigo'] ?? '')))) {
            $intentos = (int)($_SESSION['totp_disable_attempts'] ?? 0) + 1;
            $_SESSION['totp_disable_attempts'] = $intentos;
            if ($intentos >= 5) {
                $_SESSION['totp_disable_blocked_until'] = time() + 600;
                $_SESSION['totp_disable_attempts'] = 0;
            }
            $this->redirect('perfil?error=codigo');
        }
        unset($_SESSION['totp_disable_attempts'], $_SESSION['totp_disable_blocked_until']);
        $stmt = Database::getInstance()->prepare('UPDATE usuarios SET totp_habilitado = 0, totp_secreto_cifrado = NULL, totp_confirmado_en = NULL WHERE id = ?');
        $stmt->execute([(int)$usuario->id]);
        Audit::log('BAJA_2FA', 'usuarios', (int)$usuario->id, 'Aplicación autenticadora desvinculada');
        $this->redirect('perfil?success=desactivado');
    }
}
