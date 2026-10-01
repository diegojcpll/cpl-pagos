<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

// ── CONTROL DE ACCESO Y SEGURIDAD ──
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no iniciada o expirada.']);
    exit;
}

// Validación centralizada de permisos para la API de Permisos
if ($action === 'listar' && !hasPermission('gestion_permisos', 'view') && !hasPermission('gestion_cargos', 'view')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para listar permisos']);
    exit;
}
if (in_array($action, ['guardar', 'eliminar'], true) && !hasPermission('gestion_permisos', 'edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para modificar permisos']);
    exit;
}

try {
    $pdo = DB::connect();

    switch ($action) {

        // ── GET: listar permisos por cargo ──────────────────────
        case 'listar':
            $cargoId = isset($_GET['cargo_id']) ? intval($_GET['cargo_id']) : 0;

            if ($cargoId <= 0) {
                throw new Exception('Falta cargo_id');
            }

            $stmt = $pdo->prepare("
                SELECT p.perm_id, p.mod_key, p.perm_key, p.perm_label
                FROM cargo_permiso cp
                JOIN permiso p ON cp.perm_id = p.perm_id
                WHERE cp.cargo_id = ? AND cp.allow = 1
            ");
            $stmt->execute([$cargoId]);

            $permisos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $permisos]);
            break;


        // ── POST: guardar permisos ──────────────────────
        case 'guardar':
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['cargo_id']) || !isset($input['permisos']) || !is_array($input['permisos'])) {
                throw new Exception('Solicitud inválida');
            }

            $cargoId = intval($input['cargo_id']);

            // Filtrar permisos válidos
            $permisos = array_filter($input['permisos'], function ($perm) {
                return is_array($perm)
                    && isset($perm['mod_key'])
                    && isset($perm['perm_key']);
            });

            $pdo->beginTransaction();

            // 1. Eliminar permisos actuales
            $stmtDelete = $pdo->prepare("DELETE FROM cargo_permiso WHERE cargo_id = ?");
            $stmtDelete->execute([$cargoId]);

            if (count($permisos) > 0) {
                $uniquePerms = [];
                foreach ($permisos as $perm) {
                    $key = $perm['mod_key'] . '||' . $perm['perm_key'];
                    if (!isset($uniquePerms[$key])) {
                        $uniquePerms[$key] = [
                            'mod_key' => $perm['mod_key'],
                            'perm_key' => $perm['perm_key'],
                            'perm_label' => $perm['perm_label'] ?? $perm['perm_key'],
                        ];
                    }
                }

                $permKeys = array_values($uniquePerms);
                $placeholders = implode(',', array_fill(0, count($permKeys), '(?,?)'));
                $stmtPermiso = $pdo->prepare("SELECT perm_id, mod_key, perm_key FROM permiso WHERE (mod_key, perm_key) IN ($placeholders)");
                $params = [];
                foreach ($permKeys as $perm) {
                    $params[] = $perm['mod_key'];
                    $params[] = $perm['perm_key'];
                }
                $stmtPermiso->execute($params);

                $permIds = [];
                while ($row = $stmtPermiso->fetch(PDO::FETCH_ASSOC)) {
                    $permIds[$row['mod_key'] . '||' . $row['perm_key']] = $row['perm_id'];
                }

                $stmtInsertPermiso = $pdo->prepare("INSERT INTO permiso (mod_key, perm_key, perm_label) VALUES (?, ?, ?)");
                $missingPermKeys = [];
                foreach ($permKeys as $perm) {
                    $key = $perm['mod_key'] . '||' . $perm['perm_key'];
                    if (!isset($permIds[$key])) {
                        $stmtInsertPermiso->execute([$perm['mod_key'], $perm['perm_key'], $perm['perm_label']]);
                        $missingPermKeys[] = $key;
                    }
                }

                if (!empty($missingPermKeys)) {
                    $stmtPermiso->execute($params);
                    while ($row = $stmtPermiso->fetch(PDO::FETCH_ASSOC)) {
                        $permIds[$row['mod_key'] . '||' . $row['perm_key']] = $row['perm_id'];
                    }
                }

                $values = [];
                $params = [];
                foreach ($permKeys as $perm) {
                    $permId = $permIds[$perm['mod_key'] . '||' . $perm['perm_key']] ?? null;
                    if ($permId !== null) {
                        $values[] = '(?, ?, 1)';
                        $params[] = $cargoId;
                        $params[] = $permId;
                    }
                }

                if (!empty($values)) {
                    $stmtInsertCargo = $pdo->prepare("INSERT INTO cargo_permiso (cargo_id, perm_id, allow) VALUES " . implode(',', $values));
                    $stmtInsertCargo->execute($params);
                }
            }

            $pdo->commit();

            echo json_encode(['success' => true, 'message' => 'Permisos actualizados']);
            break;


        // ── POST: eliminar todos los permisos de un cargo ──────────────────────
        case 'eliminar':
            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['cargo_id'])) {
                throw new Exception('cargo_id requerido');
            }

            $stmt = $pdo->prepare("DELETE FROM cargo_permiso WHERE cargo_id = ?");
            $stmt->execute([$input['cargo_id']]);

            echo json_encode(['success' => true, 'message' => 'Permisos eliminados']);
            break;


        // ── GET: refrescar permisos del usuario actual ──────────────────────
        case 'refrescar':
            if (!isLoggedIn()) {
                throw new Exception('Usuario no autenticado');
            }

            //refreshUserRolesAndPermissions();
            $permisos = getUserPermissions();

            echo json_encode(['success' => true, 'data' => $permisos]);
            break;

        default:
            throw new Exception('Acción no válida');
    }

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}