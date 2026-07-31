<link rel="stylesheet" href="css/styles/login.css">

<div class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="card border-0 shadow-sm bg-white rounded-4 login-card p-3 p-sm-4">
        
        <div class="text-center mt-3 mb-4">
            <div class="d-inline-flex align-items-center justify-content-center mb-3 brand-logo-container">
                <img src="../assets/img/logo.png" alt="Saint Patrick School Logo" class="img-fluid brand-logo-img" onerror="this.onerror=null; this.src='assets/img/logo.png';">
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

        <form action="config/session.php" method="POST" autocomplete="off">
            <input type="hidden" name="action" value="login">
            
            <div class="mb-3">
                <label class="form-label text-dark small fw-semibold mb-1">Usuario o Email</label>
                <div class="input-group login-input-group">
                    <span class="input-group-text border-end-0">
                        <i class="bi bi-person fs-5"></i>
                    </span>
                    <input type="text" name="username" class="form-control border-start-0" required placeholder="admin / teacher">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label text-dark small fw-semibold mb-1">Contraseña</label>
                <div class="input-group login-input-group">
                    <span class="input-group-text border-end-0">
                        <i class="bi bi-lock fs-5"></i>
                    </span>
                    <input type="password" name="password" class="form-control border-start-0" required placeholder="••••••••">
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