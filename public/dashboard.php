<?php
require_once __DIR__ . '/../src/config/config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php?page=login');
    exit;
}

$role = $_SESSION['role'] ?? 'estudiante';

switch ($role) {
    case 'admin':
        require_once __DIR__ . '/../views/dashboard_admin.php';
        break;
    case 'docente':
    case 'teacher':
        require_once __DIR__ . '/../views/dashboard_docente.php';
        break;
        break;
    default:
        require_once __DIR__ . '/../views/dashboard_estudiante.php';
        break;
}