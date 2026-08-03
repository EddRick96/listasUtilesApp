<?php
require_once __DIR__ . '/../config/session.php';
checkAuth();

$pdo = getDBConnection();
$id = intval($_GET['id'] ?? 0);

// 1. Obtener datos de la cabecera del comprobante relacionando estudiantes, padres, cursos y usuario receptor
$stmtHeader = $pdo->prepare("
    SELECT 
        r.id AS recepcion_id,
        r.fecha_recepcion,
        r.estado_general,
        e.nombre_completo AS estudiante_nombre,
        c.nombre AS curso_nombre,
        p.nombre_completo AS padre_nombre,
        p.parentesco AS padre_parentesco,
        p.telefono AS padre_telefono,
        p.email AS padre_email,
        u.nombre_completo AS usuario_receptor
    FROM recepcion_listas r
    INNER JOIN estudiantes e ON r.estudiante_id = e.id
    INNER JOIN padres p ON e.padre_id = p.id
    INNER JOIN cursos c ON e.curso_id = c.id
    LEFT JOIN usuarios u ON r.usuario_recepciona_id = u.id
    WHERE r.id = :id
    LIMIT 1
");
$stmtHeader->execute(['id' => $id]);
$entrega = $stmtHeader->fetch(PDO::FETCH_ASSOC);

if (!$entrega) {
    die('<div class="alert alert-danger mb-0">El comprobante solicitado no existe o fue removido.</div>');
}

// 2. Obtener el detalle de la recepción con el nombre del ítem del catálogo
$stmtDetail = $pdo->prepare("
    SELECT 
        d.id,
        d.item_id,
        d.cantidad_esperada,
        d.cantidad_entregada,
        d.estado,
        d.fecha_reposicion,
        d.observaciones,
        ic.nombre_item,
        ic.descripcion
    FROM detalle_recepcion d
    INNER JOIN items_catalogo ic ON d.item_id = ic.id
    WHERE d.recepcion_id = :id
    ORDER BY ic.nombre_item ASC
");
$stmtDetail->execute(['id' => $id]);
$detalles = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="p-4 border rounded-4 bg-white shadow-sm">
    <!-- Encabezado del Comprobante -->
    <div class="text-center mb-4 border-bottom pb-3">
        <h3 class="fw-bold text-saint-patrick mb-1">SAINT PATRICK SCHOOL</h3>
        <p class="text-muted small fw-semibold text-uppercase mb-1">Comprobante de Recepción de Útiles Escolares</p>
        <span class="badge bg-light text-secondary border px-3 py-1">
            <i class="bi bi-receipt me-1"></i> Comprobante N°: <strong>#<?= str_pad($entrega['recepcion_id'], 6, '0', STR_PAD_LEFT) ?></strong>
        </span>
    </div>

    <!-- Información General (Estudiante / Representante) -->
    <div class="row g-3 mb-4 small">
        <div class="col-md-6">
            <div class="p-3 bg-light rounded-3 border h-100">
                <strong class="text-saint-patrick d-block border-bottom pb-1 mb-2"><i class="bi bi-person-fill me-1"></i> Datos del Estudiante</strong>
                <div><strong>Estudiante:</strong> <?= htmlspecialchars($entrega['estudiante_nombre']) ?></div>
                <div><strong>Curso:</strong> <?= htmlspecialchars($entrega['curso_nombre']) ?></div>
                <div><strong>Fecha Recepción:</strong> <?= date('d/m/Y H:i', strtotime($entrega['fecha_recepcion'])) ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-3 bg-light rounded-3 border h-100">
                <strong class="text-saint-patrick d-block border-bottom pb-1 mb-2"><i class="bi bi-people-fill me-1"></i> Datos del Representante</strong>
                <div><strong>Nombre:</strong> <?= htmlspecialchars($entrega['padre_nombre']) ?> (<?= htmlspecialchars($entrega['padre_parentesco']) ?>)</div>
                <div><strong>Teléfono:</strong> <?= htmlspecialchars($entrega['padre_telefono']) ?></div>
                <div><strong>Correo:</strong> <?= htmlspecialchars($entrega['padre_email']) ?></div>
            </div>
        </div>
    </div>

    <!-- Estado General -->
    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
        <span class="fw-bold small text-secondary">Detalle de Útiles Recibidos:</span>
        <div>
            <span class="small me-1">Estado General:</span>
            <?php if ($entrega['estado_general'] === 'Completo'): ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Lista Completa</span>
            <?php else: ?>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">Con Faltantes</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabla de Ítems Entregados -->
    <div class="table-responsive mb-4">
        <table class="table table-sm table-bordered align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 10%;">ID</th>
                    <th style="width: 40%;">Artículo / Descripción</th>
                    <th class="text-center" style="width: 10%;">Esperado</th>
                    <th class="text-center" style="width: 10%;">Entregado</th>
                    <th class="text-center" style="width: 12%;">Estado</th>
                    <th style="width: 18%;">Fecha Reposición</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($detalles)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">No hay artículos registrados en este comprobante.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach($detalles as $d): ?>
                        <tr>
                            <td><code>#<?= $d['item_id'] ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($d['nombre_item']) ?></strong>
                                <?php if (!empty($d['observaciones'])): ?>
                                    <br><small class="text-muted">Obs: <?= htmlspecialchars($d['observaciones']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center fw-semibold text-secondary"><?= $d['cantidad_esperada'] ?></td>
                            <td class="text-center fw-bold"><?= $d['cantidad_entregada'] ?></td>
                            <td class="text-center">
                                <?php if ($d['estado'] === 'Completo'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Completo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Faltante</span>
                                <?php endif; ?>
                            </td>
                            <td><?= !empty($d['fecha_reposicion']) ? date('d/m/Y', strtotime($d['fecha_reposicion'])) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Firmas y Recepción -->
    <div class="row mt-5 pt-3 text-center small">
        <div class="col-6">
            <div class="border-top pt-2 mx-3">
                <strong>Firma del Representante</strong><br>
                <span class="text-muted extra-small"><?= htmlspecialchars($entrega['padre_nombre']) ?></span>
            </div>
        </div>
        <div class="col-6">
            <div class="border-top pt-2 mx-3">
                <strong>Recibido por (Saint Patrick School)</strong><br>
                <span class="text-muted extra-small">Usuario: <?= htmlspecialchars($entrega['usuario_receptor'] ?? 'Sistema') ?></span>
            </div>
        </div>
    </div>
</div>