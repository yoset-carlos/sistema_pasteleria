<?php
// app/controllers/DashboardController.php

require_once APP_PATH . '/core/Auth.php';

class DashboardController extends Controller {

    public function __construct() {
        // Proteger todo el controlador
        Session::requireLogin();
    }

    public function index() {
        // Datos de ejemplo para el dashboard
        $data = [
            'user' => Session::get('user_name'),
            'rol' => Session::get('user_role')
        ];
        
        $this->view('dashboard/index', $data);
    }
}
