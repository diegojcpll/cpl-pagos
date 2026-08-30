<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../api/auth.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin('/login_admin.php');

function responder(bool $success, string $message, array $extra = []): void
{
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

function limpiarTexto($value): string
{
    return trim((string) ($value ?? ''));
}

function numeroDecimal($value): float
{
    if ($value === null || $value === '') {
        return 0.00;
    }

    return (float) str_replace(',', '.', (string) $value);
}

function numeroEntero($value): int
{
    if ($value === null || $value === '') {
        return 0;
    }

    return (int) $value;
}

function normalizarFechaHora(string $fechaHora): string
{
    $fechaHora = trim($fechaHora);

    if ($fechaHora === '') {
        return '';
    }

    $timestamp = strtotime($fechaHora);

    if ($timestamp === false) {
        return '';
    }

    return date('Y-m-d H:i:s', $timestamp);
}

function crearDirectorioSiNoExiste(string $directorio): void
{
    if (!is_dir($directorio)) {
        mkdir($directorio, 0775, true);
    }
}

function obtenerTipoArchivo(string $mime, string $nombre): string
{
    $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    $mime = strtolower($mime);

    if (str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        return 'img';
    }

    if (str_starts_with($mime, 'video/') || in_array($extension, ['mp4', 'webm', 'mov'], true)) {
        return 'vid';
    }

    if ($mime === 'application/pdf' || $extension === 'pdf') {
        return 'pdf';
    }

    return 'doc';
}

function guardarArchivoSubido(array $file, string $carpeta): ?array
{
    if (empty($file['name']) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $nombreOriginal = basename($file['name']);
    $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

    $extensionesPermitidas = [
        'jpg', 'jpeg', 'png', 'webp', 'gif',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'mp4', 'webm', 'mov'
    ];

    if (!in_array($extension, $extensionesPermitidas, true)) {
        return null;
    }

    $directorio = __DIR__ . '/../../../uploads/agenda/' . $carpeta . '/';
    crearDirectorioSiNoExiste($directorio);

    $nombreSeguro = uniqid('agenda_', true) . '.' . $extension;
    $rutaFisica = $directorio . $nombreSeguro;
    $rutaPublica = 'uploads/agenda/' . $carpeta . '/' . $nombreSeguro;

    if (!move_uploaded_file($file['tmp_name'], $rutaFisica)) {
        return null;
    }

    return [
        'nombre_original' => $nombreOriginal,
        'ruta' => $rutaPublica,
        'mime' => $file['type'] ?? '',
        'size' => (int) ($file['size'] ?? 0),
        'tipo' => obtenerTipoArchivo($file['type'] ?? '', $nombreOriginal)
    ];
}

function existeTabla(mysqli $conn, string $tabla): bool
{
    $tabla = $conn->real_escape_string($tabla);
    $resultado = $conn->query("SHOW TABLES LIKE '{$tabla}'");

    return $resultado && $resultado->num_rows > 0;
}

function guardarAdjunto(
    mysqli $conn,
    int $ceId,
    string $nombreOriginal,
    string $ruta,
    string $tipo,
    ?string $mime,
    int $size
): void {
    if (!existeTabla($conn, 'CURSO_EVENTO_ARCHIVO')) {
        return;
    }

    $sql = "INSERT INTO CURSO_EVENTO_ARCHIVO (
                ce_id,
                cea_nombre_original,
                cea_ruta,
                cea_tipo,
                cea_mime,
                cea_size,
                cea_estado
            ) VALUES (?, ?, ?, ?, ?, ?, 1)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el guardado de adjuntos: ' . $conn->error);
    }

    $stmt->bind_param(
        'issssi',
        $ceId,
        $nombreOriginal,
        $ruta,
        $tipo,
        $mime,
        $size
    );

    $stmt->execute();
    $stmt->close();
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(false, 'Método no permitido.');
    }

    if (!hasPermission('agenda', 'create')) {
        responder(false, 'No tienes permisos para crear actividades.');
    }

    $conn = getConnection();

    $tceId = numeroEntero($_POST['tce_id'] ?? 0);

    $ambienteIdPost = limpiarTexto($_POST['ambiente_id'] ?? '');
    $ambienteId = $ambienteIdPost !== ''
        ? numeroEntero($ambienteIdPost)
        : null;

    $nombre = limpiarTexto($_POST['ce_nombre'] ?? '');
    $descripcion = limpiarTexto($_POST['ce_descripcion'] ?? '');

    $fechaInicio = normalizarFechaHora($_POST['ce_fecha_inicio'] ?? '');
    $fechaFin = normalizarFechaHora($_POST['ce_fecha_fin'] ?? '');

    $costoColegiado = numeroDecimal($_POST['ce_costo_colegiado'] ?? 0);
    $costoExterno = numeroDecimal($_POST['ce_costo_externo'] ?? 0);
    $horas = numeroEntero($_POST['ce_horas'] ?? 0);
    $creditos = numeroEntero($_POST['ce_creditos'] ?? 0);
    $enlace = limpiarTexto($_POST['ce_enlace'] ?? '');
    $estado = numeroEntero($_POST['ce_estado'] ?? 1);

    if ($tceId <= 0) {
        responder(false, 'Selecciona una categoría válida.');
    }

    if ($nombre === '') {
        responder(false, 'El nombre es obligatorio.');
    }

    if (mb_strlen($nombre, 'UTF-8') < 3) {
        responder(false, 'El nombre debe tener al menos 3 caracteres.');
    }

    if (mb_strlen($nombre, 'UTF-8') > 150) {
        responder(false, 'El nombre no debe superar los 150 caracteres.');
    }

    if ($descripcion !== '' && mb_strlen($descripcion, 'UTF-8') > 255) {
        responder(false, 'La descripción no debe superar los 255 caracteres.');
    }

    if ($fechaInicio === '' || $fechaFin === '') {
        responder(false, 'La fecha y hora de inicio y fin son obligatorias.');
    }

    if (strtotime($fechaFin) <= strtotime($fechaInicio)) {
        responder(false, 'La fecha y hora de fin debe ser mayor a la fecha y hora de inicio.');
    }

    if ($costoColegiado < 0 || $costoExterno < 0) {
        responder(false, 'Los costos no pueden ser negativos.');
    }

    if ($horas < 0 || $creditos < 0) {
        responder(false, 'Las horas y créditos no pueden ser negativos.');
    }

    if ($enlace !== '' && !filter_var($enlace, FILTER_VALIDATE_URL)) {
        responder(false, 'Ingresa un enlace válido.');
    }

    if (!in_array($estado, [0, 1], true)) {
        responder(false, 'Selecciona un estado válido.');
    }

   

    $conn->begin_transaction();

    /*
        La tabla CURSO_EVENTO ya NO usa ce_imagen.
        La imagen se guarda en CURSO_EVENTO_ARCHIVO como adjunto tipo img.
    */
    $archivoPrincipalRuta = null;

    if (!empty($_FILES['ce_archivo']['name'])) {
        $archivoSubido = guardarArchivoSubido($_FILES['ce_archivo'], 'archivos');

        if ($archivoSubido) {
            $archivoPrincipalRuta = $archivoSubido['ruta'];
        }
    }

    $ceConcId = 0;

    $sql = "INSERT INTO CURSO_EVENTO (
                tce_id,
                ambiente_id,
                ce_conc_id,
                ce_nombre,
                ce_descripcion,
                ce_fecha_inicio,
                ce_fecha_fin,
                ce_costo_colegiado,
                ce_costo_externo,
                ce_horas,
                ce_creditos,
                ce_archivo,
                ce_enlace,
                ce_estado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar el registro del curso/evento: ' . $conn->error);
    }

    $stmt->bind_param(
        'iiissssddiissi',
        $tceId,
        $ambienteId,
        $ceConcId,
        $nombre,
        $descripcion,
        $fechaInicio,
        $fechaFin,
        $costoColegiado,
        $costoExterno,
        $horas,
        $creditos,
        $archivoPrincipalRuta,
        $enlace,
        $estado
    );

    if (!$stmt->execute()) {
        throw new RuntimeException('No se pudo guardar el curso/evento: ' . $stmt->error);
    }

    $ceId = (int) $stmt->insert_id;
    $stmt->close();

    if ($ceId <= 0) {
        throw new RuntimeException('No se pudo obtener el ID del curso/evento.');
    }

    /*
        Imagen subida desde el formulario.
        Ya no se inserta en CURSO_EVENTO.ce_imagen.
    */
    if (!empty($_FILES['ce_imagen']['name'])) {
        $imagenSubida = guardarArchivoSubido($_FILES['ce_imagen'], 'imagenes');

        if ($imagenSubida) {
            guardarAdjunto(
                $conn,
                $ceId,
                $imagenSubida['nombre_original'],
                $imagenSubida['ruta'],
                'img',
                $imagenSubida['mime'],
                $imagenSubida['size']
            );
        }
    }

    /*
        Imagen seleccionada desde multimedia.
    */
    if (!empty($_POST['ce_imagen_existente'])) {
        $imagenExistente = limpiarTexto($_POST['ce_imagen_existente']);

        guardarAdjunto(
            $conn,
            $ceId,
            basename($imagenExistente),
            $imagenExistente,
            'img',
            null,
            0
        );
    }

    /*
        Adjuntos nuevos.
    */
    if (!empty($_FILES['archivos_adjuntos']['name'][0])) {
        foreach ($_FILES['archivos_adjuntos']['name'] as $index => $nombreOriginal) {
            $file = [
                'name' => $_FILES['archivos_adjuntos']['name'][$index] ?? '',
                'type' => $_FILES['archivos_adjuntos']['type'][$index] ?? '',
                'tmp_name' => $_FILES['archivos_adjuntos']['tmp_name'][$index] ?? '',
                'error' => $_FILES['archivos_adjuntos']['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $_FILES['archivos_adjuntos']['size'][$index] ?? 0,
            ];

            $adjunto = guardarArchivoSubido($file, 'adjuntos');

            if (!$adjunto) {
                continue;
            }

            guardarAdjunto(
                $conn,
                $ceId,
                $adjunto['nombre_original'],
                $adjunto['ruta'],
                $adjunto['tipo'],
                $adjunto['mime'],
                $adjunto['size']
            );
        }
    }

    /*
        Adjuntos existentes desde multimedia.
    */
    if (!empty($_POST['adjuntos_existentes']) && is_array($_POST['adjuntos_existentes'])) {
        foreach ($_POST['adjuntos_existentes'] as $index => $ruta) {
            $ruta = limpiarTexto($ruta);

            if ($ruta === '') {
                continue;
            }

            $nombreAdjunto = limpiarTexto($_POST['adjuntos_existentes_nombre'][$index] ?? basename($ruta));
            $tipoAdjunto = limpiarTexto($_POST['adjuntos_existentes_tipo'][$index] ?? 'doc');

            guardarAdjunto(
                $conn,
                $ceId,
                $nombreAdjunto,
                $ruta,
                $tipoAdjunto,
                null,
                0
            );
        }
    }

    $conn->commit();

    responder(true, 'Curso/evento guardado correctamente.', [
        'ce_id' => $ceId
    ]);
} catch (Throwable $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->rollback();
    }

    responder(false, 'Error al guardar: ' . $e->getMessage());
}