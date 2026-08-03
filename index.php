<?php
ob_start(); // Retiene la salida para evitar el error 'headers already sent'
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';

// 1. Obtener la página solicitada (por defecto 'dashboard')
$page = $_GET['page'] ?? 'dashboard';

// 2. Control de flujo y autenticación centralizada
if ($page !== 'login') {
    checkAuth(); // Verifica si existe sesión activa; si no, redirige a login
    [$page, $userRole] = checkRestrictedRol(); // Valida permisos por rol
} else {
    // Si ya tiene sesión e intenta entrar a login, lo enviamos al dashboard
    if (isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'index.php?page=dashboard');
        exit();
    }
    $userRole = null;
}

// Obtener el nombre descriptivo del rol para la UI
$userRoleDisplay = $_SESSION['rol_name'] ?? ucfirst($userRole ?? 'Usuario');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saint Patrick School - Control de Útiles</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/index.css">
</head>
<body class="d-flex flex-column min-vh-100">

    <?php if (isset($_SESSION['user_id']) && $page !== 'login'): ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-saint-patrick shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= BASE_URL ?>index.php?page=dashboard">
                <i class="bi bi-journal-check fs-3 text-warning"></i>
                <span>Saint Patrick School</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= $page==='dashboard'?'active fw-bold':'' ?>" href="<?= BASE_URL ?>index.php?page=dashboard">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $page==='registro'?'active fw-bold':'' ?>" href="<?= BASE_URL ?>index.php?page=registro">
                            <i class="bi bi-plus-circle"></i> Nueva Entrega
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $page==='detalle'?'active fw-bold':'' ?>" href="<?= BASE_URL ?>index.php?page=detalle">
                            <i class="bi bi-card-checklist"></i> Detalle Entrega
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $page==='perfil'?'active fw-bold':'' ?>" href="<?= BASE_URL ?>index.php?page=perfil">
                            <i class="bi bi-key-fill"></i> Cambiar Clave
                        </a>
                    </li>
                    <?php if ($userRole === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $page==='listas'?'active fw-bold':'' ?>" href="<?= BASE_URL ?>index.php?page=listas">
                                <i class="bi bi-list-task"></i> Administrar Listas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $page==='usuarios'?'active fw-bold':'' ?>" href="<?= BASE_URL ?>index.php?page=usuarios">
                                <i class="bi bi-people-fill"></i> Usuarios y Roles
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-light text-dark px-3 py-2 border shadow-sm">
                        <i class="bi bi-person-circle text-saint-patrick"></i>
                        <?= htmlspecialchars($_SESSION['nombre_completo'] ?? $_SESSION['username'] ?? 'Usuario') ?>
                        (<strong><?= htmlspecialchars($userRoleDisplay) ?></strong>)
                    </span>
                    <a href="<?= BASE_URL ?>index.php?action=logout" class="btn btn-outline-light btn-sm fw-semibold">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                </div>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <main class="py-4 flex-grow-1">
        <div class="container">
            <?php
            // Sanitizar el nombre del archivo para prevenir Path Traversal
            $page_clean = preg_replace('/[^a-zA-Z0-9_-]/', '', $page);
            $view_path = __DIR__ . "/views/{$page_clean}.php";

            if (file_exists($view_path)) {
                include $view_path;
            } else {
                include __DIR__ . "/views/404.php";
            }
            ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3 mt-auto">
        <div class="container">
            <small>&copy; <?= date('Y') ?> Saint Patrick School - Sistema de Gestión de Útiles Escolares</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/index.js"></script>
</body>
</html>