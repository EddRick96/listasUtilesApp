<?php
checkAuth();
$pdo = getDBConnection();

// 1. Obtener la lista dinámica de cursos para el selector de filtro
$stmtCursos = $pdo->query("SELECT id, nombre FROM cursos ORDER BY orden ASC, nombre ASC");
$listaCursos = $stmtCursos->fetchAll(PDO::FETCH_ASSOC);

// 2. Filtros de Búsqueda
$filtroTexto  = trim($_GET['search'] ?? '');
$filtroCurso  = $_GET['curso_id'] ?? '';
$filtroEstado = $_GET['estado'] ?? '';

// 3. Construcción dinámica de consulta SQL adaptada al nuevo esquema relacional
$sql = "SELECT 
            r.id AS recepcion_id,
            r.fecha_recepcion,
            r.estado_general,
            e.id AS estudiante_id,
            e.nombre_completo AS estudiante_nombre,
            c.id AS curso_id,
            c.nombre AS curso_nombre,
            p.nombre_completo AS padre_nombre,
            p.parentesco AS padre_parentesco,
            p.telefono AS padre_telefono,
            p.email AS padre_email,
            COUNT(d.id) AS total_items,
            SUM(CASE WHEN d.estado = 'Faltante' THEN 1 ELSE 0 END) AS items_faltantes,
            GROUP_CONCAT(
                CASE WHEN d.estado = 'Faltante' 
                THEN CONCAT(ic.nombre_item, ' (Faltan: ', (d.cantidad_esperada - d.cantidad_entregada), ')') 
                ELSE NULL END SEPARATOR '||'
            ) AS resumen_faltantes
        FROM recepcion_listas r
        INNER JOIN estudiantes e ON r.estudiante_id = e.id
        INNER JOIN padres p ON e.padre_id = p.id
        INNER JOIN cursos c ON e.curso_id = c.id
        LEFT JOIN detalle_recepcion d ON r.id = d.recepcion_id
        LEFT JOIN items_catalogo ic ON d.item_id = ic.id
        WHERE 1=1";

$params = [];

if (!empty($filtroTexto)) {
    $sql .= " AND (p.nombre_completo LIKE :txt OR e.nombre_completo LIKE :txt)";
    $params['txt'] = "%{$filtroTexto}%";
}

if (!empty($filtroCurso)) {
    $sql .= " AND c.id = :curso_id";
    $params['curso_id'] = (int)$filtroCurso;
}

if (!empty($filtroEstado)) {
    if ($filtroEstado === 'Completo') {
        $sql .= " AND r.estado_general = 'Completo'";
    } elseif ($filtroEstado === 'Incompleto') {
        $sql .= " AND r.estado_general = 'Incompleto'";
    }
}

$sql .= " GROUP BY r.id ORDER BY r.fecha_recepcion DESC";

$stmtRecepciones = $pdo->prepare($sql);
$stmtRecepciones->execute($params);
$entregas = $stmtRecepciones->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid px-4 my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h3 class="text-saint-patrick fw-bold mb-0">
            <i class="bi bi-card-checklist me-1"></i> Control y Detalle de Entregas
        </h3>
        <a href="<?= BASE_URL ?>index.php?page=registro" class="btn btn-saint-patrick shadow-sm fw-bold">
            <i class="bi bi-plus-circle me-1"></i> Nueva Entrega
        </a>
    </div>

    <!-- Tarjeta de Filtros de Búsqueda -->
    <div class="card shadow-sm border-0 rounded-4 mb-4 no-print bg-white">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>index.php" class="row g-2 align-items-center">
                <input type="hidden" name="page" value="detalle">
                
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Buscar por Nombre de Padre o Estudiante..." value="<?= htmlspecialchars($filtroTexto) ?>">
                </div>

                <div class="col-md-3">
                    <select name="curso_id" class="form-select">
                        <option value="">-- Todos los Cursos --</option>
                        <?php foreach($listaCursos as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (string)$c['id'] === (string)$filtroCurso ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <select name="estado" class="form-select">
                        <option value="">-- Todos los Estados --</option>
                        <option value="Completo" <?= $filtroEstado === 'Completo' ? 'selected' : '' ?>>Lista Completa</option>
                        <option value="Incompleto" <?= $filtroEstado === 'Incompleto' ? 'selected' : '' ?>>Con Faltantes</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-saint-patrick w-100 fw-bold">
                        <i class="bi bi-filter me-1"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla Principal de Registro de Entregas -->
    <div class="card shadow-sm border-0 rounded-4 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Estudiante</th>
                            <th>Curso</th>
                            <th>Padre / Tutor</th>
                            <th>Contacto</th>
                            <th class="text-center">Estado Lista</th>
                            <th class="text-center">Artículos Faltantes</th>
                            <th class="text-center pe-3 no-print">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($entregas)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i> No se encontraron entregas con los criterios seleccionados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($entregas as $row): ?>
                                <tr>
                                    <td class="ps-3">
                                        <strong class="text-dark d-block"><?= htmlspecialchars($row['estudiante_nombre']) ?></strong>
                                        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y H:i', strtotime($row['fecha_recepcion'])) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                            <?= htmlspecialchars($row['curso_nombre']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($row['padre_nombre']) ?> 
                                        <small class="text-muted d-block">(<?= htmlspecialchars($row['padre_parentesco']) ?>)</small>
                                    </td>
                                    <td>
                                        <small class="d-block text-secondary"><i class="bi bi-telephone me-1"></i> <?= htmlspecialchars($row['padre_telefono']) ?></small>
                                        <small class="d-block text-secondary"><i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($row['padre_email']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['estado_general'] === 'Completo' || $row['items_faltantes'] == 0): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">Lista Completa</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2"><?= $row['items_faltantes'] ?> Faltantes</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center fw-bold">
                                        <?php if ($row['items_faltantes'] > 0): ?>
                                            <span class="text-danger"><?= $row['items_faltantes'] ?> item(s)</span>
                                        <?php else: ?>
                                            <span class="text-success">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center pe-3 no-print">
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary shadow-sm" 
                                                    onclick="verVistaPrevia(<?= $row['recepcion_id'] ?>)" title="Vista Previa">
                                                <i class="bi bi-eye-fill"></i>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-outline-dark shadow-sm" 
                                                    onclick="imprimirEntrega(<?= $row['recepcion_id'] ?>)" title="Imprimir">
                                                <i class="bi bi-printer-fill"></i>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-outline-danger shadow-sm" 
                                                    onclick="descargarPDFEntrega(<?= $row['recepcion_id'] ?>)" title="Descargar PDF">
                                                <i class="bi bi-file-earmark-pdf-fill"></i>
                                            </button>

                                            <?php if ($row['items_faltantes'] > 0): ?>
                                                <button type="button" class="btn btn-sm btn-outline-warning shadow-sm" 
                                                        onclick="enviarRecordatorio('<?= $row['padre_email'] ?>', '<?= addslashes($row['estudiante_nombre']) ?>', '<?= addslashes(str_replace('||', ', ', $row['resumen_faltantes'] ?? '')) ?>')" title="Enviar Email">
                                                    <i class="bi bi-envelope-at-fill"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal para Vista Previa e Impresión -->
<div class="modal fade" id="modalPreview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-saint-patrick text-white rounded-top-4 no-print">
                <h5 class="modal-title fw-bold"><i class="bi bi-receipt me-2"></i> Comprobante de Recepción de Útiles</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="areaImpresionPDF">
                <!-- Se carga dinámicamente el comprobante mediante JavaScript -->
            </div>
            <div class="modal-footer border-0 bg-light rounded-bottom-4 no-print">
                <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-saint-patrick px-4 fw-bold" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Imprimir
                </button>
            </div>
        </div>
    </div>
</div>