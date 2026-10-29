<?php

// Punto de entrada del sistema MVC. Las rutas se resuelven desde este archivo,
// independientemente del directorio desde el que se invoque PHP.
$appPath = dirname(__DIR__) . '/app';

require_once $appPath . '/config/config.php';
require_once $appPath . '/core/Database.php';
require_once $appPath . '/core/Controller.php';
require_once $appPath . '/core/Model.php';
require_once $appPath . '/core/Router.php';
require_once $appPath . '/core/Session.php';

Session::init();

$router = new Router();
$router->dispatch();
