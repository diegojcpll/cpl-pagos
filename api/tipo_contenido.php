<?php
// api/tipo_contenido.php

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

// Sin sesión ni permiso no se lee ni se modifica nada. Los listados también los
// usan las pantallas de Publicaciones (para elegir el tipo), por eso basta con
// cualquiera de esos permisos; las escrituras exigen el de Tipos de contenido.
$permisosTipo = [
    'crear' => [['mod' => 'tipos_contenido', 'perm' => 'create']],
    'editar' => [['mod' => 'tipos_contenido', 'perm' => 'edit']],
    'cambiar_estado' => [['mod' => 'tipos_contenido', 'perm' => 'edit']],
    'eliminar' => [['mod' => 'tipos_contenido', 'perm' => 'delete']],
];
requireApiPermission($permisosTipo[$action] ?? [
    ['mod' => 'tipos_contenido', 'perm' => 'view'],
    ['mod' => 'publicaciones', 'perm' => 'view'],
    ['mod' => 'publicaciones', 'perm' => 'create'],
    ['mod' => 'publicaciones', 'perm' => 'edit'],
]);

try {
    $pdo = DB::connect();

    switch ($action) {

        // ── GET: listar todos los tipos con conteo de campos y publicaciones ──
        case 'listar':
            $sql = "
                SELECT
                    tc.*,
                    (SELECT COUNT(*) FROM tipo_campo   WHERE tcam_tc_id = tc.tc_id) AS total_campos,
                    (SELECT COUNT(*) FROM publicacion   WHERE pub_tc_id  = tc.tc_id) AS total_publicaciones
                FROM tipo_contenido tc
                ORDER BY tc.tc_id
            ";
            $rows = $pdo->query($sql)->fetchAll();
            echo json_encode(['ok' => true, 'data' => $rows]);
            break;

        // ── GET: obtener un tipo con sus campos (para editar o para nueva-pub) ──
        case 'obtener':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $tipo = $pdo->prepare("SELECT * FROM tipo_contenido WHERE tc_id = ?");
            $tipo->execute([$id]);
            $tipo = $tipo->fetch();
            if (!$tipo) { echo json_encode(['ok' => false, 'msg' => 'No encontrado']); break; }

            $campos = $pdo->prepare(
                "SELECT * FROM tipo_campo WHERE tcam_tc_id = ? ORDER BY tcam_orden"
            );
            $campos->execute([$id]);
            $tipo['campos'] = $campos->fetchAll();

            echo json_encode(['ok' => true, 'data' => $tipo]);
            break;

        // ── GET: solo los campos de un tipo (para nueva-publicacion.php) ──
        case 'campos':
            $id = (int)($_GET['tc_id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'tc_id requerido']); break; }

            $stmt = $pdo->prepare(
                "SELECT * FROM tipo_campo WHERE tcam_tc_id = ? ORDER BY tcam_orden"
            );
            $stmt->execute([$id]);
            echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);
            break;

        // ── POST: crear tipo + sus campos ──
        case 'crear':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) $input = $_POST;

            $nombre       = trim($input['tc_nombre']       ?? '');
            $slug         = trim($input['tc_slug']         ?? '');
            $desc         = trim($input['tc_descripcion']  ?? '');
            $estado       = isset($input['tc_estado'])       ? 1 : 0;
            $req_aprov    = isset($input['tc_req_aprobacion']) ? 1 : 0;
            $menu_pub     = isset($input['tc_menu_publico'])   ? 1 : 0;
            $campos       = $input['campos'] ?? [];

            if (!$nombre || !$slug) {
                echo json_encode(['ok' => false, 'msg' => 'Nombre y slug son requeridos']);
                break;
            }

            // Asegurar que el slug empiece con /
            if ($slug[0] !== '/') $slug = '/' . $slug;

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO tipo_contenido
                    (tc_nombre, tc_slug, tc_descripcion, tc_estado, tc_req_aprobacion, tc_menu_publico)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$nombre, $slug, $desc, $estado, $req_aprov, $menu_pub]);
            $tc_id = (int)$pdo->lastInsertId();

            // Insertar campos
            if (!empty($campos)) {
                $ins = $pdo->prepare("
                    INSERT INTO tipo_campo (tcam_tc_id, tcam_nombre, tcam_tipo, tcam_requerido, tcam_orden)
                    VALUES (?, ?, ?, ?, ?)
                ");
                foreach ($campos as $i => $campo) {
                    $ins->execute([
                        $tc_id,
                        trim($campo['nombre'] ?? ''),
                        $campo['tipo']       ?? 'texto',
                        !empty($campo['requerido']) ? 1 : 0,
                        $i + 1
                    ]);
                }
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'id' => $tc_id, 'msg' => 'Tipo creado correctamente']);
            break;

        // ── POST: editar tipo + reemplazar sus campos ──
        case 'editar':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) $input = $_POST;

            $id           = (int)($input['tc_id'] ?? 0);
            $nombre       = trim($input['tc_nombre']       ?? '');
            $slug         = trim($input['tc_slug']         ?? '');
            $desc         = trim($input['tc_descripcion']  ?? '');
            $estado       = !empty($input['tc_estado'])       ? 1 : 0;
            $req_aprov    = !empty($input['tc_req_aprobacion']) ? 1 : 0;
            $menu_pub     = !empty($input['tc_menu_publico'])   ? 1 : 0;
            $campos       = $input['campos'] ?? [];

            if (!$id || !$nombre || !$slug) {
                echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
                break;
            }
            if ($slug[0] !== '/') $slug = '/' . $slug;

            $pdo->beginTransaction();

            $pdo->prepare("
                UPDATE tipo_contenido SET
                    tc_nombre = ?, tc_slug = ?, tc_descripcion = ?,
                    tc_estado = ?, tc_req_aprobacion = ?, tc_menu_publico = ?
                WHERE tc_id = ?
            ")->execute([$nombre, $slug, $desc, $estado, $req_aprov, $menu_pub, $id]);

            // Borrar campos viejos y reinsertar
            $pdo->prepare("DELETE FROM tipo_campo WHERE tcam_tc_id = ?")->execute([$id]);

            if (!empty($campos)) {
                $ins = $pdo->prepare("
                    INSERT INTO tipo_campo (tcam_tc_id, tcam_nombre, tcam_tipo, tcam_requerido, tcam_orden)
                    VALUES (?, ?, ?, ?, ?)
                ");
                foreach ($campos as $i => $campo) {
                    $ins->execute([
                        $id,
                        trim($campo['nombre'] ?? ''),
                        $campo['tipo']       ?? 'texto',
                        !empty($campo['requerido']) ? 1 : 0,
                        $i + 1
                    ]);
                }
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'msg' => 'Tipo actualizado correctamente']);
            break;

        // ── POST: cambiar estado activo/inactivo ──
        case 'cambiar_estado':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) $input = $_POST;
            $id = (int)($input['tc_id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $pdo->prepare("
                UPDATE tipo_contenido SET tc_estado = 1 - tc_estado WHERE tc_id = ?
            ")->execute([$id]);

            $nuevo = $pdo->prepare("SELECT tc_estado FROM tipo_contenido WHERE tc_id = ?");
            $nuevo->execute([$id]);
            $estado = (int)$nuevo->fetchColumn();

            echo json_encode(['ok' => true, 'estado' => $estado]);
            break;

        // ── DELETE: eliminar tipo (y sus campos por CASCADE) ──
        case 'eliminar':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) $input = $_POST;
            $id = (int)($input['tc_id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            // Verificar que no tenga publicaciones
            $count = $pdo->prepare("SELECT COUNT(*) FROM publicacion WHERE pub_tc_id = ?");
            $count->execute([$id]);
            if ((int)$count->fetchColumn() > 0) {
                echo json_encode(['ok' => false, 'msg' => 'No se puede eliminar: tiene publicaciones asociadas']);
                break;
            }

            $pdo->prepare("DELETE FROM tipo_contenido WHERE tc_id = ?")->execute([$id]);
            echo json_encode(['ok' => true, 'msg' => 'Tipo eliminado']);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Accion no reconocida']);
    }

} catch (PDOException $e) {
    if ($e->getCode() == 23000 || $e->getCode() == 1451) {
        echo json_encode(['ok' => false, 'msg' => 'No se puede realizar la acción: este tipo de contenido o sus campos ya están siendo usados en publicaciones.']);
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error de BD: ' . $e->getMessage()]);
    }
}
