<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

requireLogin('/login_admin.php');
requirePermission('multimedia', 'view');

$canDeleteMultimedia = hasPermission('multimedia', 'delete');

$currentSection = 'contenido';
$currentSubsection = 'multimedia';

$pageTitle = 'Multimedia';
$adminHead = __DIR__ . '/../partials/admin_head.php';
$adminTopbar = __DIR__ . '/../partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/../partials/admin_sidebar.php';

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
                <span>Contenido</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Multimedia</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i>Multimedia</h1>
                    <p>Archivos subidos desde las publicaciones. Solo lectura — los archivos se gestionan desde cada publicación.</p>
                </div>

                <div class="maintenance-header__actions">
                    <span id="medTotalBadge" class="maintenance-list-summary">Cargando...</span>
                </div>
            </div>

            <!-- Filtro por etiquetas (se llena dinámicamente) -->
            <div class="med-tag-filter" id="medTagChipsWrap">
                <span class="med-tag-filter__label">Etiquetas:</span>
                <button type="button" class="med-tag-chip is-active" data-tag-filter="">Todas</button>
            </div>

            <!-- Filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de multimedia">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="medSearch" placeholder="Buscar archivos..." autocomplete="off" aria-label="Buscar archivos">
                </div>

                <div class="maintenance-filter">
                    <label for="medFiltroTipo">Tipo</label>
                    <select id="medFiltroTipo" name="medFiltroTipo" data-cs-select>
                        <option value="">Todos los tipos</option>
                        <option value="img">Imágenes</option>
                        <option value="doc">Documentos</option>
                        <option value="vid">Videos</option>
                        <option value="aud">Audio</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosMed">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>

                <div class="med-toolbar-actions">

                    <?php if ($canDeleteMultimedia): ?>
                        <span id="medSelInfo" class="med-sel-count" hidden>0 sel.</span>
                        <button type="button" id="medBtnSelAll" class="med-btn-sm">
                            <i class="fa-regular fa-square-check" aria-hidden="true"></i> Todo
                        </button>
                        <button type="button" id="medBtnEliminarSel" class="med-btn-sm med-btn-sm--danger">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Eliminar sel.
                        </button>
                        <button type="button" id="medBtnDeselAll" class="med-btn-sm" title="Quitar selección" aria-label="Quitar selección">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    <?php endif; ?>

                    <div class="med-view-toggle" role="group" aria-label="Cambiar vista">
                        <button type="button" id="medBtnVistaLista" class="med-view-toggle__btn is-active" data-vista="lista" title="Vista lista" aria-label="Vista lista">
                            <i class="fa-solid fa-list" aria-hidden="true"></i>
                        </button>
                        <button type="button" id="medBtnVistaTarjetas" class="med-view-toggle__btn" data-vista="tarjetas" title="Vista tarjetas" aria-label="Vista tarjetas">
                            <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i>
                        </button>
                    </div>

                </div>
            </section>

            <!-- Listado -->
            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">

                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Archivos multimedia</h2>
                        <p id="medTotalTexto">Consultando archivos...</p>
                    </div>

                    <div class="maintenance-list-controls">

                        <div
                            class="maintenance-pagination"
                            id="medPaginacionSuperior"
                            aria-label="Paginación superior de multimedia">
                        </div>

                        <div class="maintenance-page-size">
                            <label for="medRegistrosPorPagina">Mostrar</label>
                            <select id="medRegistrosPorPagina" name="medRegistrosPorPagina" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                    </div>

                </header>

                <div id="medListaWrapper" class="med-list">
                    <div class="maintenance-table-empty" id="medLoading">
                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <span>Cargando archivos...</span>
                    </div>
                </div>

                <div id="medGridWrapper" class="med-grid" hidden></div>

                <div class="maintenance-table-empty" id="medEmpty" hidden>
                    <i class="fa-regular fa-image" aria-hidden="true"></i>
                    <span>Sin archivos que coincidan con los filtros.</span>
                </div>

                <footer class="maintenance-list-card__footer">

                    <span id="medResumen" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">

                        <div class="maintenance-page-size">
                            <label for="medRegistrosPorPaginaInferior">Mostrar</label>
                            <select id="medRegistrosPorPaginaInferior" name="medRegistrosPorPaginaInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div
                            class="maintenance-pagination"
                            id="medPaginacionInferior"
                            aria-label="Paginación inferior de multimedia">
                        </div>

                    </div>

                </footer>
            </section>

        </main>
    </section>
</div>

<!-- Modal Ver Detalle -->
<div class="maintenance-modal" id="modalDetalleMultimedia" role="dialog" aria-modal="true" aria-labelledby="tituloModalDetalleMultimedia" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="detalle-multimedia"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
        <header class="maintenance-modal__header">
            <h2 id="tituloModalDetalleMultimedia">Archivo</h2>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalDetalleMultimedia" aria-label="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="maintenance-modal__body">

            <div id="detalleMultimediaThumb" class="med-detail-thumb"></div>

            <div class="med-detail-grid">
                <div class="med-detail-field">
                    <p>Tipo</p>
                    <p id="detalleMultimediaTipo">—</p>
                </div>
                <div class="med-detail-field">
                    <p>Tamaño</p>
                    <p id="detalleMultimediaSize">—</p>
                </div>
                <div class="med-detail-field">
                    <p>Fecha</p>
                    <p id="detalleMultimediaFecha">—</p>
                </div>
                <div class="med-detail-field">
                    <p>Usado en</p>
                    <p id="detalleMultimediaUsado">—</p>
                </div>
            </div>

            <div>
                <p class="med-detail-label">Etiquetas (de sus publicaciones)</p>
                <div id="detalleMultimediaTags" class="med-detail-tags"></div>
            </div>

            <div>
                <p class="med-detail-label">Publicaciones vinculadas</p>
                <div id="detalleMultimediaPubs" class="med-detail-pubs"></div>
            </div>

            <div>
                <p class="med-detail-label">Enlace</p>
                <div class="med-detail-link">
                    <span id="detalleMultimediaUrl">/uploads/archivo</span>
                    <button type="button" id="btnCopiarEnlaceDetalle" title="Copiar enlace" aria-label="Copiar enlace">
                        <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCerrarDetalleMultimedia">Cerrar</button>
        </footer>
    </div>
</div>

<!-- Modal Eliminar (uno o varios) -->
<div class="maintenance-modal" id="modalEliminarMultimedia" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarMultimedia" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-multimedia"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
        <header class="maintenance-modal__header">
            <h2 id="tituloModalEliminarMultimedia">Eliminar archivo</h2>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarMultimedia" aria-label="Cerrar confirmación">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="maintenance-modal__body">
            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </div>
            <div class="maintenance-confirmation-content">
                <p class="maintenance-confirmation-message" id="descripcionModalEliminarMultimedia">¿Deseas eliminar este archivo permanentemente?</p>
                <p class="maintenance-confirmation-help">Un archivo vinculado a una publicación no se puede eliminar hasta desvincularlo.</p>
            </div>
            <div class="maintenance-form-message" id="mensajeEliminarMultimedia" role="alert" aria-live="assertive" hidden></div>
        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarMultimedia">Cancelar</button>
            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarMultimedia">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                <span id="textoBtnConfirmarEliminarMultimedia">Eliminar</span>
            </button>
        </footer>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.__PERMISOS_MULTIMEDIA = {
        view: true,
        delete: <?= json_encode($canDeleteMultimedia); ?>
    };
</script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/administracion/gestion_contenido/multimedia.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/administracion/gestion_contenido/multimedia.js'); ?>"></script>

</body>

</html>