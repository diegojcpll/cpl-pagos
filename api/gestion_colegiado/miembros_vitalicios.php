<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';
// $basePath ya queda disponible como global por la cadena de requires de
// auth.php (que a su vez incluye config/basePath.php) -- se usa más abajo
// para anteponerlo a las rutas de documentos subidos.

/*
|--------------------------------------------------------------------------
| Configuración de la respuesta
|--------------------------------------------------------------------------
*/

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| Validar sesión administrativa
|--------------------------------------------------------------------------
*/

if (!isLoggedIn()) {
    http_response_code(401);

    echo json_encode(
        ['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

$action = trim((string) ($_REQUEST['action'] ?? ''));

// La acción "exportar" valida el permiso por separado más abajo porque,
// a diferencia de las demás, no responde JSON sino un archivo CSV.
if (in_array($action, ['listar'], true) && !hasPermission('miembros_vitalicios', 'view')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para ver esta información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (in_array($action, ['actualizar', 'subir_documento'], true) && !hasPermission('miembros_vitalicios', 'edit')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para revisar solicitudes de colegiados.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ID de la categoría "Vitalicio" -- se resuelve por nombre en vez de
// asumir un id fijo, para no romper si alguna vez cambia el orden de
// inserción de CATEGORIA.
function idCategoriaVitalicio(PDO $pdo): ?int
{
    static $id = null;

    if ($id === null) {
        $stmt = $pdo->query("SELECT cat_id FROM categoria WHERE LOWER(cat_nombre) = 'vitalicio' LIMIT 1");
        $valor = $stmt->fetchColumn();
        $id = $valor !== false ? (int) $valor : 0;
    }

    return $id > 0 ? $id : null;
}

// Edad cumplida a partir de la fecha de nacimiento (null si no se conoce).
function calcularEdad(?string $fechaNacimiento): ?int
{
    if (!$fechaNacimiento) {
        return null;
    }

    try {
        $nacimiento = new DateTime($fechaNacimiento);
        $hoy = new DateTime('today');

        if ($nacimiento > $hoy) {
            return null;
        }

        return (int) $nacimiento->diff($hoy)->y;
    } catch (\Throwable $e) {
        return null;
    }
}

// Órganos que, según el Estatuto, intervienen en calificar/aprobar
// expedientes de los colegiados (Comisión Calificadora, Consejo
// Directivo Departamental y Nacional). "Decanato" no existe como
// órgano en el Estatuto -- el Decano es un cargo, no una instancia
// de aprobación aparte.
const ORGANOS_APROBACION_VITALICIO = [
    'Comisión Calificadora',
    'Consejo Directivo Departamental',
    'Consejo Directivo Nacional',
];

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |----------------------------------------------------------------
        | GET: listar colegiados con su categoría/estado y su solicitud
        |----------------------------------------------------------------
        */

        case 'listar':
            $catVitalicioId = idCategoriaVitalicio($pdo);

            // Esta pantalla es para revisar/aprobar la condición de Miembro
            // Vitalicio (Art. 17: 70 años cumplidos) -- no es un listado
            // general de colegiados. Antes traía a los 297 sin filtrar (el
            // profe pidió corregirlo): solo deben aparecer los que YA son
            // Vitalicio (para consultar su ficha) o los que YA cumplen el
            // requisito de edad pero todavía no tienen la categoría (para
            // poder revisar su solicitud). Un colegiado de 50-60 años, sin
            // decir, no pertenece a esta lista todavía.
            $condicionesElegibilidad = ['TIMESTAMPDIFF(YEAR, p.per_fecha_nacimiento, CURDATE()) >= 70'];
            $paramsListar = [];

            if ($catVitalicioId !== null) {
                $condicionesElegibilidad[] = 'col.cat_id = ?';
                $paramsListar[] = $catVitalicioId;
            }

            $sql = '
                SELECT
                    col.col_id,
                    col.per_id,
                    col.col_nro_registro_cpp,
                    col.col_fecha_registro,
                    col.cat_id,
                    cat.cat_nombre,
                    col.col_fecha_vitalicio,
                    col.col_resolucion_vitalicio,
                    col.col_documento_ruta,
                    col.col_documento_nombre,
                    col.col_estado_solicitud_vitalicio,
                    col.col_observacion_vitalicio,
                    col.col_aprobado_por,
                    p.per_nro_dociden,
                    p.per_ape_paterno,
                    p.per_ape_materno,
                    p.per_nombres,
                    p.per_email,
                    p.per_telefono,
                    p.per_celular,
                    p.per_fecha_nacimiento,
                    COALESCE(deuda_cuota.saldo, 0) AS deuda_cuota_ordinaria
                FROM colegiado col
                LEFT JOIN persona p ON p.per_id = col.per_id
                LEFT JOIN categoria cat ON cat.cat_id = col.cat_id
                LEFT JOIN (
                    SELECT d.per_id, SUM(d.deu_saldo) AS saldo
                    FROM deuda d
                    INNER JOIN concepto_cobro cc ON cc.conc_id = d.conc_id
                    WHERE cc.conc_codigo = \'COL-CUO-ORDI\'
                    GROUP BY d.per_id
                ) deuda_cuota ON deuda_cuota.per_id = p.per_id
                WHERE (' . implode(' OR ', $condicionesElegibilidad) . ')
                ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
            ';

            $stmtListar = $pdo->prepare($sql);
            $stmtListar->execute($paramsListar);
            $filas = $stmtListar->fetchAll(PDO::FETCH_ASSOC);

            $colegiados = [];

            foreach ($filas as $fila) {
                $nombreCompleto = trim(
                    (string) ($fila['per_nombres'] ?? '') . ' '
                    . (string) ($fila['per_ape_paterno'] ?? '') . ' '
                    . (string) ($fila['per_ape_materno'] ?? '')
                );

                $fechaNacimiento = $fila['per_fecha_nacimiento'] ?? null;
                $edad = calcularEdad($fechaNacimiento);
                $deudaCuota = (float) ($fila['deuda_cuota_ordinaria'] ?? 0);
                $alDia = $deudaCuota <= 0;
                $esVitalicio = $catVitalicioId !== null && (int) $fila['cat_id'] === $catVitalicioId;
                $documentoRuta = trim((string) ($fila['col_documento_ruta'] ?? ''));

                $colegiados[] = [
                    'id' => (int) $fila['col_id'],
                    'per_id' => (int) $fila['per_id'],
                    'dni' => trim((string) ($fila['per_nro_dociden'] ?? '')),
                    'nombre' => $nombreCompleto !== '' ? $nombreCompleto : '(Sin nombre registrado)',
                    'nro_registro_cpp' => trim((string) ($fila['col_nro_registro_cpp'] ?? '')),
                    'fecha_registro' => $fila['col_fecha_registro'] ?? null,
                    'email' => trim((string) ($fila['per_email'] ?? '')),
                    'telefono' => trim((string) ($fila['per_telefono'] ?? '')),
                    'celular' => trim((string) ($fila['per_celular'] ?? '')),
                    'fecha_nacimiento' => $fechaNacimiento,
                    'edad' => $edad,
                    'cat_id' => (int) $fila['cat_id'],
                    'categoria' => trim((string) ($fila['cat_nombre'] ?? 'Sin categoría')),
                    'es_vitalicio' => $esVitalicio,
                    'deuda_cuota_ordinaria' => $deudaCuota,
                    'al_dia_cotizaciones' => $alDia,
                    // Cumple el requisito de edad del Art. 17 (70 años) --
                    // null si no se conoce la fecha de nacimiento, para que
                    // el frontend lo distinga de "no cumple".
                    'cumple_edad_vitalicio' => $edad === null ? null : $edad >= 70,

                    // ── Solicitud de Miembro Vitalicio (Art. 17) ──
                    'documento_ruta' => $documentoRuta !== '' ? ($basePath . $documentoRuta) : '',
                    'documento_nombre' => trim((string) ($fila['col_documento_nombre'] ?? '')),
                    'estado_solicitud' => trim((string) ($fila['col_estado_solicitud_vitalicio'] ?? '')) ?: 'pendiente',
                    'observacion' => trim((string) ($fila['col_observacion_vitalicio'] ?? '')),
                    'documento_aprobacion' => trim((string) ($fila['col_resolucion_vitalicio'] ?? '')),
                    'aprobado_por' => trim((string) ($fila['col_aprobado_por'] ?? '')),
                    'fecha_resolucion' => $fila['col_fecha_vitalicio'] ?? null,
                ];
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Colegiados obtenidos correctamente.',
                    'data' => $colegiados,
                    'total' => count($colegiados),
                    'organos_aprobacion' => ORGANOS_APROBACION_VITALICIO,
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |----------------------------------------------------------------
        | POST (multipart): subir el documento presentado por el colegiado
        |----------------------------------------------------------------
        */

        case 'subir_documento':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if (empty($_FILES['documento']) || $_FILES['documento']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'No se recibió ningún archivo.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $archivo = $_FILES['documento'];
            $extension = strtolower(pathinfo((string) $archivo['name'], PATHINFO_EXTENSION));
            $permitidas = ['pdf', 'jpg', 'jpeg', 'png'];

            if (!in_array($extension, $permitidas, true)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Formato no permitido. Sube un PDF, JPG o PNG.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($archivo['size'] > 8 * 1024 * 1024) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El archivo supera los 8MB permitidos.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $carpeta = dirname(__DIR__, 2) . '/assets/uploads/miembros_vitalicios/';

            if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true) && !is_dir($carpeta)) {
                http_response_code(500);
                echo json_encode(['ok' => false, 'msg' => 'No se pudo preparar la carpeta de destino.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nombreArchivo = 'solicitud_' . uniqid() . '.' . $extension;
            $rutaDestino = $carpeta . $nombreArchivo;

            if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
                http_response_code(500);
                echo json_encode(['ok' => false, 'msg' => 'No se pudo guardar el archivo en el servidor.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $rutaRelativa = '/assets/uploads/miembros_vitalicios/' . $nombreArchivo;

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Documento subido correctamente.',
                    'data' => [
                        // $basePath ya viene con el prefijo del sitio (ej.
                        // "/CPL"); el front lo abre tal cual en una pestaña
                        // nueva.
                        'ruta' => $basePath . $rutaRelativa,
                        'ruta_relativa' => $rutaRelativa,
                        'nombre' => trim((string) $archivo['name']),
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |----------------------------------------------------------------
        | POST: aprobar o rechazar la solicitud de Miembro Vitalicio
        |----------------------------------------------------------------
        */

        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $colId = (int) ($input['col_id'] ?? 0);
            $decision = trim((string) ($input['decision'] ?? '')); // 'aprobado' | 'rechazado'
            $fechaNacimiento = trim((string) ($input['per_fecha_nacimiento'] ?? ''));
            $documentoAprobacion = trim((string) ($input['documento_aprobacion'] ?? ''));
            $aprobadoPor = trim((string) ($input['aprobado_por'] ?? ''));
            $observacion = trim((string) ($input['observacion'] ?? ''));
            $fechaResolucionInput = trim((string) ($input['fecha_resolucion'] ?? ''));
            $documentoRutaRelativa = trim((string) ($input['documento_ruta_relativa'] ?? ''));
            $documentoNombre = trim((string) ($input['documento_nombre'] ?? ''));

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado seleccionado no es válido.', 'errors' => ['col_id' => 'No se recibió un identificador válido.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if (!in_array($decision, ['aprobado', 'rechazado'], true)) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Indica si la solicitud se aprueba o se rechaza.', 'errors' => ['decision' => 'Decisión no válida.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // El colegiado debe existir.
            $stmtColegiado = $pdo->prepare('SELECT col_id, per_id FROM colegiado WHERE col_id = ? LIMIT 1');
            $stmtColegiado->execute([$colId]);
            $colegiado = $stmtColegiado->fetch(PDO::FETCH_ASSOC);

            if (!$colegiado) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Validar formato de fecha de nacimiento, si se envió.
            $fechaNacimientoSql = null;

            if ($fechaNacimiento !== '') {
                $fecha = DateTime::createFromFormat('Y-m-d', $fechaNacimiento);

                if (!$fecha || $fecha->format('Y-m-d') !== $fechaNacimiento) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'La fecha de nacimiento no es válida.', 'errors' => ['per_fecha_nacimiento' => 'Usa el formato AAAA-MM-DD.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                if ($fecha > new DateTime('today')) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'La fecha de nacimiento no puede ser futura.', 'errors' => ['per_fecha_nacimiento' => 'Revisa la fecha ingresada.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                $fechaNacimientoSql = $fechaNacimiento;
            }

            // Quién aprueba/rechaza es obligatorio en ambos casos -- toda
            // decisión sobre la solicitud debe quedar atribuida a un
            // órgano (Comisión Calificadora / Consejo Directivo
            // Departamental / Consejo Directivo Nacional).
            if ($aprobadoPor === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Selecciona qué órgano toma la decisión.', 'errors' => ['aprobado_por' => 'Este campo es obligatorio.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $catVitalicioId = idCategoriaVitalicio($pdo);

            if ($decision === 'aprobado') {
                // Art. 17 del Estatuto: 70 años + al día en cotizaciones +
                // documento/resolución que lo sustente.
                $edad = calcularEdad($fechaNacimientoSql);

                if ($edad === null) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'Para aprobar la solicitud se necesita la fecha de nacimiento del colegiado (Art. 17: exige 70 años cumplidos).', 'errors' => ['per_fecha_nacimiento' => 'Ingresa la fecha de nacimiento.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                if ($edad < 70) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => "El colegiado tiene {$edad} años. El Art. 17 del Estatuto exige 70 años cumplidos para aprobar la condición de Miembro Vitalicio.", 'errors' => ['per_fecha_nacimiento' => 'No cumple el requisito de edad.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                $stmtDeuda = $pdo->prepare("
                    SELECT COALESCE(SUM(d.deu_saldo), 0)
                    FROM deuda d
                    INNER JOIN concepto_cobro cc ON cc.conc_id = d.conc_id
                    WHERE cc.conc_codigo = 'COL-CUO-ORDI' AND d.per_id = ?
                ");
                $stmtDeuda->execute([(int) $colegiado['per_id']]);
                $deudaCuota = (float) $stmtDeuda->fetchColumn();

                if ($deudaCuota > 0) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'El colegiado tiene cuotas ordinarias pendientes. El Art. 17 exige estar al día en las cotizaciones para aprobar la condición de Miembro Vitalicio.', 'errors' => ['decision' => 'No está al día en sus cotizaciones.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                if ($documentoAprobacion === '') {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'Indica el documento de aprobación (ej. el artículo del Estatuto y/o el N.° de resolución).', 'errors' => ['documento_aprobacion' => 'Este campo es obligatorio para aprobar.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                if ($catVitalicioId === null) {
                    http_response_code(500);
                    echo json_encode(['ok' => false, 'msg' => 'No se encontró la categoría "Vitalicio" en el catálogo.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }
            } else {
                // Rechazar: se exige al menos la observación, como
                // sustento de por qué no procede la solicitud.
                if ($observacion === '') {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'Ingresa una observación indicando el motivo del rechazo.', 'errors' => ['observacion' => 'Este campo es obligatorio para rechazar.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }
            }

            $fechaResolucionSql = $fechaResolucionInput !== '' ? $fechaResolucionInput : (new DateTime('today'))->format('Y-m-d');

            $pdo->beginTransaction();

            try {
                if ($fechaNacimientoSql !== null) {
                    $stmtPersona = $pdo->prepare('UPDATE persona SET per_fecha_nacimiento = ? WHERE per_id = ?');
                    $stmtPersona->execute([$fechaNacimientoSql, (int) $colegiado['per_id']]);
                }

                $sqlUpdate = '
                    UPDATE colegiado
                    SET
                        col_documento_ruta = ?,
                        col_documento_nombre = ?,
                        col_estado_solicitud_vitalicio = ?,
                        col_observacion_vitalicio = ?,
                        col_resolucion_vitalicio = ?,
                        col_aprobado_por = ?,
                        col_fecha_vitalicio = ?
                ';
                $params = [
                    $documentoRutaRelativa !== '' ? $documentoRutaRelativa : null,
                    $documentoNombre !== '' ? $documentoNombre : null,
                    $decision,
                    $observacion !== '' ? $observacion : null,
                    $documentoAprobacion !== '' ? $documentoAprobacion : null,
                    $aprobadoPor,
                    $fechaResolucionSql,
                ];

                if ($decision === 'aprobado') {
                    $sqlUpdate .= ', cat_id = ?';
                    $params[] = $catVitalicioId;
                }

                $sqlUpdate .= ' WHERE col_id = ?';
                $params[] = $colId;

                $pdo->prepare($sqlUpdate)->execute($params);

                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $decision === 'aprobado'
                        ? 'Solicitud aprobada: el colegiado queda acreditado como Miembro Vitalicio.'
                        : 'Solicitud rechazada correctamente.',
                    'data' => ['id' => $colId, 'decision' => $decision],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |----------------------------------------------------------------
        | GET: exportar a CSV (respeta los filtros de la vista actual)
        |----------------------------------------------------------------
        */

        case 'exportar':
            if (!hasPermission('miembros_vitalicios', 'export')) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para exportar esta información.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $busqueda = trim((string) ($_GET['q'] ?? ''));
            $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));

            // Misma regla de elegibilidad que la acción "listar": la
            // exportación tiene que reflejar exactamente lo que se ve en
            // pantalla, no los 297 colegiados sin filtrar.
            $catVitalicioIdExport = idCategoriaVitalicio($pdo);
            $condicionesElegibilidadExport = ['TIMESTAMPDIFF(YEAR, p.per_fecha_nacimiento, CURDATE()) >= 70'];

            $where = ['1=1'];
            $params = [];

            if ($busqueda !== '') {
                $where[] = "(p.per_nombres LIKE ? OR p.per_ape_paterno LIKE ? OR p.per_ape_materno LIKE ? OR p.per_nro_dociden LIKE ?)";
                array_push($params, "%{$busqueda}%", "%{$busqueda}%", "%{$busqueda}%", "%{$busqueda}%");
            }

            if ($estadoFiltro !== '') {
                $where[] = 'col.cat_id = ?';
                $params[] = (int) $estadoFiltro;
            }

            if ($catVitalicioIdExport !== null) {
                $condicionesElegibilidadExport[] = 'col.cat_id = ?';
            }

            $where[] = '(' . implode(' OR ', $condicionesElegibilidadExport) . ')';

            if ($catVitalicioIdExport !== null) {
                $params[] = $catVitalicioIdExport;
            }

            $sql = '
                SELECT
                    p.per_nro_dociden,
                    p.per_nombres,
                    p.per_ape_paterno,
                    p.per_ape_materno,
                    cat.cat_nombre,
                    p.per_fecha_nacimiento,
                    p.per_email,
                    p.per_celular,
                    col.col_estado_solicitud_vitalicio,
                    col.col_aprobado_por,
                    col.col_fecha_vitalicio,
                    col.col_resolucion_vitalicio
                FROM colegiado col
                LEFT JOIN persona p ON p.per_id = col.per_id
                LEFT JOIN categoria cat ON cat.cat_id = col.cat_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=miembros_vitalicios_' . date('dmY') . '.csv');

            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($output, ['DNI/Doc.', 'Nombres', 'Apellido Paterno', 'Apellido Materno', 'Estado', 'Fecha de nacimiento', 'Email', 'Celular', 'Estado solicitud', 'Aprobado por', 'Fecha resolución', 'Documento de aprobación']);

            foreach ($filas as $fila) {
                fputcsv($output, [
                    $fila['per_nro_dociden'],
                    $fila['per_nombres'],
                    $fila['per_ape_paterno'],
                    $fila['per_ape_materno'],
                    $fila['cat_nombre'],
                    $fila['per_fecha_nacimiento'],
                    $fila['per_email'],
                    $fila['per_celular'],
                    $fila['col_estado_solicitud_vitalicio'],
                    $fila['col_aprobado_por'],
                    $fila['col_fecha_vitalicio'],
                    $fila['col_resolucion_vitalicio'],
                ]);
            }

            fclose($output);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Miembros Vitalicios: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Miembros Vitalicios: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
