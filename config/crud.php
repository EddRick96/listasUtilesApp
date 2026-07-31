<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Requiere PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

checkAdmin(); // Exclusivo para Administradores

$pdo = getDBConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// --- FUNCIONALIDAD DE CARGA / ACTUALIZACIÓN DESDE EXCEL (.xlsm / .xlsx / .xls) ---
if ($action === 'import_excel_utiles') {
    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] === UPLOAD_ERR_OK) {
        $filePath = $_FILES['file_excel']['tmp_name'];

        try {
            // Cargar archivo Excel
            $spreadsheet = IOFactory::load($filePath);
            $sheetNames = $spreadsheet->getSheetNames(); // Pestañas (Cursos)

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO listas_utiles (id_item, curso, articulo, cantidad_requerida) 
                VALUES (:id_item, :curso, :articulo, :cantidad)
                ON DUPLICATE KEY UPDATE 
                    articulo = VALUES(articulo),
                    cantidad_requerida = VALUES(cantidad_requerida)
            ");

            $totalProcesados = 0;

            foreach ($sheetNames as $sheetName) {
                $sheet = $spreadsheet->getSheetByName($sheetName);
                if (!$sheet) continue;

                $rows = $sheet->toArray();

                // Recorrer filas omitiendo la cabecera (Fila 0)
                for ($i = 1; $i < count($rows); $i++) {
                    $colA = trim((string)($rows[$i][0] ?? ''));
                    $colB = trim((string)($rows[$i][1] ?? ''));
                    $colC = intval($rows[$i][2] ?? 0);

                    $idItem = '';
                    $itemNombre = '';
                    $cantidad = 1;

                    // Escenario 1: Columna A es ID, Columna B es Nombre del Artículo
                    if (!empty($colA) && !empty($colB)) {
                        $idItem = $colA;
                        $itemNombre = $colB;
                        $cantidad = $colC > 0 ? $colC : 1;
                    } 
                    // Escenario 2: Columna A contiene el Nombre del Artículo directamente
                    elseif (!empty($colA) && empty($colB)) {
                        $itemNombre = $colA;
                        // Se autogenera un ID único basado en el curso y número de fila
                        $idItem = strtoupper(substr(preg_replace('/[^a-zA-Z0-0]/', '', $sheetName), 0, 4)) . '-' . $i;
                        $cantidad = intval($rows[$i][1] ?? 1); // La cantidad puede estar en Col B
                        if ($cantidad <= 0) $cantidad = 1;
                    }

                    // Insertar solo si hay un nombre de artículo válido
                    if (!empty($itemNombre)) {
                        if (empty($idItem)) {
                            $idItem = 'ITEM-' . uniqid();
                        }

                        $stmt->execute([
                            'id_item'  => $idItem,
                            'curso'    => $sheetName,
                            'articulo' => $itemNombre,
                            'cantidad' => $cantidad
                        ]);

                        $totalProcesados++;
                    }
                }
            }

            $pdo->commit();

            if ($totalProcesados > 0) {
                $_SESSION['success'] = "¡Éxito! Se cargaron y actualizaron {$totalProcesados} ítems correctamente en la base de datos.";
            } else {
                $_SESSION['error'] = "El archivo se leyó pero no se encontraron registros válidos. Revisa que las filas tengan datos debajo de los encabezados.";
            }

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['error'] = "Error al procesar el archivo Excel: " . $e->getMessage();
        }
    } else {
        $uploadError = $_FILES['file_excel']['error'] ?? 'No enviado';
        $_SESSION['error'] = "Error al subir el archivo. Código de error de PHP: " . $uploadError;
    }

    header("Location: ../index.php?page=listas");
    exit;
}