<?php
// portal-admin/api/comisiones.php
// Acciones: listar | obtener | crear | editar | cambiar_estado | eliminar

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

/*
 * Este endpoint no tenía absolutamente ninguna verificación de sesión
 * ni de permisos — cualquiera que conociera la URL podía crear, editar,
 * cambiar el estado o eliminar comisiones directamente por fetch(),
 * sin pasar por la página ni tener sesión. El guard de la página
 * (requirePermission('comisiones', 'view') en comisiones.php) solo
 * protege la carga del HTML, no este endpoint AJAX. Mismo patrón ya
 * corregido en api/banners_accesos.php.
 */
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';

if (in_array($action, ['listar', 'obtener'], true) && !hasPermission('comisiones', 'view')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para ver comisiones.']);
    exit;
}

if ($action === 'crear' && !hasPermission('comisiones', 'create')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para crear comisiones.']);
    exit;
}

if (in_array($action, ['editar', 'cambiar_estado'], true) && !hasPermission('comisiones', 'edit')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para editar comisiones.']);
    exit;
}

if ($action === 'eliminar' && !hasPermission('comisiones', 'delete')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para eliminar comisiones.']);
    exit;
}

// Crear carpeta si no existe
if (!is_dir(DOCS_UPLOAD_DIR)) {
    mkdir(DOCS_UPLOAD_DIR, 0755, true);
}

try {
    $pdo = DB::connect();

    switch ($action) {

        // ── GET: listar todas las comisiones con sus funciones ──
        case 'listar':
            $sql = "SELECT * FROM COMISION ORDER BY com_orden ASC, com_id ASC";
            $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as &$row) {
                $func = $pdo->prepare("
                    SELECT cf_id, cf_texto, cf_orden
                    FROM COMISION_FUNCION
                    WHERE com_id = ?
                    ORDER BY cf_orden ASC
                ");
                $func->execute([$row['com_id']]);
                $row['funciones'] = $func->fetchAll(PDO::FETCH_ASSOC);
            }
            unset($row);

            echo json_encode(['ok' => true, 'data' => $rows]);
            break;

        // ── GET: obtener una comisión por ID ──
        case 'obtener':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $stmt = $pdo->prepare("SELECT * FROM COMISION WHERE com_id = ?");
            $stmt->execute([$id]);
            $com = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$com) { echo json_encode(['ok' => false, 'msg' => 'No encontrada']); break; }

            $func = $pdo->prepare("SELECT * FROM COMISION_FUNCION WHERE com_id = ? ORDER BY cf_orden");
            $func->execute([$id]);
            $com['funciones'] = $func->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['ok' => true, 'data' => $com]);
            break;

        // ── POST: crear comisión ──
        case 'crear':
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        if (empty($input)) $input = $_POST;

        $titulo      = trim($input['com_titulo']      ?? '');
        $responsable = trim($input['com_responsable'] ?? '');
        $desc        = trim($input['com_descripcion'] ?? '');
        $orden       = (int)($input['com_orden']      ?? 1);
        $activo      = !empty($input['com_activo']) ? 1 : 0;
        $funciones   = $input['funciones'] ?? [];

        if (!$titulo) {
            echo json_encode(['ok' => false, 'msg' => 'El título es requerido']);
            break;
        }

        // Subir icono si viene
        $icono = '';
        if (!empty($_FILES['com_icono_file']['tmp_name'])) {
            if (!is_dir(COM_UPLOAD_DIR)) mkdir(COM_UPLOAD_DIR, 0755, true);
            $ext     = strtolower(pathinfo($_FILES['com_icono_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp','svg','gif'];
            if (!in_array($ext, $allowed)) {
                echo json_encode(['ok' => false, 'msg' => 'Formato de imagen no permitido']);
                break;
            }
            $filename = 'com_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['com_icono_file']['tmp_name'], COM_UPLOAD_DIR . $filename)) {
                $icono = COM_UPLOAD_URL . $filename;
            }
        }

        $pdo->beginTransaction();

        $pdo->prepare("
            INSERT INTO COMISION (com_icono, com_titulo, com_responsable, com_descripcion, com_orden, com_activo)
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([$icono, $titulo, $responsable, $desc, $orden, $activo]);

        $com_id = (int)$pdo->lastInsertId();

        if (!empty($funciones)) {
            $ins = $pdo->prepare("INSERT INTO COMISION_FUNCION (com_id, cf_texto, cf_orden) VALUES (?, ?, ?)");
            foreach ($funciones as $i => $f) {
                $texto = trim(is_array($f) ? ($f['cf_texto'] ?? '') : $f);
                if ($texto !== '') $ins->execute([$com_id, $texto, $i + 1]);
            }
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'id' => $com_id, 'msg' => 'Comisión creada correctamente']);
        break;
        
        // ── POST: editar comisión ──
        case 'editar':
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        if (empty($input)) $input = $_POST;

        $com_id      = (int)($input['com_id']         ?? 0);
        $titulo      = trim($input['com_titulo']      ?? '');
        $responsable = trim($input['com_responsable'] ?? '');
        $desc        = trim($input['com_descripcion'] ?? '');
        $orden       = (int)($input['com_orden']      ?? 1);
        $activo      = !empty($input['com_activo']) ? 1 : 0;
        $funciones   = $input['funciones'] ?? [];

        if (!$com_id || !$titulo) {
            echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
            break;
        }

        // Obtener icono actual (y confirmar que la comisión exista)
        $stmt = $pdo->prepare("SELECT com_icono FROM COMISION WHERE com_id = ?");
        $stmt->execute([$com_id]);
        $actual = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$actual) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => 'La comisión no fue encontrada.']);
            break;
        }

        $icono = $actual['com_icono'] ?? '';

        // Si viene nuevo icono, reemplazar
        if (!empty($_FILES['com_icono_file']['tmp_name'])) {
            if (!is_dir(COM_UPLOAD_DIR)) mkdir(COM_UPLOAD_DIR, 0755, true);
            $ext     = strtolower(pathinfo($_FILES['com_icono_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp','svg','gif'];
            if (!in_array($ext, $allowed)) {
                echo json_encode(['ok' => false, 'msg' => 'Formato de imagen no permitido']);
                break;
            }
            $filename = 'com_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['com_icono_file']['tmp_name'], COM_UPLOAD_DIR . $filename)) {
                // Borrar icono anterior si existe
                if ($icono) {
                    $oldPath = str_replace(COM_UPLOAD_URL, COM_UPLOAD_DIR, $icono);
                    if (file_exists($oldPath)) @unlink($oldPath);
                }
                $icono = COM_UPLOAD_URL . $filename;
            }
        }

        $pdo->beginTransaction();

        $pdo->prepare("
            UPDATE COMISION SET
                com_icono = ?, com_titulo = ?, com_responsable = ?,
                com_descripcion = ?, com_orden = ?, com_activo = ?
            WHERE com_id = ?
        ")->execute([$icono, $titulo, $responsable, $desc, $orden, $activo, $com_id]);

        $pdo->prepare("DELETE FROM COMISION_FUNCION WHERE com_id = ?")->execute([$com_id]);

        if (!empty($funciones)) {
            $ins = $pdo->prepare("INSERT INTO COMISION_FUNCION (com_id, cf_texto, cf_orden) VALUES (?, ?, ?)");
            foreach ($funciones as $i => $f) {
                $texto = trim(is_array($f) ? ($f['cf_texto'] ?? '') : $f);
                if ($texto !== '') $ins->execute([$com_id, $texto, $i + 1]);
            }
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'msg' => 'Comisión actualizada correctamente']);
        break;

        // ── POST: cambiar estado activo/inactivo ──
        case 'cambiar_estado':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $com_id = (int)($input['com_id'] ?? 0);
            if (!$com_id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $estadoActual = $pdo->prepare("SELECT com_activo FROM COMISION WHERE com_id = ?");
            $estadoActual->execute([$com_id]);
            $actual = $estadoActual->fetchColumn();

            if ($actual === false) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La comisión no fue encontrada.']);
                break;
            }

            $pdo->prepare("
                UPDATE COMISION SET com_activo = 1 - com_activo WHERE com_id = ?
            ")->execute([$com_id]);

            echo json_encode(['ok' => true, 'activo' => (int) !$actual]);
            break;

        // ── POST: eliminar comisión (funciones se borran por CASCADE) ──
        case 'eliminar':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $com_id = (int)($input['com_id'] ?? 0);
            if (!$com_id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $stmtIcono = $pdo->prepare("SELECT com_icono FROM COMISION WHERE com_id = ?");
            $stmtIcono->execute([$com_id]);
            $filaIcono = $stmtIcono->fetch(PDO::FETCH_ASSOC);

            if (!$filaIcono) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La comisión no fue encontrada.']);
                break;
            }

            $stmtEliminar = $pdo->prepare("DELETE FROM COMISION WHERE com_id = ?");
            $stmtEliminar->execute([$com_id]);

            if ($stmtEliminar->rowCount() !== 1) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'La comisión ya no existe; puede que haya sido eliminada por otra persona.']);
                break;
            }

            // El icono no se borraba nunca del disco al eliminar la comisión.
            if (!empty($filaIcono['com_icono'])) {
                $rutaIcono = str_replace(COM_UPLOAD_URL, COM_UPLOAD_DIR, $filaIcono['com_icono']);
                if (file_exists($rutaIcono)) {
                    @unlink($rutaIcono);
                }
            }

            echo json_encode(['ok' => true, 'msg' => 'Comisión eliminada']);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
    }

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Error de base de datos en comisiones.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la comisión. Intenta nuevamente.']);
}
