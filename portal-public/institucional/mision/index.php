<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect();

/* =====================================================
   1. CONSULTA MISIÓN
===================================================== */
$sqlMision = "
SELECT 
    ci.ci_mision_titulo,
    ci.ci_mision_subtitulo,
    ci.ci_mision_texto,
    ci.ci_mision_med_id,

    m.med_id,
    m.med_ruta

FROM contenido_institucional ci

LEFT JOIN multimedia m
    ON ci.ci_mision_med_id = m.med_id
";

$stmtMision = $pdo->prepare($sqlMision);
$stmtMision->execute();
$mision = $stmtMision->fetch();

/* =====================================================
   2. CONSULTA VISIÓN
===================================================== */
$sqlVision = "
SELECT 
    ci.ci_vision_titulo,
    ci.ci_vision_subtitulo,
    ci.ci_vision_texto,
    ci.ci_vision_med_id,

    m.med_id,
    m.med_ruta

FROM contenido_institucional ci

LEFT JOIN multimedia m
    ON ci.ci_vision_med_id = m.med_id
";

$stmtVision = $pdo->prepare($sqlVision);
$stmtVision->execute();
$vision = $stmtVision->fetch();

/* =====================================================
   3. CONSULTA VALORES
===================================================== */
$sqlValores = "
SELECT 
    vi_id,
    vi_icono,
    vi_titulo,
    vi_texto

FROM VALOR_INSTITUCIONAL

WHERE vi_activo = 1

ORDER BY vi_orden ASC
";

$stmtValores = $pdo->prepare($sqlValores);
$stmtValores->execute();
$valores = $stmtValores->fetchAll();

$pageTitle       = 'Misión, Visión y Valores';
$pageDescription = 'Misión, visión y valores institucionales del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque';
$extraCss        = [
    'assets/css/prensa-multimedia-shared.css',
    'assets/css/mision.css?v=' . time()
];

$key_cat  = 'institucional';
$key_sub  = 'organizacion';
$key_page = 'mision';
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
            <h1 class="page-header__title" id="pageTitle">Misi&oacute;n, visi&oacute;n y valores</h1>
        </div>
    </section>

    <!-- Tabs -->
    <div class="mv-tabs">
        <button class="mv-tab active" onclick="mvSwitchTab('mision', this)">
            <?= htmlspecialchars($mision['ci_mision_titulo'], ENT_QUOTES, 'UTF-8'); ?>
        </button>

        <button class="mv-tab" onclick="mvSwitchTab('vision', this)">
            <?= htmlspecialchars($vision['ci_vision_titulo'], ENT_QUOTES, 'UTF-8'); ?>
        </button>
        <button class="mv-tab" onclick="mvSwitchTab('valores', this)">Valores</button>
    </div>

    <!-- MISIÓN -->
    <div class="mv-panel active" id="panel-mision">
        <div class="mv-content-grid">

            <div class="mv-text-card">
                <div class="mv-text-card__body">

                    <?php if (empty($mision['ci_mision_texto'])): ?>
                        <p>Contenido de la misión no disponible.</p>
                    <?php else: ?>

                        <?php
                        $parrafos = preg_split('/\r\n|\r|\n/', $mision['ci_mision_texto']);
                        ?>

                        <?php foreach ($parrafos as $parrafo): ?>
                            <?php if (trim($parrafo) !== ''): ?>
                                <p><?= htmlspecialchars($parrafo, ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>
            </div>

            <?php if (!empty($mision['med_ruta'])): ?>
            <div class="mv-img-card">

                <img 
                    src="<?= $basePath . $mision['med_ruta']; ?>"
                    onerror="this.parentElement.style.display='none'"
                >

                <p class="mv-img-card__caption">
                    <i class="fa-solid fa-circle-info"></i>
                    Nuestra misión institucional
                </p>

            </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- VISIÓN -->
    <div class="mv-panel" id="panel-vision">
        <div class="mv-content-grid">

            <div class="mv-text-card">
                <div class="mv-text-card__body">

                    <?php if (empty($vision['ci_vision_texto'])): ?>
                        <p>Contenido de la visión no disponible.</p>
                    <?php else: ?>

                        <?php
                        $parrafos = preg_split('/\r\n|\r|\n/', $vision['ci_vision_texto']);
                        ?>

                        <?php foreach ($parrafos as $parrafo): ?>
                            <?php if (trim($parrafo) !== ''): ?>
                                <p><?= htmlspecialchars($parrafo, ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>
            </div>

            <?php if (!empty($vision['med_ruta'])): ?>
            <div class="mv-img-card">

                <img 
                    src="<?= $basePath . $vision['med_ruta']; ?>"
                    onerror="this.parentElement.style.display='none'"
                >

                <p class="mv-img-card__caption">
                    <i class="fa-solid fa-circle-info"></i>
                    Nuestra visión institucional
                </p>

            </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- VALORES -->
    <div class="mv-panel" id="panel-valores">

        <div class="mv-text-card mb-8">
            <p class="mv-text-card__body">
                Los valores institucionales son los principios fundamentales que guían la conducta del colegio.
            </p>
        </div>

        <div class="mv-valores-grid">

            <?php if (empty($valores)): ?>

                <p>No hay valores registrados.</p>

            <?php else: ?>

                <?php foreach ($valores as $valor): ?>

                    <article class="mv-valor-card">

                        <div class="mv-valor-card__icon">

                           <img 
                                src="<?= BASE_URL . $valor['vi_icono']; ?>" 
                                alt="<?= htmlspecialchars($valor['vi_titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-12 h-12 object-contain"
                            >
                        </div>

                        <h3 class="mv-valor-card__title">
                            <?= htmlspecialchars($valor['vi_titulo'], ENT_QUOTES, 'UTF-8'); ?>
                        </h3>

                        <p class="mv-valor-card__text">
                            <?= htmlspecialchars($valor['vi_texto'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

<script>
function mvSwitchTab(tabId, btnEl) {

    document.querySelectorAll('.mv-tab').forEach(b => {
        b.classList.remove('active');
    });

    document.querySelectorAll('.mv-panel').forEach(p => {
        p.classList.remove('active');
    });

    btnEl.classList.add('active');

    document.getElementById('panel-' + tabId)
        .classList.add('active');
}
</script>

</body>
</html>
