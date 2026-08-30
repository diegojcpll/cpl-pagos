<?php

/**
 * Galería de Fotos - Portal Público CPL
 *
 * Página que muestra la galería fotográfica del Colegio de Periodistas
 * del Perú - Consejo Departamental de Lambayeque.
 * Soporta vista de lista y cuadrícula (grid/list toggle).
 * Incluye filtros por año y categoría, paginación.
 */

$basePath = '';
$key_cat  = 'prensa';    // Nivel 1
$key_sub  = 'galeria';   // Nivel 2
$key_page = 'eventos';   // Nivel 3

require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();

// ---- DATOS DESDE LA BASE DE DATOS ----
require_once dirname(__DIR__, 2) . '/controlador_sala_prensa.php';

$anioSeleccionado   = isset($_GET['anio'])   ? intval($_GET['anio'])             : (int) date('Y');
$filtroSeleccionado = isset($_GET['filtro']) ? $_GET['filtro']                   : '';
$paginaActual       = isset($_GET['pagina']) ? max(1, intval($_GET['pagina']))   : 1;
$fotosPorPagina     = 8;

$aniosDisponibles      = obtenerAniosDisponibles(TC_EVENTOS);
$categoriasDisponibles = obtenerEtiquetasPorTipo(TC_EVENTOS);

$resultado    = obtenerPublicacionesConGaleria(TC_EVENTOS, $anioSeleccionado, (int) $filtroSeleccionado, $paginaActual, $fotosPorPagina, $basePath . '/assets/img/evento-thumbnail.jpg');
$fotos        = $resultado['items'];
$totalPaginas = $resultado['totalPaginas'];
$paginaActual = $resultado['paginaActual'];

function formatearFechaGaleria(?string $fecha): string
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
$pageTitle       = 'Eventos';
$pageDescription = 'Eventos del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque. Asambleas, ceremonias, conferencias y más.';

include dirname(__DIR__, 2) . '/includes/public/head.php';
?>
<!-- CSS específico de la página -->
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/prensa-multimedia-shared.css">
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/eventos.css">
<style>
    #pageHeader {
        padding-top: 0;
        padding-bottom: 0;
    }

    #gridView {
        gap: 36px;
    }

    .galeria-grid-card .cpl-card-principal__etiqueta,
    .galeria-list-card .cpl-card-lista__etiqueta {
        height: 20px;
        min-height: 20px;
    }

    .galeria-list-card .cpl-card-lista__content {
        padding: 20px 24px 18px !important;
    }

    .galeria-list-card .cpl-card-lista__etiqueta {
        margin-bottom: 8px;
        gap: 8px;
        font-weight: 500;
    }

    .galeria-grid-card .cpl-card-principal__content {
        padding-top: 14px !important;
    }

    .galeria-grid-card .cpl-card-principal__title {
        height: 44px;
        min-height: 44px;
        margin: 0;
    }

    .galeria-list-card .cpl-card-lista__title {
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

    .galeria-list-card .cpl-card-lista__description {
        margin: 0;
    }

    .galeria-list-card .cpl-card-lista__actions {
        gap: 10px;
        margin-top: 14px !important;
        padding: 0 !important;
    }

    .galeria-card-button {
        border-style: solid;
        border-width: 2px;
    }

    .galeria-card-button--download {
        color: #FFFFFF;
        background-color: #909090;
        border-color: #909090;
    }

    .galeria-card-button--download:hover {
        color: #909090;
        background-color: #FFFFFF;
        border-color: #909090;
    }

    .galeria-card-button--view {
        color: #FFFFFF;
        background-color: #D60000;
        border-color: #D60000;
    }

    .galeria-card-button--view:hover {
        color: #D60000;
        background-color: #FFFFFF;
        border-color: #D60000;
    }

    .galeria-card-button .btn-terciario__icon {
        background-color: #FFFFFF;
        transition: background-color 0.3s;
    }

    .galeria-card-button--download:hover .btn-terciario__icon {
        background-color: #909090;
    }

    .galeria-card-button--view:hover .btn-terciario__icon {
        background-color: #D60000;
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
                <h1 class="page-header__title" id="pageTitle">Eventos</h1>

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


        <!-- Fotos Section -->
        <section class="multimedia-section" id="fotosSection">
            <div class="multimedia-container" id="fotosContainer">

                <!-- ====== LIST VIEW ====== -->
                <div class="multimedia-list" id="listView">
                    <?php foreach ($fotos as $foto): ?>
                        <?php
                        $galeriaPayload = json_encode([
                            'titulo' => $foto['titulo'],
                            'fecha'  => $foto['fecha'],
                            'fotos'  => $foto['galeria_fotos'],
                            'videos' => $foto['galeria_videos'],
                        ]);
                        $title = $foto['titulo'];
                        $subtitle = $foto['descripcion'];
                        $description = $foto['descripcion'];
                        $etiqueta = formatearFechaGaleria($foto['fecha']);
                        $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                        $image = $foto['thumbnail'];
                        $imageAlt = $foto['titulo'];
                        $fallbackImage = $basePath . '/assets/img/evento-thumbnail.jpg';
                        $downloadHref = '#';
                        $viewHref = '#';
                        $downloadLabel = 'Descargar';
                        $viewLabel = 'Visualizar';
                        $showDownload = false;
                        $showView = false;
                        $showEtiqueta = true;
                        $showSubtitle = true;
                        $extraClass = 'galeria-list-card';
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
                        <script>
                        (function(){
                            var cards = document.querySelectorAll('#listView .galeria-list-card');
                            var card = cards[cards.length - 1];
                            if (!card || card.dataset.galeriaInjected) return;
                            card.dataset.galeriaInjected = '1';
                            var content = card.querySelector('.cpl-card-lista__content');
                            if (!content) return;
                            var actionsDiv = document.createElement('div');
                            actionsDiv.className = 'cpl-card-lista__actions';
                            actionsDiv.style.cssText = 'display:flex;align-items:center;justify-content:flex-end;gap:10px;margin-top:14px;padding:0;';
                            actionsDiv.innerHTML = '<button type="button" class="inline-flex items-center justify-center gap-[4px] h-[32px] px-[8px] py-0 text-[15px] leading-none font-medium border-2 rounded-lg box-border transition-colors duration-300 group cpl-card-lista__button galeria-card-button galeria-card-button--download" data-galeria=\'<?php echo htmlspecialchars($galeriaPayload, ENT_QUOTES); ?>\' onclick="descargarZipGaleria(this)"><span class="w-4 h-4 shrink-0 btn-terciario__icon" style="mask:url(\'<?php echo $basePath; ?>/assets/img/arrow.down.document.svg\') no-repeat center / 88% 88%;-webkit-mask:url(\'<?php echo $basePath; ?>/assets/img/arrow.down.document.svg\') no-repeat center / 88% 88%;"></span><span class="btn-terciario__label">Descargar</span></button>'
                                + '<button type="button" class="inline-flex items-center justify-center gap-[4px] h-[32px] px-[8px] py-0 text-[15px] leading-none font-medium border-2 rounded-lg box-border transition-colors duration-300 group cpl-card-lista__button galeria-card-button galeria-card-button--view" data-open-galeria="true" data-galeria=\'<?php echo htmlspecialchars($galeriaPayload, ENT_QUOTES); ?>\'><span class="w-4 h-4 shrink-0 btn-terciario__icon" style="mask:url(\'<?php echo $basePath; ?>/assets/img/eye.svg\') no-repeat center / 88% 88%;-webkit-mask:url(\'<?php echo $basePath; ?>/assets/img/eye.svg\') no-repeat center / 88% 88%;"></span><span class="btn-terciario__label">Visualizar</span></button>';
                            content.appendChild(actionsDiv);
                        })();
                        </script>
                    <?php endforeach; ?>
                </div>

                <!-- ====== GRID VIEW ====== -->
                <div class="multimedia-grid hidden" id="gridView">
                    <?php foreach ($fotos as $foto): ?>
                        <?php
                        $galeriaPayload = json_encode([
                            'titulo' => $foto['titulo'],
                            'fecha'  => $foto['fecha'],
                            'fotos'  => $foto['galeria_fotos'],
                            'videos' => $foto['galeria_videos'],
                        ]);
                        $component = 'card-principal3';
                        $title = $foto['titulo'];
                        $subtitle = '';
                        $etiqueta = formatearFechaGaleria($foto['fecha']);
                        $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                        $image = $foto['thumbnail'];
                        $imageAlt = $foto['titulo'];
                        $fallbackImage = $basePath . '/assets/img/evento-thumbnail.jpg';
                        $downloadHref = '#';
                        $viewHref = '#';
                        $downloadLabel = 'Descargar';
                        $viewLabel = 'Visualizar';
                        $showDownload = false;
                        $showView = false;
                        $showEtiqueta = true;
                        $showSubtitle = false;
                        $extraClass = 'galeria-grid-card';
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
                        <?php /* Inject gallery action buttons after the card */ ?>
                        <script>
                        (function(){
                            var cards = document.querySelectorAll('.galeria-grid-card');
                            var card = cards[cards.length - 1];
                            if (!card) return;
                            var content = card.querySelector('.cpl-card-principal__content');
                            if (!content) return;
                            // Check if actions already injected
                            if (card.dataset.galeriaInjected) return;
                            card.dataset.galeriaInjected = '1';
                            var actionsDiv = document.createElement('div');
                            actionsDiv.className = 'cpl-card-principal__actions';
                            actionsDiv.style.cssText = 'display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:auto;';
                            actionsDiv.innerHTML = '<button type="button" class="inline-flex items-center justify-center gap-[4px] h-[32px] px-[8px] py-0 text-[15px] leading-none font-medium border-2 rounded-lg box-border transition-colors duration-300 group cpl-card-principal__button galeria-card-button galeria-card-button--download" data-galeria=\'<?php echo htmlspecialchars($galeriaPayload, ENT_QUOTES); ?>\' onclick="descargarZipGaleria(this)"><span class="w-4 h-4 shrink-0 btn-terciario__icon" style="mask:url(\'<?php echo $basePath; ?>/assets/img/arrow.down.document.svg\') no-repeat center / 88% 88%;-webkit-mask:url(\'<?php echo $basePath; ?>/assets/img/arrow.down.document.svg\') no-repeat center / 88% 88%;"></span><span class="btn-terciario__label">Descargar</span></button>'
                                + '<button type="button" class="inline-flex items-center justify-center gap-[4px] h-[32px] px-[8px] py-0 text-[15px] leading-none font-medium border-2 rounded-lg box-border transition-colors duration-300 group cpl-card-principal__button galeria-card-button galeria-card-button--view" data-open-galeria="true" data-galeria=\'<?php echo htmlspecialchars($galeriaPayload, ENT_QUOTES); ?>\'><span class="w-4 h-4 shrink-0 btn-terciario__icon" style="mask:url(\'<?php echo $basePath; ?>/assets/img/eye.svg\') no-repeat center / 88% 88%;-webkit-mask:url(\'<?php echo $basePath; ?>/assets/img/eye.svg\') no-repeat center / 88% 88%;"></span><span class="btn-terciario__label">Visualizar</span></button>';
                            content.appendChild(actionsDiv);
                        })();
                        </script>
                    <?php endforeach; ?>
                </div>

            </div>

            <!-- Bottom Pagination -->
            <?php include __DIR__ . '/../../includes/public/pagination.php'; ?>
        </section>

    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

    <!-- ==================== GALERÍA MODAL (Carrusel con pestañas Fotos / Videos) ==================== -->
    <div class="galeria-modal" id="galeriaModal" role="dialog" aria-modal="true" aria-label="Galería del evento">
        <div class="galeria-modal__inner">

            <!-- Header: título + botón cerrar -->
            <div class="galeria-modal__header">
                <h2 class="galeria-modal__titulo" id="galeriaModalTitulo"></h2>
                <?php
                    $icon = null;
                    $slot = '<i class="fas fa-times"></i>';
                    $slotIsHtml = true;
                    $tag = 'button';
                    $type = 'button';
                    $id = 'galeriaModalClose';
                    $ariaLabel = 'Cerrar galería';
                    $extraClass = 'galeria-modal__close';
                    $attributes = [];
                    $bgColor = '#FFFFFF';
                    $textColor = '#1A1A1A';
                    $borderColor = '#FFFFFF';
                    $hoverBgColor = '#C90000';
                    $hoverTextColor = '#FFFFFF';
                    include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                ?>
            </div>

            <!-- Pestañas -->
            <div class="galeria-modal__tabs" role="tablist">
                <?php
                    $icon = null;
                    $slot = '<i class="fas fa-images"></i> Fotos <span class="galeria-modal__tab-count" id="tabFotosCount">0</span>';
                    $slotIsHtml = true;
                    $tag = 'button';
                    $type = 'button';
                    $id = 'tabFotos';
                    $ariaLabel = null;
                    $extraClass = 'galeria-modal__tab galeria-modal__tab--active';
                    $attributes = ['role' => 'tab', 'aria-selected' => 'true', 'aria-controls' => 'panelFotos'];
                    $bgColor = '#C90000';
                    $textColor = '#FFFFFF';
                    $borderColor = '#C90000';
                    $hoverBgColor = '#FFFFFF';
                    $hoverTextColor = '#C90000';
                    include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                ?>
                <?php
                    $slot = '<i class="fas fa-film"></i> Videos <span class="galeria-modal__tab-count" id="tabVideosCount">0</span>';
                    $id = 'tabVideos';
                    $extraClass = 'galeria-modal__tab';
                    $attributes = ['role' => 'tab', 'aria-selected' => 'false', 'aria-controls' => 'panelVideos'];
                    $bgColor = '#FFFFFF';
                    $textColor = '#1A1A1A';
                    $borderColor = '#D1D5DB';
                    $hoverBgColor = '#C90000';
                    $hoverTextColor = '#FFFFFF';
                    include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                ?>
            </div>

            <!-- Panel Fotos -->
            <div class="galeria-modal__panel" id="panelFotos" role="tabpanel" aria-labelledby="tabFotos">
                <div class="galeria-modal__carrusel">
                    <?php
                        $slot = '<i class="fas fa-chevron-left"></i>';
                        $slotIsHtml = true;
                        $tag = 'button';
                        $type = 'button';
                        $id = 'fotoPrev';
                        $ariaLabel = 'Foto anterior';
                        $extraClass = 'galeria-modal__arrow galeria-modal__arrow--prev';
                        $attributes = [];
                        $bgColor = '#FFFFFF';
                        $textColor = '#C90000';
                        $borderColor = '#FFFFFF';
                        $hoverBgColor = '#C90000';
                        $hoverTextColor = '#FFFFFF';
                        include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                    ?>
                    <div class="galeria-modal__media-wrap">
                        <img class="galeria-modal__img" id="galeriaImg" src="" alt="">
                        <!-- Contador superpuesto -->
                        <div class="galeria-modal__counter" id="fotoCounter">1 / 1</div>
                        <!-- Acciones superpuestas en la parte inferior -->
                        <div class="galeria-modal__actions" id="fotoAcciones">
                            <?php
                                $icon = $basePath . '/assets/img/arrow.down.document.svg';
                                $slot = '';
                                $tag = 'button';
                                $type = 'button';
                                $id = 'fotoDescargar';
                                $title = 'Descargar foto';
                                $ariaLabel = 'Descargar foto';
                                $extraClass = 'galeria-modal__action-btn';
                                $bgColor = '#FFFFFF';
                                $textColor = '#C90000';
                                $borderColor = '#FFFFFF';
                                $hoverBgColor = '#C90000';
                                $hoverTextColor = '#FFFFFF';
                                $iconColor = '#C90000';
                                $iconHoverColor = '#FFFFFF';
                                include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                            ?>
                            <?php
                                $icon = null;
                                $slot = '<i class="fas fa-expand"></i>';
                                $slotIsHtml = true;
                                $tag = 'button';
                                $type = 'button';
                                $id = 'fotoPantallaCompleta';
                                $title = 'Pantalla completa';
                                $ariaLabel = 'Pantalla completa';
                                $extraClass = 'galeria-modal__action-btn';
                                include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                            ?>
                        </div>
                    </div>
                    <?php
                        $slot = '<i class="fas fa-chevron-right"></i>';
                        $id = 'fotoNext';
                        $ariaLabel = 'Foto siguiente';
                        $extraClass = 'galeria-modal__arrow galeria-modal__arrow--next';
                        include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                    ?>
                </div>
                <!-- Miniaturas -->
                <div class="galeria-modal__thumbs" id="fotoThumbs"></div>
            </div>

            <!-- Panel Videos -->
            <div class="galeria-modal__panel galeria-modal__panel--hidden" id="panelVideos" role="tabpanel" aria-labelledby="tabVideos">
                <div class="galeria-modal__carrusel">
                    <?php
                        $slot = '<i class="fas fa-chevron-left"></i>';
                        $slotIsHtml = true;
                        $tag = 'button';
                        $type = 'button';
                        $id = 'videoPrev';
                        $ariaLabel = 'Video anterior';
                        $extraClass = 'galeria-modal__arrow galeria-modal__arrow--prev';
                        $attributes = [];
                        $bgColor = '#FFFFFF';
                        $textColor = '#C90000';
                        $borderColor = '#FFFFFF';
                        $hoverBgColor = '#C90000';
                        $hoverTextColor = '#FFFFFF';
                        include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                    ?>
                    <div class="galeria-modal__media-wrap">
                        <iframe class="galeria-modal__video" id="galeriaVideo"
                            frameborder="0"
                            allow="autoplay; fullscreen; encrypted-media; picture-in-picture"
                            allowfullscreen
                            title="Video del evento"></iframe>
                        <!-- Contador superpuesto -->
                        <div class="galeria-modal__counter" id="videoCounter">1 / 1</div>
                    </div>
                    <?php
                        $slot = '<i class="fas fa-chevron-right"></i>';
                        $id = 'videoNext';
                        $ariaLabel = 'Video siguiente';
                        $extraClass = 'galeria-modal__arrow galeria-modal__arrow--next';
                        include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                    ?>
                </div>
                <!-- Miniaturas -->
                <div class="galeria-modal__thumbs" id="videoThumbs"></div>
                <!-- Empty state -->
                <div class="galeria-modal__empty" id="videosEmpty">
                    <i class="fas fa-film"></i>
                    <p>No hay videos disponibles para esta publicación.</p>
                </div>
            </div>

        </div>
    </div>

    <!-- JSZip (generación de ZIP client-side) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <!-- JavaScript -->
    <script src="<?php echo $basePath; ?>/assets/js/galeria-fotos.js"></script>

</body>

</html>
