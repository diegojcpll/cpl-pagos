<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect();

$key_cat  = 'comunidad';
$key_sub  = 'agenda';
$key_page = 'calendario';

/* ============================= */
/* HELPERS */
/* ============================= */
if (!function_exists('cpl_e')) {
    function cpl_e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('cpl_url')) {
    function cpl_url(?string $path, string $basePath = ''): string
    {
        $path = trim((string)$path);

        if ($path === '') {
            return '';
        }

        if (preg_match('/^(https?:)?\/\//i', $path)) {
            return $path;
        }

        if ($path[0] === '/') {
            return rtrim($basePath, '/') . $path;
        }

        return rtrim($basePath, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('cpl_fecha_larga')) {
    function cpl_fecha_larga(?string $fecha): string
    {
        if (!$fecha) {
            return '';
        }

        $ts = strtotime($fecha);

        if (!$ts) {
            return '';
        }

        $meses = [
            'ene', 'feb', 'mar', 'abr',
            'may', 'jun', 'jul', 'ago',
            'sep', 'oct', 'nov', 'dic'
        ];

        return (int)date('d', $ts) . ' ' . $meses[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }
}

if (!function_exists('cpl_media_tipo')) {
    function cpl_media_tipo(?string $tipo, ?string $mime, ?string $ruta): string
    {
        $tipo = strtolower(trim((string)$tipo));
        $mime = strtolower(trim((string)$mime));
        $ruta = strtolower(trim((string)$ruta));

        if (
            in_array($tipo, ['video', 'videos', 'vid'], true) ||
            str_starts_with($mime, 'video/') ||
            preg_match('/\.(mp4|webm|ogg|mov|m4v)$/i', $ruta)
        ) {
            return 'video';
        }

        return 'image';
    }
}

/* ============================= */
/* COMPONENTES */
/* ============================= */
if (!function_exists('renderSelectPrincipal')) {
    function renderSelectPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/select-principal2.php';
    }
}

if (!function_exists('renderBotonTerciario')) {
    function renderBotonTerciario(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/boton-terciario.php';
    }
}

if (!function_exists('renderCardPrincipal')) {
    function renderCardPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/card-principal-carrusel.php';
    }
}

if (!function_exists('renderCardLista')) {
    function renderCardLista(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/card-lista-carrusel.php';
    }
}

/* ============================= */
/* CONSULTA DE TIPOS */
/* ============================= */
$sqlTipos = "
    SELECT
        tce_id,
        tce_tipo,
        tce_nombre
    FROM TIPO_CURSO_EVENTO
    WHERE tce_estado = 1
      AND (
            tce_nombre LIKE '%Cultura%'
         OR tce_nombre LIKE '%Turismo%'
      )
    ORDER BY tce_nombre ASC
";

$stmtTipos = $pdo->prepare($sqlTipos);
$stmtTipos->execute();
$tipos = $stmtTipos->fetchAll(PDO::FETCH_ASSOC);

/* ============================= */
/* CONSULTA DE AÑOS */
/* ============================= */
$sqlAnios = "
    SELECT DISTINCT
        YEAR(ce.ce_fecha_inicio) AS anio
    FROM CURSO_EVENTO ce
    INNER JOIN TIPO_CURSO_EVENTO tce
        ON ce.tce_id = tce.tce_id
    WHERE ce.ce_estado = 1
      AND tce.tce_estado = 1
      AND ce.ce_fecha_inicio IS NOT NULL
      AND (
            tce.tce_nombre LIKE '%Cultura%'
         OR tce.tce_nombre LIKE '%Turismo%'
      )
    ORDER BY anio DESC
";

$stmtAnios = $pdo->prepare($sqlAnios);
$stmtAnios->execute();
$aniosBD = $stmtAnios->fetchAll(PDO::FETCH_COLUMN);

$anioActual = (int)date('Y');
$anios = array_unique(array_merge($aniosBD ?: [], [$anioActual, $anioActual + 1, $anioActual + 2]));
sort($anios, SORT_NUMERIC);

/* ============================= */
/* COLUMNA ce_enlace */
/* ============================= */
$columnaEnlace = 'ce_enlace';

try {
    $columnas = $pdo->query("SHOW COLUMNS FROM CURSO_EVENTO")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($columnas as $columna) {
        if (trim((string)$columna) === 'ce_enlace') {
            $columnaEnlace = $columna;
            break;
        }
    }
} catch (PDOException $e) {
    $columnaEnlace = 'ce_enlace';
}

$columnaEnlaceSql = '`' . str_replace('`', '``', $columnaEnlace) . '`';

/* ============================= */
/* CONSULTA DE EVENTOS */
/* ============================= */
$sqlEventos = "
    SELECT
        ce.ce_id,
        ce.ce_nombre,
        ce.ce_descripcion,
        ce.ce_fecha_inicio,
        ce.ce_fecha_fin,
        ce.ce_horas,
        ce.ce_creditos,
        ce.ce_archivo,
        ce.$columnaEnlaceSql AS ce_enlace,
        ce.ce_costo_colegiado,
        ce.ce_costo_externo,

        tce.tce_tipo,
        tce.tce_nombre
    FROM CURSO_EVENTO ce
    INNER JOIN TIPO_CURSO_EVENTO tce
        ON ce.tce_id = tce.tce_id
    WHERE ce.ce_estado = 1
      AND tce.tce_estado = 1
      AND ce.ce_fecha_inicio IS NOT NULL
      AND (
            tce.tce_nombre LIKE '%Cultura%'
         OR tce.tce_nombre LIKE '%Turismo%'
      )
    ORDER BY ce.ce_fecha_inicio ASC
";

$stmtEventos = $pdo->prepare($sqlEventos);
$stmtEventos->execute();
$eventosBD = $stmtEventos->fetchAll(PDO::FETCH_ASSOC);

/* ============================= */
/* CONSULTA DE ARCHIVOS MULTIMEDIA */
/* ============================= */
$idsEventos = array_values(array_filter(array_map(static function ($row) {
    return (int)($row['ce_id'] ?? 0);
}, $eventosBD)));

$mediaPorEvento = [];

if (!empty($idsEventos)) {
    $placeholders = implode(',', array_fill(0, count($idsEventos), '?'));

    $sqlMedia = "
        SELECT
            cea_id,
            ce_id,
            cea_nombre_original,
            cea_ruta,
            cea_tipo,
            cea_mime,
            cea_size
        FROM CURSO_EVENTO_ARCHIVO
        WHERE cea_estado = 1
          AND ce_id IN ($placeholders)
          AND (
                LOWER(cea_tipo) IN ('img', 'imagen', 'image', 'video', 'videos', 'vid')
                OR LOWER(cea_mime) LIKE 'image/%'
                OR LOWER(cea_mime) LIKE 'video/%'
                OR LOWER(cea_ruta) REGEXP '\\\\.(jpg|jpeg|png|webp|gif|mp4|webm|ogg|mov|m4v)$'
              )
        ORDER BY ce_id ASC, cea_id ASC
    ";

    $stmtMedia = $pdo->prepare($sqlMedia);
    $stmtMedia->execute($idsEventos);
    $mediaBD = $stmtMedia->fetchAll(PDO::FETCH_ASSOC);

    foreach ($mediaBD as $media) {
        $ceId = (int)($media['ce_id'] ?? 0);
        $ruta = cpl_url($media['cea_ruta'] ?? '', $basePath);

        if ($ceId <= 0 || $ruta === '') {
            continue;
        }

        $mediaPorEvento[$ceId][] = [
            'src' => $ruta,
            'ruta' => $ruta,
            'type' => cpl_media_tipo($media['cea_tipo'] ?? '', $media['cea_mime'] ?? '', $media['cea_ruta'] ?? ''),
            'tipo' => $media['cea_tipo'] ?? '',
            'mime' => $media['cea_mime'] ?? '',
            'alt' => $media['cea_nombre_original'] ?? '',
            'nombre' => $media['cea_nombre_original'] ?? '',
        ];
    }
}

/* ============================= */
/* NORMALIZAR EVENTOS */
/* ============================= */
$eventos = [];

foreach ($eventosBD as $row) {
    $fechaInicio = $row['ce_fecha_inicio'] ?? null;

    if (!$fechaInicio || !strtotime($fechaInicio)) {
        continue;
    }

    $ceId = (int)($row['ce_id'] ?? 0);
    $fecha = date('Y-m-d', strtotime($fechaInicio));

    $archivo = cpl_url($row['ce_archivo'] ?? '', $basePath);
    $enlace = cpl_url($row['ce_enlace'] ?? '', $basePath);

    $mediaItems = $mediaPorEvento[$ceId] ?? [];

    $imagenPrincipal = '';
    foreach ($mediaItems as $media) {
        if (($media['type'] ?? '') === 'image') {
            $imagenPrincipal = $media['src'];
            break;
        }
    }

    if ($imagenPrincipal === '' && !empty($mediaItems)) {
        $imagenPrincipal = $mediaItems[0]['src'];
    }

    $eventos[] = [
        'id' => $ceId,
        'title' => $row['ce_nombre'] ?? '',
        'category' => $row['tce_nombre'] ?? '',
        'categoryCode' => $row['tce_tipo'] ?? '',
        'date' => $fecha,
        'year' => date('Y', strtotime($fecha)),
        'description' => $row['ce_descripcion'] ?? '',
        'image' => $imagenPrincipal ?: $basePath . '/assets/img/evento-thumbnail.jpg',
        'mediaItems' => $mediaItems,
        'file' => $archivo,
        'link' => $enlace,
    ];
}

$anioSeleccionado = in_array($anioActual, array_map('intval', $anios), true)
    ? (string)$anioActual
    : (string)($anios[0] ?? $anioActual);

/* ============================= */
/* OPCIONES PARA COMPONENTES */
/* ============================= */
$opcionesAnios = array_map(static function ($a): array {
    return [
        'value' => (string)$a,
        'label' => (string)$a,
    ];
}, $anios ?: [$anioActual]);

$opcionesTipos = [['value' => 'all', 'label' => 'Todos']];
foreach ($tipos as $tipo) {
    $opcionesTipos[] = ['value' => $tipo['tce_nombre'], 'label' => $tipo['tce_nombre']];
}

if (!function_exists('cpl_event_card_config')) {
    function cpl_event_card_config(array $evento, string $basePath): array
    {
        $tieneArchivo = !empty(trim((string)($evento['file'] ?? '')));
        $tieneEnlace = !empty(trim((string)($evento['link'] ?? '')));

        $textoSinDocumento = "Sin\nDocumento";

        return [
            'basePath' => $basePath,

            'title' => $evento['title'],
            'subtitle' => $evento['description'],
            'description' => $evento['description'],

            'etiqueta' => cpl_fecha_larga($evento['date']),
            'etiquetaIcon' => $basePath . '/assets/img/calendar.svg',

            'image' => $evento['image'],
            'mediaItems' => $evento['mediaItems'] ?? [],
            'imageAlt' => $evento['title'],
            'fallbackImage' => $basePath . '/assets/img/evento-thumbnail.jpg',

            'downloadHref' => $tieneArchivo ? $evento['file'] : '#',
            'viewHref' => $tieneEnlace ? $evento['link'] : '#',

            'downloadLabel' => $tieneArchivo ? 'Descargar' : $textoSinDocumento,
            'viewLabel' => $tieneEnlace ? 'Visualizar' : $textoSinDocumento,

            'downloadIcon' => $tieneArchivo ? $basePath . '/assets/img/arrow.down.document.svg' : '',
            'viewIcon' => $tieneEnlace ? $basePath . '/assets/img/eye.svg' : '',

            'showDownload' => true,
            'showView' => true,

            'downloadBgColor' => $tieneArchivo ? '#8E8E93' : '#B8B8B8',
            'viewBgColor' => '#C90000',

            'downloadAttributes' => $tieneArchivo
                ? [
                    'target' => '_blank',
                    'rel' => 'noopener noreferrer',
                    'title' => 'Abrir documento',
                    'data-action' => 'descargar',
                ]
                : [
                    'data-disabled' => 'true',
                    'aria-disabled' => 'true',
                    'role' => 'link',
                    'title' => 'No hay documento disponible',
                    'data-action' => 'descargar',
                ],

            'viewAttributes' => $tieneEnlace
                ? [
                    'target' => '_blank',
                    'rel' => 'noopener noreferrer',
                    'title' => 'Visualizar enlace',
                    'data-action' => 'visualizar',
                ]
                : [
                    'data-disabled' => 'true',
                    'aria-disabled' => 'true',
                    'role' => 'link',
                    'title' => 'No hay enlace disponible',
                    'data-action' => 'visualizar',
                ],
        ];
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<?php
$pageTitle = 'Calendario de actividades culturales y turísticas';
$pageDescription = 'Calendario institucional del Colegio de Periodistas de Lambayeque';

include dirname(__DIR__, 3) . '/includes/public/head.php';

?>

<link rel="stylesheet" href="<?= cpl_e($basePath) ?>/assets/css/calendario.css?v=<?= time(); ?>">

<body>
    <?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

    <main class="container mx-auto py-4 px-4 md:px-12 min-h-screen">
        <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

        <section class="cpl-calendar-page" data-initial-year="<?= cpl_e($anioSeleccionado) ?>">
            <div class="cpl-page-head mb-4">
                <h1 class="cpl-page-title">Calendario de cultura y turismo</h1>
                <div class="cpl-page-filters">
                    <?php renderSelectPrincipal([
                        'name' => 'publicationYear',
                        'id' => 'publicationYear',
                        'label' => 'Año de publicación:',
                        'selectedValue' => $anioSeleccionado,
                        'showPlaceholder' => false,
                        'options' => $opcionesAnios,
                        'extraClass' => 'cpl-filter-select',
                        'wrapperClass' => 'cpl-filter-group'
                    ]); ?>
                    <?php renderSelectPrincipal([
                        'name' => 'categoryFilter',
                        'id' => 'categoryFilter',
                        'label' => 'Filtrar por:',
                        'selectedValue' => 'all',
                        'showPlaceholder' => false,
                        'options' => $opcionesTipos,
                        'extraClass' => 'cpl-filter-select',
                        'wrapperClass' => 'cpl-filter-group'
                    ]); ?>
                </div>
            </div>
            <div class="cpl-layout py-[24px]">
                <?php
                $calendarId = 'calendarioEventosCultura';
                $calendarInitialYear = $anioSeleccionado;
                $calendarInitialDate = date('Y-m-d');
                $calendarExtraClass = '';
                include dirname(__DIR__, 3) . '/includes/public/components/calendario-eventos.php';
                ?>

                <article class="cpl-panel cpl-daily-panel">
                    <div class="cpl-section-head">
                        <h2 class="cpl-section-title">
                            <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
                            Actividades diarias
                        </h2>

                        <div class="cpl-calendar-nav">
                            <?php
                            renderBotonTerciario([
                                'slot' => '‹',
                                'tag' => 'button',
                                'type' => 'button',
                                'id' => 'prevDayBtn',
                                'ariaLabel' => 'Actividad diaria anterior',
                                'bgColor' => '#FFFFFF',
                                'textColor' => '#4B5563',
                                'borderColor' => '#D1D5DB',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'extraClass' => 'cpl-nav-btn',
                            ]);
                            ?>

                            <?php
                            renderBotonTerciario([
                                'slot' => '›',
                                'tag' => 'button',
                                'type' => 'button',
                                'id' => 'nextDayBtn',
                                'ariaLabel' => 'Actividad diaria siguiente',
                                'bgColor' => '#FFFFFF',
                                'textColor' => '#4B5563',
                                'borderColor' => '#D1D5DB',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'extraClass' => 'cpl-nav-btn',
                            ]);
                            ?>
                        </div>
                    </div>

                    <div class="cpl-daily-grid" id="dailyActivities">
                        <?php foreach ($eventos as $evento): ?>
                            <div
                                class="cpl-daily-item js-event js-daily-event"
                                data-date="<?= cpl_e($evento['date']) ?>"
                                data-year="<?= cpl_e($evento['year']) ?>"
                                data-category="<?= cpl_e($evento['category']) ?>">
                                <?php
                                renderCardPrincipal(array_merge(
                                    cpl_event_card_config($evento, $basePath),
                                    [
                                        'component' => 'card-principal',
                                        'extraClass' => 'cpl-daily-card-component',

                                        'cardWidth' => '100%',
                                        'cardHeight' => 'auto',
                                        'imageHeight' => '178px',
                                        'contentPadding' => '16px 16px 18px',
                                        'contentGap' => '8px',
                                        'cardGap' => '0px',
                                        'imageFit' => 'cover',

                                        'showSubtitle' => false,
                                        'titleMinHeight' => '44px',
                                        'cardBorderColor' => '#7A7A7A',
                                        'cardBgColor' => '#ffffff',
                                        'etiquetaColor' => '#C80B2F',
                                        'titleColor' => '#242424',
                                        'downloadBgColor' => '#909090',
                                        'viewBgColor' => '#D60000',
                                    ]
                                ));
                                ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="cpl-empty-state" id="emptyDaily">
                            No hay actividades programadas para esta fecha.
                        </div>
                    </div>

                    <template id="dailyPlaceholderTemplate">
                        <div class="cpl-daily-item cpl-daily-placeholder">
                            <?php
                            $emptyTitle = 'No hay más eventos';
                            $emptyDescription = 'No hay más eventos';
                            $emptyDateLabel = 'Próximamente';

                            $emptyExtraClass = 'cpl-daily-card-component cpl-daily-card-placeholder-component';
                            $emptyComponent = 'card-principal';

                            $emptyCardWidth = '100%';
                            $emptyCardHeight = 'auto';
                            $emptyImageHeight = '178px';
                            $emptyContentPadding = '16px 16px 18px';

                            include dirname(__DIR__, 3) . '/includes/public/components/card-sin-eventos.php';
                            ?>
                        </div>
                    </template>
                </article>
            </div>

            <article class="cpl-panel cpl-upcoming-panel">
                <div class="cpl-section-head">
                    <h2 class="cpl-section-title">
                        <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
                        Próximas actividades
                    </h2>

                    <div class="cpl-calendar-nav">
                        <?php
                        renderBotonTerciario([
                            'slot' => '‹',
                            'tag' => 'button',
                            'type' => 'button',
                            'id' => 'prevUpcomingBtn',
                            'ariaLabel' => 'Actividades anteriores',
                            'bgColor' => '#FFFFFF',
                            'textColor' => '#4B5563',
                            'borderColor' => '#D1D5DB',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#C90000',
                            'extraClass' => 'cpl-nav-btn',
                        ]);
                        ?>

                        <?php
                        renderBotonTerciario([
                            'slot' => '›',
                            'tag' => 'button',
                            'type' => 'button',
                            'id' => 'nextUpcomingBtn',
                            'ariaLabel' => 'Actividades siguientes',
                            'bgColor' => '#FFFFFF',
                            'textColor' => '#4B5563',
                            'borderColor' => '#D1D5DB',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#C90000',
                            'extraClass' => 'cpl-nav-btn',
                        ]);
                        ?>
                    </div>
                </div>

                <div class="cpl-upcoming-list" id="upcomingActivities">
                    <?php foreach ($eventos as $evento): ?>
                        <div
                            class="cpl-upcoming-item js-event js-upcoming-event"
                            data-date="<?= cpl_e($evento['date']) ?>"
                            data-year="<?= cpl_e($evento['year']) ?>"
                            data-category="<?= cpl_e($evento['category']) ?>">
                            <?php
                            renderCardLista(array_merge(
                                cpl_event_card_config($evento, $basePath),
                                [
                                    'extraClass' => 'cpl-upcoming-card-component',
                                    'thumbnailWidth' => '240px',
                                    'cardRadius' => '15px',
                                    'contentPadding' => '20px 24px 18px',
                                    'cardBorderColor' => '#C90000',
                                    'cardBgColor' => '#ffffff',
                                    'etiquetaColor' => '#C80B2F',
                                    'titleColor' => '#242424',
                                    'subtitleColor' => '#8E8E8E',
                                    'descriptionColor' => '#6B7280',
                                    'downloadBgColor' => '#909090',
                                    'viewBgColor' => '#D60000',
                                    'showSubtitle' => true,
                                ]
                            ));
                            ?>
                        </div>
                    <?php endforeach; ?>

                    <div class="cpl-empty-state" id="emptyUpcoming">
                        No hay próximas actividades disponibles con los filtros seleccionados.
                    </div>
                </div>
            </article>

        </section>
    </main>

    <?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>
    <script src="<?= cpl_e($basePath) ?>/assets/js/calendario.js?v=<?= time(); ?>"></script>
</body>

</html>
