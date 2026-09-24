<?php
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';
requireApiPermission([['mod' => 'menu_portal', 'perm' => 'delete']], true);
$pdo = DB::connect();

header('Content-Type: application/json');

$id = $_GET['id'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

try {
    // Verificar si el ítem existe y su estado de visibilidad
    $stmtCheck = $pdo->prepare("SELECT men_estado, men_nombre FROM portal_menu WHERE men_id = ?");
    $stmtCheck->execute([$id]);
    $item = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'El ítem no existe en la base de datos']);
        exit;
    }

    // Regla de negocio: no se puede eliminar un ítem visible
    if ((int)$item['men_estado'] === 1) {
        echo json_encode([
            'success' => false,
            'message' => 'No se puede eliminar "' . htmlspecialchars($item['men_nombre']) . '" porque está visible en el menú. Ocúltelo primero e intente nuevamente.'
        ]);
        exit;
    }

    $pdo->beginTransaction();

    // Función recursiva para obtener todos los IDs de los descendientes
    function getDescendantIds($pdo, $parentId, &$ids) {
        $stmt = $pdo->prepare("SELECT men_id FROM portal_menu WHERE men_id_padre = ?");
        $stmt->execute([$parentId]);
        $children = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($children as $childId) {
            $ids[] = $childId;
            getDescendantIds($pdo, $childId, $ids);
        }
    }

    $idsToDelete = [(int)$id];
    getDescendantIds($pdo, $id, $idsToDelete);

    // Eliminar todos los IDs recolectados
    $placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
    $sql = "DELETE FROM portal_menu WHERE men_id IN ($placeholders)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($idsToDelete);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Ítem(s) eliminado(s) correctamente']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $e->getMessage()]);
}
