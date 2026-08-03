<?php
checkAdmin();
$pdo = getDBConnection();

// 1. Obtener cursos disponibles desde la tabla `cursos` ordenados
$cursosStmt = $pdo->query("SELECT id, nombre FROM cursos ORDER BY orden ASC, nombre ASC");
$cursos = $cursosStmt->fetchAll(PDO::FETCH_ASSOC);

// Determinar el curso seleccionado por defecto (el primero de la lista si existe)
$cursoSeleccionadoId = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : ($cursos[0]['id'] ?? 0);

// 2. Obtener los útiles del curso seleccionado mediante la tabla relacional `listas_curso` e `items_catalogo`
$utiles = [];
if ($cursoSeleccionadoId > 0) {
    $utilesStmt = $pdo->prepare("
        SELECT 
            lc.id AS lista_curso_id,
            lc.cantidad_esperada,
            ic.id AS item_id,
            ic.nombre_item,
            ic.descripcion
        FROM listas_curso lc
        INNER JOIN items_catalogo ic ON lc.item_id = ic.id
        WHERE lc.curso_id = :curso_id
        ORDER BY ic.nombre_item ASC
    ");
    $utilesStmt->execute(['curso_id' => $cursoSeleccionadoId]);
    $utiles = $utilesStmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="container my-4">
    <h2 class="text-saint-patrick fw-bold mb-3"><i class="bi bi-list-task me-2"></i> Administración de Listas de Útiles</h2>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success border-0 bg-success-subtle text-success py-2 px-3 rounded-3 mb-3">
            <i class="bi bi-check-circle-fill me-1"></i> <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger border-0 bg-danger-subtle text-danger py-2 px-3 rounded-3 mb-3">
            <i class="bi bi-exclamation-circle-fill me-1"></i> <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Tarjeta de Importación por Excel -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
        <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-file-earmark-excel text-success me-1"></i> Actualizar Listas mediante Excel</h5>
        <form id="formExcelUpload" action="<?= BASE_URL ?>config/upload.php" method="POST" enctype="multipart/form-data" class="row g-3 align-items-center">
            <input type="hidden" name="action" value="import_excel_utiles">
            <div class="col-md-8">
                <label for="file_excel" class="form-label small fw-semibold">Seleccionar Libro Excel (.xlsx o .xlsm)</label>
                <input type="file" id="file_excel" name="file_excel" class="form-control" accept=".xlsm, .xlsx, .xls" required>
                <div class="form-text">El archivo debe contener pestañas nombradas por curso y columnas principales con el nombre del artículo y la cantidad requerida.</div>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-saint-patrick w-100 fw-bold shadow-sm mt-4">
                    <i class="bi bi-upload me-1"></i> Subir y Actualizar Listas
                </button>
            </div>
        </form>
    </div>

    <!-- Tarjeta de Consulta por Curso -->
    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-journals me-1"></i> Consultar Lista por Curso</h5>
            <form method="GET" action="index.php" class="d-flex gap-2">
                <input type="hidden" name="page" value="listas">
                <select name="curso_id" class="form-select fw-semibold" onchange="this.form.submit()">
                    <?php foreach($cursos as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (int)$c['id'] === $cursoSeleccionadoId ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%;">ID Ítem</th>
                        <th style="width: 60%;">Artículo / Descripción</th>
                        <th class="text-center" style="width: 25%;">Cantidad Requerida</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($utiles)): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                No hay ítems cargados para este curso. Utiliza el módulo de carga superior para importar la lista en Excel.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($utiles as $item): ?>
                            <tr>
                                <td><code>#<?= htmlspecialchars($item['item_id']) ?></code></td>
                                <td>
                                    <strong class="text-dark"><?= htmlspecialchars($item['nombre_item']) ?></strong>
                                    <?php if(!empty($item['descripcion'])): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($item['descripcion']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold text-secondary"><?= $item['cantidad_esperada'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>