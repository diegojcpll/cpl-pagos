<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php'; 

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

// ── CONTROL DE ACCESO Y SEGURIDAD ──
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no iniciada o expirada.']);
    exit;
}

// Validación centralizada de permisos para la API de Cargos (Roles)
if ($action === 'listar' && !hasPermission('gestion_cargos', 'view') && !hasPermission('gestion_usuarios', 'view') && !hasPermission('gestion_usuarios', 'create') && !hasPermission('gestion_usuarios', 'edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para listar cargos']);
    exit;
}
if ($action === 'crear' && !hasPermission('gestion_cargos', 'create')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para crear cargos']);
    exit;
}
if ($action === 'editar' && !hasPermission('gestion_cargos', 'edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para editar cargos']);
    exit;
}
if ($action === 'eliminar' && !hasPermission('gestion_cargos', 'delete')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para eliminar cargos']);
    exit;
}
if (in_array($action, ['asignar_usuarios', 'sincronizar_roles_usuario'], true) && !hasPermission('gestion_usuarios', 'edit') && !hasPermission('gestion_cargos', 'edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para asignar cargos a usuarios']);
    exit;
}

try {
    $pdo = DB::connect();

    switch ($action) {
        case 'listar':
            $stmt = $pdo->query("SELECT cargo_id, cargo_nombre, cargo_abreviatura, cargo_estado FROM CARGO ORDER BY cargo_nombre");
            $cargos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $cargos]);
            break;

        case 'crear':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['nombre'])) throw new Exception('El nombre del cargo es obligatorio');

            $stmt = $pdo->prepare("INSERT INTO CARGO (cargo_nombre, cargo_abreviatura, cargo_estado) VALUES (?, ?, ?)");
            $stmt->execute([$data['nombre'], $data['abreviatura'] ?? null, $data['estado'] ?? 1]);
            echo json_encode(['success' => true, 'message' => 'Cargo creado correctamente', 'id' => $pdo->lastInsertId()]);
            break;

        case 'editar':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || empty($data['nombre'])) throw new Exception('ID y nombre son obligatorios');

            $stmt = $pdo->prepare("UPDATE CARGO SET cargo_nombre = ?, cargo_abreviatura = ?, cargo_estado = ? WHERE cargo_id = ?");
            $stmt->execute([$data['nombre'], $data['abreviatura'] ?? null, $data['estado'] ?? 1, $data['id']]);
            echo json_encode(['success' => true, 'message' => 'Cargo actualizado correctamente']);
            break;

        case 'eliminar':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id'])) throw new Exception('ID requerido');

            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM usuario_cargo WHERE cargo_id = ?");
            $stmtCheck->execute([$data['id']]);
            if ($stmtCheck->fetchColumn() > 0) throw new Exception('No se puede eliminar el cargo porque tiene usuarios asignados.');

            $stmt = $pdo->prepare("DELETE FROM CARGO WHERE cargo_id = ?");
            $stmt->execute([$data['id']]);
            echo json_encode(['success' => true, 'message' => 'Cargo eliminado correctamente']);
            break;

        case 'asignar_usuarios':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['cargo_id']) || !isset($data['usuarios'])) throw new Exception('Cargo y lista de usuarios requeridos');

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("INSERT IGNORE INTO usuario_cargo (usu_id, cargo_id) VALUES (?, ?)");
                foreach ($data['usuarios'] as $usu_id) {
                    $stmt->execute([$usu_id, $data['cargo_id']]);
                }
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Asignación completada']);
            } catch (Exception $e) { $pdo->rollBack(); throw $e; }
            break;

        case 'sincronizar_roles_usuario':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['usu_id']) || !isset($data['cargos'])) throw new Exception('Datos insuficientes');

            $pdo->beginTransaction();
            try {
                // 1. Eliminar roles actuales
                $stmtDel = $pdo->prepare("DELETE FROM usuario_cargo WHERE usu_id = ?");
                $stmtDel->execute([$data['usu_id']]);

                // 2. Insertar nuevos roles
                if (!empty($data['cargos'])) {
                    $stmtIns = $pdo->prepare("INSERT INTO usuario_cargo (usu_id, cargo_id) VALUES (?, ?)");
                    foreach ($data['cargos'] as $cargo_id) {
                        $stmtIns->execute([$data['usu_id'], $cargo_id]);
                    }
                }
                $pdo->commit();

                if (!empty($_SESSION['user']['id']) && $_SESSION['user']['id'] == $data['usu_id']) {
                    refreshUserRolesAndPermissions();
                }

                echo json_encode(['success' => true, 'message' => 'Cargos actualizados correctamente']);
            } catch (Exception $e) { $pdo->rollBack(); throw $e; }
            break;

        default:
            throw new Exception('Acción no válida');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>