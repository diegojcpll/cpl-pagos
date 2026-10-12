<?php
// ==============================================================================
// VISTA: Tipo de trámites
// NOTA: Configuración y validación de permisos manejados por TipoTramiteController.
// ==============================================================================
?>
<!DOCTYPE html>
<html lang="es">
<?php require VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <?php require VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">

        <?php require VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page page">

                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e($basePath); ?>/dashboard">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Tipo de trámites</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-list-check'); ?>" aria-hidden="true"></i> Tipo de trámites</h1>
                        <p>Administra los tipos de trámite disponibles para los usuarios.</p>
                    </div>

                    <?php if ($canCreateTipoTramite): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoTipoTramite">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo tipo</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Filtros -->
                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de tipos de trámite">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarTipoTramite">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarTipoTramite" name="buscarTipoTramite" placeholder="Buscar por grupo o nombre del trámite..." autocomplete="off" aria-label="Buscar tipos de trámite">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoTipoTramite">Estado</label>
                        <select id="filtrarEstadoTipoTramite" name="filtrarEstadoTipoTramite" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosTipoTramite">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <!-- Listado -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-list-check'); ?>" aria-hidden="true"></i> Tipos de trámite registrados</h2>
                            <p id="totalTiposTramite">Consultando tipos de trámite...</p>
                        </div>
                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionTiposTramiteSuperior" aria-label="Paginación superior de tipos de trámite"></div>
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaTiposTramite">Mostrar</label>
                                <select id="registrosPorPaginaTiposTramite" name="registrosPorPaginaTiposTramite" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--tipo-tramites">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Grupo</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col" class="column-money">Monto</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Fecha creación</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaTiposTramiteBody">
                                <tr>
                                    <td colspan="7" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando tipos de trámite...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenTiposTramite" class="maintenance-list-summary">Cargando registros...</span>
                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaTiposTramiteInferior">Mostrar</label>
                                <select id="registrosPorPaginaTiposTramiteInferior" name="registrosPorPaginaTiposTramiteInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                            <div class="maintenance-pagination" id="paginacionTiposTramiteInferior" aria-label="Paginación inferior de tipos de trámite"></div>
                        </div>
                    </footer>
                </section>

                <!-- Modal Crear/Editar -->
                <div class="maintenance-modal" id="modalTipoTramite" role="dialog" aria-modal="true" aria-labelledby="tituloModalTipoTramite" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="tipo-tramite"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalTipoTramite">Nuevo tipo de trámite</h2>
                                <p id="descripcionModalTipoTramite">Completa los datos del tipo de trámite.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalTipoTramite" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>
                        <form id="formTipoTramite" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioTipoTramite" name="modo" value="crear">
                            <input type="hidden" id="tipoTramiteId" name="tit_id" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioTipoTramite" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="tipoTramiteNombre">Nombre del trámite <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="tipoTramiteNombre" name="tit_nombre" maxlength="255" placeholder="Ejemplo: Certificado de habilidad" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorTipoTramiteNombre" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="tipoTramiteGrupo">Grupo</label>
                                        <input type="text" id="tipoTramiteGrupo" name="tit_grupo" maxlength="50" placeholder="Ejemplo: tramites" autocomplete="off">
                                        <small class="maintenance-form__error" id="errorTipoTramiteGrupo" aria-live="polite"></small>
                                    </div>
                                    <div class="maintenance-form__group">
                                        <label for="tipoTramiteMonto">Monto (S/)</label>
                                        <input type="number" id="tipoTramiteMonto" name="tit_monto" min="0" step="0.01" value="0.00">
                                        <small class="maintenance-form__error" id="errorTipoTramiteMonto" aria-live="polite"></small>
                                    </div>
                                </div>
                            </div>
                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarTipoTramite" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarTipoTramite" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarTipoTramite" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarTipoTramite">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>

                <!-- Modal Cambiar Estado -->
                <div class="maintenance-modal" id="modalEstadoTipoTramite" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoTipoTramite" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado-tipo-tramite"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstadoTipoTramite">Cambiar estado</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoTipoTramite" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>
                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconoModalEstadoTipoTramite" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>
                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEstadoTipoTramite">¿Deseas cambiar el estado de este tipo de trámite?</p>
                                <p class="maintenance-confirmation-help" id="ayudaModalEstadoTipoTramite">El tipo de trámite conservará sus relaciones existentes.</p>
                            </div>
                            <input type="hidden" id="tipoTramiteEstadoId" value="">
                            <input type="hidden" id="tipoTramiteNuevoEstado" value="">
                            <div class="maintenance-form-message" id="mensajeEstadoTipoTramite" role="alert" aria-live="assertive" hidden></div>
                        </div>
                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoTipoTramite" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoTipoTramite">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEstadoTipoTramite">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarTipoTramite" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarTipoTramite" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-tipo-tramite"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarTipoTramite">Eliminar tipo de trámite</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarTipoTramite" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>
                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>
                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarTipoTramite">¿Deseas eliminar permanentemente este tipo de trámite?</p>
                                <p class="maintenance-confirmation-help">La operación solo se realizará si el tipo de trámite no tiene trámites registrados. Esta acción no se puede deshacer.</p>
                            </div>
                            <input type="hidden" id="tipoTramiteEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarTipoTramite" role="alert" aria-live="assertive" hidden></div>
                        </div>
                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarTipoTramite" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarTipoTramite">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarTipoTramite">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>

            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.tipoTramitesPermissions = {
            canCreate: <?= json_encode($canCreateTipoTramite ?? false); ?>,
            canEdit: <?= json_encode($canEditTipoTramite ?? false); ?>,
            canDisable: <?= json_encode($canDisableTipoTramite ?? false); ?>,
            canDelete: <?= json_encode($canDeleteTipoTramite ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/gestion_operativa/tipo_tramites.js') ?>"></script>
</body>
</html>