<?php

/**
 * Prueba de integración contra la base aislada creada para seguridad.
 * Nunca se conecta a la base operativa: el nombre de destino es una barrera
 * explícita y los datos sintéticos se eliminan al terminar.
 */
const SECURITY_TEST_DB = 'sistemap_security_test_20261028';

require_once dirname(__DIR__) . '/app/config/config.php';
if (DB_NAME !== 'sistemap_security_test_20261028') throw new RuntimeException('Configure la base sintética en .env antes de ejecutar esta prueba.');
require_once APP_PATH . '/core/Database.php';
require_once APP_PATH . '/core/Model.php';
require_once APP_PATH . '/models/Venta.php';

$db = Database::getInstance();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== SECURITY_TEST_DB) {
    throw new RuntimeException('La prueba se negó a usar una base que no es aislada.');
}

$cleanup = static function () use ($db): void {
    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['kardex_productos', 'venta_pagos', 'venta_detalles', 'ventas', 'caja_sesiones', 'productos', 'categorias', 'cajas', 'usuarios', 'venta_correlativos'] as $table) {
        $db->exec("DELETE FROM `{$table}`");
    }
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
};

$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};

try {
    $cleanup();
    $db->prepare("INSERT INTO usuarios (nombre_completo, usuario, password, rol, estado) VALUES (?, ?, ?, 'CAJERO', 1)")
        ->execute(['Usuario de prueba', 'security_test_cashier', password_hash('synthetic-password', PASSWORD_DEFAULT)]);
    $userId = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO categorias (nombre, tipo_negocio, impresora_destino, estado) VALUES (?, 'PASTELERIA', 'NINGUNA', 1)")
        ->execute(['Categoría de prueba']);
    $categoryId = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO productos (categoria_id, codigo, nombre, precio_venta, control_stock, stock_actual, stock_minimo, estado) VALUES (?, ?, ?, 10.00, 'MANUAL', 5, 1, 1)")
        ->execute([$categoryId, 'SEC-001', 'Producto sintético']);
    $productId = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO cajas (nombre, estado) VALUES (?, 1)")->execute(['Caja de prueba']);
    $cashboxId = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO caja_sesiones (caja_id, usuario_id, fecha_apertura, monto_inicial, estado) VALUES (?, ?, NOW(), 0, 'ABIERTA')")
        ->execute([$cashboxId, $userId]);
    $sessionId = (int)$db->lastInsertId();

    $venta = new Venta();
    $result = $venta->registrar([
        'caja_sesion_id' => $sessionId,
        'origen' => 'POS',
        'usuario_id' => $userId,
        'cliente_nombre' => 'CLIENTE SINTETICO',
        'cliente_documento' => '00000000',
        'tipo_comprobante' => 'TICKET',
        'serie' => null,
        'subtotal' => 20.00,
        'igv' => 0.00,
        'total' => 20.00,
        'items' => [['id' => $productId, 'cantidad' => 2, 'precio' => 10.00, 'nota' => '']],
        'pagos' => [['metodo' => 'EFECTIVO', 'monto' => 20.00]],
    ]);
    $assert(!empty($result['success']), 'La venta sintética debía registrarse.');
    $assert(($result['ticket'] ?? '') === '00000001', 'El primer correlativo sintético debía ser 00000001.');
    $stockStmt = $db->prepare('SELECT stock_actual FROM productos WHERE id = ?');
    $stockStmt->execute([$productId]);
    $assert((float)$stockStmt->fetchColumn() === 3.0, 'El stock debía descontarse de forma atómica.');
    $assert((int)$db->query('SELECT COUNT(*) FROM venta_detalles')->fetchColumn() === 1, 'Debía existir un detalle de venta.');

    $insufficient = $venta->registrar([
        'caja_sesion_id' => $sessionId,
        'origen' => 'POS',
        'usuario_id' => $userId,
        'cliente_nombre' => 'CLIENTE SINTETICO',
        'cliente_documento' => '00000000',
        'tipo_comprobante' => 'TICKET',
        'serie' => null,
        'subtotal' => 40.00,
        'igv' => 0.00,
        'total' => 40.00,
        'items' => [['id' => $productId, 'cantidad' => 4, 'precio' => 10.00, 'nota' => '']],
        'pagos' => [['metodo' => 'EFECTIVO', 'monto' => 40.00]],
    ]);
    $assert(empty($insufficient['success']), 'La venta sin stock suficiente debía fallar.');
    $assert((int)$db->query('SELECT COUNT(*) FROM ventas')->fetchColumn() === 1, 'Una venta fallida no debía persistir.');

    echo "IsolatedSaleFlow: OK\n";
} finally {
    $cleanup();
}
