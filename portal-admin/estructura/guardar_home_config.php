<?php
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';
$pdo = DB::connect();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no iniciada o expirada.']);
    exit;
}

if (!hasPermission('pagina_inicio', 'edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permiso para editar la configuración de la página de inicio']);
    exit;
}

// Obtener datos del cuerpo de la solicitud
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos válidos']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Mapeo de IDs del frontend a claves de la BD
    $mapping = [
        'banner' => 'banner',
        'popup' => 'popup',
        'quickAccess' => 'accesos_rapidos',
        'recognition' => 'reconocimientos',
        'convenios' => 'convenios'
    ];

    // 1. Actualizar portal_home_config para cada sección
    $stmtUpdateConfig = $pdo->prepare("
        UPDATE portal_home_config 
        SET hc_activo = ?, hc_modo = ?, hc_cantidad = ?, hc_orden_rot = ? 
        WHERE hc_seccion = ?
    ");

    foreach ($data['currentSections'] as $section) {
        $dbKey = $mapping[$section['id']] ?? null;
        if (!$dbKey) continue;

        $modo = 'automatico';
        $cantidad = 0;
        $orden_rot = null;

        if ($section['id'] === 'banner') {
            $modo = 'manual';
            $orden_rot = $data['rotationOrder'] ?? 'aleatorio';
            $cantidad = count($data['selectedBanners']);
        } elseif ($section['id'] === 'popup') {
            $modo = 'manual';
            $cantidad = count($data['selectedPopups'] ?? []);
        } elseif ($section['id'] === 'quickAccess') {
            $modo = 'manual';
            // Contamos solo los accesos que no estén vacíos
            $cantidad = count(array_filter($data['selectedAccess'], function($val) {
                return !empty($val);
            }));
        } elseif ($section['id'] === 'recognition') {
            $modo = $data['recognitionSource'] ?? 'automatico';
            $cantidad = ($modo === 'manual') 
                ? count($data['selectedRecognitions']) 
                : ($data['recognitionCount'] ?? 3);
        } elseif ($section['id'] === 'convenios') {
            $modo = $data['convenioSource'] ?? 'automatico';
            $cantidad = ($modo === 'manual') 
                ? count($data['selectedConvenios']) 
                : ($data['convenioCount'] ?? 3);
        }

        $stmtUpdateConfig->execute([
            $section['enabled'] ? 1 : 0,
            $modo,
            $cantidad,
            $orden_rot,
            $dbKey
        ]);
    }

    // 2. Limpiar y actualizar portal_home_seleccion
    // Primero obtenemos los IDs de configuración para las secciones
    $stmtGetId = $pdo->prepare("SELECT hc_id FROM portal_home_config WHERE hc_seccion = ?");
    
    // Función auxiliar para limpiar y reinsertar selecciones
    $updateSelections = function($dbKey, $entidad, $items) use ($stmtGetId, $pdo) {
        $stmtGetId->execute([$dbKey]);
        $hc_id = $stmtGetId->fetchColumn();
        
        if (!$hc_id) return;

        // Limpiar anteriores
        $pdo->prepare("DELETE FROM portal_home_seleccion WHERE hs_hc_id = ?")->execute([$hc_id]);

        // Insertar nuevos
        $stmtInsert = $pdo->prepare("INSERT INTO portal_home_seleccion (hs_hc_id, hs_entidad, hs_entidad_id, hs_orden) VALUES (?, ?, ?, ?)");
        foreach ($items as $index => $id) {
            if (!empty($id)) {
                $stmtInsert->execute([$hc_id, $entidad, $id, $index]);
            }
        }
    };

    // Banners
    $updateSelections('banner', 'banner', $data['selectedBanners']);

    // Popups
    $updateSelections('popup', 'banner', $data['selectedPopups'] ?? []);

    // Accesos Rápidos
    $accessItems = array_values(array_filter($data['selectedAccess'])); // Filtrar vacíos y reindexar
    $updateSelections('accesos_rapidos', 'acceso_rapido', $accessItems);

    // Reconocimientos (solo si modo manual)
    if ($data['recognitionSource'] === 'manual') {
        $updateSelections('reconocimientos', 'publicacion', $data['selectedRecognitions']);
    } else {
        $stmtGetId->execute(['reconocimientos']);
        $hc_id = $stmtGetId->fetchColumn();
        $pdo->prepare("DELETE FROM portal_home_seleccion WHERE hs_hc_id = ?")->execute([$hc_id]);
    }

    // Convenios (solo si modo manual)
    if ($data['convenioSource'] === 'manual') {
        $updateSelections('convenios', 'publicacion', $data['selectedConvenios']);
    } else {
        $stmtGetId->execute(['convenios']);
        $hc_id = $stmtGetId->fetchColumn();
        $pdo->prepare("DELETE FROM portal_home_seleccion WHERE hs_hc_id = ?")->execute([$hc_id]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
