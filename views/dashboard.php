<?php
checkAuth();
$pdo = getDBConnection();

$search = $_GET['search'] ?? '';
$query = "SELECT e.*, 
            SUM(CASE WHEN d.estado = 'Faltante' THEN 1 ELSE 0 END) as items_faltantes,
            COUNT(d.id) as total_items,
            GROUP_CONCAT(CASE WHEN d.estado = 'Faltante' THEN d.articulo ELSE NULL END SEPARATOR ', ') as lista_faltantes
          FROM entregas e 
          LEFT JOIN detalle_entregas d ON e.id = d.entrega_id 
          WHERE e.padre_nombre LIKE :s1 OR e.estudiante_nombre LIKE :s2
          GROUP BY e.id ORDER BY e.fecha_registro DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([
    's1' => "%$search%",
    's2' => "%$search%"
]);
$entregas = $stmt->fetchAll();
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Dashboard de Entregas</h2>
        <a href="index.php?page=registro" class="btn btn-saint-patrick">+ Nueva Entrega</a>
    </div>

    <div class="card p-3 mb-4 shadow-sm">
        <form method="GET" action="index.php" class="row g-2">
            <input type="hidden" name="page" value="dashboard">
            <div class="col-md-10">
                <input type="text" name="search" class="form-control" placeholder="Buscar por nombre de padre o estudiante..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-secondary w-100">Filtrar</button>
            </div>
        </form>
    </div>

    <div class="table-responsive bg-white rounded shadow-sm p-3">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Estudiante</th>
                    <th>Curso</th>
                    <th>Padre / Tutor</th>
                    <th>Estado Entrega</th>
                    <th>Faltantes</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($entregas as $row): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['estudiante_nombre']) ?></strong></td>
                    <td><?= htmlspecialchars($row['curso']) ?></td>
                    <td><?= htmlspecialchars($row['padre_nombre']) ?><br><small class="text-muted"><?= htmlspecialchars($row['padre_email']) ?></small></td>
                    <td>
                        <?php if($row['items_faltantes'] == 0): ?>
                            <span class="badge bg-success">Completo</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Incompleto</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="fw-bold text-danger"><?= $row['items_faltantes'] ?></span> / <?= $row['total_items'] ?></td>
                    <td class="text-end">
                        <button onclick="window.print()" class="btn btn-sm btn-outline-dark me-1">🖨️ Imprimir</button>
                        <?php if($row['items_faltantes'] > 0): ?>
                            <button onclick="enviarRecordatorio('<?= htmlspecialchars($row['padre_email'], ENT_QUOTES) ?>', '<?= addslashes($row['estudiante_nombre']) ?>', '<?= addslashes($row['lista_faltantes'] ?? '') ?>')" class="btn btn-sm btn-outline-primary">✉️ Email Recordatorio</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>