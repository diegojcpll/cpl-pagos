<?php

// api/ambiente.php
// Acciones: listar
//
// El CRUD (guardar/actualizar/cambiar_estado/eliminar) sigue viviendo en
// portal-admin/actions/ambiente/*.php -- ya funciona y no se toca. Este
// endpoint solo agrega el "listar" en JSON que necesita la tabla para
// pintarse por AJAX (con paginación real) igual que categorias.php.

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

// requireLogin() redirige (Location: ...) a quien no tiene sesión -- para un
// endpoint AJAX eso solo rompe el fetch() del cliente (recibe la página de
// login en HTML en vez de JSON). Mismo patrón ya usado en api/tickets.php,
// api/mesa_partes.php y api/comisiones.php.
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';

if ($action === 'listar' && !hasPermission('ambientes', 'view')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
    exit;
}

// Misma resolución de ruta de imagen que usaba ambiente.php al pintar las
// filas en el servidor -- se traslada aquí porque ahora es esta API la que
// entrega los datos que el JS convierte en filas.
function ambienteImagenUrl(string $basePath, ?string $ruta): string
{
    $ruta = trim((string) $ruta);

    if ($ruta === '') {
        $ruta = '/assets/img/public/servicios/default.jpg';
    }

    if (preg_match('/^https?:\/\//i', $ruta)) {
        return $ruta;
    }

    if (str_starts_with($ruta, $basePath)) {
        return $ruta;
    }

    if (str_starts_with($ruta, '/')) {
        return rtrim($basePath, '/') . $ruta;
    }

    return rtrim($basePath, '/') . '/' . ltrim($ruta, '/');
}

try {
    $conexion = getConnection();

    switch ($action) {

        // ── GET: listar ─────────────────────────────────────
        case 'listar':
            $resultado = $conexion->query(
                'SELECT id, nombre, capacidad, precio_base, ruta_imagen, estado
                 FROM ambiente
                 ORDER BY id DESC'
            );

            $ambientes = [];

            if ($resultado) {
                while ($fila = $resultado->fetch_assoc()) {
                    $estado = (int) ($fila['estado'] ?? 1);

                    $ambientes[] = [
                        'id' => (int) $fila['id'],
                        'nombre' => $fila['nombre'] ?? '',
                        'capacidad' => (int) ($fila['capacidad'] ?? 0),
                        'precio_base' => (float) ($fila['precio_base'] ?? 0),
                        'ruta_imagen' => $fila['ruta_imagen'] ?? '',
                        'imagen_url' => ambienteImagenUrl($basePath, $fila['ruta_imagen'] ?? ''),
                        'estado' => $estado,
                        'estado_texto' => $estado === 1 ? 'Activo' : 'Mantenimiento',
                    ];
                }
            }

            echo json_encode(
                ['ok' => true, 'data' => $ambientes],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.']);
            break;
    }
} catch (\Throwable $e) {
    error_log('api/ambiente.php: ' . $e->getMessage());

    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error interno del servidor.']);
}
