<?php

/**
 * Videos Institucionales - Portal Público CPL
 * 
 * Página que muestra los videos institucionales del Colegio de Periodistas 
 * del Perú - Consejo Departamental de Lambayeque.
 * Soporta vista de lista y cuadrícula (grid/list toggle).
 * Incluye filtros por año y categoría, paginación.
 */

$basePath = '';
$key_cat = 'prensa';         // Nivel 1
$key_sub  = 'galeria';       // Nivel 2
$key_page = 'videos';        // Nivel 3 

require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();

// ---- DATOS DESDE LA BASE DE DATOS ----
require_once dirname(__DIR__, 2) . '/controlador_sala_prensa.php';

$anioSeleccionado   = isset($_GET['anio'])   ? intval($_GET['anio'])           : (int) date('Y');
$filtroSeleccionado = isset($_GET['filtro']) ? $_GET['filtro']                 : '';
$paginaActual       = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$videosPorPagina    = 8;

$aniosDisponibles      = obtenerAniosDisponibles(TC_VIDEOS);
$categoriasDisponibles = obtenerEtiquetasPorTipo(TC_VIDEOS);

$resultado    = obtenerPublicaciones(TC_VIDEOS, $anioSeleccionado, (int) $filtroSeleccionado, $paginaActual, $videosPorPagina, $basePath . '/assets/img/video-thumbnail.png');
$videos       = $resultado['items'];
$totalPaginas = $resultado['totalPaginas'];
$paginaActual = $resultado['paginaActual'];

function formatearFechaVideo(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin fecha';
    }

    $fechaNormalizada = trim(mb_strtolower($fecha, 'UTF-8'));
    $meses = [
        'ene' => '01', 'enero' => '01',
        'feb' => '02', 'febrero' => '02',
        'mar' => '03', 'marzo' => '03',
        'abr' => '04', 'abril' => '04',
        'may' => '05', 'mayo' => '05',
        'jun' => '06', 'junio' => '06',
        'jul' => '07', 'julio' => '07',
        'ago' => '08', 'agosto' => '08',
        'sep' => '09', 'sept' => '09', 'septiembre' => '09',
        'oct' => '10', 'octubre' => '10',
        'nov' => '11', 'noviembre' => '11',
        'dic' => '12', 'diciembre' => '12',
    ];

    if (preg_match('/^(\d{1,2})\s+([[:alpha:]]+)\s+(\d{4})$/u', $fechaNormalizada, $matches)) {
        $mes = $meses[$matches[2]] ?? null;

        if ($mes) {
            return sprintf('%02d/%s/%04d', (int) $matches[1], $mes, (int) $matches[3]);
        }
    }

    try {
        return (new DateTime($fecha))->format('d/m/Y');
    } catch (Exception $e) {
        return $fecha;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php
// Variables para el head
$pageTitle = 'Videos Institucionales';
$pageDescription = 'Videos institucionales del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque. Asambleas, ceremonias, conferencias y más.';

include dirname(__DIR__, 2) . '/includes/public/head.php';
?>
<!-- CSS específico de la página -->
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/prensa-multimedia-shared.css">
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/videos-institucionales.css">
<style>
    #pageHeader {
        padding-top: 0;
        padding-bottom: 0;
    }

    #gridView {
        gap: 36px;
    }

    .video-grid-card .cpl-card-principal__etiqueta,
    .video-list-card .cpl-card-lista__etiqueta {
        height: 20px;
        min-height: 20px;
    }

    .video-list-card .cpl-card-lista__content {
        padding: 20px 24px 18px !important;
    }

    .video-list-card .cpl-card-lista__etiqueta {
        margin-bottom: 8px;
        gap: 8px;
        font-weight: 500;
    }

    .video-grid-card .cpl-card-principal__content {
        padding-top: 14px !important;
    }

    .video-grid-card .cpl-card-principal__title {
        height: 44px;
        min-height: 44px;
        margin: 0;
    }

    .video-list-card .cpl-card-lista__title {
        height: 24px;
        min-height: 24px;
        margin: 10px 0 8px;
        font-size: 20px;
        font-weight: 800;
        color: #111827;
        line-height: 1.2;
        display: -webkit-box;
        -webkit-line-clamp: 1;
        line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .video-list-card .cpl-card-lista__description {
        margin: 0;
    }

    .video-list-card .cpl-card-lista__actions {
        gap: 10px;
        margin-top: 14px !important;
        padding: 0 !important;
    }
</style>

<body>

    <!-- ==================== HEADER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>

    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

        <!-- ==================== BREADCRUMB ==================== -->
        <?php 
            # Estas variables deben estar acorde a lo puesto en el config/routes.php
            

        include dirname(__DIR__, 2) . '/includes/public/breadcrumbs.php';
        ?>

                <!-- Page Header with Filters -->
        <section class="page-header" id="pageHeader">
            <div class="page-header__top">
                <h1 class="page-header__title" id="pageTitle">Videos Institucionales</h1>

                    <div class="page-header__filters" id="pageFilters">
                        <!-- Year filter -->
                        <div class="page-header__filter-group">
                            <?php
                            $name = 'anio';
                            $id = 'yearFilter';
                            $label = 'Año de publicación:';
                            $selectedValue = $anioSeleccionado;
                            $showPlaceholder = false;
                            $wrapperClass = '';
                            $borderColor = '#D1D5DB';
                            $focusBorderColor = '#C90000';
                            $iconFocusColor = '#C90000';
                            $options = [];
                            foreach ($aniosDisponibles as $anio) {
                                $options[] = [
                                    'value' => (string) $anio,
                                    'label' => (string) $anio
                                ];
                            }
                            include dirname(__DIR__, 2) . '/includes/public/components/select-principal2.php';
                            ?>
                        </div>

                        <!-- Category filter -->
                        <div class="page-header__filter-group">
                            <?php
                            $name = 'filtro';
                            $id = 'categoryFilter';
                            $label = 'Filtrar por:';
                            $selectedValue = $filtroSeleccionado;
                            $showPlaceholder = false;
                            $wrapperClass = '';
                            $borderColor = '#D1D5DB';
                            $focusBorderColor = '#C90000';
                            $iconFocusColor = '#C90000';
                            $options = [];
                            foreach ($categoriasDisponibles as $val => $labelOpt) {
                                $options[] = [
                                    'value' => (string) $val,
                                    'label' => (string) $labelOpt
                                ];
                            }
                            include dirname(__DIR__, 2) . '/includes/public/components/select-principal2.php';
                            ?>
                        </div>

                        <!-- View Toggle Button -->
                        <button class="view-toggle" id="viewToggleBtn" type="button" title="Cambiar vista" aria-label="Cambiar vista entre lista y cuadrícula">
                            <span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url('<?php echo $basePath; ?>/assets/img/rectangle.grid.2x2.svg') no-repeat center; -webkit-mask-size: contain; mask: url('<?php echo $basePath; ?>/assets/img/rectangle.grid.2x2.svg') no-repeat center; mask-size: contain; vertical-align: middle;"></span>
                        </button>
                    </div>
                </div>

            <!-- Top Pagination -->
            <?php include __DIR__ . '/../../includes/public/pagination.php'; ?>
        </section>


        <!-- Videos Section -->
        <section class="multimedia-section" id="videosSection">
            <div class="multimedia-container" id="videosContainer">

                <!-- ====== LIST VIEW ====== -->
                <div class="multimedia-list" id="listView">
                    <?php foreach ($videos as $video): ?>
                        <?php
                        $title = $video['titulo'];
                        $subtitle = $video['descripcion'];
                        $description = $video['descripcion'];
                        $etiqueta = formatearFechaVideo($video['fecha']);
                        $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                        $image = $video['thumbnail'];
                        $imageAlt = $video['titulo'];
                        $fallbackImage = $basePath . '/assets/img/video-thumbnail.png';
                        $downloadHref = $video['download_url'];
                        $viewHref = $video['video_url'];
                        $downloadIcon = $basePath . '/assets/img/arrow.down.document.svg';
                        $viewIcon = $basePath . '/assets/img/play.circle.svg';
                        $downloadLabel = 'Descargar';
                        $viewLabel = 'Reproducir';
                        $viewAttributes = [
                            'data-play-video' => $video['video_url'],
                            'data-video-title' => $video['titulo'],
                            'target' => '_blank',
                            'rel' => 'noopener noreferrer'
                        ];
                        $showDownload = false;
                        $showView = true;
                        $showEtiqueta = true;
                        $showSubtitle = true;
                        $extraClass = 'video-list-card';
                        $cardBorderColor = '#C90000';
                        $cardBgColor = '#ffffff';
                        $etiquetaColor = '#C80B2F';
                        $titleColor = '#242424';
                        $subtitleColor = '#8E8E8E';
                        $descriptionColor = '#6B7280';
                        $downloadBgColor = '#909090';
                        $viewBgColor = '#D60000';
                        $thumbnailWidth = '240px';
                        $cardRadius = '15px';
                        $contentPadding = '20px 24px 18px';
                        include dirname(__DIR__, 2) . '/includes/public/components/card-lista.php';
                        ?>
                    <?php endforeach; ?>
                </div>

                    <!-- ====== GRID VIEW ====== -->
                    <div class="multimedia-grid hidden" id="gridView">
                        <?php foreach ($videos as $video): ?>
                            <?php
                            $component = 'card-principal3';
                            $title = $video['titulo'];
                            $subtitle = '';
                            $etiqueta = formatearFechaVideo($video['fecha']);
                            $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                            $image = $video['thumbnail'];
                            $imageAlt = $video['titulo'];
                            $fallbackImage = $basePath . '/assets/img/video-thumbnail.png';
                            $downloadHref = $video['download_url'];
                            $viewHref = $video['video_url'];
                            $downloadIcon = $basePath . '/assets/img/arrow.down.document.svg';
                            $viewIcon = $basePath . '/assets/img/play.circle.svg';
                            $downloadLabel = 'Descargar';
                            $viewLabel = 'Reproducir';
                            $viewAttributes = [
                                'data-play-video' => $video['video_url'],
                                'data-video-title' => $video['titulo'],
                                'target' => '_blank',
                                'rel' => 'noopener noreferrer'
                            ];
                            $showDownload = false;
                            $showView = true;
                            $showEtiqueta = true;
                            $showSubtitle = false;
                            $extraClass = 'video-grid-card';
                            $cardBorderColor = '#7A7A7A';
                            $cardBgColor = '#ffffff';
                            $etiquetaColor = '#C80B2F';
                            $titleColor = '#242424';
                            $subtitleColor = '#8E8E8E';
                            $downloadBgColor = '#909090';
                            $viewBgColor = '#D60000';
                            $cardWidth = '100%';
                            $cardHeight = 'auto';
                            $imageHeight = '178px';
                            $titleMinHeight = '44px';
                            $contentPadding = '16px 16px 18px';
                            $contentGap = '8px';
                            $imageFit = 'cover';
                            include dirname(__DIR__, 2) . '/includes/public/components/card-principal3.php';
                            ?>
                        <?php endforeach; ?>
                    </div>

                </div>

            <!-- Bottom Pagination -->
            <?php include __DIR__ . '/../../includes/public/pagination.php'; ?>
        </section>

    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

    <!-- ==================== VIDEO MODAL ==================== -->
    <div class="video-modal" id="videoModal" role="dialog" aria-modal="true" aria-label="Reproductor de video">
        <div class="video-modal__inner">
            <?php
                $icon = null;
                $slot = '<i class="fas fa-times"></i>';
                $slotIsHtml = true;
                $tag = 'button';
                $type = 'button';
                $id = 'modalClose';
                $ariaLabel = 'Cerrar modal';
                $extraClass = 'video-modal__close';
                $attributes = [];
                $bgColor = '#FFFFFF';
                $textColor = '#1A1A1A';
                $borderColor = '#FFFFFF';
                $hoverBgColor = '#C90000';
                $hoverTextColor = '#FFFFFF';
                include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
            ?>
            <video class="video-modal__video" id="modalVideo" controls>
                Tu navegador no soporta la reproducción de videos.
            </video>
            <div class="video-modal__title" id="modalTitle"></div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="<?php echo $basePath; ?>/assets/js/videos-institucionales.js"></script>

</body>

</html>
