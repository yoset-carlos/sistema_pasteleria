<?php
// app/controllers/PapeleraController.php

require_once APP_PATH . '/core/Auth.php';

class PapeleraController extends Controller {

    public function __construct() {
        Session::requireLogin();
         // Optional: Restrict to ADMIN only if requested, but user didn't specify.
         // Auth::requireRole('ADMIN'); 
    }

    public function index() {
        $db = Database::getInstance();
        
        // Fetch deleted items ordered by date descending
        $stm = $db->query("SELECT * FROM papelera_comandas ORDER BY fecha_eliminacion DESC");
        $items = $stm->fetchAll();
        
        $this->view('papelera/index', ['items' => $items]);
    }
}
