<?php

declare(strict_types=1);

// Variables que entrega CuotaAnualController: $canGenerar, $basePath, $moduleIcon (del layout).
// Las cuotas se generan solas (CuotasAutomaticas); esta pantalla muestra el estado y permite completar meses atrasados.

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>

<?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

<style>
    /* Solo lo propio de esta pantalla: estado de cada mes y bloque de «completar atrasados». */
    #metricasCuotas, .cuotas-completar { margin-bottom: 16px; }
    .cuotas-completar__fila { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end; padding: 14px 20px 22px; }
    .cuotas-completar__fila .maintenance-form__group { width: 260px; max-width: 100%; margin: 0; position: relative; }
    /* El aviso de error no empuja el campo: así los campos y el botón quedan alineados por abajo. */
    .cuotas-completar__fila .maintenance-form__error { position: absolute; top: 100%; left: 0; margin-top: 2px; }
    .cuotas-completar__fila .maintenance-primary-button { height: 48px; }
    /* Cifras alineadas a la derecha, con su encabezado alineado igual. */
    .maintenance-data-table.tabla-cuotas th.col-der, .maintenance-data-table.tabla-cuotas td.col-der { text-align: right !important; }
    .maintenance-data-table.tabla-cuotas th:last-child, .maintenance-data-table.tabla-cuotas td:last-child { text-align: left; }
    .tabla-cuotas td.col-nombre { font-weight: 700; }
</style>

<div class="admin-layout" id="adminLayout">

    <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

    <section class="admin-content">
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/dashboard'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Pagos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Generación de cuotas</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Generación de cuotas</h1>
                    <p>Las cuotas se generan solas para todos los colegiados: al incorporarse (mes actual) y el día 1 de cada mes. Aquí ves el estado de cada mes y, si hace falta, completas meses atrasados de una sola vez.</p>
                </div>
            </div>

            <section class="admin-metrics" id="metricasCuotas" aria-label="Resumen de cuotas">
                <article class="metric-card metric-card--gray">
                    <div class="metric-card__data"><span class="metric-card__value">&nbsp;</span><span class="metric-card__label">Cargando...</span></div>
                </article>
            </section>

            <?php if ($canGenerar): ?>
            <section class="maintenance-list-card cuotas-completar">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Completar cuotas atrasadas</h2>
                        <p>Crea, para todos los colegiados que cotizan, la cuota de cada mes desde el que elijas hasta el mes vigente. A quien ya la tiene (o la pagó por adelantado) no se le repite.</p>
                    </div>
                </header>

                <div class="cuotas-completar__fila">
                    <div class="maintenance-form__group">
                        <label for="cuotasDesde">Generar desde</label>
                        <select id="cuotasDesde" data-cs-select></select>
                    </div>
                    <div class="maintenance-form__group">
                        <label for="cuotasMonto">Valor de la cuota (S/)</label>
                        <input type="number" id="cuotasMonto" min="0.01" step="0.01" inputmode="decimal">
                        <small class="maintenance-form__error" id="errorCuotasMonto" aria-live="polite"></small>
                    </div>
                    <button type="button" class="maintenance-primary-button" id="btnGenerarFaltantes">
                        <i class="fa-solid fa-layer-group" aria-hidden="true" id="iconoBtnGenerarFaltantes"></i>
                        <span id="textoBtnGenerarFaltantes">Generar cuotas faltantes de todos</span>
                    </button>
                </div>
                <div id="mensajeCuotas" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>
            </section>
            <?php endif; ?>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> <span id="tituloAnioCuotas">Meses del año</span></h2>
                        <p id="subtituloAnioCuotas">Consultando información...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-page-size">
                            <label for="selectAnioCuotas">Año</label>
                            <select id="selectAnioCuotas" data-cs-select></select>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table tabla-cuotas">
                        <thead>
                            <tr>
                                <th scope="col">Mes</th>
                                <th scope="col" class="col-der">Cuotas generadas</th>
                                <th scope="col" class="col-der">Faltan</th>
                                <th scope="col" class="col-der">Con deuda</th>
                                <th scope="col" class="col-der">Por cobrar (S/)</th>
                                <th scope="col" class="col-der">Cobrado (S/)</th>
                                <th scope="col">Estado</th>
                            </tr>
                        </thead>
                        <tbody id="tablaCuotasBody">
                            <tr>
                                <td colspan="7" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando meses...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeGenerarCuotas = <?= $canGenerar ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/cuotas_anio.js') ?>"></script>

</body>
</html>
