<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
require_once dirname(__DIR__, 2) . '/api/auth.php';

// Página sin entrada en el menú: exige sesión y un permiso que solo el administrador
// tiene (ningún cargo lo recibe desde "Asignar permisos").
requireLogin('/login_admin.php');
requirePermission('convenios', 'view');

// Bug preexistente que quedó oculto mientras la página era accesible sin
// sesión (nadie llegaba a usarlo con datos reales): $pdo nunca se definía.
$pdo = DB::connect();

$pageTitle = 'Gestión de Convenios';
$basePath = BASE_PATH;
$currentSection = 'contenido';
$currentSubsection = 'publicaciones';

$successMessage = null;
$errorMessages = [];
$formData = [
    'conv_titulo' => '',
    'conv_descripcion' => '',
    'conv_categoria' => '',
    'conv_fecha' => date('Y-m-d'),
    'conv_estado' => '1',
];

$categoriasSugeridas = [
    'Educación',
    'Salud',
    'Capacitación',
    'Beneficios',
    'Institucional',
    'Universidades',
    'Empresas',
    'Descuentos'
];

function limpiarTexto(?string $value): string
{
    return trim((string)$value);
}

function slugifyFileName(string $fileName): string
{
    $fileName = pathinfo($fileName, PATHINFO_FILENAME);
    $fileName = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $fileName);
    $fileName = preg_replace('/[^a-zA-Z0-9_-]/', '-', $fileName);
    $fileName = preg_replace('/-+/', '-', (string)$fileName);
    $fileName = trim((string)$fileName, '-');

    return $fileName !== '' ? strtolower($fileName) : 'archivo';
}

function guardarArchivoSubido(array $file, string $projectRoot, string $relativeDir, array $allowedExtensions, int $maxSizeBytes): array
{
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

    $absoluteDir = $projectRoot . '/' . trim($relativeDir, '/');

    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0777, true) && !is_dir($absoluteDir)) {
        return ['', 'No se pudo crear la carpeta de destino.'];
    }

    $safeName = slugifyFileName($originalName);
    $finalName = $safeName . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $absolutePath = $absoluteDir . '/' . $finalName;

    if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
        return ['', 'No se pudo mover el archivo subido.'];
    }

    $relativePath = trim($relativeDir, '/') . '/' . $finalName;

    return [$relativePath, null];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['conv_titulo'] = limpiarTexto($_POST['conv_titulo'] ?? '');
    $formData['conv_descripcion'] = limpiarTexto($_POST['conv_descripcion'] ?? '');
    $formData['conv_categoria'] = limpiarTexto($_POST['conv_categoria'] ?? '');
    $formData['conv_fecha'] = limpiarTexto($_POST['conv_fecha'] ?? '');
    $formData['conv_estado'] = isset($_POST['conv_estado']) && $_POST['conv_estado'] === '0' ? '0' : '1';

    if ($formData['conv_titulo'] === '') {
        $errorMessages[] = 'El título del convenio es obligatorio.';
    }

    if ($formData['conv_descripcion'] === '') {
        $errorMessages[] = 'La descripción del convenio es obligatoria.';
    }

    if ($formData['conv_categoria'] === '') {
        $errorMessages[] = 'La categoría del convenio es obligatoria.';
    }

    if ($formData['conv_fecha'] === '') {
        $errorMessages[] = 'La fecha del convenio es obligatoria.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $formData['conv_fecha'])) {
        $errorMessages[] = 'La fecha del convenio no tiene un formato válido.';
    }

    $projectRoot = dirname(__DIR__, 2);

    $imagePath = '';
    $filePath = '';

    if (empty($errorMessages)) {
        [$imagePath, $imageError] = guardarArchivoSubido(
            $_FILES['conv_imagen'] ?? [],
            $projectRoot,
            'uploads/convenios/imagenes',
            ['jpg', 'jpeg', 'png', 'webp'],
            5 * 1024 * 1024
        );

        if ($imageError) {
            $errorMessages[] = 'Imagen: ' . $imageError;
        }

        [$filePath, $fileError] = guardarArchivoSubido(
            $_FILES['conv_archivo'] ?? [],
            $projectRoot,
            'uploads/convenios/documentos',
            ['pdf', 'doc', 'docx'],
            10 * 1024 * 1024
        );

        if ($fileError) {
            $errorMessages[] = 'Documento: ' . $fileError;
        }
    }

    if (empty($errorMessages)) {
        try {
            $sql = "INSERT INTO CONVENIO (
                        conv_titulo,
                        conv_descripcion,
                        conv_categoria,
                        conv_fecha,
                        conv_imagen,
                        conv_archivo,
                        conv_estado
                    ) VALUES (
                        :titulo,
                        :descripcion,
                        :categoria,
                        :fecha,
                        :imagen,
                        :archivo,
                        :estado
                    )";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':titulo' => $formData['conv_titulo'],
                ':descripcion' => $formData['conv_descripcion'],
                ':categoria' => $formData['conv_categoria'],
                ':fecha' => $formData['conv_fecha'],
                ':imagen' => $imagePath,
                ':archivo' => $filePath,
                ':estado' => (int)$formData['conv_estado'],
            ]);

            $successMessage = 'Convenio registrado correctamente.';

            $formData = [
                'conv_titulo' => '',
                'conv_descripcion' => '',
                'conv_categoria' => '',
                'conv_fecha' => date('Y-m-d'),
                'conv_estado' => '1',
            ];
        } catch (Throwable $e) {
            $errorMessages[] = 'No se pudo registrar el convenio: ' . $e->getMessage();
        }
    }
}

$conveniosRecientes = [];

try {
    $stmt = $pdo->query("
        SELECT
            conv_id,
            conv_titulo,
            conv_categoria,
            conv_fecha,
            conv_imagen,
            conv_archivo,
            conv_estado
        FROM CONVENIO
        ORDER BY conv_id DESC
        LIMIT 10
    ");
    $conveniosRecientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errorMessages[] = 'No se pudieron cargar los convenios recientes.';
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

        <main class="admin-main convenios-admin-page">
            <link rel="stylesheet" href="<?= htmlspecialchars($basePath) ?>/portal-admin/gestion_contenido/css/convenios.css">

            <div class="admin-page-header">
                <div>
                    <p class="admin-page-eyebrow">Panel de administración</p>
                    <h1 class="admin-page-title">Registrar convenios</h1>
                    <p class="admin-page-description">
                        Crea nuevos convenios institucionales, adjunta una imagen y sube el documento oficial para mostrarlo en el portal público.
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

            <div class="convenios-admin-grid">
                <section class="cpl-card">
                    <div class="cpl-card__header">
                        <div>
                            <h2 class="cpl-card__title">Nuevo convenio</h2>
                            <p class="cpl-card__subtitle">Completa la información principal del convenio.</p>
                        </div>
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="cpl-form" id="convenioForm" novalidate>
                        <div class="cpl-form__grid">
                            <div class="cpl-field cpl-field--full">
                                <label for="conv_titulo" class="cpl-label">Título del convenio</label>
                                <input
                                    type="text"
                                    id="conv_titulo"
                                    name="conv_titulo"
                                    class="cpl-input"
                                    maxlength="255"
                                    required
                                    value="<?= htmlspecialchars($formData['conv_titulo']) ?>"
                                    placeholder="Ej. Convenio con Universidad Nacional Pedro Ruiz Gallo"
                                >
                            </div>

                            <div class="cpl-field">
                                <label for="conv_categoria" class="cpl-label">Categoría</label>
                                <input
                                    type="text"
                                    id="conv_categoria"
                                    name="conv_categoria"
                                    class="cpl-input"
                                    list="categoriasConvenio"
                                    required
                                    value="<?= htmlspecialchars($formData['conv_categoria']) ?>"
                                    placeholder="Ej. Educación"
                                >
                                <datalist id="categoriasConvenio">
                                    <?php foreach ($categoriasSugeridas as $categoria): ?>
                                        <option value="<?= htmlspecialchars($categoria) ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>

                            <div class="cpl-field">
                                <label for="conv_fecha" class="cpl-label">Fecha</label>
                                <input
                                    type="date"
                                    id="conv_fecha"
                                    name="conv_fecha"
                                    class="cpl-input"
                                    required
                                    value="<?= htmlspecialchars($formData['conv_fecha']) ?>"
                                >
                            </div>

                            <div class="cpl-field cpl-field--full">
                                <label for="conv_descripcion" class="cpl-label">Descripción</label>
                                <textarea
                                    id="conv_descripcion"
                                    name="conv_descripcion"
                                    class="cpl-textarea"
                                    rows="5"
                                    required
                                    placeholder="Describe el alcance, beneficios y objetivo del convenio."
                                ><?= htmlspecialchars($formData['conv_descripcion']) ?></textarea>
                            </div>

                            <div class="cpl-field">
                                <label for="conv_imagen" class="cpl-label">Imagen del convenio</label>
                                <input
                                    type="file"
                                    id="conv_imagen"
                                    name="conv_imagen"
                                    class="cpl-input-file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                >
                                <small class="cpl-help-text">Formatos permitidos: JPG, PNG, WEBP. Máximo 5 MB.</small>
                                <div class="cpl-file-preview" id="imagePreviewText">No se ha seleccionado imagen.</div>
                            </div>

                            <div class="cpl-field">
                                <label for="conv_archivo" class="cpl-label">Documento del convenio</label>
                                <input
                                    type="file"
                                    id="conv_archivo"
                                    name="conv_archivo"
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
                                    <input type="radio" name="conv_estado" value="1" <?= $formData['conv_estado'] === '1' ? 'checked' : '' ?>>
                                    <span>Activo</span>
                                </label>

                                <label class="cpl-radio-option">
                                    <input type="radio" name="conv_estado" value="0" <?= $formData['conv_estado'] === '0' ? 'checked' : '' ?>>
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
                                Guardar convenio
                            </button>
                        </div>
                    </form>
                </section>

                <aside class="cpl-sidebar-stack">
                    <section class="cpl-card">
                        <div class="cpl-card__header">
                            <div>
                                <h2 class="cpl-card__title">Recomendaciones</h2>
                                <p class="cpl-card__subtitle">Buenas prácticas para registrar convenios.</p>
                            </div>
                        </div>

                        <ul class="cpl-tips-list">
                            <li>Usa un título claro y reconocible.</li>
                            <li>La descripción debe resumir el beneficio del convenio.</li>
                            <li>Sube una imagen ligera y bien recortada.</li>
                            <li>Adjunta el PDF oficial o el documento firmado.</li>
                            <li>Si no debe mostrarse aún, márcalo como inactivo.</li>
                        </ul>
                    </section>

                    <section class="cpl-card">
                        <div class="cpl-card__header">
                            <div>
                                <h2 class="cpl-card__title">Convenios recientes</h2>
                                <p class="cpl-card__subtitle">Últimos 10 registros guardados.</p>
                            </div>
                        </div>

                        <?php if (empty($conveniosRecientes)): ?>
                            <div class="cpl-empty-box">
                                Aún no hay convenios registrados.
                            </div>
                        <?php else: ?>
                            <div class="cpl-recent-list">
                                <?php foreach ($conveniosRecientes as $item): ?>
                                    <article class="cpl-recent-item">
                                        <div class="cpl-recent-item__icon">
                                            <i class="fa-regular fa-file-lines"></i>
                                        </div>

                                        <div class="cpl-recent-item__content">
                                            <h3><?= htmlspecialchars($item['conv_titulo']) ?></h3>

                                            <div class="cpl-recent-meta">
                                                <span><?= htmlspecialchars($item['conv_categoria'] ?: 'Sin categoría') ?></span>
                                                <span>•</span>
                                                <span><?= htmlspecialchars($item['conv_fecha'] ?: 'Sin fecha') ?></span>
                                            </div>

                                            <div class="cpl-recent-tags">
                                                <span class="cpl-tag <?= (int)$item['conv_estado'] === 1 ? 'cpl-tag--success' : 'cpl-tag--muted' ?>">
                                                    <?= (int)$item['conv_estado'] === 1 ? 'Activo' : 'Inactivo' ?>
                                                </span>

                                                <?php if (!empty($item['conv_imagen'])): ?>
                                                    <span class="cpl-tag">Imagen</span>
                                                <?php endif; ?>

                                                <?php if (!empty($item['conv_archivo'])): ?>
                                                    <span class="cpl-tag">Documento</span>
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

            <script src="<?= htmlspecialchars($basePath) ?>/portal-admin/gestion_contenido/js/convenios.js"></script>
        </main>
    </div>
</div>
</body>
</html>