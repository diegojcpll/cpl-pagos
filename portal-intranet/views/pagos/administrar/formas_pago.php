<?php

declare(strict_types=1);


$canCreateFormaPago = hasPermission('forma_pago', 'create');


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
                <span class="admin-breadcrumb__current" aria-current="page">Formas de pago</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Formas de pago</h1>
                    <p>Administra los medios de pago aceptados en caja y en el portal del colegiado.</p>
                </div>

                <?php if ($canCreateFormaPago): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevaFormaPago">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nueva forma de pago</span>
                    </button>
                <?php endif; ?>
            </div>

            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de formas de pago">
                <div class="maintenance-filter maintenance-filter--busqueda">
                    <label for="buscarFormaPago">Búsqueda</label>
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarFormaPago" name="buscarFormaPago" placeholder="Buscar por código o nombre..." autocomplete="off" aria-label="Buscar formas de pago">
                    </div>
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoFormaPago">Estado</label>
                    <select id="filtrarEstadoFormaPago" name="filtrarEstadoFormaPago" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosFormaPago">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Formas de pago registradas</h2>
                        <p id="totalFormasPago">Consultando formas de pago...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionFormasPagoSuperior" aria-label="Paginación superior de formas de pago"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaFormasPago">Mostrar</label>
                            <select id="registrosPorPaginaFormasPago" name="registrosPorPaginaFormasPago" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--formas-pago">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaFormasPagoBody">
                            <tr>
                                <td colspan="4" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando formas de pago...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenFormasPago" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaFormasPagoInferior">Mostrar</label>
                            <select id="registrosPorPaginaFormasPagoInferior" name="registrosPorPaginaFormasPagoInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionFormasPagoInferior" aria-label="Paginación inferior de formas de pago"></div>
                    </div>
                </footer>
            </section>

            <!-- Modal crear/editar -->
            <div class="maintenance-modal" id="modalFormaPago" role="dialog" aria-modal="true" aria-labelledby="tituloModalFormaPago" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="forma-pago"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalFormaPago">Nueva forma de pago</h2>
                            <p id="descripcionModalFormaPago">Completa los datos de la forma de pago.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalFormaPago" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formFormaPago" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioFormaPago" name="modo" value="crear">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioFormaPago" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="formaPagoCodigo">Código <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="formaPagoCodigo" name="fp_codigo" maxlength="3" placeholder="Ejemplo: YAP" autocomplete="off" required>
                                <small class="maintenance-form__help" id="ayudaFormaPagoCodigo">Máximo 3 caracteres. No se puede modificar después de creada.</small>
                                <small class="maintenance-form__error" id="errorFormaPagoCodigo" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="formaPagoNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="formaPagoNombre" name="fp_nombre" maxlength="255" placeholder="Ejemplo: Yape" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorFormaPagoNombre" aria-live="polite"></small>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarFormaPago" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarFormaPago" title="Aceptar">
                                <i class="fa-solid fa-check" id="iconoBtnGuardarFormaPago" aria-hidden="true"></i>
                                <span id="textoBtnGuardarFormaPago">Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoFormaPago" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoFormaPago" aria-describedby="descripcionModalEstadoFormaPago" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-forma-pago"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoFormaPago">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoFormaPago" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoFormaPago" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoFormaPago">¿Deseas cambiar el estado de esta forma de pago?</p>
                            <p class="maintenance-confirmation-help">La forma de pago conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="formaPagoEstadoCodigo" value="">
                        <div class="maintenance-form-message" id="mensajeEstadoFormaPago" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoFormaPago" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoFormaPago">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoFormaPago">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal eliminar -->
            <div class="maintenance-modal" id="modalEliminarFormaPago" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarFormaPago" aria-describedby="descripcionModalEliminarFormaPago" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-forma-pago"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarFormaPago">Eliminar forma de pago</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarFormaPago" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarFormaPago">¿Deseas eliminar permanentemente esta forma de pago?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si no tiene pagos registrados. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="formaPagoEliminarCodigo" value="">
                        <div class="maintenance-form-message" id="mensajeEliminarFormaPago" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarFormaPago" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarFormaPago">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarFormaPago">Eliminar</span>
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
<script src="<?= asset('/assets/js/pagos/administrar/forma_pago.js') ?>"></script>

</body>
</html>
