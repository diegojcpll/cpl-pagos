<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| No es un catálogo nuevo: TIPO_TRAMITE ya existe y ya se administra en
| Portal web > Configuración > "Tipo de trámites" (nombre/grupo/monto).
| Pero la columna tit_numero_descargas -- el máximo de veces que un
| colegiado puede descargar SU constancia ya generada (la usan
| portal-colegiado/habilidad/index.php y constancia_pdf.php) -- no tiene
| ninguna pantalla que la edite; solo existe como valor "de fábrica" en
| la BD. Esta página cubre exactamente eso, sin duplicar los campos que
| "Tipo de trámites" ya administra.
|
| Mismo patrón que api/gestion_colegiado/categorias.php (la referencia
| de arquitectura): solo isLoggedIn(), sin hasPermission() todavía (este
| grupo de Colegiatura > Administrar no lo usa aún).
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
| Filtro de tipos de trámite "de constancia"
|--------------------------------------------------------------------------
|
| Replica EXACTAMENTE la lógica de enrutamiento de
| portal-colegiado/habilidad/constancia_pdf.php (líneas ~92-99): un
| trámite produce una constancia descargable si su nombre contiene
| "habilidad", "certificado" o "adeudo". Otros tipos (ej. "Colegiatura",
| que es un expediente de incorporación, no un documento estampado) no
| entran aquí -- así esta pantalla nunca puede tocar un tipo de trámite
| que no le pertenece.
*/

const FILTRO_TIPOS_CONSTANCIA = "
    LOWER(tit_nombre) LIKE '%habilidad%'
    OR LOWER(tit_nombre) LIKE '%certificado%'
    OR LOWER(tit_nombre) LIKE '%adeudo%'
";

function tipoDocumentoConstancia(string $nombre): string
{
    $nombreLower = mb_strtolower($nombre, 'UTF-8');

    if (strpos($nombreLower, 'adeudo') !== false) {
        return 'Constancia de no adeudo';
    }

    if (strpos($nombreLower, 'habilidad') !== false || strpos($nombreLower, 'certificado') !== false) {
        return 'Constancia de habilidad';
    }

    return 'Constancia';
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar los tipos de trámite que generan una constancia
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT tit_id, tit_nombre, tit_monto, tit_numero_descargas, tit_estado
                FROM TIPO_TRAMITE
                WHERE (' . FILTRO_TIPOS_CONSTANCIA . ')
                ORDER BY tit_nombre ASC
            ';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $data[] = [
                    'tit_id' => (int) $f['tit_id'],
                    'tit_nombre' => (string) $f['tit_nombre'],
                    'tipo_documento' => tipoDocumentoConstancia((string) $f['tit_nombre']),
                    'tit_monto' => number_format((float) $f['tit_monto'], 2, '.', ''),
                    'tit_numero_descargas' => (int) $f['tit_numero_descargas'],
                    'tit_estado' => (int) $f['tit_estado'],
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Configuración obtenida.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar el número de descargas permitidas
        |--------------------------------------------------------------------------
        */

        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $titId = (int) ($input['tit_id'] ?? 0);
            $numeroDescargasRaw = $input['tit_numero_descargas'] ?? null;

            $errores = [];

            // Se busca dentro del mismo subconjunto que 'listar' -- así
            // este endpoint no puede modificar un tipo de trámite ajeno
            // a las constancias (ej. "Colegiatura") aunque alguien
            // manipule el tit_id enviado.
            $stmtExiste = $pdo->prepare('
                SELECT tit_id FROM TIPO_TRAMITE
                WHERE tit_id = ? AND (' . FILTRO_TIPOS_CONSTANCIA . ')
                LIMIT 1
            ');
            $stmtExiste->execute([$titId]);

            if ($titId <= 0 || !$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                $errores['tit_id'] = 'El tipo de constancia seleccionado no es válido.';
            }

            if (!is_numeric($numeroDescargasRaw) || (int) $numeroDescargasRaw != $numeroDescargasRaw || (int) $numeroDescargasRaw < 0) {
                $errores['tit_numero_descargas'] = 'Ingresa un número entero de 0 a más.';
            }

            if (!empty($errores)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $numeroDescargas = (int) $numeroDescargasRaw;

            $pdo->prepare('UPDATE TIPO_TRAMITE SET tit_numero_descargas = ? WHERE tit_id = ?')
                ->execute([$numeroDescargas, $titId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Configuración actualizada correctamente.'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Configuración de constancias: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Configuración de constancias: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
