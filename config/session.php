<?php
// Incluir conexión a base de datos de forma segura
require_once __DIR__ . '/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Función de control de acceso
function checkAuth() {
    $currentPage = $_GET['page'] ?? 'dashboard';
    
    // Si no está logueado y la página no es login, redirige a login
    if (!isset($_SESSION['user_id']) && $currentPage !== 'login') {
        header("Location: index.php?page=login");
        exit;
    }
    
    // Si ya está logueado e intenta ir a login, redirige al dashboard
    if (isset($_SESSION['user_id']) && $currentPage === 'login') {
        header("Location: index.php?page=dashboard");
        exit;
    }
}

// Procesar Login mediante POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT u.*, r.nombre AS rol_nombre FROM usuarios u JOIN roles r ON u.rol_id = r.id WHERE u.username = :username OR u.email = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['rol']      = $user['rol_nombre'];
        $_SESSION['rol_id']   = $user['rol_id'];
        header("Location: index.php?page=dashboard");
        exit;
    } else {
        $_SESSION['error'] = "Usuario o contraseña incorrectos.";
        header("Location: index.php?page=login");
        exit;
    }
}

// Procesar Logout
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
    header("Location: index.php?page=login");
    exit;
}

// Cambiar contraseña
if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $user_id = $_SESSION['user_id'];

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $user = $stmt->fetch();

    if ($user && password_verify($current_pass, $user['password'])) {
        $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE usuarios SET password = :pass WHERE id = :id");
        $update->execute(['pass' => $new_hash, 'id' => $user_id]);
        $_SESSION['success'] = "Contraseña actualizada correctamente.";
    } else {
        $_SESSION['error'] = "La contraseña actual es incorrecta.";
    }
    header("Location: ../index.php?page=dashboard");
    exit;
}

function checkAdmin() {
    checkAuth();
    if ($_SESSION['rol'] !== 'Admin') {
        die("Acceso denegado: Se requieren permisos de Administrador.");
    }
}
?>