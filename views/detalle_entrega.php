<?php
require_once __DIR__ . '/../src/models/ListaUtiles.php';
$listaModel = new ListaUtiles();
$entregas = $listaModel->getAllEntregas();
?>

<div class="container py-4">
    <h3 class="fw-bold mb-4">Detalle General de Entregas</h3>
    
    <!-- Filtros dinámicos -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <input type="text" id="filterInput" class="form-control" placeholder="Buscar por tutor o estudiante...">
        </div>
        <div class="col-md-4">
            <select id="filterEstado" class="form-select">
                <option value="">Todos los Estados</option>
                <option value="Completo">Lista Completa</option>
                <option value="Faltante">Con Faltantes</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle border" id="tablaEntregas">
            <thead class="table-dark">
                <tr>
                    <th>Fecha</th>
                    <th>Tutor</th>
                    <th>Estudiante</th>
                    <th>Curso</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entregas as $e): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($e['fecha_recepcion'])) ?></td>
                        <td><?= htmlspecialchars($e['padre_nombre']) ?></td>
                        <td><?= htmlspecialchars($e['estudiante_nombre']) ?></td>
                        <td><?= htmlspecialchars($e['curso']) ?></td>
                        <td class="text-center">
                            <?php if ($e['items_faltantes'] == 0): ?>
                                <span class="badge bg-success">Completo</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark"><?= $e['items_faltantes'] ?> Faltante(s)</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?= BASE_URL ?>/index.php?page=comprobante&id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank">Imprimir</a>
                            <button onclick="enviarMail(<?= $e['id'] ?>)" class="btn btn-sm btn-outline-secondary">Email</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>