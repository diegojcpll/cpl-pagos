<?php
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';
requireApiPermission([['mod' => 'paginas_institucionales', 'perm' => 'delete']], true);
$pdo = DB::connect();

header('Content-Type: application/json');

$id = $_GET['id'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

try {
    // Verificar si la página existe y su estado
    $stmt = $pdo->prepare("SELECT pag_estado, pag_nombre FROM portal_pagina WHERE pag_id = ?");
    $stmt->execute([$id]);
    $pagina = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pagina) {
        echo json_encode(['success' => false, 'message' => 'La página no existe']);
        exit;
    }

    // Regla de negocio: no se puede eliminar una página activa/visible
    if ((int)$pagina['pag_estado'] === 1) {
        echo json_encode([
            'success' => false,
            'message' => 'No se puede eliminar "' . htmlspecialchars($pagina['pag_nombre']) . '" porque está activa/visible en el portal. Ocúltela primero e intente nuevamente.'
        ]);
        exit;
    }

    // Verificar si la página está referenciada en el menú
    $stmtMenu = $pdo->prepare("SELECT COUNT(*) FROM portal_menu WHERE men_pag_id = ?");
    $stmtMenu->execute([$id]);
    $enMenu = (int)$stmtMenu->fetchColumn();

    if ($enMenu > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'No se puede eliminar "' . htmlspecialchars($pagina['pag_nombre']) . '" porque está referenciada en el menú del portal. Elimínela del menú primero.'
        ]);
        exit;
    }

    // Eliminar la página
    $stmtDel = $pdo->prepare("DELETE FROM portal_pagina WHERE pag_id = ?");
    $stmtDel->execute([$id]);

    echo json_encode(['success' => true, 'message' => 'Página eliminada correctamente']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $e->getMessage()]);
}
