<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/db.php';
$pdo = DB::connect(); 

$key_cat = 'inicio';
$isHomePage = true;

$pageTitle = 'Inicio';
$pageDescription = 'Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque';
$extraCss = ['assets/css/home.css'];

function home_asset_url(string $basePath, array $candidates, string $fallback): string
{
    $projectRoot = dirname(__DIR__, 2);

    foreach ($candidates as $candidate) {
        $normalized = '/' . ltrim($candidate, '/');
        if (file_exists($projectRoot . $normalized)) {
            return $basePath . $normalized;
        }
    }

    return $basePath . '/' . ltrim($fallback, '/');
}

function resolve_project_media(string $basePath, ?string $path, string $fallback = 'assets/img/logo-cpl.png'): string
{
    $projectRoot = dirname(__DIR__, 2);
    $path = trim((string) $path);

    if ($path === '') {
        return $basePath . '/' . ltrim($fallback, '/');
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    $normalized = ltrim(str_replace('\\', '/', $path), '/');

    // Las subidas desde el intranet pueden estar guardadas con el prefijo del sitio
    // (p. ej. /CPL_PRUEBA/uploads/...): se quita para buscar el archivo dentro del proyecto.
    $prefijoSitio = trim($basePath, '/');
    if ($prefijoSitio !== '' && str_starts_with($normalized, $prefijoSitio . '/')) {
        $normalized = substr($normalized, strlen($prefijoSitio) + 1);
    }

    $basename = basename($normalized);

    $candidates = [
        $normalized,
        'assets/img/' . $basename,
        'assets/img/carrusel-inicio/' . $basename,
        'assets/img/home/' . $basename,
        'assets/' . $basename,
    ];

    foreach ($candidates as $candidate) {
        $fullPath = $projectRoot . '/' . ltrim($candidate, '/');
        if (file_exists($fullPath)) {
            return $basePath . '/' . ltrim($candidate, '/');
        }
    }

    return $basePath . '/' . ltrim($fallback, '/');
}

function resolve_project_link(string $basePath, ?string $path, string $fallback = ''): string
{
    $path = trim((string) $path);

    if ($path === '') {
        return $fallback;
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return $basePath . '/' . ltrim($path, '/');
}

function formatearFechaHome(?string $fecha): string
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

/* =========================
   CONFIG HOME
========================= */
$sqlHomeConfig = "
SELECT
    hc_id,
    hc_seccion,
    hc_activo,
    hc_modo,
    hc_cantidad,
    hc_orden_rot
FROM portal_home_config
";

$stmtConfig = $pdo->prepare($sqlHomeConfig);
$stmtConfig->execute();
$configRows = $stmtConfig->fetchAll(PDO::FETCH_ASSOC);

$homeConfig = [];
foreach ($configRows as $row) {
    $homeConfig[$row['hc_seccion']] = $row;
}

/* =========================
   CONVENIOS
========================= */
$convenios = [];

$conveniosConfig = $homeConfig['convenios'] ?? null;

// La imagen del convenio es solo la que se marcó como portada (estrellita en Publicaciones); sin portada
// se muestra el logo del CPL. pm_portada la crea la migración de portada: mientras no exista se usa la
// primera imagen, como antes.
$filtroPortadaHome = '';
try {
    if ($pdo->query("SHOW COLUMNS FROM publicacion_multimedia LIKE 'pm_portada'")->fetch()) {
        $filtroPortadaHome = ' AND pmi.pm_portada = 1';
    }
} catch (Throwable $e) {
    $filtroPortadaHome = '';
}

if ($conveniosConfig && (int)$conveniosConfig['hc_activo'] === 1) {

    $cantidad = (int)($conveniosConfig['hc_cantidad'] ?? 3);
    $modo = $conveniosConfig['hc_modo'];

    if ($modo === 'manual') {

        $sqlConvenios = "
        SELECT
            p.pub_id,
            p.pub_titulo,
            p.pub_extracto,
            hs.hs_orden,
            MAX(
                CASE
                    WHEN LOWER(TRIM(tc.tcam_nombre)) = 'institucion'
                    THEN pcv.pcv_valor
                END
            ) AS institucion,
            (
                SELECT mi.med_ruta
                FROM publicacion_multimedia pmi
                INNER JOIN multimedia mi ON mi.med_id = pmi.pm_med_id
                WHERE pmi.pm_pub_id = p.pub_id AND mi.med_tipo = 'img'{$filtroPortadaHome}
                ORDER BY mi.med_id ASC
                LIMIT 1
            ) AS imagen,
            MAX(
                CASE
                    WHEN m.med_tipo = 'doc'
                    THEN m.med_ruta
                END
            ) AS pdf
        FROM portal_home_seleccion hs
        INNER JOIN publicacion p
            ON p.pub_id = hs.hs_entidad_id
        LEFT JOIN publicacion_campo_valor pcv
            ON p.pub_id = pcv.pcv_pub_id
        LEFT JOIN tipo_campo tc
            ON pcv.pcv_tcam_id = tc.tcam_id
        LEFT JOIN publicacion_multimedia pm
            ON p.pub_id = pm.pm_pub_id
        LEFT JOIN multimedia m
            ON pm.pm_med_id = m.med_id
        WHERE hs.hs_hc_id = :hc_id
          AND hs.hs_entidad = 'publicacion'
          AND p.pub_estado = 'publicado'
        GROUP BY p.pub_id, hs.hs_orden
        ORDER BY hs.hs_orden ASC
        ";

    } else {

        $sqlConvenios = "
        SELECT
            p.pub_id,
            p.pub_titulo,
            p.pub_extracto,
            MAX(
                CASE
                    WHEN LOWER(TRIM(tc.tcam_nombre)) = 'institucion'
                    THEN pcv.pcv_valor
                END
            ) AS institucion,
            (
                SELECT mi.med_ruta
                FROM publicacion_multimedia pmi
                INNER JOIN multimedia mi ON mi.med_id = pmi.pm_med_id
                WHERE pmi.pm_pub_id = p.pub_id AND mi.med_tipo = 'img'{$filtroPortadaHome}
                ORDER BY mi.med_id ASC
                LIMIT 1
            ) AS imagen,
            MAX(
                CASE
                    WHEN m.med_tipo = 'doc'
                    THEN m.med_ruta
                END
            ) AS pdf
        FROM publicacion p
        LEFT JOIN publicacion_campo_valor pcv
            ON p.pub_id = pcv.pcv_pub_id
        LEFT JOIN tipo_campo tc
            ON pcv.pcv_tcam_id = tc.tcam_id
        LEFT JOIN publicacion_multimedia pm
            ON p.pub_id = pm.pm_pub_id
        LEFT JOIN multimedia m
            ON pm.pm_med_id = m.med_id
        WHERE p.pub_tc_id = 5
          AND p.pub_estado = 'publicado'
        GROUP BY p.pub_id
        ORDER BY p.pub_fecha_pub DESC
        LIMIT {$cantidad}
        ";
    }

    $stmt = $pdo->prepare($sqlConvenios);

    if ($modo === 'manual') {
        $stmt->bindValue(':hc_id', $conveniosConfig['hc_id'], PDO::PARAM_INT);
    }

    $stmt->execute();
    $dataConvenios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dataConvenios as $row) {

        $pdfUrl = resolve_project_media($basePath, $row['pdf'] ?? null);

        $convenios[] = [
            'title'    => $row['pub_titulo'] ?? ($row['institucion'] ?? 'Convenio'),
            'summary'  => $row['pub_extracto'] ?? '',
            'logo'     => resolve_project_media($basePath, $row['imagen'] ?? null, 'assets/img/logo-cpl.png'),
            'download' => $pdfUrl,
            // «Visualizar» abre el detalle del convenio (portada + documentos descargables)
            'detail'   => ($basePath ?? '') . '/portal-public/home/nota_reconocimiento.php',
            'viewPostData' => ['id' => (int) $row['pub_id'], 'tipo' => 'convenio'],
        ];
    }
}

/* =========================
   PUBLICIDAD FLOTANTE
========================= */
$publicidades = [];

$popupConfig = $homeConfig['popup'] ?? null;

// El popup y el carrusel ya no se ocultan desde Página de Inicio: los controla cada banner
// (interruptor + orden en "Banners y accesos rápidos"), por eso no se consulta hc_activo.
{

    // Banners activos de tipo popup, en el orden definido en "Banners y accesos rápidos"
    // (misma regla que el carrusel: el ban_orden más alto sale primero).
    $stmt = $pdo->query("
        SELECT
            ban_id,
            ban_nombre,
            ban_imagen,
            ban_link
        FROM portal_banner
        WHERE ban_estado = 1
          AND ban_tipo = 'popup'
        ORDER BY (ban_orden = 0) DESC, ban_orden DESC, ban_id DESC
    ");

    $rowsPopup = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rowsPopup as $row) {
        $publicidades[] = [
            'imagen' => $row['ban_imagen'] ?? '',
            'link'   => !empty($row['ban_link']) ? $row['ban_link'] : '#',
            'nombre' => $row['ban_nombre'] ?? 'Publicidad',
        ];
    }
}

/* =========================
   IMAGEN FALLBACK DEL CARRUSEL
========================= */
$heroFallback = home_asset_url($basePath, [
    'assets/img/logo-cpl.png',
    'assets/logo_header.png',
], 'assets/img/logo-cpl.png');

/* =========================
   CARRUSEL DESDE BASE DE DATOS
========================= */
$heroSlides = [];

$bannerConfig = $homeConfig['banner'] ?? null;

{

    // Banners activos de tipo carrusel, en el orden que se define en "Banners y accesos
    // rápidos" (el número ban_orden MÁS ALTO sale primero; los que aún no tienen número, 0,
    // se tratan como los más nuevos). Activar el banner basta para publicarlo: ya no depende de
    // marcarlo también en "Página de Inicio". La sección sigue pudiéndose ocultar entera
    // con su interruptor (hc_activo).
    $stmt = $pdo->query("
        SELECT
            ban_id,
            ban_nombre,
            ban_imagen,
            ban_link
        FROM portal_banner
        WHERE ban_estado = 1
          AND ban_tipo = 'carrusel'
        ORDER BY (ban_orden = 0) DESC, ban_orden DESC, ban_id DESC
    ");
    $dataHeroSlides = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dataHeroSlides as $row) {
        $imageUrl = resolve_project_media($basePath, $row['ban_imagen'] ?? null, 'assets/img/logo-cpl.png');

        $heroSlides[] = [
            'id'    => (int)($row['ban_id'] ?? 0),
            'image' => $imageUrl,
            'alt'   => $row['ban_nombre'] ?? 'Banner',
            'link'  => resolve_project_link($basePath, $row['ban_link'] ?? null, '#'),
            'title' => $row['ban_nombre'] ?? '',
        ];
    }
}

if (empty($heroSlides)) {
    $heroSlides = [[
        'id'    => 0,
        'image' => $heroFallback,
        'alt'   => 'Colegio de Periodistas del Perú',
        'link'  => '#',
        'title' => 'Colegio de Periodistas del Perú',
    ]];
}

/* =========================
   RECONOCIMIENTOS
========================= */
$reconocimientos = [];

$reconocimientosConfig = $homeConfig['reconocimientos'] ?? null;

if ($reconocimientosConfig && (int)$reconocimientosConfig['hc_activo'] === 1) {

    $cantidad = (int)($reconocimientosConfig['hc_cantidad'] ?? 3);
    $modo = $reconocimientosConfig['hc_modo'];

    if ($modo === 'manual') {

        $sqlReconocimientos = "
        SELECT
            p.pub_id,
            p.pub_fecha_pub,
            p.pub_extracto,
            hs.hs_orden,
            MAX(CASE WHEN tc.tcam_nombre = 'Nombre completo'      THEN pcv.pcv_valor END) AS colegiado_nombre,
            MAX(CASE WHEN tc.tcam_nombre = 'Tipo de distincion'   THEN pcv.pcv_valor END) AS tipo_distincion,
            MAX(CASE WHEN tc.tcam_nombre = 'Descripcion / Resena' THEN pcv.pcv_valor END) AS resena,
            MAX(CASE WHEN tc.tcam_nombre = 'Foto del colegiado'   THEN pcv.pcv_valor END) AS ruta_foto
        FROM portal_home_seleccion hs
        INNER JOIN publicacion p
            ON p.pub_id = hs.hs_entidad_id
        LEFT JOIN publicacion_campo_valor pcv
            ON p.pub_id = pcv.pcv_pub_id
        LEFT JOIN tipo_campo tc
            ON pcv.pcv_tcam_id = tc.tcam_id
        WHERE hs.hs_hc_id = :hc_id
          AND hs.hs_entidad = 'publicacion'
          AND p.pub_tc_id = 7
          AND p.pub_estado = 'publicado'
        GROUP BY p.pub_id, p.pub_fecha_pub, p.pub_extracto, hs.hs_orden
        ORDER BY hs.hs_orden ASC
        ";

    } else {

        $sqlReconocimientos = "
        SELECT
            p.pub_id,
            p.pub_fecha_pub,
            p.pub_extracto,
            MAX(CASE WHEN tc.tcam_nombre = 'Nombre completo'      THEN pcv.pcv_valor END) AS colegiado_nombre,
            MAX(CASE WHEN tc.tcam_nombre = 'Tipo de distincion'   THEN pcv.pcv_valor END) AS tipo_distincion,
            MAX(CASE WHEN tc.tcam_nombre = 'Descripcion / Resena' THEN pcv.pcv_valor END) AS resena,
            MAX(CASE WHEN tc.tcam_nombre = 'Foto del colegiado'   THEN pcv.pcv_valor END) AS ruta_foto
        FROM publicacion p
        LEFT JOIN publicacion_campo_valor pcv
            ON p.pub_id = pcv.pcv_pub_id
        LEFT JOIN tipo_campo tc
            ON pcv.pcv_tcam_id = tc.tcam_id
        WHERE p.pub_tc_id = 7
          AND p.pub_estado = 'publicado'
        GROUP BY p.pub_id, p.pub_fecha_pub, p.pub_extracto
        ORDER BY p.pub_fecha_pub DESC
        LIMIT {$cantidad}
        ";
    }

    $stmt = $pdo->prepare($sqlReconocimientos);

    if ($modo === 'manual') {
        $stmt->bindValue(':hc_id', $reconocimientosConfig['hc_id'], PDO::PARAM_INT);
    }

    $stmt->execute();
    $dataReconocimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dataReconocimientos as $row) {

        $fotoRuta = $row['ruta_foto'] ?? null;
        if (!empty($fotoRuta)) {
            $fotoRuta = str_replace('/portal_cpl_1', '', $fotoRuta);
        }

        $colegiadoNombre = trim((string)($row['colegiado_nombre'] ?? ''));
        $tipoReconocimiento = trim((string)($row['tipo_distincion'] ?? ''));
        $labels = [
            'merito' => 'Mérito profesional',
            'trayectoria' => 'Trayectoria',
            'honorifica' => 'Honorifica',
            'huesped ilustre' => 'Huésped ilustre',
        ];
        $tipoReconocimiento = $labels[$tipoReconocimiento];
        $tituloReconocimiento = trim($colegiadoNombre . ' - ' . $tipoReconocimiento, " \t\n\r\0\x0B-");
        $textoResumen = trim((string)($row['pub_extracto'] ?? ''));
        if ($textoResumen === '') {
            $textoResumen = trim((string)($row['resena'] ?? ''));
        }

        $reconocimientos[] = [
            'date'     => formatearFechaHome($row['pub_fecha_pub'] ?? null),
            'title'    => $tituloReconocimiento !== '' ? $tituloReconocimiento : 'Reconocimiento',
            'subtitle' => $textoResumen,
            'image'    => resolve_project_media($basePath, $fotoRuta, 'assets/img/logo-cpl.png'),
            'download' => '',
            'view'     => 'nota_reconocimiento.php',
            'viewPostData' => ['id' => (int) $row['pub_id']],
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<?php 
include dirname(__DIR__, 2) . '/includes/public/head.php'; 
?>

<body>

<?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>

<?php if (!empty($publicidades)): ?>
<!-- =========================================
     PUBLICIDAD FLOTANTE
========================================= -->
<div class="floating-ad floating-ad--right" id="floatingAdRight">

    <div class="floating-ad__controls">

        <button
            class="floating-ad__btn floating-ad__minimize"
            aria-label="Minimizar"
        >
            −
        </button>

        <button
            class="floating-ad__btn floating-ad__maximize"
            aria-label="Maximizar"
            style="display: none;"
        >
            +
        </button>

        <button
            class="floating-ad__btn floating-ad__close"
            aria-label="Cerrar"
        >
            ×
        </button>

    </div>

    <div class="floating-carousel" data-floating-carousel>

        <div class="floating-carousel__track">

            <?php foreach ($publicidades as $pub): ?>

                <div class="floating-carousel__slide">

                    <a href="<?= resolve_project_link($basePath, $pub['link'] ?? '#') ?>"
                       target="_blank"
                       rel="noopener noreferrer">

                        <img
                            src="<?= resolve_project_media($basePath, $pub['imagen'], 'assets/img/logo-cpl.png') ?>"
                            alt="<?= htmlspecialchars($pub['nombre'] ?? 'Publicidad', ENT_QUOTES, 'UTF-8') ?>"
                        >

                    </a>

                </div>

            <?php endforeach; ?>

        </div>

        <button
            class="floating-carousel__nav floating-carousel__nav--prev"
            aria-label="Anterior"
        >
            ❮
        </button>

        <button
            class="floating-carousel__nav floating-carousel__nav--next"
            aria-label="Siguiente"
        >
            ❯
        </button>

        <div class="floating-carousel__dots"></div>

    </div>

</div>
<?php endif; ?>

<main class="home-page">
    <div class="home-inner">

        <section class="home-hero reveal-on-scroll" id="inicio">
            <div class="home-carousel" data-home-carousel>
                <div class="home-carousel__track">
                    <?php foreach ($heroSlides as $index => $slide): ?>
    <article
        class="home-carousel__slide"
        style="--slide-bg: url('<?= htmlspecialchars($slide['image'], ENT_QUOTES, 'UTF-8'); ?>');"
    >
        <a class="home-carousel__link"
           href="<?= htmlspecialchars($slide['link'], ENT_QUOTES, 'UTF-8'); ?>"
           target="_blank"
           rel="noopener noreferrer"
           aria-label="<?= htmlspecialchars($slide['title'] ?: $slide['alt'], ENT_QUOTES, 'UTF-8'); ?>">

            <img class="home-carousel__image"
                 src="<?= htmlspecialchars($slide['image'], ENT_QUOTES, 'UTF-8'); ?>"
                 alt="<?= htmlspecialchars($slide['alt'], ENT_QUOTES, 'UTF-8'); ?>">

            <?php if (!empty($slide['title']) && trim($slide['title']) !== ''): ?>
                <div class="home-carousel__caption">
                    <h3 class="home-carousel__title"><?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                </div>
            <?php endif; ?>
        </a>
    </article>
<?php endforeach; ?>
                </div>

                <?php
                    $icon = null;
                    $slot = '<i class="fa-solid fa-chevron-left"></i>';
                    $slotIsHtml = true;
                    $tag = 'button';
                    $type = 'button';
                    $id = null;
                    $ariaLabel = 'Anterior';
                    $attributes = [];
                    $extraClass = 'home-carousel__nav home-carousel__nav--prev';
                    $bgColor = '#FFFFFF';
                    $textColor = '#C90000';
                    $borderColor = '#FFFFFF';
                    $hoverBgColor = '#C90000';
                    $hoverTextColor = '#FFFFFF';
                    include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                ?>

                <?php
                    $slot = '<i class="fa-solid fa-chevron-right"></i>';
                    $ariaLabel = 'Siguiente';
                    $extraClass = 'home-carousel__nav home-carousel__nav--next';
                    include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                ?>

                <div class="home-carousel__dots">
                    <?php foreach ($heroSlides as $index => $slide): ?>
                        <button 
                            type="button" 
                            class="home-carousel__dot<?= $index === 0 ? ' is-active' : ''; ?>" 
                            data-slide="<?= $index; ?>" 
                            aria-label="Ir al slide <?= $index + 1; ?>"
                        ></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <?php if (!empty($homeConfig['accesos_rapidos']) && (int)$homeConfig['accesos_rapidos']['hc_activo'] === 1): ?>
        <section class="home-actions reveal-on-scroll">
            <?php
                $quickLinks = [];

                $accessConfig = $homeConfig['accesos_rapidos'] ?? null;

                if ($accessConfig && (int)$accessConfig['hc_activo'] === 1) {

                    $cantidad = (int)($accessConfig['hc_cantidad'] ?? 4);
                    $modo = $accessConfig['hc_modo'];

                    if ($modo === 'manual') {

                        $sqlAccesos = "
                        SELECT
                            ar.ar_nombre,
                            ar.ar_link,
                            ar.ar_icono,
                            hs.hs_orden
                        FROM portal_home_seleccion hs
                        INNER JOIN portal_acceso_rapido ar
                            ON ar.ar_id = hs.hs_entidad_id
                        WHERE hs.hs_hc_id = :hc_id
                          AND hs.hs_entidad = 'acceso_rapido'
                          AND ar.ar_estado = 1
                        ORDER BY hs.hs_orden DESC
                        ";

                    } else {

                        $sqlAccesos = "
                        SELECT
                            ar_nombre,
                            ar_link,
                            ar_icono
                        FROM portal_acceso_rapido
                        WHERE ar_estado = 1
                        ORDER BY ar_orden ASC
                        LIMIT {$cantidad}
                        ";
                    }

                    $stmtAccesos = $pdo->prepare($sqlAccesos);

                    if ($modo === 'manual') {
                        $stmtAccesos->bindValue(':hc_id', $accessConfig['hc_id'], PDO::PARAM_INT);
                    }

                    $stmtAccesos->execute();
                    $rowsAccesos = $stmtAccesos->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($rowsAccesos as $row) {
                        $quickLinks[] = [
                            'href' => resolve_project_link($basePath, $row['ar_link'] ?? '#'),
                            'icon' => $row['ar_icono'] ?? 'fa-solid fa-circle',
                            'text' => $row['ar_nombre'] ?? '',
                        ];
                    }
                }
                ?>

                <div class="home-actions__grid home-actions__grid--centrado">
                <?php foreach ($quickLinks as $quickLink): ?>
                    <?php
                    $quickHref = $quickLink['href'];
                    $quickIcon = $quickLink['icon'];
                    $quickText = $quickLink['text'];
                    include dirname(__DIR__, 2) . '/includes/public/components/acceso-rapido-card.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if (!empty($homeConfig['convenios']) && (int)$homeConfig['convenios']['hc_activo'] === 1): ?>
        <section class="home-section reveal-on-scroll" id="convenios">
            <?php
            $sectionTitle = 'Convenios';
            $sectionSubtitle = 'Alianzas y beneficios institucionales para la comunidad del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque.';
            include dirname(__DIR__, 2) . '/includes/public/components/encabezado-seccion.php';
            ?>

            <div class="convenios-grid" data-home-paginado="convenios">
                <?php foreach ($convenios as $item): ?>
                    <?php
                    $component = 'card-principal2';
                    $title = $item['title'] ?? 'Convenio';
                    $subtitle = $item['summary'] ?? '';
                    $etiqueta = '';
                    $etiquetaIcon = '';
                    $image = $item['logo'] ?? '';
                    $imageFit = 'contain';
                    $imageAlt = $title;
                    $fallbackImage = home_asset_url($basePath, [], 'assets/img/logo-cpl.png');
                    $downloadHref = $item['download'] ?? '#';
                    $viewHref = $item['detail'] ?? '#';
                    $viewPostData = $item['viewPostData'] ?? [];
                    $downloadLabel = 'Descargar';
                    $viewLabel = 'Visualizar';
                    $showDownload = true;
                    $showView = true;
                    $showEtiqueta = false;
                    $showSubtitle = true;
                    $isBcpCard = stripos($title, 'BCP') !== false || stripos($subtitle, 'BCP') !== false;
                    $imageBlur = !$isBcpCard;
                    $extraClass = 'home-card-principal2' . ($isBcpCard ? ' home-card-convenios--bcp' : '');
                    $cardBorderColor = '#858585';
                    $cardBgColor = '#ffffff';
                    $etiquetaColor = '#D6001C';
                    $titleColor = '#242424';
                    $subtitleColor = '#8E8E8E';
                    $downloadBgColor = '#909090';
                    $viewBgColor = '#D60000';
                    $cardHeight = '390px';
                    $imageHeight = '220px';
                    $titleMinHeight = '50px';
                    $contentPadding = '16px 16px 18px';
                    include dirname(__DIR__, 2) . '/includes/public/components/card-principal2.php';
                    ?>
                <?php endforeach; ?>
            </div>

            <style>
                .convenios-grid .home-card-convenios--bcp .cpl-card-principal__image {
                    object-fit: cover !important;
                    height: 210px !important;
                    flex: 0 0 210px !important;
                    margin-bottom: -18px;
                }

                .convenios-grid .home-card-convenios--bcp .cpl-card-principal__content {
                    padding-top: 18px !important;
                    margin-top: 6px !important;
                }
            </style>
        </section>
        <?php endif; ?>

        <?php if (!empty($homeConfig['reconocimientos']) && (int)$homeConfig['reconocimientos']['hc_activo'] === 1): ?>
        <section class="home-section reveal-on-scroll" id="reconocimientos">
            <?php
            $sectionTitle = 'Reconocimientos';
            $sectionSubtitle = 'Distinciones y comunicados destacados del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque.';
            include dirname(__DIR__, 2) . '/includes/public/components/encabezado-seccion.php';
            ?>

            <div class="reconocimientos-grid" data-home-paginado="reconocimientos">
                <?php foreach ($reconocimientos as $item): ?>
                    <?php
                    $component = 'card-principal2';
                    $title = $item['title'] ?? 'Reconocimiento';
                    $subtitle = $item['subtitle'] ?? '';
                    $etiqueta = $item['date'] ?? '';
                    $etiquetaIcon = $basePath . '/assets/img/calendar.svg';
                    $image = $item['image'] ?? '';
                    // Misma regla que Convenios: la imagen completa, ampliada si es pequeña (sin recortarla),
                    // sobre su propio fondo difuminado para que no queden franjas.
                    $imageFit = 'contain';
                    $imageBlur = true;
                    $imageAlt = $title;
                    $fallbackImage = home_asset_url($basePath, [], 'assets/img/logo-cpl.png');
                    $downloadHref = $item['download'] ?? '#';
                    $viewHref = $item['view'] ?? '#';
                    $viewPostData = $item['viewPostData'] ?? [];
                    $downloadLabel = 'Descargar';
                    $viewLabel = 'Visualizar';
                    $showDownload = false;
                    $showView = true;
                    // Fecha oculta temporalmente en las cards de Reconocimientos.
                    $showEtiqueta = false;
                    $showSubtitle = true;
                    $extraClass = 'home-card-principal2';
                    $cardBorderColor = '#858585';
                    $cardBgColor = '#ffffff';
                    $etiquetaColor = '#D6001C';
                    $titleColor = '#242424';
                    $subtitleColor = '#8E8E8E';
                    $downloadBgColor = '#909090';
                    $viewBgColor = '#D60000';
                    $cardHeight = '390px';
                    $imageHeight = '220px';
                    $titleMinHeight = '50px';
                    $contentPadding = '16px 16px 18px';
                    include dirname(__DIR__, 2) . '/includes/public/components/card-principal2.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    </div>
</main>

<?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

<script src="<?= $basePath ?>/assets/js/home-paginacion.js?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/assets/js/home-paginacion.js') ?>"></script>

<script>
/* =========================================
   CARRUSEL PUBLICIDAD FLOTANTE
========================================= */
(function () {

    let currentIndex = 0;
    let slides = [];
    let track;
    let autoplayInterval;

    function initFloatingCarousel() {

        const carousel = document.querySelector('[data-floating-carousel]');

        if (!carousel) return;

        track = carousel.querySelector('.floating-carousel__track');

        slides = Array.from(
            carousel.querySelectorAll('.floating-carousel__slide')
        );

        const prevBtn = carousel.querySelector('.floating-carousel__nav--prev');
        const nextBtn = carousel.querySelector('.floating-carousel__nav--next');
        const dotsContainer = carousel.querySelector('.floating-carousel__dots');

        if (!track || slides.length === 0) return;

        if (dotsContainer) {
            dotsContainer.innerHTML = '';
            slides.forEach((_, index) => {
                const dot = document.createElement('button');
                dot.className = 'floating-carousel__dot';
                if (index === 0) { dot.classList.add('is-active'); }
                dot.addEventListener('click', function () { goToSlide(index); });
                dotsContainer.appendChild(dot);
            });
        }

        function updateCarousel() {
            track.style.transform = 'translateX(-' + (currentIndex * 100) + '%)';
            const dots = document.querySelectorAll('.floating-carousel__dot');
            dots.forEach((dot, index) => {
                dot.classList.toggle('is-active', index === currentIndex);
            });
        }

        function goToSlide(index) {
            currentIndex = index;
            if (currentIndex < 0) { currentIndex = slides.length - 1; }
            if (currentIndex >= slides.length) { currentIndex = 0; }
            updateCarousel();
            startAutoplay();
        }

        function startAutoplay() {
            stopAutoplay();
            if (slides.length <= 1) return;
            autoplayInterval = setInterval(function () {
                goToSlide(currentIndex + 1);
            }, 5000);
        }

        function stopAutoplay() {
            if (autoplayInterval) {
                clearInterval(autoplayInterval);
                autoplayInterval = null;
            }
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () { goToSlide(currentIndex - 1); });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () { goToSlide(currentIndex + 1); });
        }

        carousel.addEventListener('mouseenter', stopAutoplay);
        carousel.addEventListener('mouseleave', startAutoplay);

        updateCarousel();
        startAutoplay();
    }

    window.initFloatingCarousel = initFloatingCarousel;

})();

/* =========================================
   BOTONES PUBLICIDAD
========================================= */

function closeAd() {
    const ad = document.getElementById('floatingAdRight');
    if (!ad) return;
    ad.style.opacity = '0';
    ad.style.transform = 'translateY(30px) scale(0.9)';
    setTimeout(function () { ad.remove(); }, 300);
}

function minimizeAd() {
    const ad = document.getElementById('floatingAdRight');
    if (!ad) return;
    ad.classList.add('is-minimized');
    const minimizeBtn = ad.querySelector('.floating-ad__minimize');
    const maximizeBtn = ad.querySelector('.floating-ad__maximize');
    if (minimizeBtn) { minimizeBtn.style.display = 'none'; }
    if (maximizeBtn) { maximizeBtn.style.display = 'flex'; }
}

function maximizeAd() {
    const ad = document.getElementById('floatingAdRight');
    if (!ad) return;
    ad.classList.remove('is-minimized');
    const minimizeBtn = ad.querySelector('.floating-ad__minimize');
    const maximizeBtn = ad.querySelector('.floating-ad__maximize');
    if (minimizeBtn) { minimizeBtn.style.display = 'flex'; }
    if (maximizeBtn) { maximizeBtn.style.display = 'none'; }
}
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.initFloatingCarousel) {
        window.initFloatingCarousel();
    }

    const closeBtn = document.querySelector('.floating-ad__close');
    const minimizeBtn = document.querySelector('.floating-ad__minimize');
    const maximizeBtn = document.querySelector('.floating-ad__maximize');

    if (closeBtn) { closeBtn.addEventListener('click', closeAd); }
    if (minimizeBtn) { minimizeBtn.addEventListener('click', minimizeAd); }
    if (maximizeBtn) { maximizeBtn.addEventListener('click', maximizeAd); }


    const items = document.querySelectorAll('.reveal-on-scroll');

    if (!('IntersectionObserver' in window)) {
        items.forEach(item => item.classList.add('is-visible'));
    } else {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -40px 0px'
        });

        items.forEach(item => observer.observe(item));
    }

    const carousel = document.querySelector('[data-home-carousel]');
    if (!carousel) return;

    const track = carousel.querySelector('.home-carousel__track');
    const slides = Array.from(carousel.querySelectorAll('.home-carousel__slide'));
    const prevBtn = carousel.querySelector('.home-carousel__nav--prev');
    const nextBtn = carousel.querySelector('.home-carousel__nav--next');
    const dots = Array.from(carousel.querySelectorAll('.home-carousel__dot'));

    if (!track || slides.length === 0) return;

    let currentIndex = 0;
    let autoplay = null;

    function updateCarousel() {
        track.style.transform = 'translateX(-' + (currentIndex * 100) + '%)';

        dots.forEach((dot, index) => {
            dot.classList.toggle('is-active', index === currentIndex);
        });
    }

    function goToSlide(index) {
        currentIndex = index;

        if (currentIndex < 0) currentIndex = slides.length - 1;
        if (currentIndex >= slides.length) currentIndex = 0;

        updateCarousel();
    }

    function startAutoplay() {
        stopAutoplay();

        if (slides.length <= 1) return;

        autoplay = setInterval(function () {
            goToSlide(currentIndex + 1);
        }, 4000);
    }

    function stopAutoplay() {
        if (autoplay) {
            clearInterval(autoplay);
            autoplay = null;
        }
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            goToSlide(currentIndex - 1);
            startAutoplay();
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            goToSlide(currentIndex + 1);
            startAutoplay();
        });
    }

    dots.forEach((dot, index) => {
        dot.addEventListener('click', function () {
            goToSlide(index);
            startAutoplay();
        });
    });

    carousel.addEventListener('mouseenter', stopAutoplay);
    carousel.addEventListener('mouseleave', startAutoplay);

    updateCarousel();
    startAutoplay();
});
</script>
</body>
</html>
