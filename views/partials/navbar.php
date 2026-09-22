<?php
$userRole = $_SESSION['role'] ?? 'estudiante';
$userName = $_SESSION['user_name'] ?? 'Usuario';
$currentPage = $_GET['page'] ?? 'dashboard';
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container-fluid px-4">
        <!-- Brand / Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= BASE_URL ?>/index.php?page=dashboard">
            <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo" width="35" height="35" class="d-inline-block align-text-top">
            <span>Saint Patrick School</span>
        </a>

        <!-- Toggle Button for Mobile -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMainContent" aria-controls="navbarMainContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar Links -->
        <div class="collapse navbar-collapse" id="navbarMainContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <!-- Dashboard / Inicio -->
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'dashboard' ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/index.php?page=dashboard">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                </li>

                <!-- Opciones visibles para Admin y Docentes -->
                <?php if (in_array($userRole, ['admin', 'docente', 'teacher'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'registro' ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/index.php?page=registro">
                            <i class="bi bi-journal-plus me-1"></i> Nueva Entrega
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'detalles' ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/index.php?page=detalles">
                            <i class="bi bi-card-checklist me-1"></i> Control Entregas
                        </a>
                    </li>
                <?php endif; ?>

                <!-- Catálogo de Útiles (Todos los Roles) -->
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'listas' ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/index.php?page=listas">
                        <i class="bi bi-box-seam me-1"></i> Catálogo de Útiles
                    </a>
                </li>

                <!-- Exclusivo Administrador -->
                <?php if ($userRole === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'usuarios' ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/index.php?page=usuarios">
                            <i class="bi bi-people-fill me-1"></i> Gestión Usuarios
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Dropdown Usuario / Perfil -->
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="userMenuDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle fs-5"></i>
                        <span><?= htmlspecialchars($userName) ?></span>
                        <span class="badge bg-primary rounded-pill text-uppercase ms-1"><?= htmlspecialchars($userRole) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="userMenuDropdown">
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/index.php?page=perfil">
                                <i class="bi bi-key me-2"></i> Cambiar Contraseña
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>