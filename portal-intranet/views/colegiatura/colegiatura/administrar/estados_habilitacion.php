<?php
// ==============================================================================
// VISTA: Estado de Habilitación
// NOTA: Configuración y validación de permisos manejados por EstadoHabilitacionController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Estado de habilitación</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-circle-check'); ?>" aria-hidden="true"></i> Estado de habilitación</h1>
                        <p>Administra los estados de habilitación asignables a los colegiados.</p>
                    </div>

                    <?php if ($canCreateEstadoHabilitacion): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoEstadoHabilitacion">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo estado</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de estados de habilitación">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarEstadoHabilitacion">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarEstadoHabilitacion" name="buscarEstadoHabilitacion" placeholder="Buscar por nombre o abreviatura..." autocomplete="off" aria-label="Buscar estados de habilitación">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoHabilitacion">Estado</label>
                        <select id="filtrarEstadoHabilitacion" name="filtrarEstadoHabilitacion" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosEstadosHabilitacion">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-circle-check'); ?>" aria-hidden="true"></i> Estados de habilitación registrados</h2>
                            <p id="totalEstadosHabilitacion">Consultando estados de habilitación...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionEstadosHabilitacionSuperior" aria-label="Paginación superior de estados de habilitación"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaEstadosHabilitacion">Mostrar</label>
                                <select id="registrosPorPaginaEstadosHabilitacion" name="registrosPorPaginaEstadosHabilitacion" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--estados-habilitacion">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Abreviatura</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaEstadosHabilitacionBody">
                                <tr>
                                    <td colspan="5" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando estados de habilitación...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenEstadosHabilitacion" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaEstadosHabilitacionInferior">Mostrar</label>
                                <select id="registrosPorPaginaEstadosHabilitacionInferior" name="registrosPorPaginaEstadosHabilitacionInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionEstadosHabilitacionInferior" aria-label="Paginación inferior de estados de habilitación"></div>
                        </div>
                    </footer>
                </section>

                <!-- Modal Crear/Editar -->
                <div class="maintenance-modal" id="modalEstadoHabilitacion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoHabilitacion" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="categoria"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstadoHabilitacion">Nuevo estado de habilitación</h2>
                                <p id="descripcionModalEstadoHabilitacion">Completa los datos del estado de habilitación.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoHabilitacion" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formEstadoHabilitacion" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioEstadoHabilitacion" name="modo" value="crear">
                            <input type="hidden" id="estadoHabilitacionId" name="esthab_id" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioEstadoHabilitacion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="estadoHabilitacionNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="estadoHabilitacionNombre" name="esthab_nombre" maxlength="255" placeholder="Ejemplo: Habilitado" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorestadoHabilitacionNombre" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="estadoHabilitacionAbreviatura">Abreviatura <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="estadoHabilitacionAbreviatura" name="esthab_abreviatura" maxlength="3" placeholder="Ejemplo: HAB" autocomplete="off" required>
                                    <small class="maintenance-form__help">Ingresa exactamente tres letras.</small>
                                    <small class="maintenance-form__error" id="errorestadoHabilitacionAbreviatura" aria-live="polite"></small>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoHabilitacion" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarEstadoHabilitacion" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarEstadoHabilitacion" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarEstadoHabilitacion">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>

                <!-- Modal Cambiar Estado -->
                <div class="maintenance-modal" id="modalEstadoRegistroHabilitacion" role="dialog" aria-modal="true" aria-labelledby="titulomodalEstadoRegistroHabilitacion" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado-categoria"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="titulomodalEstadoRegistroHabilitacion">Cambiar estado</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarmodalEstadoRegistroHabilitacion" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconomodalEstadoRegistroHabilitacion" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionmodalEstadoRegistroHabilitacion">¿Deseas cambiar el estado de esta categoría?</p>
                                <p class="maintenance-confirmation-help" id="ayudamodalEstadoRegistroHabilitacion">La categoría conservará sus relaciones existentes.</p>
                            </div>

                            <input type="hidden" id="estadoHabilitacionEstadoId" value="">
                            <input type="hidden" id="estadoHabilitacionNuevoEstado" value="">
                            <div class="maintenance-form-message" id="mensajeEstadoRegistroHabilitacion" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoRegistroHabilitacion" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoRegistroHabilitacion">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                <span id="textobtnConfirmarEstadoRegistroHabilitacion">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarEstadoHabilitacion" role="dialog" aria-modal="true" aria-labelledby="titulomodalEliminarEstadoHabilitacion" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-categoria"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="titulomodalEliminarEstadoHabilitacion">Eliminar categoría</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarmodalEliminarEstadoHabilitacion" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionmodalEliminarEstadoHabilitacion">¿Deseas eliminar permanentemente esta categoría?</p>
                                <p class="maintenance-confirmation-help">La operación solo se realizará si la categoría no está asignada a ningún colegiado. Esta acción no se puede deshacer.</p>
                            </div>

                            <input type="hidden" id="estadoHabilitacionEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarEstadoHabilitacion" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarEstadoHabilitacion" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarEstadoHabilitacion">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textobtnConfirmarEliminarEstadoHabilitacion">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.estadoHabilitacionPermissions = {
            canCreate: <?= json_encode($canCreateEstadoHabilitacion ?? false); ?>,
            canEdit: <?= json_encode($canEditEstadoHabilitacion ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoEstadoHabilitacion ?? false); ?>,
            canDelete: <?= json_encode($canDeleteEstadoHabilitacion ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/administrar/estados_habilitacion.js') ?>"></script>
</body>
</html>