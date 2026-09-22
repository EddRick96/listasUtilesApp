<?php
require_once __DIR__ . '/../models/ListaUtiles.php';

class ListasController {

    public function guardarEntrega() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datosHeader = [
                'tutor'      => sanitize($_POST['tutor']),
                'telefono'   => sanitize($_POST['telefono']),
                'email'      => sanitize($_POST['email']),
                'parentesco' => sanitize($_POST['parentesco']),
                'estudiante' => sanitize($_POST['estudiante']),
                'curso_id'   => (int)$_POST['curso_id']
            ];

            $items = $_POST['items'] ?? [];

            $model = new ListaUtiles();
            $entrega_id = $model->registrarEntrega($datosHeader, $items);

            if ($entrega_id) {
                redirect('/index.php?page=comprobante&id=' . $entrega_id);
            } else {
                redirect('/index.php?page=registro&error=1');
            }
        }
    }

    public function importarExcel() {
        header('Content-Type: application/json');
        
        if ($_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Acceso no autorizado']);
            exit;
        }

        if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'Error al subir el archivo Excel.']);
            exit;
        }

        $filePath = $_FILES['excel_file']['tmp_name'];

        // Cargar PhpSpreadsheet si está instalado con Composer
        $autoloadPath = __DIR__ . '/../../vendor/autoload.php';
        if (!file_exists($autoloadPath)) {
            echo json_encode(['success' => false, 'message' => 'Falta la librería PhpSpreadsheet (vendor/autoload.php no encontrado).']);
            exit;
        }

        require_once $autoloadPath;

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $model = new ListaUtiles();
            $cursosBD = $model->getCursos();

            $cursosMap = [];
            foreach ($cursosBD as $c) {
                $cursosMap[strtolower(trim($c['nombre_curso']))] = $c['id'];
            }

            $totalProcesados = 0;

            foreach ($spreadsheet->getSheetNames() as $sheetName) {
                $nombreLimpio = strtolower(trim($sheetName));
                
                if (!isset($cursosMap[$nombreLimpio])) {
                    continue; // Omite pestañas que no coincidan con un curso
                }

                $curso_id = $cursosMap[$nombreLimpio];
                $sheet = $spreadsheet->getSheetByName($sheetName);
                $rows = $sheet->toArray();

                // Recorrer filas omitiendo cabeceras
                for ($i = 1; $i < count($rows); $i++) {
                    $itemNombre = trim($rows[$i][1] ?? $rows[$i][0] ?? '');
                    $cantidad = (int)($rows[$i][2] ?? $rows[$i][1] ?? 0);

                    if (!empty($itemNombre) && $cantidad > 0) {
                        $model->guardarItemCurso($curso_id, $itemNombre, $cantidad);
                        $totalProcesados++;
                    }
                }
            }

            echo json_encode([
                'success' => true, 
                'message' => "Se importaron correctamente {$totalProcesados} artículos desde el archivo Excel."
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al procesar el archivo: ' . $e->getMessage()]);
        }
        exit;
    }
}