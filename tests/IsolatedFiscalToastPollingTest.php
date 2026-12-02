<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/config.php';
if (DB_NAME !== 'sistemap_security_test_20261028') throw new RuntimeException('Configure la base sintética en .env antes de ejecutar esta prueba.');
require_once APP_PATH . '/core/Database.php';
require_once APP_PATH . '/core/Model.php';
require_once APP_PATH . '/models/NotificacionFacturacion.php';

$db = Database::getInstance();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'sistemap_security_test_20261028') {
    throw new RuntimeException('La prueba se negó a usar una base que no es aislada.');
}

$modelo = new NotificacionFacturacion();
$cursor = $modelo->ultimoId();
$ids = [];
try {
    foreach ([['document.sent', 'ACEPTADO'], ['document.rejected', 'RECHAZADO']] as [$evento, $estado]) {
        $stmt = $db->prepare(
            'INSERT INTO notificaciones_facturacion
             (fingerprint, evento, tipo_documento, documento_externo_id, sunat_estado, mensaje)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([hash('sha256', uniqid('toast-synthetic-', true)), $evento, '03', 987654323, $estado, 'Prueba sintética']);
        $ids[] = (int)$db->lastInsertId();
    }
    $nuevas = $modelo->nuevasDesde($cursor);
    if (count($nuevas) !== 2 || (int)$nuevas[0]->id !== $ids[0]
        || (int)$nuevas[1]->id !== $ids[1]
        || $nuevas[0]->sunat_estado !== 'ACEPTADO'
        || $nuevas[1]->sunat_estado !== 'RECHAZADO'
        || $modelo->ultimoId() !== $ids[1]) {
        throw new RuntimeException('La consulta incremental no devolvió aceptación y rechazo en orden.');
    }
    if ($modelo->nuevasDesde($ids[1]) !== []) {
        throw new RuntimeException('La consulta incremental repitió alertas ya recibidas.');
    }
    echo "IsolatedFiscalToastPolling: OK (aceptada, rechazada, cursor sin duplicados)\n";
} finally {
    foreach ($ids as $id) {
        $db->prepare('DELETE FROM notificaciones_facturacion WHERE id = ?')->execute([$id]);
    }
}
