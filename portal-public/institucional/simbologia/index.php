<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';

$pdo = DB::connect(); 


$pageTitle = 'Simbología';
$pageDescription = 'Simbología institucional del Colegio de Periodistas del Perú - Consejo Lambayeque';

$extraCss = ['assets/css/simbologia.css?v=' . time()];

$key_cat  = 'institucional';
$key_sub  = 'simbologia';
$key_page = 'logos';

/*
|--------------------------------------------------------------------------
| SIMBOLOGÍA INSTITUCIONAL
|--------------------------------------------------------------------------
| En tu BD la simbología está en la tabla SIMBOLOGIA.
| Los elementos gráficos tienen imagen en sim_ruta_imagen.
*/

$sqlSimbologia = "
    SELECT
        sim_id,
        sim_nombre,
        sim_descripcion,
        sim_abreviatura,
        sim_ruta_imagen
    FROM SIMBOLOGIA
    WHERE sim_estado = 1
      AND sim_ruta_imagen IS NOT NULL
      AND sim_ruta_imagen <> ''
    ORDER BY sim_id ASC
";

$stmt = $pdo->prepare($sqlSimbologia);
$stmt->execute();

$simbologias = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| COLORES INSTITUCIONALES
|--------------------------------------------------------------------------
| Los colores institucionales están en la misma tabla SIMBOLOGIA.
| Se diferencian porque tienen valor hexadecimal en sim_valor_hex.
*/

$sqlColores = "
    SELECT
        sim_id,
        sim_nombre,
        sim_descripcion,
        sim_abreviatura,
        sim_valor_hex
    FROM SIMBOLOGIA
    WHERE sim_estado = 1
      AND sim_valor_hex IS NOT NULL
      AND sim_valor_hex <> ''
    ORDER BY sim_id ASC
";

$stmt = $pdo->prepare($sqlColores);
$stmt->execute();

// $colores = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare($sqlColores);
$stmt->execute();

// ¡CÁMBIALE EL NOMBRE AQUÍ!
$colores_institucionales = $stmt->fetchAll(PDO::FETCH_ASSOC);
// ---------------------------------------
?>

<!DOCTYPE html>
<html lang="es">

<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>

<body>

<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

    <nav class="sb-breadcrumb-subtle">
        <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>
    </nav>

    <!-- SIMBOLOGÍA -->
    <section class="sb-section">

        <article class="sb-card">

            <h2 class="sb-card__title">
                Simbología institucional
            </h2>

            <div class="sb-symbol-grid">

                <?php if (!empty($simbologias)): ?>

                    <?php foreach ($simbologias as $item): ?>

                        <div class="sb-symbol-item">

                            <div class="sb-symbol-img">

                                <?php
                                    $rutaImagen = $item['sim_ruta_imagen'];

                                    if (!empty($rutaImagen)) {
                                        $rutaImagen = ltrim($rutaImagen, '/');
                                    }
                                ?>

                                <img
                                    src="<?= $basePath . '/' . htmlspecialchars($rutaImagen); ?>"
                                    alt="<?= htmlspecialchars($item['sim_nombre']); ?>"
                                >

                            </div>

                            <div class="sb-symbol-text">

                                <h3>
                                    <?= htmlspecialchars($item['sim_nombre']); ?>
                                </h3>

                                <p>
                                    <?= htmlspecialchars($item['sim_descripcion']); ?>
                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="sb-card__text">
                        No hay elementos de simbología registrados.
                    </p>

                <?php endif; ?>

            </div>

        </article>

    </section>

    <!-- COLORES -->
    <section class="sb-section">

        <article class="sb-card">

            <h2 class="sb-card__title">
                Colores institucionales
            </h2>

            <p class="sb-card__text">
                La paleta cromática institucional debe respetarse en todos los soportes para asegurar uniformidad y coherencia visual.
            </p>

            <div class="sb-colors">

                <?php if (!empty($colores_institucionales)): ?>

                    <?php foreach ($colores_institucionales as $color): ?>

                        <article class="sb-color-card">

                            <div
                                class="sb-color-card__swatch"
                                style="background: <?= htmlspecialchars($color['sim_valor_hex']); ?>;">
                            </div>

                            <div class="sb-color-card__body">

                                <h3 class="sb-color-card__title">
                                    <?= htmlspecialchars($color['sim_nombre']); ?>
                                </h3>

                                <div class="sb-color-card__hex">
                                    <?= htmlspecialchars($color['sim_valor_hex']); ?>
                                </div>

                                <p class="sb-color-card__text">
                                    <?= htmlspecialchars($color['sim_descripcion']); ?>
                                </p>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="sb-card__text">
                        No hay colores institucionales registrados.
                    </p>

                <?php endif; ?>

            </div>

        </article>

    </section>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

</body>
</html>
