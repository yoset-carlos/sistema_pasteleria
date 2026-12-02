<?php

const SECURITY_TEST_DB_INSUMOS = 'sistemap_security_test_20261028';

require_once dirname(__DIR__) . '/app/config/config.php';
if (DB_NAME !== 'sistemap_security_test_20261028') throw new RuntimeException('Configure la base sintética en .env antes de ejecutar esta prueba.');
require_once APP_PATH . '/core/Database.php';
require_once APP_PATH . '/core/Model.php';
require_once APP_PATH . '/models/Insumo.php';

$db = Database::getInstance();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== SECURITY_TEST_DB_INSUMOS) {
    throw new RuntimeException('La prueba se negó a usar una base que no es aislada.');
}
$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};
$cleanup = static function () use ($db): void {
    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    $db->exec('DELETE FROM kardex_insumos');
    $db->exec('DELETE FROM insumos');
    $db->exec('DELETE FROM usuarios');
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
};

try {
    $cleanup();
    $db->prepare("INSERT INTO usuarios (nombre_completo, usuario, password, rol, estado) VALUES (?, ?, ?, 'CAJERO', 1)")
        ->execute(['Usuario de prueba', 'security_test_inventory', password_hash('synthetic-password', PASSWORD_DEFAULT)]);
    $userId = (int)$db->lastInsertId();
    $db->prepare('INSERT INTO insumos (nombre, unidad_medida, stock_actual, stock_minimo, costo_promedio, estado) VALUES (?, ?, 2, 1, 3, 1)')
        ->execute(['Insumo sintético', 'kg']);
    $insumoId = (int)$db->lastInsertId();

    $model = new Insumo();
    $assert($model->registrarCompra($insumoId, 2.0, 10.0, $userId), 'La compra sintética debía registrarse.');
    $stmt = $db->prepare('SELECT stock_actual, costo_promedio FROM insumos WHERE id = ?');
    $stmt->execute([$insumoId]);
    $insumo = $stmt->fetch();
    $assert((float)$insumo->stock_actual === 4.0, 'El stock del insumo debía aumentar.');
    $assert((float)$insumo->costo_promedio === 4.0, 'El costo promedio ponderado debía actualizarse.');
    $assert((int)$db->query('SELECT COUNT(*) FROM kardex_insumos')->fetchColumn() === 1, 'Debía existir un movimiento de kardex.');

    $invalid = false;
    try {
        $model->registrarCompra($insumoId, 0.0, 1.0, $userId);
    } catch (InvalidArgumentException $e) {
        $invalid = true;
    }
    $assert($invalid, 'Una compra sin cantidad debía rechazarse.');
    echo "IsolatedInsumoPurchase: OK\n";
} finally {
    $cleanup();
}
