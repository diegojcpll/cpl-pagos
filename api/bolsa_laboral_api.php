<?php
// api/bolsa_laboral.php
// API adaptada a la tabla OPORTUNIDAD_LABORAL

if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$authPath = __DIR__ . '/../config/auth.php';
if (file_exists($authPath)) {
    require_once $authPath;

    if (function_exists('requireLogin')) {
        requireLogin('/login_admin.php');
    }
}

$conexion = getConnection();
$projectRoot = dirname(__DIR__);

function setFlashBolsa(string $tipo, string $mensaje): void
{
    $_SESSION['flash_bolsa'] = [
        'tipo' => $tipo,
        'mensaje' => $mensaje,
    ];
}

function limpiarTexto(?string $texto): string
{
    return trim((string) $texto);
}

function normalizarFechaNullable(?string $fecha): ?string
{
    $fecha = limpiarTexto($fecha);

    if ($fecha === '') {
        return null;
    }

    $formatosPermitidos = [
        'Y-m-d\TH:i',
        'Y-m-d\TH:i:s',
        'Y-m-d H:i',
        'Y-m-d H:i:s',
        'Y-m-d',
    ];

    foreach ($formatosPermitidos as $formato) {
        $dt = DateTime::createFromFormat($formato, $fecha);
        $errores = DateTime::getLastErrors();

        if (
            $dt &&
            ($errores === false || ($errores['warning_count'] === 0 && $errores['error_count'] === 0))
        ) {
            return $dt->format('Y-m-d H:i:s');
        }
    }

    throw new RuntimeException('La fecha de finalización no es válida. Usa el formato YYYY-MM-DD HH:MM.');
}

function normalizarEstadoOL($estado): int
{
    $estado = limpiarTexto((string) $estado);

    if ($estado === '' || $estado === '1') {
        return 1;
    }

    if ($estado === '0') {
        return 0;
    }

    $estadoLower = function_exists('mb_strtolower')
        ? mb_strtolower($estado, 'UTF-8')
        : strtolower($estado);

    if ($estadoLower === 'activa' || $estadoLower === 'activo') {
        return 1;
    }

    if (
        $estadoLower === 'inactiva' ||
        $estadoLower === 'inactivo' ||
        $estadoLower === 'cerrada' ||
        $estadoLower === 'cerrado'
    ) {
        return 0;
    }

    throw new RuntimeException('El estado seleccionado no es válido.');
}

function actualizarOportunidadesVencidas(mysqli $conexion): void
{
    $sql = "UPDATE OPORTUNIDAD_LABORAL
            SET ol_estado = 0
            WHERE ol_fecha_finalizacion IS NOT NULL
              AND ol_fecha_finalizacion < CURDATE()
              AND ol_estado = 1";

    $conexion->query($sql);
}

function quiereJson(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

    return stripos($accept, 'application/json') !== false
        || strtolower($requestedWith) === 'xmlhttprequest'
        || isset($_GET['json']);
}

function obtenerRedirectSeguro(): string
{
    $redirect = $_POST['redirect_to'] ?? $_GET['redirect_to'] ?? '';
    $redirect = trim((string) $redirect);

    /*
     * Solo se acepta una ruta relativa que empiece con un único "/".
     * El chequeo anterior solo bloqueaba "http://"/"https://" y dejaba
     * pasar cualquier otra cosa tal cual al header Location — incluyendo
     * URLs protocol-relative ("//evil.com", que el navegador trata como
     * absoluta) o con otro esquema ("javascript:", "data:") — un open
     * redirect real si alguien manda un redirect_to manipulado.
     */
    $esRelativoSeguro = $redirect !== ''
        && $redirect[0] === '/'
        && !str_starts_with($redirect, '//')
        && !preg_match('#^/\\\\#', $redirect)
        && !preg_match('#^[a-zA-Z][a-zA-Z0-9+.\-]*:#', $redirect);

    if (!$esRelativoSeguro) {
        return '../portal-admin/gestion_contenido/bolsa_laboral.php';
    }

    return $redirect;
}

function responder(bool $ok, string $mensaje, array $extra = [], int $status = 200): void
{
    $_SESSION['flash_bolsa'] = [
        'tipo' => $ok ? 'success' : 'error',
        'mensaje' => $mensaje,
    ];

    $payload = array_merge([
        'ok' => $ok,
        'success' => $ok,
        'type' => $ok ? 'success' : 'error',
        'message' => $mensaje,
        'redirect' => obtenerRedirectSeguro(),
    ], $extra);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !quiereJson() && isset($_POST['redirect_to'])) {
        header('Location: ' . obtenerRedirectSeguro());
        exit;
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function validarPermiso(string $accionPermiso): void
{
    if (function_exists('hasPermission') && !hasPermission('bolsa_laboral', $accionPermiso)) {
        responder(false, 'No tienes permiso para realizar esta acción.', [], 403);
    }
}

function subirArchivo(array $inputNames, string $projectRoot, string $subcarpeta, array $extPermitidas, int $maxBytes, string $prefijo): ?string
{
    $inputEncontrado = null;

    foreach ($inputNames as $inputName) {
        if (isset($_FILES[$inputName]) && is_array($_FILES[$inputName])) {
            $inputEncontrado = $inputName;
            break;
        }
    }

    if ($inputEncontrado === null || $_FILES[$inputEncontrado]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $archivo = $_FILES[$inputEncontrado];

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir el archivo. Código: ' . $archivo['error']);
    }

    if ($archivo['size'] > $maxBytes) {
        throw new RuntimeException('El archivo supera el tamaño máximo permitido.');
    }

    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, $extPermitidas, true)) {
        throw new RuntimeException('Formato de archivo no permitido.');
    }

    if ($extension === 'pdf' && function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $archivo['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            throw new RuntimeException('El archivo debe ser un PDF válido.');
        }
    }

    $directorio = $projectRoot . '/' . trim($subcarpeta, '/');

    if (!is_dir($directorio)) {
        mkdir($directorio, 0777, true);
    }

    $nombre = $prefijo . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $rutaCompleta = $directorio . '/' . $nombre;

    if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
        throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
    }

    return trim($subcarpeta, '/') . '/' . $nombre;
}

function subirImagenOL(string $projectRoot): ?string
{
    return subirArchivo(
        ['ol_imagen', 'imagen', 'logo'],
        $projectRoot,
        'assets/uploads/oportunidad_laboral/imagenes',
        ['jpg', 'jpeg', 'png', 'webp'],
        2 * 1024 * 1024,
        'oportunidad_img'
    );
}

function subirArchivoOL(string $projectRoot): ?string
{
    return subirArchivo(
        ['ol_archivo', 'archivo_pdf', 'pdf', 'archivo'],
        $projectRoot,
        'assets/uploads/oportunidad_laboral/archivos',
        ['pdf'],
        50 * 1024 * 1024,
        'oportunidad_pdf'
    );
}

function eliminarArchivoSiExiste(?string $rutaRelativa, string $projectRoot): void
{
    if (!$rutaRelativa) {
        return;
    }

    $rutaRelativa = ltrim($rutaRelativa, '/');
    $rutaCompleta = $projectRoot . '/' . $rutaRelativa;

    if (is_file($rutaCompleta)) {
        @unlink($rutaCompleta);
    }
}

function listarOportunidades(mysqli $conexion): void
{
    validarPermiso('view');

    $busqueda = limpiarTexto($_GET['q'] ?? '');
    $filtroEstado = limpiarTexto($_GET['estado'] ?? '');
    $filtroTipo = limpiarTexto($_GET['tipo'] ?? $_GET['modalidad'] ?? '');
    $paginaActual = max(1, (int) ($_GET['pagina'] ?? 1));
    $porPagina = max(1, min(50, (int) ($_GET['por_pagina'] ?? 10)));

    $where = ['1 = 1'];
    $types = '';
    $params = [];

    if ($busqueda !== '') {
        $like = '%' . $busqueda . '%';
        $where[] = "(ol.ol_nombre LIKE ? OR ol.ol_descripcion LIKE ? OR ol.ol_ubicacion LIKE ? OR ol.ol_tipo LIKE ?)";
        $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);
    }

    if ($filtroEstado !== '') {
        $estadoInt = normalizarEstadoOL($filtroEstado);
        $where[] = "ol.ol_estado = ?";
        $types .= 'i';
        $params[] = $estadoInt;
    }

    if ($filtroTipo !== '') {
        $where[] = "ol.ol_tipo = ?";
        $types .= 's';
        $params[] = $filtroTipo;
    }

    $whereSql = implode(' AND ', $where);

    $sqlCount = "SELECT COUNT(*) AS total FROM OPORTUNIDAD_LABORAL ol WHERE $whereSql";
    $stmtCount = $conexion->prepare($sqlCount);

    if ($types !== '') {
        $stmtCount->bind_param($types, ...$params);
    }

    $stmtCount->execute();
    $resCount = $stmtCount->get_result();
    $total = (int) ($resCount->fetch_assoc()['total'] ?? 0);
    $stmtCount->close();

    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $paginaActual = min($paginaActual, $totalPaginas);
    $offset = ($paginaActual - 1) * $porPagina;

    $sql = "SELECT ol.*
            FROM OPORTUNIDAD_LABORAL ol
            WHERE $whereSql
            ORDER BY ol.ol_fecha_publicacion DESC, ol.ol_id DESC
            LIMIT ? OFFSET ?";

    $stmt = $conexion->prepare($sql);
    $typesListado = $types . 'ii';
    $paramsListado = $params;
    $paramsListado[] = $porPagina;
    $paramsListado[] = $offset;

    $stmt->bind_param($typesListado, ...$paramsListado);
    $stmt->execute();
    $res = $stmt->get_result();

    $oportunidades = [];

    while ($row = $res->fetch_assoc()) {
        $row['ol_id'] = (int) $row['ol_id'];
        $row['ol_destacado'] = (int) $row['ol_destacado'];
        $row['ol_estado'] = (int) $row['ol_estado'];
        $oportunidades[] = $row;
    }

    $stmt->close();

    responder(true, 'Listado obtenido correctamente.', [
        'data' => $oportunidades,
        'pagination' => [
            'total' => $total,
            'pagina_actual' => $paginaActual,
            'por_pagina' => $porPagina,
            'total_paginas' => $totalPaginas,
        ],
    ]);
}

function obtenerOportunidad(mysqli $conexion): void
{
    validarPermiso('view');

    $id = (int) ($_GET['id'] ?? $_GET['ol_id'] ?? 0);

    if ($id <= 0) {
        responder(false, 'ID de oportunidad laboral no válido.', [], 422);
    }

    $stmt = $conexion->prepare("SELECT * FROM OPORTUNIDAD_LABORAL WHERE ol_id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $oportunidad = $res->fetch_assoc();
    $stmt->close();

    if (!$oportunidad) {
        responder(false, 'No se encontró la oportunidad laboral.', [], 404);
    }

    $oportunidad['ol_id'] = (int) $oportunidad['ol_id'];
    $oportunidad['ol_destacado'] = (int) $oportunidad['ol_destacado'];
    $oportunidad['ol_estado'] = (int) $oportunidad['ol_estado'];

    responder(true, 'Oportunidad obtenida correctamente.', ['data' => $oportunidad]);
}

function guardarOportunidad(mysqli $conexion, string $projectRoot): void
{
    $accionFormulario = $_POST['accion'] ?? '';
    $oportunidadId = (int) ($_POST['ol_id'] ?? $_POST['oferta_id'] ?? 0);

    $esCrear = $accionFormulario === 'crear_oferta' || $accionFormulario === 'crear' || $oportunidadId <= 0;
    $esEditar = $accionFormulario === 'editar_oferta' || $accionFormulario === 'editar' || $oportunidadId > 0;

    if ($esCrear) {
        validarPermiso('create');
    } elseif ($esEditar) {
        validarPermiso('edit');
    }

    $nombre = limpiarTexto($_POST['ol_nombre'] ?? $_POST['titulo'] ?? '');
    $descripcion = limpiarTexto($_POST['ol_descripcion'] ?? $_POST['descripcion'] ?? '');
    $ubicacion = limpiarTexto($_POST['ol_ubicacion'] ?? $_POST['ubicacion'] ?? '');
    $tipo = limpiarTexto($_POST['ol_tipo'] ?? $_POST['tipo'] ?? $_POST['modalidad'] ?? '');
    $enlace = limpiarTexto($_POST['ol_enlace'] ?? $_POST['url_oficial'] ?? '');
    $destacado = (int) ($_POST['ol_destacado'] ?? $_POST['destacado'] ?? 0);
    $estado = normalizarEstadoOL($_POST['ol_estado'] ?? $_POST['estado'] ?? '1');

    $imagenActual = limpiarTexto($_POST['ol_imagen_actual'] ?? $_POST['logo_actual'] ?? '');
    $archivoActual = limpiarTexto($_POST['ol_archivo_actual'] ?? $_POST['archivo_pdf_actual'] ?? '');
    $fechaFinalizacion = normalizarFechaNullable($_POST['ol_fecha_finalizacion'] ?? $_POST['fecha_finalizacion'] ?? '');

    if ($nombre === '') {
        throw new RuntimeException('El nombre o título de la oportunidad es obligatorio.');
    }

    if ($descripcion === '') {
        throw new RuntimeException('La descripción es obligatoria.');
    }

    if ($tipo === '') {
        throw new RuntimeException('El tipo de oportunidad es obligatorio.');
    }

    if ($fechaFinalizacion !== null && $fechaFinalizacion < date('Y-m-d') && $estado === 1) {
        $estado = 0;
    }

    if ($enlace !== '' && $enlace !== '#' && !preg_match('/^https?:\/\//i', $enlace)) {
        $enlace = 'https://' . $enlace;
    }

    if ($enlace !== '' && $enlace !== '#' && !filter_var($enlace, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('El enlace no es válido.');
    }

    if ($enlace === '') {
        $enlace = '#';
    }

    $nuevaImagen = subirImagenOL($projectRoot);
    $nuevoArchivo = subirArchivoOL($projectRoot);

    $imagenFinal = $nuevaImagen ?: $imagenActual;
    $archivoFinal = $nuevoArchivo ?: $archivoActual;

    $imagenAnteriorAEliminar = null;
    $archivoAnteriorAEliminar = null;

    $conexion->begin_transaction();

    try {
        if ($esCrear) {
            $sql = "INSERT INTO OPORTUNIDAD_LABORAL
                    (ol_nombre, ol_descripcion, ol_ubicacion, ol_tipo, ol_imagen, ol_archivo, ol_enlace, ol_destacado, ol_fecha_publicacion, ol_estado, ol_fecha_finalizacion)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param(
                'sssssssiis',
                $nombre,
                $descripcion,
                $ubicacion,
                $tipo,
                $imagenFinal,
                $archivoFinal,
                $enlace,
                $destacado,
                $estado,
                $fechaFinalizacion
            );

            $stmt->execute();
            $oportunidadId = $stmt->insert_id;
            $stmt->close();
        } else {
            if ($oportunidadId <= 0) {
                throw new RuntimeException('La oportunidad laboral a editar no es válida.');
            }

            if ($nuevaImagen && $imagenActual !== '') {
                $imagenAnteriorAEliminar = $imagenActual;
            }

            if ($nuevoArchivo && $archivoActual !== '') {
                $archivoAnteriorAEliminar = $archivoActual;
            }

            $sql = "UPDATE OPORTUNIDAD_LABORAL
                    SET ol_nombre = ?, ol_descripcion = ?, ol_ubicacion = ?, ol_tipo = ?,
                        ol_imagen = ?, ol_archivo = ?, ol_enlace = ?, ol_destacado = ?,
                        ol_estado = ?, ol_fecha_finalizacion = ?
                    WHERE ol_id = ?";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param(
                'sssssssiisi',
                $nombre,
                $descripcion,
                $ubicacion,
                $tipo,
                $imagenFinal,
                $archivoFinal,
                $enlace,
                $destacado,
                $estado,
                $fechaFinalizacion,
                $oportunidadId
            );

            $stmt->execute();
            $stmt->close();
        }

        $conexion->commit();

        if ($imagenAnteriorAEliminar) {
            eliminarArchivoSiExiste($imagenAnteriorAEliminar, $projectRoot);
        }

        if ($archivoAnteriorAEliminar) {
            eliminarArchivoSiExiste($archivoAnteriorAEliminar, $projectRoot);
        }

        responder(
            true,
            $esCrear ? 'Oportunidad laboral registrada correctamente.' : 'Oportunidad laboral actualizada correctamente.',
            ['id' => $oportunidadId]
        );
    } catch (Throwable $e) {
        $conexion->rollback();

        if ($nuevaImagen) {
            eliminarArchivoSiExiste($nuevaImagen, $projectRoot);
        }

        if ($nuevoArchivo) {
            eliminarArchivoSiExiste($nuevoArchivo, $projectRoot);
        }

        throw $e;
    }
}

function eliminarOportunidad(mysqli $conexion, string $projectRoot): void
{
    validarPermiso('delete');

    $oportunidadId = (int) ($_POST['ol_id'] ?? $_POST['oferta_id'] ?? $_GET['id'] ?? 0);

    if ($oportunidadId <= 0) {
        throw new RuntimeException('La oportunidad laboral a eliminar no es válida.');
    }

    $conexion->begin_transaction();

    try {
        $stmtArchivos = $conexion->prepare("SELECT ol_imagen, ol_archivo FROM OPORTUNIDAD_LABORAL WHERE ol_id = ?");
        $stmtArchivos->bind_param('i', $oportunidadId);
        $stmtArchivos->execute();
        $resArchivos = $stmtArchivos->get_result();
        $archivos = $resArchivos->fetch_assoc();
        $stmtArchivos->close();

        if (!$archivos) {
            throw new RuntimeException('No se encontró la oportunidad laboral a eliminar.');
        }

        $stmtDelete = $conexion->prepare("DELETE FROM OPORTUNIDAD_LABORAL WHERE ol_id = ?");
        $stmtDelete->bind_param('i', $oportunidadId);
        $stmtDelete->execute();
        $stmtDelete->close();

        $conexion->commit();

        if (!empty($archivos['ol_imagen'])) {
            eliminarArchivoSiExiste($archivos['ol_imagen'], $projectRoot);
        }

        if (!empty($archivos['ol_archivo'])) {
            eliminarArchivoSiExiste($archivos['ol_archivo'], $projectRoot);
        }

        responder(true, 'Oportunidad laboral eliminada correctamente.');
    } catch (Throwable $e) {
        $conexion->rollback();
        throw $e;
    }
}

actualizarOportunidadesVencidas($conexion);

$accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';

try {
    switch ($accion) {
        case 'listar':
            listarOportunidades($conexion);
            break;

        case 'obtener':
            obtenerOportunidad($conexion);
            break;

        case 'crear':
        case 'editar':
        case 'guardar':
        case 'crear_oferta':
        case 'editar_oferta':
            guardarOportunidad($conexion, $projectRoot);
            break;

        case 'eliminar':
        case 'eliminar_oferta':
            eliminarOportunidad($conexion, $projectRoot);
            break;

        default:
            responder(false, 'Acción no válida.', [
                'acciones_permitidas' => [
                    'listar',
                    'obtener',
                    'crear',
                    'editar',
                    'guardar',
                    'eliminar',
                ],
            ], 400);
    }
} catch (RuntimeException $e) {
    /*
     * Las RuntimeException de este archivo son mensajes de validación
     * escritos a propósito para el usuario ("El nombre es obligatorio",
     * "La fecha no es válida", etc.) — seguros de mostrar tal cual.
     */
    responder(false, $e->getMessage(), [], 422);
} catch (Throwable $e) {
    /*
     * Cualquier otro error (fallo de mysqli, del sistema de archivos,
     * etc.) no fue pensado para el usuario final y puede filtrar
     * detalles internos — se registra y se responde un mensaje genérico,
     * mismo patrón que el resto del panel.
     */
    error_log('Error inesperado en bolsa_laboral_api.php: ' . $e->getMessage());
    responder(false, 'Ocurrió un error inesperado. Intenta nuevamente.', [], 500);
}
