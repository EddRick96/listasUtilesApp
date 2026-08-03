<?php
checkAuth(); // Verifica que la sesión esté activa
$pdo = getDBConnection();

// 1. Obtener la información completa del usuario actual con su rol
$stmtUser = $pdo->prepare("
    SELECT u.id, u.nombre_completo, u.email, u.created_at, r.nombre AS rol_nombre 
    FROM usuarios u
    INNER JOIN roles r ON u.rol_id = r.id
    WHERE u.id = :id
    LIMIT 1
");
$stmtUser->execute(['id' => $_SESSION['user_id']]);
$userData = $stmtUser->fetch(PDO::FETCH_ASSOC);
?>

<div class="container py-4">
    <div class="row justify-content-center g-4">
        
        <!-- Tarjeta de Información de Usuario -->
        <div class="col-md-8 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100">
                <div class="card-body p-4 text-center">
                    <div class="avatar-box bg-saint-patrick text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($userData['nombre_completo'] ?? '') ?></h4>
                    <p class="text-muted small mb-3"><?= htmlspecialchars($userData['email'] ?? '') ?></p>
                    
                    <div class="mb-3">
                        <span class="badge bg-saint-patrick px-3 py-2 rounded-pill">
                            <i class="bi bi-shield-check me-1"></i> Rol: <?= htmlspecialchars($userData['rol_nombre'] ?? 'Usuario') ?>
                        </span>
                    </div>

                    <hr class="text-muted opacity-25 my-3">

                    <div class="text-start small text-muted">
                        <div class="d-flex justify-content-between mb-1">
                            <span><i class="bi bi-person-id me-1"></i> ID de Usuario:</span>
                            <strong class="text-dark">#<?= $userData['id'] ?? '' ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span><i class="bi bi-calendar-check me-1"></i> Miembro desde:</span>
                            <strong class="text-dark"><?= !empty($userData['created_at']) ? date('d/m/Y', strtotime($userData['created_at'])) : 'N/A' ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjeta del Formulario de Cambio de Contraseña -->
        <div class="col-md-8 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 bg-white">
                <div class="card-header bg-saint-patrick text-white p-3 rounded-top-4">
                    <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
                        <i class="bi bi-shield-lock-fill text-warning"></i>
                        <span>Seguridad y Contraseña</span>
                    </h5>
                </div>

                <div class="card-body p-4">

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show border-0 bg-danger-subtle text-danger py-2 px-3 rounded-3" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show border-0 bg-success-subtle text-success py-2 px-3 rounded-3" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL ?>config/session.php" method="POST" id="formChangePassword">
                        <input type="hidden" name="action" value="change_password">

                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold text-secondary small">Contraseña Actual</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="bi bi-key"></i>
                                </span>
                                <input type="password" 
                                       name="current_password" 
                                       id="current_password" 
                                       class="form-control bg-light border-start-0" 
                                       required 
                                       placeholder="••••••••">
                            </div>
                        </div>

                        <hr class="my-4 text-muted opacity-25">

                        <div class="mb-3">
                            <label for="new_password" class="form-label fw-semibold text-secondary small">Nueva Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" 
                                       name="new_password" 
                                       id="new_password" 
                                       class="form-control bg-light border-start-0" 
                                       required 
                                       minlength="4" 
                                       placeholder="••••••••">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label fw-semibold text-secondary small">Confirmar Nueva Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">
                                    <i class="bi bi-lock-fill"></i>
                                </span>
                                <input type="password" 
                                       id="confirm_password" 
                                       class="form-control bg-light border-start-0" 
                                       required 
                                       placeholder="••••••••">
                            </div>
                            <div id="passwordError" class="invalid-feedback d-none mt-2">
                                <i class="bi bi-x-circle me-1"></i> Las contraseñas no coinciden.
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <a href="<?= BASE_URL ?>index.php?page=dashboard" class="btn btn-outline-secondary px-4 rounded-3">
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-saint-patrick px-4 rounded-3 fw-bold shadow-sm">
                                Actualizar Contraseña
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formChangePassword');
    const newPass = document.getElementById('new_password');
    const confirmPass = document.getElementById('confirm_password');
    const passError = document.getElementById('passwordError');

    form.addEventListener('submit', function (e) {
        if (newPass.value !== confirmPass.value) {
            e.preventDefault();
            confirmPass.classList.add('is-invalid');
            passError.classList.remove('d-none');
            passError.classList.add('d-block');
        } else {
            confirmPass.classList.remove('is-invalid');
            passError.classList.add('d-none');
        }
    });

    confirmPass.addEventListener('input', function() {
        if (newPass.value === confirmPass.value) {
            confirmPass.classList.remove('is-invalid');
            passError.classList.add('d-none');
        }
    });
});
</script>