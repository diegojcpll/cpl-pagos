<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Configuración de constancias
|--------------------------------------------------------------------------
|
| No es un catálogo nuevo: TIPO_TRAMITE ya existe y ya se administra en
| Portal web > Configuración > "Tipo de trámites" (nombre/grupo/monto).
| Esta pantalla cubre solo tit_numero_descargas -- el máximo de veces que
| un colegiado puede descargar su constancia ya generada -- sin duplicar
| los campos que "Tipo de trámites" ya administra.
|
| Arquitectura por capas (Controller -> Service -> Repository, con DTO
| aparte), mismo patrón que api/gestion_colegiado/categorias.php. El
| filtro de qué tipos de trámite cuentan como "constancia" vive en
| ConfigConstanciaRepository y replica exactamente la lógica de
| portal-colegiado/habilidad/constancia_pdf.php.
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../app/autoload.php';

use App\Colegiatura\Repositories\ConfigConstanciaRepository;
use App\Colegiatura\Services\ConfigConstanciaService;
use App\Shared\ValidationException;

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

try {
    $servicio = new ConfigConstanciaService(new ConfigConstanciaRepository(DB::connect()));

    switch ($action) {
        case 'listar':
            $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

            echo json_encode(
                ['ok' => true, 'msg' => 'Configuración obtenida.', 'data' => $datos, 'total' => count($datos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $servicio->actualizar((int) ($input['tit_id'] ?? 0), $input['tit_numero_descargas'] ?? null);

            echo json_encode(
                ['ok' => true, 'msg' => 'Configuración actualizada correctamente.'],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (ValidationException $error) {
    http_response_code(422);
    echo json_encode(
        ['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (PDOException $error) {
    error_log('Error de base de datos en Configuración de constancias: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Configuración de constancias: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
