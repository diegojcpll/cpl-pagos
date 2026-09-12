<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| CDL_DATOS_GENERALES es un registro único (siempre 1 fila, el consejo
| departamental de este colegio) -- por eso este endpoint usa el mismo
| patrón "obtener/guardar" que ya usa api/configuracion.php para la
| misma tabla, en vez del patrón listar/crear/actualizar/eliminar de los
| mantenimientos con lista.
|
| IMPORTANTE -- división de campos con Identidad visual:
| api/configuracion.php (página "Identidad visual") ya lee y actualiza
| cdl_direccion_fiscal, cdl_email, cdl_telefono, cdl_celular,
| cdl_horario_atencion, cdl_logo_principal, cdl_logo_oscuro y
| cdl_favicon. Este endpoint NUNCA toca esas columnas -- solo gestiona
| la identidad legal/institucional del colegio: cdl_ruc,
| cdl_razon_social_sunat, cdl_nombre, cdl_registro_pj,
| cdl_fecha_fundacion y cdl_estado. Actualizar solo estas columnas (en
| vez de hacer SELECT * / UPDATE con todos los campos) evita que este
| formulario pise por accidente los datos de contacto o los logos que
| administra la otra página.
*/

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(
        ['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => null],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$action = trim((string) ($_REQUEST['action'] ?? ''));

$accionesPorPermiso = [
    'view' => ['obtener'],
    'edit' => ['guardar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('datos_generales_colegio', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => null],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: obtener los datos generales del colegio
        |--------------------------------------------------------------------------
        */

        case 'obtener':
            $fila = $pdo->query('
                SELECT cdl_id, cdl_ruc, cdl_razon_social_sunat, cdl_nombre, cdl_registro_pj, cdl_fecha_fundacion, cdl_estado
                FROM CDL_DATOS_GENERALES
                ORDER BY cdl_id ASC
                LIMIT 1
            ')->fetch(PDO::FETCH_ASSOC);

            $datos = null;

            if ($fila) {
                $estado = (string) ($fila['cdl_estado'] ?? '0');

                $datos = [
                    'id' => (int) $fila['cdl_id'],
                    'ruc' => trim((string) ($fila['cdl_ruc'] ?? '')),
                    'razonSocial' => trim((string) ($fila['cdl_razon_social_sunat'] ?? '')),
                    'nombre' => trim((string) ($fila['cdl_nombre'] ?? '')),
                    'registroPj' => trim((string) ($fila['cdl_registro_pj'] ?? '')),
                    'fechaFundacion' => $fila['cdl_fecha_fundacion'],
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Datos generales obtenidos correctamente.', 'data' => $datos],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: guardar los datos generales del colegio
        |--------------------------------------------------------------------------
        */

        case 'guardar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $ruc = trim((string) ($input['cdl_ruc'] ?? ''));
            $razonSocial = preg_replace('/\s+/u', ' ', trim((string) ($input['cdl_razon_social_sunat'] ?? ''))) ?? '';
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['cdl_nombre'] ?? ''))) ?? '';
            $registroPj = preg_replace('/\s+/u', ' ', trim((string) ($input['cdl_registro_pj'] ?? ''))) ?? '';
            $fechaFundacion = !empty($input['cdl_fecha_fundacion']) ? (string) $input['cdl_fecha_fundacion'] : null;
            $estado = !empty($input['cdl_estado']) ? '1' : '0';

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre del colegio es obligatorio.', 'errors' => ['cdl_nombre' => 'Ingresa el nombre del colegio.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['cdl_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            // El RUC peruano son siempre 11 dígitos -- se valida el formato
            // solo cuando se ingresa algo (el campo es opcional).
            if ($ruc !== '' && !preg_match('/^\d{11}$/', $ruc)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El RUC debe tener 11 dígitos numéricos.', 'errors' => ['cdl_ruc' => 'Ingresa un RUC válido de 11 dígitos.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($razonSocial, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La razón social ingresada es demasiado larga.', 'errors' => ['cdl_razon_social_sunat' => 'La razón social admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($registroPj, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El registro de personas jurídicas ingresado es demasiado largo.', 'errors' => ['cdl_registro_pj' => 'Admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActual = $pdo->query('SELECT cdl_id FROM CDL_DATOS_GENERALES ORDER BY cdl_id ASC LIMIT 1');
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if ($actual) {
                $stmtActualizar = $pdo->prepare('
                    UPDATE CDL_DATOS_GENERALES SET
                        cdl_ruc = ?, cdl_razon_social_sunat = ?, cdl_nombre = ?,
                        cdl_registro_pj = ?, cdl_fecha_fundacion = ?, cdl_estado = ?
                    WHERE cdl_id = ?
                ');
                $stmtActualizar->execute([$ruc, $razonSocial, $nombre, $registroPj, $fechaFundacion, $estado, $actual['cdl_id']]);
                $cdlId = (int) $actual['cdl_id'];
            } else {
                // No debería ocurrir en la práctica (ya existe 1 fila real),
                // pero se cubre el caso de una instalación nueva sin fila
                // todavía -- se crea solo con las columnas de este
                // formulario, dejando las de contacto/logos en su valor
                // por defecto hasta que se completen desde Identidad visual.
                $stmtCrear = $pdo->prepare('
                    INSERT INTO CDL_DATOS_GENERALES (cdl_ruc, cdl_razon_social_sunat, cdl_nombre, cdl_registro_pj, cdl_fecha_fundacion, cdl_estado)
                    VALUES (?, ?, ?, ?, ?, ?)
                ');
                $stmtCrear->execute([$ruc, $razonSocial, $nombre, $registroPj, $fechaFundacion, $estado]);
                $cdlId = (int) $pdo->lastInsertId();
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Datos generales del colegio actualizados correctamente.', 'data' => [
                    'id' => $cdlId,
                    'ruc' => $ruc,
                    'razonSocial' => $razonSocial,
                    'nombre' => $nombre,
                    'registroPj' => $registroPj,
                    'fechaFundacion' => $fechaFundacion,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Datos generales del colegio: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Datos generales del colegio: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
