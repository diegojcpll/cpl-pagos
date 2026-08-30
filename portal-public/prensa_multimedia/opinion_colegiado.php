<?php
/**
 * Notas de Prensa - Portal Público CPL
 *
 * Página que muestra las notas de prensa del Colegio de Periodistas
 * del Perú - Consejo Departamental de Lambayeque.
 * Soporta vista de lista y cuadrícula (grid/list toggle).
 * Incluye filtros por año y categoría, paginación.
 */

$basePath = '';
 // Estas variables deben estar acorde a lo puesto en el config/routes.php
$key_cat  = 'prensa';       // Nivel 1
$key_sub  = 'opinion_colegiado';     // Nivel 2
$key_page = 'index';        // Nivel 3

require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();

// ---- DATOS DESDE LA BASE DE DATOS ----
require_once dirname(__DIR__, 2) . '/controlador_sala_prensa.php';

$anioSeleccionado   = isset($_GET['anio'])   ? intval($_GET['anio'])           : (int) date('Y');
$filtroSeleccionado = isset($_GET['filtro']) ? $_GET['filtro']                 : '';
$paginaActual       = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$notasPorPagina     = 8;

$aniosDisponibles      = obtenerAniosDisponibles(TC_OPINION_COLEGIADO);
$categoriasDisponibles = obtenerEtiquetasPorTipo(TC_OPINION_COLEGIADO);

$resultado    = obtenerPublicaciones(TC_OPINION_COLEGIADO, $anioSeleccionado, (int) $filtroSeleccionado, $paginaActual, $notasPorPagina, $basePath . '/assets/img/video-thumbnail.png');
$notas        = $resultado['items'];
$totalPaginas = $resultado['totalPaginas'];
$paginaActual = $resultado['paginaActual'];

function formatearFechaNota(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin fecha';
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
$pageTitle       = 'Opinion del colegiado - Colegio de Periodistas del Peru - Consejo Departamental de Lambayeque';
$pageDescription = 'Encuentra las opiniones de nuestros colegiados en esta sección dedicada a compartir sus perspectivas sobre temas relevantes del periodismo y la comunicación en Lambayeque.';

include dirname(__DIR__, 2) . '/includes/public/head.php';
?>
<!-- CSS específico de la página -->
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/prensa-multimedia-shared.css">
<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/notas-de-prensa.css">
<style>
    #pageHeader {
        padding-top: 0;
        padding-bottom: 0;
    }

    #gridView {
        gap: 36px;
    }

    .nota-grid-card .cpl-card-principal__etiqueta,
    .nota-list-card .cpl-card-lista__etiqueta {
        height: 20px;
        min-height: 20px;
    }

    .nota-list-card .cpl-card-lista__content {
        padding: 20px 24px 18px !important;
    }

    .nota-list-card .cpl-card-lista__etiqueta {
        margin-bottom: 8px;
        gap: 8px;
        font-weight: 500;
    }

    .nota-grid-card .cpl-card-principal__content {
        padding-top: 14px !important;
    }

    .nota-grid-card .cpl-card-principal__title {
        height: 44px;
        min-height: 44px;
        margin: 0;
    }

    .nota-list-card .cpl-card-lista__title {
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

    .nota-list-card .cpl-card-lista__description {
        margin: 0;
    }

    .nota-list-card .cpl-card-lista__actions {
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
           

            include dirname(__DIR__, 2) . '/includes/public/breadcrumbs.php';
        ?>

                <!-- Page Header with Filters -->
        <section class="page-header" id="pageHeader">
            <div class="page-header__top">
                <h1 class="page-header__title" id="pageTitle">Opinión del colegiado</h1>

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


        <!-- Notas Section -->
        <section class="multimedia-section" id="notasSection">
            <div class="multimedia-container" id="notasContainer">

                    <!-- ====== LIST VIEW ====== -->
                    <div class="multimedia-list" id="listView">
                        <?php foreach ($notas as $nota): ?>
                            <?php
                            $title = $nota['titulo'];
                            $subtitle = $nota['descripcion'];
                            $description = $nota['descripcion'];
                            $etiqueta = formatearFechaNota($nota['fecha']);
                            $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                            $image = $nota['thumbnail'];
                            $imageAlt = $nota['titulo'];
                            $fallbackImage = $basePath . '/assets/img/video-thumbnail.png';
                            $downloadHref = '';
                            $viewHref = 'nota_detalle.php';
                            $viewPostData = ['id' => (int) $nota['id'], 'tipo' => 'opinion'];
                            $downloadIcon = $basePath . '/assets/img/arrow.down.document.svg';
                            $downloadLabel = 'Descargar';
                            $viewLabel = 'Visualizar';
                            $showDownload = false;
                            $showView = true;
                            $showEtiqueta = true;
                            $showSubtitle = true;
                            $extraClass = 'nota-list-card';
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
                        <?php foreach ($notas as $nota): ?>
                            <?php
                            $component = 'card-principal3';
                            $title = $nota['titulo'];
                            $subtitle = '';
                            $etiqueta = formatearFechaNota($nota['fecha']);
                            $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                            $image = $nota['thumbnail'];
                            $imageAlt = $nota['titulo'];
                            $fallbackImage = $basePath . '/assets/img/video-thumbnail.png';
                            $downloadHref = '';
                            $viewHref = 'nota_detalle.php';
                            $viewPostData = ['id' => (int) $nota['id'], 'tipo' => 'opinion'];
                            $downloadIcon = $basePath . '/assets/img/arrow.down.document.svg';
                            $downloadLabel = 'Descargar';
                            $viewLabel = 'Visualizar';
                            $showDownload = false;
                            $showView = true;
                            $showEtiqueta = true;
                            $showSubtitle = false;
                            $extraClass = 'nota-grid-card';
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

    <!-- JavaScript -->
    <script src="<?php echo $basePath; ?>/assets/js/notas-de-prensa.js"></script>

</body>
</html>
