<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Ya existe el flujo completo colegiado -> solicita trámite (Certificado
| de habilidad / No adeudo) -> admin aprueba en "Trámites" -> el
| colegiado descarga su PDF desde el portal-colegiado
| (portal-colegiado/habilidad/constancia_pdf.php, con estampado de
| coordenadas sobre una plantilla -- pieza delicada que NO se toca
| aquí). Esta pantalla cubre el caso presencial: el colegiado pide su
| constancia en la oficina, sin pasar por ese flujo de solicitud propia.
|
| El admin crea el TRAMITE directo en estado 'Aprobados' (salta la cola
| de revisión, porque el propio admin lo está autorizando ahí mismo);
| el colegiado lo descarga después con su cuenta del portal, igual que
| ya funciona hoy -- no se duplica ni se modifica la lógica de
| generación del PDF.
|
| Por eso se EXIGE que el colegiado ya tenga una cuenta de acceso
| (usuario): constancia_pdf.php solo entrega el PDF al usuario dueño
| del trámite (`tra_usuario_id = $usu_id` de la sesión) -- un trámite
| sin usuario asociado quedaría huérfano, sin nadie que pueda
| descargarlo jamás.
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

// Mismo filtro que api/gestion_colegiado/config_constancias.php --
// replica el enrutamiento por nombre de constancia_pdf.php.
const FILTRO_TIPOS_CONSTANCIA = "
    LOWER(tit_nombre) LIKE '%habilidad%'
    OR LOWER(tit_nombre) LIKE '%certificado%'
    OR LOWER(tit_nombre) LIKE '%adeudo%'
";

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar colegiados (con su acceso al portal y habilitación)
        |--------------------------------------------------------------------------
        */

        case 'listar_colegiados':
            $sql = '
                SELECT
                    c.col_id, c.col_nro_registro_cpp,
                    p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                    eh.esthab_nombre,
                    u.usu_id
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
                LEFT JOIN usuario u ON u.per_id = c.per_id
                ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
            ';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $nombreCompleto = trim(
                    ($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? '')
                );

                if ($nombreCompleto === ',') {
                    $nombreCompleto = 'colegiado #' . $f['col_id'];
                }

                $data[] = [
                    'col_id' => (int) $f['col_id'],
                    'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                    'nombre_colegiado' => $nombreCompleto,
                    'esthab_nombre' => trim((string) ($f['esthab_nombre'] ?? '')) ?: 'Sin estado',
                    'tiene_usuario' => $f['usu_id'] !== null,
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: tipos de constancia disponibles
        |--------------------------------------------------------------------------
        */

        case 'catalogos':
            $tipos = $pdo->query('
                SELECT tit_id, tit_nombre, tit_monto
                FROM TIPO_TRAMITE
                WHERE (' . FILTRO_TIPOS_CONSTANCIA . ') AND tit_estado = 1
                ORDER BY tit_nombre ASC
            ')->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(
                ['ok' => true, 'data' => ['tipos' => $tipos]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: generar (crea el trámite ya aprobado)
        |--------------------------------------------------------------------------
        */

        case 'generar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $colId = (int) ($input['col_id'] ?? 0);
            $titId = (int) ($input['tit_id'] ?? 0);
            $observacion = trim((string) ($input['observacion'] ?? ''));

            $errores = [];

            $stmtColegiado = $pdo->prepare('
                SELECT c.col_id, c.esthab_id, eh.esthab_abreviatura, u.usu_id,
                       p.per_nombres, p.per_ape_paterno, p.per_ape_materno
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
                LEFT JOIN usuario u ON u.per_id = c.per_id
                WHERE c.col_id = ?
                LIMIT 1
            ');
            $stmtColegiado->execute([$colId]);
            $colegiado = $stmtColegiado->fetch(PDO::FETCH_ASSOC);

            if ($colId <= 0 || !$colegiado) {
                $errores['col_id'] = 'Selecciona un colegiado válido.';
            }

            /*
             * TEMPORAL (a pedido de Junior): antes se exigía que el colegiado
             * tuviera cuenta de acceso (usu_id) y aquí se rechazaba con
             * "Este colegiado no tiene una cuenta de acceso al portal ...".
             * Por ahora se permite emitir sin cuenta (tra_usuario_id acepta
             * NULL); el colegiado solo podrá descargarla cuando tenga una.
             * Para volver a exigirla: `elseif ($colegiado['usu_id'] === null)`
             * arriba, con ese mensaje en $errores['col_id'].
             */

            $stmtTipo = $pdo->prepare('
                SELECT tit_id, tit_nombre, tit_monto FROM TIPO_TRAMITE
                WHERE tit_id = ? AND (' . FILTRO_TIPOS_CONSTANCIA . ') AND tit_estado = 1
                LIMIT 1
            ');
            $stmtTipo->execute([$titId]);
            $tipo = $stmtTipo->fetch(PDO::FETCH_ASSOC);

            if ($titId <= 0 || !$tipo) {
                $errores['tit_id'] = 'Selecciona un tipo de constancia válido.';
            } elseif (!isset($errores['col_id'])) {
                // Art. 94 del Estatuto: la habilitación se pierde por
                // sanción/deuda -- no tendría sentido emitir un
                // "Certificado de habilidad" a alguien que no está
                // habilitado, sería un documento falso.
                $esHabilidad = str_contains(mb_strtolower((string) $tipo['tit_nombre'], 'UTF-8'), 'habilidad')
                    || str_contains(mb_strtolower((string) $tipo['tit_nombre'], 'UTF-8'), 'certificado');
                $esNoAdeudo = str_contains(mb_strtolower((string) $tipo['tit_nombre'], 'UTF-8'), 'adeudo');

                if ($esNoAdeudo) {
                    $esHabilidad = false;
                }

                if ($esHabilidad && (string) ($colegiado['esthab_abreviatura'] ?? '') !== 'HAB') {
                    $errores['tit_id'] = 'Este colegiado no está habilitado; no se le puede emitir un Certificado de habilidad.';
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

            $nombreCompleto = trim(
                ($colegiado['per_nombres'] ?? '') . ' ' . ($colegiado['per_ape_paterno'] ?? '') . ' ' . ($colegiado['per_ape_materno'] ?? '')
            );

            $comentario = 'Generado directamente en oficina por el administrador.';

            if ($observacion !== '') {
                $comentario .= ' Observación: ' . $observacion;
            }

            $stmt = $pdo->prepare('
                INSERT INTO tramite (
                    tra_usuario_id, tra_tipo_tramite_id, tra_titulo, tra_descripcion,
                    tra_costo, tra_estado, tra_comentarios, tra_fecha_creacion, tra_fecha_actualizacion
                ) VALUES (?, ?, ?, ?, ?, \'Aprobados\', ?, NOW(), NOW())
            ');
            $stmt->execute([
                $colegiado['usu_id'],
                $titId,
                $tipo['tit_nombre'] . ' - ' . $nombreCompleto,
                '[' . $tipo['tit_nombre'] . ']',
                $tipo['tit_monto'],
                $comentario,
            ]);

            $traId = (int) $pdo->lastInsertId();

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Constancia generada y aprobada. El colegiado ya puede descargarla desde su portal.',
                    'data' => ['tra_id' => $traId, 'tipo' => $tipo['tit_nombre']],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Generar constancias: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Generar constancias: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
