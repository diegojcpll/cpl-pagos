<?php

/**
 * Boletines Institucionales - Portal Público CPL
 */

$basePath = '';

$key_cat = 'prensa';
$key_sub  = 'noticias';
$key_page = 'boletines';

require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();

// ---- DATOS DESDE LA BASE DE DATOS ----
require_once dirname(__DIR__, 2) . '/controlador_sala_prensa.php';

$anioSeleccionado   = isset($_GET['anio'])   ? intval($_GET['anio'])           : (int) date('Y');
$filtroSeleccionado = isset($_GET['filtro']) ? $_GET['filtro']                 : '';
$paginaActual       = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$videosPorPagina    = 8;

$aniosDisponibles      = obtenerAniosDisponibles(TC_BOLETINES);
$categoriasDisponibles = obtenerEtiquetasPorTipo(TC_BOLETINES);

$resultado    = obtenerPublicacionesConMultimediaBoletin(TC_BOLETINES, $anioSeleccionado, (int) $filtroSeleccionado, $paginaActual, $videosPorPagina, $basePath . '/assets/img/boletin-thumbnail.png');
$boletines    = $resultado['items'];
$totalPaginas = $resultado['totalPaginas'];
$paginaActual = $resultado['paginaActual'];

function formatearFechaBoletin(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin fecha';
    }

    $fechaNormalizada = trim(mb_strtolower($fecha, 'UTF-8'));
    $meses = [
        'ene' => '01',
        'enero' => '01',
        'feb' => '02',
        'febrero' => '02',
        'mar' => '03',
        'marzo' => '03',
        'abr' => '04',
        'abril' => '04',
        'may' => '05',
        'mayo' => '05',
        'jun' => '06',
        'junio' => '06',
        'jul' => '07',
        'julio' => '07',
        'ago' => '08',
        'agosto' => '08',
        'sep' => '09',
        'sept' => '09',
        'septiembre' => '09',
        'oct' => '10',
        'octubre' => '10',
        'nov' => '11',
        'noviembre' => '11',
        'dic' => '12',
        'diciembre' => '12',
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
$pageTitle = 'Boletines Institucionales';
$pageDescription = 'Boletines institucionales del Colegio de Periodistas del Perú.';

include dirname(__DIR__, 2) . '/includes/public/head.php';
?>
<!-- CSS específico de la página -->
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/prensa-multimedia-shared.css">
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/boletin.css">
<style>
    #pageHeader {
        padding-top: 0;
        padding-bottom: 0;
    }

    #gridView {
        gap: 36px;
    }

    .boletin-grid-card .cpl-card-principal__etiqueta,
    .boletin-list-card .cpl-card-lista__etiqueta {
        height: 20px;
        min-height: 20px;
    }

    .boletin-list-card .cpl-card-lista__content {
        padding: 20px 24px 18px !important;
    }

    .boletin-list-card .cpl-card-lista__etiqueta {
        margin-bottom: 8px;
        gap: 8px;
        font-weight: 500;
    }

    .boletin-grid-card .cpl-card-principal__content {
        padding-top: 14px !important;
    }

    .boletin-grid-card .cpl-card-principal__title {
        height: 44px;
        min-height: 44px;
        margin: 0;
    }

    .boletin-list-card .cpl-card-lista__title {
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

    .boletin-list-card .cpl-card-lista__description {
        margin: 0;
    }

    .boletin-list-card .cpl-card-lista__actions {
        gap: 10px;
        margin-top: 14px !important;
        padding: 0 !important;
    }

    .boletin-card-button {
        border-style: solid;
        border-width: 2px;
    }

    .boletin-card-button--download {
        color: #FFFFFF;
        background-color: #909090;
        border-color: #909090;
    }

    .boletin-card-button--download:hover {
        color: #909090;
        background-color: #FFFFFF;
        border-color: #909090;
    }

    .boletin-card-button .btn-terciario__icon {
        background-color: #FFFFFF;
        transition: background-color 0.3s;
    }

    .boletin-card-button--download:hover .btn-terciario__icon {
        background-color: #909090;
    }
</style>
<body>

    <?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>

    <main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

        <?php
        

        include dirname(__DIR__, 2) . '/includes/public/breadcrumbs.php';
        ?>

                <section class="page-header" id="pageHeader">
            <div class="page-header__top">
                <h1 class="page-header__title" id="pageTitle">Boletines</h1>

                <div class="page-header__filters" id="pageFilters">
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

                    <button class="view-toggle" id="viewToggleBtn" type="button" title="Cambiar vista" aria-label="Cambiar vista entre lista y cuadrícula">
                        <span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url('<?php echo $basePath; ?>/assets/img/rectangle.grid.2x2.svg') no-repeat center; -webkit-mask-size: contain; mask: url('<?php echo $basePath; ?>/assets/img/rectangle.grid.2x2.svg') no-repeat center; mask-size: contain; vertical-align: middle;"></span>
                    </button>
                </div>
            </div>

            <?php include __DIR__ . '/../../includes/public/pagination.php'; ?>
        </section>


        <section class="multimedia-section" id="videosSection">
            <div class="multimedia-container" id="videosContainer">

                <div class="multimedia-list" id="listView">
                    <?php foreach ($boletines as $boletin): ?>
                        <?php
                        $boletinPayload = json_encode([
                            'titulo' => $boletin['titulo'],
                            'fecha'  => $boletin['fecha'],
                            'imgs'   => $boletin['archivos_img'],
                            'docs'   => $boletin['archivos_doc'],
                        ]);
                        // Determinar URL de visualización: primero PDF, luego imagen
                        $primeraImg = !empty($boletin['archivos_img']) ? $boletin['archivos_img'][0]['ruta'] : '';
                        $primerDoc  = !empty($boletin['archivos_doc']) ? $boletin['archivos_doc'][0]['ruta'] : '';
                        $urlVisualizar = $primerDoc ?: $primeraImg;
                        $title = $boletin['titulo'];
                        $subtitle = $boletin['descripcion'];
                        $description = $boletin['descripcion'];
                        $etiqueta = formatearFechaBoletin($boletin['fecha']);
                        $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                        $image = $boletin['thumbnail'];
                        $imageAlt = $boletin['titulo'];
                        $fallbackImage = $basePath . '/assets/img/video-thumbnail.png';
                        $downloadHref = '#';
                        $viewHref = $urlVisualizar;
                        $downloadIcon = $basePath . '/assets/img/arrow.down.document.svg';
                        $downloadLabel = 'Descargar';
                        $viewLabel = 'Visualizar';
                        $showDownload = false;
                        $showView = !empty($urlVisualizar);
                        $showEtiqueta = true;
                        $showSubtitle = true;
                        $extraClass = 'boletin-list-card';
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
                            var cards = document.querySelectorAll('#listView .boletin-list-card');
                            var card = cards[cards.length - 1];
                            if (!card || card.dataset.boletinInjected) return;
                            card.dataset.boletinInjected = '1';
                            var content = card.querySelector('.cpl-card-lista__content');
                            if (!content) return;
                            var actionsDiv = content.querySelector('.cpl-card-lista__actions');
                            if (!actionsDiv) {
                                actionsDiv = document.createElement('div');
                                actionsDiv.className = 'cpl-card-lista__actions';
                                actionsDiv.style.cssText = 'display:flex;align-items:center;justify-content:flex-end;gap:10px;margin-top:14px;padding:0;';
                                content.appendChild(actionsDiv);
                            }
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'inline-flex items-center justify-center gap-[4px] h-[32px] px-[8px] py-0 text-[15px] leading-none font-medium border-2 rounded-lg box-border transition-colors duration-300 cpl-card-lista__button boletin-card-button boletin-card-button--download';
                            btn.setAttribute('data-boletin', '<?php echo htmlspecialchars($boletinPayload, ENT_QUOTES); ?>');
                            btn.setAttribute('onclick', 'descargarZipBoletin(this)');
                            btn.innerHTML = '<span class="w-4 h-4 shrink-0 btn-terciario__icon" style="mask:url(\'<?php echo $basePath; ?>/assets/img/arrow.down.document.svg\') no-repeat center / 88% 88%;-webkit-mask:url(\'<?php echo $basePath; ?>/assets/img/arrow.down.document.svg\') no-repeat center / 88% 88%;"></span><span class="btn-terciario__label">Descargar</span>';
                            actionsDiv.insertBefore(btn, actionsDiv.firstChild);
                        })();
                        </script>
                    <?php endforeach; ?>
                </div>

                <div class="multimedia-grid hidden" id="gridView">
                    <?php foreach ($boletines as $boletin): ?>
                        <?php
                        $boletinPayload = json_encode([
                            'titulo' => $boletin['titulo'],
                            'fecha'  => $boletin['fecha'],
                            'imgs'   => $boletin['archivos_img'],
                            'docs'   => $boletin['archivos_doc'],
                        ]);
                        // Determinar URL de visualización: primero PDF, luego imagen
                        $primeraImg = !empty($boletin['archivos_img']) ? $boletin['archivos_img'][0]['ruta'] : '';
                        $primerDoc  = !empty($boletin['archivos_doc']) ? $boletin['archivos_doc'][0]['ruta'] : '';
                        $urlVisualizar = $primerDoc ?: $primeraImg;
                        $component = 'card-principal3';
                        $title = $boletin['titulo'];
                        $subtitle = '';
                        $etiqueta = formatearFechaBoletin($boletin['fecha']);
                        $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                        $image = $boletin['thumbnail'];
                        $imageAlt = $boletin['titulo'];
                        $fallbackImage = $basePath . '/assets/img/video-thumbnail.png';
                        $downloadHref = '#';
                        $viewHref = $urlVisualizar;
                        $downloadIcon = $basePath . '/assets/img/arrow.down.document.svg';
                        $downloadLabel = 'Descargar';
                        $viewLabel = 'Visualizar';
                        $showDownload = false;
                        $showView = !empty($urlVisualizar);
                        $showEtiqueta = true;
                        $showSubtitle = false;
                        $extraClass = 'boletin-grid-card';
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
                        <script>
                        (function(){
                            var cards = document.querySelectorAll('.boletin-grid-card');
                            var card = cards[cards.length - 1];
                            if (!card || card.dataset.boletinInjected) return;
                            card.dataset.boletinInjected = '1';
                            var content = card.querySelector('.cpl-card-principal__content');
                            if (!content) return;
                            var actionsDiv = content.querySelector('.cpl-card-principal__actions');
                            if (!actionsDiv) {
                                actionsDiv = document.createElement('div');
                                actionsDiv.className = 'cpl-card-principal__actions';
                                actionsDiv.style.cssText = 'display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:auto;';
                                content.appendChild(actionsDiv);
                            }
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'inline-flex items-center justify-center gap-[4px] h-[32px] px-[8px] py-0 text-[15px] leading-none font-medium border-2 rounded-lg box-border transition-colors duration-300 cpl-card-principal__button boletin-card-button boletin-card-button--download';
                            btn.setAttribute('data-boletin', '<?php echo htmlspecialchars($boletinPayload, ENT_QUOTES); ?>');
                            btn.setAttribute('onclick', 'descargarZipBoletin(this)');
                            btn.innerHTML = '<span class="w-4 h-4 shrink-0 btn-terciario__icon" style="mask:url(\'<?php echo $basePath; ?>/assets/img/arrow.down.document.svg\') no-repeat center / 88% 88%;-webkit-mask:url(\'<?php echo $basePath; ?>/assets/img/arrow.down.document.svg\') no-repeat center / 88% 88%;"></span><span class="btn-terciario__label">Descargar</span>';
                            actionsDiv.insertBefore(btn, actionsDiv.firstChild);
                        })();
                        </script>
                    <?php endforeach; ?>
                </div>

            </div>

            <?php include __DIR__ . '/../../includes/public/pagination.php'; ?>
        </section>

    </main>

    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

    <!-- JSZip (generación de ZIP client-side) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="<?php echo $basePath; ?>/assets/js/boletines.js"></script>

</body>

</html>
