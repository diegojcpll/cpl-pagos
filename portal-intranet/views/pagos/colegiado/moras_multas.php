<?php

declare(strict_types=1);

// Variables que entrega PagosAvanzadoController::morasMultas():
// $canGenerarMulta, $canConfigurar, $basePath, $moduleIcon (layout).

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
    /* Solo lo propio de Moras y multas: formulario de configuración y alineación de columnas. */
    .mora-config { padding: 14px 20px 18px; }
    .mora-config__acciones { display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px; }
    .mora-config .maintenance-form-message { margin-top: 12px; }
    .tabla-moras th.col-center, .tabla-moras td.col-center { text-align: center; }
    .tabla-moras td.col-nombre { font-weight: 700; }
    .tabla-moras th.column-id, .tabla-moras td.column-id { width: 110px; }
    #metricasMora, .mora-config-card { margin-bottom: 16px; }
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
                <span class="admin-breadcrumb__current" aria-current="page">Moras y multas</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Moras y multas</h1>
                    <p>Colegiados con cuotas vencidas sin pagar. Los umbrales de inhabilitación y suspensión son configurables.</p>
                </div>
            </div>

            <?php if ($canConfigurar): ?>
            <section class="maintenance-list-card mora-config-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-sliders" aria-hidden="true"></i> Configuración de mora</h2>
                        <p>Define desde cuántas cuotas vencidas se inhabilita, se suspende y el monto de la multa.</p>
                    </div>
                </header>

                <form id="formConfigMora" class="mora-config" novalidate>
                    <div class="maintenance-form__grid maintenance-form__grid--3">
                        <div class="maintenance-form__group">
                            <label for="cfgTolerancia">Inhabilitar desde (cuotas)</label>
                            <input type="number" id="cfgTolerancia" min="1" step="1" inputmode="numeric">
                            <small class="maintenance-form__error" id="errorCfgTolerancia" aria-live="polite"></small>
                        </div>
                        <div class="maintenance-form__group">
                            <label for="cfgLimite">Suspender desde (cuotas)</label>
                            <input type="number" id="cfgLimite" min="2" step="1" inputmode="numeric">
                            <small class="maintenance-form__error" id="errorCfgLimite" aria-live="polite"></small>
                        </div>
                        <div class="maintenance-form__group">
                            <label for="cfgMulta">Monto de multa (S/)</label>
                            <input type="number" id="cfgMulta" min="0" step="0.01" inputmode="decimal">
                            <small class="maintenance-form__error" id="errorCfgMulta" aria-live="polite"></small>
                        </div>
                    </div>

                    <div id="mensajeConfigMora" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="mora-config__acciones">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarConfigMora" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="submit" class="maintenance-primary-button" id="btnGuardarConfigMora" title="Aceptar">
                            <i class="fa-solid fa-check" id="iconoBtnGuardarConfigMora" aria-hidden="true"></i>
                            <span id="textoBtnGuardarConfigMora">Aceptar</span>
                        </button>
                    </div>
                </form>
            </section>
            <?php endif; ?>

            <section class="admin-metrics" id="metricasMora" aria-label="Resumen de morosidad">
                <article class="metric-card metric-card--gray">
                    <div class="metric-card__data"><span class="metric-card__value">&nbsp;</span><span class="metric-card__label">Cargando...</span></div>
                </article>
            </section>

            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros">
                <div class="maintenance-filter maintenance-filter--busqueda">
                    <label for="buscarMora">Búsqueda</label>
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarMora" placeholder="Buscar por nombre o Nº de colegiatura..." autocomplete="off" aria-label="Buscar colegiados">
                    </div>
                </div>

                <div class="maintenance-filter">
                    <label for="filtroNivelMora">Nivel</label>
                    <select id="filtroNivelMora" data-cs-select>
                        <option value="">Todos los niveles</option>
                        <option value="OK">Al día</option>
                        <option value="INH">Inhabilitación</option>
                        <option value="SUS">Suspensión</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosMora">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-gavel" aria-hidden="true"></i> Colegiados en mora</h2>
                        <p id="totalMora">Consultando registros...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionMoraSuperior" aria-label="Paginación superior"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaMora">Mostrar</label>
                            <select id="registrosPorPaginaMora" name="registrosPorPaginaMora" data-cs-select>
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="todos">Todos</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table tabla-moras">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">Nº colegiatura</th>
                                <th scope="col">Nombre</th>
                                <th scope="col" class="col-center">Cuotas vencidas</th>
                                <th scope="col" class="column-money">Saldo vencido</th>
                                <th scope="col" class="col-center">Nivel</th>
                                <th scope="col" class="col-center">Estado actual</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaMoraBody">
                            <tr>
                                <td colspan="7" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando colegiados...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenMora" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-pagination" id="paginacionMoraInferior" aria-label="Paginación inferior"></div>
                    </div>
                </footer>
            </section>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeGenerarMulta = <?= $canGenerarMulta ? 'true' : 'false'; ?>;
    window.puedeConfigurarMora = <?= $canConfigurar ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/moras_multas.js') ?>"></script>

</body>
</html>
