<?php
require_once __DIR__ . '/../src/models/ListaUtiles.php';
$model = new ListaUtiles();
$cursos = $model->getCursos();
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">Panel de Docente</h2>
            <p class="text-muted mb-0">Monitoreo de recepción de útiles por curso</p>
        </div>
    </div>

    <!-- Gráfica de Métricas de Ítems -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 border-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="fw-bold mb-0 text-success">
                        <i class="bi bi-pie-chart-fill me-2"></i>Estadísticas de Artículos Entregados
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <label for="filterCursoDashboard" class="form-label mb-0 small text-muted fw-bold">Curso:</label>
                        <select id="filterCursoDashboard" class="form-select form-select-sm rounded-3">
                            <option value="0">Vista General (Todos)</option>
                            <?php foreach ($cursos as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre_curso']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height:320px;">
                        <canvas id="itemsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>