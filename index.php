<?php
ob_start(); // Retiene la salida para evitar el error 'headers already sent'
require_once __DIR__ . '/config/session.php';

// Verificar autenticación
checkAuth();

$page = $_GET['page'] ?? 'dashboard';
$userRole = $_SESSION['rol'] ?? 'Teacher';

// Restricción de páginas por rol
$allowed_pages_teacher = ['dashboard', 'registro', 'detalle', 'perfil'];
$allowed_pages_admin   = ['dashboard', 'registro', 'detalle', 'usuarios', 'listas', 'perfil'];

if ($page !== 'login') {
    if ($userRole === 'Admin' && !in_array($page, $allowed_pages_admin)) {
        $page = 'dashboard';
    } elseif ($userRole !== 'Admin' && !in_array($page, $allowed_pages_teacher)) {
        $page = 'dashboard';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saint Patrick School - Control de Útiles</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --saint-patrick-green: #1b4332;
            --saint-patrick-gold: #d4af37;
        }
        .bg-saint-patrick { background-color: var(--saint-patrick-green) !important; }
        .text-saint-patrick { color: var(--saint-patrick-green) !important; }
        .btn-saint-patrick { background-color: var(--saint-patrick-green); color: white; }
        .btn-saint-patrick:hover { background-color: #081c15; color: white; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    <?php if (isset($_SESSION['user_id']) && $page !== 'login'): ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-saint-patrick shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php?page=dashboard">
                <i class="bi bi-journal-check fs-3 text-warning"></i>
                <span>Saint Patrick School</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= $page==='dashboard'?'active fw-bold':'' ?>" href="index.php?page=dashboard">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $page==='registro'?'active fw-bold':'' ?>" href="index.php?page=registro">
                            <i class="bi bi-plus-circle"></i> Nueva Entrega
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $page==='perfil'?'active fw-bold':'' ?>" href="index.php?page=perfil">
                            <i class="bi bi-key-fill"></i> Cambiar Clave
                        </a>
                    </li>
                    <?php if ($userRole === 'Admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $page==='listas'?'active fw-bold':'' ?>" href="index.php?page=listas">
                                <i class="bi bi-list-task"></i> Administrar Listas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $page==='usuarios'?'active fw-bold':'' ?>" href="index.php?page=usuarios">
                                <i class="bi bi-people-fill"></i> Usuarios y Roles
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-light text-dark px-3 py-2 border">
                        <i class="bi bi-person-circle text-saint-patrick"></i> 
                        <?= htmlspecialchars($_SESSION['username'] ?? 'Usuario') ?> (<strong><?= htmlspecialchars($userRole) ?></strong>)
                    </span>
                    <a href="index.php?action=logout" class="btn btn-outline-light btn-sm fw-semibold">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                </div>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <main class="py-4">
        <?php
        $view_path = __DIR__ . "/views/{$page}.php";
        if (file_exists($view_path)) {
            include $view_path;
        } else {
            include __DIR__ . "/views/404.php";
        }
        ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>