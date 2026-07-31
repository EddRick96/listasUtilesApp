<?php
require_once __DIR__ . '/config/session.php';
checkAuth(); // Verifica que exista una sesión activa

$page =$_GET['page'] ?? 'dashboard';
$userRole =$_SESSION['rol'] ?? 'Teacher';

// Vistas permitidas según el Rol
$allowed_pages_teacher = ['dashboard', 'registro', 'detalle', 'perfil'];$allowed_pages_admin   = ['dashboard', 'registro', 'detalle', 'usuarios', 'listas', 'perfil'];

if ($userRole === 'Admin' && !in_array($page, $allowed_pages_admin)) {$page = 'dashboard';
} elseif ($userRole !== 'Admin' && !in_array($page, $allowed_pages_teacher)) {$page = 'dashboard';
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
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <link rel="stylesheet" href="css/styles/index.css">
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-saint-patrick no-print shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php?page=dashboard">
                <img src="assets/img/logo.svg" alt="Logo" width="30" height="30" class="d-inline-block align-text-top me-2" onerror="this.onerror=null; this.src='assets/img/logo.png'">
                Saint Patrick School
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
                            <i class="bi bi-journal-plus"></i> Registrar Entrega
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $page==='detalle'?'active fw-bold':'' ?>" href="index.php?page=detalle">
                            <i class="bi bi-card-checklist"></i> Detalle Entregas
                        </a>
                    </li>
                    <?php if ($userRole === 'Admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $page==='listas'?'active fw-bold':'' ?>" href="index.php?page=listas">
                                <i class="bi bi-file-earmark-excel"></i> Cargar Útiles Excel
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
                        <?= htmlspecialchars($_SESSION['username']) ?> (<strong><?=$userRole ?></strong>)
                    </span>
                    <a href="config/session.php?action=logout" class="btn btn-outline-light btn-sm fw-semibold">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                </div>
            </div>
        </div>
    </nav>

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
    <script src="js/index.js"></script>
</body>
</html>