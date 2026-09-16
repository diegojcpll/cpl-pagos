<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/../api/auth.php';

requireLogin('/login_admin.php');
requirePermission('tramites', 'view');

$canReviewTramites = hasPermission('tramites', 'review');
$canApproveTramites = hasPermission('tramites', 'approve');
$canRejectTramites = hasPermission('tramites', 'reject');
$canObserveTramites = hasPermission('tramites', 'observe');
$canDeleteTramites = hasPermission('tramites', 'delete');

$currentSection = 'gestion_operativa';
$currentSubsection = 'tramites';

$pageTitle = 'Trámites';
$adminHead = __DIR__ . '/partials/admin_head.php';
$adminTopbar = __DIR__ . '/partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/partials/admin_sidebar.php';

if (!is_file($adminHead) || !is_file($adminTopbar) || !is_file($adminSidebar)) {
    exit('Faltan componentes administrativos.');
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<?php require $adminHead; ?>

<?php require $adminTopbar; ?>

<div class="admin-layout" id="adminLayout">

    <?php require $adminSidebar; ?>

    <section class="admin-content">
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Portal web</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Gestión operativa</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Trámites</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Trámites</h1>
                    <p>Gestiona los trámites registrados en el sistema.</p>
                </div>
            </div>

            <!-- Indicadores: estilo visual desde el componente compartido
                 admin.css (.admin-metrics/.metric-card). tramite-stat-card*
                 se conserva porque assets/js/tramites.js lo usa como
                 selector y para leer data-estado al filtrar la tabla.
                 Nota: "Pendiente" y "Observados" pasan de un gris/rojo casi
                 idéntico al de "Total"/"Rechazados" en el diseño original a
                 colores propios (cyan/naranja), para que las 6 tarjetas se
                 distingan entre sí a simple vista. -->
            <section class="tramites-stats admin-metrics" aria-label="Indicadores de trámites">
                <button type="button" class="metric-card metric-card--gray metric-card--clickable tramite-stat-card is-active" data-estado="">
                    <div class="metric-card__icon tramite-stat-card__icon tramite-stat-card__icon--total">
                        <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
                    </div>
                    <div class="metric-card__data tramite-stat-card__content">
                        <strong class="metric-card__value" id="tramitesStatTotal">0</strong>
                        <span class="metric-card__label">Total trámites</span>
                    </div>
                </button>

                <button type="button" class="metric-card metric-card--cyan metric-card--clickable tramite-stat-card" data-estado="Pendiente">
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
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="tramitesSearch" placeholder="Buscar por ID, solicitante, tipo, título o asunto..." autocomplete="off" aria-label="Buscar trámites">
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
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Trámites registrados</h2>
                        <p id="totalTramites">Consultando trámites...</p>
                    </div>

                    <div class="maintenance-list-controls">

                        <div
                            class="maintenance-pagination"
                            id="paginacionTramitesSuperior"
                            aria-label="Paginación superior de trámites">
                        </div>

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
                                <th scope="col">Tipo de Trámite</th>
                                <th scope="col">Título</th>
                                <th scope="col">Asunto</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Fecha límite</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaTramitesBody">
                            <tr>
                                <td colspan="8" class="maintenance-table-empty">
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

                        <div
                            class="maintenance-pagination"
                            id="paginacionTramitesInferior"
                            aria-label="Paginación inferior de trámites">
                        </div>

                    </div>

                </footer>
            </section>

        </main>
    </section>
</div>

<!-- Modal Ver Detalle -->
<div class="maintenance-modal" id="modalVerTramite" role="dialog" aria-modal="true" aria-labelledby="tituloModalVerTramite" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="ver-tramite"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalVerTramite">Detalle del trámite</h2>
                <p>Resumen completo del trámite seleccionado.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalVerTramite" aria-label="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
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
                        <div class="maintenance-detail-field">
                            <p>ID</p>
                            <p id="verTramiteId">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Solicitante</p>
                            <p id="verTramiteSolicitante">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Documento</p>
                            <p id="verTramiteDocumento">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Dirección</p>
                            <p id="verTramiteDireccion">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Título</p>
                            <p id="verTramiteTitulo">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Tipo de trámite</p>
                            <p id="verTramiteTipo">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Asunto</p>
                            <p id="verTramiteAsunto">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Grupo</p>
                            <p id="verTramiteGrupo">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Estado</p>
                            <p id="verTramiteEstado">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Costo</p>
                            <p id="verTramiteCosto">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Fecha ingreso</p>
                            <p id="verTramiteFechaCreacion">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Fecha límite</p>
                            <p id="verTramiteFechaLimite">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Última actualización</p>
                            <p id="verTramiteFechaActualizacion">-</p>
                        </div>
                    </div>
                </div>

                <div class="tramite-resumen-card tramite-resumen-card--colegiatura field-hidden" id="verTramiteColegiaturaCard">
                    <div class="tramite-resumen-card__header">
                        <h3><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Detalles de Colegiatura (Postulante)</h3>
                        <p>Información específica registrada por el postulante en el formulario de colegiatura.</p>
                    </div>

                    <div class="maintenance-detail-grid">
                        <div class="maintenance-detail-field">
                            <p>Email</p>
                            <p id="colEmail">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Teléfono / Celular</p>
                            <p id="colContacto">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Ubicación (Dep-Prov-Dis)</p>
                            <p id="colUbicacion">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Dirección</p>
                            <p id="colDireccion">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Grado Académico</p>
                            <p id="colGrado">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Situación Laboral</p>
                            <p id="colSituacionLaboral">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Aseguradora</p>
                            <p id="colAseguradora">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Nacionalidad</p>
                            <p id="colNacionalidad">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Género</p>
                            <p id="colGenero">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Estado Civil</p>
                            <p id="colEstadoCivil">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>N° Hijos</p>
                            <p id="colHijos">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Fecha Nacimiento</p>
                            <p id="colFecnac">-</p>
                        </div>
                    </div>
                </div>

                <div class="tramite-resumen-card tramite-resumen-card--colegiado field-hidden" id="verTramiteColegiadoCard">
                    <div class="tramite-resumen-card__header">
                        <h3><i class="fa-solid fa-id-card" aria-hidden="true"></i> Datos del Colegiado</h3>
                        <p>Información del colegiado registrada en la base de datos del sistema.</p>
                    </div>

                    <div class="maintenance-detail-grid">
                        <div class="maintenance-detail-field">
                            <p>Solicitante</p>
                            <p id="colgNombre">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>N° Documento</p>
                            <p id="colgDocumento">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Email</p>
                            <p id="colgEmail">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Teléfono / Celular</p>
                            <p id="colgContacto">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Ubicación (Dep-Prov-Dis)</p>
                            <p id="colgUbicacion">-</p>
                        </div>
                        <div class="maintenance-detail-field">
                            <p>Dirección</p>
                            <p id="colgDireccion">-</p>
                        </div>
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
                        <h3><i class="fa-solid fa-folder-open" aria-hidden="true"></i> Documentos / Archivos Adjuntos</h3>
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
    </div>
</div>

<!-- Modal Gestionar (en_revision / aceptar / rechazar / observar) -->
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

            <div class="maintenance-form__group">
                <label for="gestionarTramiteComentario">Comentario / Observación</label>
                <textarea id="gestionarTramiteComentario" rows="4" placeholder="Escribe un comentario para el trámite..."></textarea>
            </div>

            <div class="maintenance-form-message" id="mensajeGestionarTramite" role="alert" aria-live="assertive" hidden></div>
        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCancelarGestionarTramite">Cancelar</button>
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
            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarTramite">Cancelar</button>
            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarTramite">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                Eliminar
            </button>
        </footer>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.__PERMISOS_TRAMITES = {
        view: true,
        review: <?= json_encode($canReviewTramites); ?>,
        approve: <?= json_encode($canApproveTramites); ?>,
        reject: <?= json_encode($canRejectTramites); ?>,
        observe: <?= json_encode($canObserveTramites); ?>,
        delete: <?= json_encode($canDeleteTramites); ?>
    };
</script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/administracion/tramites.js?v=<?= assetVersion(dirname(__DIR__, 1) . '/assets/js/administracion/tramites.js'); ?>"></script>

</body>

</html>