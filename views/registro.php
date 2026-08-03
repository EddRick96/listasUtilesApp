<?php
checkAuth();
$pdo = getDBConnection();

// 1. Obtener dinámicamente la lista de cursos desde la BD
$stmtCursos = $pdo->query("SELECT id, nombre FROM cursos ORDER BY orden ASC, nombre ASC");
$listaCursos = $stmtCursos->fetchAll(PDO::FETCH_ASSOC);

$cursoSeleccionadoId = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : 0;
$utilesCurso = [];

// 2. Si hay un curso seleccionado, consultar su lista oficial desde `listas_curso`
if ($cursoSeleccionadoId > 0) {
    $stmtUtiles = $pdo->prepare("
        SELECT 
            lc.item_id,
            lc.cantidad_esperada,
            ic.nombre_item,
            ic.descripcion
        FROM listas_curso lc
        INNER JOIN items_catalogo ic ON lc.item_id = ic.id
        WHERE lc.curso_id = :curso_id
        ORDER BY ic.nombre_item ASC
    ");
    $stmtUtiles->execute(['curso_id' => $cursoSeleccionadoId]);
    $utilesCurso = $stmtUtiles->fetchAll(PDO::FETCH_ASSOC);
}

// 3. Procesamiento del Formulario de Registro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'guardar_entrega') {
    try {
        $pdo->beginTransaction();

        $cursoId        = (int)$_POST['curso_id'];
        $padreNombre    = trim($_POST['padre_nombre']);
        $padreTelefono  = trim($_POST['padre_telefono']);
        $padreEmail     = trim($_POST['padre_email']);
        $parentesco     = $_POST['padre_parentesco'];
        $estudianteNom  = trim($_POST['estudiante_nombre']);
        $usuarioId      = $_SESSION['user_id'] ?? null;

        // A) Insertar o reutilizar Representante / Padre
        $stmtPadreCheck = $pdo->prepare("SELECT id FROM padres WHERE email = :email LIMIT 1");
        $stmtPadreCheck->execute(['email' => $padreEmail]);
        $padreExistente = $stmtPadreCheck->fetch(PDO::FETCH_ASSOC);

        if ($padreExistente) {
            $padreId = $padreExistente['id'];
            // Actualizar información por si cambió de teléfono o nombre
            $stmtPadreUpdate = $pdo->prepare("
                UPDATE padres 
                SET nombre_completo = :nombre, telefono = :telefono, parentesco = :parentesco 
                WHERE id = :id
            ");
            $stmtPadreUpdate->execute([
                'nombre'     => $padreNombre,
                'telefono'   => $padreTelefono,
                'parentesco' => $parentesco,
                'id'         => $padreId
            ]);
        } else {
            $stmtPadreInsert = $pdo->prepare("
                INSERT INTO padres (nombre_completo, telefono, email, parentesco) 
                VALUES (:nombre, :telefono, :email, :parentesco)
            ");
            $stmtPadreInsert->execute([
                'nombre'     => $padreNombre,
                'telefono'   => $padreTelefono,
                'email'      => $padreEmail,
                'parentesco' => $parentesco
            ]);
            $padreId = $pdo->lastInsertId();
        }

        // B) Insertar Estudiante
        $stmtEstudiante = $pdo->prepare("
            INSERT INTO estudiantes (padre_id, curso_id, nombre_completo) 
            VALUES (:padre_id, :curso_id, :nombre)
        ");
        $stmtEstudiante->execute([
            'padre_id' => $padreId,
            'curso_id' => $cursoId,
            'nombre'   => $estudianteNom
        ]);
        $estudianteId = $pdo->lastInsertId();

        // C) Evaluar estado general predeterminado
        $articulos = $_POST['items'] ?? [];
        $hasFaltantes = false;

        foreach ($articulos as $item) {
            $esperada  = (int)$item['cantidad_esperada'];
            $entregada = (int)($item['cantidad_entregada'] ?? 0);
            if ($entregada < $esperada) {
                $hasFaltantes = true;
                break;
            }
        }

        $estadoGeneral = $hasFaltantes ? 'Incompleto' : 'Completo';

        // D) Insertar Cabecera de Recepción (`recepcion_listas`)
        $stmtRecepcion = $pdo->prepare("
            INSERT INTO recepcion_listas (estudiante_id, usuario_recepciona_id, fecha_recepcion, estado_general) 
            VALUES (:estudiante_id, :usuario_id, NOW(), :estado_general)
        ");
        $stmtRecepcion->execute([
            'estudiante_id'  => $estudianteId,
            'usuario_id'     => $usuarioId,
            'estado_general' => $estadoGeneral
        ]);
        $recepcionId = $pdo->lastInsertId();

        // E) Insertar Detalle de Recepción (`detalle_recepcion`)
        $stmtDetalle = $pdo->prepare("
            INSERT INTO detalle_recepcion 
            (recepcion_id, item_id, cantidad_esperada, cantidad_entregada, estado, fecha_entregada, fecha_reposicion, observaciones) 
            VALUES (:recepcion_id, :item_id, :esperada, :entregada, :estado, :fecha_entregada, :fecha_reposicion, :observaciones)
        ");

        foreach ($articulos as $item) {
            $itemId    = (int)$item['item_id'];
            $esperada  = (int)$item['cantidad_esperada'];
            $entregada = (int)($item['cantidad_entregada'] ?? 0);
            $estado    = ($entregada >= $esperada) ? 'Completo' : 'Faltante';

            $fechaEntregada  = ($entregada > 0) ? date('Y-m-d H:i:s') : null;
            $fechaReposicion = !empty($item['fecha_reposicion']) ? $item['fecha_reposicion'] : null;
            $observaciones   = trim($item['observaciones'] ?? '');

            $stmtDetalle->execute([
                'recepcion_id'     => $recepcionId,
                'item_id'          => $itemId,
                'esperada'         => $esperada,
                'entregada'        => $entregada,
                'estado'           => $estado,
                'fecha_entregada'  => $fechaEntregada,
                'fecha_reposicion' => $fechaReposicion,
                'observaciones'    => $observaciones
            ]);
        }

        $pdo->commit();
        $_SESSION['success'] = "¡Recepción de útiles registrada exitosamente!";
        header("Location: " . BASE_URL . "index.php?page=detalle&id=" . $recepcionId);
        exit();

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMsg = "Error al guardar el registro: " . $e->getMessage();
    }
}
?>

<div class="container my-4">
    <div class="card shadow border-0 rounded-4">
        <div class="card-header bg-saint-patrick text-white p-3 rounded-top-4">
            <h4 class="mb-0 fw-bold"><i class="bi bi-journal-plus me-2"></i> Formulario de Registro de Recepción de Útiles</h4>
        </div>
        <div class="card-body p-4">

            <?php if (isset($errorMsg)): ?>
                <div class="alert alert-danger border-0 bg-danger-subtle text-danger rounded-3 mb-4"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>index.php?page=registro<?= $cursoSeleccionadoId > 0 ? '&curso_id='.$cursoSeleccionadoId : '' ?>" method="POST" id="formRegistroEntrega">
                <input type="hidden" name="action" value="guardar_entrega">

                <h5 class="text-saint-patrick fw-bold mb-3 border-bottom pb-2">1. Datos del Representante / Padre de Familia</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Nombre Completo</label>
                        <input type="text" name="padre_nombre" class="form-control" required placeholder="ej. Carlos Andrade">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Teléfono de Contacto</label>
                        <input type="tel" name="padre_telefono" class="form-control" required placeholder="ej. 0991234567">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Correo Electrónico</label>
                        <input type="email" name="padre_email" class="form-control" required placeholder="ej. representante@gmail.com">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold small">Parentesco</label>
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
                        <label class="form-label fw-bold small">Nombre Completo del Estudiante</label>
                        <input type="text" name="estudiante_nombre" class="form-control" required placeholder="ej. Mateo Andrade">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Curso Asignado</label>
                        <select name="curso_id" id="selectCurso" class="form-select fw-bold" required onchange="cargarListaCurso(this.value)">
                            <option value="">-- Seleccionar Curso para cargar Lista --</option>
                            <?php foreach ($listaCursos as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $c['id'] === $cursoSeleccionadoId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if ($cursoSeleccionadoId > 0): ?>
                    <h5 class="text-saint-patrick fw-bold mb-3 border-bottom pb-2">
                        3. Detalle de Recepción de Artículos
                    </h5>
                    
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 35%;">Artículo</th>
                                    <th style="width: 12%;" class="text-center">Cant. Esperada</th>
                                    <th style="width: 15%;">Cant. Entregada</th>
                                    <th style="width: 12%;" class="text-center">Estado</th>
                                    <th style="width: 13%;">Fecha Reposición</th>
                                    <th style="width: 13%;">Observaciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($utilesCurso)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="bi bi-info-circle fs-4 d-block mb-2"></i>
                                            No hay una lista de útiles registrada para este curso. Administre la lista desde el módulo correspondiente.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($utilesCurso as $index => $u): ?>
                                        <tr>
                                            <td>
                                                <strong class="text-dark"><?= htmlspecialchars($u['nombre_item']) ?></strong>
                                                <input type="hidden" name="items[<?= $index ?>][item_id]" value="<?= $u['item_id'] ?>">
                                            </td>
                                            <td class="text-center fw-bold text-secondary">
                                                <?= $u['cantidad_esperada'] ?>
                                                <input type="hidden" name="items[<?= $index ?>][cantidad_esperada]" value="<?= $u['cantidad_esperada'] ?>">
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       name="items[<?= $index ?>][cantidad_entregada]" 
                                                       class="form-control input-cant-entregada" 
                                                       min="0" 
                                                       max="<?= $u['cantidad_esperada'] ?>" 
                                                       value="<?= $u['cantidad_esperada'] ?>" 
                                                       oninput="actualizarEstadoFila(this, <?= $u['cantidad_esperada'] ?>)" 
                                                       required>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-success-subtle text-success border border-success-subtle badge-status">Completo</span>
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
                            <a href="<?= BASE_URL ?>index.php?page=dashboard" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" form="formRegistroEntrega" class="btn btn-saint-patrick btn-lg fw-bold shadow-sm">
                                <i class="bi bi-save-fill me-1"></i> Registrar y Guardar Entrega
                            </button>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="alert alert-info text-center py-4 rounded-3">
                        <i class="bi bi-arrow-up-circle fs-3 d-block mb-2 text-saint-patrick"></i>
                        Por favor, seleccione un <strong>Curso Asignado</strong> para cargar automáticamente la lista oficial de útiles.
                    </div>
                <?php endif; ?>

            </form>
        </div>
    </div>
</div>

<script>
function cargarListaCurso(cursoId) {
    if (cursoId) {
        window.location.href = `<?= BASE_URL ?>index.php?page=registro&curso_id=${encodeURIComponent(cursoId)}`;
    }
}

function actualizarEstadoFila(input, esperada) {
    const row = input.closest('tr');
    const badge = row.querySelector('.badge-status');
    const valor = parseInt(input.value) || 0;

    if (valor >= esperada) {
        badge.className = 'badge bg-success-subtle text-success border border-success-subtle badge-status';
        badge.textContent = 'Completo';
    } else {
        badge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle badge-status';
        badge.textContent = 'Faltante';
    }
}
</script>