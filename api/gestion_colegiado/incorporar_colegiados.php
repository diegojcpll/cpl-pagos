<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| TRAMITE_COLEGIATURA ya existe y ya se llena desde el formulario
| público (portal-public/servicios_tramites/colegiatura_formulario.php)
| -- pero ningún código convertía esa solicitud en un COLEGIADO real.
| Este endpoint es exactamente esa conversión final.
|
| Basado en el ESTATUTO-2024 (Art. 8, 19, 20): la incorporación oficial
| es competencia del Consejo Directivo Nacional -- el número de
| colegiatura lo asigna el "Registro Único"/padrón nacional, NO un
| correlativo local (confirmado con la secretaria). Por eso este
| formulario no autogenera el número: se ingresa el que ya llegó
| asignado, una vez aprobado el expediente a nivel nacional.
|
| Se agregó TRAMITE_COLEGIATURA.col_id (ver
| extra_sql/adicional12_incorporar_colegiados.sql) para saber qué
| postulantes ya fueron incorporados -- NULL = pendiente.
|
| Mismo patrón que api/gestion_colegiado/categorias.php (la referencia
| de arquitectura): solo isLoggedIn(), sin hasPermission() todavía --
| ningún módulo del área 'colegiatura' lo usa aún.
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

// Cargo de acceso al portal-colegiado que ya existe sembrado en el
// sistema de permisos (ver CARGO: cargo_id 21 = "colegiado").
const CARGO_COLEGIADO_ID = 21;

function nombreCompletoTramite(array $t): string
{
    return trim(($t['per_nombres'] ?? '') . ' ' . ($t['per_ape_paterno'] ?? '') . ' ' . ($t['per_ape_materno'] ?? ''));
}

function generarNombreUsuario(PDO $pdo, string $nombres, string $apePaterno): string
{
    $primerNombre = trim(explode(' ', trim($nombres))[0] ?? '');
    $base = strtolower(trim($primerNombre . '.' . $apePaterno));
    $base = preg_replace('/[^a-z0-9.]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $base) ?: $base);
    $base = $base !== '' ? $base : 'colegiado';

    $candidato = $base;
    $sufijo = 1;

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuario WHERE usu_nombre_usuario = ?');

    while (true) {
        $stmt->execute([$candidato]);

        if ((int) $stmt->fetchColumn() === 0) {
            return $candidato;
        }

        $sufijo++;
        $candidato = $base . $sufijo;
    }
}

function generarContrasenaTemporal(): string
{
    // 10 caracteres alfanuméricos, sin ambigüedades visuales (0/O, 1/l/I).
    $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $contrasena = '';

    for ($i = 0; $i < 10; $i++) {
        $contrasena .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
    }

    return $contrasena;
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar postulantes pendientes de incorporar
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    tc.tc_id, tc.tra_id, tc.tipo_dociden_id, tc.per_nro_dociden,
                    tc.per_ape_paterno, tc.per_ape_materno, tc.per_nombres,
                    tc.per_email, tc.per_celular,
                    td.tipo_dociden_nombre, td.tipo_dociden_abreviatura,
                    t.tra_estado, t.tra_fecha_creacion
                FROM TRAMITE_COLEGIATURA tc
                LEFT JOIN TRAMITE t ON t.tra_id = tc.tra_id
                LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = tc.tipo_dociden_id
                WHERE tc.col_id IS NULL
                ORDER BY tc.tc_id DESC
            ';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $data[] = [
                    'tc_id' => (int) $f['tc_id'],
                    'tra_id' => $f['tra_id'] !== null ? (int) $f['tra_id'] : null,
                    'nombre_completo' => nombreCompletoTramite($f) ?: '(Sin nombre registrado)',
                    'tipo_documento' => trim((string) ($f['tipo_dociden_nombre'] ?? '')) ?: '-',
                    'tipo_documento_abrev' => trim((string) ($f['tipo_dociden_abreviatura'] ?? '')) ?: '',
                    'nro_documento' => trim((string) ($f['per_nro_dociden'] ?? '')) ?: '-',
                    'email' => trim((string) ($f['per_email'] ?? '')) ?: '-',
                    'celular' => trim((string) ($f['per_celular'] ?? '')) ?: '-',
                    // 'tra_estado' es null cuando el tramite general quedó
                    // huérfano (sin tra_id vinculado) -- pasa con datos
                    // reales existentes; se muestra igual como "Sin
                    // trámite vinculado" en vez de bloquear el registro.
                    'estado_tramite' => trim((string) ($f['tra_estado'] ?? '')) ?: null,
                    'fecha_solicitud' => $f['tra_fecha_creacion'] ?? null,
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Postulantes listados.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: catálogos para el formulario (categorías)
        |--------------------------------------------------------------------------
        */

        case 'catalogos':
            $categorias = $pdo->query('SELECT cat_id, cat_nombre FROM CATEGORIA ORDER BY cat_id ASC')->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(
                ['ok' => true, 'data' => ['categorias' => $categorias]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: detalle completo de un postulante (para revisar antes de incorporar)
        |--------------------------------------------------------------------------
        */

        case 'obtener':
            $tcId = (int) ($_REQUEST['tc_id'] ?? 0);

            if ($tcId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Identificador no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmt = $pdo->prepare('
                SELECT
                    tc.*, td.tipo_dociden_nombre, ga.ga_nombre, aseg.aseg_nombre, sl.sl_nombre,
                    u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis,
                    t.tra_estado, t.tra_fecha_creacion
                FROM TRAMITE_COLEGIATURA tc
                LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = tc.tipo_dociden_id
                LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = tc.ga_id
                LEFT JOIN ASEGURADORA aseg ON aseg.aseg_id = tc.aseg_id
                LEFT JOIN SITUACION_LABORAL sl ON sl.sl_id = tc.sl_id
                LEFT JOIN UBIGEO u ON u.ubigeo_id = tc.per_ubigeo
                LEFT JOIN TRAMITE t ON t.tra_id = tc.tra_id
                WHERE tc.tc_id = ?
                LIMIT 1
            ');
            $stmt->execute([$tcId]);
            $tc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tc) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El postulante no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($tc['col_id'] !== null) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'Este postulante ya fue incorporado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $ubicacion = implode(', ', array_filter([
                trim((string) ($tc['ubigeo_dep'] ?? '')),
                trim((string) ($tc['ubigeo_prov'] ?? '')),
                trim((string) ($tc['ubigeo_dis'] ?? '')),
            ]));

            $generoTexto = ((string) ($tc['per_genero'] ?? '')) === 'F' ? 'Femenino' : (((string) ($tc['per_genero'] ?? '')) === 'M' ? 'Masculino' : '-');
            $estcivMap = ['S' => 'Soltero(a)', 'C' => 'Casado(a)', 'D' => 'Divorciado(a)', 'V' => 'Viudo(a)'];
            $estcivTexto = $estcivMap[(string) ($tc['per_estciv'] ?? '')] ?? '-';

            $rutas = array_filter(array_map('trim', explode(',', (string) ($tc['rutas_pdf'] ?? ''))));
            $documentos = [];

            foreach ($rutas as $ruta) {
                $documentos[] = ['ruta' => $basePath . '/' . ltrim($ruta, '/'), 'nombre' => basename($ruta)];
            }

            $nombres = trim((string) ($tc['per_nombres'] ?? ''));
            $apePaterno = trim((string) ($tc['per_ape_paterno'] ?? ''));

            echo json_encode(
                [
                    'ok' => true,
                    'data' => [
                        'tc_id' => (int) $tc['tc_id'],
                        'nombre_completo' => nombreCompletoTramite($tc) ?: '(Sin nombre registrado)',
                        'tipo_documento' => trim((string) ($tc['tipo_dociden_nombre'] ?? '')) ?: '-',
                        'nro_documento' => trim((string) ($tc['per_nro_dociden'] ?? '')) ?: '-',
                        'nacionalidad' => trim((string) ($tc['nac_nombre'] ?? '')) ?: '-',
                        'genero' => $generoTexto,
                        'estado_civil' => $estcivTexto,
                        'num_hijos' => (int) ($tc['per_num_hijos'] ?? 0),
                        'fecha_nacimiento' => trim((string) ($tc['per_fecnac'] ?? '')) ?: '-',
                        'direccion' => trim((string) ($tc['per_direccion'] ?? '')) ?: '-',
                        'ubicacion' => $ubicacion ?: '-',
                        'telefono' => trim((string) ($tc['per_telefono'] ?? '')) ?: '-',
                        'celular' => trim((string) ($tc['per_celular'] ?? '')) ?: '-',
                        'email' => trim((string) ($tc['per_email'] ?? '')) ?: '-',
                        'grado_academico' => trim((string) ($tc['ga_nombre'] ?? '')) ?: '-',
                        'aseguradora' => trim((string) ($tc['aseg_nombre'] ?? '')) ?: '-',
                        'situacion_laboral' => trim((string) ($tc['sl_nombre'] ?? '')) ?: '-',
                        'estado_tramite' => trim((string) ($tc['tra_estado'] ?? '')) ?: null,
                        'documentos' => $documentos,
                        // Sugerencias para el formulario de incorporación
                        // (el admin las puede editar antes de guardar).
                        'sugerencia_usuario' => generarNombreUsuario($pdo, $nombres, $apePaterno),
                        'sugerencia_contrasena' => generarContrasenaTemporal(),
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: incorporar (crea PERSONA + COLEGIADO + USUARIO opcional)
        |--------------------------------------------------------------------------
        */

        case 'incorporar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $tcId = (int) ($input['tc_id'] ?? 0);
            $numColegiatura = trim((string) ($input['col_nro_registro_cpp'] ?? ''));
            $fechaIncorporacion = trim((string) ($input['fecha_incorporacion'] ?? ''));
            $catId = (int) ($input['cat_id'] ?? 0);
            $crearUsuario = (bool) ($input['crear_usuario'] ?? false);
            $usuNombre = trim((string) ($input['usu_nombre_usuario'] ?? ''));
            $usuPassword = (string) ($input['usu_password'] ?? '');

            $errores = [];

            $stmtTc = $pdo->prepare('SELECT * FROM TRAMITE_COLEGIATURA WHERE tc_id = ? LIMIT 1');
            $stmtTc->execute([$tcId]);
            $tc = $stmtTc->fetch(PDO::FETCH_ASSOC);

            if (!$tc) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El postulante no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($tc['col_id'] !== null) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'Este postulante ya fue incorporado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($numColegiatura === '') {
                $errores['col_nro_registro_cpp'] = 'Ingresa el número de colegiatura asignado por el padrón nacional.';
            } else {
                $stmtDupNum = $pdo->prepare('SELECT COUNT(*) FROM COLEGIADO WHERE col_nro_registro_cpp = ?');
                $stmtDupNum->execute([$numColegiatura]);

                if ((int) $stmtDupNum->fetchColumn() > 0) {
                    $errores['col_nro_registro_cpp'] = 'Ya existe un colegiado con ese número de colegiatura.';
                }
            }

            if ($fechaIncorporacion === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaIncorporacion) || !checkdate((int) substr($fechaIncorporacion, 5, 2), (int) substr($fechaIncorporacion, 8, 2), (int) substr($fechaIncorporacion, 0, 4))) {
                $errores['fecha_incorporacion'] = 'Ingresa una fecha de incorporación válida.';
            }

            $stmtCat = $pdo->prepare('SELECT cat_id FROM CATEGORIA WHERE cat_id = ? LIMIT 1');
            $stmtCat->execute([$catId]);

            if ($catId <= 0 || !$stmtCat->fetch(PDO::FETCH_ASSOC)) {
                $errores['cat_id'] = 'Selecciona una categoría válida.';
            }

            // El propio expediente (Requisito 2 del Estatuto, Art. 13):
            // no debe existir ya una PERSONA con el mismo documento --
            // evita duplicar identidades si el formulario se procesa
            // dos veces por error.
            $tipoDociden = (string) ($tc['tipo_dociden_id'] ?? '');
            $nroDociden = trim((string) ($tc['per_nro_dociden'] ?? ''));

            if ($nroDociden !== '') {
                $stmtDupPersona = $pdo->prepare('SELECT COUNT(*) FROM PERSONA WHERE tipo_dociden_id = ? AND per_nro_dociden = ?');
                $stmtDupPersona->execute([$tipoDociden, $nroDociden]);

                if ((int) $stmtDupPersona->fetchColumn() > 0) {
                    $errores['general'] = 'Ya existe una persona registrada con ese mismo documento de identidad. Revisa manualmente antes de continuar.';
                }
            }

            if ($crearUsuario) {
                if ($usuNombre === '') {
                    $errores['usu_nombre_usuario'] = 'Ingresa el nombre de usuario.';
                } else {
                    $stmtDupUsu = $pdo->prepare('SELECT COUNT(*) FROM usuario WHERE usu_nombre_usuario = ?');
                    $stmtDupUsu->execute([$usuNombre]);

                    if ((int) $stmtDupUsu->fetchColumn() > 0) {
                        $errores['usu_nombre_usuario'] = 'Ese nombre de usuario ya está en uso.';
                    }
                }

                if (mb_strlen($usuPassword, 'UTF-8') < 8) {
                    $errores['usu_password'] = 'La contraseña debe tener al menos 8 caracteres.';
                }
            }

            if (!empty($errores)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $pdo->beginTransaction();

            try {
                $stmtPersona = $pdo->prepare('
                    INSERT INTO PERSONA (
                        tipo_dociden_id, per_nro_dociden, per_ape_paterno, per_ape_materno, per_nombres,
                        nac_nombre, per_genero, per_fecha_nacimiento, per_direccion, ubigeo_id,
                        per_telefono, per_celular, per_email, per_estado
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ');
                $stmtPersona->execute([
                    $tipoDociden !== '' ? $tipoDociden : null,
                    $nroDociden !== '' ? $nroDociden : null,
                    $tc['per_ape_paterno'], $tc['per_ape_materno'], $tc['per_nombres'],
                    $tc['nac_nombre'], $tc['per_genero'], $tc['per_fecnac'], $tc['per_direccion'], $tc['per_ubigeo'],
                    $tc['per_telefono'], $tc['per_celular'], $tc['per_email'],
                ]);

                $perId = (int) $pdo->lastInsertId();

                // Estado de habilitación inicial: "Habilitado" -- recién
                // incorporado, sin ninguna sanción ni deuda todavía.
                $esthabId = (int) ($pdo->query("SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura = 'HAB' LIMIT 1")->fetchColumn() ?: 0);

                $stmtColegiado = $pdo->prepare('
                    INSERT INTO COLEGIADO (
                        per_id, col_nro_registro_cpp, col_estciv, col_nro_hijos_depend,
                        aseg_id, cat_id, esthab_id, col_fecha_registro, ga_id, sl_id
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmtColegiado->execute([
                    $perId, $numColegiatura, $tc['per_estciv'], $tc['per_num_hijos'],
                    $tc['aseg_id'], $catId, $esthabId > 0 ? $esthabId : null, $fechaIncorporacion,
                    $tc['ga_id'], $tc['sl_id'],
                ]);

                $colId = (int) $pdo->lastInsertId();

                $pdo->prepare('UPDATE TRAMITE_COLEGIATURA SET col_id = ? WHERE tc_id = ?')->execute([$colId, $tcId]);

                $usuarioCreado = null;

                if ($crearUsuario) {
                    $hash = password_hash($usuPassword, PASSWORD_DEFAULT);
                    $pdo->prepare('INSERT INTO usuario (per_id, usu_nombre_usuario, usu_password, usu_estado) VALUES (?, ?, ?, 1)')
                        ->execute([$perId, $usuNombre, $hash]);
                    $usuId = (int) $pdo->lastInsertId();

                    $pdo->prepare('INSERT INTO usuario_cargo (usu_id, cargo_id) VALUES (?, ?)')
                        ->execute([$usuId, CARGO_COLEGIADO_ID]);

                    $usuarioCreado = ['usu_id' => $usuId, 'usu_nombre_usuario' => $usuNombre];
                }

                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'colegiado incorporado correctamente.',
                    'data' => [
                        'col_id' => $colId,
                        'per_id' => $perId,
                        'num_colegiatura' => $numColegiatura,
                        'usuario' => $usuarioCreado,
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Incorporar colegiados: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Incorporar colegiados: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
