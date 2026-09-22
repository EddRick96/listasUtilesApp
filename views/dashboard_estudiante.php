<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-4 text-center p-4">
                <div class="card-body">
                    <i class="bi bi-person-badge text-primary display-3 mb-3"></i>
                    <h3 class="fw-bold">Bienvenido(a), <?= htmlspecialchars($_SESSION['user_name'] ?? 'Usuario') ?></h3>
                    <p class="text-muted">Consulta el estado de entrega de útiles o descarga tus comprobantes en cualquier momento.</p>
                    <div class="d-flex justify-content-center gap-3 mt-4">
                        <a href="<?= BASE_URL ?>/index.php?page=listas" class="btn btn-outline-primary rounded-3 px-4">
                            <i class="bi bi-journal-text me-1"></i> Ver Lista de Útiles
                        </a>
                        <a href="<?= BASE_URL ?>/index.php?page=detalles" class="btn btn-primary rounded-3 px-4">
                            <i class="bi bi-file-earmark-check me-1"></i> Mis Comprobantes
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>