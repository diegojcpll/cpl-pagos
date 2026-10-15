<?php
// ==============================================================================
// VISTA: Sanciones del Colegiado
// NOTA: Configuración y validación de permisos manejados por SancionController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Sanciones</span>
                </nav>

                <!-- VISTA 1: LISTA DE COLEGIADOS -->
                <div id="vistaColegiados">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-gavel'); ?>" aria-hidden="true"></i> Sanciones</h1>
                            <p>Selecciona un colegiado para consultar o registrar sus sanciones disciplinarias (Art. 86-94 del Estatuto).</p>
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
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-gavel'); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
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
                            <table class="maintenance-data-table maintenance-data-table--sanciones-colegiados">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Nombres y apellidos</th>
                                        <th scope="col">Nº de colegiatura</th>
                                        <th scope="col">Habilitación actual</th>
                                        <th scope="col" class="column-actions">Sanciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaColegiadosBody">
                                    <tr>
                                        <td colspan="5" class="maintenance-table-empty">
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

                <!-- VISTA 2: SANCIONES DEL COLEGIADO -->
                <div id="vistaSancionesColegiado" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1 id="tituloColegiadoSeleccionado"><i class="fa-solid <?= e($moduleIcon ?? 'fa-gavel'); ?>" aria-hidden="true"></i> Sanciones del colegiado</h1>
                            <p id="subtituloColegiadoSeleccionado">Nº de colegiatura: -</p>
                        </div>
                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverColegiados">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver a colegiados</span>
                            </button>
                            <?php if ($canCreateSancion): ?>
                                <button type="button" class="maintenance-primary-button" id="btnNuevaSancion">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                    <span>Nueva sanción</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-gavel'); ?>" aria-hidden="true"></i> Sanciones registradas</h2>
                                <p id="totalDetalleSanciones">Consultando sanciones...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionSancionesSuperior" aria-label="Paginación superior de sanciones"></div>

                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaSanciones">Mostrar</label>
                                    <select id="registrosPorPaginaSanciones" name="registrosPorPaginaSanciones" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--sanciones-detalle">
                                <thead>
                                    <tr>
                                        <th scope="col">Tipo</th>
                                        <th scope="col">Motivo</th>
                                        <th scope="col">Órgano</th>
                                        <th scope="col">Inicio</th>
                                        <th scope="col">Fin</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaDetalleSancionesBody">
                                    <tr>
                                        <td colspan="7" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando detalle...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenDetalleSanciones" class="maintenance-list-summary">Cargando registros...</span>

                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaSancionesInferior">Mostrar</label>
                                    <select id="registrosPorPaginaSancionesInferior" name="registrosPorPaginaSancionesInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>

                                <div class="maintenance-pagination" id="paginacionSancionesInferior" aria-label="Paginación inferior de sanciones"></div>
                            </div>
                        </footer>
                    </section>
                </div>
            </main>
        </section>
    </div>

    <!-- Modal Formulario -->
    <div class="maintenance-modal" id="modalSancion" role="dialog" aria-modal="true" aria-labelledby="tituloModalSancion" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="sancion"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalSancion">Nueva sanción</h2>
                    <p id="subtituloModalSancion">Completa los datos de la sanción disciplinaria.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalSancion" aria-label="Cerrar formulario">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form id="formSancion" class="maintenance-form" novalidate>
                <input type="hidden" id="sancionSancId" value="">
                <input type="hidden" id="sancionColId" value="">

                <div class="maintenance-modal__body">
                    <div id="mensajeFormularioSancion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="maintenance-form__grid">
                        <div class="maintenance-form__group">
                            <label for="sancionTipo">Tipo de sanción <span class="maintenance-form__required">*</span></label>
                            <select id="sancionTipo" name="sanc_tipo" required data-cs-select>
                                <option value="">Selecciona el tipo</option>
                            </select>
                            <small class="maintenance-form__error" id="errorSancionTipo" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="sancionOrgano">Órgano que sanciona <span class="maintenance-form__required">*</span></label>
                            <select id="sancionOrgano" name="sanc_organo" required data-cs-select>
                                <option value="">Selecciona el órgano</option>
                            </select>
                            <small class="maintenance-form__error" id="errorSancionOrgano" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="sancionFechaInicio">Fecha de inicio <span class="maintenance-form__required">*</span></label>
                            <input type="date" id="sancionFechaInicio" name="sanc_fecha_inicio" required>
                            <small class="maintenance-form__error" id="errorSancionFechaInicio" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="sancionFechaHecho">Fecha de los hechos (Art. 89: prescriben a los 2 años) <span class="maintenance-form__required">*</span></label>
                            <input type="date" id="sancionFechaHecho" name="sanc_fecha_hecho">
                            <small class="maintenance-form__error" id="errorSancionFechaHecho" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="sancionResolucion">N.° de resolución</label>
                            <input type="text" id="sancionResolucion" name="sanc_resolucion" maxlength="100" placeholder="Ej: Resolución N.° 012-2026-TH-CPL" autocomplete="off">
                            <small class="maintenance-form__error" id="errorSancionResolucion" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group maintenance-form__group--full" id="grupoSancionFechaFin" hidden>
                            <label for="sancionFechaFin">Fecha de fin de la suspensión (Art. 88-b: 6 meses a 2 años, 4 en reincidencia) <span class="maintenance-form__required">*</span></label>
                            <input type="date" id="sancionFechaFin" name="sanc_fecha_fin">
                            <small class="maintenance-form__error" id="errorSancionFechaFin" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group maintenance-form__group--full">
                            <label for="sancionMotivo">Motivo (falta cometida) <span class="maintenance-form__required">*</span></label>
                            <textarea id="sancionMotivo" name="sanc_motivo" rows="3" maxlength="2000" placeholder="Describe la falta que origina la sanción" required></textarea>
                            <small class="maintenance-form__error" id="errorSancionMotivo" aria-live="polite"></small>
                        </div>
                    </div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarSancion">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarSancion">
                        <i class="fa-solid fa-check" id="iconoBtnGuardarSancion" aria-hidden="true"></i>
                        <span id="textoBtnGuardarSancion">Aceptar</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Modal cambiar estado -->
    <div class="maintenance-modal" id="modalEstadoSancion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoSancion" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="estado-sancion"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEstadoSancion">Cambiar estado de la sanción</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoSancion" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon" id="iconoModalEstadoSancion">
                    <i class="fa-solid fa-gavel" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEstadoSancion">¿Deseas cambiar el estado de esta sanción?</p>
                    <p class="maintenance-confirmation-help">Si la sanción es de Suspensión o Expulsión, esto también actualiza la habilitación del colegiado.</p>
                </div>
                <input type="hidden" id="sancionEstadoId" value="">
                <div class="maintenance-form-message" id="mensajeEstadoSancion" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoSancion" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoSancion">
                    <span id="textoBtnConfirmarEstadoSancion">Confirmar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarSancion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarSancion" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-sancion"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarSancion">Eliminar sanción</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarSancion" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarSancion">¿Deseas eliminar este registro de sanción?</p>
                    <p class="maintenance-confirmation-help">Esta acción no se puede deshacer.</p>
                </div>
                <input type="hidden" id="sancionEliminarId" value="">
                <div class="maintenance-form-message" id="mensajeEliminarSancion" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarSancion" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarSancion">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEliminarSancion">Eliminar</span>
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.sancionPermissions = {
            canCreate: <?= json_encode($canCreateSancion ?? false); ?>,
            canEdit: <?= json_encode($canEditSancion ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoSancion ?? false); ?>,
            canDelete: <?= json_encode($canDeleteSancion ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/sanciones/sanciones.js') ?>"></script>
</body>
</html>