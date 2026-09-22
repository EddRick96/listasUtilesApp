<?php
require_once __DIR__ . '/../src/models/ListaUtiles.php';
$model = new ListaUtiles();
$cursos = $model->getCursos();
$entregas = $model->getAllEntregas();
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">Panel de Administración</h2>
            <p class="text-muted mb-0">Gestión global de entregas e inventario</p>
        </div>
        <a href="<?= BASE_URL ?>/index.php?page=registro" class="btn btn-primary fw-bold">
            <i class="bi bi-plus-lg me-1"></i> Nueva Entrega
        </a>
    </div>

    <!-- Gráfica de Métricas Globales con Filtro -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 border-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-bar-chart-fill me-2"></i>Resumen de Ítems Ingresados
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <label for="filterCursoDashboard" class="form-label mb-0 small text-muted fw-bold">Filtrar:</label>
                        <select id="filterCursoDashboard" class="form-select form-select-sm rounded-3">
                            <option value="0">Todos los Cursos (Total Global)</option>
                            <?php foreach ($cursos as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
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

    <!-- Tabla Resumen de Entregas Recientes -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Últimas Entregas Registradas</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Estudiante</th>
                            <th>Tutor</th>
                            <th>Curso</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($entregas, 0, 5) as $e): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($e['fecha_recepcion'])) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($e['estudiante_nombre']) ?></td>
                                <td><?= htmlspecialchars($e['padre_nombre']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($e['curso']) ?></span></td>
                                <td class="text-center">
                                    <?php if ($e['items_faltantes'] == 0): ?>
                                        <span class="badge bg-success">Completo</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><?= $e['items_faltantes'] ?> Faltante(s)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/index.php?page=comprobante&id=<?= $e['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-circle" title="Imprimir">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>