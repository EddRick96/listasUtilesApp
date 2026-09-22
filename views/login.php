<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Saint Patrick School</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Iconos de Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- Estilos de Login -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4">
            
            <div class="card card-login border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-body p-4 p-sm-5">
                    
                    <!-- Encabezado con Logo del Colegio -->
                    <div class="text-center mb-4">
                        <img src="<?= BASE_URL ?>/assets/img/logo.png" 
                             alt="Saint Patrick School Logo" 
                             class="login-logo mb-3 img-fluid"
                             onerror="this.onerror=null; this.src='https://via.placeholder.com/120x120?text=SPS+Logo';">
                        <h4 class="fw-bold text-dark mb-1">Saint Patrick School</h4>
                        <p class="text-muted small">Plataforma de Control de Útiles Escolares</p>
                    </div>

                    <!-- Mensajes de Alerta/Error -->
                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show text-center py-2 px-3 mb-4 rounded-3 small" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Credenciales incorrectas. Por favor, intente de nuevo.
                            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'logout'): ?>
                        <div class="alert alert-info alert-dismissible fade show text-center py-2 px-3 mb-4 rounded-3 small" role="alert">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            Ha cerrado sesión exitosamente.
                            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Formulario de Inicio de Sesión -->
                    <form action="<?= BASE_URL ?>/index.php?page=login_process" method="POST" id="loginForm">
                        <input type="hidden" name="action" value="login">

                        <!-- Input Correo Electrónico -->
                        <div class="form-floating mb-3">
                            <input type="email" 
                                   class="form-control rounded-3" 
                                   id="email" 
                                   name="email" 
                                   placeholder="correo@saintpatrick.edu.ec" 
                                   required 
                                   autofocus>
                            <label for="email"><i class="bi bi-envelope me-1"></i> Correo Electrónico</label>
                        </div>

                        <!-- Input Contraseña -->
                        <div class="form-floating mb-4">
                            <input type="password" 
                                   class="form-control rounded-3" 
                                   id="password" 
                                   name="password" 
                                   placeholder="Contraseña" 
                                   required>
                            <label for="password"><i class="bi bi-lock me-1"></i> Contraseña</label>
                        </div>

                        <!-- Botón de Ingreso -->
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-bold btn-login shadow-sm">
                                Ingresar al Sistema <i class="bi bi-box-arrow-in-right ms-1"></i>
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Pie de tarjeta -->
                <div class="card-footer bg-light border-0 text-center py-3">
                    <p class="text-muted small mb-0">&copy; <?= date('Y') ?> Saint Patrick School - Todos los derechos reservados.</p>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Scripts Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/bootstrap.bundle.min.js"></script>
</body>
</html>