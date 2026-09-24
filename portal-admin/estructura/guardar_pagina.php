<?php
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';
$pdo = DB::connect();
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
requireApiPermission([['mod' => 'paginas_institucionales', 'perm' => empty($data['pag_id'] ?? null) ? 'create' : 'edit']], true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos']);
    exit;
}

$pag_id = $data['pag_id'] ?? null;
$pag_nombre = $data['pag_nombre'] ?? '';
$pag_lay_id = $data['pag_lay_id'] ?? null;
$pag_tc_id = $data['pag_tc_id'] ?: null;
$pag_orden_contenido = $data['pag_orden_contenido'] ?? 'recientes';
$pag_estado = isset($data['pag_estado']) ? (int)$data['pag_estado'] : 1;

// VALIDACIONES IMPORTANTES
if (empty($pag_nombre)) {
    echo json_encode(['success' => false, 'message' => 'Error: Debe ingresar un nombre para la página']);
    exit;
}

if (empty($pag_lay_id)) {
    echo json_encode(['success' => false, 'message' => 'Error: Debe seleccionar un layout']);
    exit;
}

// Función para generar slug
function generateSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text;
}

try {
    if ($pag_id) {
        // ACTUALIZAR
        $sql = "UPDATE portal_pagina SET pag_nombre = ?, pag_lay_id = ?, pag_tc_id = ?, pag_orden_contenido = ?, pag_estado = ? WHERE pag_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$pag_nombre, $pag_lay_id, $pag_tc_id, $pag_orden_contenido, $pag_estado, $pag_id]);
        echo json_encode(['success' => true, 'message' => 'Página actualizada correctamente']);
    } else {
        // INSERTAR
        $pag_slug = generateSlug($pag_nombre);
        
        // Verificar si el slug ya existe
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM portal_pagina WHERE pag_slug = ?");
        $stmtCheck->execute([$pag_slug]);
        if ($stmtCheck->fetchColumn() > 0) {
            $pag_slug .= '-' . time();
        }

        $sql = "INSERT INTO portal_pagina (pag_nombre, pag_slug, pag_lay_id, pag_tc_id, pag_orden_contenido, pag_estado)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$pag_nombre, $pag_slug, $pag_lay_id, $pag_tc_id, $pag_orden_contenido, $pag_estado]);
        echo json_encode(['success' => true, 'message' => 'Página guardada correctamente']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()]);
}