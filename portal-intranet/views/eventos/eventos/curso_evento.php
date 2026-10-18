<?php
// ==============================================================================
// VISTA: Gestionar eventos (Curso Evento)
// NOTA: Configuración y validación de permisos manejados por CursoEventoController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Gestionar eventos</span>
                </nav>

                <!-- VISTA 1: LISTADO DE CURSOS Y EVENTOS -->
                <div id="vistaListaCursoEvento">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-calendar-check'); ?>" aria-hidden="true"></i> Gestionar eventos</h1>
                            <p>Gestiona los cursos y eventos del colegio, sus fechas, costos y estado.</p>
                        </div>

                        <?php if ($canCreateCursoEvento): ?>
                            <button type="button" class="maintenance-primary-button" id="btnNuevoCursoEvento">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Nuevo registro</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de cursos y eventos">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarCursoEvento">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarCursoEvento" name="buscarCursoEvento" placeholder="Buscar por nombre o descripción..." autocomplete="off" aria-label="Buscar cursos y eventos">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarTipoCursoEvento">Tipo</label>
                            <select id="filtrarTipoCursoEvento" name="filtrarTipoCursoEvento" data-cs-select>
                                <option value="">Todos los tipos</option>
                            </select>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarEstadoCursoEvento">Estado</label>
                            <select id="filtrarEstadoCursoEvento" name="filtrarEstadoCursoEvento" data-cs-select>
                                <option value="">Todos los estados</option>
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosCursoEvento">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-calendar-check'); ?>" aria-hidden="true"></i> Cursos y eventos registrados</h2>
                                <p id="totalCursosEventos">Consultando registros...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionCursosEventosSuperior" aria-label="Paginación superior de cursos y eventos"></div>

                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaCursosEventos">Mostrar</label>
                                    <select id="registrosPorPaginaCursosEventos" name="registrosPorPaginaCursosEventos" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--curso-evento">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Nombre</th>
                                        <th scope="col">Tipo</th>
                                        <th scope="col">Fecha inicio</th>
                                        <th scope="col">Fecha fin</th>
                                        <th scope="col" title="Costo para colegiado / costo para externo">Costo col. / ext.</th>
                                        <th scope="col">Inscritos</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaCursosEventosBody">
                                    <tr>
                                        <td colspan="9" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando registros...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenCursosEventos" class="maintenance-list-summary">Cargando registros...</span>

                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaCursosEventosInferior">Mostrar</label>
                                    <select id="registrosPorPaginaCursosEventosInferior" name="registrosPorPaginaCursosEventosInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>

                                <div class="maintenance-pagination" id="paginacionCursosEventosInferior" aria-label="Paginación inferior de cursos y eventos"></div>
                            </div>
                        </footer>
                    </section>
                </div>
                <!-- FIN VISTA 1 -->

                <!-- VISTA 2: FORMULARIO A PANTALLA COMPLETA -->
                <div id="vistaFormularioCursoEvento" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-calendar-check'); ?>" aria-hidden="true"></i> <span id="tituloVistaFormularioCursoEvento">Nuevo curso / evento</span></h1>
                            <p id="descripcionModalCursoEvento">Datos del curso o evento a gestionar.</p>
                        </div>
                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverListaCursoEvento">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                        <form id="formCursoEvento" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioCursoEvento" name="modo" value="crear">
                            <input type="hidden" id="cursoEventoId" name="ce_id" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioCursoEvento" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="cursoEventoNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="cursoEventoNombre" name="ce_nombre" maxlength="150" placeholder="Ej: Taller de Comunicación Efectiva" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorCursoEventoNombre" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="cursoEventoTipo">Tipo</label>
                                        <select id="cursoEventoTipo" name="tce_id" data-cs-select>
                                            <option value="">Sin asignar</option>
                                        </select>
                                    </div>

                                    <div class="maintenance-form__group maintenance-form__group--switch">
                                        <label for="cursoEventoEstado">
                                            Estado activo
                                            <small class="maintenance-form__help">Aparece al registrar actividades.</small>
                                        </label>
                                        <label class="maintenance-switch">
                                            <input type="checkbox" id="cursoEventoEstado" checked>
                                            <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="cursoEventoDescripcion">Descripción</label>
                                    <input type="text" id="cursoEventoDescripcion" name="ce_descripcion" maxlength="255" placeholder="Ej: Curso dirigido a colegiados" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorCursoEventoDescripcion" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="cursoEventoFechaInicio">Fecha de inicio</label>
                                        <input type="datetime-local" id="cursoEventoFechaInicio" name="ce_fecha_inicio">
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="cursoEventoFechaFin">Fecha de fin</label>
                                        <input type="datetime-local" id="cursoEventoFechaFin" name="ce_fecha_fin">
                                        <small class="maintenance-form__error" id="errorCursoEventoFechaFin" aria-live="polite"></small>
                                    </div>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="cursoEventoCostoColegiado">Costo colegiado (S/)</label>
                                        <input type="number" id="cursoEventoCostoColegiado" name="ce_costo_colegiado" step="0.01" min="0" placeholder="0.00">
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="cursoEventoCostoExterno">Costo externo (S/)</label>
                                        <input type="number" id="cursoEventoCostoExterno" name="ce_costo_externo" step="0.01" min="0" placeholder="0.00">
                                    </div>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="cursoEventoHoras">Número de horas</label>
                                        <input type="number" id="cursoEventoHoras" name="ce_horas" min="0" placeholder="0">
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="cursoEventoCreditos">Número de créditos</label>
                                        <input type="number" id="cursoEventoCreditos" name="ce_creditos" min="0" placeholder="0">
                                    </div>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarCursoEvento" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarCursoEvento" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarCursoEvento" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarCursoEvento">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </section>
                </div>
                <!-- FIN VISTA 2 -->

                <!-- Modal Cambiar Estado -->
                <div class="maintenance-modal" id="modalEstadoCursoEvento" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoCursoEvento" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado-curso-evento"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstadoCursoEvento">Cambiar estado</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoCursoEvento" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconoModalEstadoCursoEvento" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEstadoCursoEvento">¿Deseas cambiar el estado de este registro?</p>
                                <p class="maintenance-confirmation-help" id="ayudaModalEstadoCursoEvento">El registro conservará sus datos.</p>
                            </div>

                            <input type="hidden" id="cursoEventoEstadoId" value="">
                            <input type="hidden" id="cursoEventoNuevoEstado" value="">
                            <div class="maintenance-form-message" id="mensajeEstadoCursoEvento" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoCursoEvento" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoCursoEvento">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEstadoCursoEvento">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarCursoEvento" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarCursoEvento" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-curso-evento"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarCursoEvento">Eliminar registro</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarCursoEvento" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarCursoEvento">¿Deseas eliminar permanentemente este registro?</p>
                                <p class="maintenance-confirmation-help">La operación solo se realizará si el curso o evento no tiene inscripciones registradas. Esta acción no se puede deshacer.</p>
                            </div>

                            <input type="hidden" id="cursoEventoEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarCursoEvento" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarCursoEvento" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarCursoEvento">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarCursoEvento">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.cursoEventoPermissions = {
            canCreate: <?= json_encode($canCreateCursoEvento ?? false); ?>,
            canEdit: <?= json_encode($canEditCursoEvento ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoCursoEvento ?? false); ?>,
            canDelete: <?= json_encode($canDeleteCursoEvento ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/eventos/eventos/curso_evento.js') ?>"></script>
</body>
</html>