<?php
// ==============================================================================
// VISTA: Requisitos
// NOTA: Configuración y validación de permisos manejados por RequisitoController.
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
                <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                    <a href="<?= e($basePath ?? '') . '/dashboard'; ?>">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Colegiatura</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Administrar</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Requisitos</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-list-check'); ?>" aria-hidden="true"></i> Requisitos</h1>
                        <p>Administra los requisitos documentarios para la colegiatura y trámites del colegio.</p>
                    </div>

                    <?php if ($canCreateRequisito): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoRequisito">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo requisito</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Filtros -->
                <section class="maintenance-filter-bar">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarRequisito">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarRequisito" placeholder="Buscar por nombre, app o abreviatura..." autocomplete="off">
                        </div>
                    </div>
                    <div class="maintenance-filter">
                        <label for="filtrarEstadoRequisito">Estado</label>
                        <select id="filtrarEstadoRequisito" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosRequisito">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <!-- Listado -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-list-check'); ?>" aria-hidden="true"></i> Requisitos registrados</h2>
                            <p id="totalRequisitos">Consultando requisitos...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionRequisitosSuperior" aria-label="Paginación superior de requisitos"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaRequisitos">Mostrar</label>
                                <select id="registrosPorPaginaRequisitos" name="registrosPorPaginaRequisitos" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--requisitos">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Nombre web</th>
                                    <th scope="col">Nombre app</th>
                                    <th scope="col">Abreviatura</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaRequisitosBody">
                                <tr>
                                    <td colspan="6" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando requisitos...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenRequisitos" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaRequisitosInferior">Mostrar</label>
                                <select id="registrosPorPaginaRequisitosInferior" name="registrosPorPaginaRequisitosInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionRequisitosInferior" aria-label="Paginación inferior de requisitos"></div>
                        </div>
                    </footer>
                </section>
            </main>
        </section>
    </div>

    <!-- Modal Formulario -->
    <div class="maintenance-modal" id="modalRequisito" role="dialog" aria-modal="true" aria-labelledby="tituloModalRequisito" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="requisito"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalRequisito">Nuevo requisito</h2>
                    <p>Ingresa la información del requisito documental.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalRequisito" aria-label="Cerrar formulario">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form id="formRequisito" class="maintenance-form" novalidate>
                <input type="hidden" id="modoFormularioRequisito" value="crear">
                <input type="hidden" id="requisitoId" value="">

                <div class="maintenance-modal__body">
                    <div id="mensajeFormularioRequisito" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="maintenance-form__group">
                        <label for="requisitoNombreWeb">Nombre web (descripción completa) <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="requisitoNombreWeb" name="req_nombre_web" maxlength="255" placeholder="Ej: Título original y copia legalizada..." autocomplete="off" required>
                        <small class="maintenance-form__error" id="errorRequisitoNombreWeb" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="requisitoNombreApp">Nombre app (resumen corto)</label>
                        <input type="text" id="requisitoNombreApp" name="req_nombre_app" maxlength="255" placeholder="Ej: Título profesional" autocomplete="off">
                    </div>

                    <div class="maintenance-form__group">
                        <label for="requisitoAbreviatura">Abreviatura / código <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="requisitoAbreviatura" name="req_abreviatura" maxlength="12" placeholder="Ej: TITULO-PROFE" autocomplete="off" required>
                        <small class="maintenance-form__error" id="errorRequisitoAbreviatura" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="requisitoCategoria">Aplica a</label>
                        <select id="requisitoCategoria" name="req_cat_id" data-cs-select>
                            <option value="">Todas las categorías</option>
                            <option value="1">Solo ordinarios (Art. 13)</option>
                            <option value="2">Solo transitorios (Art. 14)</option>
                        </select>
                    </div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarRequisito" title="Cancelar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarRequisito" title="Aceptar">
                        <i class="fa-solid fa-check" id="iconoBtnGuardarRequisito" aria-hidden="true"></i>
                        <span id="textoBtnGuardarRequisito">Aceptar</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Modal Cambiar Estado -->
    <div class="maintenance-modal" id="modalEstadoRequisito" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoRequisito" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="estado-requisito"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEstadoRequisito">Cambiar estado</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoRequisito" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon" id="iconoModalEstadoRequisito">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEstadoRequisito">
                        ¿Deseas cambiar el estado de este requisito?
                    </p>
                </div>
                <input type="hidden" id="requisitoEstadoId" value="">
                <div class="maintenance-form-message" id="mensajeEstadoRequisito" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoRequisito" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoRequisito">
                    <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEstadoRequisito">Confirmar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarRequisito" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarRequisito" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-requisito"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarRequisito">Eliminar requisito</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarRequisito" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarRequisito">¿Deseas eliminar este requisito de la lista?</p>
                    <p class="maintenance-confirmation-help">La operación solo se realizará si no está asignado a ningún colegiado. Esta acción no se puede deshacer.</p>
                </div>
                <input type="hidden" id="requisitoEliminarId" value="">
                <div class="maintenance-form-message" id="mensajeEliminarRequisito" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarRequisito" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarRequisito">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEliminarRequisito">Eliminar</span>
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.requisitosPermissions = {
            canCreate: <?= json_encode($canCreateRequisito ?? false); ?>,
            canEdit: <?= json_encode($canEditRequisito ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoRequisito ?? false); ?>,
            canDelete: <?= json_encode($canDeleteRequisito ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/administrar/requisitos.js') ?>"></script>
</body>
</html>