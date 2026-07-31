<?php
checkAuth();
$pdo = getDBConnection();

// Cursos requeridos
$listaCursos = [
    'Inicial I', 'Inicial II', 'Primero EGB', 'Segundo EGB', 'Tercero EGB', 
    'Cuarto EGB', 'Quinto EGB', 'Sexto EGB', 'Septimo EGB', 'Octavo EGB', 
    'Noveno EGB', 'Decimo EGB', 'Primero BGU', 'Segundo BGU', 'Tercero BGU'
];

$cursoSeleccionado = $_GET['curso'] ?? '';
$utilesCurso = [];

if (!empty($cursoSeleccionado)) {
    $stmt = $pdo->prepare("SELECT * FROM listas_utiles WHERE curso = :c ORDER BY id ASC");
    $stmt->execute(['c' => $cursoSeleccionado]);
    $utilesCurso = $stmt->fetchAll();
}

// Procesamiento de Formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'guardar_entrega') {
    try {
        $pdo->beginTransaction();

        // 1. Insertar Cabecera en la tabla entregas
        $stmtEncabezado = $pdo->prepare("INSERT INTO entregas 
            (padre_nombre, padre_telefono, padre_email, padre_parentesco, estudiante_nombre, curso) 
            VALUES (:padre_nombre, :padre_tel, :padre_email, :parentesco, :estudiante_nombre, :curso)");
        
        $stmtEncabezado->execute([
            'padre_nombre'      => trim($_POST['padre_nombre']),
            'padre_tel'         => trim($_POST['padre_telefono']),
            'padre_email'       => trim($_POST['padre_email']),
            'parentesco'        => $_POST['padre_parentesco'],
            'estudiante_nombre' => trim($_POST['estudiante_nombre']),
            'curso'             => $_POST['curso']
        ]);

        $entregaId = $pdo->lastInsertId();

        // 2. Insertar Detalle de Útiles
        $stmtDetalle = $pdo->prepare("INSERT INTO detalle_entregas 
            (entrega_id, id_item, articulo, cantidad_esperada, cantidad_entregada, estado, fecha_entregada, fecha_reposicion, observaciones) 
            VALUES (:entrega_id, :id_item, :articulo, :esperada, :entregada, :estado, :f_entregada, :f_reposicion, :obs)");

        $articulos = $_POST['items'] ?? [];
        foreach ($articulos as $item) {
            $esperada  = intval($item['cantidad_esperada']);
            $entregada = intval($item['cantidad_entregada'] ?? 0);
            $estado    = ($entregada >= $esperada) ? 'Completo' : 'Faltante';
            
            $fechaEntregada  = ($entregada > 0) ? date('Y-m-d') : null;
            $fechaReposicion = !empty($item['fecha_reposicion']) ? $item['fecha_reposicion'] : null;

            $stmtDetalle->execute([
                'entrega_id'   => $entregaId,
                'id_item'      => $item['id_item'] ?? null,
                'articulo'     => $item['articulo'],
                'esperada'     => $esperada,
                'entregada'    => $entregada,
                'estado'       => $estado,
                'f_entregada'  => $fechaEntregada,
                'f_reposicion' => $fechaReposicion,
                'obs'          => trim($item['observaciones'] ?? '')
            ]);
        }

        $pdo->commit();
        $_SESSION['success'] = "¡Entrega de útiles registrada exitosamente!";
        header("Location: index.php?page=detalle");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $errorMsg = "Error al guardar el registro: " . $e->getMessage();
    }
}
?>

<div class="container my-4">
    <div class="card shadow border-0">
        <div class="card-header bg-saint-patrick text-white p-3">
            <h4 class="mb-0 fw-bold"><i class="bi bi-journal-plus"></i> Formulario de Registro de Recepción de Útiles</h4>
        </div>
        <div class="card-body p-4">

            <?php if (isset($errorMsg)): ?>
                <div class="alert alert-danger"><?= $errorMsg ?></div>
            <?php endif; ?>

            <form action="index.php?page=registro" method="POST" id="formRegistroEntrega">
                <input type="hidden" name="action" value="guardar_entrega">

                <h5 class="text-saint-patrick fw-bold mb-3 border-bottom pb-2">1. Datos del Representante / Padre de Familia</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Nombre Completo</label>
                        <input type="text" name="padre_nombre" class="form-control" required placeholder="ej. Carlos Andrade">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Teléfono de Contacto</label>
                        <input type="tel" name="padre_telefono" class="form-control" required placeholder="ej. 0991234567">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Correo Electrónico</label>
                        <input type="email" name="padre_email" class="form-control" required placeholder="ej. representante@gmail.com">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold">Parentesco</label>
                        <select name="padre_parentesco" class="form-select" required>
                            <option value="Padre">Padre</option>
                            <option value="Madre">Madre</option>
                            <option value="Tutor">Tutor</option>
                        </select>
                    </div>
                </div>

                <h5 class="text-saint-patrick fw-bold mb-3 border-bottom pb-2">2. Datos del Estudiante</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Nombre Completo del Estudiante</label>
                        <input type="text" name="estudiante_nombre" class="form-control" required placeholder="ej. Mateo Andrade">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Curso Asignado</label>
                        <select name="curso" id="selectCurso" class="form-select fw-bold" required onchange="cargarListaCurso(this.value)">
                            <option value="">-- Seleccionar Curso para cargar Lista --</option>
                            <?php foreach ($listaCursos as $c): ?>
                                <option value="<?= $c ?>" <?= $c === $cursoSeleccionado ? 'selected' : '' ?>>
                                    <?= $c ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if (!empty($cursoSeleccionado)): ?>
                    <h5 class="text-saint-patrick fw-bold mb-3 border-bottom pb-2">
                        3. Detalle de Recepción de Artículos (<?= htmlspecialchars($cursoSeleccionado) ?>)
                    </h5>
                    
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 10%;">IdItem</th>
                                    <th style="width: 35%;">Artículo</th>
                                    <th style="width: 10%;" class="text-center">Cant. Requerida</th>
                                    <th style="width: 12%;">Cant. Entregada</th>
                                    <th style="width: 10%;" class="text-center">Estado</th>
                                    <th style="width: 13%;">Fecha Reposición</th>
                                    <th style="width: 10%;">Observaciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($utilesCurso)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">
                                            No hay lista de útiles cargada en el sistema para este curso. Por favor cargue el Excel correspondiente.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($utilesCurso as $index => $u): ?>
                                        <tr>
                                            <td>
                                                <code><?= htmlspecialchars($u['id_item']) ?></code>
                                                <input type="hidden" name="items[<?= $index ?>][id_item]" value="<?= htmlspecialchars($u['id_item']) ?>">
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($u['articulo']) ?>
                                                <input type="hidden" name="items[<?= $index ?>][articulo]" value="<?= htmlspecialchars($u['articulo']) ?>">
                                            </td>
                                            <td class="text-center fw-bold cant-esperada">
                                                <?= $u['cantidad_requerida'] ?>
                                                <input type="hidden" name="items[<?= $index ?>][cantidad_esperada]" value="<?= $u['cantidad_requerida'] ?>">
                                            </td>
                                            <td>
                                                <input type="number" name="items[<?= $index ?>][cantidad_entregada]" 
                                                       class="form-control input-cant-entregada" 
                                                       min="0" max="<?= $u['cantidad_requerida'] ?>" 
                                                       value="<?= $u['cantidad_requerida'] ?>" required>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-success badge-status">Completo</span>
                                            </td>
                                            <td>
                                                <input type="date" name="items[<?= $index ?>][fecha_reposicion]" class="form-control form-control-sm">
                                            </td>
                                            <td>
                                                <input type="text" name="items[<?= $index ?>][observaciones]" class="form-control form-control-sm" placeholder="Opcional">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (!empty($utilesCurso)): ?>
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php?page=dashboard" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-saint-patrick btn-lg fw-bold">
                                <i class="bi bi-save-fill"></i> Registrar y Guardar Entrega
                            </button>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="alert alert-info text-center py-4">
                        <i class="bi bi-arrow-up-circle fs-3 d-block mb-2"></i>
                        Por favor, seleccione un <strong>Curso</strong> en la lista desplegable para cargar la lista oficial de útiles.
                    </div>
                <?php endif; ?>

            </form>
        </div>
    </div>
</div>

<script>
function cargarListaCurso(curso) {
    if (curso) {
        window.location.href = `index.php?page=registro&curso=${encodeURIComponent(curso)}`;
    }
}
</script>