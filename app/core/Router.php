<?php
// app/core/Router.php

class Router {
    public function dispatch() {
        $url = $_GET['url'] ?? 'auth/login';
        $url = rtrim($url, '/');
        $urlParts = explode('/', $url);

        $controllerName = ucfirst($urlParts[0]) . 'Controller';
        $methodName = $urlParts[1] ?? 'index';

        $controllerFile = APP_PATH . '/controllers/' . $controllerName . '.php';

        if (file_exists($controllerFile)) {
            require_once $controllerFile;
            $controller = new $controllerName();

            if (method_exists($controller, $methodName)) {
                // Pasar argumentos extra si existen
                $params = array_slice($urlParts, 2);
                call_user_func_array([$controller, $methodName], $params);
            } else {
                $this->error404("Método no encontrado: $methodName");
            }
        } else {
            // Si no existe controlador, verificar si es archivo estático o error
             $this->error404("Controlador no encontrado: $controllerName");
        }
    }

    private function error404($msg) {
        echo "<h1>Error 404</h1><p>$msg</p>";
    }
}
