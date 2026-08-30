<?php
/**
 * Nota Detalle - Portal Público CPL
 *
 * Muestra una publicación individual de tipo Notas de Prensa
 * consultando por el id recibido por POST.
 */

$basePath = '';
$key_cat  = 'prensa';
require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
require_once dirname(__DIR__, 2) . '/controlador_sala_prensa.php';

$pdo = DB::connect();

$tipoDetalle = $_POST['tipo'] ?? 'notas';
$detalleConfig = [
    'opinion' => [
        'tcId' => TC_OPINION_COLEGIADO,
        'keySub' => 'opinion_colegiado',
        'keyPage' => 'index',
        'backUrl' => '/portal-public/prensa_multimedia/opinion_colegiado.php',
        'backLabel' => 'Volver a opinion del colegiado',
        'fallbackDescription' => 'Detalle de la opinion del colegiado.',
        'badgeLabel' => 'Opinión del Colegiado',
    ],
    'notas' => [
        'tcId' => TC_NOTICIAS,
        'keySub' => 'noticias',
        'keyPage' => 'notas',
        'backUrl' => '/portal-public/prensa_multimedia/notas.php',
        'backLabel' => 'Volver a notas de prensa',
        'fallbackDescription' => 'Detalle de la nota de prensa.',
        'badgeLabel' => 'Notas de prensa',
    ],
];

$detalle = $detalleConfig[$tipoDetalle] ?? $detalleConfig['notas'];
$key_sub = $detalle['keySub'];
$key_page = $detalle['keyPage'];
$tipoBadgeLabel = $detalle['badgeLabel'];

function render404Page(string $basePath) {
    http_response_code(404);
    $pageTitle       = 'Página no encontrada';
    $pageDescription = 'La nota o noticia que busca no existe, está oculta o ha sido retirada.';
    $extraCss        = ['assets/css/prensa-multimedia-shared.css'];
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <?php include dirname(__DIR__, 2) . '/includes/public/head.php'; ?>
    <body>
        <main style="min-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 60px 20px; background: #F9FAFB;">
            <div style="max-width: 500px; text-align: center; background: #FFFFFF; padding: 48px 32px; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #E5E7EB;">
                <div style="width: 80px; height: 80px; background: #FFF5F5; color: #EF4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                    <svg xmlns="http://www.w3.org/2000/svg" style="width: 40px; height: 40px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h1 style="font-size: 26px; font-weight: 800; color: #111827; margin-bottom: 12px; font-family: 'Outfit', 'Inter', sans-serif;">Publicación no disponible</h1>
                <p style="font-size: 15px; color: #6B7280; line-height: 1.6; margin-bottom: 30px; font-family: 'Inter', sans-serif;">La nota de prensa u opinión que está buscando no existe, ha sido cambiada de dirección o no se encuentra con estado público actualmente.</p>
                <a href="<?= rtrim($basePath, '/') ?: '/'; ?>" style="display: inline-block; padding: 14px 28px; background: #C90000; color: #FFFFFF; border-radius: 12px; font-size: 15px; font-weight: 700; text-decoration: none; transition: background 0.2s; box-shadow: 0 4px 12px rgba(201,0,0,0.2);" onmouseover="this.style.background='#A00000'" onmouseout="this.style.background='#C90000'">
                    Ir al Inicio del Portal
                </a>
            </div>
        </main>
        <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>
    </body>
    </html>
    <?php
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    render404Page($basePath);
}

$sql = "
    SELECT
        p.pub_id,
        p.pub_titulo,
        p.pub_extracto,
        p.pub_contenido,
        p.pub_fecha_pub,
        p.pub_created_at,
        GROUP_CONCAT(DISTINCT e.eti_nombre ORDER BY e.eti_nombre SEPARATOR '||') AS etiquetas,
        (SELECT m.med_ruta
         FROM multimedia m
         INNER JOIN publicacion_multimedia pm ON pm.pm_med_id = m.med_id
         WHERE pm.pm_pub_id = p.pub_id AND m.med_tipo = 'img'
         ORDER BY m.med_id ASC
         LIMIT 1) AS thumbnail_ruta
    FROM publicacion p
    LEFT JOIN publicacion_etiqueta pe ON pe.pe_pub_id = p.pub_id
    LEFT JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
    WHERE p.pub_id = :id
      AND p.pub_tc_id = :tcId
      AND p.pub_estado = 'publicado'
    GROUP BY p.pub_id
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'id' => $id,
    'tcId' => $detalle['tcId'],
]);
$nota = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$nota) {
    render404Page($basePath);
}

$fechaBase = $nota['pub_fecha_pub'] ?? $nota['pub_created_at'] ?? null;

function formatearFechaDetalle(?string $fecha): string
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

$multimedia = obtenerMultimedia((int) $nota['pub_id']);
$imagenes = [];
$documentos = [];
$videos = [];

foreach ($multimedia as $media) {
    if (($media['med_tipo'] ?? '') === 'img') {
        $imagenes[] = $media;
    } elseif (($media['med_tipo'] ?? '') === 'doc') {
        $documentos[] = $media;
    } elseif (($media['med_tipo'] ?? '') === 'vid') {
        $videos[] = $media;
    }
}

$pageTitle       = $nota['pub_titulo'];
$pageDescription = !empty($nota['pub_extracto']) ? $nota['pub_extracto'] : $detalle['fallbackDescription'];
$extraCss        = ['assets/css/prensa-multimedia-shared.css', 'assets/css/notas-de-prensa.css'];
$contenidoHtml   = html_entity_decode((string) ($nota['pub_contenido'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$heroImage       = !empty($nota['thumbnail_ruta'])
    ? rtrim($basePath, '/') . '/' . ltrim($nota['thumbnail_ruta'], '/')
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<?php include dirname(__DIR__, 2) . '/includes/public/head.php'; ?>

<style>
    /* ─────────────────────────────────────────
       NOTA DETALLE — alineado al sistema de diseño CPL
       Tokens usados:
         --color-primary:     #B80201
         --color-bg:          #F5F5F5
         --font-primary:      'Inter', sans-serif
         --shadow-md:         0 4px 12px rgba(0,0,0,.1)
         --shadow-lg:         0 8px 24px rgba(0,0,0,.12)
         --radius-xl:         16px
    ───────────────────────────────────────── */

    /* ── Zona de retorno ── */
    .nd-back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 600;
        color: var(--color-primary, #B80201);
        text-decoration: none;
        transition: opacity var(--transition-fast, 150ms ease);
    }
    .nd-back-link:hover {
        opacity: .75;
        color: var(--color-primary, #B80201);
    }
    .nd-back-link svg {
        flex-shrink: 0;
        transition: transform var(--transition-fast, 150ms ease);
    }
    .nd-back-link:hover svg {
        transform: translateX(-3px);
    }

    /* ── Layout principal ── */
    .nd-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 340px;
        gap: 28px;
        align-items: start;
    }
    @media (max-width: 1024px) {
        .nd-layout {
            grid-template-columns: 1fr;
        }
    }

    /* ── Tarjeta artículo ── */
    .nd-card {
        background: var(--color-white, #fff);
        border: 1px solid var(--color-gray-200, #e5e7eb);
        border-radius: 20px;
        overflow: hidden;
        /* box-shadow: var(--shadow-md, 0 4px 12px rgba(0,0,0,.1)); */
    }

    /* ── Cover / imagen héroe ── */
    .nd-cover {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 7;
        background: var(--color-gray-100, #f0f0f0);
        overflow: hidden;
    }
    .nd-cover img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform .5s ease;
    }
    .nd-card:hover .nd-cover img {
        transform: scale(1.02);
    }
    /* Franja roja inferior sobre la imagen */
    .nd-cover::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--color-primary, #B80201);
    }
    /* Placeholder sin imagen */
    .nd-cover-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, var(--color-gray-100, #f0f0f0) 0%, var(--color-gray-200, #e5e5e5) 100%);
    }
    .nd-cover-placeholder svg {
        width: 56px;
        height: 56px;
        color: var(--color-gray-300, #d4d4d4);
    }

    /* ── Cuerpo ── */
    .nd-body {
        padding: 28px 32px 36px;
    }
    @media (max-width: 640px) {
        .nd-body {
            padding: 20px 18px 28px;
        }
    }

    /* ── Meta (fecha + etiquetas) ── */
    .nd-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
        margin-bottom: 18px;
    }

    .nd-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1;
        letter-spacing: .02em;
    }
    .nd-pill--date {
        background: #fef2f2;
        color: var(--color-primary, #B80201);
        border: 1px solid #fecaca;
    }
    .nd-pill--date svg {
        width: 11px;
        height: 11px;
        flex-shrink: 0;
    }
    .nd-pill--tag {
        background: var(--color-gray-100, #f0f0f0);
        color: var(--color-gray-700, #404040);
        border: 1px solid var(--color-gray-200, #e5e5e5);
        font-weight: 600;
    }

    /* ── Tipo "Notas de prensa" ── */
    .nd-tipo-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        background: var(--color-primary, #B80201);
        color: #fff;
    }

    /* ── Título ── */
    .nd-title {
        /* font-size: clamp(17px, 3.5vw, 38px); */
        font-size: 27px;
        font-weight: 900;
        line-height: 1.1;
        color: var(--color-gray-900, #171717);
        margin: 0 0 16px;
        letter-spacing: -.02em;
    }

    /* ── Extracto ── */
    .nd-extracto {
        font-size: 16px;
        line-height: 1.75;
        color: var(--color-gray-600, #525252);
        margin: 0 0 28px;
        padding-bottom: 28px;
        border-bottom: 1px solid var(--color-gray-200, #e5e5e5);
    }

    /* ── Contenido editorial ── */
    .nd-contenido {
        font-size: 15.5px;
        line-height: 1.85;
        color: var(--color-gray-800, #262626);
    }
    .nd-contenido p { margin: 0 0 1rem; }
    .nd-contenido h2,
    .nd-contenido h3,
    .nd-contenido h4 {
        color: var(--color-gray-900, #171717);
        font-weight: 800;
        line-height: 1.2;
        margin: 1.8rem 0 .75rem;
    }
    .nd-contenido h2 { font-size: 1.4rem; }
    .nd-contenido h3 { font-size: 1.18rem; }
    .nd-contenido h4 { font-size: 1rem; }
    .nd-contenido ul,
    .nd-contenido ol {
        padding-left: 1.4rem;
        margin: 0 0 1rem;
        list-style: revert;
    }
    .nd-contenido a {
        color: var(--color-primary, #B80201);
        text-decoration: underline;
        text-underline-offset: 2px;
    }
    .nd-contenido img {
        max-width: 100%;
        height: auto;
        border-radius: var(--radius-xl, 16px);
        margin: 1.25rem 0;
    }
    .nd-contenido blockquote {
        margin: 1.5rem 0;
        padding: 1rem 1.25rem 1rem 1.5rem;
        border-left: 3px solid var(--color-primary, #B80201);
        background: #fef2f2;
        color: var(--color-gray-700, #404040);
        border-radius: 0 12px 12px 0;
        font-style: italic;
    }

    /* ── Galería ── */
    .nd-gallery-title {
        font-size: 18px;
        font-weight: 800;
        color: var(--color-gray-900, #171717);
        margin: 36px 0 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .nd-gallery-title::before {
        content: '';
        display: inline-block;
        width: 4px;
        height: 20px;
        border-radius: 2px;
        background: var(--color-primary, #B80201);
        flex-shrink: 0;
    }
    .nd-gallery {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    @media (max-width: 480px) {
        .nd-gallery { grid-template-columns: 1fr; }
    }
    .nd-gallery-item {
        display: block;
        border-radius: var(--radius-xl, 16px);
        overflow: hidden;
        border: 1px solid var(--color-gray-200, #e5e5e5);
        background: var(--color-gray-50, #fafafa);
        /* transition: box-shadow var(--transition-fast, 150ms ease), transform var(--transition-fast, 150ms ease); */
    }
    .nd-gallery-item:hover {
        /* box-shadow: var(--shadow-lg, 0 8px 24px rgba(0,0,0,.12)); */
        transform: translateY(-2px);
    }
    .nd-gallery-item img {
        width: 100%;
        height: 200px;
        object-fit: cover;
        display: block;
    }

    /* ── Sidebar ── */
    .nd-aside {
        position: sticky;
        top: 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    @media (max-width: 1024px) {
        .nd-aside {
            position: static;
        }
    }

    /* Tarjeta lateral genérica */
    .nd-side-card {
        background: var(--color-white, #fff);
        border: 1px solid var(--color-gray-200, #e5e5e5);
        border-radius: var(--radius-xl, 16px);
        padding: 20px;
        /* box-shadow: var(--shadow-sm, 0 1px 3px rgba(0,0,0,.08)); */
    }
    .nd-side-card__title {
        font-size: 13px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .1em;
        color: var(--color-gray-500, #737373);
        margin: 0 0 14px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--color-gray-200, #e5e5e5);
    }

    /* Filas de info */
    .nd-info-row {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .nd-info-item {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .nd-info-label {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .1em;
        color: var(--color-gray-400, #a3a3a3);
    }
    .nd-info-value {
        font-size: 13.5px;
        font-weight: 600;
        color: var(--color-gray-800, #262626);
    }

    /* Badge estado publicado */
    .nd-badge-published {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        background: #d1fae5;
        color: #065f46;
        font-size: 11.5px;
        font-weight: 700;
    }
    .nd-badge-published::before {
        content: '';
        display: inline-block;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #10b981;
        flex-shrink: 0;
    }

    /* Botones de documento / video */
    .nd-media-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid var(--color-gray-200, #e5e5e5);
        border-radius: 12px;
        text-decoration: none;
        color: var(--color-gray-800, #262626);
        background: var(--color-white, #fff);
        transition: background var(--transition-fast), border-color var(--transition-fast), transform var(--transition-fast);
        min-width: 0;
        overflow: hidden;
    }
    .nd-media-link:hover {
        background: #fef2f2;
        border-color: #fca5a5;
        color: var(--color-primary, #B80201);
        transform: translateY(-1px);
    }
    .nd-media-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: var(--color-gray-100, #f0f0f0);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        color: var(--color-gray-600, #525252);
        flex-shrink: 0;
        transition: background var(--transition-fast), color var(--transition-fast);
    }
    .nd-media-link:hover .nd-media-icon {
        background: #fee2e2;
        color: var(--color-primary, #B80201);
    }
    .nd-media-label {
        font-size: 13px;
        font-weight: 600;
        line-height: 1.3;
        min-width: 0;
        flex: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .nd-media-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
</style>

<body>

<?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

    <?php include dirname(__DIR__, 2) . '/includes/public/breadcrumbs.php'; ?>

    <section class="pb-14">

        <!-- Volver -->
        <a href="<?= htmlspecialchars($basePath . $detalle['backUrl'], ENT_QUOTES, 'UTF-8'); ?>"
           class="nd-back-link">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            <?= htmlspecialchars($detalle['backLabel'], ENT_QUOTES, 'UTF-8'); ?>
        </a>

        <div class="nd-layout">

            <!-- ══ ARTÍCULO ══ -->
            <article class="nd-card">

                <!-- Cover -->
                <!-- <div class="nd-cover">
                    <?php if (!empty($heroImage)): ?>
                        <img src="<?= htmlspecialchars($heroImage, ENT_QUOTES, 'UTF-8'); ?>"
                             alt="<?= htmlspecialchars($nota['pub_titulo'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php else: ?>
                        <div class="nd-cover-placeholder">
                            <svg fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    <?php endif; ?>
                </div> -->

                <!-- Cuerpo -->
                <div class="nd-body">

                    <!-- Meta -->
                    <div class="nd-meta">
                        <span class="nd-tipo-badge">
                            <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                            </svg>
                            <?= htmlspecialchars($tipoBadgeLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </span>

                        <span class="nd-pill nd-pill--date">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <?= htmlspecialchars(formatearFechaDetalle($fechaBase), ENT_QUOTES, 'UTF-8'); ?>
                        </span>

                        <?php if (!empty($nota['etiquetas'])): ?>
                            <?php foreach (explode('||', (string) $nota['etiquetas']) as $etiqueta): ?>
                                <?php $etiqueta = trim($etiqueta); if ($etiqueta === '') continue; ?>
                                <span class="nd-pill nd-pill--tag"><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Título -->
                    <h1 class="nd-title pb-1 pt-4">
                        <?= htmlspecialchars($nota['pub_titulo'], ENT_QUOTES, 'UTF-8'); ?>
                    </h1>

                    <!-- Extracto -->
                    <?php if (!empty($nota['pub_extracto'])): ?>
                        <p class="nd-extracto">
                            <?= nl2br(htmlspecialchars($nota['pub_extracto'], ENT_QUOTES, 'UTF-8')); ?>
                        </p>
                    <?php endif; ?>

                    <!-- Contenido -->
                    <?php if (!empty($contenidoHtml)): ?>
                        <div class="nd-contenido">
                            <?= $contenidoHtml; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Galería -->
                    <?php if (!empty($imagenes)): ?>
                        <h2 class="nd-gallery-title">Galería fotográfica</h2>
                        <div class="nd-gallery">
                            <?php foreach ($imagenes as $img): ?>
                                <?php $imgUrl = rtrim($basePath, '/') . '/' . ltrim($img['med_ruta'], '/'); ?>
                                <a href="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                   target="_blank" rel="noopener noreferrer"
                                   class="nd-gallery-item">
                                    <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                         alt="<?= htmlspecialchars($img['med_nombre'] ?? $nota['pub_titulo'], ENT_QUOTES, 'UTF-8'); ?>">
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                </div>
            </article>

            <!-- ══ SIDEBAR ══ -->
            <aside class="nd-aside">

                <!-- Información -->
                <div class="nd-side-card">
                    <p class="nd-side-card__title">Información</p>
                    <div class="nd-info-row">
                        <div class="nd-info-item">
                            <span class="nd-info-label">Fecha de publicación</span>
                            <span class="nd-info-value"><?= htmlspecialchars(formatearFechaDetalle($fechaBase), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="nd-info-item">
                            <span class="nd-info-label">Categoría</span>
                            <span class="nd-info-value"><?= htmlspecialchars($tipoBadgeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="nd-info-item">
                            <span class="nd-info-label">Estado</span>
                            <span class="nd-badge-published">Publicado</span>
                        </div>
                    </div>
                </div>

                <!-- Documentos -->
                <?php if (!empty($documentos)): ?>
                    <div class="nd-side-card">
                        <p class="nd-side-card__title">Documentos adjuntos</p>
                        <div class="nd-media-list">
                            <?php foreach ($documentos as $i => $doc): ?>
                                <?php $docUrl = rtrim($basePath, '/') . '/' . ltrim($doc['med_ruta'], '/'); ?>
                                <a href="<?= htmlspecialchars($docUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                   target="_blank" rel="noopener noreferrer"
                                   class="nd-media-link"
                                   title="<?= htmlspecialchars($doc['med_nombre'] ?? 'Documento ' . ($i + 1), ENT_QUOTES, 'UTF-8'); ?>"
                                   aria-label="<?= htmlspecialchars($doc['med_nombre'] ?? 'Documento ' . ($i + 1), ENT_QUOTES, 'UTF-8'); ?>">
                                    <span class="nd-media-icon">PDF</span>
                                    <span class="nd-media-label truncate"
                                          title="<?= htmlspecialchars($doc['med_nombre'] ?? 'Documento ' . ($i + 1), ENT_QUOTES, 'UTF-8'); ?>">
                                        <?= htmlspecialchars($doc['med_nombre'] ?? 'Documento ' . ($i + 1), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Videos -->
                <?php if (!empty($videos)): ?>
                    <div class="nd-side-card">
                        <p class="nd-side-card__title">Videos</p>
                        <div class="nd-media-list">
                            <?php foreach ($videos as $i => $video): ?>
                                <?php $videoUrl = rtrim($basePath, '/') . '/' . ltrim($video['med_ruta'], '/'); ?>
                                <a href="<?= htmlspecialchars($videoUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                   target="_blank" rel="noopener noreferrer"
                                   class="nd-media-link"
                                   title="<?= htmlspecialchars($video['med_nombre'] ?? 'Video ' . ($i + 1), ENT_QUOTES, 'UTF-8'); ?>"
                                   aria-label="<?= htmlspecialchars($video['med_nombre'] ?? 'Video ' . ($i + 1), ENT_QUOTES, 'UTF-8'); ?>">
                                    <span class="nd-media-icon">▶</span>
                                    <span class="nd-media-label truncate"
                                          title="<?= htmlspecialchars($video['med_nombre'] ?? 'Video ' . ($i + 1), ENT_QUOTES, 'UTF-8'); ?>">
                                        <?= htmlspecialchars($video['med_nombre'] ?? 'Video ' . ($i + 1), ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </aside>
        </div>
    </section>

</main>

<?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

</body>
</html>
