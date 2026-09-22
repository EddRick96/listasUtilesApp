<?php
require_once __DIR__ . '/../src/models/ListaUtiles.php';
$model = new ListaUtiles();
$cursos = $model->getCursos();
$utiles = $model->getAllUtiles();
$isAdmin = ($_SESSION['role'] === 'admin');
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-saint-patrick mb-1">Catálogo de Listas de Útiles</h3>
            <p class="text-muted small mb-0">Gestión de artículos por nivel educativo</p>
        </div>
        <?php if ($isAdmin): ?>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalImportarExcel">
                <i class="bi bi-file-earmark-excel me-1"></i> Importar Excel (.xlsm)
            </button>
        <?php endif; ?>
    </div>

    <!-- Tabla de Útiles Registrados -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Curso / Nivel</th>
                            <th>Artículo</th>
                            <th class="text-center">Cantidad Requerida</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($utiles)): ?>
                            <?php foreach ($utiles as $u): ?>
                                <tr>
                                    <td><span class="badge bg-primary"><?= htmlspecialchars($u['curso']) ?></span></td>
                                    <td><strong><?= htmlspecialchars($u['nombre_item']) ?></strong></td>
                                    <td class="text-center fw-bold"><?= $u['cantidad_esperada'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">
                                    No hay útiles registrados en el sistema. sube un archivo Excel para popular las listas.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Modal Importación de Excel -->
<div class="modal fade" id="modalImportarExcel" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">Importar Lista de Útiles desde Excel</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formExcelUpload" enctype="multipart/form-data">
                <div class="modal-body">
                    <p class="small text-muted">
                        Selecciona el archivo Excel <code>.xlsm</code> o <code>.xlsx</code> (ej. <i>BD_listas_26-27.xlsm</i>). Las pestañas del documento deben coincidir con los nombres de los cursos en el sistema.
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Archivo Excel</label>
                        <input type="file" name="excel_file" class="form-control" accept=".xlsx, .xlsm, .xls" required>
                    </div>
                    <div id="importAlert" class="alert d-none mt-3" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success" id="btnSubmitExcel">Procesar e Importar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const formExcel = document.getElementById('formExcelUpload');
    if (!formExcel) return;

    formExcel.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const btnSubmit = document.getElementById('btnSubmitExcel');
        const alertBox = document.getElementById('importAlert');
        const formData = new FormData(formExcel);

        btnSubmit.disabled = true;
        btnSubmit.innerText = 'Procesando archivo...';
        alertBox.classList.add('d-none');

        fetch('<?= BASE_URL ?>/index.php?page=importar_excel', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            alertBox.classList.remove('d-none', 'alert-danger', 'alert-success');
            if (data.success) {
                alertBox.classList.add('alert-success');
                alertBox.innerText = data.message;
                setTimeout(() => { location.reload(); }, 1500);
            } else {
                alertBox.classList.add('alert-danger');
                alertBox.innerText = data.message;
            }
        })
        .catch(error => {
            alertBox.classList.remove('d-none');
            alertBox.classList.add('alert-danger');
            alertBox.innerText = 'Error al comunicarse con el servidor.';
        })
        .finally(() => {
            btnSubmit.disabled = false;
            btnSubmit.innerText = 'Procesar e Importar';
        });
    });
});
</script>
<?php endif; ?>