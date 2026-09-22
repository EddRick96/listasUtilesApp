<?php
require_once __DIR__ . '/../config/database.php';

class Usuario {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): mixed {
        $stmt = $this->db->prepare("
        SELECT u.*, r.nombre AS rol 
        FROM usuarios u
        INNER JOIN roles r ON u.rol_id = r.id
        WHERE u.email = :email AND u.activo = 1 
        LIMIT 1
    ");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    public function getAll(): array {
        $stmt = $this->db->query("
            SELECT u.id, u.nombre_completo, u.email, r.nombre AS rol, u.created_at, u.updated_at
            FROM usuarios u
            INNER JOIN roles r ON u.rol_id = r.id
            WHERE u.activo = 1
            ORDER BY u.id DESC
        ");
        return $stmt->fetchAll();
    }

    public function create(string $nombre, string $email, string $password, string $rol): bool {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("INSERT INTO usuarios (nombre_completo, email, password, rol_id) VALUES (:nombre, :email, :pass, :rol_id)");
        return $stmt->execute([
            ':nombre' => $nombre,
            ':email'  => $email,
            ':pass'   => $hashedPassword,
            ':rol_id' => $rol
        ]);
    }

    public function updateRole(int $id, string $rol): bool {
        $stmt = $this->db->prepare("UPDATE usuarios SET rol_id = :rol_id WHERE id = :id");
        return $stmt->execute([':rol_id' => $rol, ':id' => $id]);
    }

    public function updatePassword(int $id, string $newPassword): bool {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("UPDATE usuarios SET password = :pass WHERE id = :id");
        return $stmt->execute([':pass' => $hashedPassword, ':id' => $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM usuarios WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}