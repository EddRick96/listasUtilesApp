<?php
// Integración con el Layout Maestro de la aplicación
require_once __DIR__ . '/../src/config/config.php';

$page = $_GET['page'] ?? 'login';

// Redirección y procesamiento de peticiones POST / AJAX / API directas
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $page === 'api_metrics') {
    require_once __DIR__ . '/../src/helpers/utils.php';
    session_start();

    // Endpoint API para Métricas del Dashboard (AJAX Chart.js)
    if ($page === 'api_metrics') {
        require_once __DIR__ . '/../src/controllers/DashboardController.php';
        (new DashboardController())->getMetrics();
        exit;
    }

    // Procesamiento del Login
    if ($page === 'login_process') {
        require_once __DIR__ . '/../src/controllers/AuthController.php';
        $auth = new AuthController();
        if ($auth->login(sanitize($_POST['email'] ?? ''), $_POST['password'] ?? '')) {
            header('Location: ' . BASE_URL . '/index.php?page=dashboard');
        } else {
            header('Location: ' . BASE_URL . '/index.php?page=login&error=invalid');
        }
        exit;
    }

    // Procesamiento de Guardado de Entregas
    if ($page === 'registro_guardar') {
        require_once __DIR__ . '/../src/controllers/ListasController.php';
        (new ListasController())->guardarEntrega();
        exit;
    }

    // Procesamiento de Importación de Excel
    if ($page === 'importar_excel') {
        require_once __DIR__ . '/../src/controllers/ListasController.php';
        (new ListasController())->importarExcel();
        exit;
    }

    // Procesamiento de Cambio de Contraseña de Perfil
    if ($page === 'perfil_actualizar') {
        require_once __DIR__ . '/../src/controllers/UserController.php';
        (new UserController())->updatePassword();
        exit;
    }
}

// Cargar la vista dentro del layout principal `main.php`
require_once __DIR__ . '/../views/main.php';