<?php

// api/mesa_partes.php
// Acciones: listar | gestionar (aceptar/observar/rechazar/derivar) | eliminar

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/auth.php';

date_default_timezone_set('America/Lima');
header('Content-Type: application/json; charset=utf-8');

// requireLogin() redirige (Location: ...) a quien no tiene sesión — para un
// endpoint AJAX eso solo rompe el fetch() del cliente con un JSON inválido
// (recibe la página de login en HTML). Se usa isLoggedIn() en su lugar para
// devolver un 401 limpio, mismo patrón ya usado en api/comisiones.php y
// api/documentos.php.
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
    if (in_array($action, $acciones, true) && !hasPermission('mesa_partes', $permiso)) {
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

function sumarDiasHabiles(string $fecha, int $dias = 10): string
{
    $date = new DateTime($fecha);
    $sumados = 0;

    while ($sumados < $dias) {
        $date->modify('+1 day');
        if ((int) $date->format('N') <= 5) {
            $sumados++;
        }
    }

    return $date->format('Y-m-d');
}

function obtenerSolicitante(array $row): string
{
    if (!empty($row['per_razon_social'])) {
        return trim((string) $row['per_razon_social']);
    }

    return trim(
        (string) ($row['per_ape_paterno'] ?? '') . ' ' .
        (string) ($row['per_ape_materno'] ?? '') . ' ' .
        (string) ($row['per_nombres'] ?? '')
    );
}

function formatearTipoPersona(?string $tipo): string
{
    $tipo = trim((string) $tipo);
    if ($tipo === '') {
        return '';
    }

    $tipoLower = mb_strtolower($tipo, 'UTF-8');

    return match ($tipoLower) {
        'natural' => 'Natural',
        'juridica', 'jurídica' => 'Juridica',
        default => mb_convert_case($tipoLower, MB_CASE_TITLE, 'UTF-8'),
    };
}

/**
 * Convierte la ruta guardada en rutas_pdf a la ruta física real en disco,
 * verificando que quede DENTRO de la carpeta de subidas esperada — evita
 * que un valor con "../" (por ejemplo si llegó manipulado) borre o lea
 * archivos fuera de esa carpeta.
 */
function resolverRutaPdfSegura(string $ruta, string $projectRoot): ?string
{
    $ruta = trim($ruta);
    if ($ruta === '' || preg_match('/^https?:\/\//i', $ruta)) {
        return null;
    }

    $carpetaPermitida = realpath($projectRoot . '/portal-public/mesa_partes_pdf');
    if ($carpetaPermitida === false) {
        return null;
    }

    $rutaCompleta = realpath($projectRoot . '/' . ltrim($ruta, '/'));
    if ($rutaCompleta === false) {
        return null;
    }

    if (strncmp($rutaCompleta, $carpetaPermitida, strlen($carpetaPermitida)) !== 0) {
        return null;
    }

    return $rutaCompleta;
}

function normalizarRutasPdf(?string $rutas, string $basePath): array
{
    $rutas = trim((string) $rutas);
    if ($rutas === '') {
        return [];
    }

    $json = json_decode($rutas, true);
    $partes = json_last_error() === JSON_ERROR_NONE && is_array($json)
        ? $json
        : explode(',', $rutas);

    $pdfs = [];
    foreach ($partes as $ruta) {
        $ruta = trim((string) $ruta);
        if ($ruta === '') {
            continue;
        }

        $esUrlCompleta = preg_match('/^https?:\/\//i', $ruta);
        $url = $esUrlCompleta ? $ruta : rtrim($basePath, '/') . '/' . ltrim($ruta, '/');

        $pdfs[] = [
            'ruta' => $ruta,
            'url' => $url,
            'nombre' => basename($ruta),
        ];
    }

    return $pdfs;
}

try {
    $db = db();

    switch ($action) {

        // ── GET: listar ─────────────────────────────────────
        case 'listar':
            // Backfill de fecha_limite para registros antiguos sin ese campo.
            $pendientesFecha = $db->query("
                SELECT mesa_parte_id, fecha_registro
                FROM MESA_PARTES
                WHERE fecha_limite IS NULL
            ");

            if ($pendientesFecha) {
                $stmtFecha = $db->prepare("UPDATE MESA_PARTES SET fecha_limite = ? WHERE mesa_parte_id = ?");

                while ($row = $pendientesFecha->fetch_assoc()) {
                    $fechaBase = $row['fecha_registro'] ?: date('Y-m-d H:i:s');
                    $fechaLimite = sumarDiasHabiles((string) $fechaBase, 10);
                    $mesaParteId = (int) $row['mesa_parte_id'];
                    $stmtFecha->bind_param('si', $fechaLimite, $mesaParteId);
                    $stmtFecha->execute();
                }
            }

            // Cierre automático por vencimiento de plazo.
            $db->query("
                UPDATE MESA_PARTES
                SET estado = 'Cerrado',
                    observacion = 'Solicitud cerrada automáticamente por superar los 10 días hábiles establecidos.'
                WHERE estado IN ('Registrado', 'Observado', 'Derivado')
                  AND fecha_limite < CURDATE()
            ");

            $resultado = $db->query("
                SELECT
                    mp.mesa_parte_id, mp.per_tipo_persona, mp.tipo_dociden_abreviatura,
                    mp.per_nro_dociden, mp.per_ape_paterno, mp.per_ape_materno,
                    mp.per_nombres, mp.per_razon_social, mp.per_direccion,
                    mp.per_telefono, mp.per_email, mp.asunto, mp.mensaje,
                    mp.rutas_pdf, mp.fecha_registro, mp.fecha_limite,
                    mp.estado, mp.observacion
                FROM MESA_PARTES mp
                ORDER BY mp.mesa_parte_id DESC
            ");

            $filas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

            $total = count($filas);
            $naturales = 0;
            $juridicas = 0;

            $data = array_map(function (array $item) use ($basePath, &$naturales, &$juridicas): array {
                $tipoPersona = mb_strtolower((string) ($item['per_tipo_persona'] ?? ''), 'UTF-8');
                if ($tipoPersona === 'natural') {
                    $naturales++;
                } elseif (in_array($tipoPersona, ['juridica', 'jurídica'], true)) {
                    $juridicas++;
                }

                return [
                    'id' => (int) $item['mesa_parte_id'],
                    'tipo_persona' => formatearTipoPersona($item['per_tipo_persona'] ?? ''),
                    'tipo_documento' => $item['tipo_dociden_abreviatura'] ?? '',
                    'numero_documento' => $item['per_nro_dociden'] ?? '',
                    'solicitante' => obtenerSolicitante($item),
                    'telefono' => $item['per_telefono'] ?? '',
                    'correo' => $item['per_email'] ?? '',
                    'direccion' => $item['per_direccion'] ?? '',
                    'asunto' => $item['asunto'] ?? '',
                    'mensaje' => $item['mensaje'] ?? '',
                    'estado' => $item['estado'] ?? 'Registrado',
                    'fecha_registro' => $item['fecha_registro'] ?? '',
                    'fecha_limite' => $item['fecha_limite'] ?? '',
                    'observacion' => $item['observacion'] ?? '',
                    'pdfs' => normalizarRutasPdf($item['rutas_pdf'] ?? '', $basePath),
                ];
            }, $filas);

            echo json_encode([
                'ok' => true,
                'data' => $data,
                'stats' => ['total' => $total, 'naturales' => $naturales, 'juridicas' => $juridicas],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        // ── POST: gestionar (aceptar/observar/rechazar/derivar) ──
        case 'gestionar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

            $accion = (string) ($input['accion'] ?? '');
            $id = (int) ($input['mesa_parte_id'] ?? 0);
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

            if (!hasPermission('mesa_partes', $permisoPorAccion[$accion])) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
                break;
            }

            if (!$id) {
                echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
                break;
            }

            $existe = $db->prepare("SELECT mesa_parte_id FROM MESA_PARTES WHERE mesa_parte_id = ?");
            $existe->bind_param('i', $id);
            $existe->execute();
            if (!$existe->get_result()->fetch_assoc()) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La solicitud no fue encontrada.']);
                break;
            }

            $estadosPorAccion = [
                'aceptar' => ['estado' => 'Aceptado', 'obsPorDefecto' => 'Solicitud aceptada.'],
                'observar' => ['estado' => 'Observado', 'obsPorDefecto' => 'Solicitud observada.'],
                'rechazar' => ['estado' => 'Rechazado', 'obsPorDefecto' => 'Solicitud rechazada.'],
                'derivar' => ['estado' => 'Derivado', 'obsPorDefecto' => null],
            ];

            $nuevoEstado = $estadosPorAccion[$accion]['estado'];

            if ($accion === 'derivar') {
                if ($areaDestino === '') {
                    $areaDestino = 'Área no especificada';
                }
                $obs = $observacion !== '' ? $observacion : 'Solicitud derivada al área de ' . $areaDestino . '.';
            } else {
                $obs = $observacion !== '' ? $observacion : $estadosPorAccion[$accion]['obsPorDefecto'];
            }

            $stmt = $db->prepare("UPDATE MESA_PARTES SET estado = ?, observacion = ? WHERE mesa_parte_id = ?");
            $stmt->bind_param('ssi', $nuevoEstado, $obs, $id);
            $stmt->execute();

            echo json_encode(['ok' => true, 'estado' => $nuevoEstado, 'msg' => 'Solicitud actualizada correctamente.']);
            break;

        // ── POST: eliminar ───────────────────────────────────
        case 'eliminar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id = (int) ($input['mesa_parte_id'] ?? 0);

            if (!$id) {
                echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
                break;
            }

            $stmtSel = $db->prepare("SELECT rutas_pdf FROM MESA_PARTES WHERE mesa_parte_id = ?");
            $stmtSel->bind_param('i', $id);
            $stmtSel->execute();
            $filaSel = $stmtSel->get_result()->fetch_assoc();

            if (!$filaSel) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La solicitud no fue encontrada.']);
                break;
            }

            $stmtDel = $db->prepare("DELETE FROM MESA_PARTES WHERE mesa_parte_id = ?");
            $stmtDel->bind_param('i', $id);
            $stmtDel->execute();

            if ($stmtDel->affected_rows !== 1) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'La solicitud ya no existe; puede que haya sido eliminada por otra persona.']);
                break;
            }

            // Eliminar los PDF adjuntos del disco (solo dentro de la carpeta
            // de subidas esperada — ver resolverRutaPdfSegura()).
            $rutas = trim((string) ($filaSel['rutas_pdf'] ?? ''));
            if ($rutas !== '') {
                $projectRoot = dirname(__DIR__);
                $json = json_decode($rutas, true);
                $archivos = json_last_error() === JSON_ERROR_NONE && is_array($json)
                    ? $json
                    : array_map('trim', explode(',', $rutas));

                foreach ($archivos as $archivo) {
                    $rutaSegura = resolverRutaPdfSegura((string) $archivo, $projectRoot);
                    if ($rutaSegura !== null && is_file($rutaSegura)) {
                        @unlink($rutaSegura);
                    }
                }
            }

            echo json_encode(['ok' => true, 'msg' => 'Solicitud eliminada correctamente.']);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    error_log('api/mesa_partes.php: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud.']);
}
