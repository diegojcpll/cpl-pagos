<?php
// ==============================================================================
// VISTA: Inscripción
// NOTA: Configuración y validación de permisos manejados por InscripcionController.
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
                    <span>Eventos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Eventos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Inscripción</span>
                </nav>

                <!-- VISTA 1: CURSOS Y EVENTOS -->
                <div id="vistaEventosInscripcion">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-user-plus'); ?>" aria-hidden="true"></i> Inscripción</h1>
                            <p>Elige un curso o evento para ver y registrar a sus inscritos.</p>
                        </div>
                    </div>

                    <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de cursos y eventos">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarEvento">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarEvento" name="buscarEvento" placeholder="Buscar por nombre, tipo o fecha..." autocomplete="off" aria-label="Buscar cursos y eventos">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarTipoEvento">Tipo</label>
                            <select id="filtrarTipoEvento" name="filtrarTipoEvento" data-cs-select>
                                <option value="">Todos los tipos</option>
                            </select>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarEstadoEvento">Estado</label>
                            <select id="filtrarEstadoEvento" name="filtrarEstadoEvento" data-cs-select>
                                <option value="">Todos los estados</option>
                                <option value="1">Activos</option>
                                <option value="0">Inactivos</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosEvento">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Cursos y eventos</h2>
                                <p id="totalEventos">Consultando cursos y eventos...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionEventosSuperior" aria-label="Paginación superior de cursos y eventos"></div>

                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaEventos">Mostrar</label>
                                    <select id="registrosPorPaginaEventos" name="registrosPorPaginaEventos" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--eventos-inscripcion">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Curso / Evento</th>
                                        <th scope="col">Tipo</th>
                                        <th scope="col">Inicio</th>
                                        <th scope="col" title="Costo para colegiado / costo para externo">Costo col. / ext.</th>
                                        <th scope="col">Inscritos</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaEventosBody">
                                    <tr>
                                        <td colspan="8" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando cursos y eventos...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenEventos" class="maintenance-list-summary">Cargando registros...</span>

                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaEventosInferior">Mostrar</label>
                                    <select id="registrosPorPaginaEventosInferior" name="registrosPorPaginaEventosInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>

                                <div class="maintenance-pagination" id="paginacionEventosInferior" aria-label="Paginación inferior de cursos y eventos"></div>
                            </div>
                        </footer>
                    </section>
                </div>

                <!-- VISTA 2: INSCRITOS DEL CURSO O EVENTO ELEGIDO -->
                <div id="vistaInscritosInscripcion" style="display:none">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-user-plus'); ?>" aria-hidden="true"></i> <span id="tituloInscritos">Inscritos</span></h1>
                            <p id="detalleEventoInscripcion"></p>
                        </div>

                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverEventos">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver a cursos y eventos</span>
                            </button>

                            <?php if ($canCreateInscripcion): ?>
                                <button type="button" class="maintenance-primary-button" id="btnNuevaInscripcion">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                    <span>Nueva inscripción</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <section class="maintenance-filter-bar" aria-label="Búsqueda de inscritos">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarInscripcion">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarInscripcion" name="buscarInscripcion" placeholder="Buscar por persona o documento..." autocomplete="off" aria-label="Buscar inscritos">
                            </div>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosInscripcion">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-user-plus'); ?>" aria-hidden="true"></i> Inscritos</h2>
                            <p id="totalInscripciones">Consultando inscripciones...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <?php if ($canMarcarAsistencia): ?>
                                <button type="button" class="maintenance-primary-button" id="btnMarcarTodosInscritos" title="Marcar que asistieron todos los inscritos" disabled>
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    <span>Marcar a todos</span>
                                </button>

                                <button type="button" class="maintenance-secondary-button" id="btnQuitarTodosInscritos" title="Quitar la asistencia a todos los inscritos sin certificado" disabled>
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                    <span>Quitar a todos</span>
                                </button>
                            <?php endif; ?>

                            <div class="maintenance-pagination" id="paginacionInscripcionesSuperior" aria-label="Paginación superior de inscripciones"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaInscripciones">Mostrar</label>
                                <select id="registrosPorPaginaInscripciones" name="registrosPorPaginaInscripciones" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--inscripcion">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Persona</th>
                                    <th scope="col">Documento</th>
                                    <th scope="col" class="column-money">Costo</th>
                                    <th scope="col">Fecha</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Asistió</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaInscripcionesBody">
                                <tr>
                                    <td colspan="8" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando inscripciones...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenInscripciones" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaInscripcionesInferior">Mostrar</label>
                                <select id="registrosPorPaginaInscripcionesInferior" name="registrosPorPaginaInscripcionesInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionInscripcionesInferior" aria-label="Paginación inferior de inscripciones"></div>
                        </div>
                    </footer>
                </section>

                </div>

                <!-- Modal Crear/Editar -->
                <div class="maintenance-modal" id="modalInscripcion" role="dialog" aria-modal="true" aria-labelledby="tituloModalInscripcion" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="inscripcion"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalInscripcion">Nueva inscripción</h2>
                                <p id="descripcionModalInscripcion">Registra la inscripción de una persona a un curso.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalInscripcion" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formInscripcion" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioInscripcion" name="modo" value="crear">
                            <input type="hidden" id="inscripcionId" name="ins_id" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioInscripcion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="inscripcionPersona">Persona <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <select id="inscripcionPersona" name="per_id" data-cs-select data-cs-searchable required>
                                        <option value="">Selecciona una persona...</option>
                                    </select>
                                    <small class="maintenance-form__error" id="errorInscripcionPersona" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="inscripcionCurso">Curso / Evento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <select id="inscripcionCurso" name="ce_id" data-cs-select data-cs-searchable required>
                                        <option value="">Selecciona un curso o evento...</option>
                                    </select>
                                    <small class="maintenance-form__error" id="errorInscripcionCurso" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="inscripcionCosto">Costo (S/)</label>
                                        <input type="number" id="inscripcionCosto" name="ins_costo" step="0.01" min="0" placeholder="Se calcula solo" readonly tabindex="-1">
                                        <small class="maintenance-form__help" id="ayudaInscripcionCosto">Lo fija el curso según la persona (Reglamento Art. 40).</small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="inscripcionFecha">Fecha de inscripción</label>
                                        <input type="datetime-local" id="inscripcionFecha" name="ins_fecha" readonly tabindex="-1">
                                    </div>
                                </div>

                                <div class="maintenance-form__group">
                                    <label id="etiquetaInscripcionEstado">Estado de la inscripción</label>
                                    <div class="maintenance-form__radio-row" role="radiogroup" aria-labelledby="etiquetaInscripcionEstado">
                                        <label class="maintenance-form__radio"><input type="radio" name="ins_estado" id="inscripcionEstadoInscrito" value="I" checked> Inscrito</label>
                                        <label class="maintenance-form__radio"><input type="radio" name="ins_estado" id="inscripcionEstadoRetirado" value="R"> Retirado</label>
                                        <label class="maintenance-form__radio"><input type="radio" name="ins_estado" id="inscripcionEstadoCulminado" value="C"> Culminado</label>
                                    </div>
                                    <small class="maintenance-form__help" id="ayudaInscripcionEstado">Al inscribir siempre empieza como Inscrito. Retirado y Culminado se eligen al editar.</small>
                                    <small class="maintenance-form__error" id="errorInscripcionEstado" aria-live="polite"></small>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarInscripcion" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarInscripcion" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarInscripcion" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarInscripcion">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarInscripcion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarInscripcion" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-inscripcion"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarInscripcion">Eliminar inscripción</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarInscripcion" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarInscripcion">¿Deseas eliminar permanentemente esta inscripción?</p>
                                <p class="maintenance-confirmation-help">Esta acción no se puede deshacer.</p>
                            </div>

                            <input type="hidden" id="inscripcionEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarInscripcion" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarInscripcion" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarInscripcion">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarInscripcion">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.inscripcionPermissions = {
            canCreate: <?= json_encode($canCreateInscripcion ?? false); ?>,
            canEdit: <?= json_encode($canEditInscripcion ?? false); ?>,
            canDelete: <?= json_encode($canDeleteInscripcion ?? false); ?>,
            canMark: <?= json_encode($canMarcarAsistencia ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/shared/maintenance-pagination.js') ?>"></script>
    <script src="<?= asset('/assets/js/eventos/eventos/inscripcion.js') ?>"></script>
</body>
</html>