<?php

declare(strict_types=1);


$canCreateTipoComprobante = hasPermission('tipo_comprobante_pago', 'create');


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
                <span class="admin-breadcrumb__current" aria-current="page">Tipo de comprobante de pago</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tipo de comprobante de pago</h1>
                    <p>Administra los tipos de comprobante que se pueden emitir (boleta, factura, recibo, etc.).</p>
                </div>

                <?php if ($canCreateTipoComprobante): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoTipoComprobante">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo tipo de comprobante</span>
                    </button>
                <?php endif; ?>
            </div>

            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de tipos de comprobante">
                <div class="maintenance-filter maintenance-filter--busqueda">
                    <label for="buscarTipoComprobante">Búsqueda</label>
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarTipoComprobante" name="buscarTipoComprobante" placeholder="Buscar por código, nombre o abreviatura..." autocomplete="off" aria-label="Buscar tipos de comprobante">
                    </div>
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoTipoComprobante">Estado</label>
                    <select id="filtrarEstadoTipoComprobante" name="filtrarEstadoTipoComprobante" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosTipoComprobante">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tipos de comprobante registrados</h2>
                        <p id="totalTiposComprobante">Consultando tipos de comprobante...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionTiposComprobanteSuperior" aria-label="Paginación superior de tipos de comprobante"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaTiposComprobante">Mostrar</label>
                            <select id="registrosPorPaginaTiposComprobante" name="registrosPorPaginaTiposComprobante" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--tipos-comprobante">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Abreviatura</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaTiposComprobanteBody">
                            <tr>
                                <td colspan="5" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando tipos de comprobante...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenTiposComprobante" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaTiposComprobanteInferior">Mostrar</label>
                            <select id="registrosPorPaginaTiposComprobanteInferior" name="registrosPorPaginaTiposComprobanteInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionTiposComprobanteInferior" aria-label="Paginación inferior de tipos de comprobante"></div>
                    </div>
                </footer>
            </section>

            <!-- Modal crear/editar -->
            <div class="maintenance-modal" id="modalTipoComprobante" role="dialog" aria-modal="true" aria-labelledby="tituloModalTipoComprobante" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="tipo-comprobante"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalTipoComprobante">Nuevo tipo de comprobante</h2>
                            <p id="descripcionModalTipoComprobante">Completa los datos del tipo de comprobante.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalTipoComprobante" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formTipoComprobante" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioTipoComprobante" name="modo" value="crear">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioTipoComprobante" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="tipoComprobanteId">Código <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="tipoComprobanteId" name="tcp_id" maxlength="2" placeholder="Ej: 01" autocomplete="off" required>
                                <small class="maintenance-form__help" id="ayudaTipoComprobanteId">Máximo 2 caracteres. No se puede modificar después de creado.</small>
                                <small class="maintenance-form__error" id="errorTipoComprobanteId" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="tipoComprobanteNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="tipoComprobanteNombre" name="tcp_nombre" maxlength="255" placeholder="Ejemplo: Boleta de venta" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorTipoComprobanteNombre" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="tipoComprobanteAbreviatura">Abreviatura</label>
                                <input type="text" id="tipoComprobanteAbreviatura" name="tcp_abreviatura" maxlength="3" placeholder="Ej: B/V" autocomplete="off">
                                <small class="maintenance-form__error" id="errorTipoComprobanteAbreviatura" aria-live="polite"></small>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarTipoComprobante" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarTipoComprobante" title="Aceptar">
                                <i class="fa-solid fa-check" id="iconoBtnGuardarTipoComprobante" aria-hidden="true"></i>
                                <span id="textoBtnGuardarTipoComprobante">Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoTipoComprobante" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoTipoComprobante" aria-describedby="descripcionModalEstadoTipoComprobante" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-tipo-comprobante"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoTipoComprobante">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoTipoComprobante" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoTipoComprobante" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoTipoComprobante">¿Deseas cambiar el estado de este tipo de comprobante?</p>
                            <p class="maintenance-confirmation-help">El tipo de comprobante conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="tipoComprobanteEstadoId" value="">
                        <div class="maintenance-form-message" id="mensajeEstadoTipoComprobante" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoTipoComprobante" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoTipoComprobante">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoTipoComprobante">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal eliminar -->
            <div class="maintenance-modal" id="modalEliminarTipoComprobante" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarTipoComprobante" aria-describedby="descripcionModalEliminarTipoComprobante" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-tipo-comprobante"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarTipoComprobante">Eliminar tipo de comprobante</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarTipoComprobante" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarTipoComprobante">¿Deseas eliminar permanentemente este tipo de comprobante?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si no tiene comprobantes emitidos. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="tipoComprobanteEliminarId" value="">
                        <div class="maintenance-form-message" id="mensajeEliminarTipoComprobante" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarTipoComprobante" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarTipoComprobante">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarTipoComprobante">Eliminar</span>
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
<script src="<?= asset('/assets/js/pagos/administrar/tipo_comprobante.js') ?>"></script>

</body>
</html>
