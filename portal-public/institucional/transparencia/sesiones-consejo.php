<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';

// Bug preexistente (ya en la carga inicial del repo): a diferencia de sus
// páginas hermanas (estatutos.php, documento.php) nunca se conectaba, así
// que $pdo->query() más abajo era un fatal error siempre.
$pdo = DB::connect();

$pageTitle = 'Sesiones de Consejo';
$pageDescription = 'Sesiones de consejo y actas institucionales';
$extraCss = ['assets/css/transparencia.css?v=' . time()];

$key_cat  = 'institucional';
$key_sub  = 'transparencia';
$key_page = 'sesiones';


$BASE_PATH = $_ENV['BASE_PATH'] ?? '';


$sql = "
SELECT 
    di_nombre AS titulo,
    di_created_at AS fecha_subida,
    di_descripcion AS descripcion,
    di_ruta_pdf AS ruta
FROM documento_institucional
WHERE di_categoria = 'sesion'
ORDER BY di_created_at DESC
";

$stmt = $pdo->query($sql);
$sessions = $stmt->fetchAll();


function formatearFecha($fecha) {
    return date('d/m/Y', strtotime($fecha));
}

if (!function_exists('renderBotonPrincipal')) {
    function renderBotonPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/boton-principal.php';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>

<body>
<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<!-- MAIN: Fondo blanco por defecto, alineado y sin min-h-screen -->
<main class="container mx-auto py-4 px-4 md:px-12" id="mainContent">

    <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

    <section class="tp-section">
        <div class="tp-panel">
            <h1 class="text-3xl font-bold mb-4">Actas y sesiones publicadas</h1>

            <div class="tp-doc-list">

                <?php if (!empty($sessions)): ?>
                    <?php foreach ($sessions as $session): ?>

                        <?php
                        $ruta = $session['ruta'];

                        // Ajustar ruta si es local
                        if (!empty($ruta) && !str_starts_with($ruta, 'http')) {
                            $ruta = $BASE_PATH . '/' . ltrim($ruta, '/');
                        }
                        ?>

                        <article class="tp-doc tp-doc--session">

                            <div class="tp-session-head">
                                <span class="tp-session-date">
                                    <i class="fa-regular fa-calendar-days"></i>
                                    <?= formatearFecha($session['fecha_subida']); ?>
                                </span>
                            </div>

                            <h3 class="tp-doc__title">
                                <?= htmlspecialchars($session['titulo']); ?>
                            </h3>

                            <p class="tp-doc__text">
                                <?= htmlspecialchars($session['descripcion']); ?>
                            </p>

                            <div class="tp-doc__actions tp-doc__actions--right">
                                <?php if (!empty($ruta)): ?>

                                    <!-- DESCARGAR -->
                                    <?php
                                        renderBotonPrincipal([
                                            'icon' => $basePath . '/assets/img/arrow.down.document.svg',
                                            'slot' => 'Descargar',
                                            'slotIsHtml' => true,
                                            'href' => $ruta,
                                            'bgColor' => '#858585',
                                            'borderColor' => '#858585',
                                            'hoverBgColor' => '#FFFFFF',
                                            'hoverTextColor' => '#858585',
                                            'iconColor' => '#FFFFFF',
                                            'iconHoverColor' => '#858585',
                                            'extraClass' => 'tp-doc__button w-[128px]',
                                            'attributes' => [
                                                'download' => true,
                                            ],
                                        ]);
                                    ?>

                                <?php else: ?>
                                    <span class="tp-doc__button tp-doc__button--disabled inline-flex items-center justify-center w-[128px]">
                                        Sin documento
                                    </span>
                                <?php endif; ?>

                                <!-- VER -->
                                <?php if (!empty($ruta)): ?>
                                    <?php
                                        renderBotonPrincipal([
                                            'icon' => $basePath . '/assets/img/eye.svg',
                                            'slot' => 'Visualizar',
                                            'slotIsHtml' => true,
                                            'href' => $ruta,
                                            'bgColor' => '#C90000',
                                            'borderColor' => '#C90000',
                                            'hoverBgColor' => '#FFFFFF',
                                            'hoverTextColor' => '#C90000',
                                            'iconColor' => '#FFFFFF',
                                            'iconHoverColor' => '#C90000',
                                            'extraClass' => 'tp-doc__button w-[128px]',
                                            'attributes' => [
                                                'target' => '_blank',
                                                'rel' => 'noopener noreferrer',
                                            ],
                                        ]);
                                    ?>
                                <?php else: ?>
                                    <span class="tp-doc__button tp-doc__button--disabled tp-doc__button--disabled-primary inline-flex items-center justify-center w-[128px]">
                                        Sin documento
                                    </span>
                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No hay sesiones registradas.</p>
                <?php endif; ?>

                </div>
            </div>
        </div>
    </section>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>
</body>
</html>
