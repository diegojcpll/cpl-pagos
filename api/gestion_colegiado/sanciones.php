<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| SANCION es una tabla nueva (ver extra_sql/adicional11_sanciones.sql):
| no existía ningún registro de sanciones disciplinarias en el esquema.
| Basada en el Título VI "Faltas y Sanciones" (Art. 86-94) del
| ESTATUTO-2024 del CPL.
|
| Mismo patrón que api/gestion_colegiado/centro_laboral.php -- PDO vía
| core/db.php, isLoggedIn() con 401 JSON, hasPermission() por acción
| (mapa $accionesPorPermiso) con 403 JSON.
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(
        ['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$action = trim((string) ($_REQUEST['action'] ?? ''));

$accionesPorPermiso = [
    'view' => ['listar_colegiados', 'listar_por_colegiado', 'obtener'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'change_status' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('sanciones', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Catálogos fijos (Art. 88 y 74 del Estatuto)
|--------------------------------------------------------------------------
|
| No se modelan como tablas de catálogo aparte porque el documento de
| arquitectura no las lista como ítems de menú propios (a diferencia de,
| p. ej., "Tipo de vínculo familiar") -- mismo criterio que 'decision' en
| miembros_vitalicios.php.
|
| Se excluyen del Art. 88 la "Renuncia" (d: la inicia el propio colegiado,
| no es una sanción impuesta) y la "Vacancia" (e: aplica a directivos por
| omisión de funciones, es otro concepto/tabla).
*/

const SANCION_TIPOS = [
    'Amonestación pública',
    'Amonestación privada',
    'Suspensión',
    'Separación del registro',
    'Expulsión',
];

const SANCION_ORGANOS = [
    'Tribunal de Honor Departamental',
    'Tribunal de Honor Nacional',
];

// Tipos que, por el Art. 94, inhabilitan al colegiado y ya tienen su
// equivalente exacto en el catálogo ESTADO_HABILITACION.
const SANCION_TIPOS_QUE_INHABILITAN = [
    'Suspensión' => 'SUS',
    'Expulsión' => 'EXP',
];

function idEstadoHabilitacionPorAbreviatura(PDO $pdo, string $abreviatura): ?int
{
    static $cache = [];

    if (array_key_exists($abreviatura, $cache)) {
        return $cache[$abreviatura];
    }

    $stmt = $pdo->prepare('SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura = ? LIMIT 1');
    $stmt->execute([$abreviatura]);
    $valor = $stmt->fetchColumn();

    return $cache[$abreviatura] = ($valor !== false ? (int) $valor : null);
}

/*
|--------------------------------------------------------------------------
| Recalcula ESTADO_HABILITACION del colegiado a partir de sus sanciones
| vigentes (Art. 94: "los miembros incurren en inhabilitación por haber
| sido sancionados").
|--------------------------------------------------------------------------
|
| Prioridad: Expulsión > Suspensión > Habilitado. Solo se consideran
| sanciones con sanc_estado = 1 (vigente). Si el colegiado no tiene
| ninguna sanción vigente que inhabilite, solo se restituye a
| "Habilitado" cuando su estado actual era justamente Suspendido o
| Expulsado -- si está en otro estado no relacionado a sanciones (p. ej.
| "Licencia"), no se toca para no pisar esa situación aparte.
*/

function recalcularHabilitacion(PDO $pdo, int $colId): void
{
    $idHab = idEstadoHabilitacionPorAbreviatura($pdo, 'HAB');
    $idSus = idEstadoHabilitacionPorAbreviatura($pdo, 'SUS');
    $idExp = idEstadoHabilitacionPorAbreviatura($pdo, 'EXP');

    $stmt = $pdo->prepare('SELECT sanc_tipo FROM SANCION WHERE col_id = ? AND sanc_estado = 1');
    $stmt->execute([$colId]);
    $tiposVigentes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmtActual = $pdo->prepare('SELECT esthab_id FROM COLEGIADO WHERE col_id = ?');
    $stmtActual->execute([$colId]);
    $esthabActualRaw = $stmtActual->fetchColumn();
    $esthabActual = $esthabActualRaw !== false ? (int) $esthabActualRaw : null;

    if ($idExp !== null && in_array('Expulsión', $tiposVigentes, true)) {
        $nuevoEsthab = $idExp;
    } elseif ($idSus !== null && in_array('Suspensión', $tiposVigentes, true)) {
        $nuevoEsthab = $idSus;
    } elseif ($idHab !== null && in_array($esthabActual, array_filter([$idSus, $idExp]), true)) {
        $nuevoEsthab = $idHab;
    } else {
        return;
    }

    if ($nuevoEsthab !== $esthabActual) {
        $pdo->prepare('UPDATE COLEGIADO SET esthab_id = ? WHERE col_id = ?')->execute([$nuevoEsthab, $colId]);
    }
}

function formatearFecha(?string $fecha): string
{
    if (empty($fecha)) {
        return '';
    }

    $timestamp = strtotime($fecha);

    return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
}

function fechaSqlValida(string $fecha): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $partes)) {
        return false;
    }

    return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar colegiados (con conteo de sanciones y su habilitación actual)
        |--------------------------------------------------------------------------
        */

        case 'listar_colegiados':
            $sql = '
                SELECT
                    c.col_id,
                    c.col_nro_registro_cpp,
                    p.per_ape_paterno,
                    p.per_ape_materno,
                    p.per_nombres,
                    eh.esthab_nombre,
                    COUNT(s.sanc_id) AS total_sanciones,
                    SUM(CASE WHEN s.sanc_estado = 1 THEN 1 ELSE 0 END) AS sanciones_vigentes
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
                LEFT JOIN SANCION s ON c.col_id = s.col_id
                GROUP BY c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, eh.esthab_nombre
                ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
            ';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $nombreCompleto = trim(
                    ($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? '')
                );

                if ($nombreCompleto === ',') {
                    $nombreCompleto = 'Colegiado #' . $f['col_id'];
                }

                $data[] = [
                    'col_id' => (int) $f['col_id'],
                    'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                    'nombre_colegiado' => $nombreCompleto,
                    'esthab_nombre' => trim((string) ($f['esthab_nombre'] ?? 'Sin estado')),
                    'total_sanciones' => (int) $f['total_sanciones'],
                    'sanciones_vigentes' => (int) $f['sanciones_vigentes'],
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: sanciones de un colegiado
        |--------------------------------------------------------------------------
        */

        case 'listar_por_colegiado':
            $colId = (int) ($_REQUEST['col_id'] ?? 0);

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador de colegiado no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmt = $pdo->prepare('
                SELECT sanc_id, col_id, sanc_tipo, sanc_motivo, sanc_organo, sanc_resolucion,
                       sanc_fecha_inicio, sanc_fecha_fin, sanc_estado
                FROM SANCION
                WHERE col_id = ?
                ORDER BY sanc_fecha_inicio DESC, sanc_id DESC
            ');
            $stmt->execute([$colId]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $data[] = [
                    'sanc_id' => (int) $f['sanc_id'],
                    'col_id' => (int) $f['col_id'],
                    'sanc_tipo' => (string) $f['sanc_tipo'],
                    'sanc_motivo' => (string) $f['sanc_motivo'],
                    'sanc_organo' => (string) $f['sanc_organo'],
                    'sanc_resolucion' => trim((string) ($f['sanc_resolucion'] ?? '')),
                    'sanc_fecha_inicio' => formatearFecha($f['sanc_fecha_inicio']) ?: '-',
                    'sanc_fecha_fin' => formatearFecha($f['sanc_fecha_fin']) ?: '-',
                    'sanc_estado' => (int) $f['sanc_estado'],
                    'estado_texto' => ((int) $f['sanc_estado'] === 1) ? 'Vigente' : 'Revocada',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Sanciones obtenidas.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: catálogos fijos para el formulario (tipos y órganos)
        |--------------------------------------------------------------------------
        */

        case 'catalogos':
            echo json_encode(
                ['ok' => true, 'data' => ['tipos' => SANCION_TIPOS, 'organos' => SANCION_ORGANOS]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: obtener una sanción puntual (para editar)
        |--------------------------------------------------------------------------
        */

        case 'obtener':
            $sancId = (int) ($_REQUEST['sanc_id'] ?? 0);

            if ($sancId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmt = $pdo->prepare('
                SELECT sanc_id, col_id, sanc_tipo, sanc_motivo, sanc_organo, sanc_resolucion,
                       sanc_fecha_inicio, sanc_fecha_fin, sanc_estado
                FROM SANCION WHERE sanc_id = ? LIMIT 1
            ');
            $stmt->execute([$sancId]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                http_response_code(404);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Registro no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $fechaInicioIso = '';
            if (!empty($fila['sanc_fecha_inicio'])) {
                $t = strtotime((string) $fila['sanc_fecha_inicio']);
                $fechaInicioIso = $t !== false ? date('Y-m-d', $t) : '';
            }

            $fechaFinIso = '';
            if (!empty($fila['sanc_fecha_fin'])) {
                $t = strtotime((string) $fila['sanc_fecha_fin']);
                $fechaFinIso = $t !== false ? date('Y-m-d', $t) : '';
            }

            echo json_encode(
                [
                    'ok' => true,
                    'data' => [
                        'sanc_id' => (int) $fila['sanc_id'],
                        'col_id' => (int) $fila['col_id'],
                        'sanc_tipo' => (string) $fila['sanc_tipo'],
                        'sanc_motivo' => (string) $fila['sanc_motivo'],
                        'sanc_organo' => (string) $fila['sanc_organo'],
                        'sanc_resolucion' => trim((string) ($fila['sanc_resolucion'] ?? '')),
                        'sanc_fecha_inicio' => $fechaInicioIso,
                        'sanc_fecha_fin' => $fechaFinIso,
                        'sanc_estado' => (int) $fila['sanc_estado'],
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: registrar una sanción
        |--------------------------------------------------------------------------
        */

        case 'crear':
        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $sancId = (int) ($input['sanc_id'] ?? 0);
            $colId = (int) ($input['col_id'] ?? 0);
            $tipo = trim((string) ($input['sanc_tipo'] ?? ''));
            $motivo = trim((string) ($input['sanc_motivo'] ?? ''));
            $motivo = preg_replace('/\s+/u', ' ', $motivo) ?? $motivo;
            $organo = trim((string) ($input['sanc_organo'] ?? ''));
            $resolucion = trim((string) ($input['sanc_resolucion'] ?? ''));
            $fechaInicio = trim((string) ($input['sanc_fecha_inicio'] ?? ''));
            $fechaFin = trim((string) ($input['sanc_fecha_fin'] ?? ''));

            if ($action === 'actualizar' && $sancId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Registro no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $errores = [];

            $stmtColegiado = $pdo->prepare('SELECT col_id FROM COLEGIADO WHERE col_id = ? LIMIT 1');
            $stmtColegiado->execute([$colId]);

            if ($colId <= 0 || !$stmtColegiado->fetch(PDO::FETCH_ASSOC)) {
                $errores['col_id'] = 'El colegiado seleccionado no es válido.';
            }

            if (!in_array($tipo, SANCION_TIPOS, true)) {
                $errores['sanc_tipo'] = 'Selecciona un tipo de sanción válido.';
            }

            if ($motivo === '') {
                $errores['sanc_motivo'] = 'Ingresa el motivo (falta cometida).';
            }

            if (!in_array($organo, SANCION_ORGANOS, true)) {
                $errores['sanc_organo'] = 'Selecciona el órgano que impone la sanción.';
            }

            if ($resolucion !== '' && mb_strlen($resolucion, 'UTF-8') > 100) {
                $errores['sanc_resolucion'] = 'La resolución admite como máximo 100 caracteres.';
            }

            if ($fechaInicio === '' || !fechaSqlValida($fechaInicio)) {
                $errores['sanc_fecha_inicio'] = 'Ingresa una fecha de inicio válida.';
            }

            // Art. 88.b: la Suspensión es temporal y exige un periodo; las
            // demás sanciones de esta lista son permanentes (o no aplica
            // el concepto de "hasta cuándo") -- se ignora cualquier
            // fecha_fin enviada para ellas en vez de rechazar la petición.
            if ($tipo === 'Suspensión') {
                if ($fechaFin === '' || !fechaSqlValida($fechaFin)) {
                    $errores['sanc_fecha_fin'] = 'La suspensión requiere una fecha de fin.';
                } elseif (empty($errores['sanc_fecha_inicio']) && $fechaFin <= $fechaInicio) {
                    $errores['sanc_fecha_fin'] = 'La fecha de fin debe ser posterior a la de inicio.';
                }
            } else {
                $fechaFin = '';
            }

            if (!empty($errores)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $resolucionSql = $resolucion !== '' ? $resolucion : null;
            $fechaFinSql = $fechaFin !== '' ? $fechaFin : null;

            $pdo->beginTransaction();

            try {
                if ($action === 'actualizar') {
                    $stmtExiste = $pdo->prepare('SELECT sanc_id, col_id FROM SANCION WHERE sanc_id = ? LIMIT 1');
                    $stmtExiste->execute([$sancId]);
                    $registroPrevio = $stmtExiste->fetch(PDO::FETCH_ASSOC);

                    if (!$registroPrevio) {
                        $pdo->rollBack();
                        http_response_code(404);
                        echo json_encode(['ok' => false, 'msg' => 'La sanción no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        break;
                    }

                    $stmt = $pdo->prepare('
                        UPDATE SANCION
                        SET col_id = ?, sanc_tipo = ?, sanc_motivo = ?, sanc_organo = ?,
                            sanc_resolucion = ?, sanc_fecha_inicio = ?, sanc_fecha_fin = ?
                        WHERE sanc_id = ?
                    ');
                    $stmt->execute([$colId, $tipo, $motivo, $organo, $resolucionSql, $fechaInicio, $fechaFinSql, $sancId]);

                    // Si se reasignó a otro colegiado, recalcular también
                    // la habilitación del colegiado anterior.
                    $colIdAnterior = (int) $registroPrevio['col_id'];

                    if ($colIdAnterior !== $colId) {
                        recalcularHabilitacion($pdo, $colIdAnterior);
                    }

                    $msg = 'Sanción actualizada correctamente.';
                } else {
                    $stmt = $pdo->prepare('
                        INSERT INTO SANCION (col_id, sanc_tipo, sanc_motivo, sanc_organo, sanc_resolucion, sanc_fecha_inicio, sanc_fecha_fin, sanc_estado)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                    ');
                    $stmt->execute([$colId, $tipo, $motivo, $organo, $resolucionSql, $fechaInicio, $fechaFinSql]);

                    $msg = 'Sanción registrada correctamente.';
                }

                recalcularHabilitacion($pdo, $colId);

                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: vigente <-> revocada
        |--------------------------------------------------------------------------
        */

        case 'cambiar_estado':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $sancId = (int) ($input['sanc_id'] ?? 0);

            $stmt = $pdo->prepare('SELECT sanc_id, col_id, sanc_estado FROM SANCION WHERE sanc_id = ? LIMIT 1');
            $stmt->execute([$sancId]);
            $registro = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$registro) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La sanción no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = ((int) $registro['sanc_estado'] === 1) ? 0 : 1;

            $pdo->beginTransaction();

            try {
                $pdo->prepare('UPDATE SANCION SET sanc_estado = ? WHERE sanc_id = ?')->execute([$nuevoEstado, $sancId]);
                recalcularHabilitacion($pdo, (int) $registro['col_id']);
                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $nuevoEstado === 1 ? 'Sanción marcada como vigente.' : 'Sanción revocada correctamente.',
                    'data' => ['sanc_id' => $sancId, 'sanc_estado' => $nuevoEstado],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar una sanción
        |--------------------------------------------------------------------------
        */

        case 'eliminar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $sancId = (int) ($input['sanc_id'] ?? 0);

            $stmt = $pdo->prepare('SELECT sanc_id, col_id FROM SANCION WHERE sanc_id = ? LIMIT 1');
            $stmt->execute([$sancId]);
            $registro = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$registro) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'Registro no encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $pdo->beginTransaction();

            try {
                // sanc_id no es referenciado por ninguna otra tabla
                // (verificado contra INFORMATION_SCHEMA) -- puede
                // eliminarse directamente.
                $pdo->prepare('DELETE FROM SANCION WHERE sanc_id = ?')->execute([$sancId]);
                recalcularHabilitacion($pdo, (int) $registro['col_id']);
                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Sanción eliminada correctamente.', 'data' => ['sanc_id' => $sancId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Sanciones: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Sanciones: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
