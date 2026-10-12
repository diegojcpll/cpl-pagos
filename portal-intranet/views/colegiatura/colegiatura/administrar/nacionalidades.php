<?php
// ==============================================================================
// VISTA: Nacionalidades
// NOTA: Configuración y validación de permisos manejados por NacionalidadController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Nacionalidades</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-globe'); ?>" aria-hidden="true"></i> Nacionalidades</h1>
                        <p>Administra el catálogo de nacionalidades disponible para las personas registradas.</p>
                    </div>

                    <?php if ($canCreateNacionalidad): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevaNacionalidad">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nueva nacionalidad</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de nacionalidades">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarNacionalidad">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarNacionalidad" name="buscarNacionalidad" placeholder="Buscar por código o nombre..." autocomplete="off" aria-label="Buscar nacionalidades">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoNacionalidad">Estado</label>
                        <select id="filtrarEstadoNacionalidad" name="filtrarEstadoNacionalidad" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosNacionalidad">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-globe'); ?>" aria-hidden="true"></i> Nacionalidades registradas</h2>
                            <p id="totalNacionalidades">Consultando nacionalidades...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionNacionalidadesSuperior" aria-label="Paginación superior de nacionalidades"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaNacionalidades">Mostrar</label>
                                <select id="registrosPorPaginaNacionalidades" name="registrosPorPaginaNacionalidades" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--nacionalidades">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">Código</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Abrev. 3 dígitos</th>
                                    <th scope="col">Abrev. 2 dígitos</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaNacionalidadesBody">
                                <tr>
                                    <td colspan="6" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando nacionalidades...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenNacionalidades" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaNacionalidadesInferior">Mostrar</label>
                                <select id="registrosPorPaginaNacionalidadesInferior" name="registrosPorPaginaNacionalidadesInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionNacionalidadesInferior" aria-label="Paginación inferior de nacionalidades"></div>
                        </div>
                    </footer>
                </section>

                <!-- Modal Crear/Editar -->
                <div class="maintenance-modal" id="modalNacionalidad" role="dialog" aria-modal="true" aria-labelledby="tituloModalNacionalidad" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="nacionalidad"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalNacionalidad">Nueva nacionalidad</h2>
                                <p id="descripcionModalNacionalidad">Completa los datos de la nacionalidad.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalNacionalidad" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formNacionalidad" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioNacionalidad" name="modo" value="crear">
                            <input type="hidden" id="nacionalidadNombreOriginal" name="nac_nombre_original" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioNacionalidad" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="form-grid">
                                    <div class="maintenance-form__group">
                                        <label for="nacionalidadId">Código <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="text" id="nacionalidadId" name="nac_id" maxlength="3" inputmode="numeric" placeholder="Ejemplo: 604" autocomplete="off" required>
                                        <small class="maintenance-form__help">Código numérico ISO 3166-1 de tres dígitos.</small>
                                        <small class="maintenance-form__error" id="errorNacionalidadId" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="nacionalidadNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="text" id="nacionalidadNombre" name="nac_nombre" maxlength="255" placeholder="Ejemplo: Perú" autocomplete="off" required>
                                        <small class="maintenance-form__error" id="errorNacionalidadNombre" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="nacionalidadAbrev3">Abreviatura de 3 dígitos</label>
                                        <input type="text" id="nacionalidadAbrev3" name="nac_abrev_3_dig" maxlength="3" placeholder="Ejemplo: PER" autocomplete="off">
                                        <small class="maintenance-form__error" id="errorNacionalidadAbrev3" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="nacionalidadAbrev2">Abreviatura de 2 dígitos</label>
                                        <input type="text" id="nacionalidadAbrev2" name="nac_abrev_2_dig" maxlength="2" placeholder="Ejemplo: PE" autocomplete="off">
                                        <small class="maintenance-form__error" id="errorNacionalidadAbrev2" aria-live="polite"></small>
                                    </div>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarNacionalidad" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarNacionalidad" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarNacionalidad" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarNacionalidad">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>

                <!-- Modal Cambiar Estado -->
                <div class="maintenance-modal" id="modalEstadoNacionalidad" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoNacionalidad" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado-nacionalidad"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstadoNacionalidad">Cambiar estado</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoNacionalidad" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconoModalEstadoNacionalidad" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEstadoNacionalidad">¿Deseas cambiar el estado de esta nacionalidad?</p>
                                <p class="maintenance-confirmation-help" id="ayudaModalEstadoNacionalidad">La nacionalidad conservará sus relaciones existentes.</p>
                            </div>

                            <input type="hidden" id="nacionalidadEstadoNombre" value="">
                            <div class="maintenance-form-message" id="mensajeEstadoNacionalidad" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoNacionalidad" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoNacionalidad">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarNacionalidad">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarNacionalidad" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarNacionalidad" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-nacionalidad"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarNacionalidad">Eliminar nacionalidad</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarNacionalidad" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarNacionalidad">¿Deseas eliminar permanentemente esta nacionalidad?</p>
                                <p class="maintenance-confirmation-help">La operación solo se realizará si la nacionalidad no está asignada a ningún colegiado ni trámite. Esta acción no se puede deshacer.</p>
                            </div>

                            <input type="hidden" id="nacionalidadEliminarNombre" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarNacionalidad" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarNacionalidad" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarNacionalidad">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarNacionalidad">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.nacionalidadesPermissions = {
            canCreate: <?= json_encode($canCreateNacionalidad ?? false); ?>,
            canEdit: <?= json_encode($canEditNacionalidad ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoNacionalidad ?? false); ?>,
            canDelete: <?= json_encode($canDeleteNacionalidad ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/administrar/nacionalidades.js') ?>"></script>
</body>
</html>