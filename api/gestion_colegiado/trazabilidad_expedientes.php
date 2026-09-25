<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Trazabilidad de expedientes (Colegiatura > Incorporación)
|--------------------------------------------------------------------------
| El "expediente" es TRAMITE_COLEGIATURA (no existe ninguna tabla
| EXPEDIENTE aparte). Las etapas procesales viven en la tabla nueva
| tramite_colegiatura_etapa (ver extra_sql/adicional16_trazabilidad_expedientes.sql),
| que nace vacía: no hay datos de siembra ficticios.
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';

date_default_timezone_set('America/Lima');

requireApiColegiatura('trazabilidad_expedientes');

$action = trim((string) ($_REQUEST['action'] ?? 'listar'));

const ETAPAS_VALIDAS = [
    'Mesa de Partes',
    'Comisión Calificadora',
    'Notificación',
    'Dictamen Final',
    'Derivación al Consejo Nacional',
];

const ESTADOS_ETAPA_VALIDOS = ['Completado', 'En trámite', 'Observado'];

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: Relación general de expedientes (TRAMITE_COLEGIATURA + tramite)
        |--------------------------------------------------------------------------
        */
        case 'listar':
            $sql = "
                SELECT
                    tc.tc_id AS id,
                    TRIM(CONCAT(tc.per_ape_paterno, ' ', tc.per_ape_materno, ', ', tc.per_nombres)) AS postulante,
                    CONCAT('CPL-', COALESCE(YEAR(t.tra_fecha_creacion), YEAR(CURRENT_DATE)), '-', LPAD(tc.tc_id, 4, '0')) AS nro_expediente,
                    DATE_FORMAT(t.tra_fecha_creacion, '%d/%m/%Y') AS fecha_ingreso_format,
                    COALESCE(t.tra_estado, 'Pendiente') AS estado,
                    CASE WHEN t.tra_fecha_creacion IS NOT NULL THEN DATEDIFF(CURRENT_DATE, t.tra_fecha_creacion) ELSE NULL END AS dias_tramite
                FROM TRAMITE_COLEGIATURA tc
                LEFT JOIN tramite t ON t.tra_id = tc.tra_id
                ORDER BY t.tra_fecha_creacion DESC, tc.tc_id DESC
            ";
            $expedientes = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(
                ['ok' => true, 'msg' => 'Expedientes obtenidos correctamente.', 'data' => $expedientes, 'total' => count($expedientes)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | GET: Historial cronológico inverso de etapas procesales
        |--------------------------------------------------------------------------
        */
        case 'obtener_trazabilidad':
            $tcId = (int) ($_REQUEST['tc_id'] ?? 0);
            if ($tcId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'ID de expediente no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmt = $pdo->prepare("
                SELECT
                    tce_etapa AS etapa,
                    DATE_FORMAT(tce_fecha_hora, '%d/%m/%Y %H:%i') AS fecha_hora,
                    tce_responsable AS responsable,
                    tce_accion AS accion_realizado,
                    tce_estado_etapa AS estado_etapa,
                    COALESCE(tce_documento, '') AS documento,
                    COALESCE(tce_archivo_url, '') AS archivo_url
                FROM tramite_colegiatura_etapa
                WHERE tc_id = ?
                ORDER BY tce_fecha_hora DESC, tce_id DESC
            ");
            $stmt->execute([$tcId]);
            $trazabilidad = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(
                ['ok' => true, 'msg' => 'Trazabilidad obtenida correctamente.', 'data' => $trazabilidad, 'total' => count($trazabilidad)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: Registrar una etapa procesal real (sin datos ficticios)
        |--------------------------------------------------------------------------
        */
        case 'crear':
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
                break;
            }

            $tcId = (int) ($_POST['tc_id'] ?? 0);
            $etapa = trim((string) ($_POST['tce_etapa'] ?? ''));
            $estadoEtapa = trim((string) ($_POST['tce_estado_etapa'] ?? ''));
            $responsable = trim((string) ($_POST['tce_responsable'] ?? ''));
            $accion = trim((string) ($_POST['tce_accion'] ?? ''));
            $fechaHora = trim((string) ($_POST['tce_fecha_hora'] ?? ''));
            $documento = trim((string) ($_POST['tce_documento'] ?? ''));
            $archivoUrl = trim((string) ($_POST['tce_archivo_url'] ?? ''));

            $errores = [];
            if ($tcId <= 0) {
                $errores[] = 'Expediente no válido.';
            }
            if (!in_array($etapa, ETAPAS_VALIDAS, true)) {
                $errores[] = 'Selecciona una etapa procesal válida.';
            }
            if (!in_array($estadoEtapa, ESTADOS_ETAPA_VALIDOS, true)) {
                $errores[] = 'Selecciona un estado de etapa válido.';
            }
            if ($responsable === '') {
                $errores[] = 'El responsable es obligatorio.';
            }
            if ($accion === '') {
                $errores[] = 'La acción realizada es obligatoria.';
            }
            $fechaHoraObj = $fechaHora !== '' ? DateTime::createFromFormat('Y-m-d\TH:i', $fechaHora) : false;
            if (!$fechaHoraObj) {
                $errores[] = 'La fecha y hora no es válida.';
            }
            if ($archivoUrl !== '' && filter_var($archivoUrl, FILTER_VALIDATE_URL) === false) {
                $errores[] = 'El enlace del documento no es una URL válida.';
            }

            if ($errores !== []) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => implode(' ', $errores)], JSON_UNESCAPED_UNICODE);
                break;
            }

            $existe = $pdo->prepare('SELECT tc_id FROM TRAMITE_COLEGIATURA WHERE tc_id = ?');
            $existe->execute([$tcId]);
            if (!$existe->fetchColumn()) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El expediente indicado no existe.'], JSON_UNESCAPED_UNICODE);
                break;
            }

            $usuId = $_SESSION['user']['id'] ?? null;

            $insert = $pdo->prepare('
                INSERT INTO tramite_colegiatura_etapa
                    (tc_id, tce_etapa, tce_estado_etapa, tce_responsable, tce_accion, tce_documento, tce_archivo_url, tce_fecha_hora, usu_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $insert->execute([
                $tcId,
                $etapa,
                $estadoEtapa,
                $responsable,
                $accion,
                $documento !== '' ? $documento : null,
                $archivoUrl !== '' ? $archivoUrl : null,
                $fechaHoraObj->format('Y-m-d H:i:s'),
                $usuId,
            ]);

            echo json_encode(['ok' => true, 'msg' => 'Etapa procesal registrada correctamente.'], JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.'], JSON_UNESCAPED_UNICODE);
    }
} catch (PDOException $error) {
    error_log('Error PDO en Trazabilidad de expedientes: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error de base de datos.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Trazabilidad de expedientes: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
