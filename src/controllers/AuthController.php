<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

class AuthController {
    public function login(string $email, string $password): bool {
        $userModel = new Usuario();
        $user = $userModel->findByEmail($email);

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['nombre_completo'];
            $_SESSION['role']      = $user['rol'];
            $_SESSION['rol']       = $user['rol']; // Compatibilidad con ambas claves de sesión

            return true;
        }
        return false;
    }

    public static function logout() {
        session_start();
        session_destroy();
        header('Location: ' . BASE_URL . '/index.php?page=login');
        exit;
    }
}