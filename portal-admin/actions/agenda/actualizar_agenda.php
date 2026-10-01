<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../api/auth.php';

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

    $mime = $file['type'] ?? '';
    $size = (int) ($file['size'] ?? 0);

    return [
        'nombre_original' => $nombreOriginal,
        'ruta' => $rutaPublica,
        'mime' => $mime,
        'size' => $size,
        'tipo' => obtenerTipoArchivo($mime, $nombreOriginal)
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

    if (!$stmt->execute()) {
        throw new RuntimeException('No se pudo guardar el adjunto: ' . $stmt->error);
    }

    $stmt->close();
}

function eliminarAdjuntosSeleccionados(mysqli $conn, int $ceId, array $idsAdjuntos): void
{
    if (!existeTabla($conn, 'CURSO_EVENTO_ARCHIVO')) {
        return;
    }

    $stmt = $conn->prepare("
        UPDATE CURSO_EVENTO_ARCHIVO
        SET cea_estado = 0
        WHERE cea_id = ?
          AND ce_id = ?
    ");

    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la eliminación de adjuntos: ' . $conn->error);
    }

    foreach ($idsAdjuntos as $idAdjunto) {
        $idAdjunto = numeroEntero($idAdjunto);

        if ($idAdjunto <= 0) {
            continue;
        }

        $stmt->bind_param('ii', $idAdjunto, $ceId);

        if (!$stmt->execute()) {
            throw new RuntimeException('No se pudo eliminar un adjunto: ' . $stmt->error);
        }
    }

    $stmt->close();
}

function obtenerPrimerAdjuntoActivo(mysqli $conn, int $ceId): ?string
{
    if (!existeTabla($conn, 'CURSO_EVENTO_ARCHIVO')) {
        return null;
    }

    $stmt = $conn->prepare("
        SELECT cea_ruta
        FROM CURSO_EVENTO_ARCHIVO
        WHERE ce_id = ?
          AND cea_estado = 1
        ORDER BY cea_id ASC
        LIMIT 1
    ");

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $ceId);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();

    $stmt->close();

    return $fila['cea_ruta'] ?? null;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(false, 'Método no permitido.');
    }

    if (!hasPermission('agenda', 'edit')) {
        responder(false, 'No tienes permisos para editar actividades.');
    }

    $conn = getConnection();

    $ceId = isset($_POST['ce_id'])
        ? numeroEntero($_POST['ce_id'])
        : numeroEntero($_POST['id'] ?? 0);

    $tceId = numeroEntero($_POST['tce_id'] ?? 0);

    $ambienteIdRaw = limpiarTexto($_POST['ambiente_id'] ?? '');
    $ambienteId = $ambienteIdRaw !== ''
        ? numeroEntero($ambienteIdRaw)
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
    $estado = numeroEntero($_POST['ce_estado'] ?? 0);

    $archivoActual = limpiarTexto($_POST['archivo_actual'] ?? '');

    if ($ceId <= 0) {
        responder(false, 'No se recibió el identificador de la actividad.');
    }

    if ($tceId <= 0) {
        responder(false, 'El tipo de actividad no es válido.');
    }

    if ($nombre === '') {
        responder(false, 'El nombre de la actividad es obligatorio.');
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
        responder(false, 'Las fechas de inicio y fin son obligatorias.');
    }

    if (strtotime($fechaFin) <= strtotime($fechaInicio)) {
        responder(false, 'La fecha y hora de fin debe ser mayor que la de inicio.');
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
        responder(false, 'El estado no es válido.');
    }


    $stmtTipo = $conn->prepare("
        SELECT tce_id
        FROM TIPO_CURSO_EVENTO
        WHERE tce_id = ?
        LIMIT 1
    ");

    if (!$stmtTipo) {
        throw new RuntimeException('No se pudo validar el tipo de actividad.');
    }

    $stmtTipo->bind_param('i', $tceId);
    $stmtTipo->execute();

    $resultadoTipo = $stmtTipo->get_result();

    if ($resultadoTipo->num_rows === 0) {
        responder(false, 'El tipo de actividad no existe en la base de datos.');
    }

    $stmtTipo->close();

    $stmtExiste = $conn->prepare("
        SELECT
            ce_id,
            ce_archivo
        FROM CURSO_EVENTO
        WHERE ce_id = ?
        LIMIT 1
    ");

    if (!$stmtExiste) {
        throw new RuntimeException('No se pudo validar la actividad.');
    }

    $stmtExiste->bind_param('i', $ceId);
    $stmtExiste->execute();

    $resultadoExiste = $stmtExiste->get_result();

    if ($resultadoExiste->num_rows === 0) {
        responder(false, 'La actividad que intentas actualizar no existe.');
    }

    $actividadActual = $resultadoExiste->fetch_assoc();
    $stmtExiste->close();

    $archivoRuta = $archivoActual !== ''
        ? $archivoActual
        : ($actividadActual['ce_archivo'] ?? null);

    $conn->begin_transaction();

    /*
        Archivo principal opcional.
        Este campo sigue siendo CURSO_EVENTO.ce_archivo.
        Los adjuntos múltiples van en CURSO_EVENTO_ARCHIVO.
    */
    if (!empty($_FILES['ce_archivo']['name'])) {
        $archivoSubido = guardarArchivoSubido($_FILES['ce_archivo'], 'archivos');

        if ($archivoSubido) {
            $archivoRuta = $archivoSubido['ruta'];
        }
    }

    /*
        Eliminar adjuntos marcados desde el formulario de edición.
        Debes enviar desde JS: adjuntos_eliminar[] con los cea_id.
    */
    if (!empty($_POST['adjuntos_eliminar']) && is_array($_POST['adjuntos_eliminar'])) {
        eliminarAdjuntosSeleccionados($conn, $ceId, $_POST['adjuntos_eliminar']);
    }

    /*
        Agregar nuevos adjuntos desde Mi computadora.
        Deben venir como archivos_adjuntos[].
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
        Agregar adjuntos existentes desde Mi multimedia.
        Deben venir como:
        adjuntos_existentes[]
        adjuntos_existentes_nombre[]
        adjuntos_existentes_tipo[]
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

    /*
        Si no se mandó un archivo principal, tomamos el primer adjunto activo
        como referencia para CURSO_EVENTO.ce_archivo.
        Esto es opcional, pero ayuda a que en la tabla principal no quede NULL.
    */
    $primerAdjuntoActivo = obtenerPrimerAdjuntoActivo($conn, $ceId);

    if ($archivoRuta === null || $archivoRuta === '') {
        $archivoRuta = $primerAdjuntoActivo;
    }

    $stmt = $conn->prepare("
        UPDATE CURSO_EVENTO
        SET
            tce_id = ?,
            ambiente_id = ?,
            ce_nombre = ?,
            ce_descripcion = ?,
            ce_fecha_inicio = ?,
            ce_fecha_fin = ?,
            ce_costo_colegiado = ?,
            ce_costo_externo = ?,
            ce_horas = ?,
            ce_creditos = ?,
            ce_archivo = ?,
            ce_enlace = ?,
            ce_estado = ?
        WHERE ce_id = ?
    ");

    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la actualización: ' . $conn->error);
    }

    $stmt->bind_param(
        'iissssddiissii',
        $tceId,
        $ambienteId,
        $nombre,
        $descripcion,
        $fechaInicio,
        $fechaFin,
        $costoColegiado,
        $costoExterno,
        $horas,
        $creditos,
        $archivoRuta,
        $enlace,
        $estado,
        $ceId
    );

    if (!$stmt->execute()) {
        throw new RuntimeException('No se pudo actualizar la actividad: ' . $stmt->error);
    }

    $stmt->close();

    $conn->commit();

    responder(true, 'Actividad actualizada correctamente.');
} catch (Throwable $e) {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->rollback();
    }

    responder(false, 'Error: ' . $e->getMessage());
}