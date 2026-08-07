<?php
// Incluir conexión a base de datos de forma segura
require_once __DIR__ . '/database.php';

// Definición segura de BASE_URL
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/ejercicios/listasUtilesApp/');
}

// Asegurar inicio de sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Control de Autenticación Centralizado
 */
function checkAuth() {
    $currentPage = $_GET['page'] ?? 'dashboard';
    
    // Si no está logueado y la página no es login -> mandar a login
    if (!isset($_SESSION['user_id']) && $currentPage !== 'login') {
        header("Location: " . BASE_URL . "index.php?page=login");
        exit;
    }
    
    // Si ya está logueado e intenta ir a login -> mandar a dashboard
    if (isset($_SESSION['user_id']) && $currentPage === 'login') {
        header("Location: " . BASE_URL . "index.php?page=dashboard");
        exit;
    }
}

/**
 * Procesar Inicio de Sesión (POST)
 * Adaptado al nuevo modelo de base de datos (email, password_hash, activo, nombre_completo)
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = trim($_POST['username'] ?? $_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $pdo = getDBConnection();

    // Consulta adaptada a las nuevas columnas: email, password_hash, activo
    $stmt = $pdo->prepare("
        SELECT u.id, u.nombre_completo, u.email, u.password_hash, u.activo, u.rol_id, r.nombre AS rol_nombre 
        FROM usuarios u 
        INNER JOIN roles r ON u.rol_id = r.id 
        WHERE u.email = :email
    ");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    // Validar existencia de usuario, campo activo y verificación de hash
    if ($user && (int)$user['activo'] === 1 && password_verify($password, $user['password_hash'])) {
        // Regenerar ID de sesión por seguridad (Previene Session Fixation)
        session_regenerate_id(true);

        $_SESSION['user_id']         = $user['id'];
        $_SESSION['email']           = $user['email'];
        $_SESSION['username']        = $user['nombre_completo']; // Nombre para la barra de navegación
        $_SESSION['nombre_completo'] = $user['nombre_completo'];
        
        // Normalización limpia de roles
        $rawRol = strtolower($user['rol_nombre']);
        $roleAlias = (strpos($rawRol, 'admin') !== false) ? 'admin' : 'teacher';

        $_SESSION['rol']      = $roleAlias;       // 'admin' o 'teacher'
        $_SESSION['role']     = $roleAlias;       // Alias por compatibilidad
        $_SESSION['rol_name'] = $user['rol_nombre'];// Nombre original de la BD
        $_SESSION['rol_id']   = $user['rol_id'];

        header("Location: " . BASE_URL . "index.php?page=dashboard");
        exit;
    } else {
        // Mensajes descriptivos según la razón del rechazo
        if ($user && (int)$user['activo'] !== 1) {
            $_SESSION['error'] = "Tu cuenta se encuentra desactivada. Contacta al administrador.";
        } else {
            $_SESSION['error'] = "Correo electrónico o contraseña incorrectos.";
        }
        
        header("Location: " . BASE_URL . "index.php?page=login");
        exit;
    }
}

/**
 * Procesar Cierre de Sesión (GET)
 */
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Location: " . BASE_URL . "index.php?page=login");
    exit;
}

/**
 * Actualización de Contraseña
 * Adaptado a la columna 'password_hash'
 */
if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_pass = $_POST['current_password'] ?? '';
    $new_pass     = $_POST['new_password'] ?? '';
    $user_id      = $_SESSION['user_id'] ?? null;

    if (!$user_id) {
        header("Location: " . BASE_URL . "index.php?page=login");
        exit;
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT password_hash FROM usuarios WHERE id = :id AND activo = 1");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch();

    if ($user && password_verify($current_pass, $user['password_hash'])) {
        $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE usuarios SET password_hash = :pass, updated_at = NOW() WHERE id = :id");
        $update->execute(['pass' => $new_hash, 'id' => $user_id]);
        $_SESSION['success'] = "Contraseña actualizada correctamente.";
    } else {
        $_SESSION['error'] = "La contraseña actual es incorrecta.";
    }
    header("Location: " . BASE_URL . "index.php?page=perfil");
    exit;
}

/**
 * Verificación Estricta para Administradores
 */
function checkAdmin() {
    checkAuth();
    $userRole = $_SESSION['rol'] ?? $_SESSION['role'] ?? '';
    if ($userRole !== 'admin') {
        die("Acceso denegado: Se requieren permisos de Administrador.");
    }
}

/**
 * Verificación de Páginas y Permisos por Rol
 */
function checkRestrictedRol() {
    $page = $_GET['page'] ?? 'dashboard';
    $userRole = $_SESSION['role'] ?? $_SESSION['rol'] ?? 'teacher';

    $rolesPermissions = [
        'teacher' => ['dashboard', 'registro', 'detalle', 'perfil'],
        'admin'   => ['dashboard', 'registro', 'listas', 'detalle', 'perfil', 'usuarios']
    ];

    $allowedForRole = $rolesPermissions[$userRole] ?? $rolesPermissions['teacher'];

    if (!in_array($page, $allowedForRole)) {
        header('Location: ' . BASE_URL . 'index.php?page=dashboard');
        exit();
    }

    return [$page, $userRole];
}

?>