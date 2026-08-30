<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}

require_once dirname(__DIR__, 3) . '/config/database.php';
require_once dirname(__DIR__, 3) . '/api/auth.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin('/login_admin.php');
requirePermission('ambientes', 'delete');

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido.']);
    exit;
}

$conexion = getConnection();

$stmt = $conexion->prepare("DELETE FROM ambiente WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Ambiente eliminado correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'No se pudo eliminar el ambiente.']);
}

$stmt->close();
$conexion->close();
