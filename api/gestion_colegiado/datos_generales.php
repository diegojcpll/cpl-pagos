<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Datos generales de colegiado
|--------------------------------------------------------------------------
|
| Antes esta URL manejaba "Datos generales DEL COLEGIO" (cdl_datos_generales:
| razón social/email/teléfono). Se reemplaza por "Datos generales DEL
| COLEGIADO" -- el registro real de un colegiado (COLEGIADO, con sus
| joins a PERSONA/CATEGORIA/ESTADO_HABILITACION/GRADO_ACADEMICO/
| SITUACION_LABORAL/ASEGURADORA). Mismo patrón que
| api/gestion_colegiado/categorias.php (la referencia de arquitectura de
| este módulo): PDO directo en un switch por acción, sin capas -- eso se
| reserva para el piloto de Pagos.
|
| No hay una acción "cambiar_estado": la habilitación del colegiado no es
| un simple activo/inactivo, es un catálogo de 5 estados
| (esthab_id: Habilitado/Inhabilitado/Licencia/Suspendido/Expulsado), así
| que se edita como cualquier otro campo del formulario.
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

/*
|--------------------------------------------------------------------------
| Tablas que referencian COLEGIADO.col_id -- se revisan antes de eliminar
| (ver INFORMATION_SCHEMA.KEY_COLUMN_USAGE, todas tienen FK real a col_id).
| Cada etiqueta trae su plural explícito -- un "+s" ciego rompe frases con
| más de una palabra (ej. "familiar registrado" -> "familiar registrados"
| en vez de "familiares registrados"; mismo bug ya visto y corregido antes
| en PersonaService/GestionPagosColegiadoService::eliminar()).
|--------------------------------------------------------------------------
*/
const TABLAS_RELACIONADAS_COLEGIADO = [
    'asistencia_asamblea' => ['asistencia a asamblea', 'asistencias a asamblea'],
    'consejo_directivo' => ['cargo en el consejo directivo', 'cargos en el consejo directivo'],
    'familiar' => ['familiar registrado', 'familiares registrados'],
    'formacion_profesional' => ['formación profesional', 'formaciones profesionales'],
    'galeria_decano' => ['registro en la galería de decanos', 'registros en la galería de decanos'],
    'informacion_laboral' => ['información laboral', 'informaciones laborales'],
    'publicacion_campo_valor' => ['publicación asociada', 'publicaciones asociadas'],
    'requisito_colegiado' => ['requisito de expediente', 'requisitos de expediente'],
    'sancion' => ['sanción', 'sanciones'],
    'tramite_colegiatura' => ['trámite de colegiatura', 'trámites de colegiatura'],
];

/** @return array<string,mixed> */
function leerInputColegiado(): array
{
    $inputJson = json_decode(file_get_contents('php://input'), true);

    return is_array($inputJson) ? $inputJson : $_POST;
}

function requierePostColegiado(): bool
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        return true;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return false;
}

/** "Apellido Paterno Apellido Materno, Nombres" -- o la razón social si la persona es jurídica. */
function nombreCompletoColegiado(array $fila): string
{
    $razonSocial = trim((string) ($fila['per_razon_social'] ?? ''));

    if ($razonSocial !== '') {
        return $razonSocial;
    }

    $apellidos = trim(trim((string) ($fila['per_ape_paterno'] ?? '')) . ' ' . trim((string) ($fila['per_ape_materno'] ?? '')));
    $nombres = trim((string) ($fila['per_nombres'] ?? ''));

    return trim($apellidos . ', ' . $nombres, ', ');
}

/** "Y-m-d" para <input type="date">, o cadena vacía si no hay fecha. */
function fechaParaInput(mixed $valor): string
{
    if (empty($valor)) {
        return '';
    }

    $timestamp = strtotime((string) $valor);

    return $timestamp !== false ? date('Y-m-d', $timestamp) : '';
}

/** @param array<string,mixed> $fila */
function colegiadoAArray(array $fila): array
{
    return [
        'col_id' => (int) $fila['col_id'],
        'per_id' => (int) $fila['per_id'],
        'col_nro_registro_cpp' => trim((string) ($fila['col_nro_registro_cpp'] ?? '')),
        'tipo_documento' => trim((string) ($fila['tipo_dociden_abreviatura'] ?? '')),
        'nro_documento' => trim((string) ($fila['per_nro_dociden'] ?? '')),
        'nombre_completo' => nombreCompletoColegiado($fila) ?: ('Persona #' . (int) $fila['per_id']),
        'cat_id' => $fila['cat_id'] !== null ? (int) $fila['cat_id'] : null,
        'categoria' => trim((string) ($fila['cat_nombre'] ?? '')),
        'ga_id' => $fila['ga_id'] !== null ? (int) $fila['ga_id'] : null,
        'grado_academico' => trim((string) ($fila['ga_nombre'] ?? '')),
        'sl_id' => $fila['sl_id'] !== null ? (int) $fila['sl_id'] : null,
        'situacion_laboral' => trim((string) ($fila['sl_nombre'] ?? '')),
        'esthab_id' => $fila['esthab_id'] !== null ? (int) $fila['esthab_id'] : null,
        'esthab_nombre' => trim((string) ($fila['esthab_nombre'] ?? '')),
        'col_estciv' => trim((string) ($fila['col_estciv'] ?? '')),
        'col_nro_hijos_depend' => (int) ($fila['col_nro_hijos_depend'] ?? 0),
        'aseg_id' => $fila['aseg_id'] !== null ? (int) $fila['aseg_id'] : null,
        'aseguradora' => trim((string) ($fila['aseg_nombre'] ?? '')),
        'col_seguro' => trim((string) ($fila['col_seguro'] ?? '')),
        'col_tipo_cobertura' => trim((string) ($fila['col_tipo_cobertura'] ?? '')),
        'col_fecha_registro' => fechaParaInput($fila['col_fecha_registro'] ?? null),
        'col_fecha_vencimiento_habilidad' => fechaParaInput($fila['col_fecha_vencimiento_habilidad'] ?? null),
    ];
}

const SELECT_COLEGIADO = '
    c.col_id, c.per_id, c.col_nro_registro_cpp, c.col_estciv, c.col_nro_hijos_depend,
    c.col_seguro, c.aseg_id, c.col_tipo_cobertura, c.cat_id, c.esthab_id,
    c.col_fecha_vencimiento_habilidad, c.col_fecha_registro, c.ga_id, c.sl_id,
    p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
    td.tipo_dociden_abreviatura,
    cat.cat_nombre, eh.esthab_nombre, ga.ga_nombre, sl.sl_nombre, aseg.aseg_nombre
';

const FROM_COLEGIADO = '
    FROM COLEGIADO c
    LEFT JOIN PERSONA p ON p.per_id = c.per_id
    LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
    LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
    LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
    LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = c.ga_id
    LEFT JOIN SITUACION_LABORAL sl ON sl.sl_id = c.sl_id
    LEFT JOIN ASEGURADORA aseg ON aseg.aseg_id = c.aseg_id
';

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar colegiados
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = 'SELECT ' . SELECT_COLEGIADO . ' ' . FROM_COLEGIADO
                . ' ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            $data = array_map('colegiadoAArray', $filas);

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiados obtenidos correctamente.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: catálogos para el formulario (categoría, habilitación, grado
        | académico, situación laboral, aseguradora y personas disponibles)
        |--------------------------------------------------------------------------
        */

        case 'catalogos':
            $categorias = $pdo->query('SELECT cat_id, cat_nombre FROM CATEGORIA WHERE cat_estado = 1 ORDER BY cat_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);
            $estadosHabilitacion = $pdo->query('SELECT esthab_id, esthab_nombre FROM ESTADO_HABILITACION ORDER BY esthab_id ASC')->fetchAll(PDO::FETCH_ASSOC);
            $gradosAcademicos = $pdo->query('SELECT ga_id, ga_nombre FROM GRADO_ACADEMICO WHERE ga_estado = 1 ORDER BY ga_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);
            $situacionesLaborales = $pdo->query('SELECT sl_id, sl_nombre FROM SITUACION_LABORAL WHERE sl_estado = 1 ORDER BY sl_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);
            $aseguradoras = $pdo->query('SELECT aseg_id, aseg_nombre FROM ASEGURADORA WHERE aseg_estado = 1 ORDER BY aseg_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);

            // Solo personas que todavía NO son colegiado -- evita crear 2
            // registros COLEGIADO para la misma persona. Al editar, la
            // persona ya asignada no se puede cambiar (ver 'actualizar').
            $personas = $pdo->query("
                SELECT p.per_id, p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
                       td.tipo_dociden_abreviatura
                FROM PERSONA p
                LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
                WHERE NOT EXISTS (SELECT 1 FROM COLEGIADO c WHERE c.per_id = p.per_id)
                ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $personasFormateadas = array_map(static function (array $p): array {
                $doc = trim((string) ($p['tipo_dociden_abreviatura'] ?? '')) . ' ' . trim((string) ($p['per_nro_dociden'] ?? ''));

                return [
                    'per_id' => (int) $p['per_id'],
                    'label' => trim($doc) . ' — ' . (nombreCompletoColegiado($p) ?: ('Persona #' . (int) $p['per_id'])),
                ];
            }, $personas);

            echo json_encode(
                [
                    'ok' => true,
                    'data' => [
                        'categorias' => $categorias,
                        'estados_habilitacion' => $estadosHabilitacion,
                        'grados_academicos' => $gradosAcademicos,
                        'situaciones_laborales' => $situacionesLaborales,
                        'aseguradoras' => $aseguradoras,
                        'personas' => $personasFormateadas,
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear colegiado
        |--------------------------------------------------------------------------
        */

        case 'crear':
            if (!requierePostColegiado()) {
                break;
            }

            $input = leerInputColegiado();

            $perId = (int) ($input['per_id'] ?? 0);
            $numRegistro = preg_replace('/\s+/u', ' ', trim((string) ($input['col_nro_registro_cpp'] ?? ''))) ?? '';
            $catId = (int) ($input['cat_id'] ?? 0);
            $esthabId = (int) ($input['esthab_id'] ?? 0);
            $gaId = (int) ($input['ga_id'] ?? 0);
            $slId = (int) ($input['sl_id'] ?? 0);
            $asegId = (int) ($input['aseg_id'] ?? 0);
            $estciv = trim((string) ($input['col_estciv'] ?? ''));
            $nroHijos = (int) ($input['col_nro_hijos_depend'] ?? 0);
            $seguro = trim((string) ($input['col_seguro'] ?? ''));
            $tipoCobertura = trim((string) ($input['col_tipo_cobertura'] ?? ''));
            $fechaRegistro = trim((string) ($input['col_fecha_registro'] ?? ''));
            $fechaVencimiento = trim((string) ($input['col_fecha_vencimiento_habilidad'] ?? ''));

            $errores = validarColegiado($pdo, $perId, $numRegistro, $catId, $esthabId, $gaId, $slId, $asegId, $estciv, $nroHijos, null);

            if ($errores !== []) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmt = $pdo->prepare('
                INSERT INTO COLEGIADO (
                    per_id, col_nro_registro_cpp, col_estciv, col_nro_hijos_depend,
                    col_seguro, aseg_id, col_tipo_cobertura, cat_id, esthab_id,
                    col_fecha_vencimiento_habilidad, col_fecha_registro, ga_id, sl_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $perId, $numRegistro, $estciv !== '' ? $estciv : null, $nroHijos,
                $seguro !== '' ? $seguro : null, $asegId > 0 ? $asegId : null, $tipoCobertura !== '' ? $tipoCobertura : null,
                $catId, $esthabId,
                $fechaVencimiento !== '' ? $fechaVencimiento : null, $fechaRegistro !== '' ? $fechaRegistro : null,
                $gaId > 0 ? $gaId : null, $slId > 0 ? $slId : null,
            ]);

            $colId = (int) $pdo->lastInsertId();
            $fila = obtenerColegiadoPorId($pdo, $colId);

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiado registrado correctamente.', 'data' => $fila !== null ? colegiadoAArray($fila) : []],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar colegiado (per_id no se puede reasignar)
        |--------------------------------------------------------------------------
        */

        case 'actualizar':
            if (!requierePostColegiado()) {
                break;
            }

            $input = leerInputColegiado();

            $colId = (int) ($input['col_id'] ?? 0);
            $numRegistro = preg_replace('/\s+/u', ' ', trim((string) ($input['col_nro_registro_cpp'] ?? ''))) ?? '';
            $catId = (int) ($input['cat_id'] ?? 0);
            $esthabId = (int) ($input['esthab_id'] ?? 0);
            $gaId = (int) ($input['ga_id'] ?? 0);
            $slId = (int) ($input['sl_id'] ?? 0);
            $asegId = (int) ($input['aseg_id'] ?? 0);
            $estciv = trim((string) ($input['col_estciv'] ?? ''));
            $nroHijos = (int) ($input['col_nro_hijos_depend'] ?? 0);
            $seguro = trim((string) ($input['col_seguro'] ?? ''));
            $tipoCobertura = trim((string) ($input['col_tipo_cobertura'] ?? ''));
            $fechaRegistro = trim((string) ($input['col_fecha_registro'] ?? ''));
            $fechaVencimiento = trim((string) ($input['col_fecha_vencimiento_habilidad'] ?? ''));

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado seleccionado no es válido.', 'errors' => ['col_id' => 'No se recibió un identificador válido.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $existente = obtenerColegiadoPorId($pdo, $colId);

            if ($existente === null) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // per_id se mantiene: no se reasigna un colegiado a otra persona
            // desde este formulario.
            $perId = (int) $existente['per_id'];

            $errores = validarColegiado($pdo, $perId, $numRegistro, $catId, $esthabId, $gaId, $slId, $asegId, $estciv, $nroHijos, $colId);

            if ($errores !== []) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmt = $pdo->prepare('
                UPDATE COLEGIADO SET
                    col_nro_registro_cpp = ?, col_estciv = ?, col_nro_hijos_depend = ?,
                    col_seguro = ?, aseg_id = ?, col_tipo_cobertura = ?, cat_id = ?, esthab_id = ?,
                    col_fecha_vencimiento_habilidad = ?, col_fecha_registro = ?, ga_id = ?, sl_id = ?
                WHERE col_id = ?
            ');
            $stmt->execute([
                $numRegistro, $estciv !== '' ? $estciv : null, $nroHijos,
                $seguro !== '' ? $seguro : null, $asegId > 0 ? $asegId : null, $tipoCobertura !== '' ? $tipoCobertura : null,
                $catId, $esthabId,
                $fechaVencimiento !== '' ? $fechaVencimiento : null, $fechaRegistro !== '' ? $fechaRegistro : null,
                $gaId > 0 ? $gaId : null, $slId > 0 ? $slId : null,
                $colId,
            ]);

            $fila = obtenerColegiadoPorId($pdo, $colId);

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiado actualizado correctamente.', 'data' => $fila !== null ? colegiadoAArray($fila) : []],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar colegiado (bloqueado si tiene registros relacionados)
        |--------------------------------------------------------------------------
        */

        case 'eliminar':
            if (!requierePostColegiado()) {
                break;
            }

            $input = leerInputColegiado();
            $colId = (int) ($input['col_id'] ?? 0);

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $existente = obtenerColegiadoPorId($pdo, $colId);

            if ($existente === null) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $relacionesEncontradas = [];
            $totalRelaciones = 0;

            foreach (TABLAS_RELACIONADAS_COLEGIADO as $tabla => [$singular, $plural]) {
                $cantidad = (int) ($pdo->query("SELECT COUNT(*) FROM {$tabla} WHERE col_id = {$colId}")->fetchColumn() ?: 0);

                if ($cantidad > 0) {
                    $relacionesEncontradas[] = $cantidad . ' ' . ($cantidad === 1 ? $singular : $plural);
                    $totalRelaciones += $cantidad;
                }
            }

            if ($totalRelaciones > 0) {
                http_response_code(409);
                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'No se puede eliminar: tiene ' . implode(', ', $relacionesEncontradas) . '.',
                        'data' => ['relaciones' => $totalRelaciones],
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $pdo->prepare('DELETE FROM COLEGIADO WHERE col_id = ?')->execute([$colId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiado eliminado correctamente.', 'data' => []],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Datos generales de colegiado: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Datos generales de colegiado: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** @return array<string,mixed>|null */
function obtenerColegiadoPorId(PDO $pdo, int $colId): ?array
{
    $stmt = $pdo->prepare('SELECT ' . SELECT_COLEGIADO . ' ' . FROM_COLEGIADO . ' WHERE c.col_id = ? LIMIT 1');
    $stmt->execute([$colId]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    return $fila !== false ? $fila : null;
}

/** @return array<string,string> errores por campo; vacío si es válido */
function validarColegiado(
    PDO $pdo,
    int $perId,
    string $numRegistro,
    int $catId,
    int $esthabId,
    int $gaId,
    int $slId,
    int $asegId,
    string $estciv,
    int $nroHijos,
    ?int $colIdActual
): array {
    $errores = [];

    // per_id solo se valida al crear (colIdActual === null); al editar ya
    // viene fijo desde el registro existente.
    if ($colIdActual === null) {
        if ($perId <= 0) {
            $errores['per_id'] = 'Selecciona una persona registrada.';
        } else {
            $stmtPersona = $pdo->prepare('SELECT per_id FROM PERSONA WHERE per_id = ? LIMIT 1');
            $stmtPersona->execute([$perId]);

            if (!$stmtPersona->fetch(PDO::FETCH_ASSOC)) {
                $errores['per_id'] = 'La persona seleccionada no existe.';
            } else {
                $stmtYaColegiado = $pdo->prepare('SELECT col_id FROM COLEGIADO WHERE per_id = ? LIMIT 1');
                $stmtYaColegiado->execute([$perId]);

                if ($stmtYaColegiado->fetch(PDO::FETCH_ASSOC)) {
                    $errores['per_id'] = 'Esta persona ya tiene un registro de colegiado.';
                }
            }
        }
    }

    if ($numRegistro === '') {
        $errores['col_nro_registro_cpp'] = 'Ingresa el número de registro CPP.';
    } elseif (mb_strlen($numRegistro, 'UTF-8') > 255) {
        $errores['col_nro_registro_cpp'] = 'El número de registro admite como máximo 255 caracteres.';
    } else {
        $sqlDup = 'SELECT col_id FROM COLEGIADO WHERE LOWER(TRIM(col_nro_registro_cpp)) = LOWER(?)' . ($colIdActual !== null ? ' AND col_id <> ?' : '') . ' LIMIT 1';
        $paramsDup = $colIdActual !== null ? [$numRegistro, $colIdActual] : [$numRegistro];
        $stmtDup = $pdo->prepare($sqlDup);
        $stmtDup->execute($paramsDup);

        if ($stmtDup->fetch(PDO::FETCH_ASSOC)) {
            $errores['col_nro_registro_cpp'] = 'Ya existe un colegiado con ese número de registro.';
        }
    }

    if ($catId <= 0) {
        $errores['cat_id'] = 'Selecciona una categoría.';
    } else {
        $stmt = $pdo->prepare('SELECT cat_id FROM CATEGORIA WHERE cat_id = ? LIMIT 1');
        $stmt->execute([$catId]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $errores['cat_id'] = 'La categoría seleccionada no es válida.';
        }
    }

    if ($esthabId <= 0) {
        $errores['esthab_id'] = 'Selecciona el estado de habilitación.';
    } else {
        $stmt = $pdo->prepare('SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_id = ? LIMIT 1');
        $stmt->execute([$esthabId]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $errores['esthab_id'] = 'El estado de habilitación seleccionado no es válido.';
        }
    }

    if ($gaId > 0) {
        $stmt = $pdo->prepare('SELECT ga_id FROM GRADO_ACADEMICO WHERE ga_id = ? LIMIT 1');
        $stmt->execute([$gaId]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $errores['ga_id'] = 'El grado académico seleccionado no es válido.';
        }
    }

    if ($slId > 0) {
        $stmt = $pdo->prepare('SELECT sl_id FROM SITUACION_LABORAL WHERE sl_id = ? LIMIT 1');
        $stmt->execute([$slId]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $errores['sl_id'] = 'La situación laboral seleccionada no es válida.';
        }
    }

    if ($asegId > 0) {
        $stmt = $pdo->prepare('SELECT aseg_id FROM ASEGURADORA WHERE aseg_id = ? LIMIT 1');
        $stmt->execute([$asegId]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            $errores['aseg_id'] = 'La aseguradora seleccionada no es válida.';
        }
    }

    if ($estciv !== '' && !in_array($estciv, ['S', 'C', 'V', 'D', 'O'], true)) {
        $errores['col_estciv'] = 'El estado civil seleccionado no es válido.';
    }

    if ($nroHijos < 0) {
        $errores['col_nro_hijos_depend'] = 'El número de hijos dependientes no puede ser negativo.';
    }

    return $errores;
}
