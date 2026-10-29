<?php
// app/config/config.php

// URL base del proyecto (dinámico para funcionar local y en hosting)
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$basePath = isset($_SERVER['SCRIPT_NAME']) ? rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') : '';
define('BASE_URL', $protocol . '://' . $host . $basePath);

// Base de datos
$localSecrets = is_file(__DIR__ . '/secrets.local.php')
    ? require __DIR__ . '/secrets.local.php' : [];
$envPath = dirname(__DIR__, 2) . '/.env';
$envFile = is_file($envPath) ? @parse_ini_file($envPath, false, INI_SCANNER_RAW) : [];
if ($envFile === false) {
    throw new RuntimeException('No se pudo leer la configuración privada del entorno.');
}
foreach (['DB_HOST', 'DB_USER', 'DB_PASS', 'DB_NAME', 'SUNAT_API_URL', 'SUNAT_API_KEY', 'SUNAT_API_SECRET', 'SUNAT_API_TOKEN', 'FACTILIZA_API_URL', 'FACTILIZA_API_TOKEN'] as $name) {
    $fromEnvironment = getenv($name);
    define($name, $fromEnvironment !== false ? $fromEnvironment : ($envFile[$name] ?? $localSecrets[$name] ?? ''));
}
define('DB_CHARSET', 'utf8mb4');

// Zona horaria
date_default_timezone_set('America/Lima');

// Directorios
define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEW_PATH', APP_PATH . '/views');
define('PUBLIC_PATH', ROOT_PATH . '/public');

// Configuración API SUNAT (Facturación electrónica - Kodevo)
// URL base de la API

// Autenticación: X-Api-Key + X-Api-Secret (NO Bearer Token)

// (Mantenemos el token viejo como fallback temporal durante la migración)

define('SUNAT_COMPANY_ID', 1); // ID de la empresa en la API

// Configuración API Factiliza (DNI/RUC)
