<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Partial reutilizable para pantallas de REPORTES (solo lectura)
|--------------------------------------------------------------------------
|
| No se abre directamente: cada reporte arma su propio $config con los
| datos ya calculados (vía PDO, como el resto del proyecto) y hace
| require VIEWS_PATH . '/layout/admin_reporte.php'. Este partial no
| sabe nada de SQL -- solo dibuja tarjetas de métricas y tablas.
|
| $config = [
|   'breadcrumbArea', 'breadcrumbLabel', 'titulo', 'subtitulo',
|   'breadcrumbGroup' (opcional): nombre del grupo del sidebar cuando el
|     ítem vive dentro de un grupo CON nombre (ej. Pagos > colegiado >
|     Reportes) -- se omite cuando el grupo no tiene label (ej.
|     colegiado > Reportes, Colegiatura > Reportes).
|   'stats' => [ ['icon' => 'fa-solid fa-...', 'label' => '...', 'num' => 123, 'variant' => 'gray|green|yellow|cyan'], ... ],
|   'secciones' => [
|       [
|           'titulo' => 'Colegiados por categoría',
|           'icono'  => 'fa-solid fa-tags',
|           'headers'=> ['Categoría', 'Total'],
|           'filas'  => [ ['Ordinario', '<strong>210</strong>'], ... ],  // ya formateadas (strings/HTML)
|           'vacioTexto' => 'Sin datos para mostrar.',
|       ],
|       ...
|   ],
| ]
|
| $moduleIcon, $currentSection y $currentSubsection ya están definidos
| por la página que llama (igual que cualquier otra pantalla del
| admin) -- este partial no los recalcula.
*/

if (!isset($config)) {
    exit('Acceso no permitido.');
}

// Normalmente las define public/index.php; aquí también para las páginas
// antiguas que incluyen este layout sin pasar por el front controller.
defined('PORTAL_INTRANET_ROOT') || define('PORTAL_INTRANET_ROOT', dirname(__DIR__, 2));
defined('PROJECT_ROOT') || define('PROJECT_ROOT', dirname(__DIR__, 3));
defined('VIEWS_PATH') || define('VIEWS_PATH', PORTAL_INTRANET_ROOT . '/views');

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<?php require VIEWS_PATH . '/layout/admin_head.php'; ?>

<?php require VIEWS_PATH . '/layout/admin_topbar.php'; ?>

<div class="admin-layout" id="adminLayout">

    <?php require VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

    <section class="admin-content">
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/dashboard'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span><?= e($config['breadcrumbArea']); ?></span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <?php if (!empty($config['breadcrumbGroup'])): ?>
                    <span><?= e($config['breadcrumbGroup']); ?></span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                <?php endif; ?>
                <span class="admin-breadcrumb__current" aria-current="page"><?= e($config['breadcrumbLabel']); ?></span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> <?= e($config['titulo']); ?></h1>
                    <p><?= e($config['subtitulo']); ?></p>
                </div>
            </div>

            <?php if (!empty($config['stats'])): ?>
                <div class="admin-metrics">
                    <?php foreach ($config['stats'] as $stat): ?>
                        <article class="metric-card metric-card--<?= e($stat['variant'] ?? 'gray'); ?>">
                            <div class="metric-card__icon">
                                <i class="<?= e($stat['icon']); ?>" aria-hidden="true"></i>
                            </div>
                            <div class="metric-card__data">
                                <span class="metric-card__value"><?= e((string) $stat['num']); ?></span>
                                <span class="metric-card__label"><?= e($stat['label']); ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php foreach (($config['secciones'] ?? []) as $sec): ?>
                <section class="maintenance-list-card admin-report-section">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="<?= e($sec['icono'] ?? 'fa-solid fa-chart-column'); ?>" aria-hidden="true"></i> <?= e($sec['titulo']); ?></h2>
                            <?php if (!empty($sec['subtitulo'])): ?><p><?= e($sec['subtitulo']); ?></p><?php endif; ?>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table">
                            <thead>
                                <tr>
                                    <?php $columnasDinero = $sec['dinero'] ?? []; /* índices de columnas con dinero (S/): van a la derecha */ ?>
                                    <?php foreach ($sec['headers'] as $i => $h): ?>
                                        <th scope="col"<?= in_array($i, $columnasDinero, true) ? ' class="column-money"' : ''; ?>><?= e($h); ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sec['filas'])): ?>
                                    <tr>
                                        <td colspan="<?= count($sec['headers']); ?>" class="maintenance-table-empty">
                                            <i class="fa-solid fa-inbox" aria-hidden="true"></i>
                                            <span><?= e($sec['vacioTexto'] ?? 'Sin datos para mostrar.'); ?></span>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($sec['filas'] as $fila): ?>
                                        <tr>
                                            <?php foreach (array_values($fila) as $i => $celda): ?>
                                                <td<?= in_array($i, $columnasDinero, true) ? ' class="column-money"' : ''; ?>><?= $celda; /* ya viene escapada/formateada por el reporte que arma $config */ ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endforeach; ?>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>

</body>
</html>
