<?php
checkAdmin(); // Seguridad a nivel de script para Admin
$pdo = getDBConnection();

// Obtener lista de usuarios con sus roles
$sqlUsers = "SELECT u.id, u.username, u.email, u.rol_id, r.nombre AS rol_nombre, u.created_at 
             FROM usuarios u 
             JOIN roles r ON u.rol_id = r.id 
             ORDER BY u.id ASC";
$usuarios = $pdo->query($sqlUsers)->fetchAll();

// Obtener roles disponibles
$roles =$pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-saint-patrick fw-bold mb-0">
            <i class="bi bi-person-gear"></i> Gestión de Usuarios y Asignación de Roles
        </h3>
        <button class="btn btn-saint-patrick shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoUsuario">
            <i class="bi bi-person-plus-fill"></i> Crear Nuevo Usuario
        </button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Correo Electrónico</th>
                            <th>Rol Asignado</th>
                            <th>Fecha Registro</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as$u): ?>
                            <tr>
                                <td><code>#<?= $u['id'] ?></code></td>
                                <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <span class="badge <?= $u['rol_nombre']==='Admin'?'bg-danger':'bg-primary' ?>">
                                        <?= htmlspecialchars($u['rol_nombre']) ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-warning me-1" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEditarUsuario<?= $u['id'] ?>">
                                        <i class="bi bi-pencil-square"></i> Editar
                                    </button>

                                    <?php if ($u['id'] !=$_SESSION['user_id']): ?>
                                        <a href="config/crud.php?action=delete_user&id=<?= $u['id'] ?>" 
                                           class="btn btn-sm btn-outline-danger" 
                                           onclick="return confirm('¿Está seguro de eliminar al usuario <?= htmlspecialchars($u['username']) ?>?')">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-secondary" disabled>En uso</button>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEditarUsuario<?= $u['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="config/crud.php" method="POST">
                                            <input type="hidden" name="action" value="update_user">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            
                                            <div class="modal-header bg-saint-patrick text-white">
                                                <h5 class="modal-title">Editar Usuario: <?= htmlspecialchars($u['username']) ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Asignar Rol</label>
                                                    <select name="rol_id" class="form-select" required>
                                                        <?php foreach ($roles as$r): ?>
                                                            <option value="<?= $r['id'] ?>" <?= $r['id'] ==$u['rol_id'] ? 'selected' : '' ?>>
                                                                <?= $r['nombre'] ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Cambiar Contraseña (Opcional)</label>
                                                    <input type="password" name="password" class="form-control" placeholder="Dejar en blanco si no desea cambiarla">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                <button type="submit" class="btn btn-saint-patrick">Guardar Cambios</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalNuevoUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="config/crud.php" method="POST">
                <input type="hidden" name="action" value="create_user">
                
                <div class="modal-header bg-saint-patrick text-white">
                    <h5 class="modal-title"><i class="bi bi-person-plus-fill"></i> Crear Nuevo Usuario</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nombre de Usuario</label>
                        <input type="text" name="username" class="form-control" required placeholder="ej. mrodriguez">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" required placeholder="ej. profesor@saintpatrick.edu.ec">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Contraseña</label>
                        <input type="password" name="password" class="form-control" required placeholder="******">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Rol de Acceso</label>
                        <select name="rol_id" class="form-select" required>
                            <?php foreach ($roles as$r): ?>
                                <option value="<?= $r['id'] ?>"><?= $r['nombre'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-saint-patrick">Registrar Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>