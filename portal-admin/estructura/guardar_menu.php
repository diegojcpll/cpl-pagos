<?php
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';
requireApiPermission([['mod' => 'menu_portal', 'perm' => 'edit']], true);
$pdo = DB::connect();
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos']);
    exit;
}

$men_id = $data['men_id'] ?? null;
$men_nombre = $data['men_nombre'] ?? '';
$men_tipo = $data['men_tipo'] ?? '';
$men_id_padre = !empty($data['men_id_padre']) ? (int)$data['men_id_padre'] : null;
$men_pag_id = !empty($data['men_pag_id']) ? (int)$data['men_pag_id'] : null;
$men_url_externa = $data['men_url_externa'] ?: null;
$men_icono = $data['men_icono'] ?? 'fa-solid fa-file';
$men_estado = isset($data['men_estado']) ? (int)$data['men_estado'] : 1;

// 🔴 VALIDACIONES IMPORTANTES
if (empty($men_nombre)) {
    echo json_encode(['success' => false, 'message' => 'Error: Debe ingresar un nombre']);
    exit;
}

try {
    // 🔴 EVITAR DUPLICADOS (Página interna en el mismo nivel)
    if ($men_tipo === 'pagina_interna' && $men_pag_id) {
        $checkSql = "SELECT COUNT(*) FROM portal_menu WHERE men_tipo = 'pagina_interna' AND men_pag_id = ? AND men_id_padre <=> ?";
        $stmtCheck = $pdo->prepare($checkSql);
        $stmtCheck->execute([$men_pag_id, $men_id_padre]);
        $exists = $stmtCheck->fetchColumn();

        if ($exists > 0 && !$men_id) { // Solo si es nuevo, si es editar permitimos
            echo json_encode(['success' => false, 'message' => 'Error: Esta página ya ha sido agregada al menú en esta ubicación.']);
            exit;
        }
    }

    if ($men_id) {
        // ACTUALIZAR
        $sql = "UPDATE portal_menu SET men_nombre = ?, men_tipo = ?, men_id_padre = ?, men_pag_id = ?, men_url_externa = ?, men_icono = ?, men_estado = ? WHERE men_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$men_nombre, $men_tipo, $men_id_padre, $men_pag_id, $men_url_externa, $men_icono, $men_estado, $men_id]);
        echo json_encode(['success' => true, 'message' => 'Ítem actualizado correctamente']);
    } else {
        // INSERTAR
        $stmtOrder = $pdo->query("SELECT MAX(men_orden) FROM portal_menu");
        $nextOrder = (int)$stmtOrder->fetchColumn() + 1;

        $sql = "INSERT INTO portal_menu (men_nombre, men_tipo, men_id_padre, men_pag_id, men_url_externa, men_icono, men_orden, men_estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$men_nombre, $men_tipo, $men_id_padre, $men_pag_id, $men_url_externa, $men_icono, $nextOrder, $men_estado]);
        echo json_encode(['success' => true, 'message' => 'Ítem guardado correctamente']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()]);
}