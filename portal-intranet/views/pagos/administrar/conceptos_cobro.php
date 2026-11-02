<?php

declare(strict_types=1);


$canCreateConceptoCobro = hasPermission('concepto_cobro', 'create');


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
                <span>Administrar</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Concepto de cobro</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Concepto de cobro</h1>
                    <p>Administra los conceptos por los que se puede generar una deuda o un cobro.</p>
                </div>

                <?php if ($canCreateConceptoCobro): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoConceptoCobro">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo concepto</span>
                    </button>
                <?php endif; ?>
            </div>

            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de conceptos de cobro">
                <div class="maintenance-filter maintenance-filter--busqueda">
                    <label for="buscarConceptoCobro">Búsqueda</label>
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarConceptoCobro" name="buscarConceptoCobro" placeholder="Buscar por código o nombre..." autocomplete="off" aria-label="Buscar conceptos de cobro">
                    </div>
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoConceptoCobro">Estado</label>
                    <select id="filtrarEstadoConceptoCobro" name="filtrarEstadoConceptoCobro" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosConceptoCobro">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Conceptos de cobro registrados</h2>
                        <p id="totalConceptosCobro">Consultando conceptos de cobro...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionConceptosCobroSuperior" aria-label="Paginación superior de conceptos de cobro"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaConceptosCobro">Mostrar</label>
                            <select id="registrosPorPaginaConceptosCobro" name="registrosPorPaginaConceptosCobro" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--conceptos-cobro">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Código</th>
                                <th scope="col">Descripción</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaConceptosCobroBody">
                            <tr>
                                <td colspan="6" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando conceptos de cobro...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenConceptosCobro" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaConceptosCobroInferior">Mostrar</label>
                            <select id="registrosPorPaginaConceptosCobroInferior" name="registrosPorPaginaConceptosCobroInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionConceptosCobroInferior" aria-label="Paginación inferior de conceptos de cobro"></div>
                    </div>
                </footer>
            </section>

            <!-- Modal crear/editar -->
            <div class="maintenance-modal" id="modalConceptoCobro" role="dialog" aria-modal="true" aria-labelledby="tituloModalConceptoCobro" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="concepto-cobro"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalConceptoCobro">Nuevo concepto de cobro</h2>
                            <p id="descripcionModalConceptoCobro">Completa los datos del concepto de cobro.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalConceptoCobro" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formConceptoCobro" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioConceptoCobro" name="modo" value="crear">
                        <input type="hidden" id="conceptoCobroId" name="conc_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioConceptoCobro" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__grid">
                                <div class="maintenance-form__group">
                                    <label for="conceptoCobroCodigo">Código <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="conceptoCobroCodigo" name="conc_codigo" maxlength="12" placeholder="Ej: COL-ORD" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorConceptoCobroCodigo" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="conceptoCobroNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="conceptoCobroNombre" name="conc_nombre" maxlength="255" placeholder="Ej: Cuota ordinaria mensual" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorConceptoCobroNombre" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group maintenance-form__group--full">
                                    <label for="conceptoCobroDescripcion">Descripción</label>
                                    <input type="text" id="conceptoCobroDescripcion" name="conc_descripcion" maxlength="255" placeholder="Detalle opcional del concepto" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorConceptoCobroDescripcion" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group maintenance-form__group--full maintenance-form__group--switch">
                                    <label for="conceptoCobroAfectoIgv">Afecto a IGV</label>
                                    <label class="maintenance-switch">
                                        <input type="checkbox" id="conceptoCobroAfectoIgv" name="conc_afecto_igv" value="1">
                                        <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                    </label>
                                </div>

                                <!-- Regla del Estatuto (tabla concepto_regla): crear, editar o quitar desde aquí -->
                                <div class="maintenance-form__group maintenance-form__group--full maintenance-form__group--switch">
                                    <label for="conceptoCobroTieneRegla">
                                        Regla del Estatuto
                                        <small class="maintenance-form__help">Actívala si el Estatuto fija el monto (% de la UIT) o cómo se reparte con el Consejo Nacional.</small>
                                    </label>
                                    <label class="maintenance-switch">
                                        <input type="checkbox" id="conceptoCobroTieneRegla" value="1">
                                        <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                    </label>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="conceptoCobroPctUit" data-regla>% de la UIT</label>
                                    <input type="number" id="conceptoCobroPctUit" min="0" max="100" step="0.001" placeholder="Ej: 10 (apelación)" data-regla>
                                    <small class="maintenance-form__help" data-regla>Si se llena, el monto lo fija el sistema (UIT × %).</small>
                                    <small class="maintenance-form__error" id="errorConceptoCobroPctUit" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="conceptoCobroPctNacional" data-regla>% para el Consejo Nacional</label>
                                    <input type="number" id="conceptoCobroPctNacional" min="0" max="100" step="0.01" placeholder="Ej: 30 (incorporación)" data-regla>
                                    <small class="maintenance-form__help" data-regla>El resto queda para el Consejo Departamental.</small>
                                    <small class="maintenance-form__error" id="errorConceptoCobroPctNacional" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group maintenance-form__group--full">
                                    <label for="conceptoCobroBase" data-regla>Base legal</label>
                                    <input type="text" id="conceptoCobroBase" maxlength="160" placeholder="Ej: Estatuto Art. 99.e; Reglamento Art. 75" autocomplete="off" data-regla>
                                    <small class="maintenance-form__error" id="errorConceptoCobroBase" aria-live="polite"></small>
                                </div>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarConceptoCobro" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarConceptoCobro" title="Aceptar">
                                <i class="fa-solid fa-check" id="iconoBtnGuardarConceptoCobro" aria-hidden="true"></i>
                                <span id="textoBtnGuardarConceptoCobro">Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoConceptoCobro" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoConceptoCobro" aria-describedby="descripcionModalEstadoConceptoCobro" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-concepto-cobro"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoConceptoCobro">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoConceptoCobro" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoConceptoCobro" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoConceptoCobro">¿Deseas cambiar el estado de este concepto de cobro?</p>
                            <p class="maintenance-confirmation-help">El concepto conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="conceptoCobroEstadoId" value="">
                        <div class="maintenance-form-message" id="mensajeEstadoConceptoCobro" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoConceptoCobro" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoConceptoCobro">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoConceptoCobro">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal eliminar -->
            <div class="maintenance-modal" id="modalEliminarConceptoCobro" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarConceptoCobro" aria-describedby="descripcionModalEliminarConceptoCobro" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-concepto-cobro"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarConceptoCobro">Eliminar concepto de cobro</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarConceptoCobro" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarConceptoCobro">¿Deseas eliminar permanentemente este concepto de cobro?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si no tiene deudas registradas. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="conceptoCobroEliminarId" value="">
                        <div class="maintenance-form-message" id="mensajeEliminarConceptoCobro" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarConceptoCobro" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarConceptoCobro">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarConceptoCobro">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/administrar/concepto_cobro.js') ?>"></script>

</body>
</html>
