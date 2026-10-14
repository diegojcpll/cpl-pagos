<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';

$pdo = DB::connect();

$key_cat  = 'comunidad';
$key_sub  = 'oportunidades';
$key_page = 'convenios';

$pageTitle = 'Convenios Interinstitucionales';
$pageDescription = 'Convenios institucionales del Colegio de Periodistas de Lambayeque';

$convenios = [];
$years = [];
$categorias = [];

function normalizarRutaArchivo(?string $ruta): string {

    $ruta = trim((string)$ruta);

    if ($ruta === '') {
        return '';
    }

    // Si ya es URL completa
    if (preg_match('/^https?:\/\//i', $ruta)) {
        return $ruta;
    }

    // Evita duplicar BASE_PATH
    if (str_starts_with($ruta, BASE_PATH . '/')) {
        return $ruta;
    }

    return BASE_PATH . '/' . ltrim($ruta, '/');
}
try {

    // La imagen del convenio es solo la marcada como portada; sin portada se muestra el logo del CPL.
    // pm_portada la crea la migración de portada: mientras no exista se usa la primera imagen, como antes.
    $filtroPortada = '';
    try {
        if (DB::connect()->query("SHOW COLUMNS FROM publicacion_multimedia LIKE 'pm_portada'")->fetch()) {
            $filtroPortada = ' AND pm.pm_portada = 1';
        }
    } catch (Throwable $e) {
        $filtroPortada = '';
    }

    $sql = "
        SELECT
            p.pub_id,
            p.pub_titulo,
            p.pub_extracto,
            p.pub_contenido,
            COALESCE(p.pub_fecha_pub, p.pub_created_at) AS fecha_publicacion,

            -- Imagen del convenio
            (
                SELECT m.med_ruta
                FROM publicacion_multimedia pm
                INNER JOIN multimedia m 
                    ON m.med_id = pm.pm_med_id
                WHERE pm.pm_pub_id = p.pub_id{$filtroPortada}
                AND (
                        m.med_tipo = 'img'
                        OR m.med_mime IN (
                            'image/png',
                            'image/jpeg',
                            'image/jpg',
                            'image/webp'
                        )
                    )
                ORDER BY m.med_id ASC
                LIMIT 1
            ) AS imagen,

            -- PDF del convenio
            (
                SELECT m.med_ruta
                FROM publicacion_multimedia pm
                INNER JOIN multimedia m 
                    ON m.med_id = pm.pm_med_id
                WHERE pm.pm_pub_id = p.pub_id
                AND (
                        m.med_tipo = 'doc'
                        OR m.med_mime = 'application/pdf'
                    )
                AND m.med_mime = 'application/pdf'
                ORDER BY m.med_id ASC
                LIMIT 1
            ) AS archivo_pdf,
        
            -- Categoría
            (
                SELECT e.eti_nombre
                FROM publicacion_etiqueta pe
                INNER JOIN etiqueta e 
                    ON e.eti_id = pe.pe_eti_id
                WHERE pe.pe_pub_id = p.pub_id
                ORDER BY e.eti_nombre ASC
                LIMIT 1
            ) AS categoria,

            MAX(
                CASE 
                    WHEN tc.tcam_nombre = 'Institucion' 
                    THEN pcv.pcv_valor 
                END
            ) AS institucion,

            MAX(
                CASE 
                    WHEN tc.tcam_nombre = 'Fecha de firma' 
                    THEN pcv.pcv_valor 
                END
            ) AS fecha_firma,

            MAX(
                CASE 
                    WHEN tc.tcam_nombre = 'Vigencia' 
                    THEN pcv.pcv_valor 
                END
            ) AS vigencia

        FROM publicacion p

        LEFT JOIN publicacion_campo_valor pcv 
            ON pcv.pcv_pub_id = p.pub_id

        LEFT JOIN tipo_campo tc 
            ON tc.tcam_id = pcv.pcv_tcam_id

        WHERE p.pub_tc_id = 5
          AND p.pub_estado = 'publicado'
          AND p.pub_publico = 1

        GROUP BY
            p.pub_id,
            p.pub_titulo,
            p.pub_extracto,
            p.pub_contenido,
            p.pub_fecha_pub,
            p.pub_created_at

        ORDER BY fecha_publicacion DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {

        $fechaBase = $row['fecha_publicacion'] ?? date('Y-m-d');

        $anio = date('Y', strtotime($fechaBase));

        $categoria = trim((string)($row['categoria'] ?? ''));

        if ($categoria === '') {
            $categoria = 'Sin categoría';
        }

        $descripcion = trim((string)($row['pub_extracto'] ?? ''));

        if ($descripcion === '') {
            $descripcion = trim(strip_tags((string)($row['pub_contenido'] ?? '')));
        }

        $years[] = $anio;
        $categorias[] = $categoria;

        $convenios[] = [
            'id'          => (int) $row['pub_id'],
            'title'       => $row['pub_titulo'],
            'description' => $descripcion,
            'category'    => $categoria,
            'date'        => date('Y-m-d', strtotime($fechaBase)),
            'year'        => $anio,
            // Sin portada marcada: logo del CPL por defecto.
            'image'       => normalizarRutaArchivo($row['imagen'] ?? '') ?: (BASE_PATH . '/assets/img/logo-cpl.png'),
            'file'        => normalizarRutaArchivo($row['archivo_pdf'] ?? ''),
        ];
    }

    $years = array_values(array_unique($years));
    rsort($years);

    $categorias = array_values(array_unique($categorias));
    sort($categorias);

} catch (Throwable $e) {

    error_log(
        'Error al cargar convenios: ' . $e->getMessage()
    );

    $convenios = [];
    $years = [];
    $categorias = [];
}

include dirname(__DIR__, 3) . '/includes/public/head.php';
?>

<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12">

<?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

<section class="cpl-convenios-page">

<link rel="stylesheet" href="<?= BASE_PATH ?>/assets/css/prensa-multimedia-shared.css">

<link rel="stylesheet" href="<?= BASE_PATH ?>/portal-public/comunidad_formacion/OportunidadesBeneficios/css/conveniosInstitucionales.css?v=1.4.2">

<div class="header-flex">

    <h1 class="cpl-page-title">
        Convenios Interinstitucionales
    </h1>

    <div class="page-header__filters">

        <div class="page-header__filter-group">

            <?php
            $name = 'anio';
            $id = 'publicationYear';
            $label = 'Año de publicación:';
            $selectedValue = 'all';
            $showPlaceholder = false;
            $wrapperClass = '';

            $borderColor = '#D1D5DB';
            $focusBorderColor = '#C90000';
            $iconFocusColor = '#C90000';

            $options = [
                [
                    'value' => 'all',
                    'label' => 'Todos los años'
                ]
            ];

            foreach ($years as $year) {

                $options[] = [
                    'value' => (string)$year,
                    'label' => (string)$year
                ];
            }

            include dirname(__DIR__, 3) . '/includes/public/components/select-principal2.php';
            ?>

        </div>

        <div class="page-header__filter-group">

            <?php
            $name = 'filtro';
            $id = 'categoryFilter';
            $label = 'Filtrar por:';
            $selectedValue = 'all';
            $showPlaceholder = false;
            $wrapperClass = '';

            $borderColor = '#D1D5DB';
            $focusBorderColor = '#C90000';
            $iconFocusColor = '#C90000';

            $options = [
                [
                    'value' => 'all',
                    'label' => 'Todas las categorías'
                ]
            ];

            foreach ($categorias as $cat) {

                $options[] = [
                    'value' => (string)$cat,
                    'label' => (string)$cat
                ];
            }

            include dirname(__DIR__, 3) . '/includes/public/components/select-principal2.php';
            ?>

        </div>

        <button id="viewToggleBtn"
                type="button"
                class="cpl-view-toggle-btn"
                title="Cambiar a vista lista"
                aria-label="Cambiar vista">
            <i class="fas fa-list"></i>
        </button>

    </div>

</div>

<nav id="paginationTop"
     class="pagination convenios-pagination"
     aria-label="Paginación superior"></nav>

<div class="cpl-gallery-grid" id="conveniosGrid">

<?php foreach ($convenios as $convenio): ?>

<div class="cpl-card-item"
     data-year="<?= htmlspecialchars($convenio['year']) ?>"
     data-category="<?= htmlspecialchars($convenio['category']) ?>"
     data-date="<?= htmlspecialchars($convenio['date']) ?>">

    <div class="convenio-grid-card-shell">

        <?php

        // Misma tarjeta que Convenios/Reconocimientos del inicio (componente y hoja compartidos).
        $component       = 'card-principal2';

        $title           = $convenio['title'];
        $subtitle        = trim((string)$convenio['description']) !== '' ? $convenio['description'] : ' ';

        $image           = $convenio['image'];
        $imageAlt        = $convenio['title'];

        $downloadHref    = $convenio['file'];
        $viewHref        = BASE_PATH . '/portal-public/home/nota_reconocimiento.php';
        $viewPostData    = ['id' => $convenio['id'], 'tipo' => 'convenio'];

        $downloadLabel   = 'Descargar';
        $viewLabel       = 'Visualizar';

        $showDownload    = !empty($downloadHref);
        $showView        = true;

        $showEtiqueta    = false;
        $showSubtitle    = true;

        $basePath        = BASE_PATH;

        $fallbackImage   = BASE_PATH . '/assets/img/video-thumbnail.png';

        $downloadIcon    = BASE_PATH . '/assets/img/arrow.down.document.svg';

        $extraClass      = 'convenio-grid-card';

        $cardBorderColor = '#858585';
        $cardBgColor     = '#ffffff';

        $titleColor      = '#242424';
        $subtitleColor   = '#8E8E8E';

        $downloadBgColor = '#909090';
        $viewBgColor     = '#D60000';

        $cardWidth       = '100%';
        $cardHeight      = '390px';

        $imageHeight     = '200px';
        $imageFit        = 'contain';
        $imageBlur       = true;

        $titleMinHeight  = '50px';

        $contentPadding  = '16px 16px 18px';
        $contentGap      = '10px';


        include dirname(__DIR__, 3) . '/includes/public/components/card-principal2.php';

        ?>

    </div>

</div>

<?php endforeach; ?>

</div>

<p id="emptyConveniosMessage" hidden>
    No hay convenios disponibles para los filtros seleccionados.
</p>

</section>

<nav id="paginationBottom"
     class="pagination convenios-pagination"
     aria-label="Paginación inferior"></nav>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

<script src="<?= BASE_PATH ?>/portal-public/comunidad_formacion/OportunidadesBeneficios/js/conveniosInstitucionales.js?v=2.0.8"></script>
