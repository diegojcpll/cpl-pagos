<?php

// api/tickets.php
// Acciones: listar | gestionar (aceptar/observar/rechazar/derivar) | eliminar

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/auth.php';

date_default_timezone_set('America/Lima');
header('Content-Type: application/json; charset=utf-8');

// requireLogin() redirige (Location: ...) a quien no tiene sesión — para un
// endpoint AJAX eso solo rompe el fetch() del cliente (recibe la página de
// login en HTML en vez de JSON). Mismo patrón ya usado en api/mesa_partes.php,
// api/comisiones.php y api/documentos.php.
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';

$accionesPorPermiso = [
    'view' => ['listar'],
    'delete' => ['eliminar'],
];
foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('gestion_tickets', $permiso)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
        exit;
    }
}

// 'gestionar' se valida aparte más abajo porque el permiso depende del
// valor de 'accion' dentro del cuerpo de la petición (aceptar/observar/
// rechazar/derivar), no de la acción de la API en sí.

function db(): mysqli
{
    return getConnection();
}

function nombreSolicitanteTicket(array $row): string
{
    if (!empty($row['per_razon_social'])) {
        return trim((string) $row['per_razon_social']);
    }

    $nombre = trim(
        (string) ($row['per_nombres'] ?? '') . ' ' .
        (string) ($row['per_ape_paterno'] ?? '') . ' ' .
        (string) ($row['per_ape_materno'] ?? '')
    );

    return $nombre !== '' ? $nombre : 'Usuario #' . (int) ($row['usu_id'] ?? 0);
}

try {
    $db = db();

    switch ($action) {

        // ── GET: listar ─────────────────────────────────────
        case 'listar':
            $resultado = $db->query("
                SELECT
                    t.tic_id, t.usu_id, t.tic_codigo, t.tic_categoria, t.tic_asunto,
                    t.tic_descripcion, t.tic_archivo, t.tic_estado, t.observacion,
                    t.area_destino, t.tic_fecha,
                    p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_razon_social
                FROM ticket_soporte t
                LEFT JOIN usuario u ON u.usu_id = t.usu_id
                LEFT JOIN persona p ON p.per_id = u.per_id
                ORDER BY t.tic_id DESC
            ");
            // tic_categoria ya guarda el NOMBRE de la categoría, no su id
            // (portal-colegiado/soporte/ambiente.php envía <option value="cat_tic_nombre">,
            // no cat_tic_id) — el código original hacía un JOIN comparando
            // cat_tic_id contra ese texto, que nunca coincidía y por eso
            // TODO ticket mostraba "Sin categoría" sin importar la que el
            // usuario eligiera. Se usa t.tic_categoria directamente.

            $filas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

            $total = count($filas);
            $stats = ['Pendiente' => 0, 'Aceptado' => 0, 'Observado' => 0, 'Derivado' => 0, 'Rechazado' => 0];

            $data = array_map(function (array $item) use (&$stats): array {
                $estado = (string) ($item['tic_estado'] ?? 'Pendiente');
                if (isset($stats[$estado])) {
                    $stats[$estado]++;
                }

                return [
                    'id' => (int) $item['tic_id'],
                    'codigo' => $item['tic_codigo'] ?? '',
                    'solicitante' => nombreSolicitanteTicket($item),
                    'categoria' => $item['tic_categoria'] ?: 'Sin categoría',
                    'asunto' => $item['tic_asunto'] ?? '',
                    'descripcion' => $item['tic_descripcion'] ?? '',
                    'archivo' => $item['tic_archivo'] ?? '',
                    'estado' => $estado,
                    'observacion' => $item['observacion'] ?? '',
                    'area_destino' => $item['area_destino'] ?? '',
                    'fecha' => $item['tic_fecha'] ?? '',
                ];
            }, $filas);

            echo json_encode([
                'ok' => true,
                'data' => $data,
                'stats' => [
                    'total' => $total,
                    'pendientes' => $stats['Pendiente'],
                    'aceptados' => $stats['Aceptado'],
                    'observados' => $stats['Observado'],
                    'derivados' => $stats['Derivado'],
                    'rechazados' => $stats['Rechazado'],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        // ── POST: gestionar (aceptar/observar/rechazar/derivar) ──
        case 'gestionar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

            $accion = (string) ($input['accion'] ?? '');
            $id = (int) ($input['tic_id'] ?? 0);
            $observacion = trim((string) ($input['observacion'] ?? ''));
            $areaDestino = trim((string) ($input['area_destino'] ?? ''));

            $permisoPorAccion = [
                'aceptar' => 'accept',
                'observar' => 'observe',
                'rechazar' => 'reject',
                'derivar' => 'derive',
            ];

            if (!isset($permisoPorAccion[$accion])) {
                echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.']);
                break;
            }

            if (!hasPermission('gestion_tickets', $permisoPorAccion[$accion])) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
                break;
            }

            if (!$id) {
                echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
                break;
            }

            $existe = $db->prepare("SELECT tic_id FROM ticket_soporte WHERE tic_id = ?");
            $existe->bind_param('i', $id);
            $existe->execute();
            if (!$existe->get_result()->fetch_assoc()) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El ticket no fue encontrado.']);
                break;
            }

            $estadosPorAccion = [
                'aceptar' => ['estado' => 'Aceptado', 'obsPorDefecto' => 'Ticket aceptado.'],
                'observar' => ['estado' => 'Observado', 'obsPorDefecto' => 'Ticket observado.'],
                'rechazar' => ['estado' => 'Rechazado', 'obsPorDefecto' => 'Ticket rechazado.'],
                'derivar' => ['estado' => 'Derivado', 'obsPorDefecto' => null],
            ];

            $nuevoEstado = $estadosPorAccion[$accion]['estado'];

            if ($accion === 'derivar') {
                if ($areaDestino === '') {
                    echo json_encode(['ok' => false, 'msg' => 'Selecciona un área destino.']);
                    break;
                }
                $obs = $observacion !== '' ? $observacion : 'Ticket derivado al área de ' . $areaDestino . '.';
            } else {
                $obs = $observacion !== '' ? $observacion : $estadosPorAccion[$accion]['obsPorDefecto'];
            }

            $stmt = $db->prepare("UPDATE ticket_soporte SET tic_estado = ?, observacion = ?, area_destino = ? WHERE tic_id = ?");
            $stmt->bind_param('sssi', $nuevoEstado, $obs, $areaDestino, $id);
            $stmt->execute();

            echo json_encode(['ok' => true, 'estado' => $nuevoEstado, 'msg' => 'Ticket actualizado correctamente.']);
            break;

        // ── POST: eliminar ───────────────────────────────────
        case 'eliminar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id = (int) ($input['tic_id'] ?? 0);

            if (!$id) {
                echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
                break;
            }

            $stmtSel = $db->prepare("SELECT tic_archivo FROM ticket_soporte WHERE tic_id = ?");
            $stmtSel->bind_param('i', $id);
            $stmtSel->execute();
            $filaSel = $stmtSel->get_result()->fetch_assoc();

            if (!$filaSel) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El ticket no fue encontrado.']);
                break;
            }

            $stmtDel = $db->prepare("DELETE FROM ticket_soporte WHERE tic_id = ?");
            $stmtDel->bind_param('i', $id);
            $stmtDel->execute();

            if ($stmtDel->affected_rows !== 1) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'El ticket ya no existe; puede que haya sido eliminado por otra persona.']);
                break;
            }

            // No hay ningún flujo activo que suba archivos a ticket_soporte
            // hoy (tic_archivo nunca se llena desde portal-colegiado/soporte),
            // pero se deja el borrado defensivo por si el campo llega a usarse
            // más adelante — mismo patrón de contención por realpath() que
            // resolverRutaPdfSegura() en api/mesa_partes.php.
            $archivo = trim((string) ($filaSel['tic_archivo'] ?? ''));
            if ($archivo !== '' && !preg_match('/^https?:\/\//i', $archivo)) {
                $projectRoot = dirname(__DIR__);
                $carpetaPermitida = realpath($projectRoot . '/assets/uploads');
                $rutaCompleta = realpath($projectRoot . '/' . ltrim($archivo, '/'));

                if (
                    $carpetaPermitida !== false
                    && $rutaCompleta !== false
                    && strncmp($rutaCompleta, $carpetaPermitida, strlen($carpetaPermitida)) === 0
                    && is_file($rutaCompleta)
                ) {
                    @unlink($rutaCompleta);
                }
            }

            echo json_encode(['ok' => true, 'msg' => 'Ticket eliminado correctamente.']);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    error_log('api/tickets.php: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud.']);
}
