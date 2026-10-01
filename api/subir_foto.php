<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../config/Db.php';
header('Content-Type: application/json; charset=utf-8');


if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (empty($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
    $err = $_FILES['foto']['error'] ?? 'sin archivo';
    echo json_encode(['ok' => false, 'msg' => 'No se recibió archivo. Error: ' . $err]);
    exit;
}

$file    = $_FILES['foto'];
$ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'webp'];

if (!in_array($ext, $allowed)) {
    echo json_encode(['ok' => false, 'msg' => 'Formato no permitido: ' . $ext]);
    exit;
}
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['ok' => false, 'msg' => 'Supera 5MB']);
    exit;
}

$nombre = uniqid('foto_') . '.' . $ext;
$ruta   = $uploadDir . $nombre;

if (!move_uploaded_file($file['tmp_name'], $ruta)) {
    echo json_encode(['ok' => false, 'msg' => 'Error al mover archivo. Verifica permisos en: ' . $uploadDir]);
    exit;
}

echo json_encode([
    'ok'   => true,
    'ruta' => $uploadUrl . $nombre
]);
