<div class="d-flex justify-content-center align-items-center vh-100">
    <div class="card login-card p-4 w-100">
        <div class="text-center mb-4">
            <img src="assets/img/logo.svg" alt="Saint Patrick School Logo" class="brand-logo mb-2" onerror="this.src='assets/img/logo.png'">
            <h4 class="fw-bold text-saint-patrick">Saint Patrick School</h4>
            <p class="text-muted small">Sistema de Control de Listas de Útiles</p>
        </div>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger py-2 small"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <form action="config/session.php" method="POST">
            <input type="hidden" name="action" value="login">
            <div class="mb-3">
                <label class="form-label small fw-bold">Usuario o Email</label>
                <input type="text" name="username" class="form-control" required placeholder="admin / teacher">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold">Contraseña</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-saint-patrick w-100 fw-bold">Iniciar Sesión</button>
        </form>
    </div>
</div>