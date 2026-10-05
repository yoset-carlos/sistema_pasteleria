<?php
// app/config/config.php

// URL base del proyecto (dinámico para funcionar local y en hosting)
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$basePath = isset($_SERVER['SCRIPT_NAME']) ? rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') : '';
define('BASE_URL', $protocol . '://' . $host . $basePath);

// Base de datos
$env = static function (string $name, string $default = ''): string {
    $value = getenv($name);
    return $value === false ? $default : $value;
};

define('DB_HOST', $env('DB_HOST', 'localhost'));
define('DB_USER', $env('DB_USER', 'root'));
define('DB_PASS', $env('DB_PASS'));
define('DB_NAME', $env('DB_NAME', 'venami'));
define('DB_CHARSET', $env('DB_CHARSET', 'utf8mb4'));

// Zona horaria
date_default_timezone_set('America/Lima');

// Directorios
define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEW_PATH', APP_PATH . '/views');
define('PUBLIC_PATH', ROOT_PATH . '/public');

// Configuración API SUNAT (Facturación electrónica - Kodevo)
// URL base de la API
define('SUNAT_API_URL', 'https://api.adminsaunatropical.com/api/v1');

// Autenticación: X-Api-Key + X-Api-Secret (NO Bearer Token)
define('SUNAT_API_KEY',    $env('SUNAT_API_KEY'));
define('SUNAT_API_SECRET', $env('SUNAT_API_SECRET'));

// (Mantenemos el token viejo como fallback temporal durante la migración)
define('SUNAT_API_TOKEN', $env('SUNAT_API_TOKEN'));

define('SUNAT_COMPANY_ID', 1); // ID de la empresa en la API

// Configuración API Factiliza (DNI/RUC)
define('FACTILIZA_API_URL',   'https://api.factiliza.com/v1');
define('FACTILIZA_API_TOKEN', $env('FACTILIZA_API_TOKEN'));
