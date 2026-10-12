<?php
// ==============================================================================
// VISTA: Formación Profesional del Colegiado
// NOTA: Configuración y validación de permisos manejados por FormacionProfesionalController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Formación profesional</span>
                </nav>

                <!-- VISTA 1: LISTA DE COLEGIADOS -->
                <div id="vistaColegiados">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-graduation-cap'); ?>" aria-hidden="true"></i> Formación profesional</h1>
                            <p>Selecciona un colegiado para consultar o gestionar su formación académica.</p>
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
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-graduation-cap'); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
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
                            <table class="maintenance-data-table maintenance-data-table--formaciones-colegiados">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Nombres y apellidos</th>
                                        <th scope="col">Nº de colegiatura</th>
                                        <th scope="col" class="column-actions">Acciones</th>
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

                <!-- VISTA 2: FORMACIONES DEL COLEGIADO -->
                <div id="vistaFormacionesColegiado" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1 id="tituloColegiadoSeleccionado"><i class="fa-solid <?= e($moduleIcon ?? 'fa-graduation-cap'); ?>" aria-hidden="true"></i> Formación académica del colegiado</h1>
                            <p id="subtituloColegiadoSeleccionado">Nº de colegiatura: -</p>
                        </div>
                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverColegiados">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver a colegiados</span>
                            </button>
                            <?php if ($canCreateFormacion): ?>
                                <button type="button" class="maintenance-primary-button" id="btnNuevaFormacion">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                    <span>Nueva formación</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-graduation-cap'); ?>" aria-hidden="true"></i> Registros de formación profesional</h2>
                                <p id="totalDetalleFormaciones">Consultando formación profesional...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionFormacionesSuperior" aria-label="Paginación superior de formación profesional"></div>

                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaFormaciones">Mostrar</label>
                                    <select id="registrosPorPaginaFormaciones" name="registrosPorPaginaFormaciones" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--formaciones-detalle">
                                <thead>
                                    <tr>
                                        <th scope="col">Universidad</th>
                                        <th scope="col">Fecha reg. título</th>
                                        <th scope="col">Grado académico</th>
                                        <th scope="col">Especialidad</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaDetalleFormacionesBody">
                                    <tr>
                                        <td colspan="5" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando detalle...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenDetalleFormaciones" class="maintenance-list-summary">Cargando registros...</span>

                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaFormacionesInferior">Mostrar</label>
                                    <select id="registrosPorPaginaFormacionesInferior" name="registrosPorPaginaFormacionesInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>

                                <div class="maintenance-pagination" id="paginacionFormacionesInferior" aria-label="Paginación inferior de formación profesional"></div>
                            </div>
                        </footer>
                    </section>
                </div>
            </main>
        </section>
    </div>

    <!-- Modal Formulario -->
    <div class="maintenance-modal" id="modalFormacion" role="dialog" aria-modal="true" aria-labelledby="tituloModalFormacion" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="formacion"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalFormacion">Nueva formación profesional</h2>
                    <p id="subtituloModalFormacion">Completa los datos académicos.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalFormacion" aria-label="Cerrar formulario">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form id="formFormacion" class="maintenance-form" novalidate>
                <input type="hidden" id="formacionFpId" value="">
                <input type="hidden" id="formacionColId" value="">

                <div class="maintenance-modal__body">
                    <div id="mensajeFormularioFormacion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="maintenance-form__group">
                        <label for="formacionCentro">Universidad / centro de estudios <span class="maintenance-form__required">*</span></label>
                        <select id="formacionCentro" name="ceu_id" required data-cs-select>
                            <option value="">Selecciona la universidad</option>
                        </select>
                        <small class="maintenance-form__error" id="errorFormacionCentro" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="formacionGrado">Grado académico <span class="maintenance-form__required">*</span></label>
                        <select id="formacionGrado" name="ga_id" required data-cs-select>
                            <option value="">Selecciona el grado</option>
                        </select>
                        <small class="maintenance-form__error" id="errorFormacionGrado" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="formacionEspecialidad">Especialidad <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="formacionEspecialidad" name="fp_especialidad" maxlength="255" placeholder="Ej: Ciencias de la Comunicación" autocomplete="off" required>
                        <small class="maintenance-form__error" id="errorFormacionEspecialidad" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="formacionFechaTitulo">Fecha de registro del título</label>
                        <input type="date" id="formacionFechaTitulo" name="fp_fecha_reg_titulo">
                        <small class="maintenance-form__error" id="errorFormacionFecha" aria-live="polite"></small>
                    </div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarFormacion">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarFormacion">
                        <i class="fa-solid fa-check" id="iconoBtnGuardarFormacion" aria-hidden="true"></i>
                        <span id="textoBtnGuardarFormacion">Aceptar</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarFormacion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarFormacion" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-formacion"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarFormacion">Eliminar formación</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarFormacion" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarFormacion">¿Deseas eliminar este registro de formación académica?</p>
                    <p class="maintenance-confirmation-help">Esta acción no se puede deshacer.</p>
                </div>
                <input type="hidden" id="formacionEliminarId" value="">
                <div class="maintenance-form-message" id="mensajeEliminarFormacion" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarFormacion" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarFormacion">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEliminarFormacion">Eliminar</span>
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.formacionPermissions = {
            canCreate: <?= json_encode($canCreateFormacion ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/informacionColegiado/formaciones_profesionales.js') ?>"></script>
</body>
</html>