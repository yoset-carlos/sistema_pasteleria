<?php

require_once dirname(__DIR__) . '/app/core/LoginThrottle.php';
define('APP_PATH', dirname(__DIR__) . '/app');

$username = 'auditoria_' . bin2hex(random_bytes(12));
$ip = '192.0.2.197';
$directory = APP_PATH . '/runtime/login-throttle';
$accountPath = $directory . DIRECTORY_SEPARATOR . 'account_'
    . hash('sha256', mb_strtolower($username) . '|' . $ip);
$ipPath = $directory . DIRECTORY_SEPARATOR . 'ip_' . hash('sha256', $ip);

try {
    if (LoginThrottle::isBlocked($username, $ip)) throw new RuntimeException('Bloqueo prematuro.');
    for ($attempt = 0; $attempt < 5; $attempt++) LoginThrottle::recordFailure($username, $ip);
    if (!LoginThrottle::isBlocked($username, $ip)) throw new RuntimeException('Faltó el bloqueo.');
    LoginThrottle::clear($username, $ip);
    if (LoginThrottle::isBlocked($username, $ip)) throw new RuntimeException('Faltó limpiar el bloqueo de la cuenta.');
    echo "LoginThrottle: OK\n";
} finally {
    @unlink($accountPath);
    @unlink($ipPath);
}
