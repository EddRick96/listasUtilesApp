<?php
// api/get_supplies.php
header('Content-Type: application/json');
$pdo = getDBConnection();

$course = $_GET['curso'] ?? '';

if (empty($course)) {
    echo json_encode([]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id_item, articulo, cantidad_requerida FROM listas_utiles WHERE curso = ? ORDER BY id ASC");
    $stmt->execute([$course]);
    $supplies = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($supplies);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}