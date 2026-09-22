<?php
require_once __DIR__ . '/../models/ListaUtiles.php';

class DashboardController {
    public function getMetrics() {
        header('Content-Type: application/json');
        
        $curso_id = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : null;
        $model = new ListaUtiles();
        $data = $model->getConteoItemsProcesados($curso_id);

        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
        exit;
    }
}