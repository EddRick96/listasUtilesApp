<?php
// 1. Desactivar la impresión de errores HTML directos para no romper el JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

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

$action = $_REQUEST['action'] ?? '';

// --- FUNCIONALIDAD DE CARGA / ACTUALIZACIÓN DESDE EXCEL ---
if ($action === 'import_excel_utiles') {
    header('Content-Type: application/json; charset=utf-8');
    $response = ['success' => false, 'message' => ''];

    try {
        // Verificar permisos de Administrador sin redirigir en HTML
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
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

        $pdo = getDBConnection();
        $filePath = $_FILES['file_excel']['tmp_name'];

        // Cargar el archivo Excel
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
        $sheetNames = $spreadsheet->getSheetNames();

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

            // Saltear la cabecera (Fila 0)
            for ($i = 1; $i < count($rows); $i++) {
                $colA = trim((string)($rows[$i][0] ?? ''));
                $colB = trim((string)($rows[$i][1] ?? ''));
                $colC = intval($rows[$i][2] ?? 0);

                $idItem = '';
                $itemNombre = '';
                $cantidad = 1;

                if (!empty($colA) && !empty($colB)) {
                    $idItem = $colA;
                    $itemNombre = $colB;
                    $cantidad = $colC > 0 ? $colC : 1;
                } elseif (!empty($colA) && empty($colB)) {
                    $itemNombre = $colA;
                    $prefixCurso = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $sheetName), 0, 4));
                    $idItem = $prefixCurso . '-' . $i;
                    $cantidad = $colC > 0 ? $colC : (intval($rows[$i][1] ?? 1));
                    if ($cantidad <= 0) $cantidad = 1;
                }

                if (!empty($itemNombre)) {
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
            $response['success'] = true;
            $response['message'] = "¡Éxito! Se guardaron y actualizaron {$totalProcesados} útiles correctamente.";
        } else {
            throw new Exception("El archivo fue leído pero no se encontraron filas válidas con datos.");
        }

    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $response['success'] = false;
        $response['message'] = $e->getMessage();
    }

    // Limpiar cualquier salida extra y enviar JSON
    ob_end_clean();
    echo json_encode($response);
    exit;
}