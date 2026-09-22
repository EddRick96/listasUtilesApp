<?php
// Carga de configuraciones globales y conexión a la BD
require_once __DIR__ . '/../src/config/config.php';
require_once __DIR__ . '/../src/config/database.php';

try {
    // Obtener la instancia PDO desde la clase singleton/helper
    $pdo = Database::getConnection();

    // 1. Roles requeridos por el sistema
    $roles_needed = ['admin', 'teacher'];
    $role_ids = [];

    // Preparación de consultas reutilizables
    $stmtSelectRole = $pdo->prepare("SELECT id FROM roles WHERE nombre = :nombre");
    $stmtInsertRole = $pdo->prepare("INSERT INTO roles (nombre) VALUES (:nombre)");

    foreach ($roles_needed as $role_name) {
        $stmtSelectRole->execute(['nombre' => $role_name]);
        $role = $stmtSelectRole->fetch();

        if ($role) {
            $role_ids[$role_name] = $role['id'];
        } else {
            $stmtInsertRole->execute(['nombre' => $role_name]);
            $role_ids[$role_name] = $pdo->lastInsertId();
        }
    }

    // 2. Definición de credenciales iniciales
    $default_credentials = [
        'admin'   => 'admin',
        'teacher' => 'teacher'
    ];

    $users = [
        [
            'nombre_completo' => 'Administrador General',
            'email'           => 'admin@saintpatrick.edu.ec',
            'password_hash'   => password_hash($default_credentials['admin'], PASSWORD_BCRYPT),
            'rol_id'          => $role_ids['admin']
        ],
        [
            'nombre_completo' => 'Profesor Guía',
            'email'           => 'teacher@saintpatrick.edu.ec',
            'password_hash'   => password_hash($default_credentials['teacher'], PASSWORD_BCRYPT),
            'rol_id'          => $role_ids['teacher']
        ]
    ];

    // 3. Consultas preparadas para verificación y persistencia (Upsert)
    $stmtCheck  = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
    $stmtUpdate = $pdo->prepare("
        UPDATE usuarios 
        SET nombre_completo = :nombre_completo, 
            password_hash = :password_hash, 
            rol_id = :rol_id, 
            activo = 1 
        WHERE id = :id
    ");
    $stmtInsert = $pdo->prepare("
        INSERT INTO usuarios (rol_id, nombre_completo, email, password_hash, activo) 
        VALUES (:rol_id, :nombre_completo, :email, :password_hash, 1)
    ");

    foreach ($users as $u) {
        $stmtCheck->execute(['email' => $u['email']]);
        $existingUser = $stmtCheck->fetch();

        if ($existingUser) {
            $stmtUpdate->execute([
                'nombre_completo' => $u['nombre_completo'],
                'password_hash'   => $u['password_hash'],
                'rol_id'          => $u['rol_id'],
                'id'              => $existingUser['id']
            ]);
        } else {
            $stmtInsert->execute([
                'rol_id'          => $u['rol_id'],
                'nombre_completo' => $u['nombre_completo'],
                'email'           => $u['email'],
                'password_hash'   => $u['password_hash']
            ]);
        }
    }

    // Respuesta con diseño UI limpio
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Restablecimiento de Usuarios - Saint Patrick School</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light d-flex align-items-center min-vh-100">
        <div class="container">
            <div class="card shadow-sm mx-auto" style="max-width: 550px;">
                <div class="card-body p-4 text-center">
                    <div class="text-success mb-3 fs-1">✅</div>
                    <h3 class="card-title text-success fw-bold h4 mb-3">Restablecimiento Completado</h3>
                    <p class="card-text text-muted">Se han configurado los usuarios base en el sistema:</p>
                    
                    <ul class="list-group list-group-flush text-start mb-4">
                        <li class="list-group-item">
                            <strong>Admin:</strong> Administrador General<br>
                            <small class="text-muted">Email: <code>admin@saintpatrick.edu.ec</code> | Clave: <code><?= htmlspecialchars($default_credentials['admin']) ?></code></small>
                        </li>
                        <li class="list-group-item">
                            <strong>Teacher:</strong> Profesor Guía<br>
                            <small class="text-muted">Email: <code>teacher@saintpatrick.edu.ec</code> | Clave: <code><?= htmlspecialchars($default_credentials['teacher']) ?></code></small>
                        </li>
                    </ul>

                    <a href="<?= BASE_URL ?>/index.php?page=login" class="btn btn-success w-100 fw-semibold py-2">
                        Ir al Login
                    </a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php

} catch (PDOException $e) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Error de Base de Datos</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light d-flex align-items-center min-vh-100">
        <div class="container">
            <div class="card border-danger shadow-sm mx-auto" style="max-width: 550px;">
                <div class="card-body p-4 text-center">
                    <div class="text-danger mb-3 fs-1">❌</div>
                    <h3 class="card-title text-danger fw-bold h4 mb-2">Error en la Base de Datos</h3>
                    <p class="card-text text-secondary mb-0"><?= htmlspecialchars($e->getMessage()) ?></p>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}