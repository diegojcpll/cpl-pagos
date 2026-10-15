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

$tipoDetalle = 'notas';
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

$key_sub = 'home';
$key_page = 'reconocimientos';
$tipoBadgeLabel = 'Reconocimiento';
$backUrl = '/portal-public/home/index.php#reconocimientos';
$backLabel = 'Volver a inicio';
$fallbackDescription = 'Detalle del reconocimiento.';
$tcReconocimiento = 7;
$esConvenio = ($_POST['tipo'] ?? '') === 'convenio';

// El detalle de un convenio reutiliza esta página: cambia el tipo de contenido (5), los rótulos y el
// enlace de regreso. La imagen que se muestra es la marcada como portada en Publicaciones.
if ($esConvenio) {
    $key_page = 'convenios';
    $tipoBadgeLabel = 'Convenio';
    $backUrl = '/portal-public/comunidad_formacion/OportunidadesBeneficios/conveniosInstitucionales.php';
    $backLabel = 'Volver a convenios';
    $fallbackDescription = 'Detalle del convenio.';
    $tcReconocimiento = 5;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    http_response_code(404);
    exit($esConvenio ? 'Convenio no encontrado.' : 'Reconocimiento no encontrado.');
}

// pm_portada la crea la migración de portada; si aún no existe se usa la primera imagen, como antes.
$conPortada = false;
try {
    $conPortada = (bool) $pdo->query("SHOW COLUMNS FROM publicacion_multimedia LIKE 'pm_portada'")->fetch();
} catch (Throwable $e) {
    $conPortada = false;
}
// Convenios: la imagen es solo la marcada como portada (sin portada, el logo del CPL). Reconocimientos
// conservan su regla: foto del colegiado o, si no hay, la primera imagen.
$filtroPortada = ($esConvenio && $conPortada) ? ' AND pm.pm_portada = 1' : '';
// Reconocimientos: la marcada con la estrella va primero (sin portada elegida, sigue la primera imagen).
$ordenPortada = (!$esConvenio && $conPortada) ? 'pm.pm_portada DESC, ' : '';

$sql = "
    SELECT
        p.pub_id,
        p.pub_titulo,
        p.pub_extracto,
        p.pub_fecha_pub,
        p.pub_created_at,
        p.pub_contenido,
        (SELECT pcv_inst.pcv_valor
         FROM publicacion_campo_valor pcv_inst
         INNER JOIN tipo_campo tc_inst ON tc_inst.tcam_id = pcv_inst.pcv_tcam_id
         WHERE pcv_inst.pcv_pub_id = p.pub_id
           AND LOWER(TRIM(tc_inst.tcam_nombre)) = 'institucion'
         LIMIT 1) AS institucion,
        (SELECT pcv_firma.pcv_valor
         FROM publicacion_campo_valor pcv_firma
         INNER JOIN tipo_campo tc_firma ON tc_firma.tcam_id = pcv_firma.pcv_tcam_id
         WHERE pcv_firma.pcv_pub_id = p.pub_id
           AND LOWER(TRIM(tc_firma.tcam_nombre)) = 'fecha de firma'
         LIMIT 1) AS fecha_firma,
        (SELECT pcv_nombre.pcv_valor
         FROM publicacion_campo_valor pcv_nombre
         INNER JOIN tipo_campo tc_nombre ON tc_nombre.tcam_id = pcv_nombre.pcv_tcam_id
         WHERE pcv_nombre.pcv_pub_id = p.pub_id
           AND tc_nombre.tcam_nombre = 'Nombre completo'
         LIMIT 1) AS colegiado_nombre,
        (SELECT pcv_distincion.pcv_valor
         FROM publicacion_campo_valor pcv_distincion
         INNER JOIN tipo_campo tc_distincion ON tc_distincion.tcam_id = pcv_distincion.pcv_tcam_id
         WHERE pcv_distincion.pcv_pub_id = p.pub_id
           AND tc_distincion.tcam_nombre = 'Tipo de distincion'
         LIMIT 1) AS tipo_distincion,
        (SELECT pcv_resena.pcv_valor
         FROM publicacion_campo_valor pcv_resena
         INNER JOIN tipo_campo tc_resena ON tc_resena.tcam_id = pcv_resena.pcv_tcam_id
         WHERE pcv_resena.pcv_pub_id = p.pub_id
           AND tc_resena.tcam_nombre = 'Descripcion / Resena'
         LIMIT 1) AS resena,
        (SELECT pcv_foto.pcv_valor
         FROM publicacion_campo_valor pcv_foto
         INNER JOIN tipo_campo tc_foto ON tc_foto.tcam_id = pcv_foto.pcv_tcam_id
         WHERE pcv_foto.pcv_pub_id = p.pub_id
           AND tc_foto.tcam_nombre = 'Foto del colegiado'
         LIMIT 1) AS ruta_foto,
        GROUP_CONCAT(DISTINCT e.eti_nombre ORDER BY e.eti_nombre SEPARATOR '||') AS etiquetas,
        (SELECT m.med_ruta
         FROM multimedia m
         INNER JOIN publicacion_multimedia pm ON pm.pm_med_id = m.med_id
         WHERE pm.pm_pub_id = p.pub_id AND m.med_tipo = 'img'{$filtroPortada}
         ORDER BY {$ordenPortada}m.med_id ASC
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
    'tcId' => $tcReconocimiento,
]);
$nota = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$nota) {
    http_response_code(404);
    exit('Reconocimiento no encontrado.');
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

function normalizarRutaDetalle(string $basePath, ?string $ruta): string
{
    $ruta = trim((string) $ruta);

    if ($ruta === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $ruta)) {
        return $ruta;
    }

    $ruta = str_replace('\\', '/', $ruta);
    $ruta = str_replace('/portal_cpl_1', '', $ruta);

    // Las subidas desde el intranet pueden quedar guardadas con el prefijo del sitio
    // (p. ej. /CPL_PRUEBA/uploads/...): en ese caso no se vuelve a anteponer.
    $base = rtrim($basePath, '/');
    if ($base !== '' && ($ruta === $base || str_starts_with($ruta, $base . '/'))) {
        return $ruta;
    }

    return $base . '/' . ltrim($ruta, '/');
}

function formatearDistincion(?string $tipo): string
{
    $tipo = trim((string) $tipo);

    $labels = [
        'merito' => 'Mérito profesional',
        'trayectoria' => 'Trayectoria',
        'honorifica' => 'Honorifica',
        'huesped ilustre' => 'Huésped ilustre',
    ];

    return $labels[$tipo] ?? $tipo;
}

function esImagenReconocimiento(array $media): bool
{
    $tipo = strtolower(trim((string)($media['med_tipo'] ?? '')));
    if ($tipo === 'img') {
        return true;
    }

    $mime = strtolower(trim((string)($media['med_mime'] ?? '')));
    if (str_starts_with($mime, 'image/')) {
        return true;
    }

    $ruta = strtolower(parse_url((string)($media['med_ruta'] ?? ''), PHP_URL_PATH) ?: '');
    $nombre = strtolower((string)($media['med_nombre'] ?? ''));
    $ext = pathinfo($ruta !== '' ? $ruta : $nombre, PATHINFO_EXTENSION);

    return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
}

function extensionMultimediaReconocimiento(array $media): string
{
    $ruta = parse_url((string)($media['med_ruta'] ?? ''), PHP_URL_PATH) ?: '';
    $nombre = (string)($media['med_nombre'] ?? '');

    return strtolower(pathinfo($ruta !== '' ? $ruta : $nombre, PATHINFO_EXTENSION));
}

function tipoPreviewReconocimiento(array $media): string
{
    if (esImagenReconocimiento($media)) {
        return 'image';
    }

    $tipo = strtolower(trim((string)($media['med_tipo'] ?? '')));
    $mime = strtolower(trim((string)($media['med_mime'] ?? '')));
    $ext = extensionMultimediaReconocimiento($media);

    if ($tipo === 'doc' || $mime === 'application/pdf' || $ext === 'pdf') {
        return 'pdf';
    }

    if ($tipo === 'vid' || str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'webm', 'mov'], true)) {
        return 'video';
    }

    return 'file';
}

/**
 * Clave de un archivo subido: su nombre original, sin la marca de fecha y hora que le pone el sistema
 * (20261013_221530_Logo.png -> logo.png). Sirve para reconocer la MISMA imagen subida dos veces.
 */
function claveArchivoSubido(string $ruta): string
{
    $nombre = strtolower(basename(str_replace('\\', '/', $ruta)));

    return preg_replace('/^\d{8}_\d{6}_/', '', $nombre) ?? $nombre;
}

function etiquetaPreviewReconocimiento(string $tipo): string
{
    return match ($tipo) {
        'image' => 'Imagen',
        'pdf' => 'PDF',
        'video' => 'Video',
        default => 'Archivo',
    };
}

$multimediaStmt = $pdo->prepare("
    SELECT DISTINCT m.med_id, m.med_nombre, m.med_tipo, m.med_mime, m.med_ruta
    FROM publicacion_multimedia pm
    INNER JOIN multimedia m ON m.med_id = pm.pm_med_id
    WHERE pm.pm_pub_id = :pubId
    ORDER BY m.med_tipo, m.med_id
");
$multimediaStmt->execute(['pubId' => (int) $nota['pub_id']]);
$multimedia = $multimediaStmt->fetchAll(PDO::FETCH_ASSOC);
$imagenes = [];
$documentos = [];
$videos = [];

foreach ($multimedia as $media) {
    if (esImagenReconocimiento($media)) {
        $imagenes[] = $media;
    } elseif (($media['med_tipo'] ?? '') === 'doc') {
        $documentos[] = $media;
    } elseif (($media['med_tipo'] ?? '') === 'vid') {
        $videos[] = $media;
    }
}

$colegiadoNombre = trim((string) ($nota['colegiado_nombre'] ?? ''));
$institucion = trim((string) ($nota['institucion'] ?? ''));
$fechaFirma = trim((string) ($nota['fecha_firma'] ?? ''));
$contenidoHtml = $esConvenio
    ? html_entity_decode((string) ($nota['pub_contenido'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')
    : '';

// Documentos descargables: todo adjunto que no sea imagen ni video (PDF, Word, Excel...).
$documentosDescarga = [];
foreach ($multimedia as $media) {
    if (esImagenReconocimiento($media) || ($media['med_tipo'] ?? '') === 'vid') {
        continue;
    }

    $urlDoc = normalizarRutaDetalle($basePath, $media['med_ruta'] ?? '');
    if ($urlDoc === '') {
        continue;
    }

    $extDoc = strtoupper(extensionMultimediaReconocimiento($media));
    $documentosDescarga[] = [
        'url' => $urlDoc,
        'name' => trim((string) ($media['med_nombre'] ?? '')) !== '' ? trim((string) $media['med_nombre']) : basename($urlDoc),
        'ext' => $extDoc !== '' ? $extDoc : 'ARCHIVO',
    ];
}
$tipoDistincion = formatearDistincion($nota['tipo_distincion'] ?? '');
$resena = trim((string) ($nota['resena'] ?? ''));
$fotoReconocimiento = normalizarRutaDetalle($basePath, $nota['ruta_foto'] ?? '');

$pageTitle       = $nota['pub_titulo'] ?: ($esConvenio ? 'Convenio' : ($colegiadoNombre !== '' ? 'Reconocimiento a ' . $colegiadoNombre : 'Reconocimiento'));
$pageDescription = $resena !== ''
    ? $resena
    : (!empty($nota['pub_extracto']) ? $nota['pub_extracto'] : $fallbackDescription);
$extraCss        = ['assets/css/prensa-multimedia-shared.css', 'assets/css/notas-de-prensa.css'];
$heroImage       = $fotoReconocimiento !== ''
    ? $fotoReconocimiento
    : normalizarRutaDetalle($basePath, $nota['thumbnail_ruta'] ?? '');

$portadaPorDefecto = false;
if ($esConvenio && $heroImage === '') {
    $heroImage = rtrim($basePath, '/') . '/assets/img/logo-cpl.png';
    $portadaPorDefecto = true;
}

$imagenesAdjuntas = $imagenes;
$imagenes = [];
$rutasGaleria = [];

if ($heroImage !== '') {
    $imagenes[] = [
        'med_ruta' => $heroImage,
        'med_nombre' => $colegiadoNombre !== '' ? $colegiadoNombre : $pageTitle,
    ];
    $rutasGaleria[] = normalizarRutaDetalle($basePath, $heroImage);
}

foreach ($imagenesAdjuntas as $img) {
    $imgUrl = normalizarRutaDetalle($basePath, $img['med_ruta'] ?? '');
    if ($imgUrl === '' || in_array($imgUrl, $rutasGaleria, true)) {
        continue;
    }

    $imagenes[] = $img;
    $rutasGaleria[] = $imgUrl;
}

$archivosPreview = [];
$rutasPreview = [];
$heroImageNormalizada = $heroImage !== '' ? normalizarRutaDetalle($basePath, $heroImage) : '';
// Con el logo por defecto (convenio sin portada) no se compara por nombre: un adjunto llamado igual no es "la misma foto".
$heroClave = ($heroImageNormalizada !== '' && !$portadaPorDefecto) ? claveArchivoSubido($heroImageNormalizada) : '';
foreach ($multimedia as $media) {
    $mediaUrl = normalizarRutaDetalle($basePath, $media['med_ruta'] ?? '');
    // La imagen principal (en convenios, la portada elegida con la estrellita) se muestra en el panel de
    // Información y no se repite en la galería. Sin portada, el panel usa el logo y la galería queda igual.
    $esPrincipalRepetida = $mediaUrl === $heroImageNormalizada
        || ($heroClave !== '' && claveArchivoSubido($mediaUrl) === $heroClave);
    if ($mediaUrl === '' || $esPrincipalRepetida || in_array($mediaUrl, $rutasPreview, true)) {
        continue;
    }

    $tipoPreview = tipoPreviewReconocimiento($media);
    if (!in_array($tipoPreview, ['image', 'pdf', 'video'], true)) {
        continue;
    }

    $archivosPreview[] = [
        'url' => $mediaUrl,
        'name' => trim((string)($media['med_nombre'] ?? 'Archivo adjunto')),
        'type' => $tipoPreview,
        'label' => etiquetaPreviewReconocimiento($tipoPreview),
    ];
    $rutasPreview[] = $mediaUrl;
}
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
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 16px;
        width: 100%;
    }
    .nd-gallery-item {
        position: relative;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid var(--color-gray-200, #e5e5e5);
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 8px 22px rgba(15, 23, 42, .08);
        cursor: pointer;
        padding: 0;
        text-align: left;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .nd-gallery-item:hover {
        border-color: rgba(184, 2, 1, .32);
        box-shadow: 0 14px 32px rgba(15, 23, 42, .14);
        transform: translateY(-3px);
    }
    .nd-gallery-thumb {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 10;
        overflow: hidden;
        background: #f3f4f6;
    }
    .nd-gallery-thumb img,
    .nd-gallery-thumb canvas {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .nd-gallery-thumb--pdf {
        aspect-ratio: 16 / 10;
        background: #f8fafc;
    }
    .nd-gallery-thumb--pdf canvas,
    .nd-gallery-thumb--pdf img {
        object-fit: cover;
        background: #fff;
    }
    .nd-file-skeleton {
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, #f3f4f6 0%, #e5e7eb 45%, #f3f4f6 90%);
        background-size: 220% 100%;
        animation: ndSkeleton 1.2s ease-in-out infinite;
    }
    @keyframes ndSkeleton {
        0% { background-position: 100% 0; }
        100% { background-position: -100% 0; }
    }
    .nd-file-fallback {
        position: absolute;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 8px;
        background: #f8fafc;
        color: #6b7280;
        font-size: 13px;
        font-weight: 700;
    }
    .nd-file-fallback.is-visible {
        display: flex;
    }
    .nd-file-fallback svg {
        width: 38px;
        height: 38px;
        color: #b91c1c;
    }
    .nd-file-badge {
        position: absolute;
        top: 10px;
        left: 10px;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        height: 26px;
        padding: 0 10px;
        border-radius: 999px;
        background: rgba(17, 24, 39, .86);
        color: #fff;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .nd-play-overlay {
        position: absolute;
        inset: 0;
        z-index: 2;
        display: none;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }
    .nd-gallery-item[data-file-type="video"] .nd-play-overlay {
        display: flex;
    }
    .nd-play-overlay span {
        width: 54px;
        height: 54px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(184, 2, 1, .92);
        color: #fff;
        box-shadow: 0 10px 24px rgba(0, 0, 0, .24);
    }
    .nd-play-overlay svg {
        width: 24px;
        height: 24px;
        margin-left: 2px;
    }
    @media (max-width: 560px) {
        .nd-gallery {
            grid-template-columns: 1fr;
        }
    }

    .nd-file-modal {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 24px;
        background: rgba(15, 23, 42, .72);
    }
    .nd-file-modal.is-open {
        display: flex;
    }
    .nd-file-modal__dialog {
        position: relative;
        width: min(1120px, 96vw);
        max-height: 92vh;
        border-radius: 18px;
        background: #111827;
        box-shadow: 0 24px 70px rgba(0, 0, 0, .38);
        overflow: hidden;
    }
    .nd-file-modal__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        min-height: 54px;
        padding: 12px 16px;
        border-bottom: 1px solid rgba(255, 255, 255, .1);
        color: #fff;
    }
    .nd-file-modal__title {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        line-height: 1.3;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .nd-file-modal__close {
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 999px;
        background: rgba(255, 255, 255, .12);
        color: #fff;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background .15s ease;
    }
    .nd-file-modal__close:hover {
        background: rgba(255, 255, 255, .22);
    }
    .nd-file-modal__body {
        min-height: 220px;
        max-height: calc(92vh - 54px);
        display: flex;
        align-items: center;
        justify-content: center;
        background: #0b1120;
    }
    .nd-modal-image,
    .nd-modal-video {
        width: 100%;
        max-height: calc(92vh - 74px);
        object-fit: contain;
        display: none;
        background: #0b1120;
    }
    .nd-modal-video {
        height: auto;
    }
    .nd-modal-pdf {
        width: 100%;
        height: 75vh;
        border: 0;
        display: none;
        background: #fff;
    }
    .nd-file-modal__fallback {
        display: none;
        padding: 32px;
        color: #e5e7eb;
        text-align: center;
        line-height: 1.5;
    }
    @media (max-width: 640px) {
        .nd-file-modal {
            padding: 10px;
        }
        .nd-file-modal__dialog {
            width: 100%;
            max-height: 96vh;
            border-radius: 14px;
        }
        .nd-file-modal__body {
            max-height: calc(96vh - 54px);
        }
        .nd-modal-pdf {
            height: 75vh;
        }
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

    /* Lista de documentos descargables */
    .nd-doc-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .nd-doc-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 12px;
        border: 1px solid var(--color-gray-200, #e5e5e5);
        border-radius: 12px;
        background: var(--color-gray-50, #fafafa);
    }
    .nd-doc-info {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .nd-doc-ext {
        flex-shrink: 0;
        padding: 3px 8px;
        border-radius: 6px;
        background: #fee2e2;
        color: var(--color-primary, #B80201);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .04em;
    }
    .nd-doc-name {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 14px;
        font-weight: 600;
        color: var(--color-gray-800, #262626);
    }
    .nd-doc-download {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 12px;
        border-radius: 999px;
        background: var(--color-primary, #B80201);
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: opacity var(--transition-fast, 150ms ease);
    }
    .nd-doc-download:hover {
        opacity: .85;
        color: #fff;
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

    /* Imagen principal del panel: se ve COMPLETA (contain) dentro de un cuadro; lo que sobra a los lados se rellena
       con la propia imagen difuminada (fotos) o liso (logos de fondo blanco), igual que las tarjetas del portal.
       El fondo lo decide assets/js/card-principal.js. */
    .nd-profile-media {
        position: relative;
        width: 100%;
        aspect-ratio: 1 / 1;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid var(--color-gray-200, #e5e5e5);
        background: var(--color-gray-100, #f0f0f0);
        margin-bottom: 14px;
    }

    .nd-profile-media::before {
        content: '';
        position: absolute;
        inset: -24px;
        background: var(--media-bg) center / cover no-repeat;
        filter: blur(20px) saturate(1.15);
        opacity: .85;
    }

    .nd-profile-media[data-fondo="solido"] {
        background: var(--media-solid, #ffffff);
    }

    .nd-profile-media[data-fondo="solido"]::before {
        display: none;
    }

    .nd-profile-photo {
        position: relative;
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        object-position: center;
        box-sizing: border-box;
    }

    /* Un logo sobre fondo liso: un poco de margen para que no toque el borde */
    .nd-profile-media[data-fondo="solido"] .nd-profile-photo {
        padding: 10px;
    }
</style>

<body>

<?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

    <?php
    $key_cat = null;
    $key_sub = null;
    $key_page = null;
    include dirname(__DIR__, 2) . '/includes/public/breadcrumbs.php';
    ?>

    <section class="pb-14">

        <!-- Volver -->
        <a href="<?= htmlspecialchars($basePath . $backUrl, ENT_QUOTES, 'UTF-8'); ?>"
           class="nd-back-link">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            <?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8'); ?>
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
                        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>
                    </h1>

                    <div class="nd-info-row" style="margin-bottom: 24px;">
                        <?php if ($colegiadoNombre !== ''): ?>
                            <div class="nd-info-item">
                                <span class="nd-info-label">Colegiado reconocido</span>
                                <span class="nd-info-value"><?= htmlspecialchars($colegiadoNombre, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($tipoDistincion !== ''): ?>
                            <div class="nd-info-item">
                                <span class="nd-info-label">Tipo de distincion</span>
                                <span class="nd-info-value"><?= htmlspecialchars($tipoDistincion, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($esConvenio && $institucion !== ''): ?>
                            <div class="nd-info-item">
                                <span class="nd-info-label">Institución</span>
                                <span class="nd-info-value"><?= htmlspecialchars($institucion, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Extracto -->
                    <?php if (!empty($nota['pub_extracto'])): ?>
                        <p class="nd-extracto">
                            <?= nl2br(htmlspecialchars($nota['pub_extracto'], ENT_QUOTES, 'UTF-8')); ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($resena !== ''): ?>
                        <div class="nd-contenido">
                            <p><?= nl2br(htmlspecialchars($resena, ENT_QUOTES, 'UTF-8')); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($contenidoHtml !== ''): ?>
                        <div class="nd-contenido">
                            <?= $contenidoHtml; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Galería -->
                    <?php if (!empty($archivosPreview)): ?>
                        <h2 class="nd-gallery-title">Galería</h2>
                        <div class="nd-gallery">
                            <?php foreach ($archivosPreview as $archivo): ?>
                                <?php
                                $archivoTipo = $archivo['type'];
                                $archivoUrl = $archivo['url'];
                                $archivoNombre = $archivo['name'] !== '' ? $archivo['name'] : 'Archivo adjunto';
                                $thumbClass = $archivoTipo === 'pdf' ? 'nd-gallery-thumb nd-gallery-thumb--pdf' : 'nd-gallery-thumb';
                                ?>
                                <button
                                    type="button"
                                    class="nd-gallery-item js-nd-file-card"
                                    data-file-type="<?= htmlspecialchars($archivoTipo, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-file-url="<?= htmlspecialchars($archivoUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-file-name="<?= htmlspecialchars($archivoNombre, ENT_QUOTES, 'UTF-8'); ?>"
                                    aria-label="<?= htmlspecialchars('Ver archivo ' . $archivo['label'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <span class="<?= htmlspecialchars($thumbClass, ENT_QUOTES, 'UTF-8'); ?>">
                                        <span class="nd-file-badge"><?= htmlspecialchars($archivo['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if ($archivoTipo === 'image'): ?>
                                            <img
                                                src="<?= htmlspecialchars($archivoUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                                alt="<?= htmlspecialchars($archivoNombre, ENT_QUOTES, 'UTF-8'); ?>"
                                                loading="lazy"
                                                onerror="this.style.display='none';this.closest('.nd-gallery-thumb').querySelector('.nd-file-fallback').classList.add('is-visible');">
                                        <?php else: ?>
                                            <span class="nd-file-skeleton" aria-hidden="true"></span>
                                        <?php endif; ?>
                                        <span class="nd-file-fallback" aria-hidden="true">
                                            <svg fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13H7V3z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5"/>
                                            </svg>
                                            <?= htmlspecialchars($archivo['label'], ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                        <?php if ($archivoTipo === 'video'): ?>
                                            <span class="nd-play-overlay" aria-hidden="true">
                                                <span>
                                                    <svg fill="currentColor" viewBox="0 0 24 24">
                                                        <path d="M8 5v14l11-7z"/>
                                                    </svg>
                                                </span>
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                </div>
            </article>

            <!-- ══ SIDEBAR ══ -->
            <aside class="nd-aside">

                <!-- Información -->
                <div class="nd-side-card">
                    <?php if ($heroImage !== ''): ?>
                        <div class="nd-profile-media" style="--media-bg: url('<?= htmlspecialchars($heroImage, ENT_QUOTES, 'UTF-8'); ?>');">
                            <img
                                src="<?= htmlspecialchars($heroImage, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?= htmlspecialchars($colegiadoNombre !== '' ? $colegiadoNombre : $pageTitle, ENT_QUOTES, 'UTF-8'); ?>"
                                class="nd-profile-photo">
                        </div>
                    <?php endif; ?>
                    <p class="nd-side-card__title">Información</p>
                    <div class="nd-info-row">
                        <?php if ($colegiadoNombre !== ''): ?>
                            <div class="nd-info-item">
                                <span class="nd-info-label">Nombre completo</span>
                                <span class="nd-info-value"><?= htmlspecialchars($colegiadoNombre, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($tipoDistincion !== ''): ?>
                            <div class="nd-info-item">
                                <span class="nd-info-label">Tipo de distincion</span>
                                <span class="nd-info-value"><?= htmlspecialchars($tipoDistincion, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($esConvenio && $institucion !== ''): ?>
                            <div class="nd-info-item">
                                <span class="nd-info-label">Institución</span>
                                <span class="nd-info-value"><?= htmlspecialchars($institucion, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($esConvenio && $fechaFirma !== ''): ?>
                            <div class="nd-info-item">
                                <span class="nd-info-label">Fecha de firma</span>
                                <span class="nd-info-value"><?= htmlspecialchars(formatearFechaDetalle($fechaFirma), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>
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

                <?php if (!empty($documentosDescarga)): ?>
                    <!-- Documentos descargables -->
                    <div class="nd-side-card">
                        <p class="nd-side-card__title">Documentos</p>
                        <ul class="nd-doc-list">
                            <?php foreach ($documentosDescarga as $doc): ?>
                                <li class="nd-doc-item">
                                    <span class="nd-doc-info">
                                        <span class="nd-doc-ext"><?= htmlspecialchars($doc['ext'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span class="nd-doc-name" title="<?= htmlspecialchars($doc['name'], ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($doc['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </span>
                                    <a class="nd-doc-download"
                                       href="<?= htmlspecialchars($doc['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                       download="<?= htmlspecialchars($doc['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                       aria-label="<?= htmlspecialchars('Descargar ' . $doc['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M5 20h14"/>
                                        </svg>
                                        Descargar
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

            </aside>
        </div>
    </section>

</main>

<div class="nd-file-modal" id="ndFileModal" role="dialog" aria-modal="true" aria-labelledby="ndFileModalTitle">
    <div class="nd-file-modal__dialog">
        <div class="nd-file-modal__header">
            <p class="nd-file-modal__title" id="ndFileModalTitle">Archivo adjunto</p>
            <button type="button" class="nd-file-modal__close" id="ndFileModalClose" aria-label="Cerrar visor">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="nd-file-modal__body">
            <img class="nd-modal-image" id="ndModalImage" alt="">
            <video class="nd-modal-video" id="ndModalVideo" controls playsinline preload="metadata"></video>
            <iframe class="nd-modal-pdf" id="ndModalPdf" title="Vista previa de PDF"></iframe>
            <div class="nd-file-modal__fallback" id="ndModalFallback">
                No se pudo cargar la vista previa de este archivo.
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

<script src="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8'); ?>/assets/js/card-principal.js?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/assets/js/card-principal.js') ?>" defer></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pdfjs = window.pdfjsLib || null;
    if (pdfjs) {
        pdfjs.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    const modal = document.getElementById('ndFileModal');
    const modalTitle = document.getElementById('ndFileModalTitle');
    const modalClose = document.getElementById('ndFileModalClose');
    const modalImage = document.getElementById('ndModalImage');
    const modalVideo = document.getElementById('ndModalVideo');
    const modalPdf = document.getElementById('ndModalPdf');
    const modalFallback = document.getElementById('ndModalFallback');

    function hideCardLoading(card) {
        card.querySelector('.nd-file-skeleton')?.remove();
    }

    function showCardFallback(card) {
        hideCardLoading(card);
        card.querySelector('.nd-file-fallback')?.classList.add('is-visible');
    }

    async function renderPdfThumbnail(card) {
        if (!pdfjs) {
            showCardFallback(card);
            return;
        }

        const url = card.dataset.fileUrl;
        const thumb = card.querySelector('.nd-gallery-thumb');
        if (!url || !thumb) return;

        try {
            const pdf = await pdfjs.getDocument({ url: url }).promise;
            const page = await pdf.getPage(1);
            const baseViewport = page.getViewport({ scale: 1 });
            const targetWidth = Math.max(240, thumb.clientWidth * 2);
            const viewport = page.getViewport({ scale: targetWidth / baseViewport.width });
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');
            canvas.width = viewport.width;
            canvas.height = viewport.height;

            await page.render({ canvasContext: context, viewport: viewport }).promise;
            hideCardLoading(card);
            thumb.appendChild(canvas);
        } catch (error) {
            showCardFallback(card);
        }
    }

    function renderVideoThumbnail(card) {
        const url = card.dataset.fileUrl;
        const thumb = card.querySelector('.nd-gallery-thumb');
        if (!url || !thumb) return;

        const video = document.createElement('video');
        video.muted = true;
        video.preload = 'metadata';
        video.playsInline = true;
        video.src = url;

        const fail = function () {
            video.removeAttribute('src');
            video.load();
            showCardFallback(card);
        };

        video.addEventListener('loadedmetadata', function () {
            const duration = Number.isFinite(video.duration) ? video.duration : 0;
            const captureAt = duration > 2 ? 2 : (duration > 1 ? 1 : 0.1);
            try {
                video.currentTime = captureAt;
            } catch (error) {
                fail();
            }
        }, { once: true });

        video.addEventListener('seeked', function () {
            try {
                const canvas = document.createElement('canvas');
                canvas.width = video.videoWidth || 640;
                canvas.height = video.videoHeight || 360;
                const context = canvas.getContext('2d');
                context.drawImage(video, 0, 0, canvas.width, canvas.height);

                const image = document.createElement('img');
                image.src = canvas.toDataURL('image/jpeg', 0.82);
                image.alt = card.dataset.fileName || 'Video';
                image.loading = 'lazy';
                hideCardLoading(card);
                thumb.appendChild(image);
            } catch (error) {
                fail();
                return;
            }

            video.removeAttribute('src');
            video.load();
        }, { once: true });

        video.addEventListener('error', fail, { once: true });
    }

    document.querySelectorAll('.js-nd-file-card').forEach(function (card) {
        const type = card.dataset.fileType;
        if (type === 'pdf') renderPdfThumbnail(card);
        if (type === 'video') renderVideoThumbnail(card);
    });

    function resetModal() {
        modalImage.style.display = 'none';
        modalVideo.style.display = 'none';
        modalPdf.style.display = 'none';
        modalFallback.style.display = 'none';

        modalImage.removeAttribute('src');
        modalImage.removeAttribute('alt');

        modalVideo.pause();
        try { modalVideo.currentTime = 0; } catch (error) {}
        modalVideo.removeAttribute('src');
        modalVideo.load();

        modalPdf.removeAttribute('src');
    }

    function modalTitleByType(type) {
        if (type === 'image') return 'Imagen adjunta';
        if (type === 'video') return 'Video adjunto';
        if (type === 'pdf') return 'Documento adjunto';
        return 'Archivo adjunto';
    }

    function openFileModal(type, url, name) {
        resetModal();
        modalTitle.textContent = modalTitleByType(type);
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';

        if (type === 'image') {
            modalImage.src = url;
            modalImage.alt = name || 'Imagen adjunta';
            modalImage.style.display = 'block';
            modalImage.onerror = function () {
                modalImage.style.display = 'none';
                modalFallback.style.display = 'block';
            };
            return;
        }

        if (type === 'video') {
            modalVideo.src = url;
            modalVideo.style.display = 'block';
            modalVideo.onerror = function () {
                modalVideo.style.display = 'none';
                modalFallback.style.display = 'block';
            };
            return;
        }

        if (type === 'pdf') {
            modalPdf.src = url;
            modalPdf.style.display = 'block';
            return;
        }

        modalFallback.style.display = 'block';
    }

    function closeFileModal() {
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
        resetModal();
    }

    document.querySelectorAll('.js-nd-file-card').forEach(function (card) {
        card.addEventListener('click', function () {
            openFileModal(card.dataset.fileType, card.dataset.fileUrl, card.dataset.fileName);
        });
    });

    modalClose.addEventListener('click', closeFileModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeFileModal();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeFileModal();
        }
    });
});
</script>

</body>
</html>
