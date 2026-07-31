<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Requiere PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

checkAdmin(); // Exclusivo para Administradores [cite: 1, 11]

$pdo = getDBConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// --- FUNCIONALIDAD DE CARGA / ACTUALIZACIÓN DESDE EXCEL (.xlsm / .xlsx) ---
if ($action === 'import_excel_utiles') {
    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] === UPLOAD_ERR_OK) {
        $filePath = $_FILES['file_excel']['tmp_name'];

        try {
            // Cargar archivo Excel (compatible con .xlsm y .xlsx)
            $spreadsheet = IOFactory::load($filePath);
            $sheetNames = $spreadsheet->getSheetNames(); // Obtener pestañas (Cursos)

            $pdo->beginTransaction();

            // Preparar actualización/inserción de ítems (UPSERT)
            $stmt = $pdo->prepare("
                INSERT INTO listas_utiles (id_item, curso, articulo, cantidad_requerida) 
                VALUES (:id_item, :curso, :articulo, :cantidad)
                ON DUPLICATE KEY UPDATE 
                    articulo = VALUES(articulo),
                    cantidad_requerida = VALUES(cantidad_requerida)
            ");

            foreach ($sheetNames as $sheetName) {
                // $sheetName representa el nombre del Curso (Ej: Inicial I, Primero EGB, etc.) [cite: 4]
                $sheet = $spreadsheet->getSheetByName($sheetName);
                $rows = $sheet->toArray();

                // Recorrer filas (saltando la cabecera: IdItem | Item | CantidadRequerida)
                for ($i = 1; $i < count($rows); $i++) {
                    $idItem = trim($rows[$i][0] ?? '');
                    $itemNombre = trim($rows[$i][1] ?? '');
                    $cantidad = intval($rows[$i][2] ?? 0);

                    if (!empty($idItem) && !empty($itemNombre)) {
                        $stmt->execute([
                            'id_item' => $idItem,
                            'curso' => $sheetName,
                            'articulo' => $itemNombre,
                            'cantidad' => $cantidad
                        ]);
                    }
                }
            }

            $pdo->commit();
            $_SESSION['success'] = "¡Listas de útiles actualizadas exitosamente desde el archivo Excel!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Error al procesar el archivo Excel: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Por favor selecciona un archivo de Excel válido.";
    }
    
    header("Location: ../index.php?page=listas");
    exit;
}
?>