<?php
// 1. Desactivar la impresión de errores HTML directos para no romper el JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

use PhpOffice\PhpSpreadsheet\IOFactory;

// Limpiar cualquier búfer de salida activo
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/database.php';

// Intentar cargar la librería Composer si existe
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Validar que la respuesta sea JSON si es una petición AJAX
header('Content-Type: application/json');
$userRole = $_SESSION['role'] ?? $_SESSION['rol'] ?? 'teacher';
// 1. Verificar si hay sesión activa
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'rol' => $userRole.' '.$_SESSION['role'].' '.$_SESSION['rol'],
        'user_id' => $_SESSION['user_id'] ?? null,
        'success' => false,
        'message' => 'Sesión expirada o permisos insuficientes. Por favor vuelve a iniciar sesión.'
    ]);
    exit();
}

// 2. Verificar rol (si solo el admin puede cargar el Excel)

if ($userRole !== 'admin') {
    echo json_encode([
        'rol' => $userRole.' '.$_SESSION['role'].' '.$_SESSION['rol'],
        'success' => false,
        'message' => 'No tienes permisos de administrador para realizar esta acción.'
    ]);
    exit();
}

/**
     * Función auxiliar para leer celdas sin romper la ejecución si hay fórmulas complejas o referencias estructuradas.
     * Declarada al inicio para evitar errores de función no definida (Call to undefined function).
     */
    function getSafeCellValue($cell) {
        if ($cell === null) {
            return '';
        }

        try {
            // Intenta evaluar la fórmula de la celda
            $value = $cell->getCalculatedValue();
        } catch (\Throwable $th) {
            // Si la fórmula falla por referencias estructuradas (ej: Items_Unicos), obtiene el valor de texto precalculado
            $value = $cell->getFormattedValue();
            if (empty($value)) {
                $value = $cell->getValue();
            }
        }

        return $value;
    }

// --- FUNCIONALIDAD DE CARGA / ACTUALIZACIÓN DESDE EXCEL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_excel_utiles') {
    header('Content-Type: application/json; charset=utf-8');
    $response = ['success' => false, 'message' => ''];

    $filePath = $_FILES['file_excel']['tmp_name'];

    try {
        // Verificar permisos de Administrador sin redirigir en HTML
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'Admin') {
            throw new Exception("Sesión expirada o permisos insuficientes. Por favor vuelve a inicar sesión.");
        }

        // Verificar que la librería de Excel esté instalada
        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new Exception("Falta la librería PhpSpreadsheet. Ejecuta 'composer require phpoffice/phpspreadsheet' en la terminal dentro de tu proyecto.");
        }

        if (!isset($_FILES['file_excel']) || $_FILES['file_excel']['error'] !== UPLOAD_ERR_OK) {
            $errCode = $_FILES['file_excel']['error'] ?? 'Desconocido';
            throw new Exception("Error al subir el archivo (Código de error PHP: {$errCode}).");
        }
        // Cargar el archivo Excel
        $spreadsheet = IOFactory::load($filePath);
        $sheetNames = $spreadsheet->getAllSheets();

        $pdo->beginTransaction();

        // Vaciar la tabla antes de insertar los nuevos ítems
        $pdo->exec("TRUNCATE TABLE listas_utiles");
       
        $stmt = $pdo->prepare("
            INSERT INTO listas_utiles (id_item, curso, articulo, cantidad_requerida) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE articulo = VALUES(articulo), cantidad_requerida = VALUES(cantidad_requerida)
        ");

        $totalProcesados = 0;

        foreach ($sheetNames as $sheet) {
            $courseName = trim($sheet->getTitle());
            $highestRow = $sheet->getHighestRow();
            $itemCounter = 1;

            $rows = $sheet->toArray();

            // Saltear la cabecera (Fila 0)
            for ($row = 2; $row <= $highestRow; $row++) {

                // Obtener referencias de celdas
                $cellA = $sheet->getCell("A{$row}");
                $cellB = $sheet->getCell("B{$row}");
                $cellC = $sheet->getCell("C{$row}");

                // Leer valores de forma segura mediante la función declarada arriba
                $rawId    = getSafeCellValue($cellA);
                $itemName = getSafeCellValue($cellB);
                $quantity = getSafeCellValue($cellC);

                // Validar y formatear IdItem (ej: LU001)
                if (!empty($rawId) && !str_contains($rawId, '#') && !str_starts_with($rawId, '=')) {
                    $itemId = trim((string)$rawId);
                } else {
                    $itemId = sprintf("LU%03d", $itemCounter);
                }

                $itemNameFormatted = trim((string)$itemName);
                $qtyFormatted      = (int)$quantity;

                // Insertar únicamente si el nombre del ítem es válido
                if (!empty($itemNameFormatted) && $itemNameFormatted !== '#VALUE!') {
                    $stmt->execute([$courseName, $itemId, $itemNameFormatted, $qtyFormatted]);
                    $itemCounter++;
                    $totalProcesados++;
                }
            }
        }

        $pdo->commit();

        if ($totalProcesados > 0) {
            $response['success'] = true;
            $response['message'] = "¡Éxito! Se guardaron y actualizaron {$totalProcesados} útiles correctamente.";
            $_SESSION['success_message'] = "¡Éxito! Se han importado $totalProcesados ítems en la base de datos correctamente.";
        } else {
            throw new Exception("El archivo fue leído pero no se encontraron filas válidas con datos.");
        }

    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $response['success'] = false;
        $response['message'] = $e->getMessage();
        $_SESSION['error_message'] = "Error procesando el Excel: " . $e->getMessage();
        
    }

    // Limpiar cualquier salida extra y enviar JSON
    ob_end_clean();
    //echo json_encode($response);
    header("Location: " . BASE_URL . "index.php?page=listas");
    exit;
}