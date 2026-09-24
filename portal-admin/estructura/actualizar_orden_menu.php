<?php
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';
requireApiPermission([['mod' => 'menu_portal', 'perm' => 'edit']], true);
$pdo = DB::connect();

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos válidos']);
    exit;
}

try {
    $pdo->beginTransaction();

    foreach ($data['items'] as $index => $item) {
        $id = $item['id'];
        $parentId = $item['parent_id'] ?: null;
        $orden = $index + 1;
        $estado = isset($item['visible']) ? (int)$item['visible'] : 1;

        $stmt = $pdo->prepare("UPDATE portal_menu SET men_id_padre = ?, men_orden = ?, men_estado = ? WHERE men_id = ?");
        $stmt->execute([$parentId, $orden, $estado, $id]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Estructura del menú actualizada correctamente']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $e->getMessage()]);
}