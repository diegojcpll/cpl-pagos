<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| No es un módulo con tabla propia: es una ficha de solo lectura que
| consolida en una sola pantalla lo que ya vive repartido en varios
| módulos ya construidos (Datos generales, Formación profesional,
| Información laboral, Familiares, Sanciones, Requisitos) -- mismo
| criterio que "Ver requisitos" es a "Establecer requisitos". No
| expone ninguna acción de escritura.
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

function formatearFecha(?string $fecha): string
{
    if (empty($fecha)) {
        return '';
    }

    $timestamp = strtotime($fecha);

    return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
}

function nombreCompletoPersona(array $p): string
{
    $nombre = trim(
        ($p['per_nombres'] ?? '') . ' ' . ($p['per_ape_paterno'] ?? '') . ' ' . ($p['per_ape_materno'] ?? '')
    );

    if ($nombre === '') {
        $nombre = trim((string) ($p['per_razon_social'] ?? ''));
    }

    return $nombre !== '' ? $nombre : '(Sin nombre registrado)';
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar colegiados
        |--------------------------------------------------------------------------
        */

        case 'listar_colegiados':
            $sql = '
                SELECT c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
            ';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $data[] = [
                    'col_id' => (int) $f['col_id'],
                    'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                    'nombre_colegiado' => nombreCompletoPersona($f),
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: ficha completa (solo lectura) de un colegiado
        |--------------------------------------------------------------------------
        */

        case 'obtener_expediente':
            $colId = (int) ($_REQUEST['col_id'] ?? 0);

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador de colegiado no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            // --- Cabecera: persona + colegiatura ---
            $stmt = $pdo->prepare('
                SELECT
                    c.col_id, c.col_nro_registro_cpp, c.col_fecha_registro, c.col_fecha_vigencia,
                    c.col_fecha_vencimiento_habilidad,
                    cat.cat_nombre, eh.esthab_nombre,
                    p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_razon_social,
                    p.tipo_dociden_id, p.per_nro_dociden, p.per_genero, p.per_fecha_nacimiento,
                    p.per_direccion, p.per_telefono, p.per_celular, p.per_email,
                    p.nac_nombre,
                    u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
                LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
                LEFT JOIN UBIGEO u ON u.ubigeo_id = p.ubigeo_id
                WHERE c.col_id = ?
                LIMIT 1
            ');
            $stmt->execute([$colId]);
            $cabecera = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cabecera) {
                http_response_code(404);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El colegiado no fue encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $ubicacion = implode(', ', array_filter([
                trim((string) ($cabecera['ubigeo_dep'] ?? '')),
                trim((string) ($cabecera['ubigeo_prov'] ?? '')),
                trim((string) ($cabecera['ubigeo_dis'] ?? '')),
            ]));

            // --- Formación profesional ---
            $stmtFormacion = $pdo->prepare('
                SELECT fp.fp_facultad, fp.fp_especialidad, fp.fp_fecha_reg_titulo, ceu.ceu_nombre, ga.ga_nombre
                FROM FORMACION_PROFESIONAL fp
                LEFT JOIN CENTRO_EST_UNIV ceu ON ceu.ceu_id = fp.ceu_id
                LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = fp.ga_id
                WHERE fp.col_id = ?
                ORDER BY fp.fp_fecha_reg_titulo DESC
            ');
            $stmtFormacion->execute([$colId]);

            $formaciones = [];

            foreach ($stmtFormacion->fetchAll(PDO::FETCH_ASSOC) as $f) {
                $formaciones[] = [
                    'centro' => trim((string) ($f['ceu_nombre'] ?? '-')) ?: '-',
                    'facultad' => trim((string) ($f['fp_facultad'] ?? '')) ?: '-',
                    'especialidad' => trim((string) ($f['fp_especialidad'] ?? '')) ?: '-',
                    'grado' => trim((string) ($f['ga_nombre'] ?? '-')) ?: '-',
                    'fecha_titulo' => formatearFecha($f['fp_fecha_reg_titulo'] ?? null) ?: '-',
                ];
            }

            // --- Información laboral ---
            $stmtLaboral = $pdo->prepare('
                SELECT il.il_cargo, il.il_fecha_inicio, il.il_fecha_fin, il.il_centro_laboral_actual, cl.cl_nombre
                FROM INFORMACION_LABORAL il
                LEFT JOIN CENTRO_LABORAL cl ON cl.cl_id = il.cl_id
                WHERE il.col_id = ?
                ORDER BY il.il_fecha_inicio DESC
            ');
            $stmtLaboral->execute([$colId]);

            $experienciaLaboral = [];

            foreach ($stmtLaboral->fetchAll(PDO::FETCH_ASSOC) as $l) {
                $experienciaLaboral[] = [
                    'centro_laboral' => trim((string) ($l['cl_nombre'] ?? '-')) ?: '-',
                    'cargo' => trim((string) ($l['il_cargo'] ?? '')) ?: '-',
                    'fecha_inicio' => formatearFecha($l['il_fecha_inicio'] ?? null) ?: '-',
                    'fecha_fin' => (int) $l['il_centro_laboral_actual'] === 1 ? 'Actualidad' : (formatearFecha($l['il_fecha_fin'] ?? null) ?: '-'),
                ];
            }

            // --- Familiares ---
            $stmtFamiliar = $pdo->prepare('
                SELECT fam.fam_apenom, fam.fam_nro_dociden, fam.fam_telefono, fam.fam_celular, fam.fam_email, fam.fam_estado, vf.vf_nombre
                FROM FAMILIAR fam
                LEFT JOIN VINCULO_FAMILIAR vf ON vf.vf_id = fam.vf_id
                WHERE fam.col_id = ?
                ORDER BY fam.fam_apenom ASC
            ');
            $stmtFamiliar->execute([$colId]);

            $familiares = [];

            foreach ($stmtFamiliar->fetchAll(PDO::FETCH_ASSOC) as $fm) {
                $familiares[] = [
                    'nombre' => trim((string) ($fm['fam_apenom'] ?? '-')) ?: '-',
                    'vinculo' => trim((string) ($fm['vf_nombre'] ?? '-')) ?: '-',
                    'documento' => trim((string) ($fm['fam_nro_dociden'] ?? '-')) ?: '-',
                    'contacto' => trim(implode(' / ', array_filter([
                        trim((string) ($fm['fam_celular'] ?? '')),
                        trim((string) ($fm['fam_email'] ?? '')),
                    ]))) ?: '-',
                    'estado' => (int) $fm['fam_estado'] === 1,
                ];
            }

            // --- Sanciones ---
            $stmtSanciones = $pdo->prepare('
                SELECT sanc_tipo, sanc_motivo, sanc_organo, sanc_fecha_inicio, sanc_fecha_fin, sanc_estado
                FROM SANCION
                WHERE col_id = ?
                ORDER BY sanc_fecha_inicio DESC
            ');
            $stmtSanciones->execute([$colId]);

            $sanciones = [];

            foreach ($stmtSanciones->fetchAll(PDO::FETCH_ASSOC) as $s) {
                $sanciones[] = [
                    'tipo' => (string) $s['sanc_tipo'],
                    'motivo' => (string) $s['sanc_motivo'],
                    'organo' => (string) $s['sanc_organo'],
                    'fecha_inicio' => formatearFecha($s['sanc_fecha_inicio']) ?: '-',
                    'fecha_fin' => formatearFecha($s['sanc_fecha_fin']) ?: '-',
                    'vigente' => (int) $s['sanc_estado'] === 1,
                ];
            }

            // --- Requisitos (mismo criterio de visibilidad que
            // establecer_requisitos.php / ver_requisitos.php) ---
            $stmtRequisitos = $pdo->prepare('
                SELECT r.req_nombre_app, COALESCE(rc.rc_estado, 0) AS rc_estado
                FROM REQUISITO r
                LEFT JOIN requisito_colegiado rc ON rc.req_id = r.req_id AND rc.col_id = ?
                WHERE r.req_estado = 1 OR rc.rc_id IS NOT NULL
                ORDER BY r.req_nombre_app ASC
            ');
            $stmtRequisitos->execute([$colId]);
            $filasRequisitos = $stmtRequisitos->fetchAll(PDO::FETCH_ASSOC);

            $requisitos = [];
            $cumplidos = 0;

            foreach ($filasRequisitos as $r) {
                $cumplido = (int) $r['rc_estado'] === 1;

                if ($cumplido) {
                    $cumplidos++;
                }

                $requisitos[] = ['nombre' => (string) $r['req_nombre_app'], 'cumplido' => $cumplido];
            }

            // --- Respuesta ---
            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Expediente obtenido.',
                    'data' => [
                        'col_id' => (int) $cabecera['col_id'],
                        'num_colegiatura' => trim((string) ($cabecera['col_nro_registro_cpp'] ?? (string) $cabecera['col_id'])),
                        'nombre_completo' => nombreCompletoPersona($cabecera),
                        'nro_documento' => trim((string) ($cabecera['per_nro_dociden'] ?? '')) ?: '-',
                        'nacionalidad' => trim((string) ($cabecera['nac_nombre'] ?? '')) ?: '-',
                        'genero' => ((string) ($cabecera['per_genero'] ?? '')) === 'F' ? 'Femenino' : (((string) ($cabecera['per_genero'] ?? '')) === 'M' ? 'Masculino' : '-'),
                        'fecha_nacimiento' => formatearFecha($cabecera['per_fecha_nacimiento'] ?? null) ?: '-',
                        'direccion' => trim((string) ($cabecera['per_direccion'] ?? '')) ?: '-',
                        'ubicacion' => $ubicacion ?: '-',
                        'telefono' => trim((string) ($cabecera['per_telefono'] ?? '')) ?: '-',
                        'celular' => trim((string) ($cabecera['per_celular'] ?? '')) ?: '-',
                        'email' => trim((string) ($cabecera['per_email'] ?? '')) ?: '-',
                        'categoria' => trim((string) ($cabecera['cat_nombre'] ?? '')) ?: 'Sin categoría',
                        'estado_habilitacion' => trim((string) ($cabecera['esthab_nombre'] ?? '')) ?: 'Sin estado',
                        'fecha_registro' => formatearFecha($cabecera['col_fecha_registro'] ?? null) ?: '-',
                        'fecha_vigencia' => formatearFecha($cabecera['col_fecha_vigencia'] ?? null) ?: '-',
                        'fecha_vencimiento_habilidad' => formatearFecha($cabecera['col_fecha_vencimiento_habilidad'] ?? null) ?: '-',
                        'formaciones' => $formaciones,
                        'experiencia_laboral' => $experienciaLaboral,
                        'familiares' => $familiares,
                        'sanciones' => $sanciones,
                        'requisitos' => $requisitos,
                        'requisitos_cumplidos' => $cumplidos,
                        'requisitos_total' => count($requisitos),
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
    error_log('Error de base de datos en Expediente: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Expediente: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
