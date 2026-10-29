<?php
// app/controllers/UsuariosController.php

require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Usuario.php';
require_once APP_PATH . '/core/Csrf.php';
require_once APP_PATH . '/core/Audit.php';

class UsuariosController extends Controller {

    public function __construct() {
        Auth::requireRole('ADMIN');
    }

    public function index() {
        $model = new Usuario();
        $usuarios = $model->getAll();
        $this->view('usuarios/index', ['usuarios' => $usuarios]);
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            
            $data = [
                'nombre' => trim($_POST['nombre']),
                'usuario' => trim($_POST['usuario']),
                'password' => $_POST['password'],
                'rol' => $_POST['rol']
            ];

            $model = new Usuario();
            if ($model->exists($data['usuario'])) {
                $this->redirect('usuarios/crear?error=usuario_existe');
                return;
            }

            $model->create($data['nombre'], $data['usuario'], $data['password'], $data['rol']);
            $this->redirect('usuarios?success=creado');
        } else {
            $this->view('usuarios/crear');
        }
    }

    public function nuevo() {
        $this->crear();
    }

    public function editar($id) {
        $model = new Usuario();
        $usuario = $model->getById($id);
        if (!$usuario) { http_response_code(404); exit('Usuario no encontrado.'); }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            
            $nombre = trim($_POST['nombre']);
            $rol = $_POST['rol'];
            $estado = isset($_POST['estado']) ? 1 : 0;

            // Evitar desactivarse a uno mismo si es el único admin (básico)
            if ($id == Session::get('user_id') && $estado == 0) {
                 $this->redirect('usuarios?error=auto_desactivar');
                 return;
            }

            $db = Database::getInstance();
            $db->beginTransaction();
            try {
                $model->update($id, $nombre, $rol, $estado);
                $stmt = $db->prepare('INSERT INTO usuario_permisos (usuario_id, permiso, activo, actualizado_por) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE activo = VALUES(activo), actualizado_por = VALUES(actualizado_por)');
                foreach (['facturacion.emitir_externa', 'facturacion.anular', 'caja.acceso', 'inventario.acceso', 'reportes.acceso'] as $permiso) {
                    $stmt->execute([(int)$id, $permiso, isset($_POST['permisos'][$permiso]) ? 1 : 0, (int)Session::get('user_id')]);
                }
                $db->commit();
                Audit::log('CAMBIO_PERMISOS', 'usuarios', (int)$id, 'Permisos de facturación actualizados');
            } catch (Throwable $e) {
                $db->rollBack();
                error_log('Error al actualizar permisos de usuario: ' . $e->getMessage());
                http_response_code(500);
                exit('No se pudieron guardar los cambios.');
            }
            $this->redirect('usuarios?success=actualizado');
        } else {
            $stmt = Database::getInstance()->prepare('SELECT permiso, activo FROM usuario_permisos WHERE usuario_id = ?');
            $stmt->execute([(int)$id]);
            $permisosActivos = [];
            foreach ($stmt->fetchAll() as $permiso) $permisosActivos[$permiso->permiso] = (bool)$permiso->activo;
            $this->view('usuarios/editar', ['usuario' => $usuario, 'permisosActivos' => $permisosActivos]);
        }
    }

    public function reset_password($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify($_POST['csrf_token']);
            $newPass = $_POST['password'];
            
            $model = new Usuario();
            $model->updatePassword($id, $newPass);
            $this->redirect('usuarios?success=clave_cambiada');
        } else {
            $model = new Usuario();
            $usuario = $model->getById($id);
            $this->view('usuarios/reset_password', ['usuario' => $usuario]);
        }
    }

    public function reset_totp($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ctype_digit((string)$id)) {
            http_response_code(405);
            exit('Solicitud no válida.');
        }
        Csrf::verify($_POST['csrf_token'] ?? '');
        $usuario = (new Usuario())->getById((int)$id);
        if (!$usuario) { http_response_code(404); exit('Usuario no encontrado.'); }
        $stmt = Database::getInstance()->prepare('UPDATE usuarios SET totp_habilitado = 0, totp_secreto_cifrado = NULL, totp_confirmado_en = NULL WHERE id = ?');
        $stmt->execute([(int)$id]);
        Audit::log('RESET_2FA', 'usuarios', (int)$id, 'Administrador restableció la aplicación autenticadora');
        $this->redirect('usuarios/editar/' . (int)$id . '?success=totp_reset');
    }
}
