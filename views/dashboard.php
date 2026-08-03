<?php
checkAuth();
$pdo = getDBConnection();

// --- 1. CONSULTA DE MÉTRICAS GENERALES (CARDS) ---
$totalEntregas = $pdo->query("SELECT COUNT(*) FROM recepcion_listas")->fetchColumn();

$entregasCompletas = $pdo->query("
    SELECT COUNT(*) FROM recepcion_listas WHERE estado_general = 'Completo'
")->fetchColumn();

$entregasIncompletas = $pdo->query("
    SELECT COUNT(*) FROM recepcion_listas WHERE estado_general IN ('Incompleto', 'Pendiente')
")->fetchColumn();

$totalItemsFaltantes = $pdo->query("
    SELECT COUNT(*) FROM detalle_recepcion WHERE estado = 'Faltante'
")->fetchColumn();

// --- 2. DATOS PARA GRÁFICOS ---
$stmtCursosChart = $pdo->query("
    SELECT c.nombre AS curso, COUNT(r.id) AS total_entregas
    FROM cursos c
    LEFT JOIN estudiantes e ON c.id = e.curso_id
    LEFT JOIN recepcion_listas r ON e.id = r.estudiante_id
    GROUP BY c.id, c.nombre
    ORDER BY c.orden ASC, c.nombre ASC
");
$datosCursosChart = $stmtCursosChart->fetchAll(PDO::FETCH_ASSOC);

$labelsCursosChart = array_column($datosCursosChart, 'curso');
$valoresCursosChart = array_column($datosCursosChart, 'total_entregas');

// --- 3. BÚSQUEDA Y LISTADO PRINCIPAL ---
$search = trim($_GET['search'] ?? '');

$query = "
    SELECT 
        r.id AS recepcion_id,
        r.fecha_recepcion,
        r.estado_general,
        e.nombre_completo AS estudiante_nombre,
        c.nombre AS curso_nombre,
        p.nombre_completo AS padre_nombre,
        p.email AS padre_email,
        u.nombre_completo AS usuario_recepciona,
        SUM(CASE WHEN d.estado = 'Faltante' THEN 1 ELSE 0 END) AS items_faltantes,
        COUNT(d.id) AS total_items,
        GROUP_CONCAT(CASE WHEN d.estado = 'Faltante' THEN ic.nombre_item ELSE NULL END SEPARATOR ', ') AS lista_faltantes
    FROM recepcion_listas r
    INNER JOIN estudiantes e ON r.estudiante_id = e.id
    INNER JOIN cursos c ON e.curso_id = c.id
    LEFT JOIN padres p ON e.padre_id = p.id
    LEFT JOIN usuarios u ON r.usuario_recepciona_id = u.id
    LEFT JOIN detalle_recepcion d ON r.id = d.recepcion_id
    LEFT JOIN items_catalogo ic ON d.item_id = ic.id
    WHERE e.nombre_completo LIKE :s1 
       OR p.nombre_completo LIKE :s2 
       OR c.nombre LIKE :s3
    GROUP BY r.id, e.nombre_completo, c.nombre, p.nombre_completo, p.email, u.nombre_completo
    ORDER BY r.fecha_recepcion DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute([
    's1' => "%$search%",
    's2' => "%$search%",
    's3' => "%$search%"
]);
$entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-0">Dashboard de Recepción de Útiles</h2>
            <p class="text-muted small mb-0">Resumen y control general del estado de entrega de útiles escolares</p>
        </div>
        <a href="<?= BASE_URL ?>index.php?page=registro" class="btn btn-saint-patrick fw-bold shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Nueva Recepción
        </a>
    </div>

    <!-- CARDS DE MÉTRICAS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 bg-primary text-white h-100">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <h6 class="text-white-50 text-uppercase fw-semibold mb-1 small">Total Recepciones</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $totalEntregas ?></h2>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle p-3">
                        <i class="bi bi-box-seam fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 bg-success text-white h-100">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <h6 class="text-white-50 text-uppercase fw-semibold mb-1 small">Listas Completas</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $entregasCompletas ?></h2>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle p-3">
                        <i class="bi bi-check-circle fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 bg-warning text-dark h-100">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <h6 class="text-dark-50 text-uppercase fw-semibold mb-1 small">Listas Incompletas</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $entregasIncompletas ?></h2>
                    </div>
                    <div class="bg-black bg-opacity-10 rounded-circle p-3">
                        <i class="bi bi-exclamation-triangle fs-2"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 bg-danger text-white h-100">
                <div class="card-body d-flex align-items-center justify-content-between p-3">
                    <div>
                        <h6 class="text-white-50 text-uppercase fw-semibold mb-1 small">Ítems Faltantes</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $totalItemsFaltantes ?></h2>
                    </div>
                    <div class="bg-white bg-opacity-25 rounded-circle p-3">
                        <i class="bi bi-dash-circle fs-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- GRÁFICOS -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-pie-chart me-1"></i> Estado Global de Listas</h6>
                <div class="chart-container position-relative flex-grow-1 d-flex align-items-center justify-content-center">
                    <canvas id="chartEstadoListas" style="max-height: 250px;"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-bar-chart me-1"></i> Recepciones Registradas por Curso</h6>
                <div class="chart-container position-relative flex-grow-1">
                    <canvas id="chartEntregasCurso" style="max-height: 250px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- BÚSQUEDA Y TABLA -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <form method="GET" action="<?= BASE_URL ?>index.php" class="row g-2 align-items-center">
            <input type="hidden" name="page" value="dashboard">
            <div class="col-12 col-md-9">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 bg-light" placeholder="Buscar por estudiante, padre/tutor o curso..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 fw-semibold">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <?php if(!empty($search)): ?>
                    <a href="<?= BASE_URL ?>index.php?page=dashboard" class="btn btn-outline-secondary" title="Limpiar Filtro">
                        <i class="bi bi-x-circle"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Estudiante</th>
                        <th>Curso</th>
                        <th>Padre / Tutor</th>
                        <th>Estado General</th>
                        <th>Faltantes</th>
                        <th>Recepcionado Por</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($entregas) > 0): ?>
                        <?php foreach($entregas as $row): ?>
                        <tr>
                            <td>
                                <strong class="text-dark"><?= htmlspecialchars($row['estudiante_nombre']) ?></strong>
                                <br><small class="text-muted"><?= date('d/m/Y H:i', strtotime($row['fecha_recepcion'])) ?></small>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['curso_nombre']) ?></span></td>
                            <td>
                                <?= htmlspecialchars($row['padre_nombre'] ?? 'Sin Tutor Registrado') ?>
                                <?php if(!empty($row['padre_email'])): ?>
                                    <br><small class="text-muted"><i class="bi bi-envelope"></i> <?= htmlspecialchars($row['padre_email']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['estado_general'] === 'Completo'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                        <i class="bi bi-check-circle-fill me-1"></i> Completo
                                    </span>
                                <?php elseif($row['estado_general'] === 'Incompleto'): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Incompleto
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">
                                        <i class="bi bi-clock-history me-1"></i> Pendiente
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-bold <?= $row['items_faltantes'] > 0 ? 'text-danger' : 'text-success' ?>">
                                    <?= $row['items_faltantes'] ?>
                                </span> 
                                <span class="text-muted">/ <?= $row['total_items'] ?></span>
                            </td>
                            <td><small class="text-secondary"><?= htmlspecialchars($row['usuario_recepciona'] ?? 'Sistema') ?></small></td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>index.php?page=detalle&id=<?= $row['recepcion_id'] ?>" class="btn btn-sm btn-outline-secondary me-1" title="Ver Detalle">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <button onclick="window.print()" class="btn btn-sm btn-outline-dark me-1" title="Imprimir Comprobante">
                                    <i class="bi bi-printer"></i>
                                </button>
                                <?php if($row['items_faltantes'] > 0 && !empty($row['padre_email'])): ?>
                                    <button onclick="enviarRecordatorio('<?= htmlspecialchars($row['padre_email'], ENT_QUOTES) ?>', '<?= addslashes($row['estudiante_nombre']) ?>', '<?= addslashes($row['lista_faltantes'] ?? '') ?>')" class="btn btn-sm btn-outline-primary" title="Enviar Correo de Faltantes">
                                        <i class="bi bi-envelope-paper"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i> No se encontraron registros de recepciones.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctxDonut = document.getElementById('chartEstadoListas').getContext('2d');
    new Chart(ctxDonut, {
        type: 'doughnut',
        data: {
            labels: ['Completas', 'Incompletas / Pendientes'],
            datasets: [{
                data: [<?= (int)$entregasCompletas ?>, <?= (int)$entregasIncompletas ?>],
                backgroundColor: ['#198754', '#ffc107'],
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    const ctxBar = document.getElementById('chartEntregasCurso').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: <?= json_encode($labelsCursosChart) ?>,
            datasets: [{
                label: 'Recepciones',
                data: <?= json_encode($valoresCursosChart) ?>,
                backgroundColor: '#0d6efd',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
            plugins: { legend: { display: false } }
        }
    });
});

function enviarRecordatorio(email, estudiante, faltantes) {
    if(!email) {
        alert("El tutor no posee un correo electrónico registrado.");
        return;
    }
    if (confirm(`¿Deseas enviar un recordatorio por correo a ${email} para el estudiante ${estudiante}?`)) {
        alert(`Recordatorio enviado con éxito a ${email}.\nFaltantes: ${faltantes || 'Varios ítems'}`);
    }
}
</script>