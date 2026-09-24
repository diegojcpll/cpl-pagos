<?php
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';
requireApiPermission([['mod' => 'menu_portal', 'perm' => 'view']]);
$pdo = DB::connect();

header('Content-Type: application/json');

$id = $_GET['id'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM portal_menu WHERE men_id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        echo json_encode($item);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ítem no encontrado']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}