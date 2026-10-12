<?php
// ==============================================================================
// VISTA: Aseguradoras
// NOTA: Configuración y validación de permisos manejados por AseguradoraController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Aseguradora</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-shield-halved'); ?>" aria-hidden="true"></i> Aseguradora</h1>
                        <p>Gestiona las empresas aseguradoras del colegio y sus colegiados.</p>
                    </div>

                    <?php if ($canCreateAseguradora): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevaAseguradora">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nueva aseguradora</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de aseguradoras">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarAseguradora">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarAseguradora" name="buscarAseguradora" placeholder="Buscar por nombre o abreviatura..." autocomplete="off" aria-label="Buscar aseguradoras">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoAseguradora">Estado</label>
                        <select id="filtrarEstadoAseguradora" name="filtrarEstadoAseguradora" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosAseguradora">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-shield-halved'); ?>" aria-hidden="true"></i> Aseguradoras registradas</h2>
                            <p id="totalAseguradoras">Consultando aseguradoras...</p>
                        </div>
                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionAseguradorasSuperior" aria-label="Paginación superior de aseguradoras"></div>
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaAseguradoras">Mostrar</label>
                                <select id="registrosPorPaginaAseguradoras" name="registrosPorPaginaAseguradoras" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--categorias">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Abreviatura</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaAseguradorasBody">
                                <tr>
                                    <td colspan="5" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando aseguradoras...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenAseguradoras" class="maintenance-list-summary">Cargando registros...</span>
                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaAseguradorasInferior">Mostrar</label>
                                <select id="registrosPorPaginaAseguradorasInferior" name="registrosPorPaginaAseguradorasInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                            <div class="maintenance-pagination" id="paginacionAseguradorasInferior" aria-label="Paginación inferior de aseguradoras"></div>
                        </div>
                    </footer>
                </section>

                <!-- Modal Crear/Editar -->
                <div class="maintenance-modal" id="modalAseguradora" role="dialog" aria-modal="true" aria-labelledby="tituloModalAseguradora" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="aseguradora"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalAseguradora">Nueva aseguradora</h2>
                                <p id="descripcionModalAseguradora">Disponible al registrar colegiados.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalAseguradora" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>
                        <form id="formAseguradora" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioAseguradora" name="modo" value="crear">
                            <input type="hidden" id="aseguradoraId" name="aseg_id" value="">
                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioAseguradora" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>
                                <div class="maintenance-form__group">
                                    <label for="aseguradoraNombre">Nombre de la aseguradora <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="aseguradoraNombre" name="aseg_nombre" maxlength="255" placeholder="Ej: Rímac Seguros" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorAseguradoraNombre" aria-live="polite"></small>
                                </div>
                                <div class="maintenance-form__group">
                                    <label for="aseguradoraAbreviatura">Abreviatura</label>
                                    <input type="text" id="aseguradoraAbreviatura" name="aseg_abreviatura" maxlength="50" placeholder="Ej: RÍMAC" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorAseguradoraAbreviatura" aria-live="polite"></small>
                                </div>
                                <div class="maintenance-form__group maintenance-form__group--switch">
                                    <label for="aseguradoraEstado">
                                        Estado activo
                                        <small class="maintenance-form__help">La aseguradora aparece al registrar colegiados.</small>
                                    </label>
                                    <label class="maintenance-switch">
                                        <input type="checkbox" id="aseguradoraEstado" checked>
                                        <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                    </label>
                                </div>
                            </div>
                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarAseguradora" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarAseguradora" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarAseguradora" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarAseguradora">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>

                <!-- Modal Cambiar Estado -->
                <div class="maintenance-modal" id="modalEstadoAseguradora" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoAseguradora" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado-aseguradora"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstadoAseguradora">Cambiar estado</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoAseguradora" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>
                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconoModalEstadoAseguradora" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>
                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEstadoAseguradora">¿Deseas cambiar el estado de esta aseguradora?</p>
                                <p class="maintenance-confirmation-help" id="ayudaModalEstadoAseguradora">La aseguradora conservará sus relaciones existentes.</p>
                            </div>
                            <input type="hidden" id="aseguradoraEstadoId" value="">
                            <input type="hidden" id="aseguradoraNuevoEstado" value="">
                            <div class="maintenance-form-message" id="mensajeEstadoAseguradora" role="alert" aria-live="assertive" hidden></div>
                        </div>
                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoAseguradora" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoAseguradora">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEstadoAseguradora">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarAseguradora" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarAseguradora" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-aseguradora"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarAseguradora">Eliminar aseguradora</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarAseguradora" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>
                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>
                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarAseguradora">¿Deseas eliminar permanentemente esta aseguradora?</p>
                                <p class="maintenance-confirmation-help">La operación solo se realizará si la aseguradora no está asignada a ningún colegiado. Esta acción no se puede deshacer.</p>
                            </div>
                            <input type="hidden" id="aseguradoraEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarAseguradora" role="alert" aria-live="assertive" hidden></div>
                        </div>
                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarAseguradora" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarAseguradora">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarAseguradora">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>

            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.aseguradoraPermissions = {
            canCreate: <?= json_encode($canCreateAseguradora ?? false); ?>,
            canEdit: <?= json_encode($canEditAseguradora ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoAseguradora ?? false); ?>,
            canDelete: <?= json_encode($canDeleteAseguradora ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/administrar/aseguradora.js') ?>"></script>
</body>

</html>