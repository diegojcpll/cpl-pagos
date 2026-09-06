<?php
// api/etiquetas.php
// Acciones: listar | crear | editar | cambiar_estado | eliminar
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
    exit;
}

// Validación de permisos para cada acción
if ($action === 'listar' && !hasPermission('etiquetas', 'view')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para ver etiquetas']);
    exit;
}
if ($action === 'crear' && !hasPermission('etiquetas', 'create')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para crear etiquetas']);
    exit;
}
if (in_array($action, ['editar', 'cambiar_estado'], true) && !hasPermission('etiquetas', 'edit')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para editar etiquetas']);
    exit;
}
if ($action === 'eliminar' && !hasPermission('etiquetas', 'delete')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para eliminar etiquetas']);
    exit;
}

try {
    $pdo = DB::connect();

    switch ($action) {

        // ── Listar todas ─────────────────────────────
        case 'listar':
            $rows = $pdo->query("
                SELECT * FROM etiqueta
                ORDER BY eti_configurable ASC, eti_nombre ASC
            ")->fetchAll();
            echo json_encode(['ok' => true, 'data' => $rows]);
            break;

        // ── Crear ────────────────────────────────────
        case 'crear':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $nombre = trim($input['eti_nombre'] ?? '');
            $estado = !empty($input['eti_estado']) ? 1 : 0;

            if (!$nombre) {
                echo json_encode(['ok' => false, 'msg' => 'El nombre es requerido']);
                break;
            }

            // Verificar duplicado
            $dup = $pdo->prepare("SELECT COUNT(*) FROM etiqueta WHERE eti_nombre = ?");
            $dup->execute([$nombre]);
            if ((int)$dup->fetchColumn() > 0) {
                echo json_encode(['ok' => false, 'msg' => 'Ya existe una etiqueta con ese nombre']);
                break;
            }

            $pdo->prepare("
                INSERT INTO etiqueta (eti_nombre, eti_estado, eti_configurable)
                VALUES (?, ?, 1)
            ")->execute([$nombre, $estado]);

            echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'msg' => 'Etiqueta creada correctamente']);
            break;

        // ── Editar (solo etiquetas de usuario) ───────
        case 'editar':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id     = (int)($input['eti_id'] ?? 0);
            $nombre = trim($input['eti_nombre'] ?? '');
            $estado = !empty($input['eti_estado']) ? 1 : 0;

            if (!$id || !$nombre) {
                echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
                break;
            }

            // Verificar que no sea de sistema
            $chk = $pdo->prepare("SELECT eti_configurable FROM etiqueta WHERE eti_id = ?");
            $chk->execute([$id]);
            $row = $chk->fetch();
            if (!$row) { echo json_encode(['ok' => false, 'msg' => 'Etiqueta no encontrada']); break; }
            if ($row['eti_configurable'] == 0) {
                // Las de sistema solo permiten cambiar estado, no nombre
                $pdo->prepare("UPDATE etiqueta SET eti_estado = ? WHERE eti_id = ?")->execute([$estado, $id]);
                echo json_encode(['ok' => true, 'msg' => 'Estado actualizado']);
                break;
            }

            // Verificar duplicado (excluyendo la propia)
            $dup = $pdo->prepare("SELECT COUNT(*) FROM etiqueta WHERE eti_nombre = ? AND eti_id != ?");
            $dup->execute([$nombre, $id]);
            if ((int)$dup->fetchColumn() > 0) {
                echo json_encode(['ok' => false, 'msg' => 'Ya existe una etiqueta con ese nombre']);
                break;
            }

            $pdo->prepare("
                UPDATE etiqueta SET eti_nombre = ?, eti_estado = ? WHERE eti_id = ?
            ")->execute([$nombre, $estado, $id]);

            echo json_encode(['ok' => true, 'msg' => 'Etiqueta actualizada correctamente']);
            break;

        // ── Cambiar estado (toggle) ───────────────────
        case 'cambiar_estado':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id    = (int)($input['eti_id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $pdo->prepare("
                UPDATE etiqueta SET eti_estado = 1 - eti_estado WHERE eti_id = ?
            ")->execute([$id]);

            $nuevo = $pdo->prepare("SELECT eti_estado FROM etiqueta WHERE eti_id = ?");
            $nuevo->execute([$id]);
            echo json_encode(['ok' => true, 'estado' => (int)$nuevo->fetchColumn()]);
            break;

        // ── Eliminar (solo etiquetas de usuario) ─────
        case 'eliminar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id    = (int)($input['eti_id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            // Verificar que no sea de sistema
            $chk = $pdo->prepare("SELECT eti_configurable FROM etiqueta WHERE eti_id = ?");
            $chk->execute([$id]);
            $row = $chk->fetch();
            if (!$row) { echo json_encode(['ok' => false, 'msg' => 'Etiqueta no encontrada']); break; }
            if ($row['eti_configurable'] == 0) {
                echo json_encode(['ok' => false, 'msg' => 'Las etiquetas de sistema no se pueden eliminar']);
                break;
            }

            // Desvincular de publicaciones primero
            $pdo->prepare("DELETE FROM publicacion_etiqueta WHERE pe_eti_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM etiqueta WHERE eti_id = ?")->execute([$id]);

            echo json_encode(['ok' => true, 'msg' => 'Etiqueta eliminada correctamente']);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error de BD: ' . $e->getMessage()]);
}
