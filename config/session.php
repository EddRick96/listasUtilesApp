<?php
if (session_status() === PHP_SESSION_NONE) {
    // Configuración de cookies seguras
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Cambiar a 1 si usas HTTPS
    session_start();
}

require_once __DIR__ . '/database.php';

// Login
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT u.*, r.nombre AS rol_nombre FROM usuarios u JOIN roles r ON u.rol_id = r.id WHERE u.username = :username OR u.email = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['rol'] = $user['rol_nombre'];
        $_SESSION['rol_id'] = $user['rol_id'];
        header("Location: ../index.php?page=dashboard");
        exit;
    } else {
        $_SESSION['error'] = "Credenciales incorrectas.";
        header("Location: ../index.php?page=login");
        exit;
    }
}

// Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: ../index.php?page=login");
    exit;
}

// Cambio de Contraseña propia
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

function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php?page=login");
        exit;
    }
}

function checkAdmin() {
    checkAuth();
    if ($_SESSION['rol'] !== 'Admin') {
        die("Acceso denegado: Se requieren permisos de Administrador.");
    }
}
?>