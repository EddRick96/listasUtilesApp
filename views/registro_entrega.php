<?php
require_once __DIR__ . '/../src/models/ListaUtiles.php';
$listaModel = new ListaUtiles();
$cursos = $listaModel->getCursos();

$cursoSeleccionadoId = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : 0;
$utilesCurso = $cursoSeleccionadoId > 0 ? $listaModel->getUtilesByCurso($cursoSeleccionadoId) : [];
?>

<div class="container py-4">
    <h3 class="fw-bold text-saint-patrick mb-4">Registro de Entrega de Útiles</h3>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger">Ocurrió un error al guardar la entrega.</div>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/index.php?page=registro_guardar" method="POST" id="formRegistroEntrega">
        <div class="row g-3 mb-4">
            <h5 class="fw-bold border-bottom pb-2">1. Datos del Representante</h5>
            <div class="col-md-6">
                <label class="form-label">Nombre Completo</label>
                <input type="text" name="tutor" class="form-control" placeholder="ej. Carlos Andrade" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Teléfono</label>
                <input type="text" name="telefono" class="form-control" placeholder="ej. 0995635421" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="ej. tutor@ejemplo.com" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Parentesco</label>
                <select name="parentesco" class="form-select" required>
                    <option value="Padre">Padre</option>
                    <option value="Madre">Madre</option>
                    <option value="Tutor">Tutor Legal</option>
                </select>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <h5 class="fw-bold border-bottom pb-2">2. Datos del Estudiante</h5>
            <div class="col-md-6">
                <label class="form-label">Nombre del Estudiante</label>
                <input type="text" name="estudiante" class="form-control" placeholder="ej. Juan Pérez" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Curso</label>
                <select name="curso_id" class="form-select" onchange="location = this.value;" required>
                    <option value="">-- Seleccionar Curso para cargar Lista --</option>
                    <?php foreach ($cursos as $c): ?>
                        <option value="<?= BASE_URL ?>/index.php?page=registro&curso_id=<?= $c['id'] ?>" <?= $cursoSeleccionadoId == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php if ($cursoSeleccionadoId > 0): ?>
            <h5 class="fw-bold mb-3 border-bottom pb-2">3. Detalle de Recepción de Artículos</h5>
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Artículo</th>
                            <th class="text-center">Cant. Esperada</th>
                            <th>Cant. Entregada</th>
                            <th>Fecha Reposición</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($utilesCurso as $index => $u): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($u['nombre_item']) ?></strong>
                                    <input type="hidden" name="items[<?= $index ?>][item_id]" value="<?= $u['item_id'] ?>">
                                </td>
                                <td class="text-center fw-bold"><?= $u['cantidad_esperada'] ?>
                                    <input type="hidden" name="items[<?= $index ?>][cantidad_esperada]" value="<?= $u['cantidad_esperada'] ?>">
                                </td>
                                <td>
                                    <input type="number" name="items[<?= $index ?>][cantidad_entregada]" class="form-control" min="0" max="<?= $u['cantidad_esperada'] ?>" value="<?= $u['cantidad_esperada'] ?>" required>
                                </td>
                                <td>
                                    <input type="date" name="items[<?= $index ?>][fecha_reposicion]" class="form-control">
                                </td>
                                <td>
                                    <input type="text" name="items[<?= $index ?>][observaciones]" class="form-control">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Botón de Envío Habilitado al Seleccionar Curso -->
            <div class="d-grid gap-2 d-md-flex justify-md-end mb-4">
                <button type="submit" class="btn btn-primary btn-lg px-5">
                    <i class="bi bi-save-fill me-1"></i> Registrar y Guardar Entrega
                </button>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center py-4 rounded-3">
                <i class="bi bi-arrow-up-circle fs-3 d-block mb-2"></i>
                Por favor, seleccione un <strong>Curso Asignado</strong> para cargar automáticamente la lista oficial de útiles.
            </div>
        <?php endif; ?>
    </form>
</div>