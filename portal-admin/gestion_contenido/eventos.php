<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
require_once dirname(__DIR__, 2) . '/api/auth.php';

// Página sin entrada en el menú: exige sesión y un permiso que solo el administrador
// tiene (ningún cargo lo recibe desde "Asignar permisos").
requireLogin('/login_admin.php');
requirePermission('eventos_contenido', 'view');

// Bug preexistente que quedó oculto mientras la página era accesible sin
// sesión (nadie llegaba a usarlo con datos reales): $pdo nunca se definía.
$pdo = DB::connect();

$pageTitle = 'Gestión de Eventos';
$basePath = BASE_PATH;
$currentSection = 'contenido';
$currentSubsection = 'eventos';

$successMessage = null;
$errorMessages = [];
$formData = [
    'tce_id' => '',
    'ce_conc_id' => '0',
    'ce_nombre' => '',
    'ce_descripcion' => '',
    'ce_fecha_inicio' => '',
    'ce_fecha_fin' => '',
    'ce_costo_colegiado' => '',
    'ce_costo_externo' => '',
    'ce_horas' => '',
    'ce_creditos' => '0',
    'ce_enlace' => '',
    'ce_estado' => '1',
];

function limpiarTexto(?string $value): string
{
    return trim((string)$value);
}

function limpiarDecimal(?string $value): string
{
    $value = trim((string)$value);

    if ($value === '') {
        return '';
    }

    return str_replace(',', '.', $value);
}

function slugifyFileName(string $fileName): string
{
    $fileName = pathinfo($fileName, PATHINFO_FILENAME);
    $fileName = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $fileName);
    $fileName = preg_replace('/[^a-zA-Z0-9_-]/', '-', (string)$fileName);
    $fileName = preg_replace('/-+/', '-', (string)$fileName);
    $fileName = trim((string)$fileName, '-');

    return $fileName !== '' ? strtolower($fileName) : 'archivo';
}

function guardarArchivoSubido(
    array $file,
    string $projectRoot,
    string $relativeDir,
    array $allowedExtensions,
    int $maxSizeBytes,
    bool $isImage = false
): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['', null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['', 'Ocurrió un error al subir el archivo.'];
    }

    if (($file['size'] ?? 0) > $maxSizeBytes) {
        return ['', 'El archivo excede el tamaño permitido.'];
    }

    $originalName = (string)($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        return ['', 'Tipo de archivo no permitido: ' . htmlspecialchars($originalName)];
    }

    if ($isImage) {
        $imageInfo = @getimagesize((string)$file['tmp_name']);

        if ($imageInfo === false) {
            return ['', 'El archivo seleccionado no es una imagen válida.'];
        }

        $width = (int)$imageInfo[0];
        $height = (int)$imageInfo[1];

        if ($width < 800 || $height < 450) {
            return ['', 'La imagen debe tener como mínimo 800x450 píxeles para verse correctamente en las cards.'];
        }

        if ($width < $height) {
            return ['', 'La imagen debe ser horizontal, no vertical. Usa una imagen tipo banner o portada.'];
        }

        $ratio = $width / $height;

        if ($ratio < 1.45 || $ratio > 2.20) {
            return ['', 'La imagen debe tener una proporción horizontal similar a 16:9. Recomendado: 1200x675 px.'];
        }
    }

    $absoluteDir = $projectRoot . '/' . trim($relativeDir, '/');

    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0777, true) && !is_dir($absoluteDir)) {
        return ['', 'No se pudo crear la carpeta de destino.'];
    }

    $safeName = slugifyFileName($originalName);
    $finalName = $safeName . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $absolutePath = $absoluteDir . '/' . $finalName;

    if (!move_uploaded_file((string)$file['tmp_name'], $absolutePath)) {
        return ['', 'No se pudo mover el archivo subido.'];
    }

    $relativePath = trim($relativeDir, '/') . '/' . $finalName;

    return [$relativePath, null];
}

/* ============================= */
/* CARGAR TIPOS DE EVENTO */
/* ============================= */
$tiposEvento = [];

try {
    $stmtTipos = $pdo->query("
        SELECT tce_id, tce_tipo, tce_nombre, tce_estado
        FROM TIPO_CURSO_EVENTO
        ORDER BY tce_nombre ASC
    ");
    $tiposEvento = $stmtTipos->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errorMessages[] = 'No se pudieron cargar los tipos de evento.';
}

/* ============================= */
/* PROCESAR FORMULARIO */
/* ============================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['tce_id'] = limpiarTexto($_POST['tce_id'] ?? '');
    $formData['ce_conc_id'] = limpiarTexto($_POST['ce_conc_id'] ?? '0');
    $formData['ce_nombre'] = limpiarTexto($_POST['ce_nombre'] ?? '');
    $formData['ce_descripcion'] = limpiarTexto($_POST['ce_descripcion'] ?? '');
    $formData['ce_fecha_inicio'] = limpiarTexto($_POST['ce_fecha_inicio'] ?? '');
    $formData['ce_fecha_fin'] = limpiarTexto($_POST['ce_fecha_fin'] ?? '');
    $formData['ce_costo_colegiado'] = limpiarDecimal($_POST['ce_costo_colegiado'] ?? '');
    $formData['ce_costo_externo'] = limpiarDecimal($_POST['ce_costo_externo'] ?? '');
    $formData['ce_horas'] = limpiarTexto($_POST['ce_horas'] ?? '');
    $formData['ce_creditos'] = limpiarTexto($_POST['ce_creditos'] ?? '0');
    $formData['ce_enlace'] = limpiarTexto($_POST['ce_enlace'] ?? '');
    $formData['ce_estado'] = isset($_POST['ce_estado']) && $_POST['ce_estado'] === '0' ? '0' : '1';

    if ($formData['tce_id'] === '') {
        $errorMessages[] = 'Debes seleccionar un tipo de curso/evento.';
    }

    if ($formData['ce_nombre'] === '') {
        $errorMessages[] = 'El nombre del evento es obligatorio.';
    }

    if ($formData['ce_descripcion'] === '') {
        $errorMessages[] = 'La descripción del evento es obligatoria.';
    }

    if ($formData['ce_fecha_inicio'] === '') {
        $errorMessages[] = 'La fecha de inicio es obligatoria.';
    }

    if ($formData['ce_fecha_fin'] === '') {
        $errorMessages[] = 'La fecha de fin es obligatoria.';
    }

    if ($formData['ce_fecha_inicio'] !== '' && $formData['ce_fecha_fin'] !== '') {
        $fechaInicioTs = strtotime($formData['ce_fecha_inicio']);
        $fechaFinTs = strtotime($formData['ce_fecha_fin']);

        if ($fechaInicioTs === false) {
            $errorMessages[] = 'La fecha de inicio no es válida.';
        }

        if ($fechaFinTs === false) {
            $errorMessages[] = 'La fecha de fin no es válida.';
        }

        if ($fechaInicioTs !== false && $fechaFinTs !== false && $fechaFinTs < $fechaInicioTs) {
            $errorMessages[] = 'La fecha de fin no puede ser menor que la fecha de inicio.';
        }
    }

    if ($formData['ce_costo_colegiado'] !== '' && !is_numeric($formData['ce_costo_colegiado'])) {
        $errorMessages[] = 'El costo para colegiado no es válido.';
    }

    if ($formData['ce_costo_externo'] !== '' && !is_numeric($formData['ce_costo_externo'])) {
        $errorMessages[] = 'El costo para externo no es válido.';
    }

    if ($formData['ce_horas'] !== '' && !ctype_digit($formData['ce_horas'])) {
        $errorMessages[] = 'Las horas deben ser un número entero.';
    }

    if ($formData['ce_creditos'] !== '' && !ctype_digit($formData['ce_creditos'])) {
        $errorMessages[] = 'Los créditos deben ser un número entero.';
    }

    if ($formData['ce_conc_id'] !== '' && !ctype_digit($formData['ce_conc_id'])) {
        $errorMessages[] = 'El campo ce_conc_id debe ser un número entero.';
    }

    if ($formData['ce_enlace'] !== '' && !filter_var($formData['ce_enlace'], FILTER_VALIDATE_URL)) {
        $errorMessages[] = 'El enlace externo no tiene un formato válido.';
    }

    $projectRoot = dirname(__DIR__, 2);
    $imagePath = '';
    $filePath = '';

    if (empty($errorMessages)) {
        [$imagePath, $imageError] = guardarArchivoSubido(
            $_FILES['ce_imagen'] ?? [],
            $projectRoot,
            'uploads/eventos/imagenes',
            ['jpg', 'jpeg', 'png', 'webp'],
            5 * 1024 * 1024,
            true
        );

        if ($imageError) {
            $errorMessages[] = 'Imagen: ' . $imageError;
        }

        [$filePath, $fileError] = guardarArchivoSubido(
            $_FILES['ce_archivo'] ?? [],
            $projectRoot,
            'uploads/eventos/documentos',
            ['pdf', 'doc', 'docx'],
            10 * 1024 * 1024,
            false
        );

        if ($fileError) {
            $errorMessages[] = 'Documento: ' . $fileError;
        }
    }

    if (empty($errorMessages)) {
        try {
            $sql = "INSERT INTO CURSO_EVENTO (
                        tce_id,
                        ce_conc_id,
                        ce_nombre,
                        ce_descripcion,
                        ce_fecha_inicio,
                        ce_fecha_fin,
                        ce_costo_colegiado,
                        ce_costo_externo,
                        ce_horas,
                        ce_creditos,
                        ce_imagen,
                        ce_archivo,
                        ce_enlace,
                        ce_estado
                    ) VALUES (
                        :tce_id,
                        :ce_conc_id,
                        :ce_nombre,
                        :ce_descripcion,
                        :ce_fecha_inicio,
                        :ce_fecha_fin,
                        :ce_costo_colegiado,
                        :ce_costo_externo,
                        :ce_horas,
                        :ce_creditos,
                        :ce_imagen,
                        :ce_archivo,
                        :ce_enlace,
                        :ce_estado
                    )";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':tce_id' => (int)$formData['tce_id'],
                ':ce_conc_id' => (int)($formData['ce_conc_id'] !== '' ? $formData['ce_conc_id'] : '0'),
                ':ce_nombre' => $formData['ce_nombre'],
                ':ce_descripcion' => $formData['ce_descripcion'],
                ':ce_fecha_inicio' => date('Y-m-d H:i:s', strtotime($formData['ce_fecha_inicio'])),
                ':ce_fecha_fin' => date('Y-m-d H:i:s', strtotime($formData['ce_fecha_fin'])),
                ':ce_costo_colegiado' => $formData['ce_costo_colegiado'] !== '' ? $formData['ce_costo_colegiado'] : null,
                ':ce_costo_externo' => $formData['ce_costo_externo'] !== '' ? $formData['ce_costo_externo'] : null,
                ':ce_horas' => $formData['ce_horas'] !== '' ? (int)$formData['ce_horas'] : null,
                ':ce_creditos' => $formData['ce_creditos'] !== '' ? (int)$formData['ce_creditos'] : 0,
                ':ce_imagen' => $imagePath,
                ':ce_archivo' => $filePath,
                ':ce_enlace' => $formData['ce_enlace'],
                ':ce_estado' => (int)$formData['ce_estado'],
            ]);

            $successMessage = 'Evento registrado correctamente.';

            $formData = [
                'tce_id' => '',
                'ce_conc_id' => '0',
                'ce_nombre' => '',
                'ce_descripcion' => '',
                'ce_fecha_inicio' => '',
                'ce_fecha_fin' => '',
                'ce_costo_colegiado' => '',
                'ce_costo_externo' => '',
                'ce_horas' => '',
                'ce_creditos' => '0',
                'ce_enlace' => '',
                'ce_estado' => '1',
            ];
        } catch (Throwable $e) {
            $errorMessages[] = 'Error real: ' . $e->getMessage();
        }
    }
}

/* ============================= */
/* CARGAR EVENTOS RECIENTES */
/* ============================= */
$eventosRecientes = [];

try {
    $stmt = $pdo->query("
        SELECT
            ce.ce_id,
            ce.ce_nombre,
            ce.ce_fecha_inicio,
            ce.ce_fecha_fin,
            ce.ce_estado,
            ce.ce_imagen,
            ce.ce_archivo,
            ce.ce_enlace,
            tce.tce_nombre
        FROM CURSO_EVENTO ce
        INNER JOIN TIPO_CURSO_EVENTO tce
            ON ce.tce_id = tce.tce_id
        ORDER BY ce.ce_id DESC
        LIMIT 10
    ");
    $eventosRecientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errorMessages[] = 'No se pudieron cargar los eventos recientes.';
}
?>
<!DOCTYPE html>
<html lang="es">
<?php include dirname(__DIR__) . '/partials/admin_head.php'; ?>

<body class="admin-body">
<div class="admin-layout">
    <?php include dirname(__DIR__) . '/partials/admin_sidebar.php'; ?>

    <div class="admin-content">
        <?php include dirname(__DIR__) . '/partials/admin_topbar.php'; ?>

        <main class="admin-main eventos-admin-page">
            <link rel="stylesheet" href="<?= htmlspecialchars($basePath) ?>/portal-admin/gestion_contenido/css/eventos.css">

            <div class="admin-page-header">
                <div>
                    <p class="admin-page-eyebrow">Panel de administración</p>
                    <h1 class="admin-page-title">Registrar curso o evento</h1>
                    <p class="admin-page-description">
                        Crea nuevos cursos o eventos institucionales. Para que se vean bien en el portal público, usa imágenes horizontales tipo portada.
                    </p>
                </div>
            </div>

            <?php if ($successMessage): ?>
                <div class="cpl-alert cpl-alert--success">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?= htmlspecialchars($successMessage) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errorMessages)): ?>
                <div class="cpl-alert cpl-alert--error">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <div>
                        <strong>Se encontraron errores:</strong>
                        <ul>
                            <?php foreach ($errorMessages as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="eventos-admin-grid">
                <section class="cpl-card">
                    <div class="cpl-card__header">
                        <div>
                            <h2 class="cpl-card__title">Nuevo curso o evento</h2>
                            <p class="cpl-card__subtitle">Completa la información principal del registro.</p>
                        </div>
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="cpl-form" id="eventoForm" novalidate>
                        <div class="cpl-form__grid">
                            <div class="cpl-field">
                                <label for="tce_id" class="cpl-label">Tipo de curso/evento</label>
                                <select id="tce_id" name="tce_id" class="cpl-input" required>
                                    <option value="">Seleccione una opción</option>
                                    <?php foreach ($tiposEvento as $tipo): ?>
                                        <option
                                            value="<?= htmlspecialchars((string)$tipo['tce_id']) ?>"
                                            <?= $formData['tce_id'] === (string)$tipo['tce_id'] ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($tipo['tce_nombre']) ?>
                                            <?= isset($tipo['tce_tipo']) && $tipo['tce_tipo'] !== '' ? ' (' . htmlspecialchars($tipo['tce_tipo']) . ')' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="cpl-field">
                                <label for="ce_conc_id" class="cpl-label">ce_conc_id</label>
                                <input
                                    type="number"
                                    id="ce_conc_id"
                                    name="ce_conc_id"
                                    class="cpl-input"
                                    min="0"
                                    value="<?= htmlspecialchars($formData['ce_conc_id']) ?>"
                                    placeholder="0"
                                >
                                <small class="cpl-help-text">Si no lo usarás por ahora, déjalo en 0.</small>
                            </div>

                            <div class="cpl-field cpl-field--full">
                                <label for="ce_nombre" class="cpl-label">Nombre del evento</label>
                                <input
                                    type="text"
                                    id="ce_nombre"
                                    name="ce_nombre"
                                    class="cpl-input"
                                    maxlength="150"
                                    required
                                    value="<?= htmlspecialchars($formData['ce_nombre']) ?>"
                                    placeholder="Ej. Taller de Redacción Periodística Digital"
                                >
                            </div>

                            <div class="cpl-field cpl-field--full">
                                <label for="ce_descripcion" class="cpl-label">Descripción</label>
                                <textarea
                                    id="ce_descripcion"
                                    name="ce_descripcion"
                                    class="cpl-textarea"
                                    rows="5"
                                    required
                                    placeholder="Describe el contenido, objetivo y alcance del curso o evento."
                                ><?= htmlspecialchars($formData['ce_descripcion']) ?></textarea>
                            </div>

                            <div class="cpl-field">
                                <label for="ce_fecha_inicio" class="cpl-label">Fecha y hora de inicio</label>
                                <input
                                    type="datetime-local"
                                    id="ce_fecha_inicio"
                                    name="ce_fecha_inicio"
                                    class="cpl-input"
                                    required
                                    value="<?= htmlspecialchars($formData['ce_fecha_inicio']) ?>"
                                >
                            </div>

                            <div class="cpl-field">
                                <label for="ce_fecha_fin" class="cpl-label">Fecha y hora de fin</label>
                                <input
                                    type="datetime-local"
                                    id="ce_fecha_fin"
                                    name="ce_fecha_fin"
                                    class="cpl-input"
                                    required
                                    value="<?= htmlspecialchars($formData['ce_fecha_fin']) ?>"
                                >
                            </div>

                            <div class="cpl-field">
                                <label for="ce_costo_colegiado" class="cpl-label">Costo colegiado</label>
                                <input
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    id="ce_costo_colegiado"
                                    name="ce_costo_colegiado"
                                    class="cpl-input"
                                    value="<?= htmlspecialchars($formData['ce_costo_colegiado']) ?>"
                                    placeholder="0.0000"
                                >
                            </div>

                            <div class="cpl-field">
                                <label for="ce_costo_externo" class="cpl-label">Costo externo</label>
                                <input
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    id="ce_costo_externo"
                                    name="ce_costo_externo"
                                    class="cpl-input"
                                    value="<?= htmlspecialchars($formData['ce_costo_externo']) ?>"
                                    placeholder="0.0000"
                                >
                            </div>

                            <div class="cpl-field">
                                <label for="ce_horas" class="cpl-label">Horas</label>
                                <input
                                    type="number"
                                    id="ce_horas"
                                    name="ce_horas"
                                    class="cpl-input"
                                    min="0"
                                    value="<?= htmlspecialchars($formData['ce_horas']) ?>"
                                    placeholder="Ej. 4"
                                >
                            </div>

                            <div class="cpl-field">
                                <label for="ce_creditos" class="cpl-label">Créditos</label>
                                <input
                                    type="number"
                                    id="ce_creditos"
                                    name="ce_creditos"
                                    class="cpl-input"
                                    min="0"
                                    value="<?= htmlspecialchars($formData['ce_creditos']) ?>"
                                    placeholder="0"
                                >
                            </div>

                            <div class="cpl-field cpl-field--full">
                                <label for="ce_enlace" class="cpl-label">Enlace externo</label>
                                <input
                                    type="url"
                                    id="ce_enlace"
                                    name="ce_enlace"
                                    class="cpl-input"
                                    value="<?= htmlspecialchars($formData['ce_enlace']) ?>"
                                    placeholder="https://..."
                                >
                                <small class="cpl-help-text">Opcional. Se usará para el botón “Visualizar” en el portal público.</small>
                            </div>

                            <div class="cpl-field">
                                <label for="ce_imagen" class="cpl-label">Imagen del evento</label>
                                <input
                                    type="file"
                                    id="ce_imagen"
                                    name="ce_imagen"
                                    class="cpl-input-file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                >
                                <small class="cpl-help-text">
                                    Formatos: JPG, PNG, WEBP. Máximo 5 MB. Mínimo 800x450 px. Recomendado 1200x675 px.
                                </small>
                                <div class="cpl-file-preview" id="imagePreviewText">No se ha seleccionado imagen.</div>
                            </div>

                            <div class="cpl-field">
                                <label for="ce_archivo" class="cpl-label">Documento adjunto</label>
                                <input
                                    type="file"
                                    id="ce_archivo"
                                    name="ce_archivo"
                                    class="cpl-input-file"
                                    accept=".pdf,.doc,.docx"
                                >
                                <small class="cpl-help-text">Formatos permitidos: PDF, DOC, DOCX. Máximo 10 MB.</small>
                                <div class="cpl-file-preview" id="filePreviewText">No se ha seleccionado documento.</div>
                            </div>
                        </div>

                        <div class="cpl-side-box cpl-side-box--inline">
                            <div class="cpl-side-box__title">Configuración de publicación</div>

                            <div class="cpl-radio-group">
                                <label class="cpl-radio-option">
                                    <input type="radio" name="ce_estado" value="1" <?= $formData['ce_estado'] === '1' ? 'checked' : '' ?>>
                                    <span>Activo</span>
                                </label>

                                <label class="cpl-radio-option">
                                    <input type="radio" name="ce_estado" value="0" <?= $formData['ce_estado'] === '0' ? 'checked' : '' ?>>
                                    <span>Inactivo</span>
                                </label>
                            </div>
                        </div>

                        <div class="cpl-form__actions">
                            <button type="reset" class="cpl-btn cpl-btn--light" id="btnResetForm">
                                <i class="fa-solid fa-rotate-left"></i>
                                Limpiar
                            </button>

                            <button type="submit" class="cpl-btn cpl-btn--primary">
                                <i class="fa-solid fa-floppy-disk"></i>
                                Guardar evento
                            </button>
                        </div>
                    </form>
                </section>

                <aside class="cpl-sidebar-stack">
                    <section class="cpl-card">
                        <div class="cpl-card__header">
                            <div>
                                <h2 class="cpl-card__title">Recomendaciones</h2>
                                <p class="cpl-card__subtitle">Buenas prácticas para registrar eventos.</p>
                            </div>
                        </div>

                        <ul class="cpl-tips-list">
                            <li>Selecciona correctamente el tipo de curso o evento.</li>
                            <li>Usa un nombre corto, claro y reconocible.</li>
                            <li>La fecha de fin debe ser mayor o igual a la fecha de inicio.</li>
                            <li>Sube una imagen horizontal, mínimo 800x450 px.</li>
                            <li>Recomendado: imagen 1200x675 px para cards del portal público.</li>
                            <li>Si habrá brochure o temario, adjunta el documento.</li>
                            <li>Si deseas redirigir a otra plataforma, coloca el enlace externo.</li>
                        </ul>
                    </section>

                    <section class="cpl-card">
                        <div class="cpl-card__header">
                            <div>
                                <h2 class="cpl-card__title">Eventos recientes</h2>
                                <p class="cpl-card__subtitle">Últimos 10 registros guardados.</p>
                            </div>
                        </div>

                        <?php if (empty($eventosRecientes)): ?>
                            <div class="cpl-empty-box">
                                Aún no hay eventos registrados.
                            </div>
                        <?php else: ?>
                            <div class="cpl-recent-list">
                                <?php foreach ($eventosRecientes as $item): ?>
                                    <article class="cpl-recent-item">
                                        <div class="cpl-recent-item__icon">
                                            <i class="fa-regular fa-calendar-days"></i>
                                        </div>

                                        <div class="cpl-recent-item__content">
                                            <h3><?= htmlspecialchars($item['ce_nombre']) ?></h3>

                                            <div class="cpl-recent-meta">
                                                <span><?= htmlspecialchars($item['tce_nombre'] ?: 'Sin tipo') ?></span>
                                                <span>•</span>
                                                <span><?= htmlspecialchars((string)$item['ce_fecha_inicio']) ?></span>
                                            </div>

                                            <div class="cpl-recent-tags">
                                                <span class="cpl-tag <?= (int)$item['ce_estado'] === 1 ? 'cpl-tag--success' : 'cpl-tag--muted' ?>">
                                                    <?= (int)$item['ce_estado'] === 1 ? 'Activo' : 'Inactivo' ?>
                                                </span>

                                                <?php if (!empty($item['ce_imagen'])): ?>
                                                    <span class="cpl-tag">Imagen</span>
                                                <?php endif; ?>

                                                <?php if (!empty($item['ce_archivo'])): ?>
                                                    <span class="cpl-tag">Documento</span>
                                                <?php endif; ?>

                                                <?php if (!empty($item['ce_enlace'])): ?>
                                                    <span class="cpl-tag">Enlace</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </aside>
            </div>

            <script src="<?= htmlspecialchars($basePath) ?>/portal-admin/gestion_contenido/js/eventos.js"></script>
        </main>
    </div>
</div>
</body>
</html>