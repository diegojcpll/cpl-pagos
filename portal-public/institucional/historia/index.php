<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect(); 

$pageTitle       = 'Historia';
$pageDescription = 'Historia del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque';
$extraCss        = [
    'assets/css/prensa-multimedia-shared.css',
    'assets/css/historia.css?v=' . time()
];

$key_cat  = 'institucional';
$key_sub  = 'organizacion';
$key_page = 'historia';

/* =====================================================
   FUNCIÓN PARA ARMAR URL DE IMAGEN
===================================================== */
function historia_img_url($basePath, $ruta)
{
    $ruta = trim((string)$ruta);

    if ($ruta === '') {
        return '';
    }

    // Si ya viene como URL completa
    if (preg_match('/^https?:\/\//i', $ruta)) {
        return $ruta;
    }

    // Normalizar separadores
    $ruta = str_replace('\\', '/', $ruta);

    // Si ya viene con carpeta uploads, assets o portal-public
    if (
        strpos($ruta, 'uploads/') === 0 ||
        strpos($ruta, 'assets/') === 0 ||
        strpos($ruta, 'portal-public/') === 0
    ) {
        return rtrim($basePath, '/') . '/' . ltrim($ruta, '/');
    }

    // Si solo viene el nombre del archivo, se asume uploads/multimedia/
    if (defined('UPLOAD_URL')) {
        return rtrim(UPLOAD_URL, '/') . '/' . ltrim($ruta, '/');
    }

    return rtrim($basePath, '/') . '/uploads/multimedia/' . ltrim($ruta, '/');
}

/* =====================================================
   OBTENER ÚLTIMA PUBLICACIÓN DE HISTORIA
===================================================== */
$sql = "
SELECT 
    p.pub_id,
    p.pub_titulo,
    p.pub_extracto,
    p.pub_contenido,
    p.pub_estado,
    p.pub_publico,
    p.pub_fecha_pub,

    (
        SELECT m2.med_ruta
        FROM publicacion_multimedia pm2
        INNER JOIN multimedia m2 
            ON m2.med_id = pm2.pm_med_id
        WHERE pm2.pm_pub_id = p.pub_id
        ORDER BY m2.med_id DESC
        LIMIT 1
    ) AS imagen,

    p.pub_id,
    p.pub_titulo,
    p.pub_extracto,
    p.pub_contenido,
    p.pub_estado,
    p.pub_publico,
    p.pub_fecha_pub,

    (
        SELECT m2.med_ruta
        FROM publicacion_multimedia pm2
        INNER JOIN multimedia m2 
            ON m2.med_id = pm2.pm_med_id
        WHERE pm2.pm_pub_id = p.pub_id
        ORDER BY m2.med_id DESC
        LIMIT 1
    ) AS imagen

FROM publicacion p
INNER JOIN tipo_contenido tc 
    ON tc.tc_id = p.pub_tc_id

WHERE 
    (
        tc.tc_slug = '/historia'
        OR LOWER(tc.tc_nombre) = 'historia'
    )
    AND p.pub_estado = 'publicado'
    AND p.pub_publico = 1

ORDER BY 
    p.pub_fecha_pub DESC,
    p.pub_id DESC

LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
// $row = $stmt->fetch(PDO::FETCH_ASSOC);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

/* =====================================================
   PREPARAR DATOS PARA MOSTRAR
   PREPARAR DATOS PARA MOSTRAR
===================================================== */
$tituloHistoria    = 'Historia';
$extractoHistoria  = '';
$contenidoHistoria = ['Contenido pendiente en la base de datos.'];
$imagenHistoria    = '';

if ($row) {
    $tituloHistoria   = trim($row['pub_titulo'] ?? 'Historia');
    $extractoHistoria = trim($row['pub_extracto'] ?? '');
    $contenido        = trim((string)($row['pub_contenido'] ?? ''));

    if ($contenido !== '') {
        $parrafos = preg_split('/\R{2,}|\n+/', $contenido);
        $parrafos = array_map('trim', $parrafos);

        $parrafos = array_filter($parrafos, function ($parrafo) {
            return $parrafo !== '';
        });

        $contenidoHistoria = array_values($parrafos);
    }

    $imagenHistoria = trim($row['imagen'] ?? '');
        $parrafos = array_filter($parrafos, function ($parrafo) {
            return $parrafo !== '';
        });

        $contenidoHistoria = array_values($parrafos);
    }

    $imagenHistoria = trim($row['imagen'] ?? '');
// }

$secciones = [
    'historia' => [
        'label'     => 'Historia',
        'titulo'    => $tituloHistoria,
        'extracto'  => $extractoHistoria,

        // Se conserva imagen actual si todavía no hay una imagen subida desde el administrador.
        'img'       => $imagenHistoria !== '' 
            ? $imagenHistoria 
            : 'assets/img/public/historia/historia.jpeg',

        'caption'   => 'Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque',
        'contenido' => $contenidoHistoria
    ]
];

?>
<!DOCTYPE html>
<html lang="es">
<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>
<style>
    #pageHeader {
        padding-top: 0;
        padding-bottom: 24px;
    }
</style>
<body>
<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12" id="mainContent">

    <!-- BREADCRUMBS -->

    <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

    <section class="page-header" id="pageHeader">
        <div class="page-header__top">
            <h1 class="page-header__title" id="pageTitle">Historia</h1>
        </div>
    </section>

    <!-- TABS: Pestañas -->
    <div class="mv-tabs">
        <button class="mv-tab active" onclick="mvSwitchTab('historia', this)">Historia</button>
        <!-- <button class="mv-tab" onclick="mvSwitchTab('resena', this)">Reseña</button> -->
    </div>

    <!-- CONTENIDO -->
    <?php foreach ($secciones as $id => $sec): ?>
    <div class="mv-panel <?= $id === 'historia' ? 'active' : '' ?>" id="panel-<?= $id ?>">
        
        <!-- Tarjeta que envuelve la imagen y el texto juntos -->
        <div class="mv-card-container">
            
            <!-- 1. La imagen flotando a la derecha -->
            <?php if (!empty($sec['img'])): ?>
                <div class="mv-img-side">
                    <img 
                        src="<?= htmlspecialchars(historia_img_url($basePath, $sec['img']), ENT_QUOTES, 'UTF-8') ?>" 
                        alt="<?= htmlspecialchars($sec['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                        onerror="this.parentElement.style.display='none'"
                    >
                    <div class="mv-img-footer">
                        <i class="fa-solid fa-circle-info"></i> <?= htmlspecialchars($sec['caption'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
                <?php endif; ?>

                
                <!-- <?php if (!empty($sec['extracto'])): ?>
                    <div class="mv-paragraph" style="font-weight: bold;">
                        <?= $sec['extracto']; ?>
                    </div>
                <?php endif; ?> -->

                <?php foreach ($sec['contenido'] as $parrafo): ?>
                    <?php if (trim($parrafo) !== ''): ?>
                        <div class="mv-paragraph"><?= $parrafo; ?></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            
            <!-- Limpiador para que el borde blanco abarque todo -->
            <div style="clear: both;"></div>

            </div>

        </div>
    <?php endforeach; ?>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

<script>
function mvSwitchTab(tabId, btnEl) {
    document.querySelectorAll('.mv-tab').forEach(function(b) {
        b.classList.remove('active');
    });

    document.querySelectorAll('.mv-panel').forEach(function(p) {
        p.classList.remove('active');
    });

    btnEl.classList.add('active');

    const panel = document.getElementById('panel-' + tabId);

    if (panel) {
        panel.classList.add('active');
    }

    const panel = document.getElementById('panel-' + tabId);

    if (panel) {
        panel.classList.add('active');
    }
}
</script>

</body>
</html>
