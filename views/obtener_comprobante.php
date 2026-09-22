<?php
require_once __DIR__ . '/../src/models/ListaUtiles.php';
$id = $_GET['id'] ?? 0;
$listaModel = new ListaUtiles();
$entrega = $listaModel->getEntregaById($id);

if (!$entrega) {
    die("Registro no encontrado.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Entrega #<?= $entrega['id'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body onload="window.print()">
    <div class="container my-5 p-4 border rounded">
        <div class="text-center mb-4">
            <h2>Saint Patrick School</h2>
            <p class="text-muted">Comprobante de Recepción de Útiles Escolares</p>
        </div>
        <div class="row mb-4">
            <div class="col-6">
                <p><strong>Estudiante:</strong> <?= htmlspecialchars($entrega['nombre_estudiante']) ?></p>
                <p><strong>Curso:</strong> <?= htmlspecialchars($entrega['curso']) ?></p>
            </div>
            <div class="col-6 text-end">
                <p><strong>Representante:</strong> <?= htmlspecialchars($entrega['nombre_padre']) ?></p>
                <p><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($entrega['fecha_recepcion'])) ?></p>
            </div>
        </div>

        <table class="table table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Item</th>
                    <th class="text-center">Esperado</th>
                    <th class="text-center">Entregado</th>
                    <th>Estado</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entrega['detalles'] as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['nombre_item']) ?></td>
                        <td class="text-center"><?= $d['cantidad_esperada'] ?></td>
                        <td class="text-center"><?= $d['cantidad_entregada'] ?></td>
                        <td><?= $d['estado'] ?></td>
                        <td><?= htmlspecialchars($d['observaciones']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>