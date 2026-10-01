<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../api/auth.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin('/login_admin.php');

try {
    if (!hasPermission('agenda', 'delete')) {
        echo json_encode([
            'success' => false,
            'message' => 'No tienes permisos para eliminar actividades.'
        ]);
        exit;
    }

    $conn = getConnection();

    $ceId = $_POST['ce_id'] ?? $_POST['id'] ?? null;

    if (!$ceId || !is_numeric($ceId)) {
        echo json_encode([
            'success' => false,
            'message' => 'ID inválido.'
        ]);
        exit;
    }

    $sql = "DELETE FROM CURSO_EVENTO WHERE ce_id = ?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception($conn->error);
    }

    $ceId = (int) $ceId;
    $stmt->bind_param('i', $ceId);
    $stmt->execute();

    if ($stmt->affected_rows <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'El registro ya no existe en la base de datos.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Actividad eliminada correctamente.'
    ]);

} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al eliminar: ' . $e->getMessage()
    ]);
}