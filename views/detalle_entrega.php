<?php
checkAuth();
$pdo = getDBConnection();

// Filtros
$filtroTexto  = trim($_GET['search'] ?? '');
$filtroCurso  = $_GET['curso'] ?? '';
$filtroEstado = $_GET['estado'] ?? '';

// Construcción dinámica de consulta SQL
$sql = "SELECT e.*, 
            COUNT(d.id) as total_items,
            SUM(CASE WHEN d.estado = 'Faltante' THEN 1 ELSE 0 END) as items_faltantes,
            GROUP_CONCAT(CASE WHEN d.estado = 'Faltante' THEN CONCAT(d.articulo, ' (Faltan: ', (d.cantidad_esperada - d.cantidad_entregada), ')') ELSE NULL END SEPARATOR '||') as resumen_faltantes
        FROM entregas e
        LEFT JOIN detalle_entregas d ON e.id = d.entrega_id
        WHERE 1=1";

$params = [];

if (!empty($filtroTexto)) {
    $sql .= " AND (e.padre_nombre LIKE :txt OR e.estudiante_nombre LIKE :txt)";
    $params['txt'] = "%{$filtroTexto}%";
}

if (!empty($filtroCurso)) {
    $sql .= " AND e.curso = :curso";
    $params['curso'] = $filtroCurso;
}

$sql .= " GROUP BY e.id ORDER BY e.fecha_registro DESC";

$entregasRaw = $pdo->prepare($sql);
$entregasRaw->execute($params);
$entregas = $entregasRaw->fetchAll();

// Filtrado secundario por Estado en PHP
if (!empty($filtroEstado)) {
    $entregas = array_filter($entregas, function($item) use ($filtroEstado) {
        if ($filtroEstado === 'Completo') return $item['items_faltantes'] == 0;
        if ($filtroEstado === 'Faltante') return $item['items_faltantes'] > 0;
        return true;
    });
}

$listaCursos = [
    'Inicial I', 'Inicial II', 'Primero EGB', 'Segundo EGB', 'Tercero EGB', 
    'Cuarto EGB', 'Quinto EGB', 'Sexto EGB', 'Septimo EGB', 'Octavo EGB', 
    'Noveno EGB', 'Decimo EGB', 'Primero BGU', 'Segundo BGU', 'Tercero BGU'
];
?>

<div class="container-fluid px-4 my-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="text-saint-patrick fw-bold mb-0">
            <i class="bi bi-card-checklist"></i> Control y Detalle de Entregas
        </h3>
        <a href="index.php?page=registro" class="btn btn-saint-patrick">
            <i class="bi bi-plus-circle"></i> Nueva Entrega
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4 no-print">
        <div class="card-body p-3">
            <form method="GET" action="index.php" class="row g-2">
                <input type="hidden" name="page" value="detalle">
                
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Buscar por Nombre de Padre o Estudiante..." value="<?= htmlspecialchars($filtroTexto) ?>">
                </div>

                <div class="col-md-3">
                    <select name="curso" class="form-select">
                        <option value="">-- Todos los Cursos --</option>
                        <?php foreach($listaCursos as $c): ?>
                            <option value="<?= $c ?>" <?= $c === $filtroCurso ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <select name="estado" class="form-select">
                        <option value="">-- Todos los Estados --</option>
                        <option value="Completo" <?= $filtroEstado==='Completo'?'selected':'' ?>>Lista Completa</option>
                        <option value="Faltante" <?= $filtroEstado==='Faltante'?'selected':'' ?>>Con Faltantes</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-saint-patrick w-100">
                        <i class="bi bi-filter"></i> Filtrar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Estudiante</th>
                            <th>Curso</th>
                            <th>Padre / Tutor</th>
                            <th>Contacto</th>
                            <th class="text-center">Estado Lista</th>
                            <th class="text-center">Artículos Faltantes</th>
                            <th class="text-center no-print">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($entregas)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">No se encontraron entregas con los criterios seleccionados.</td></tr>
                        <?php else: ?>
                            <?php foreach ($entregas as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['estudiante_nombre']) ?></strong></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['curso']) ?></span></td>
                                    <td><?= htmlspecialchars($row['padre_nombre']) ?> <small class="text-muted">(<?= $row['padre_parentesco'] ?>)</small></td>
                                    <td>
                                        <small class="d-block"><i class="bi bi-telephone"></i> <?= htmlspecialchars($row['padre_telefono']) ?></small>
                                        <small class="d-block"><i class="bi bi-envelope"></i> <?= htmlspecialchars($row['padre_email']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row['items_faltantes'] == 0): ?>
                                            <span class="badge bg-success px-3 py-2">Lista Completa</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark px-3 py-2"><?= $row['items_faltantes'] ?> Faltantes</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center fw-bold">
                                        <?php if ($row['items_faltantes'] > 0): ?>
                                            <span class="text-danger"><?= $row['items_faltantes'] ?> item(s)</span>
                                        <?php else: ?>
                                            <span class="text-success">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center no-print">
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    onclick="verVistaPrevia(<?= $row['id'] ?>)" title="Vista Previa">
                                                <i class="bi bi-eye-fill"></i>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-outline-dark" 
                                                    onclick="imprimirEntrega(<?= $row['id'] ?>)" title="Imprimir">
                                                <i class="bi bi-printer-fill"></i>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    onclick="descargarPDFEntrega(<?= $row['id'] ?>)" title="Descargar PDF">
                                                <i class="bi bi-file-earmark-pdf-fill"></i>
                                            </button>

                                            <?php if ($row['items_faltantes'] > 0): ?>
                                                <button type="button" class="btn btn-sm btn-outline-warning" 
                                                        onclick="enviarRecordatorio('<?= $row['padre_email'] ?>', '<?= addslashes($row['estudiante_nombre']) ?>', '<?= addslashes(str_replace('||', ', ', $row['resumen_faltantes'])) ?>')" title="Enviar Email">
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

<div class="modal fade" id="modalPreview" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-saint-patrick text-white no-print">
                <h5 class="modal-title"><i class="bi bi-receipt"></i> Comprobante de Recepción de Útiles</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="areaImpresionPDF">
                </div>
            <div class="modal-footer no-print">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-dark" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
            </div>
        </div>
    </div>
</div>