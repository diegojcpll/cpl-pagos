<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}

require_once dirname(__DIR__, 3) . '/config/database.php';
require_once dirname(__DIR__, 3) . '/api/auth.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin('/login_admin.php');
requirePermission('ambientes', 'disable');

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$estado = isset($_POST['estado']) ? (int) $_POST['estado'] : -1;

if ($id <= 0 || !in_array($estado, [0, 1], true)) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos.']);
    exit;
}

$conexion = getConnection();

$stmt = $conexion->prepare("UPDATE ambiente SET estado = ? WHERE id = ?");
$stmt->bind_param("ii", $estado, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Estado actualizado correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el estado.']);
}

$stmt->close();
$conexion->close();
