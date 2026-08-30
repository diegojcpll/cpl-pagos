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

        return date('d/m/Y', $ts);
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
      AND LOWER(TRIM(tce_nombre)) NOT IN ('cultural', 'turismo')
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

$opcionesAnios = array_map(static function ($a): array {
    return [
        'value' => (string)$a,
        'label' => (string)$a,
    ];
}, $anios ?: [$anioActual]);

$opcionesTipos = [
    [
        'value' => 'all',
        'label' => 'Todos',
    ],
    [
        'value' => 'C',
        'label' => 'Curso',
    ],
    [
        'value' => 'E',
        'label' => 'Evento',
    ],
];

/* ============================= */
/* CONFIGURACIÓN DE CARDS */
/* ============================= */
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
?>

<!DOCTYPE html>
<html lang="es">
<?php
$pageTitle = 'Calendario de actividades Institucionales';
$pageDescription = 'Calendario institucional del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque';
include dirname(__DIR__, 3) . '/includes/public/head.php';
?>

<script src="https://cdn.tailwindcss.com"></script>

<style>
.cpl-daily-card-component .cpl-card-principal__title{
    display:-webkit-box !important;
    -webkit-box-orient:vertical !important;
    -webkit-line-clamp:3 !important;

    overflow:hidden !important;
    text-overflow:ellipsis !important;

    line-height:1.35 !important;
    height:65px !important;
    min-height:65px !important;
    max-height:65px !important;

    white-space:normal !important;
}

.cpl-daily-card-component .cpl-card-principal__content{
    padding-top:14px !important;
}
</style>

<body>
    <?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

    <main class="container mx-auto min-h-screen px-4 py-4 md:px-12">
        <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

        <section
            data-initial-year="<?= cpl_e($anioSeleccionado) ?>"
            class="cpl-calendar-page w-full m-0 p-0 text-[#111111] font-[Inter,system-ui,sans-serif]

            [&_*]:box-border

            [&_.cpl-filter-group]:!flex
            [&_.cpl-filter-group]:items-center
            [&_.cpl-filter-group]:gap-2
            [&_.cpl-filter-group_label]:!text-[14px]
            [&_.cpl-filter-group_label]:!font-medium
            [&_.cpl-filter-group_label]:!text-black
            [&_.cpl-filter-group_label]:!m-0
            [&_.cpl-filter-group_label]:whitespace-nowrap
            [&_.cpl-filter-select]:!min-w-[160px]
            [&_.cpl-filter-select]:!h-10
            [&_.cpl-filter-select]:!min-h-10
            [&_.cpl-filter-select]:!rounded-lg
            [&_.cpl-filter-select]:!border-2
            [&_.cpl-filter-select]:!border-[#D1D5DB]
            [&_.cpl-filter-select]:!bg-white
            [&_.cpl-filter-select]:!text-[14px]
            [&_.cpl-filter-select]:!text-[#1A1A1A]

            [&_.cpl-calendar-card]:bg-white
            [&_.cpl-calendar-card]:border
            [&_.cpl-calendar-card]:border-[#d9d9d9]
            [&_.cpl-calendar-card]:rounded-[22px]
            [&_.cpl-calendar-card]:shadow-[0_8px_24px_rgba(0,0,0,0.04)]
            [&_.cpl-calendar-card]:p-4
            [&_.cpl-calendar-card]:min-h-[455px]
            [&_.cpl-calendar-card]:flex
            [&_.cpl-calendar-card]:flex-col

            [&_.cpl-calendar-header]:flex
            [&_.cpl-calendar-header]:items-center
            [&_.cpl-calendar-header]:justify-between
            [&_.cpl-calendar-header]:gap-[14px]
            [&_.cpl-calendar-header]:ml-6
            [&_.cpl-calendar-header]:mr-4
            [&_.cpl-calendar-month]:text-[20px]
            [&_.cpl-calendar-month]:font-extrabold
            [&_.cpl-calendar-month]:text-[#111111]

            [&_.cpl-calendar-nav]:flex
            [&_.cpl-calendar-nav]:items-center
            [&_.cpl-calendar-nav]:gap-2
            [&_.cpl-nav-btn]:!w-[42px]
            [&_.cpl-nav-btn]:!min-w-[42px]
            [&_.cpl-nav-btn]:!h-[42px]
            [&_.cpl-nav-btn]:!min-h-[42px]
            [&_.cpl-nav-btn]:!p-0
            [&_.cpl-nav-btn]:!rounded-xl
            [&_.cpl-nav-btn]:!text-[26px]
            [&_.cpl-nav-btn]:!font-light
            [&_.cpl-nav-btn]:!flex
            [&_.cpl-nav-btn]:!items-center
            [&_.cpl-nav-btn]:!justify-center
            [&_.cpl-nav-btn]:!leading-none
            [&_.cpl-nav-btn:disabled]:!opacity-35
            [&_.cpl-nav-btn:disabled]:!cursor-not-allowed

            [&_.cpl-weekdays]:grid
            [&_.cpl-weekdays]:grid-cols-7
            [&_.cpl-weekdays]:my-3
            [&_.cpl-weekdays_span]:text-center
            [&_.cpl-weekdays_span]:text-[13px]
            [&_.cpl-weekdays_span]:font-medium
            [&_.cpl-weekdays_span]:text-[#7b8190]
            [&_.cpl-weekdays_span]:uppercase

            [&_.cpl-days-grid]:grid
            [&_.cpl-days-grid]:grid-cols-7
            [&_.cpl-days-grid]:gap-x-[6px]
            [&_.cpl-days-grid]:gap-y-2
            [&_.cpl-days-grid]:grid-rows-[repeat(6,40px)]
            [&_.cpl-days-grid]:auto-rows-[40px]
            [&_.cpl-days-grid]:min-h-[280px]

            [&_.cpl-day]:relative
            [&_.cpl-day]:flex
            [&_.cpl-day]:items-center
            [&_.cpl-day]:justify-center
            [&_.cpl-day]:border-0
            [&_.cpl-day]:bg-transparent
            [&_.cpl-day]:rounded-xl
            [&_.cpl-day]:text-[16px]
            [&_.cpl-day]:font-medium
            [&_.cpl-day]:text-[#111111]
            [&_.cpl-day]:cursor-pointer
            [&_.cpl-day]:transition
            [&_.cpl-day]:duration-200
            [&_.cpl-day:hover]:bg-[#f6f6f6]
            [&_.cpl-day.is-outside-month]:text-[#b5b5b5]
            [&_.cpl-day.is-outside-month]:pointer-events-none
            [&_.cpl-day.is-selected]:bg-[#f5dadd]
            [&_.cpl-day.is-selected]:text-[#7d1f28]
            [&_.cpl-day.is-selected]:font-extrabold
            [&_.cpl-day.has-events]:after:content-['']
            [&_.cpl-day.has-events]:after:w-[5px]
            [&_.cpl-day.has-events]:after:h-[5px]
            [&_.cpl-day.has-events]:after:bg-[#c90000]
            [&_.cpl-day.has-events]:after:rounded-full
            [&_.cpl-day.has-events]:after:absolute
            [&_.cpl-day.has-events]:after:bottom-[5px]
            [&_.cpl-day.has-events]:after:left-1/2
            [&_.cpl-day.has-events]:after:-translate-x-1/2

            [&_.cpl-calendar-footer]:mt-auto
            [&_.cpl-calendar-footer]:flex
            [&_.cpl-calendar-footer]:justify-end
            [&_.cpl-calendar-footer]:items-center
            [&_.cpl-calendar-footer]:text-[13px]
            [&_.cpl-calendar-footer]:text-[#333333]
            [&_.cpl-calendar-footer_strong]:min-w-[92px]
            [&_.cpl-calendar-footer_strong]:text-center
            [&_.cpl-calendar-footer_strong]:px-3
            [&_.cpl-calendar-footer_strong]:py-2
            [&_.cpl-calendar-footer_strong]:rounded-[10px]
            [&_.cpl-calendar-footer_strong]:bg-[#f8f8f8]
            [&_.cpl-calendar-footer_strong]:border
            [&_.cpl-calendar-footer_strong]:border-[#ececec]
            [&_.cpl-calendar-footer_strong]:font-semibold

            [&_.cpl-section-head]:flex
            [&_.cpl-section-head]:items-center
            [&_.cpl-section-head]:justify-between
            [&_.cpl-section-head]:gap-[14px]
            [&_.cpl-section-head]:ml-6
            [&_.cpl-section-head]:mr-4
            [&_.cpl-section-title]:flex
            [&_.cpl-section-title]:items-center
            [&_.cpl-section-title]:gap-2
            [&_.cpl-section-title]:text-[18px]
            [&_.cpl-section-title]:font-extrabold
            [&_.cpl-section-title]:m-0
            [&_.cpl-section-title]:text-[#111111]
            [&_.cpl-section-title_i]:text-[#ff383c]
            [&_.cpl-section-title_i]:text-[18px]

            [&_.cpl-card-principal__media]:relative
            [&_.cpl-card-principal__media]:overflow-hidden
            [&_.cpl-card-principal__media]:bg-[#eeeeee]
            [&_.js-card-media-carousel]:relative
            [&_.js-card-media-carousel]:overflow-hidden
            [&_.js-card-media-carousel]:bg-[#eeeeee]

            [&_.cpl-card-principal__slide]:w-full
            [&_.cpl-card-principal__slide]:h-full
            [&_.cpl-card-principal__slide]:hidden
            [&_.cpl-card-principal__slide]:absolute
            [&_.cpl-card-principal__slide]:inset-0
            [&_.cpl-card-lista__slide]:w-full
            [&_.cpl-card-lista__slide]:h-full
            [&_.cpl-card-lista__slide]:hidden
            [&_.cpl-card-lista__slide]:absolute
            [&_.cpl-card-lista__slide]:inset-0
            [&_.cpl-card-principal__slide.is-active]:block
            [&_.cpl-card-principal__slide.is-active]:z-[2]
            [&_.cpl-card-lista__slide.is-active]:block
            [&_.cpl-card-lista__slide.is-active]:z-[2]

            [&_.cpl-card-principal__media_img]:w-full
            [&_.cpl-card-principal__media_img]:h-full
            [&_.cpl-card-principal__media_img]:object-cover
            [&_.cpl-card-principal__media_img]:block
            [&_.cpl-card-principal__media_video]:w-full
            [&_.cpl-card-principal__media_video]:h-full
            [&_.cpl-card-principal__media_video]:object-cover
            [&_.cpl-card-principal__media_video]:block
            [&_.cpl-card-lista__thumbnail_img]:w-full
            [&_.cpl-card-lista__thumbnail_img]:h-full
            [&_.cpl-card-lista__thumbnail_img]:object-cover
            [&_.cpl-card-lista__thumbnail_img]:block
            [&_.cpl-card-lista__thumbnail_video]:w-full
            [&_.cpl-card-lista__thumbnail_video]:h-full
            [&_.cpl-card-lista__thumbnail_video]:object-cover
            [&_.cpl-card-lista__thumbnail_video]:block

            [&_.cpl-card-principal__carousel-btn]:absolute
            [&_.cpl-card-principal__carousel-btn]:top-1/2
            [&_.cpl-card-principal__carousel-btn]:z-[5]
            [&_.cpl-card-principal__carousel-btn]:w-[30px]
            [&_.cpl-card-principal__carousel-btn]:h-[30px]
            [&_.cpl-card-principal__carousel-btn]:-translate-y-1/2
            [&_.cpl-card-principal__carousel-btn]:border-0
            [&_.cpl-card-principal__carousel-btn]:rounded-full
            [&_.cpl-card-principal__carousel-btn]:bg-white/90
            [&_.cpl-card-principal__carousel-btn]:text-[#C90000]
            [&_.cpl-card-principal__carousel-btn]:text-[23px]
            [&_.cpl-card-principal__carousel-btn]:font-normal
            [&_.cpl-card-principal__carousel-btn]:leading-none
            [&_.cpl-card-principal__carousel-btn]:flex
            [&_.cpl-card-principal__carousel-btn]:items-center
            [&_.cpl-card-principal__carousel-btn]:justify-center
            [&_.cpl-card-principal__carousel-btn]:cursor-pointer
            [&_.cpl-card-principal__carousel-btn]:p-0
            [&_.cpl-card-principal__carousel-btn]:shadow-[0_2px_8px_rgba(0,0,0,0.18)]
            [&_.cpl-card-principal__carousel-btn:hover]:bg-white
            [&_.cpl-card-principal__carousel-btn--prev]:left-2
            [&_.cpl-card-principal__carousel-btn--next]:right-2
            [&_.cpl-card-lista__carousel-btn]:absolute
            [&_.cpl-card-lista__carousel-btn]:top-1/2
            [&_.cpl-card-lista__carousel-btn]:z-[5]
            [&_.cpl-card-lista__carousel-btn]:w-[30px]
            [&_.cpl-card-lista__carousel-btn]:h-[30px]
            [&_.cpl-card-lista__carousel-btn]:-translate-y-1/2
            [&_.cpl-card-lista__carousel-btn]:border-0
            [&_.cpl-card-lista__carousel-btn]:rounded-full
            [&_.cpl-card-lista__carousel-btn]:bg-white/90
            [&_.cpl-card-lista__carousel-btn]:text-[#C90000]
            [&_.cpl-card-lista__carousel-btn]:text-[23px]
            [&_.cpl-card-lista__carousel-btn]:flex
            [&_.cpl-card-lista__carousel-btn]:items-center
            [&_.cpl-card-lista__carousel-btn]:justify-center
            [&_.cpl-card-lista__carousel-btn]:shadow-[0_2px_8px_rgba(0,0,0,0.18)]
            [&_.cpl-card-lista__carousel-btn--prev]:left-2
            [&_.cpl-card-lista__carousel-btn--next]:right-2

            [&_.cpl-daily-card-component]:!w-full
            [&_.cpl-daily-card-component]:!h-full
            [&_.cpl-daily-card-component]:!min-h-0
            [&_.cpl-daily-card-component]:!max-h-none
            [&_.cpl-daily-card-component]:!border-[1.5px]
            [&_.cpl-daily-card-component]:!border-[#7A7A7A]
            [&_.cpl-daily-card-component]:!rounded-2xl
            [&_.cpl-daily-card-component]:!overflow-hidden
            [&_.cpl-daily-card-component]:!bg-white
            [&_.cpl-daily-card-component:hover]:!border-[#B80201]
            [&_.cpl-daily-card-placeholder-component]:!w-full
            [&_.cpl-daily-card-placeholder-component]:!h-full
            [&_.cpl-daily-card-placeholder-component]:!border-[1.5px]
            [&_.cpl-daily-card-placeholder-component]:!border-[#7A7A7A]
            [&_.cpl-daily-card-placeholder-component]:!rounded-2xl
            [&_.cpl-daily-card-placeholder-component]:!overflow-hidden
            [&_.cpl-daily-card-placeholder-component]:!bg-white

            [&_.cpl-daily-card-component_.cpl-card-principal__media]:!h-[178px]
            [&_.cpl-daily-card-component_.cpl-card-principal__media]:!min-h-[178px]
            [&_.cpl-daily-card-component_.cpl-card-principal__media]:!max-h-[178px]
            [&_.cpl-daily-card-component_.cpl-card-principal__media]:!rounded-none
            [&_.cpl-daily-card-component_.cpl-card-principal__media]:!bg-[#eeeeee]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__image]:!h-[178px]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__image]:!min-h-[178px]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__image]:!max-h-[178px]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__image]:!rounded-none
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__image]:!bg-[#eeeeee]

            [&_.cpl-daily-card-component_.cpl-card-principal__content]:!p-[14px_16px_18px]
            [&_.cpl-daily-card-component_.cpl-card-principal__content]:!flex
            [&_.cpl-daily-card-component_.cpl-card-principal__content]:!flex-col
            [&_.cpl-daily-card-component_.cpl-card-principal__content]:!gap-2
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__content]:!p-[14px_16px_18px]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__content]:!flex
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__content]:!flex-col
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__content]:!gap-2

            [&_.cpl-daily-card-component_.cpl-card-principal__etiqueta]:!h-5
            [&_.cpl-daily-card-component_.cpl-card-principal__etiqueta]:!text-[#C80B2F]
            [&_.cpl-daily-card-component_.cpl-card-principal__etiqueta]:!text-[14px]
            [&_.cpl-daily-card-component_.cpl-card-principal__etiqueta]:!font-semibold
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__date]:!h-5
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__date]:!text-[#C80B2F]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__date]:!text-[14px]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__date]:!font-semibold

            [&_.cpl-daily-card-component_.cpl-card-principal__title]:!text-[16px]
            [&_.cpl-daily-card-component_.cpl-card-principal__title]:!leading-[1.35]
            [&_.cpl-daily-card-component_.cpl-card-principal__title]:!font-bold
            
           
            [&_.cpl-daily-card-component_.cpl-card-principal__title]:!m-0
            [&_.cpl-daily-card-component_.cpl-card-principal__title]:!text-[#242424]
            [&_.cpl-daily-card-component_.cpl-card-principal__title]:[display:-webkit-box]
            
           
            
            [&_.cpl-daily-card-component_.cpl-card-principal__title]:[-webkit-box-orient:vertical]
            [&_.cpl-daily-card-component_.cpl-card-principal__title]:!overflow-hidden
            [&_.cpl-daily-card-component_.cpl-card-principal__title]:!text-ellipsis
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__title]:!text-[16px]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__title]:!leading-[1.35]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__title]:!font-bold
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__title]:!h-11
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__title]:!min-h-11
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__title]:!m-0
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__title]:!text-[#242424]

            [&_.cpl-daily-card-component_.cpl-card-principal__subtitle]:!hidden
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__description]:!hidden

            [&_.cpl-daily-card-component_.cpl-card-principal__actions]:!mt-auto
            [&_.cpl-daily-card-component_.cpl-card-principal__actions]:!flex
            [&_.cpl-daily-card-component_.cpl-card-principal__actions]:!items-center
            [&_.cpl-daily-card-component_.cpl-card-principal__actions]:!gap-[10px]
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__actions]:!mt-auto
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__actions]:!flex
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__actions]:!items-center
            [&_.cpl-daily-card-placeholder-component_.cpl-card-sin-eventos__actions]:!gap-[10px]

            [&_.cpl-upcoming-card-component_.cpl-card-lista__content]:!p-[20px_24px_18px]
            [&_.cpl-upcoming-card-component_.cpl-card-lista__etiqueta]:!h-5
            [&_.cpl-upcoming-card-component_.cpl-card-lista__etiqueta]:!min-h-5
            [&_.cpl-upcoming-card-component_.cpl-card-lista__etiqueta]:!mb-2
            [&_.cpl-upcoming-card-component_.cpl-card-lista__etiqueta]:!gap-2
            [&_.cpl-upcoming-card-component_.cpl-card-lista__etiqueta]:!font-medium
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!h-6
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!min-h-6
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!my-[10px]
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!mb-2
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!text-[20px]
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!font-extrabold
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!text-[#111827]
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!leading-[1.2]
            [&_.cpl-upcoming-card-component_.cpl-card-lista__title]:!overflow-hidden
            [&_.cpl-upcoming-card-component_.cpl-card-lista__description]:!m-0
            [&_.cpl-upcoming-card-component_.cpl-card-lista__actions]:!gap-[10px]
            [&_.cpl-upcoming-card-component_.cpl-card-lista__actions]:!mt-[14px]
            [&_.cpl-upcoming-card-component_.cpl-card-lista__actions]:!p-0

            [&_.cpl-empty-state]:hidden
            [&_.cpl-empty-state]:border
            [&_.cpl-empty-state]:border-dashed
            [&_.cpl-empty-state]:border-[#d9d9d9]
            [&_.cpl-empty-state]:rounded-2xl
            [&_.cpl-empty-state]:px-5
            [&_.cpl-empty-state]:py-[30px]
            [&_.cpl-empty-state]:text-center
            [&_.cpl-empty-state]:text-[14px]
            [&_.cpl-empty-state]:text-[#737373]
            [&_.cpl-empty-state]:bg-[#fcfcfc]

            [&_.is-hidden]:!hidden

            max-[1180px]:[&_.cpl-calendar-card]:min-h-[455px]
            max-[768px]:[&_.cpl-filter-group]:w-full
            max-[768px]:[&_.cpl-filter-select]:!w-full
            max-[768px]:[&_.cpl-days-grid]:gap-x-1
            max-[768px]:[&_.cpl-days-grid]:gap-y-[6px]
            max-[768px]:[&_.cpl-days-grid]:grid-rows-[repeat(6,38px)]
            max-[768px]:[&_.cpl-days-grid]:auto-rows-[38px]
            max-[768px]:[&_.cpl-day]:text-[14px]
            max-[768px]:[&_.cpl-nav-btn]:!w-[38px]
            max-[768px]:[&_.cpl-nav-btn]:!min-w-[38px]
            max-[768px]:[&_.cpl-nav-btn]:!h-[38px]
            max-[768px]:[&_.cpl-nav-btn]:!min-h-[38px]">

            <div class="mb-4 flex flex-wrap items-center justify-between gap-4 max-md:flex-col max-md:items-start">
                <h1 class="m-0 text-[32px] font-bold leading-9 tracking-[-0.5px] text-gray-900 max-md:text-[28px]">
                    Calendario de actividades institucionales
                </h1>

                <div class="flex flex-wrap items-center gap-4 max-md:w-full">
                    <?php
                    renderSelectPrincipal([
                        'name' => 'publicationYear',
                        'id' => 'publicationYear',
                        'label' => 'Año de publicación:',
                        'selectedValue' => $anioSeleccionado,
                        'showPlaceholder' => false,
                        'options' => $opcionesAnios,
                        'extraClass' => 'cpl-filter-select',
                        'wrapperClass' => 'cpl-filter-group',
                    ]);
                    ?>

                    <?php
                    renderSelectPrincipal([
                        'name' => 'categoryFilter',
                        'id' => 'categoryFilter',
                        'label' => 'Filtrar por:',
                        'selectedValue' => 'all',
                        'showPlaceholder' => false,
                        'options' => $opcionesTipos,
                        'extraClass' => 'cpl-filter-select',
                        'wrapperClass' => 'cpl-filter-group',
                    ]);
                    ?>
                </div>
            </div>

            <div class="grid grid-cols-1 items-stretch gap-9 py-6 xl:grid-cols-[minmax(420px,1.25fr)_minmax(520px,1.08fr)]">
                <?php
                $calendarId = 'calendarioEventosPrincipal';
                $calendarInitialYear = $anioSeleccionado;
                $calendarInitialDate = date('Y-m-d');
                $calendarExtraClass = '';

                include dirname(__DIR__, 3) . '/includes/public/components/calendario-eventos.php';
                ?>

                <article class="flex min-h-[455px] flex-col overflow-visible rounded-[22px] border border-[#d9d9d9] bg-white shadow-[0_8px_24px_rgba(0,0,0,0.04)]">
                    <div class="cpl-section-head px-4 pt-4">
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

                    <div class="grid flex-1 grid-cols-1 gap-[14px] overflow-visible p-4 md:grid-cols-2" id="dailyActivities">
                        <?php foreach ($eventos as $evento): ?>
                            <div
                                class="cpl-daily-item js-event js-daily-event flex h-full min-h-0 w-full min-w-0 overflow-visible"
                                data-date="<?= cpl_e($evento['date']) ?>"
                                data-year="<?= cpl_e($evento['year']) ?>"
                                data-category="<?= cpl_e($evento['categoryCode']) ?>">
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
                        <div class="cpl-daily-item cpl-daily-placeholder flex h-full min-h-0 w-full min-w-0 overflow-visible">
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

            <article class="mt-4 rounded-[22px] border border-[#d9d9d9] bg-white p-4 shadow-[0_8px_24px_rgba(0,0,0,0.04)]">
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

                <div class="mt-4 flex flex-col gap-4" id="upcomingActivities">
                    <?php foreach ($eventos as $evento): ?>
                        <div
                            class="cpl-upcoming-item js-event js-upcoming-event"
                            data-date="<?= cpl_e($evento['date']) ?>"
                            data-year="<?= cpl_e($evento['year']) ?>"
                            data-category="<?= cpl_e($evento['categoryCode']) ?>">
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
