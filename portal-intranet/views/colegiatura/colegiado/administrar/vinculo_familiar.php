<?php
// ==============================================================================
// VISTA: Tipo de Vínculo Familiar
// NOTA: Configuración y validación de permisos manejados por VinculoFamiliarController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Tipo de vínculo familiar</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-users'); ?>" aria-hidden="true"></i> Tipo de vínculo familiar</h1>
                        <p>Administra los tipos de parentesco utilizados por los familiares del colegiado.</p>
                    </div>

                    <?php if ($canCreateRegistro): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoVinculoFamiliar">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo vínculo</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de vínculos familiares">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarVinculoFamiliar">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarVinculoFamiliar" name="buscarVinculoFamiliar" placeholder="Buscar por descripción..." autocomplete="off" aria-label="Buscar vínculos familiares">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoVinculoFamiliar">Estado</label>
                        <select id="filtrarEstadoVinculoFamiliar" name="filtrarEstadoVinculoFamiliar" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosVinculoFamiliar">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-users'); ?>" aria-hidden="true"></i> Tipo de vínculo familiar</h2>
                            <p id="totalVinculosFamiliares">Consultando vínculos...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionVinculosFamiliaresSuperior" aria-label="Paginación superior de vínculos"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaVinculosFamiliares">Mostrar</label>
                                <select id="registrosPorPaginaVinculosFamiliares" name="registrosPorPaginaVinculosFamiliares" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--vinculo-familiar">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Descripción</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaVinculosFamiliaresBody">
                                <tr>
                                    <td colspan="4" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando vínculos...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenVinculosFamiliares" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaVinculosFamiliaresInferior">Mostrar</label>
                                <select id="registrosPorPaginaVinculosFamiliaresInferior" name="registrosPorPaginaVinculosFamiliaresInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionVinculosFamiliaresInferior" aria-label="Paginación inferior de vínculos"></div>
                        </div>
                    </footer>
                </section>

                <!-- Modal Crear/Editar -->
                <div class="maintenance-modal" id="modalVinculoFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalVinculoFamiliar" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="vinculo-familiar"></div>

                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalVinculoFamiliar">Nuevo vínculo</h2>
                                <p id="descripcionModalVinculoFamiliar">Completa los datos del vínculo familiar.</p>
                            </div>

                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalVinculoFamiliar" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formVinculoFamiliar" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioVinculoFamiliar" name="modo" value="crear">
                            <input type="hidden" id="vinculoFamiliarId" name="vf_id" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioVinculoFamiliar" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="vinculoFamiliarDescripcion">Descripción <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="vinculoFamiliarDescripcion" name="vf_descripcion" maxlength="100" placeholder="Ejemplo: Padre" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorVinculoFamiliarDescripcion" aria-live="polite"></small>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarVinculoFamiliar" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarVinculoFamiliar" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarVinculoFamiliar" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarVinculoFamiliar">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>

                <!-- Modal Cambiar Estado -->
                <div class="maintenance-modal" id="modalEstadoVinculoFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoVinculoFamiliar" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado-vinculo-familiar"></div>

                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstadoVinculoFamiliar">Cambiar estado</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>

                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoVinculoFamiliar" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconoModalEstadoVinculoFamiliar" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEstadoVinculoFamiliar">¿Deseas cambiar el estado de este vínculo?</p>
                                <p class="maintenance-confirmation-help" id="ayudaModalEstadoVinculoFamiliar">El vínculo puede volver a utilizarse posteriormente.</p>
                            </div>

                            <input type="hidden" id="vinculoFamiliarEstadoId" value="">
                            <input type="hidden" id="vinculoFamiliarNuevoEstado" value="">
                            <div class="maintenance-form-message" id="mensajeEstadoVinculoFamiliar" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoVinculoFamiliar" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoVinculoFamiliar">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEstadoVinculoFamiliar">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarVinculoFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarVinculoFamiliar" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-vinculo-familiar"></div>

                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarVinculoFamiliar">Eliminar vínculo</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>

                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarVinculoFamiliar" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarVinculoFamiliar">¿Deseas eliminar permanentemente este vínculo?</p>
                                <p class="maintenance-confirmation-help">La operación elimina la opción de parentesco y no se puede deshacer.</p>
                            </div>

                            <input type="hidden" id="vinculoFamiliarEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarVinculoFamiliar" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarVinculoFamiliar" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarVinculoFamiliar">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarVinculoFamiliar">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.vinculoFamiliarPermissions = {
            canCreate: <?= json_encode($canCreateRegistro ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/administrar/vinculo_familiar.js') ?>"></script>
</body>
</html>