<link rel="stylesheet" href="assets/css/login.css">

<div class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="card border-0 shadow-sm bg-white rounded-4 login-card p-3 p-sm-4">
        
        <div class="text-center mt-3 mb-4">
            <div class="d-inline-flex align-items-center justify-content-center mb-3 brand-logo-container">
                <img src="assets/img/logo.png" alt="Saint Patrick School Logo" class="img-fluid brand-logo-img" onerror="this.onerror=null; this.src='assets/img/logo.png';">
            </div>
            <h4 class="fw-bold text-dark m-0">Saint Patrick School</h4>
            <p class="text-muted small mt-1 mb-0">Sistema de Control de Listas de Útiles</p>
        </div>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger border-0 bg-danger-subtle text-danger py-2 px-3 small rounded-3 mb-4 d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-circle-fill"></i>
                <div><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success border-0 bg-success-subtle text-success py-2 px-3 small rounded-3 mb-4 d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>index.php" method="POST" autocomplete="off">
            <input type="hidden" name="action" value="login">
            
            <div class="mb-3">
                <label for="email" class="form-label text-dark small fw-semibold mb-1">Correo Electrónico</label>
                <div class="input-group login-input-group">
                    <span class="input-group-text border-end-0">
                        <i class="bi bi-envelope fs-5"></i>
                    </span>
                    <input type="email" id="email" name="username" class="form-control border-start-0" required placeholder="correo@saintpatrick.edu.ec">
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label text-dark small fw-semibold mb-1">Contraseña</label>
                <div class="input-group login-input-group">
                    <span class="input-group-text border-end-0">
                        <i class="bi bi-lock fs-5"></i>
                    </span>
                    <input type="password" id="password" name="password" class="form-control border-start-0" required placeholder="••••••••">
                </div>
            </div>

            <button type="submit" class="btn btn-saint-patrick w-100 fw-bold d-flex align-items-center justify-content-center gap-2 mb-2">
                <span>Iniciar Sesión</span>
                <i class="bi bi-arrow-right"></i>
            </button>
        </form>

        <div class="text-center mt-4 mb-2">
            <span class="login-footer-text">
                &copy; <?= date('Y') ?> Saint Patrick School — Plataforma Académica
            </span>
        </div>

    </div>
</div>