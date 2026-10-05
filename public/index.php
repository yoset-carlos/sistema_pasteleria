<?php
// public/index.php

require_once '../app/config/config.php';

// Autocarga simple (o require manual de core)
require_once '../app/core/Database.php';
require_once '../app/core/Controller.php';
require_once '../app/core/Model.php';
require_once '../app/core/Router.php';
require_once '../app/core/Session.php';

// Iniciar sesión
Session::init();

// Enrutamiento básico
$router = new Router();
$router->dispatch();
