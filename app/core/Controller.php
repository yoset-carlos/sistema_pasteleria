<?php
// app/core/Controller.php

class Controller {
    
    public function view($view, $data = []) {
        // Extraer datos para usarlos como variables en la vista
        extract($data);

        $viewFile = VIEW_PATH . '/' . $view . '.php';
        
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            die("La vista no existe: $view");
        }
    }

    public function redirect($url) {
        header('Location: ' . BASE_URL . '/' . $url);
        exit;
    }
    
    // Método para respuestas JSON (AJAX)
    public function json($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
