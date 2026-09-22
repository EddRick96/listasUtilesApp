<?php
// Carga de configuraciones globales, sesión y base de datos
require_once __DIR__ . '/../src/config/config.php';
require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/helpers/utils.php';
require_once __DIR__ . '/../src/middleware/AuthMiddleware.php';

session_start();

$page = $_GET['page'] ?? 'login';

// Redirección de autenticación para usuarios no logueados[cite: 1]
if (!isset($_SESSION['user_id']) && $page !== 'login') {
    header('Location: ' . BASE_URL . '/index.php?page=login');
    exit;
}

// Redirección si ya inició sesión e intenta acceder a login
if (isset($_SESSION['user_id']) && $page === 'login') {
    header('Location: ' . BASE_URL . '/index.php?page=dashboard');
    exit;
}

// Verificación de RBAC (Roles)
AuthMiddleware::checkAccess($page);

// 1. Si la vista es Login, renderizar limpia sin Header/Navbar/Footer
if ($page === 'login') {
    require_once __DIR__ . '/login.php';
    exit;
}

// 2. Si es una vista de comprobante o reporte imprimible, renderizar sin Navbar/Footer
if ($page === 'comprobante') {
    require_once __DIR__ . '/obtener_comprobante.php';
    exit;
}

// 3. Renderizado del Layout Principal para el resto de la aplicación
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/partials/navbar.php';
?>

<!-- Contenedor Principal Dinámico -->
<main class="flex-grow-1">
    <?php
    switch ($page) {
        case 'dashboard':
            $role = $_SESSION['role'] ?? 'estudiante';
            if ($role === 'admin') {
                require_once __DIR__ . '/dashboard_admin.php';
            } elseif ($role === 'docente' || $role === 'teacher') {
                require_once __DIR__ . '/dashboard_docente.php';
            } else {
                require_once __DIR__ . '/dashboard_estudiante.php';
            }
            break;

        case 'registro':
            require_once __DIR__ . '/registro_entrega.php';
            break;

        case 'detalles':
            require_once __DIR__ . '/detalle_entrega.php';
            break;

        case 'listas':
            require_once __DIR__ . '/listas_utiles.php';
            break;

        case 'usuarios':
            require_once __DIR__ . '/usuarios.php';
            break;

        case 'perfil':
            require_once __DIR__ . '/perfil.php';
            break;

        default:
            http_response_code(404);
            require_once __DIR__ . '/404.php';
            break;
    }
    ?>
</main>

<?php
require_once __DIR__ . '/partials/footer.php';
?>