<?php
// ==============================================================================
// VISTA: Tipo de Situación Laboral
// NOTA: Configuración y validación de permisos manejados por SituacionLaboralController.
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
                    <span>Colegiado</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Administrar</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Tipo de situación laboral</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-briefcase'); ?>" aria-hidden="true"></i> Tipo de situación laboral</h1>
                        <p>Administra los situaciones laborales asignables a los colegiados.</p>
                    </div>

                    <?php if ($canCreateSituacionLaboral): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevaSituacionLaboral">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo situación laboral</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de situaciones laborales">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarSituacionLaboral">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarSituacionLaboral" name="buscarSituacionLaboral" placeholder="Buscar por nombre..." autocomplete="off" aria-label="Buscar situaciones laborales">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarSituacionLaboral">Estado</label>
                        <select id="filtrarSituacionLaboral" name="filtrarSituacionLaboral" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosSituacionesLaborales">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-briefcase'); ?>" aria-hidden="true"></i> Tipo de situación laboral</h2>
                            <p id="totalSituacionesLaborales">Consultando situaciones laborales...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionSituacionesLaboralesSuperior" aria-label="Paginación superior de situaciones laborales"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaSituacionesLaborales">Mostrar</label>
                                <select id="registrosPorPaginaSituacionesLaborales" name="registrosPorPaginaSituacionesLaborales" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--situaciones-laborales">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaSituacionesLaboralesBody">
                                <tr>
                                    <td colspan="4" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando situaciones laborales...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenSituacionesLaborales" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaSituacionesLaboralesInferior">Mostrar</label>
                                <select id="registrosPorPaginaSituacionesLaboralesInferior" name="registrosPorPaginaSituacionesLaboralesInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionSituacionesLaboralesInferior" aria-label="Paginación inferior de situaciones laborales"></div>
                        </div>
                    </footer>
                </section>

                <!-- Modal Crear/Editar -->
                <div class="maintenance-modal" id="modalSituacionLaboral" role="dialog" aria-modal="true" aria-labelledby="tituloModalSituacionLaboral" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="categoria"></div>

                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalSituacionLaboral">Nuevo situación laboral</h2>
                                <p id="descripcionModalSituacionLaboral">Completa los datos del situación laboral.</p>
                            </div>

                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalSituacionLaboral" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formSituacionLaboral" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioSituacionLaboral" name="modo" value="crear">
                            <input type="hidden" id="situacionLaboralId" name="sl_id" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioSituacionLaboral" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="situacionLaboralNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="situacionLaboralNombre" name="sl_nombre" maxlength="255" placeholder="Ejemplo: Dependiente" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorsituacionLaboralNombre" aria-live="polite"></small>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarSituacionLaboral" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarSituacionLaboral" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarSituacionLaboral" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarSituacionLaboral">Aceptar</span>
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

                            <input type="hidden" id="situacionLaboralEstadoId" value="">
                            <input type="hidden" id="situacionLaboralNuevoEstado" value="">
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
                <div class="maintenance-modal" id="modalEliminarSituacionLaboral" role="dialog" aria-modal="true" aria-labelledby="titulomodalEliminarSituacionLaboral" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-categoria"></div>

                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="titulomodalEliminarSituacionLaboral">Eliminar categoría</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>

                            <button type="button" class="maintenance-modal__close" id="btnCerrarmodalEliminarSituacionLaboral" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionmodalEliminarSituacionLaboral">¿Deseas eliminar permanentemente esta categoría?</p>
                                <p class="maintenance-confirmation-help">La operación solo se realizará si la categoría no está asignada a ningún colegiado. Esta acción no se puede deshacer.</p>
                            </div>

                            <input type="hidden" id="situacionLaboralEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarSituacionLaboral" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarSituacionLaboral" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarSituacionLaboral">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textobtnConfirmarEliminarSituacionLaboral">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.situacionLaboralPermissions = {
            canCreate: <?= json_encode($canCreateSituacionLaboral ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/administrar/situaciones_laborales.js') ?>"></script>
</body>
</html>