<?php
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__, 3) . '/api/auth.php';

if (!isLoggedIn()) {
    responder(false, 'No autorizado.');
}

if (!hasPermission('ambientes', 'create')) {
    responder(false, 'No tienes permisos para crear ambientes.');
}

require_once dirname(__DIR__, 3) . '/config/database.php';

function responder(bool $success, string $message, array $extra = []): void
{
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $conn = getConnection();

    $nombre = trim($_POST['amb_nombre'] ?? '');
    $capacidad = (int) ($_POST['amb_capacidad'] ?? 0);
    $precioBase = (float) ($_POST['amb_precio_base'] ?? 0);
    $imagen = trim($_POST['amb_imagen'] ?? '');
    $estado = (int) ($_POST['amb_estado'] ?? 1);

    if ($nombre === '') {
        responder(false, 'El nombre del ambiente es obligatorio.');
    }

    if ($capacidad <= 0) {
        responder(false, 'La capacidad debe ser mayor a 0.');
    }

    if ($precioBase < 0) {
        responder(false, 'El precio base no puede ser negativo.');
    }

    $estado = $estado === 1 ? 1 : 0;

    if ($imagen === '') {
        $imagen = '/assets/img/public/servicios/default.jpg';
    }

    $sql = "INSERT INTO ambiente
            (nombre, capacidad, precio_base, ruta_imagen, estado)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        responder(false, 'Error al preparar la consulta: ' . $conn->error);
    }

    $stmt->bind_param(
        'sidsi',
        $nombre,
        $capacidad,
        $precioBase,
        $imagen,
        $estado
    );

    if (!$stmt->execute()) {
        responder(false, 'Error al guardar el ambiente: ' . $stmt->error);
    }

    $nuevoId = $stmt->insert_id;
    $stmt->close();

    responder(true, 'Ambiente registrado correctamente.', [
        'id' => $nuevoId,
    ]);
} catch (Throwable $e) {
    responder(false, 'Error inesperado: ' . $e->getMessage());
}