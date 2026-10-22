<?php
// ==============================================================================
// VISTA: Trámites
// NOTA: Configuración y validación de permisos manejados por TramiteController.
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
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Gestión operativa</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Trámites</span>
                </nav>

                <div id="vistaListaTramites">

                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-folder-open'); ?>" aria-hidden="true"></i> Trámites</h1>
                            <p>Gestiona los trámites registrados en el sistema.</p>
                        </div>
                    </div>

                    <!-- Indicadores -->
                    <section class="tramites-stats admin-metrics" aria-label="Indicadores de trámites">
                        <button type="button" class="metric-card metric-card--cyan metric-card--clickable tramite-stat-card is-active" data-estado="Pendiente">
                            <div class="metric-card__icon tramite-stat-card__icon tramite-stat-card__icon--pendiente">
                                <i class="fa-solid fa-clock" aria-hidden="true"></i>
                            </div>
                            <div class="metric-card__data tramite-stat-card__content">
                                <strong class="metric-card__value" id="tramitesStatPendientes">0</strong>
                                <span class="metric-card__label">Pendientes</span>
                            </div>
                        </button>

                        <button type="button" class="metric-card metric-card--yellow metric-card--clickable tramite-stat-card" data-estado="En revisión">
                            <div class="metric-card__icon tramite-stat-card__icon tramite-stat-card__icon--revision">
                                <i class="fa-solid fa-spinner" aria-hidden="true"></i>
                            </div>
                            <div class="metric-card__data tramite-stat-card__content">
                                <strong class="metric-card__value" id="tramitesStatEnRevision">0</strong>
                                <span class="metric-card__label">En revisión</span>
                            </div>
                        </button>

                        <button type="button" class="metric-card metric-card--orange metric-card--clickable tramite-stat-card" data-estado="Observados">
                            <div class="metric-card__icon tramite-stat-card__icon tramite-stat-card__icon--observado">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                            </div>
                            <div class="metric-card__data tramite-stat-card__content">
                                <strong class="metric-card__value" id="tramitesStatObservados">0</strong>
                                <span class="metric-card__label">Observados</span>
                            </div>
                        </button>

                        <button type="button" class="metric-card metric-card--red metric-card--clickable tramite-stat-card" data-estado="Rechazados">
                            <div class="metric-card__icon tramite-stat-card__icon tramite-stat-card__icon--rechazado">
                                <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
                            </div>
                            <div class="metric-card__data tramite-stat-card__content">
                                <strong class="metric-card__value" id="tramitesStatRechazados">0</strong>
                                <span class="metric-card__label">Rechazados</span>
                            </div>
                        </button>

                        <button type="button" class="metric-card metric-card--green metric-card--clickable tramite-stat-card" data-estado="Aprobados">
                            <div class="metric-card__icon tramite-stat-card__icon tramite-stat-card__icon--aprobado">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            </div>
                            <div class="metric-card__data tramite-stat-card__content">
                                <strong class="metric-card__value" id="tramitesStatAprobados">0</strong>
                                <span class="metric-card__label">Aprobados</span>
                            </div>
                        </button>
                    </section>

                    <!-- Filtros -->
                    <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de trámites">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="tramitesSearch">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="tramitesSearch" placeholder="Buscar por ID, solicitante, tipo, título o asunto..." autocomplete="off" aria-label="Buscar trámites">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="tramitesFiltroEstado">Estado</label>
                            <select id="tramitesFiltroEstado" name="tramitesFiltroEstado" data-cs-select>
                                <option value="">Todos los estados</option>
                                <option value="Pendiente">Pendiente</option>
                                <option value="En revisión">En revisión</option>
                                <option value="Observados">Observados</option>
                                <option value="Rechazados">Rechazados</option>
                                <option value="Aprobados">Aprobados</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosTramites">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <!-- Listado -->
                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-folder-open'); ?>" aria-hidden="true"></i> Trámites registrados</h2>
                                <p id="totalTramites">Consultando trámites...</p>
                            </div>
                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionTramitesSuperior" aria-label="Paginación superior de trámites"></div>
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaTramites">Mostrar</label>
                                    <select id="registrosPorPaginaTramites" name="registrosPorPaginaTramites" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--tramites">
                                <thead>
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">Solicitante</th>
                                        <th scope="col">Tipo de trámite</th>
                                        <th scope="col">Título</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col">Fecha límite</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaTramitesBody">
                                    <tr>
                                        <td colspan="7" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando trámites...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenTramites" class="maintenance-list-summary">Cargando registros...</span>
                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaTramitesInferior">Mostrar</label>
                                    <select id="registrosPorPaginaTramitesInferior" name="registrosPorPaginaTramitesInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                                <div class="maintenance-pagination" id="paginacionTramitesInferior" aria-label="Paginación inferior de trámites"></div>
                            </div>
                        </footer>
                    </section>

                </div>
                <!-- /vistaListaTramites -->

                <!-- Vista de detalle a pantalla completa -->
                <div id="vistaDetalleTramite" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-folder-open'); ?>" aria-hidden="true"></i> Detalle del trámite</h1>
                            <p>Resumen completo del trámite seleccionado.</p>
                        </div>
                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverListaTramites">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                        <div class="maintenance-modal__body">
                            <div id="verTramiteLoader" class="tramite-detalle-loader">
                                <span>Cargando información del trámite...</span>
                            </div>

                            <div id="verTramiteContenido" class="field-hidden">
                                <div class="tramite-resumen-card">
                                    <div class="tramite-resumen-card__header">
                                        <h3>Resumen del trámite</h3>
                                        <p>Información general registrada para este trámite.</p>
                                    </div>
                                    <div class="maintenance-detail-grid">
                                        <div class="maintenance-detail-field"><p>ID</p><p id="verTramiteId">-</p></div>
                                        <div class="maintenance-detail-field"><p>Solicitante</p><p id="verTramiteSolicitante">-</p></div>
                                        <div class="maintenance-detail-field"><p>Documento</p><p id="verTramiteDocumento">-</p></div>
                                        <div class="maintenance-detail-field"><p>Dirección</p><p id="verTramiteDireccion">-</p></div>
                                        <div class="maintenance-detail-field"><p>Título</p><p id="verTramiteTitulo">-</p></div>
                                        <div class="maintenance-detail-field"><p>Tipo de trámite</p><p id="verTramiteTipo">-</p></div>
                                        <div class="maintenance-detail-field"><p>Asunto</p><p id="verTramiteAsunto">-</p></div>
                                        <div class="maintenance-detail-field"><p>Grupo</p><p id="verTramiteGrupo">-</p></div>
                                        <div class="maintenance-detail-field"><p>Estado</p><p id="verTramiteEstado">-</p></div>
                                        <div class="maintenance-detail-field"><p>Costo</p><p id="verTramiteCosto">-</p></div>
                                        <div class="maintenance-detail-field"><p>Fecha ingreso</p><p id="verTramiteFechaCreacion">-</p></div>
                                        <div class="maintenance-detail-field"><p>Fecha límite</p><p id="verTramiteFechaLimite">-</p></div>
                                        <div class="maintenance-detail-field"><p>Última actualización</p><p id="verTramiteFechaActualizacion">-</p></div>
                                    </div>
                                </div>

                                <div class="tramite-resumen-card tramite-resumen-card--colegiatura field-hidden" id="verTramiteColegiaturaCard">
                                    <div class="tramite-resumen-card__header">
                                        <h3><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Detalles de colegiatura (postulante)</h3>
                                        <p>Información específica registrada por el postulante en el formulario de colegiatura.</p>
                                    </div>
                                    <div class="maintenance-detail-grid">
                                        <div class="maintenance-detail-field"><p>Email</p><p id="colEmail">-</p></div>
                                        <div class="maintenance-detail-field"><p>Teléfono / Celular</p><p id="colContacto">-</p></div>
                                        <div class="maintenance-detail-field"><p>Ubicación (Dep-Prov-Dis)</p><p id="colUbicacion">-</p></div>
                                        <div class="maintenance-detail-field"><p>Dirección</p><p id="colDireccion">-</p></div>
                                        <div class="maintenance-detail-field"><p>Grado académico</p><p id="colGrado">-</p></div>
                                        <div class="maintenance-detail-field"><p>Situación laboral</p><p id="colSituacionLaboral">-</p></div>
                                        <div class="maintenance-detail-field"><p>Aseguradora</p><p id="colAseguradora">-</p></div>
                                        <div class="maintenance-detail-field"><p>Nacionalidad</p><p id="colNacionalidad">-</p></div>
                                        <div class="maintenance-detail-field"><p>Género</p><p id="colGenero">-</p></div>
                                        <div class="maintenance-detail-field"><p>Estado civil</p><p id="colEstadoCivil">-</p></div>
                                        <div class="maintenance-detail-field"><p>N° Hijos</p><p id="colHijos">-</p></div>
                                        <div class="maintenance-detail-field"><p>Fecha de nacimiento</p><p id="colFecnac">-</p></div>
                                    </div>
                                </div>

                                <div class="tramite-resumen-card tramite-resumen-card--colegiado field-hidden" id="verTramiteColegiadoCard">
                                    <div class="tramite-resumen-card__header">
                                        <h3><i class="fa-solid fa-id-card" aria-hidden="true"></i> Datos del colegiado</h3>
                                        <p>Información del colegiado registrada en la base de datos del sistema.</p>
                                    </div>
                                    <div class="maintenance-detail-grid">
                                        <div class="maintenance-detail-field"><p>Solicitante</p><p id="colgNombre">-</p></div>
                                        <div class="maintenance-detail-field"><p>N° Documento</p><p id="colgDocumento">-</p></div>
                                        <div class="maintenance-detail-field"><p>Email</p><p id="colgEmail">-</p></div>
                                        <div class="maintenance-detail-field"><p>Teléfono / Celular</p><p id="colgContacto">-</p></div>
                                        <div class="maintenance-detail-field"><p>Ubicación (Dep-Prov-Dis)</p><p id="colgUbicacion">-</p></div>
                                        <div class="maintenance-detail-field"><p>Dirección</p><p id="colgDireccion">-</p></div>
                                    </div>
                                </div>

                                <div class="tramite-resumen-card">
                                    <div class="tramite-resumen-card__header">
                                        <h3><i class="fa-solid fa-comment-dots" aria-hidden="true"></i> Comentario / Observación</h3>
                                    </div>
                                    <p id="verTramiteComentarios" class="tramite-comentario-text">Sin comentarios.</p>
                                </div>

                                <div class="tramite-resumen-card">
                                    <div class="tramite-resumen-card__header">
                                        <h3><i class="fa-solid fa-folder-open" aria-hidden="true"></i> Documentos / archivos adjuntos</h3>
                                    </div>
                                    <div id="verTramiteDocumentos" class="tramite-document-box">
                                        Sin documento adjunto.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <div class="maintenance-modal__footer-actions">
                                <?php if ($canReviewTramites): ?>
                                    <button type="button" class="maintenance-secondary-button" id="btnEnRevisionDesdeDetalle">
                                        <i class="fa-solid fa-spinner" aria-hidden="true"></i> En revisión
                                    </button>
                                <?php endif; ?>
                                <?php if ($canApproveTramites): ?>
                                    <button type="button" class="maintenance-secondary-button" id="btnAceptarDesdeDetalle">
                                        <i class="fa-solid fa-check" aria-hidden="true"></i> Aprobar
                                    </button>
                                <?php endif; ?>
                                <?php if ($canObserveTramites): ?>
                                    <button type="button" class="maintenance-secondary-button" id="btnObservarDesdeDetalle">
                                        <i class="fa-solid fa-comment-dots" aria-hidden="true"></i> Observar
                                    </button>
                                <?php endif; ?>
                                <?php if ($canRejectTramites): ?>
                                    <button type="button" class="maintenance-secondary-button" id="btnRechazarDesdeDetalle">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i> Rechazar
                                    </button>
                                <?php endif; ?>
                                <?php if ($canDeleteTramites): ?>
                                    <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnEliminarDesdeDetalle">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Eliminar
                                    </button>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="maintenance-secondary-button" id="btnCerrarVerTramite">Cerrar</button>
                        </footer>
                    </section>
                </div>
                <!-- /vistaDetalleTramite -->

            </main>
        </section>
    </div>

    <!-- Modal Gestionar -->
    <div class="maintenance-modal" id="modalGestionarTramite" role="dialog" aria-modal="true" aria-labelledby="tituloModalGestionarTramite" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="gestionar-tramite"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalGestionarTramite">Gestionar trámite</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalGestionarTramite" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <p class="maintenance-confirmation-message" id="descripcionModalGestionarTramite">Confirma la acción seleccionada.</p>

                <div id="gestionarTramiteCobro" hidden>
                    <div class="maintenance-form__group">
                        <label for="gestionarTramiteFormaPago">Forma de pago del voucher <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                        <select id="gestionarTramiteFormaPago"></select>
                    </div>
                    <div class="maintenance-form__group">
                        <label for="gestionarTramiteReferencia">N.º de operación (opcional)</label>
                        <input type="text" id="gestionarTramiteReferencia" maxlength="60" autocomplete="off" placeholder="Ej: 004812">
                    </div>
                </div>

                <div class="maintenance-form__group">
                    <label for="gestionarTramiteComentario">Comentario / Observación</label>
                    <textarea id="gestionarTramiteComentario" rows="4" placeholder="Escribe un comentario para el trámite..."></textarea>
                </div>

                <div class="maintenance-form-message" id="mensajeGestionarTramite" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarGestionarTramite" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarGestionarTramite">
                    <span id="textoBtnConfirmarGestionarTramite">Confirmar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarTramite" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarTramite" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-tramite"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarTramite">Eliminar trámite</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarTramite" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarTramite">¿Deseas eliminar este trámite?</p>
                    <p class="maintenance-confirmation-help">Esta acción eliminará permanentemente el trámite y todos sus archivos adjuntos asociados en el servidor.</p>
                </div>
                <div class="maintenance-form-message" id="mensajeEliminarTramite" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarTramite" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarTramite">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    Eliminar
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.__PERMISOS_TRAMITES = {
            view: true,
            review: <?= json_encode($canReviewTramites ?? false); ?>,
            approve: <?= json_encode($canApproveTramites ?? false); ?>,
            reject: <?= json_encode($canRejectTramites ?? false); ?>,
            observe: <?= json_encode($canObserveTramites ?? false); ?>,
            delete: <?= json_encode($canDeleteTramites ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/gestion_operativa/tramites.js') ?>"></script>
</body>
</html>