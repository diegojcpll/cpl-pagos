<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect();

$pageTitle       = 'Consejo Directivo';
$pageDescription = 'Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque';
$extraCss        = [
    'assets/css/prensa-multimedia-shared.css',
    'assets/css/directiva.css?v=' . time()
];

$key_cat  = 'institucional';
$key_sub  = 'organizacion';
$key_page = 'directiva';

/* ===== OBTENER PERIODOS ===== */
$stmt_periodos = $pdo->query("
    SELECT DISTINCT pe.perio_nombre 
    FROM junta_directiva_miembro jdm
    INNER JOIN publicacion p ON p.pub_id = jdm.jdm_pub_id
    INNER JOIN PERIODO pe ON pe.perio_id = p.perio_id
    WHERE p.pub_estado = 'publicado'
    ORDER BY pe.perio_nombre DESC
");
$periodos = $stmt_periodos->fetchAll(PDO::FETCH_COLUMN);

/* ===== PERIODO SELECCIONADO ===== */
$periodo_sel = $_GET['periodo'] ?? ($periodos[0] ?? null);

/* ===== CONSULTA BASE ===== */
$sql = "
    SELECT 
        jdm.jdm_id,
        jdm.jdm_foto_ruta,
        jdm.jdm_nombre,
        jdm.jdm_cargo,
        p.pub_tc_id,
        pe.perio_nombre
    FROM junta_directiva_miembro jdm
    INNER JOIN publicacion p ON p.pub_id = jdm.jdm_pub_id
    INNER JOIN PERIODO pe ON pe.perio_id = p.perio_id
    WHERE p.pub_estado = 'publicado'
";

/* ===== FILTRO DINÁMICO DEL SELECT ===== */
$params = [];

if ($periodo_sel !== 'todos') {
    $sql .= " AND pe.perio_nombre = ?";
    $params[] = $periodo_sel;
}

$sql .= " ORDER BY pe.perio_nombre DESC, jdm.jdm_id ASC";

/* ===== EJECUTAR ===== */
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$miembros = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>

<body>
<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

    <!-- BREADCRUMBS -->
    <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

    <section class="page-header" id="pageHeader">
        <div class="page-header__top">
            <h1 class="page-header__title" id="pageTitle">Consejo Directivo</h1>
        <div class="page-header__filters" id="pageFilters">
        <?php
        $name             = 'periodo';
        $id               = 'periodoFilter';
        $label            = 'Período:';
        $selectedValue    = $periodo_sel;
        $showPlaceholder  = false;
        $wrapperClass     = 'dv-period-filter';
        $borderColor      = '#D1D5DB';
        $focusBorderColor = '#C90000';
        $iconFocusColor   = '#C90000';
        $onChangeJs       = "window.location.href='?periodo=' + encodeURIComponent(this.value)";
        $options = [];
        foreach ($periodos as $p) {
            $options[] = [
                'value' => (string) $p,
                'label' => (string) $p,
            ];
        }
        include dirname(__DIR__, 3) . '/includes/public/components/select-principal2.php';
        ?>
            </div>
        </div>
    </section>

    <!-- GRID -->
    <div class="dv-grid">

        <?php if (!empty($miembros)): ?>

            <?php foreach ($miembros as $miembro): ?>
                <?php
                    $profileClassPrefix = 'dv-card';

                   $profilePhoto = '';
                    if (!empty($miembro['jdm_foto_ruta'])) {
                        $profilePhoto = str_replace('/portal_cpl_1', '', $miembro['jdm_foto_ruta']);
                    }

                    $profileName    = $miembro['jdm_nombre'] ?? '';
                    $profileRole    = $miembro['jdm_cargo']  ?? '';
                    $profilePeriods = [$miembro['perio_nombre'] ?? ''];
                    $profilePeriodIcon = 'fa-solid fa-award';

                    include dirname(__DIR__, 3) . '/includes/public/components/perfil-institucional-card.php';
                ?>
            <?php endforeach; ?>

        <?php else: ?>

            <p style="grid-column: 1 / -1; text-align:center; color:#666;">
                No hay miembros registrados para el periodo seleccionado.
            </p>

        <?php endif; ?>

    </div>
</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

</body>
</html>
