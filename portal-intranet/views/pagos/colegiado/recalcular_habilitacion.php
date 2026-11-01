<?php

declare(strict_types=1);

// Variables que entrega PagosAvanzadoController::recalcularHabilitacion():
// $canRecalcular, $basePath, $moduleIcon (layout).

$canGenerarMulta = hasPermission('moras_multas', 'generate');
$canRegistrarPago = hasPermission('colegiado_pago', 'register_payment');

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
                <span class="admin-breadcrumb__current" aria-current="page">Recalcular habilitación</span>
            </nav>

            <!-- VISTA 1: PADRÓN DE HABILITACIÓN -->
            <div id="vistaPadronHabilitacion">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Recalcular habilitación</h1>
                        <p>Compara el estado de habilitación registrado contra el que corresponde según cuotas vencidas, y regulariza a cada colegiado desde Acciones.</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnExportarHabilitacion">
                            <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                            <span>Exportar a Excel</span>
                        </button>
                        <?php if ($canRecalcular): ?>
                        <button type="button" class="maintenance-primary-button" id="btnRecalcularTodos">
                            <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                            <span>Recalcular todos</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="avisoHabilitacion" class="habilitacion-aviso" role="status" aria-live="polite" hidden></div>

                <section class="admin-metrics habilitacion-metricas" id="metricasHabilitacion" aria-label="Resumen de habilitación">
                    <article class="metric-card metric-card--gray">
                        <div class="metric-card__data"><span class="metric-card__value">&nbsp;</span><span class="metric-card__label">Cargando...</span></div>
                    </article>
                </section>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarHabilitacion">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarHabilitacion" placeholder="Buscar por nombre o Nº de colegiatura..." autocomplete="off" aria-label="Buscar colegiados">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtroEstadoHabilitacion">Estado actual</label>
                        <select id="filtroEstadoHabilitacion" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Habilitado</option>
                            <option value="2">Inhabilitado</option>
                            <option value="4">Suspendido</option>
                            <option value="3">Licencia</option>
                            <option value="5">Expulsado</option>
                        </select>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtroCuotasHabilitacion">Cuotas vencidas</label>
                        <select id="filtroCuotasHabilitacion" data-cs-select>
                            <option value="">Todas</option>
                            <option value="0">Sin cuotas vencidas (0)</option>
                            <option value="1-2">1 a 2 cuotas (al día)</option>
                            <option value="3-6">3 a 6 cuotas (inhabilitación)</option>
                            <option value="7+">Más de 6 cuotas (suspensión)</option>
                        </select>
                    </div>
                    <label class="habilitacion-check">
                        <input type="checkbox" id="soloDiscrepancias">
                        Solo desactualizados
                    </label>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-address-book" aria-hidden="true"></i> Padrón de colegiados</h2>
                            <p id="totalHabilitacion">Consultando registros...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionHabilitacionSuperior" data-paginacion aria-label="Paginación superior"></div>

                            <div class="maintenance-page-size">
                                <label for="porPaginaHabilitacion">Mostrar</label>
                                <select id="porPaginaHabilitacion" data-cs-select>
                                    <option value="5" selected>5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table habilitacion-tabla">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">Nº colegiatura</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col" class="col-center">Cuotas vencidas</th>
                                    <th scope="col" class="col-center">Estado actual</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaHabilitacionBody">
                                <tr>
                                    <td colspan="5" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando colegiados...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenHabilitacion" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-pagination" id="paginacionHabilitacionInferior" data-paginacion aria-label="Paginación inferior"></div>
                        </div>
                    </footer>
                </section>
            </div>

            <!-- VISTA 2: DETALLE (deudas vencidas / historial), pantalla completa sin modal -->
            <div id="vistaDetalleHabilitacion" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloDetalleHabilitacion"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i> Detalle</h1>
                        <p id="subtituloDetalleHabilitacion">&nbsp;</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverPadron">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver al padrón</span>
                        </button>
                        <?php if ($canRegistrarPago): ?>
                        <a class="maintenance-primary-button" id="btnPagoDesdeDetalle" href="#" hidden>
                            <i class="fa-solid fa-cash-register" aria-hidden="true"></i>
                            <span>Registrar pago</span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <div class="maintenance-table-wrapper" id="cuerpoDetalleHabilitacion"></div>
                    <div id="pieDetalleHabilitacion"></div>
                </section>
            </div>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeRecalcularHabilitacion = <?= $canRecalcular ? 'true' : 'false'; ?>;
    window.puedeGenerarMulta = <?= $canGenerarMulta ? 'true' : 'false'; ?>;
    window.puedeRegistrarPago = <?= $canRegistrarPago ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/recalcular_habilitacion.js') ?>"></script>

</body>
</html>
