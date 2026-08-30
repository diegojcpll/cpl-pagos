<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect();

$pageTitle = 'Tribunal de honor';
$pageDescription = 'Tribunal de honor del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque';
$extraCss = ['assets/css/transparencia.css?v=' . time()];

$key_cat  = 'institucional';
$key_sub  = 'organizacion';
$key_page = 'tribunal';

$documentoUrl = $basePath . '/portal-public/institucional/transparencia/documento';

$documents = [];
$errorMessage = null;
$paginaActual = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
$documentosPorPagina = 8;
$totalPaginas = 1;
$totalDocumentos = 0;

if (!function_exists('buildPageUrl')) {
    function buildPageUrl($pagina, $anio, $filtro): string
    {
        return '?' . http_build_query(['pagina' => max(1, (int) $pagina)]);
    }
}

function formatearFechaDocumento(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin fecha';
    }

    try {
        return (new DateTime($fecha))->format('d/m/Y');
    } catch (Exception $e) {
        return 'Sin fecha';
    }
}

if (!function_exists('renderBotonPrincipal')) {
    function renderBotonPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/boton-principal.php';
    }
}

try {
        $countSql = "
                SELECT COUNT(*)
                FROM documento_institucional
                WHERE LOWER(TRIM(di_categoria)) IN ('tribunal', 'tribunal de honor')
                    AND LOWER(TRIM(di_estado)) = 'publicado'
                    AND di_ruta_pdf IS NOT NULL
                    AND di_ruta_pdf <> ''
        ";

    $totalDocumentos = (int) $pdo->query($countSql)->fetchColumn();
    $totalPaginas = max(1, (int) ceil($totalDocumentos / $documentosPorPagina));
    $paginaActual = min($paginaActual, $totalPaginas);
    $offset = ($paginaActual - 1) * $documentosPorPagina;

    $sql = "
        SELECT
            di_id,
            di_nombre,
            di_descripcion,
            di_categoria,
            di_orden,
            di_ruta_pdf,
            di_estado,
            di_permitir_descarga,
            di_created_at,
            di_updated_at
        FROM documento_institucional
        WHERE LOWER(TRIM(di_categoria)) IN ('tribunal', 'tribunal de honor')
          AND LOWER(TRIM(di_estado)) = 'publicado'
          AND di_ruta_pdf IS NOT NULL
          AND di_ruta_pdf <> ''
        ORDER BY COALESCE(di_updated_at, di_created_at) DESC, di_id DESC
        LIMIT {$documentosPorPagina} OFFSET {$offset}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errorMessage = $e->getMessage();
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
                <h1 class="text-3xl font-bold mb-4">Tribunal de Honor</h1>

                <?php if ($errorMessage): ?>
                    <div style="padding:12px; border-radius:8px; background:#ffe5e5; color:#900; margin-bottom:16px;">
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <!-- Top Pagination -->
                <?php include dirname(__DIR__, 3) . '/includes/public/pagination.php'; ?>

                <div class="tp-doc-list">
                    <?php if (!empty($documents)): ?>
                        <?php foreach ($documents as $doc): ?>
                            <article class="tp-doc tp-doc--document">
                                <div class="tp-session-head">
                                    <span class="tp-session-date">
                                        <i class="fa-regular fa-calendar-days"></i>
                                        <?= htmlspecialchars(
                                            formatearFechaDocumento($doc['di_updated_at'] ?? $doc['di_created_at'] ?? null),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </span>
                                </div>

                                <h3 class="tp-doc__title">
                                    <?= htmlspecialchars(
                                        $doc['di_nombre'] ?? 'Sin titulo',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </h3>

                                <p class="tp-doc__text">
                                    <?= htmlspecialchars($doc['di_descripcion'] ?? 'Sin descripción.', ENT_QUOTES, 'UTF-8'); ?>
                                </p>

                                <div class="tp-doc__actions tp-doc__actions--right">

                                    <?php if ((int)($doc['di_permitir_descarga'] ?? 0) === 1): ?>
                                        <?php
                                            renderBotonPrincipal([
                                                'icon' => $basePath . '/assets/img/arrow.down.document.svg',
                                                'slot' => 'Descargar',
                                                'slotIsHtml' => true,
                                                'href' => $documentoUrl . '/' . urlencode((string)$doc['di_id']) . '/download',
                                                'bgColor' => '#858585',
                                                'borderColor' => '#858585',
                                                'hoverBgColor' => '#FFFFFF',
                                                'hoverTextColor' => '#858585',
                                                'iconColor' => '#FFFFFF',
                                                'iconHoverColor' => '#858585',
                                                'extraClass' => 'tp-doc__button w-[128px]',
                                                'attributes' => [
                                                    'target' => '_blank',
                                                    'rel' => 'noopener noreferrer',
                                                ],
                                            ]);
                                            
                                        ?>
                                    <?php endif; ?>

                                    <?php
                                        renderBotonPrincipal([
                                            'icon' => $basePath . '/assets/img/eye.svg',
                                            'slot' => 'Visualizar',
                                            'slotIsHtml' => true,
                                            'href' => $documentoUrl . '/' . urlencode((string)$doc['di_id']) . '/view',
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

                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <article class="tp-doc tp-doc--document">
                            <h3 class="tp-doc__title">No hay documentos disponibles</h3>
                            <p class="tp-doc__text">No se encontraron documentos publicados para Tribunal de Honor.</p>
                        </article>
                    <?php endif; ?>
                </div>

                <!-- Bottom Pagination -->
                <?php include dirname(__DIR__, 3) . '/includes/public/pagination.php'; ?>
            </div>
        </section>

    </main>

    <?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>
</body>
</html>
