<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect();

$pageTitle       = 'Galería de Decanos';
$pageDescription = 'Galería de Decanos del Colegio de Periodistas del Perú - Consejo Lambayeque';
$extraCss        = [
    'assets/css/prensa-multimedia-shared.css',
    'assets/css/decanos.css?v=' . time()
];

$key_cat  = 'institucional';
$key_sub  = 'organizacion';
$key_page = 'decanos';

/* =========================
   CONSULTA PRINCIPAL
========================= */
$sql = "
    SELECT 
        gd.gd_foto_ruta,
        gd.gd_nombre,
        gdp.gdp_periodo
    FROM galeria_decano gd
    INNER JOIN galeria_decano_periodo gdp ON gdp.gdp_gd_id = gd.gd_id
    INNER JOIN publicacion p ON p.pub_id = gd.gd_pub_id
    WHERE p.pub_estado = 'publicado'
    ORDER BY gdp.gdp_periodo ASC, gd.gd_nombre ASC
";

$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   AGRUPAR POR DECANO
========================= */
$decanosAgrupados = [];

foreach ($rows as $row) {
    $key = $row['gd_nombre']; // agrupamos por nombre

    if (!isset($decanosAgrupados[$key])) {
        $decanosAgrupados[$key] = [
            'nombre'   => trim($row['gd_nombre'] ?? ''),
            'foto'     => trim((string)($row['gd_foto_ruta'] ?? '')),
            'periodos' => []
        ];
    }

    if (
        !empty($row['gdp_periodo']) &&
        !in_array($row['gdp_periodo'], $decanosAgrupados[$key]['periodos'], true)
    ) {
        $decanosAgrupados[$key]['periodos'][] = $row['gdp_periodo'];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>

<body>
<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

    <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

    <section class="page-header" id="pageHeader">
        <div class="page-header__top">
            <h1 class="page-header__title" id="pageTitle">Galería de Decanos</h1>
        </div>
    </section>

    <div class="dc-grid">
        <?php if (!empty($decanosAgrupados)): ?>
            <?php foreach ($decanosAgrupados as $decano): ?>
                <?php
                    $ruta = trim((string)($decano['foto'] ?? ''));

                    // Quitar /portal_cpl_1 duplicado igual que en directiva
                    if (!empty($ruta)) {
                        $ruta = str_replace('/portal_cpl_1', '', $ruta);
                    }

                    // Fallback si no hay foto
                    if (empty($ruta)) {
                        $ruta = rtrim($basePath, '/') . '/assets/img/logo-cpl.png';
                    }

                    $profileClassPrefix = 'dc-card';
                    $profilePhoto       = $ruta;
                    $profileName        = $decano['nombre'] ?? '';
                    $profileRole        = 'Decano';
                    $profilePeriods     = $decano['periodos'] ?? [];
                    $profilePeriodIcon  = 'fa-solid fa-medal';

                    include dirname(__DIR__, 3) . '/includes/public/components/perfil-institucional-card.php';
                ?>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="grid-column: 1 / -1; text-align:center; color:#666;">
                No hay decanos registrados.
            </p>
        <?php endif; ?>
    </div>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>
</body>
</html>
