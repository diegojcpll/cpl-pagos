<?php
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__, 3) . '/api/auth.php';

if (!isLoggedIn()) {
    responder(false, 'No autorizado.');
}

if (!hasPermission('ambientes', 'edit')) {
    responder(false, 'No tienes permisos para editar ambientes.');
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

    $id = (int) ($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $capacidad = (int) ($_POST['capacidad'] ?? 0);
    $precioBase = (float) ($_POST['precio_base'] ?? 0);
    $rutaImagen = trim($_POST['ruta_imagen'] ?? '');
    $estado = (int) ($_POST['estado'] ?? 1);

    if ($id <= 0) {
        responder(false, 'No se recibió el ID del ambiente.');
    }

    if ($nombre === '') {
        responder(false, 'El nombre del ambiente es obligatorio.');
    }

    if (!preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/u', $nombre)) {
        responder(false, 'Este campo no admite caracteres numéricos o especiales.');
    }

    if ($capacidad <= 0) {
        responder(false, 'La capacidad debe ser mayor a 0.');
    }

    if ($precioBase < 0) {
        responder(false, 'El precio base no puede ser negativo.');
    }

    if ($rutaImagen === '') {
        $rutaImagen = '/assets/img/public/servicios/default.jpg';
    }

    $estado = $estado === 1 ? 1 : 0;

    $sql = "UPDATE ambiente
            SET nombre = ?,
                capacidad = ?,
                precio_base = ?,
                ruta_imagen = ?,
                estado = ?
            WHERE id = ?";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        responder(false, 'Error al preparar la consulta: ' . $conn->error);
    }

    $stmt->bind_param(
        'sidsii',
        $nombre,
        $capacidad,
        $precioBase,
        $rutaImagen,
        $estado,
        $id
    );

    if (!$stmt->execute()) {
        responder(false, 'Error al actualizar el ambiente: ' . $stmt->error);
    }

    if ($stmt->affected_rows < 0) {
        responder(false, 'No se pudo actualizar el ambiente.');
    }

    $stmt->close();

    responder(true, 'Ambiente actualizado correctamente.', [
        'id' => $id,
        'nombre' => $nombre,
        'capacidad' => $capacidad,
        'precio_base' => $precioBase,
        'ruta_imagen' => $rutaImagen,
        'estado' => $estado,
    ]);

} catch (Throwable $e) {
    responder(false, 'Error inesperado: ' . $e->getMessage());
}