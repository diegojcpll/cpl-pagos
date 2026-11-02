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
                <span>Administrar</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Configuración de moras y multas</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Configuración de moras y multas</h1>
                    <p>Ajustes de mora (tabla config_mora): desde cuántas cuotas vencidas se inhabilita y se suspende, y el monto de la multa. Abajo, los colegiados con cuotas vencidas.</p>
                </div>
                <?php if ($canConfigurar): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoAjuste">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo ajuste</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Mantenimiento de config_mora -->
            <section class="maintenance-list-card mora-config-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-sliders" aria-hidden="true"></i> Ajustes de mora</h2>
                        <p id="totalAjustes">Consultando ajustes...</p>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table tabla-moras">
                        <thead>
                            <tr>
                                <th scope="col">Ajuste</th>
                                <th scope="col">Clave</th>
                                <th scope="col" class="col-center">Valor</th>
                                <th scope="col">Descripción</th>
                                <th scope="col" class="col-center">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaAjustesBody">
                            <tr>
                                <td colspan="6" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando ajustes...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span class="maintenance-list-summary">Un ajuste inactivo no se usa: el sistema aplica el valor del Reglamento (3 cuotas inhabilitan, más de 6 suspenden, multa 1.5 % de la UIT). Los ajustes del sistema no se pueden eliminar.</span>
                </footer>
            </section>

            <!-- Modal Nuevo / Editar ajuste -->
            <div class="maintenance-modal" id="modalAjuste" role="dialog" aria-modal="true" aria-labelledby="tituloModalAjuste" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="ajuste"></div>
                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalAjuste">Nuevo ajuste</h2>
                            <p id="subtituloModalAjuste">Completa los datos del ajuste.</p>
                        </div>
                        <button type="button" class="maintenance-modal__close" data-close-modal="ajuste" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formAjuste" class="maintenance-form" novalidate>
                        <input type="hidden" id="ajusteModo" value="crear">
                        <div class="maintenance-modal__body">
                            <div id="mensajeAjuste" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="ajusteClave">Clave <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="ajusteClave" maxlength="40" placeholder="Ej: dias_gracia" autocomplete="off">
                                <small class="maintenance-form__help" id="ayudaAjusteClave">Minúsculas, números y guion bajo. No se puede cambiar después.</small>
                                <small class="maintenance-form__error" id="errorAjusteClave" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="ajusteValor">Valor <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="number" id="ajusteValor" min="0" step="0.01">
                                <small class="maintenance-form__help" id="ayudaAjusteValor"></small>
                                <small class="maintenance-form__error" id="errorAjusteValor" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="ajusteDescripcion">Descripción</label>
                                <input type="text" id="ajusteDescripcion" maxlength="120" autocomplete="off">
                                <small class="maintenance-form__error" id="errorAjusteDescripcion" aria-live="polite"></small>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" data-close-modal="ajuste">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarAjuste">
                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                <span>Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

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
                                <option value="5" selected>5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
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
                                <th scope="col" class="column-money">Saldo vencido (S/)</th>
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
