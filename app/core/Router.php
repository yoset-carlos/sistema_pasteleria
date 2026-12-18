<?php

class Router
{
    public function dispatch()
    {
        $url = $_GET['url'] ?? 'auth/login';
        if (!is_string($url)) {
            $this->error404('Ruta no válida');
            return;
        }

        $parts = explode('/', rtrim($url, '/'));
        $controllerSegment = $parts[0];
        $methodName = $parts[1] ?? 'index';

        // Los parámetros posteriores pueden contener otros caracteres; solo
        // los nombres que se usan para cargar clases y métodos se restringen.
        if (!$this->isValidName($controllerSegment) || !$this->isValidName($methodName)) {
            $this->error404('Ruta no válida');
            return;
        }

        $controllerName = ucfirst($controllerSegment) . 'Controller';
        $controllerFile = APP_PATH . '/controllers/' . $controllerName . '.php';

        if (!is_file($controllerFile)) {
            $this->error404("Controlador no encontrado: $controllerName");
            return;
        }

        require_once $controllerFile;
        $controller = new $controllerName();

        if (!is_callable([$controller, $methodName])) {
            $this->error404("Método no encontrado: $methodName");
            return;
        }

        $params = array_slice($parts, 2);

        // Una dirección incompleta (p. ej. /productos/editar sin id) debe
        // responder 404 en lugar de un error fatal con la traza del servidor.
        $required = (new ReflectionMethod($controller, $methodName))->getNumberOfRequiredParameters();
        if (count($params) < $required) {
            $this->error404('Faltan datos en la dirección solicitada');
            return;
        }

        call_user_func_array([$controller, $methodName], $params);
    }

    private function isValidName($name)
    {
        return preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $name) === 1;
    }

    private function error404($message)
    {
        http_response_code(404);
        $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo "<h1>Error 404</h1><p>$safeMessage</p>";
    }
}
