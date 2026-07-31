<?php
checkAdmin();
$pdo = getDBConnection();

// Obtener cursos disponibles
$cursosStmt = $pdo->query("SELECT DISTINCT curso FROM listas_utiles ORDER BY curso ASC");
$cursos = $cursosStmt->fetchAll(PDO::FETCH_COLUMN);

$cursoSeleccionado = $_GET['curso'] ?? ($cursos[0] ?? '');

// Obtener útiles del curso seleccionado
$utilesStmt = $pdo->prepare("SELECT * FROM listas_utiles WHERE curso = :curso");
$utilesStmt->execute(['curso' => $cursoSeleccionado]);
$utiles = $utilesStmt->fetchAll();
?>

<div class="container my-4">
    <h2 class="text-saint-patrick fw-bold mb-3">Administración de Listas de Útiles</h2>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success py-2"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger py-2"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="card p-4 shadow-sm mb-4">
        <h5 class="fw-bold mb-3">Actualizar Listas mediante Excel (.xlsm / .xlsx)</h5>
        <form id="formExcelUpload" action="config/crud.php" method="POST" enctype="multipart/form-data" class="row g-3 align-items-center">
            <input type="hidden" name="action" value="import_excel_utiles">
            <div class="col-md-8">
                <input type="file" name="file_excel" class="form-control" accept=".xlsm, .xlsx, .xls" required>
                <div class="form-text">El archivo debe contener pestañas por curso y columnas: <code>IdItem</code>, <code>Item</code>, <code>CantidadRequerida</code>.</div>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-saint-patrick w-100 fw-bold">📤 Subir y Actualizar Listas</button>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('formExcelUpload').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = 'Procesando archivo...';

        fetch('config/crud.php', {
            method: 'POST',
            body: formData
        })
        .then(async response => {
            const text = await response.text();
            try {
                return JSON.parse(text);
            } catch (err) {
                console.error("Respuesta cruda del servidor:", text);
                // Corregido: Se utiliza 'Error' en lugar de 'Exception'
                throw new Error("Respuesta del servidor no válida: " + text.substring(0, 150));
            }
        })
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert("Error del servidor: " + data.message);
            }
        })
        .catch(error => {
            alert(error.message);
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Cargar Excel';
        });
    });
    </script>

    <div class="card p-4 shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Consultar Lista por Curso</h5>
            <form method="GET" action="index.php" class="d-flex gap-2">
                <input type="hidden" name="page" value="listas">
                <select name="curso" class="form-select" onchange="this.form.submit()">
                    <?php foreach($cursos as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $c === $cursoSeleccionado ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>IdItem</th>
                        <th>Artículo / Descripción</th>
                        <th class="text-center">Cantidad Requerida</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($utiles)): ?>
                        <tr><td colspan="3" class="text-center text-muted">No hay ítems cargados para este curso.</td></tr>
                    <?php else: ?>
                        <?php foreach($utiles as $item): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($item['id_item']) ?></code></td>
                                <td><?= htmlspecialchars($item['articulo']) ?></td>
                                <td class="text-center fw-bold"><?= $item['cantidad_requerida'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>