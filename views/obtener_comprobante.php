<?php
require_once __DIR__ . '/../config/session.php';
checkAuth();

$pdo = getDBConnection();
$id = intval($_GET['id'] ?? 0);

// Cabecera
$stmt = $pdo->prepare("SELECT * FROM entregas WHERE id = :id");
$stmt->execute(['id' => $id]);
$entrega = $stmt->fetch();

if (!$entrega) {
    die("Comprobante no encontrado.");
}

// Detalle
$stmtD = $pdo->prepare("SELECT * FROM detalle_entregas WHERE entrega_id = :id");
$stmtD->execute(['id' => $id]);
$detalles = $stmtD->fetchAll();
?>

<div class="p-3 border rounded bg-white">
    <div class="text-center mb-4">
        <h3 class="fw-bold text-saint-patrick mb-0">SAINT PATRICK SCHOOL</h3>
        <p class="text-muted small mb-0">Comprobante de Recepción de Útiles Escolares</p>
        <small class="text-muted">Fecha Registro: <?= date('d/m/Y H:i', strtotime($entrega['fecha_registro'])) ?></small>
    </div>

    <div class="row mb-3 small">
        <div class="col-6">
            <strong>Estudiante:</strong> <?= htmlspecialchars($entrega['estudiante_nombre']) ?><br>
            <strong>Curso:</strong> <?= htmlspecialchars($entrega['curso']) ?>
        </div>
        <div class="col-6 text-end">
            <strong>Representante:</strong> <?= htmlspecialchars($entrega['padre_nombre']) ?> (<?= $entrega['padre_parentesco'] ?>)<br>
            <strong>Teléfono / Email:</strong> <?= htmlspecialchars($entrega['padre_telefono']) ?> | <?= htmlspecialchars($entrega['padre_email']) ?>
        </div>
    </div>

    <table class="table table-sm table-bordered align-middle small">
        <thead class="table-light">
            <tr>
                <th>Item</th>
                <th>Artículo</th>
                <th class="text-center">Requerido</th>
                <th class="text-center">Entregado</th>
                <th class="text-center">Estado</th>
                <th>Fecha Reposición</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($detalles as $d): ?>
                <tr>
                    <td><code><?= htmlspecialchars($d['id_item']) ?></code></td>
                    <td><?= htmlspecialchars($d['articulo']) ?></td>
                    <td class="text-center"><?= $d['cantidad_esperada'] ?></td>
                    <td class="text-center"><?= $d['cantidad_entregada'] ?></td>
                    <td class="text-center">
                        <span class="badge <?= $d['estado']==='Completo'?'bg-success':'bg-warning text-dark' ?>">
                            <?= $d['estado'] ?>
                        </span>
                    </td>
                    <td><?= $d['fecha_reposicion'] ? date('d/m/Y', strtotime($d['fecha_reposicion'])) : '-' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row mt-5 pt-4 text-center small">
        <div class="col-6">
            ___________________________________<br>
            Firma del Representante
        </div>
        <div class="col-6">
            ___________________________________<br>
            Recibido por (Saint Patrick School)
        </div>
    </div>
</div>