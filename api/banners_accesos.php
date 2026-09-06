<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no iniciada o expirada.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';

// Validación de permisos para cada acción
if (in_array($action, ['listar_banners', 'listar_accesos'], true) && !hasPermission('accesos_rapidos', 'view')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para ver banners y accesos rápidos']);
    exit;
}
if (in_array($action, ['crear_banner', 'crear_acceso', 'subir_imagen'], true) && !hasPermission('accesos_rapidos', 'create')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para crear banners o accesos rápidos']);
    exit;
}
if (in_array($action, ['editar_banner', 'editar_acceso', 'cambiar_estado_banner', 'cambiar_estado_acceso', 'cambiar_orden_acceso'], true) && !hasPermission('accesos_rapidos', 'edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para editar banners o accesos rápidos']);
    exit;
}
if (in_array($action, ['eliminar_banner', 'eliminar_acceso'], true) && !hasPermission('accesos_rapidos', 'delete')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para eliminar banners o accesos rápidos']);
    exit;
}

try {
    $pdo = DB::connect();
    if (!$pdo) {
        throw new Exception('Error de conexión a la base de datos');
    }

    switch ($action) {

        // ── BANNERS ──────────────────────────────────────

        case 'listar_banners':
            $where = ['1=1'];
            $params = [];
            if (isset($_GET['estado']) && $_GET['estado'] !== '') {
                $where[] = 'ban_estado = ?';
                $params[] = $_GET['estado'];
            }
            if (!empty($_GET['tipo'])) {
                $where[] = 'ban_tipo = ?';
                $params[] = $_GET['tipo'];
            }
            if (!empty($_GET['q'])) {
                $where[] = 'ban_nombre LIKE ?';
                $params[] = '%' . $_GET['q'] . '%';
            }
            $stmt = $pdo->prepare("SELECT * FROM portal_banner WHERE " . implode(' AND ', $where) . " ORDER BY ban_orden ASC, ban_id DESC");
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'crear_banner':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['nombre']) || empty($data['imagen'])) {
                throw new Exception('Nombre e imagen son obligatorios');
            }

            $tipo = !empty($data['tipo']) ? $data['tipo'] : 'carrusel';
            $link = !empty($data['link']) ? trim($data['link']) : null;

            $stmt = $pdo->prepare("INSERT INTO portal_banner 
                (ban_nombre, ban_tipo, ban_imagen, ban_link, ban_orden, ban_estado) 
                VALUES (?, ?, ?, ?, 0, 0)");

            $result = $stmt->execute([
                $data['nombre'],
                $tipo,
                $data['imagen'],
                $link
            ]);

            if (!$result)
                throw new Exception('Error al insertar en la BD');
            echo json_encode(['success' => true, 'message' => 'Banner creado correctamente']);
            break;

        case 'editar_banner':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || empty($data['nombre'])) {
                throw new Exception('Datos incompletos');
            }

            $tipo = !empty($data['tipo']) ? $data['tipo'] : 'carrusel';

            if (!empty($data['imagen'])) {
                $stmt = $pdo->prepare("UPDATE portal_banner SET ban_nombre=?, ban_tipo=?, ban_imagen=?, ban_link=? WHERE ban_id=?");
                $result = $stmt->execute([$data['nombre'], $tipo, $data['imagen'], $data['link'] ?: null, $data['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE portal_banner SET ban_nombre=?, ban_tipo=?, ban_link=? WHERE ban_id=?");
                $result = $stmt->execute([$data['nombre'], $tipo, $data['link'] ?: null, $data['id']]);
            }

            if (!$result) {
                throw new Exception('Error al actualizar en la BD');
            }
            echo json_encode(['success' => true, 'message' => 'Banner actualizado']);
            break;

        case 'cambiar_estado_banner':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || !isset($data['estado'])) {
                throw new Exception('Datos incompletos');
            }
            $stmt = $pdo->prepare("UPDATE portal_banner SET ban_estado=? WHERE ban_id=?");
            $result = $stmt->execute([$data['estado'], $data['id']]);
            if (!$result) {
                throw new Exception('Error al cambiar estado');
            }
            echo json_encode(['success' => true]);
            break;

        case 'eliminar_banner':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id'])) {
                throw new Exception('ID requerido');
            }

            // 1. Obtener la ruta de la imagen ANTES de borrar el registro
            $stmtSelect = $pdo->prepare("SELECT ban_imagen FROM portal_banner WHERE ban_id=?");
            $stmtSelect->execute([$data['id']]);
            $banner = $stmtSelect->fetch(PDO::FETCH_ASSOC);

            // 2. Eliminar el registro de la base de datos
            $stmt = $pdo->prepare("DELETE FROM portal_banner WHERE ban_id=?");
            $result = $stmt->execute([$data['id']]);

            if (!$result) {
                throw new Exception('Error al eliminar el registro de la BD');
            }

            // 3. Si se borró de la BD, eliminamos el archivo físico del servidor
            if ($banner && !empty($banner['ban_imagen'])) {
                // Usamos BASE_DIR para encontrar el archivo exacto y eliminarlo
                $rutaFisica = BASE_DIR . '/' . $banner['ban_imagen'];

                // Si el archivo existe en la carpeta, lo borramos con unlink()
                if (file_exists($rutaFisica)) {
                    @unlink($rutaFisica);
                }
            }

            echo json_encode(['success' => true, 'message' => 'Banner y archivo eliminados correctamente']);
            break;

        // ── ACCESOS RÁPIDOS ──────────────────────────────
        case 'listar_accesos':
            $where = ['1=1'];
            $params = [];
            if (isset($_GET['estado']) && $_GET['estado'] !== '') {
                $where[] = 'a.ar_estado = ?';
                $params[] = $_GET['estado'];
            }
            if (!empty($_GET['q'])) {
                $where[] = 'a.ar_nombre LIKE ?';
                $params[] = '%' . $_GET['q'] . '%';
            }

            // Sumamos +1 a hs_orden para que el 0,1,2,3 de la BD sea 1,2,3,4 en la interfaz, y el 0 (guion) se muestre como 1 pero sin afectar el orden real en la BD
            $sql = "SELECT a.*, (hs.hs_orden + 1) AS hs_orden_ui 
                    FROM portal_acceso_rapido a
                    LEFT JOIN portal_home_seleccion hs 
                           ON a.ar_id = hs.hs_entidad_id AND hs.hs_entidad = 'acceso_rapido'
                    WHERE " . implode(' AND ', $where) . " 
                    ORDER BY hs.hs_orden IS NULL, hs.hs_orden ASC, a.ar_id DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        // ── CAMBIAR ORDEN DE ACCESO ───────────────────
        case 'cambiar_orden_acceso':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || !isset($data['orden'])) {
                throw new Exception('Datos incompletos');
            }

            $id = (int) $data['id'];
            $orden_ui = (int) $data['orden']; // Recibe 1, 2, 3, 4 (o 0 para el guion)

            try {
                $pdo->beginTransaction();

                $stmtHc = $pdo->prepare("SELECT hc_id FROM portal_home_config WHERE hc_seccion = 'accesos_rapidos' LIMIT 1");
                $stmtHc->execute();
                $hc_id = $stmtHc->fetchColumn();

                if (!$hc_id) {
                    throw new Exception('No existe configuración para accesos_rapidos en portal_home_config');
                }

                // 1. Limpiar historial
                $stmtDelSel = $pdo->prepare("DELETE FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido' AND hs_entidad_id = ?");
                $stmtDelSel->execute([$id]);

                $stmtResetAr = $pdo->prepare("UPDATE portal_acceso_rapido SET ar_orden = 0 WHERE ar_id = ?");
                $stmtResetAr->execute([$id]);

                // 2. Guardar nuevo orden (restando 1 para compatibilidad)
                if ($orden_ui >= 1 && $orden_ui <= 4) {
                    $orden_db = $orden_ui - 1; // Convierte el 1,2,3,4 a 0,1,2,3

                    $stmtClearSel = $pdo->prepare("DELETE FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido' AND hs_orden = ?");
                    $stmtClearSel->execute([$orden_db]);

                    $stmtInsertSel = $pdo->prepare("INSERT INTO portal_home_seleccion (hs_hc_id, hs_entidad, hs_entidad_id, hs_orden) VALUES (?, 'acceso_rapido', ?, ?)");
                    $stmtInsertSel->execute([$hc_id, $id, $orden_db]);

                    $stmtClearAr = $pdo->prepare("UPDATE portal_acceso_rapido SET ar_orden = 0 WHERE ar_orden = ?");
                    $stmtClearAr->execute([$orden_ui]);

                    $stmtUpdateAr = $pdo->prepare("UPDATE portal_acceso_rapido SET ar_orden = ? WHERE ar_id = ?");
                    $stmtUpdateAr->execute([$orden_ui, $id]);
                }

                $pdo->commit();
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw new Exception('Error BD: ' . $e->getMessage());
            }
            break;

        case 'cambiar_estado_acceso':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || !isset($data['estado'])) {
                throw new Exception('Datos incompletos');
            }
            $stmt = $pdo->prepare("UPDATE portal_acceso_rapido SET ar_estado = ? WHERE ar_id = ?");
            $stmt->execute([(int)$data['estado'], (int)$data['id']]);
            echo json_encode(['success' => true]);
            break;

        case 'crear_acceso':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['nombre']) || empty($data['link']) || empty($data['icono'])) {
                throw new Exception('Nombre, link e ícono son obligatorios');
            }

            // Asegurar que el enlace no sea null porque tu BD dice NOT NULL
            $link = trim($data['link']);

            $stmt = $pdo->prepare("INSERT INTO portal_acceso_rapido (ar_nombre, ar_link, ar_icono, ar_orden, ar_estado) VALUES (?, ?, ?, 0, 0)");
            $result = $stmt->execute([$data['nombre'], $link, $data['icono']]);

            if (!$result)
                throw new Exception('Error al insertar en la BD');
            echo json_encode(['success' => true, 'message' => 'Acceso creado correctamente']);
            break;

        case 'editar_acceso':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || empty($data['nombre'])) {
                throw new Exception('Datos incompletos');
            }
            $stmt = $pdo->prepare("UPDATE portal_acceso_rapido SET ar_nombre=?, ar_link=?, ar_icono=? WHERE ar_id=?");
            $result = $stmt->execute([$data['nombre'], $data['link'], $data['icono'], $data['id']]);
            if (!$result) {
                throw new Exception('Error al actualizar en la BD');
            }
            echo json_encode(['success' => true, 'message' => 'Acceso actualizado']);
            break;

        case 'eliminar_acceso':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id'])) {
                throw new Exception('ID requerido');
            }
            $stmt = $pdo->prepare("DELETE FROM portal_acceso_rapido WHERE ar_id=?");
            $result = $stmt->execute([$data['id']]);
            if (!$result) {
                throw new Exception('Error al eliminar');
            }
            echo json_encode(['success' => true, 'message' => 'Acceso eliminado']);
            break;

        case 'subir_imagen':
            if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('No se subió ninguna imagen o superó el tamaño permitido. Error interno: ' . ($_FILES['imagen']['error'] ?? 'Desconocido'));
            }

            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $permitidos)) {
                throw new Exception('Formato no permitido. Solo JPG, PNG, WEBP');
            }

            $nombre = 'banner_' . time() . '.' . $ext;

            $rutaRaiz = realpath(__DIR__ . '/..');
            $dirDestino = $rutaRaiz . '/uploads/banners/';

            // Crear directorio si no existe
            if (!is_dir($dirDestino)) {
                if (!@mkdir($dirDestino, 0777, true)) {
                    throw new Exception('Fallo al crear la carpeta destino. Revisa los permisos de: ' . $dirDestino);
                }
            }

            $destino = $dirDestino . $nombre;

            // Movemos el archivo
            if (!@move_uploaded_file($_FILES['imagen']['tmp_name'], $destino)) {
                $error_upload = error_get_last();
                throw new Exception('Fallo al guardar la imagen en el disco. Error: ' . ($error_upload['message'] ?? 'Revisa permisos'));
            }

            // Retornar ruta relativa para la BD
            echo json_encode(['success' => true, 'ruta' => 'uploads/banners/' . $nombre]);
            break;

        default:
            throw new Exception('Acción no válida: ' . $action);
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>