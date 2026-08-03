<?php
checkAdmin(); // Seguridad a nivel de script para Admin[cite: 9]
$pdo = getDBConnection();

// 1. Obtener lista de usuarios con sus roles mediante INNER JOIN
$sqlUsers = "SELECT u.id, u.nombre_completo, u.email, u.rol_id, r.nombre AS rol_nombre, u.created_at 
             FROM usuarios u 
             INNER JOIN roles r ON u.rol_id = r.id 
             ORDER BY u.id ASC";
$usuarios = $pdo->query($sqlUsers)->fetchAll(PDO::FETCH_ASSOC);

// 2. Obtener la lista de roles disponibles
$roles = $pdo->query("SELECT id, nombre FROM roles ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container my-4">
    <!-- Encabezado de la Sección -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h3 class="text-saint-patrick fw-bold mb-0">
            <i class="bi bi-person-gear me-2"></i>Gestión de Usuarios y Roles
        </h3>
        <button class="btn btn-saint-patrick shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevoUsuario">
            <i class="bi bi-person-plus-fill me-1"></i> Crear Nuevo Usuario
        </button>
    </div>

    <!-- Alertas de Sesión -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 bg-success-subtle text-success py-2 px-3 rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 bg-danger-subtle text-danger py-2 px-3 rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Tabla de Usuarios -->
    <div class="card border-0 shadow-sm rounded-4 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 8%;">ID</th>
                            <th style="width: 22%;">Usuario</th>
                            <th style="width: 25%;">Correo Electrónico</th>
                            <th style="width: 15%;">Rol Asignado</th>
                            <th style="width: 15%;">Fecha Registro</th>
                            <th class="text-center pe-3" style="width: 15%;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($usuarios)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-people fs-3 d-block mb-2"></i> No hay usuarios registrados en el sistema.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td class="ps-3"><code>#<?= $u['id'] ?></code></td>
                                    <td><strong class="text-dark"><?= htmlspecialchars($u['nombre_completo']) ?></strong></td>
                                    <td class="text-secondary"><?= htmlspecialchars($u['email']) ?></td>
                                    <td>
                                        <?php 
                                            $badgeClass = strtolower($u['rol_nombre']) === 'admin' 
                                                ? 'bg-danger-subtle text-danger border border-danger-subtle' 
                                                : 'bg-primary-subtle text-primary border border-primary-subtle';
                                        ?>
                                        <span class="badge <?= $badgeClass ?> px-2 py-1">
                                            <?= htmlspecialchars($u['rol_nombre']) ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted">
                                        <?= date('d/m/Y H:i', strtotime($u['created_at'])) ?>
                                    </td>
                                    <td class="text-center pe-3">
                                        <button class="btn btn-sm btn-outline-warning me-1 shadow-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalEditarUsuario<?= $u['id'] ?>">
                                            <i class="bi bi-pencil-square"></i> Editar
                                        </button>

                                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                            <a href="<?= BASE_URL ?>config/upload.php?action=delete_user&id=<?= $u['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger shadow-sm" 
                                               onclick="return confirm('¿Está seguro de eliminar al usuario <?= htmlspecialchars($u['nombre_completo']) ?>?')">
                                                <i class="bi bi-trash-fill"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-outline-secondary" disabled title="Usuario en sesión activa">
                                                <i class="bi bi-lock-fill"></i> En uso
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modales de Edición de Usuario (Fuera del Bucle de la Tabla) -->
<?php foreach ($usuarios as $u): ?>
    <div class="modal fade" id="modalEditarUsuario<?= $u['id'] ?>" tabindex="-1" aria-labelledby="labelModal<?= $u['id'] ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form action="<?= BASE_URL ?>config/upload.php" method="POST">
                    <input type="hidden" name="action" value="update_user">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    
                    <div class="modal-header bg-saint-patrick text-white rounded-top-4">
                        <h5 class="modal-title fw-bold" id="labelModal<?= $u['id'] ?>">
                            <i class="bi bi-pencil-square me-1"></i> Editar Usuario: <?= htmlspecialchars($u['nombre_completo']) ?>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nombre Completo</label>
                            <input type="text" name="nombre_completo" class="form-control" value="<?= htmlspecialchars($u['nombre_completo']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Correo Electrónico</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($u['email']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Asignar Rol de Acceso</label>
                            <select name="rol_id" class="form-select fw-semibold" required>
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= $r['id'] ?>" <?= (int)$r['id'] === (int)$u['rol_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($r['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Cambiar Contraseña (Opcional)</label>
                            <input type="password" name="password" class="form-control" placeholder="Dejar en blanco si no deseas cambiarla">
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-saint-patrick fw-bold px-4">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Modal para Crear Nuevo Usuario -->
<div class="modal fade" id="modalNuevoUsuario" tabindex="-1" aria-labelledby="modalNuevoUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="<?= BASE_URL ?>config/upload.php" method="POST">
                <input type="hidden" name="action" value="create_user">
                
                <div class="modal-header bg-saint-patrick text-white rounded-top-4">
                    <h5 class="modal-title fw-bold" id="modalNuevoUsuarioLabel">
                        <i class="bi bi-person-plus-fill me-1"></i> Registrar Nuevo Usuario
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nombre de Usuario</label>
                        <input type="text" name="username" class="form-control" required placeholder="ej. mrodriguez">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" required placeholder="ej. profesor@saintpatrick.edu.ec">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Contraseña</label>
                        <input type="password" name="password" class="form-control" required placeholder="••••••••">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Rol de Acceso</label>
                        <select name="rol_id" class="form-select fw-semibold" required>
                            <option value="">-- Seleccionar Rol --</option>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-saint-patrick fw-bold px-4">Registrar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>