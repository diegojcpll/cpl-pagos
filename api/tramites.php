<?php

// api/tramites.php
// Acciones: listar | detalle | gestionar (en_revision/aceptar/rechazar/observar) | eliminar

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/auth.php';

date_default_timezone_set('America/Lima');
header('Content-Type: application/json; charset=utf-8');

// requireLogin() redirige (Location: ...) a quien no tiene sesión — para un
// endpoint AJAX eso solo rompe el fetch() del cliente. Mismo patrón ya usado
// en api/mesa_partes.php, api/tickets.php, api/comisiones.php, etc.
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';

$accionesPorPermiso = [
    'view' => ['listar', 'detalle'],
    'delete' => ['eliminar'],
];
foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('tramites', $permiso)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
        exit;
    }
}

// 'gestionar' se valida aparte más abajo porque el permiso depende del
// valor de 'accion' dentro del cuerpo de la petición.

function db(): mysqli
{
    return getConnection();
}

try {
    $db = db();

    switch ($action) {

        // ── GET: listar ─────────────────────────────────────
        case 'listar':
            // Auto-observación tras 10 días sin moverse de Pendiente/En revisión
            // (misma regla que ya tenía tramites.php, movida acá).
            $db->query("
                UPDATE tramite
                SET tra_estado = 'Observados',
                    tra_comentarios = 'Trámite observado automáticamente por superar el plazo máximo de 10 días.',
                    tra_fecha_actualizacion = NOW()
                WHERE tra_estado IN ('Pendiente', 'En revisión')
                  AND tra_fecha_creacion < DATE_SUB(NOW(), INTERVAL 10 DAY)
            ");

            $resultado = $db->query("
                SELECT
                    t.tra_id, t.tra_usuario_id, t.tra_tipo_tramite_id, t.tra_titulo,
                    t.tra_descripcion AS asunto, t.tra_estado, t.tra_costo,
                    t.tra_archivo_path, t.tra_comentarios, t.tra_fecha_creacion,
                    t.tra_fecha_actualizacion,
                    DATE_ADD(t.tra_fecha_creacion, INTERVAL 7 DAY) AS fecha_limite,
                    COALESCE(
                        NULLIF(TRIM(CONCAT(COALESCE(tc.per_nombres,''), ' ', COALESCE(tc.per_ape_paterno,''), ' ', COALESCE(tc.per_ape_materno,''))), ''),
                        NULLIF(TRIM(CONCAT(COALESCE(p.per_nombres,''), ' ', COALESCE(p.per_ape_paterno,''), ' ', COALESCE(p.per_ape_materno,''))), ''),
                        c.cli_razon_social,
                        IF(t.tra_usuario_id IS NOT NULL AND t.tra_usuario_id > 0, CONCAT('Cliente #', t.tra_usuario_id), 'Postulante Público')
                    ) AS solicitante,
                    COALESCE(tc.per_nro_dociden, p.per_nro_dociden, c.cli_nro_dociden, '-') AS documento_identidad,
                    COALESCE(tc.per_direccion, p.per_direccion, c.cli_direccion, '-') AS direccion,
                    COALESCE(tt.tit_nombre, CONCAT('Tipo #', t.tra_tipo_tramite_id)) AS tipo_tramite,
                    tt.tit_grupo, tt.tit_monto,
                    tc.tc_id
                FROM tramite t
                LEFT JOIN usuario u ON u.usu_id = t.tra_usuario_id
                LEFT JOIN PERSONA p ON p.per_id = u.per_id
                LEFT JOIN CLIENTE c ON c.cli_id = t.tra_usuario_id
                LEFT JOIN TRAMITE_COLEGIATURA tc ON tc.tra_id = t.tra_id
                LEFT JOIN tipo_tramite tt ON tt.tit_id = t.tra_tipo_tramite_id
                ORDER BY t.tra_fecha_creacion DESC
            ");

            $filas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

            $total = count($filas);
            $stats = ['Pendiente' => 0, 'En revisión' => 0, 'Observados' => 0, 'Rechazados' => 0, 'Aprobados' => 0];

            $data = array_map(function (array $item) use (&$stats): array {
                $estado = (string) ($item['tra_estado'] ?? 'Pendiente');
                if (isset($stats[$estado])) {
                    $stats[$estado]++;
                }

                $costo = !empty($item['tra_costo']) && (float) $item['tra_costo'] > 0
                    ? number_format((float) $item['tra_costo'], 2, '.', '')
                    : (str_contains(mb_strtolower((string) ($item['tipo_tramite'] ?? ''), 'UTF-8'), 'colegiatura')
                        ? '1000.00'
                        : number_format((float) ($item['tit_monto'] ?? 0), 2, '.', ''));

                return [
                    'id' => (int) $item['tra_id'],
                    'usuario_id' => (int) $item['tra_usuario_id'],
                    'es_postulante' => empty($item['tra_usuario_id']) && !empty($item['tc_id']),
                    'solicitante' => $item['solicitante'] ?? '',
                    'documento_identidad' => $item['documento_identidad'] ?? '-',
                    'direccion' => $item['direccion'] ?? '-',
                    'tipo_tramite' => $item['tipo_tramite'] ?? '',
                    'grupo' => $item['tit_grupo'] ?? '',
                    'titulo' => $item['tra_titulo'] ?? '',
                    'asunto' => $item['asunto'] ?? '',
                    'estado' => $estado,
                    'costo' => $costo,
                    'archivo_path' => $item['tra_archivo_path'] ?? '',
                    'comentarios' => $item['tra_comentarios'] ?? '',
                    'fecha_creacion' => $item['tra_fecha_creacion'] ?? '',
                    'fecha_actualizacion' => $item['tra_fecha_actualizacion'] ?? '',
                    'fecha_limite' => $item['fecha_limite'] ?? '',
                ];
            }, $filas);

            echo json_encode([
                'ok' => true,
                'data' => $data,
                'stats' => [
                    'total' => $total,
                    'pendientes' => $stats['Pendiente'],
                    'en_revision' => $stats['En revisión'],
                    'observados' => $stats['Observados'],
                    'rechazados' => $stats['Rechazados'],
                    'aprobados' => $stats['Aprobados'],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        // ── GET: detalle (colegiatura / colegiado / cliente) ──
        case 'detalle':
            $traId = (int) ($_GET['id'] ?? 0);

            if ($traId <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID de trámite inválido.']);
                break;
            }

            $stmtT = $db->prepare("
                SELECT
                    t.tra_id, t.tra_usuario_id, t.tra_tipo_tramite_id, t.tra_titulo,
                    t.tra_descripcion AS asunto, t.tra_estado, t.tra_costo,
                    t.tra_archivo_path, t.tra_comentarios, t.tra_fecha_creacion,
                    t.tra_fecha_actualizacion,
                    DATE_ADD(t.tra_fecha_creacion, INTERVAL 7 DAY) AS fecha_limite,
                    COALESCE(tt.tit_nombre, CONCAT('Tipo #', t.tra_tipo_tramite_id)) AS tipo_tramite,
                    tt.tit_grupo, tt.tit_monto
                FROM tramite t
                LEFT JOIN tipo_tramite tt ON tt.tit_id = t.tra_tipo_tramite_id
                WHERE t.tra_id = ?
                LIMIT 1
            ");
            $stmtT->bind_param('i', $traId);
            $stmtT->execute();
            $tramite = $stmtT->get_result()->fetch_assoc();

            if (!$tramite) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'Trámite no encontrado.']);
                break;
            }

            $usuarioId = (int) ($tramite['tra_usuario_id'] ?? 0);
            $archivoPathGeneral = $tramite['tra_archivo_path'] ?? '';

            $stmtCol = $db->prepare("
                SELECT
                    tc.tc_id, tc.tipo_dociden_id, tc.per_nro_dociden, tc.per_nombres,
                    tc.per_ape_paterno, tc.per_ape_materno, tc.per_email, tc.per_telefono,
                    tc.per_celular, tc.per_direccion, tc.per_genero, tc.per_estciv,
                    tc.per_num_hijos, tc.per_fecnac, tc.nac_nombre, tc.rutas_pdf,
                    COALESCE(ga.ga_nombre, tc.ga_id) AS grado_academico,
                    COALESCE(aseg.aseg_nombre, tc.aseg_id) AS aseguradora,
                    COALESCE(sl.sl_nombre, tc.sl_id) AS situacion_laboral,
                    NULLIF(TRIM(CONCAT(COALESCE(u.ubigeo_dep,''), ' - ', COALESCE(u.ubigeo_prov,''), ' - ', COALESCE(u.ubigeo_dis,''))), ' -  - ') AS ubicacion
                FROM TRAMITE_COLEGIATURA tc
                LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = tc.ga_id
                LEFT JOIN ASEGURADORA aseg ON aseg.aseg_id = tc.aseg_id
                LEFT JOIN SITUACION_LABORAL sl ON sl.sl_id = tc.sl_id
                LEFT JOIN UBIGEO u ON u.ubigeo_id = tc.per_ubigeo
                WHERE tc.tra_id = ? OR (tc.rutas_pdf IS NOT NULL AND tc.rutas_pdf != '' AND tc.rutas_pdf = ?)
                ORDER BY tc.tc_id DESC
                LIMIT 1
            ");
            $stmtCol->bind_param('is', $traId, $archivoPathGeneral);
            $stmtCol->execute();
            $colegiatura = $stmtCol->get_result()->fetch_assoc();
            $esColegiatura = ($colegiatura !== null);

            $colegiado = null;
            if (!$esColegiatura && $usuarioId > 0) {
                $stmtUsr = $db->prepare("
                    SELECT
                        u.usu_id, p.per_nro_dociden,
                        CONCAT(COALESCE(p.per_nombres,''), ' ', COALESCE(p.per_ape_paterno,''), ' ', COALESCE(p.per_ape_materno,'')) AS solicitante,
                        p.per_email, p.per_celular, p.per_telefono, p.per_direccion,
                        NULLIF(TRIM(CONCAT(COALESCE(ub.ubigeo_dep,''), ' - ', COALESCE(ub.ubigeo_prov,''), ' - ', COALESCE(ub.ubigeo_dis,''))), ' -  - ') AS ubicacion
                    FROM usuario u
                    INNER JOIN PERSONA p ON p.per_id = u.per_id
                    LEFT JOIN UBIGEO ub ON ub.ubigeo_id = p.ubigeo_id
                    WHERE u.usu_id = ?
                    LIMIT 1
                ");
                $stmtUsr->bind_param('i', $usuarioId);
                $stmtUsr->execute();
                $colegiado = $stmtUsr->get_result()->fetch_assoc();

                if (!$colegiado) {
                    $stmtCli = $db->prepare("
                        SELECT
                            c.cli_id, c.cli_nro_dociden, c.cli_razon_social AS solicitante,
                            c.cli_direccion,
                            NULLIF(TRIM(CONCAT(COALESCE(ub.ubigeo_dep,''), ' - ', COALESCE(ub.ubigeo_prov,''), ' - ', COALESCE(ub.ubigeo_dis,''))), ' -  - ') AS ubicacion
                        FROM CLIENTE c
                        LEFT JOIN UBIGEO ub ON ub.ubigeo_id = c.ubigeo_id
                        WHERE c.cli_id = ?
                        LIMIT 1
                    ");
                    $stmtCli->bind_param('i', $usuarioId);
                    $stmtCli->execute();
                    $colegiado = $stmtCli->get_result()->fetch_assoc();
                }
            }

            $solicitanteNombre = 'Postulante Público';
            $docIdentidad = '-';
            $direccionGen = '-';

            if ($esColegiatura) {
                $nombreComp = trim(($colegiatura['per_nombres'] ?? '') . ' ' . ($colegiatura['per_ape_paterno'] ?? '') . ' ' . ($colegiatura['per_ape_materno'] ?? ''));
                if (!empty($nombreComp)) {
                    $solicitanteNombre = $nombreComp;
                }
                $docIdentidad = $colegiatura['per_nro_dociden'] ?? '-';
                $direccionGen = $colegiatura['per_direccion'] ?? '-';
            } elseif ($colegiado) {
                $solicitanteNombre = !empty(trim($colegiado['solicitante'] ?? '')) ? $colegiado['solicitante'] : 'Cliente #' . $usuarioId;
                $docIdentidad = $colegiado['per_nro_dociden'] ?? $colegiado['cli_nro_dociden'] ?? '-';
                $direccionGen = $colegiado['per_direccion'] ?? $colegiado['cli_direccion'] ?? '-';
            }

            $costoFmt = !empty($tramite['tra_costo']) && (float) $tramite['tra_costo'] > 0
                ? number_format((float) $tramite['tra_costo'], 2, '.', '')
                : ($esColegiatura || str_contains(mb_strtolower($tramite['tipo_tramite'] ?? '', 'UTF-8'), 'colegiatura')
                    ? '1000.00'
                    : number_format((float) ($tramite['tit_monto'] ?? 0), 2, '.', ''));

            echo json_encode([
                'ok' => true,
                'data' => [
                    'id' => (int) $tramite['tra_id'],
                    'solicitante' => $solicitanteNombre,
                    'documento_identidad' => $docIdentidad,
                    'direccion' => $direccionGen,
                    'titulo' => $tramite['tra_titulo'] ?? '',
                    'tipo_tramite' => $tramite['tipo_tramite'] ?? '',
                    'asunto' => $tramite['asunto'] ?? '',
                    'grupo' => $tramite['tit_grupo'] ?? '',
                    'estado' => $tramite['tra_estado'] ?? 'Pendiente',
                    'costo' => $costoFmt,
                    'fecha_creacion_fmt' => !empty($tramite['tra_fecha_creacion']) ? date('d/m/Y H:i', strtotime($tramite['tra_fecha_creacion'])) : '',
                    'fecha_actualizacion_fmt' => !empty($tramite['tra_fecha_actualizacion']) ? date('d/m/Y H:i', strtotime($tramite['tra_fecha_actualizacion'])) : '',
                    'fecha_limite_fmt' => !empty($tramite['fecha_limite']) ? date('d/m/Y H:i', strtotime($tramite['fecha_limite'])) : '',
                    'comentarios' => $tramite['tra_comentarios'] ?? '',
                    'archivo_path' => $tramite['tra_archivo_path'] ?? '',
                    'es_colegiatura' => $esColegiatura,
                    'colegiatura_detalle' => $esColegiatura ? [
                        'email' => !empty($colegiatura['per_email']) ? $colegiatura['per_email'] : '-',
                        'celular' => !empty($colegiatura['per_celular']) ? $colegiatura['per_celular'] : '-',
                        'telefono' => !empty($colegiatura['per_telefono']) ? $colegiatura['per_telefono'] : '-',
                        'direccion' => !empty($colegiatura['per_direccion']) ? $colegiatura['per_direccion'] : '-',
                        'ubicacion' => !empty($colegiatura['ubicacion']) ? $colegiatura['ubicacion'] : '-',
                        'genero' => ($colegiatura['per_genero'] ?? '') === 'M' ? 'Masculino' : (($colegiatura['per_genero'] ?? '') === 'F' ? 'Femenino' : (!empty($colegiatura['per_genero']) ? $colegiatura['per_genero'] : '-')),
                        'estado_civil' => match ($colegiatura['per_estciv'] ?? '') {
                            'S' => 'Soltero(a)',
                            'C' => 'Casado(a)',
                            'D' => 'Divorciado(a)',
                            'V' => 'Viudo(a)',
                            default => (!empty($colegiatura['per_estciv']) ? $colegiatura['per_estciv'] : '-'),
                        },
                        'num_hijos' => (isset($colegiatura['per_num_hijos']) && $colegiatura['per_num_hijos'] !== '') ? $colegiatura['per_num_hijos'] : '-',
                        'fecha_nacimiento' => (!empty($colegiatura['per_fecnac']) && $colegiatura['per_fecnac'] !== '0000-00-00') ? date('d/m/Y', strtotime($colegiatura['per_fecnac'])) : '-',
                        'nacionalidad' => !empty($colegiatura['nac_nombre']) ? $colegiatura['nac_nombre'] : '-',
                        'grado_academico' => !empty($colegiatura['grado_academico']) ? $colegiatura['grado_academico'] : '-',
                        'aseguradora' => !empty($colegiatura['aseguradora']) ? $colegiatura['aseguradora'] : '-',
                        'situacion_laboral' => !empty($colegiatura['situacion_laboral']) ? $colegiatura['situacion_laboral'] : '-',
                        'rutas_pdf' => $colegiatura['rutas_pdf'] ?? '',
                    ] : null,
                    'colegiado_datos' => ($colegiado && !$esColegiatura) ? [
                        'solicitante' => $colegiado['solicitante'] ?? '-',
                        'documento' => $colegiado['per_nro_dociden'] ?? $colegiado['cli_nro_dociden'] ?? '-',
                        'email' => !empty($colegiado['per_email']) ? $colegiado['per_email'] : '-',
                        'celular' => !empty($colegiado['per_celular']) ? $colegiado['per_celular'] : '-',
                        'telefono' => !empty($colegiado['per_telefono']) ? $colegiado['per_telefono'] : '-',
                        'ubicacion' => !empty($colegiado['ubicacion']) ? $colegiado['ubicacion'] : '-',
                        'direccion' => !empty($colegiado['per_direccion']) ? $colegiado['per_direccion'] : (!empty($colegiado['cli_direccion']) ? $colegiado['cli_direccion'] : '-'),
                    ] : null,
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        // ── POST: gestionar (en_revision/aceptar/rechazar/observar) ──
        case 'gestionar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

            $accion = (string) ($input['accion'] ?? '');
            $id = (int) ($input['tra_id'] ?? 0);
            $comentario = trim((string) ($input['comentario'] ?? ''));

            $permisoPorAccion = [
                'en_revision' => 'review',
                'aceptar' => 'approve',
                'rechazar' => 'reject',
                'observar' => 'observe',
            ];

            if (!isset($permisoPorAccion[$accion])) {
                echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.']);
                break;
            }

            if (!hasPermission('tramites', $permisoPorAccion[$accion])) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
                break;
            }

            if (!$id) {
                echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
                break;
            }

            $existe = $db->prepare("SELECT tra_id FROM tramite WHERE tra_id = ?");
            $existe->bind_param('i', $id);
            $existe->execute();
            if (!$existe->get_result()->fetch_assoc()) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El trámite no fue encontrado.']);
                break;
            }

            $estadosPorAccion = [
                'en_revision' => ['estado' => 'En revisión', 'obsPorDefecto' => 'Trámite puesto en revisión.'],
                'aceptar' => ['estado' => 'Aprobados', 'obsPorDefecto' => 'Trámite aceptado.'],
                'rechazar' => ['estado' => 'Rechazados', 'obsPorDefecto' => 'Trámite rechazado.'],
                'observar' => ['estado' => 'Observados', 'obsPorDefecto' => 'Trámite observado.'],
            ];

            $nuevoEstado = $estadosPorAccion[$accion]['estado'];
            $obs = $comentario !== '' ? $comentario : $estadosPorAccion[$accion]['obsPorDefecto'];

            $stmt = $db->prepare("UPDATE tramite SET tra_estado = ?, tra_comentarios = ?, tra_fecha_actualizacion = NOW() WHERE tra_id = ?");
            $stmt->bind_param('ssi', $nuevoEstado, $obs, $id);
            $stmt->execute();

            echo json_encode(['ok' => true, 'estado' => $nuevoEstado, 'msg' => 'Trámite actualizado correctamente.']);
            break;

        // ── POST: eliminar ───────────────────────────────────
        case 'eliminar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id = (int) ($input['tra_id'] ?? 0);

            if (!$id) {
                echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
                break;
            }

            // 1. Archivos vinculados en TRAMITE_COLEGIATURA (puede haber varios
            //    registros hijos por trámite, aunque en la práctica es 1).
            $rutasColegiatura = [];
            $stmtColSel = $db->prepare("SELECT rutas_pdf FROM TRAMITE_COLEGIATURA WHERE tra_id = ?");
            $stmtColSel->bind_param('i', $id);
            $stmtColSel->execute();
            $resColSel = $stmtColSel->get_result();
            while ($rowColSel = $resColSel->fetch_assoc()) {
                $rutasStr = trim((string) ($rowColSel['rutas_pdf'] ?? ''));
                if ($rutasStr !== '') {
                    $rutasColegiatura = array_merge($rutasColegiatura, array_map('trim', explode(',', $rutasStr)));
                }
            }

            // 2. Archivo(s) adjuntos en la cabecera del trámite.
            $stmtSel = $db->prepare("SELECT tra_archivo_path FROM tramite WHERE tra_id = ?");
            $stmtSel->bind_param('i', $id);
            $stmtSel->execute();
            $filaSel = $stmtSel->get_result()->fetch_assoc();

            if (!$filaSel) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El trámite no fue encontrado.']);
                break;
            }

            $filesToDelete = [];
            $filePath = trim((string) ($filaSel['tra_archivo_path'] ?? ''));
            if ($filePath !== '') {
                $jsonFiles = json_decode($filePath, true);
                $filesToDelete = is_array($jsonFiles) ? $jsonFiles : array_map('trim', explode(',', $filePath));
            }

            // 3. Eliminar el registro hijo y luego el padre.
            $stmtDelCol = $db->prepare("DELETE FROM TRAMITE_COLEGIATURA WHERE tra_id = ?");
            $stmtDelCol->bind_param('i', $id);
            $stmtDelCol->execute();

            $stmtDel = $db->prepare("DELETE FROM tramite WHERE tra_id = ?");
            $stmtDel->bind_param('i', $id);
            $stmtDel->execute();

            if ($stmtDel->affected_rows !== 1) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'El trámite ya no existe; puede que haya sido eliminado por otra persona.']);
                break;
            }

            // 4. Borrar los archivos físicos del servidor, solo dentro de la
            //    carpeta de subidas esperada (contención por realpath(), mismo
            //    patrón que resolverRutaPdfSegura() en api/mesa_partes.php).
            $allFiles = array_unique(array_merge($filesToDelete, $rutasColegiatura));
            $projectRoot = dirname(__DIR__);
            // Los archivos de trámites se guardan en uploads/tramites/ y
            // uploads/tramites_colegiado/ (raíz del proyecto, no
            // assets/uploads/ — confirmado en portal-colegiado/tramites/
            // ambiente.php y portal-public/servicios_tramites/
            // colegiatura_formulario.php).
            $carpetaPermitida = realpath($projectRoot . '/uploads');

            foreach ($allFiles as $f) {
                $f = trim((string) $f);
                if ($f === '' || preg_match('/^https?:\/\//i', $f)) {
                    continue;
                }

                $rutaCompleta = realpath($projectRoot . '/' . ltrim($f, '/'));
                if (
                    $rutaCompleta !== false
                    && $carpetaPermitida !== false
                    && strncmp($rutaCompleta, $carpetaPermitida, strlen($carpetaPermitida)) === 0
                    && is_file($rutaCompleta)
                ) {
                    @unlink($rutaCompleta);
                }
            }

            echo json_encode(['ok' => true, 'msg' => 'Trámite eliminado correctamente.']);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    error_log('api/tramites.php: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud.']);
}
