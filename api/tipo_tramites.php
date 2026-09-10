<?php

// api/tipo_tramites.php
// Acciones: listar | crear | actualizar | cambiar_estado | eliminar
//
// Mismo patrón mysqli que api/tramites.php (tablas hermanas: tipo_tramite
// alimenta a tramite). "Disponible para usuarios" y "Estado activo" eran
// dos casillas independientes en el formulario viejo, pero ningún flujo
// del portal (público ni colegiado) filtra por tit_activo -- confirmado
// por grep, las consultas de catálogo leen TODO tipo_tramite sin WHERE de
// estado. Se colapsan en un solo "Estado" (igual que categorias.php),
// escribiendo el mismo valor en tit_activo y tit_estado para no romper
// el esquema existente.

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/auth.php';

date_default_timezone_set('America/Lima');
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';

$accionesPorPermiso = [
    'view' => ['listar'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'disable' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('tipo_tramites', $permiso)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
        exit;
    }
}

function db(): mysqli
{
    return getConnection();
}

function leerEntrada(): array
{
    $json = json_decode(file_get_contents('php://input'), true);

    return is_array($json) ? $json : $_POST;
}

function formatearTipo(array $fila): array
{
    $estado = (int) ($fila['tit_estado'] ?? 0) === 1;

    return [
        'id' => (int) $fila['tit_id'],
        'grupo' => (string) ($fila['tit_grupo'] ?? ''),
        'nombre' => (string) ($fila['tit_nombre'] ?? ''),
        'monto' => number_format((float) ($fila['tit_monto'] ?? 0), 2, '.', ''),
        'estado' => $estado ? '1' : '0',
        'estado_texto' => $estado ? 'Activo' : 'Inactivo',
        'fecha_creacion' => $fila['tit_fecha_creacion'] ?? null,
    ];
}

try {
    $db = db();

    switch ($action) {
        // ── GET: listar ─────────────────────────────────────
        case 'listar':
            $resultado = $db->query("
                SELECT tit_id, tit_grupo, tit_nombre, tit_monto, tit_activo, tit_estado, tit_fecha_creacion
                FROM tipo_tramite
                ORDER BY tit_id DESC
            ");

            $filas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
            $data = array_map('formatearTipo', $filas);

            echo json_encode(['ok' => true, 'msg' => 'Tipos de trámite obtenidos correctamente.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        // ── POST: crear ──────────────────────────────────────
        case 'crear':
        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
                break;
            }

            $input = leerEntrada();

            $titId = (int) ($input['tit_id'] ?? 0);
            $grupo = trim((string) ($input['tit_grupo'] ?? ''));
            $nombre = trim((string) ($input['tit_nombre'] ?? ''));
            $nombre = preg_replace('/\s+/u', ' ', $nombre) ?? $nombre;
            $monto = (float) ($input['tit_monto'] ?? 0);

            $errors = [];

            if ($nombre === '') {
                $errors['tit_nombre'] = 'El nombre del trámite es obligatorio.';
            } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
                $errors['tit_nombre'] = 'El nombre admite como máximo 255 caracteres.';
            }

            if (mb_strlen($grupo, 'UTF-8') > 50) {
                $errors['tit_grupo'] = 'El grupo admite como máximo 50 caracteres.';
            }

            if ($monto < 0) {
                $errors['tit_monto'] = 'El monto no puede ser negativo.';
            }

            if ($action === 'actualizar' && $titId <= 0) {
                $errors['tit_id'] = 'No se recibió un identificador válido.';
            }

            if ($errors !== []) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errors], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($action === 'crear') {
                $stmt = $db->prepare('
                    INSERT INTO tipo_tramite (tit_grupo, tit_nombre, tit_monto, tit_activo, tit_estado)
                    VALUES (?, ?, ?, 1, 1)
                ');
                $stmt->bind_param('ssd', $grupo, $nombre, $monto);
                $stmt->execute();
                $stmt->close();

                $tipoId = (int) $db->insert_id;

                http_response_code(201);
                echo json_encode(['ok' => true, 'msg' => 'Tipo de trámite registrado correctamente.', 'data' => ['id' => $tipoId, 'grupo' => $grupo, 'nombre' => $nombre, 'monto' => number_format($monto, 2, '.', ''), 'estado' => '1', 'estado_texto' => 'Activo']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // actualizar
            $stmtExiste = $db->prepare('SELECT tit_id, tit_estado FROM tipo_tramite WHERE tit_id = ? LIMIT 1');
            $stmtExiste->bind_param('i', $titId);
            $stmtExiste->execute();
            $existente = $stmtExiste->get_result()->fetch_assoc();
            $stmtExiste->close();

            if (!$existente) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El tipo de trámite no fue encontrado.']);
                break;
            }

            $stmt = $db->prepare('
                UPDATE tipo_tramite
                SET tit_grupo = ?, tit_nombre = ?, tit_monto = ?
                WHERE tit_id = ?
            ');
            $stmt->bind_param('ssdi', $grupo, $nombre, $monto, $titId);
            $stmt->execute();
            $stmt->close();

            $estadoActual = (int) ($existente['tit_estado'] ?? 0) === 1;

            echo json_encode(['ok' => true, 'msg' => 'Tipo de trámite actualizado correctamente.', 'data' => ['id' => $titId, 'grupo' => $grupo, 'nombre' => $nombre, 'monto' => number_format($monto, 2, '.', ''), 'estado' => $estadoActual ? '1' : '0', 'estado_texto' => $estadoActual ? 'Activo' : 'Inactivo']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        // ── POST: cambiar_estado ─────────────────────────────
        case 'cambiar_estado':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
                break;
            }

            $input = leerEntrada();
            $titId = (int) ($input['tit_id'] ?? 0);

            if ($titId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El tipo de trámite seleccionado no es válido.']);
                break;
            }

            $stmt = $db->prepare('SELECT tit_id, tit_grupo, tit_nombre, tit_monto, tit_estado FROM tipo_tramite WHERE tit_id = ? LIMIT 1');
            $stmt->bind_param('i', $titId);
            $stmt->execute();
            $actual = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El tipo de trámite no fue encontrado.']);
                break;
            }

            $nuevoEstado = (int) ($actual['tit_estado'] ?? 0) === 1 ? 0 : 1;

            // tit_activo se mantiene sincronizado con tit_estado (ver nota
            // de cabecera): en este esquema no existe una distinción real
            // entre ambos.
            $stmtCambiar = $db->prepare('UPDATE tipo_tramite SET tit_estado = ?, tit_activo = ? WHERE tit_id = ?');
            $stmtCambiar->bind_param('iii', $nuevoEstado, $nuevoEstado, $titId);
            $stmtCambiar->execute();
            $stmtCambiar->close();

            $estaActivo = $nuevoEstado === 1;

            echo json_encode(['ok' => true, 'msg' => $estaActivo ? 'Tipo de trámite activado correctamente.' : 'Tipo de trámite desactivado correctamente.', 'data' => ['id' => $titId, 'grupo' => (string) ($actual['tit_grupo'] ?? ''), 'nombre' => (string) ($actual['tit_nombre'] ?? ''), 'monto' => number_format((float) ($actual['tit_monto'] ?? 0), 2, '.', ''), 'estado' => $estaActivo ? '1' : '0', 'estado_texto' => $estaActivo ? 'Activo' : 'Inactivo']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        // ── POST: eliminar ───────────────────────────────────
        case 'eliminar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
                break;
            }

            $input = leerEntrada();
            $titId = (int) ($input['tit_id'] ?? 0);

            if ($titId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El tipo de trámite seleccionado no es válido.']);
                break;
            }

            $stmt = $db->prepare('SELECT tit_id, tit_nombre FROM tipo_tramite WHERE tit_id = ? LIMIT 1');
            $stmt->bind_param('i', $titId);
            $stmt->execute();
            $actual = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El tipo de trámite no fue encontrado.']);
                break;
            }

            // Bloquear si ya hay trámites registrados con este tipo (misma
            // idea que categorias.php: no eliminar en cascada, se sugiere
            // desactivar en su lugar).
            $stmtRelaciones = $db->prepare('SELECT COUNT(*) AS total FROM tramite WHERE tra_tipo_tramite_id = ?');
            $stmtRelaciones->bind_param('i', $titId);
            $stmtRelaciones->execute();
            $cantidad = (int) ($stmtRelaciones->get_result()->fetch_assoc()['total'] ?? 0);
            $stmtRelaciones->close();

            if ($cantidad > 0) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'No se puede eliminar el tipo de trámite porque tiene ' . $cantidad . ($cantidad === 1 ? ' trámite registrado.' : ' trámites registrados.') . ' Puedes desactivarlo.', 'data' => ['id' => $titId, 'relaciones' => $cantidad]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtEliminar = $db->prepare('DELETE FROM tipo_tramite WHERE tit_id = ?');
            $stmtEliminar->bind_param('i', $titId);
            $stmtEliminar->execute();
            $filasAfectadas = $stmtEliminar->affected_rows;
            $stmtEliminar->close();

            if ($filasAfectadas !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación del tipo de trámite.');
            }

            echo json_encode(['ok' => true, 'msg' => 'Tipo de trámite eliminado correctamente.', 'data' => ['id' => $titId, 'nombre' => (string) ($actual['tit_nombre'] ?? '')]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.']);
    }
} catch (mysqli_sql_exception $error) {
    error_log('Error de base de datos en Tipo de trámites: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.']);
} catch (Throwable $error) {
    error_log('Error inesperado en Tipo de trámites: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.']);
}
