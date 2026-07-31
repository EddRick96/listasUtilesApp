<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-saint-patrick text-white p-3">
                    <h5 class="mb-0 fw-bold d-flex align-items-center gap-2">
                        <i class="bi bi-shield-lock-fill text-warning"></i>
                        <span>Cambiar Contraseña</span>
                    </h5>
                </div>

                <div class="card-body p-4">

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show border-0 bg-danger-subtle text-danger" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show border-0 bg-success-subtle text-success" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form action="config/session.php" method="POST" id="formChangePassword">
                        <input type="hidden" name="action" value="change_password">

                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold text-secondary">Contraseña Actual</label>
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

                        <hr class="my-4 text-muted">

                        <div class="mb-3">
                            <label for="new_password" class="form-label fw-semibold text-secondary">Nueva Contraseña</label>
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
                            <label for="confirm_password" class="form-label fw-semibold text-secondary">Confirmar Nueva Contraseña</label>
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
                            <div id="passwordError" class="invalid-feedback d-none">
                                Las contraseñas no coinciden.
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <a href="index.php?page=dashboard" class="btn btn-outline-secondary px-4 rounded-3">
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-saint-patrick px-4 rounded-3 fw-bold">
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