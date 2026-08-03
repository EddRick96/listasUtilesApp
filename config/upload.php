<?php
// 1. Desactivar impresión de errores HTML para garantizar una respuesta JSON limpia
ini_set('display_errors', 0);
error_reporting(E_ALL);

use PhpOffice\PhpSpreadsheet\IOFactory;

while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/database.php';

$pdo = getDBConnection();

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

header('Content-Type: application/json; charset=utf-8');

$rawRole = $_SESSION['role'] ?? $_SESSION['rol'] ?? $_SESSION['user']['role'] ?? 'teacher';
$userRole = strtolower(trim($rawRole));

if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Sesión expirada. Por favor, vuelve a iniciar sesión.']);
    exit();
}

if ($userRole !== 'admin') {
    echo json_encode(['status' => 'error', 'success' => false, 'message' => 'No tienes permisos de administrador para realizar esta acción.']);
    exit();
}

function normalizeString($text) {
    $text = trim((string)$text);
    $text = mb_strtolower($text, 'UTF-8');
    $unwantedArray = [
        'á'=>'a', 'é'=>'e', 'í'=>'i', 'ó'=>'o', 'ú'=>'u', 'ü'=>'u', 'ñ'=>'n',
        'Á'=>'a', 'É'=>'e', 'Í'=>'i', 'Ó'=>'o', 'Ú'=>'u', 'Ü'=>'u', 'Ñ'=>'n'
    ];
    $text = strtr($text, $unwantedArray);
    return preg_replace('/\s+/', ' ', $text);
}

function getSafeCellValue($cell) {
    if ($cell === null) {
        return '';
    }
    try {
        $value = $cell->getCalculatedValue();
    } catch (\Throwable $th) {
        $value = $cell->getFormattedValue();
        if (empty($value)) {
            $value = $cell->getValue();
        }
    }
    return $value;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_excel_utiles') {
    $response = ['status' => 'error', 'success' => false, 'message' => ''];

    try {
        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new Exception("Falta la librería PhpSpreadsheet en el servidor.");
        }

        if (!isset($_FILES['file_excel']) || $_FILES['file_excel']['error'] !== UPLOAD_ERR_OK) {
            $errCode = $_FILES['file_excel']['error'] ?? 'Desconocido';
            throw new Exception("Error al subir el archivo al servidor (Código: {$errCode}).");
        }

        $filePath = $_FILES['file_excel']['tmp_name'];
        $spreadsheet = IOFactory::load($filePath);
        $sheetNames = $spreadsheet->getAllSheets();

        // Cargar mapa de cursos registrados
        $stmtCursos = $pdo->query("SELECT id, nombre FROM cursos");
        $mapaCursos = [];
        while ($c = $stmtCursos->fetch(PDO::FETCH_ASSOC)) {
            $keyNormalizada = normalizeString($c['nombre']);
            $mapaCursos[$keyNormalizada] = $c['id'];
        }

        $pdo->beginTransaction();

        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $pdo->exec("TRUNCATE TABLE listas_curso;");
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

        // Búsquedas comparando hash md5 o TEXT exacto
        $stmtFindItem        = $pdo->prepare("SELECT id FROM items_catalogo WHERE LOWER(nombre_item) = LOWER(:nombre) LIMIT 1");
        $stmtInsertItem      = $pdo->prepare("INSERT INTO items_catalogo (nombre_item) VALUES (:nombre)");
        $stmtInsertListaCurso = $pdo->prepare("
            INSERT INTO listas_curso (curso_id, item_id, cantidad_esperada)
            VALUES (:curso_id, :item_id, :cantidad_esperada)
            ON DUPLICATE KEY UPDATE cantidad_esperada = VALUES(cantidad_esperada)
        ");

        $totalProcesados = 0;
        $hojasProcesadas = 0;

        foreach ($sheetNames as $sheet) {
            $sheetTitle = trim($sheet->getTitle());
            $normalizedSheetTitle = normalizeString($sheetTitle);

            if (!isset($mapaCursos[$normalizedSheetTitle])) {
                continue;
            }

            $courseId = $mapaCursos[$normalizedSheetTitle];
            $highestRow = $sheet->getHighestRow();
            $hojasProcesadas++;

            for ($row = 2; $row <= $highestRow; $row++) {

                $cellB = $sheet->getCell("B{$row}");
                $cellC = $sheet->getCell("C{$row}");

                $itemName = getSafeCellValue($cellB);
                $quantity = getSafeCellValue($cellC);

                // Sanitizar texto extenso (limpiar saltos de línea y múltiples espacios)
                $itemNameFormatted = trim(preg_replace('/\s+/', ' ', (string)$itemName));
                $qtyFormatted      = (int)$quantity;

                if (!empty($itemNameFormatted) && $itemNameFormatted !== '#VALUE!' && $qtyFormatted > 0) {
                    
                    // 1. Buscar o registrar ítem en catálogo (soporta descripciones largas)
                    $stmtFindItem->execute(['nombre' => $itemNameFormatted]);
                    $itemId = $stmtFindItem->fetchColumn();

                    if (!$itemId) {
                        $stmtInsertItem->execute(['nombre' => $itemNameFormatted]);
                        $itemId = $pdo->lastInsertId();
                    }

                    // 2. Vincular ítem extenso al curso correspondiente
                    $stmtInsertListaCurso->execute([
                        'curso_id'          => $courseId,
                        'item_id'           => $itemId,
                        'cantidad_esperada' => $qtyFormatted
                    ]);

                    $totalProcesados++;
                }
            }
        }

        $pdo->commit();

        if ($totalProcesados > 0) {
            $response['status'] = 'success';
            $response['success'] = true;
            $response['message'] = "¡Éxito! Se cargaron {$hojasProcesadas} listas por curso con un total de {$totalProcesados} artículos.";
            $_SESSION['success_message'] = $response['message'];
        } else {
            throw new Exception("No se encontraron elementos válidos en las listas enviadas.");
        }

    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $response['status'] = 'error';
        $response['success'] = false;
        $response['message'] = $e->getMessage();
        $_SESSION['error_message'] = "Error al procesar el Excel: " . $e->getMessage();
    }

    ob_end_clean();
    echo json_encode($response);
    exit();
}