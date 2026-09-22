<?php
class AuthMiddleware {
    public static function checkAccess(string $page): void {
        $userRole = $_SESSION['role'] ?? null;
        
        $adminOnlyPages = ['usuarios', 'importar_excel'];
        
        if (in_array($page, $adminOnlyPages) && $userRole !== 'admin') {
            header('Location: ' . BASE_URL . '/dashboard.php?error=unauthorized');
            exit;
        }
    }
}