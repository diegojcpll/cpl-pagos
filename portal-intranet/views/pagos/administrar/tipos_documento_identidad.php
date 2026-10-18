<?php

declare(strict_types=1);


$canCreateTipoDocumento = hasPermission('tipo_documento_identidad', 'create');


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
                <span class="admin-breadcrumb__current" aria-current="page">Tipo de documento de identidad</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tipo de documento de identidad</h1>
                    <p>Administra los tipos de documento según el catálogo N.° 06 de SUNAT.</p>
                </div>

                <?php if ($canCreateTipoDocumento): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoTipoDocumento">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo tipo de documento</span>
                    </button>
                <?php endif; ?>
            </div>

            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de tipos de documento">
                <div class="maintenance-filter maintenance-filter--busqueda">
                    <label for="buscarTipoDocumento">Búsqueda</label>
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarTipoDocumento" name="buscarTipoDocumento" placeholder="Buscar por código, nombre o abreviatura..." autocomplete="off" aria-label="Buscar tipos de documento">
                    </div>
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoTipoDocumento">Estado</label>
                    <select id="filtrarEstadoTipoDocumento" name="filtrarEstadoTipoDocumento" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosTipoDocumento">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tipos de documento registrados</h2>
                        <p id="totalTiposDocumento">Consultando tipos de documento...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionTiposDocumentoSuperior" aria-label="Paginación superior de tipos de documento"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaTiposDocumento">Mostrar</label>
                            <select id="registrosPorPaginaTiposDocumento" name="registrosPorPaginaTiposDocumento" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--tipos-documento">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Abreviatura</th>
                                <th scope="col">Largo</th>
                                <th scope="col">Caracteres</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaTiposDocumentoBody">
                            <tr>
                                <td colspan="7" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando tipos de documento...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenTiposDocumento" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaTiposDocumentoInferior">Mostrar</label>
                            <select id="registrosPorPaginaTiposDocumentoInferior" name="registrosPorPaginaTiposDocumentoInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionTiposDocumentoInferior" aria-label="Paginación inferior de tipos de documento"></div>
                    </div>
                </footer>
            </section>

            <!-- Modal crear/editar -->
            <div class="maintenance-modal" id="modalTipoDocumento" role="dialog" aria-modal="true" aria-labelledby="tituloModalTipoDocumento" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="tipo-documento"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalTipoDocumento">Nuevo tipo de documento</h2>
                            <p id="descripcionModalTipoDocumento">Completa los datos del tipo de documento.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalTipoDocumento" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formTipoDocumento" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioTipoDocumento" name="modo" value="crear">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioTipoDocumento" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__grid">
                                <div class="maintenance-form__group">
                                    <label for="tipoDocumentoId">Código SUNAT <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="tipoDocumentoId" name="tipo_dociden_id" maxlength="1" placeholder="Ej: 1" autocomplete="off" required>
                                    <small class="maintenance-form__help" id="ayudaTipoDocumentoId">Catálogo N.° 06 de SUNAT. No se puede modificar.</small>
                                    <small class="maintenance-form__error" id="errorTipoDocumentoId" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="tipoDocumentoAbreviatura">Abreviatura</label>
                                    <input type="text" id="tipoDocumentoAbreviatura" name="tipo_dociden_abreviatura" maxlength="3" placeholder="Ej: DNI" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorTipoDocumentoAbreviatura" aria-live="polite"></small>
                                </div>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="tipoDocumentoNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="tipoDocumentoNombre" name="tipo_dociden_nombre" maxlength="255" placeholder="Ejemplo: Documento nacional de identidad" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorTipoDocumentoNombre" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__grid">
                                <div class="maintenance-form__group">
                                    <label for="tipoDocumentoMin">Largo mínimo <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="number" id="tipoDocumentoMin" name="tipo_dociden_long_min" min="1" max="20" step="1" required>
                                    <small class="maintenance-form__error" id="errorTipoDocumentoMin" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="tipoDocumentoMax">Largo máximo <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="number" id="tipoDocumentoMax" name="tipo_dociden_long_max" min="1" max="20" step="1" required>
                                    <small class="maintenance-form__error" id="errorTipoDocumentoMax" aria-live="polite"></small>
                                </div>
                            </div>

                            <div class="maintenance-form__group maintenance-form__group--switch">
                                <label for="tipoDocumentoSoloNumeros">
                                    Solo números
                                    <small class="maintenance-form__help">Apagado: admite letras y números.</small>
                                </label>
                                <label class="maintenance-switch">
                                    <input type="checkbox" id="tipoDocumentoSoloNumeros" name="tipo_dociden_solo_numeros">
                                    <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarTipoDocumento" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarTipoDocumento" title="Aceptar">
                                <i class="fa-solid fa-check" id="iconoBtnGuardarTipoDocumento" aria-hidden="true"></i>
                                <span id="textoBtnGuardarTipoDocumento">Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoTipoDocumento" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoTipoDocumento" aria-describedby="descripcionModalEstadoTipoDocumento" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-tipo-documento"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoTipoDocumento">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoTipoDocumento" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoTipoDocumento" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoTipoDocumento">¿Deseas cambiar el estado de este tipo de documento?</p>
                            <p class="maintenance-confirmation-help">El tipo de documento conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="tipoDocumentoEstadoId" value="">
                        <div class="maintenance-form-message" id="mensajeEstadoTipoDocumento" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoTipoDocumento" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoTipoDocumento">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoTipoDocumento">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal eliminar -->
            <div class="maintenance-modal" id="modalEliminarTipoDocumento" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarTipoDocumento" aria-describedby="descripcionModalEliminarTipoDocumento" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-tipo-documento"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarTipoDocumento">Eliminar tipo de documento</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarTipoDocumento" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarTipoDocumento">¿Deseas eliminar permanentemente este tipo de documento?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si no está en uso por ninguna persona ni familiar. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="tipoDocumentoEliminarId" value="">
                        <div class="maintenance-form-message" id="mensajeEliminarTipoDocumento" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarTipoDocumento" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarTipoDocumento">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarTipoDocumento">Eliminar</span>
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
<script src="<?= asset('/assets/js/pagos/administrar/tipo_documento_identidad.js') ?>"></script>

</body>
</html>
