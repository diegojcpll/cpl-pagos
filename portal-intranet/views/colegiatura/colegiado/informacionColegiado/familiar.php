<?php
// ==============================================================================
// VISTA: Familiares del Colegiado
// NOTA: Configuración y validación de permisos manejados por FamiliarController.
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
                    <span>Información del colegiado</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Familiares</span>
                </nav>

                <!-- VISTA 1: LISTA DE COLEGIADOS -->
                <div id="vistaColegiados">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-users'); ?>" aria-hidden="true"></i> Familiares</h1>
                            <p>Selecciona un colegiado para consultar o registrar sus vínculos familiares.</p>
                        </div>
                    </div>

                    <section class="maintenance-filter-bar">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarColegiado">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarColegiado" placeholder="Buscar por Nº de colegiatura o nombres..." autocomplete="off">
                            </div>
                        </div>
                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-users'); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
                                <p id="totalColegiados">Consultando registros...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionColegiadosSuperior" aria-label="Paginación superior de colegiados"></div>

                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaColegiados">Mostrar</label>
                                    <select id="registrosPorPaginaColegiados" name="registrosPorPaginaColegiados" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--familiares-colegiados">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Nombres y apellidos</th>
                                        <th scope="col">Nº de colegiatura</th>
                                        <th scope="col" class="column-actions">Familiares</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaColegiadosBody">
                                    <tr>
                                        <td colspan="4" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando colegiados...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenColegiados" class="maintenance-list-summary">Cargando registros...</span>

                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaColegiadosInferior">Mostrar</label>
                                    <select id="registrosPorPaginaColegiadosInferior" name="registrosPorPaginaColegiadosInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>

                                <div class="maintenance-pagination" id="paginacionColegiadosInferior" aria-label="Paginación inferior de colegiados"></div>
                            </div>
                        </footer>
                    </section>
                </div>

                <!-- VISTA 2: FAMILIARES DEL COLEGIADO -->
                <div id="vistaFamiliaresColegiado" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1 id="tituloColegiadoSeleccionado"><i class="fa-solid fa-people-roof" aria-hidden="true"></i> Familiares del colegiado</h1>
                            <p id="subtituloColegiadoSeleccionado">Nº de colegiatura: -</p>
                        </div>
                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverColegiados">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver a colegiados</span>
                            </button>
                            <?php if ($canCreateFamiliar): ?>
                                <button type="button" class="maintenance-primary-button" id="btnNuevoFamiliar">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                    <span>Nuevo familiar</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-users'); ?>" aria-hidden="true"></i> Familiares registrados</h2>
                                <p id="totalDetalleFamiliares">Consultando familiares...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionFamiliaresSuperior" aria-label="Paginación superior de familiares"></div>

                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaFamiliares">Mostrar</label>
                                    <select id="registrosPorPaginaFamiliares" name="registrosPorPaginaFamiliares" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--familiares-detalle">
                                <thead>
                                    <tr>
                                        <th scope="col">Nombre completo</th>
                                        <th scope="col">Documento</th>
                                        <th scope="col">Vínculo</th>
                                        <th scope="col">Contacto</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaDetalleFamiliaresBody">
                                    <tr>
                                        <td colspan="6" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando detalle...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenDetalleFamiliares" class="maintenance-list-summary">Cargando registros...</span>

                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaFamiliaresInferior">Mostrar</label>
                                    <select id="registrosPorPaginaFamiliaresInferior" name="registrosPorPaginaFamiliaresInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>

                                <div class="maintenance-pagination" id="paginacionFamiliaresInferior" aria-label="Paginación inferior de familiares"></div>
                            </div>
                        </footer>
                    </section>
                </div>
            </main>
        </section>
    </div>

    <!-- Modal Formulario -->
    <div class="maintenance-modal" id="modalFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalFamiliar" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="familiar"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalFamiliar">Nuevo familiar</h2>
                    <p id="subtituloModalFamiliar">Completa los datos del familiar.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalFamiliar" aria-label="Cerrar formulario">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form id="formFamiliar" class="maintenance-form" novalidate>
                <input type="hidden" id="familiarFamId" value="">
                <input type="hidden" id="familiarColId" value="">

                <div class="maintenance-modal__body">
                    <div id="mensajeFormularioFamiliar" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="maintenance-form__grid">
                        <div class="maintenance-form__group">
                            <label for="familiarNombre">Nombre completo <span class="maintenance-form__required">*</span></label>
                            <input type="text" id="familiarNombre" name="fam_apenom" maxlength="255" placeholder="Ejemplo: Juan Pérez Gómez" autocomplete="off" required>
                            <small class="maintenance-form__error" id="errorFamiliarNombre" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="familiarVinculo">Vínculo <span class="maintenance-form__required">*</span></label>
                            <select id="familiarVinculo" name="vf_id" required data-cs-select>
                                <option value="">Selecciona un vínculo</option>
                            </select>
                            <small class="maintenance-form__error" id="errorFamiliarVinculo" aria-live="polite"></small>
                        </div>
                    </div>

                    <input type="hidden" id="familiarUbigeoId" name="ubigeo_id" value="">

                    <div class="maintenance-form__grid maintenance-form__grid--3 familiar-form__grid--ubicacion">
                        <div class="maintenance-form__group familiar-campo-departamento">
                            <label for="familiarDepartamento">Departamento</label>
                            <select id="familiarDepartamento" data-cs-select>
                                <option value="">Selecciona un departamento</option>
                            </select>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="familiarTipoDocumento">Tipo de documento</label>
                            <select id="familiarTipoDocumento" data-cs-select>
                                <option value="">Sin especificar</option>
                            </select>
                            <small class="maintenance-form__error" id="errorFamiliarTipoDocumento" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="familiarNroDocumento">N.° de documento</label>
                            <input type="text" id="familiarNroDocumento" name="fam_nro_dociden" maxlength="20" placeholder="Ej: 12345678" autocomplete="off">
                            <small class="maintenance-form__error" id="errorFamiliarNroDocumento" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group familiar-campo-provincia">
                            <label for="familiarProvincia">Provincia</label>
                            <select id="familiarProvincia" data-cs-select disabled>
                                <option value="">Selecciona una provincia</option>
                            </select>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="familiarTelefono">Teléfono</label>
                            <input type="text" id="familiarTelefono" name="fam_telefono" maxlength="20" placeholder="Ej: 074-123456" autocomplete="off">
                            <small class="maintenance-form__error" id="errorFamiliarTelefono" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="familiarCelular">Celular</label>
                            <input type="text" id="familiarCelular" name="fam_celular" maxlength="20" placeholder="Ej: 987654321" autocomplete="off">
                            <small class="maintenance-form__error" id="errorFamiliarCelular" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group familiar-campo-distrito">
                            <label for="familiarDistrito">Distrito</label>
                            <select id="familiarDistrito" data-cs-select disabled>
                                <option value="">Selecciona un distrito</option>
                            </select>
                            <small class="maintenance-form__error" id="errorFamiliarUbigeo" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="familiarEmail">Correo electrónico</label>
                            <input type="email" id="familiarEmail" name="fam_email" maxlength="255" placeholder="correo@ejemplo.com" autocomplete="off">
                            <small class="maintenance-form__error" id="errorFamiliarEmail" aria-live="polite"></small>
                        </div>
                    </div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarFamiliar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarFamiliar">
                        <i class="fa-solid fa-check" id="iconoBtnGuardarFamiliar" aria-hidden="true"></i>
                        <span id="textoBtnGuardarFamiliar">Aceptar</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Modal cambiar estado -->
    <div class="maintenance-modal" id="modalEstadoFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoFamiliar" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="estado-familiar"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalEstadoFamiliar">Cambiar estado</h2>
                    <p>Confirma la operación seleccionada.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoFamiliar" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon" id="iconoModalEstadoFamiliar" aria-hidden="true">
                    <i class="fa-solid fa-circle-exclamation"></i>
                </div>

                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEstadoFamiliar">¿Deseas cambiar el estado de este familiar?</p>
                    <p class="maintenance-confirmation-help">El familiar conservará sus datos asociados.</p>
                </div>

                <input type="hidden" id="familiarEstadoId" value="">
                <div class="maintenance-form-message" id="mensajeEstadoFamiliar" role="alert" aria-live="assertive" hidden></div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoFamiliar" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoFamiliar">
                    <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEstadoFamiliar">Confirmar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarFamiliar" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-familiar"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalEliminarFamiliar">Eliminar familiar</h2>
                    <p>Confirma la eliminación permanente.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarFamiliar" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                    <i class="fa-solid fa-trash-can"></i>
                </div>

                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarFamiliar">¿Deseas eliminar permanentemente a este familiar?</p>
                    <p class="maintenance-confirmation-help">La operación elimina el registro y no se puede deshacer.</p>
                </div>

                <input type="hidden" id="familiarEliminarId" value="">
                <div class="maintenance-form-message" id="mensajeEliminarFamiliar" role="alert" aria-live="assertive" hidden></div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarFamiliar" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarFamiliar">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span id="textobtnConfirmarEliminarFamiliar">Eliminar</span>
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.familiarPermissions = {
            canCreate: <?= json_encode($canCreateFamiliar ?? false); ?>,
            canEdit: <?= json_encode($canEditFamiliar ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoFamiliar ?? false); ?>,
            canDelete: <?= json_encode($canDeleteFamiliar ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/informacionColegiado/familiar.js') ?>"></script>
</body>
</html>