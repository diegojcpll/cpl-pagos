<?php
// ==============================================================================
// VISTA: Publicaciones
// NOTA: Configuración y validación de permisos manejados por PublicacionController.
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
                    <span>Contenido</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Publicaciones</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-newspaper'); ?>" aria-hidden="true"></i> Publicaciones</h1>
                        <p>Gestiona todas las publicaciones del portal.</p>
                    </div>

                    <?php if ($canCreatePublicacion): ?>
                        <a href="<?= e($basePath ?? '') . '/publicaciones/nueva'; ?>" class="maintenance-primary-button">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nueva publicación</span>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Filtros -->
                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de publicaciones">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="pubSearch">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="pubSearch" placeholder="Buscar publicaciones..." autocomplete="off" aria-label="Buscar publicaciones">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="pubFiltroTipo">Tipo</label>
                        <select id="pubFiltroTipo" name="pubFiltroTipo" data-cs-select>
                            <option value="">Todos los tipos</option>
                        </select>
                    </div>

                    <div class="maintenance-filter">
                        <label for="pubFiltroEstado">Estado</label>
                        <select id="pubFiltroEstado" name="pubFiltroEstado" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="publicado">Publicado</option>
                            <option value="borrador">Borrador</option>
                            <option value="programado">Programado</option>
                        </select>
                    </div>

                    <div class="maintenance-filter">
                        <label for="pubOrden">Ordenar por</label>
                        <select id="pubOrden" name="pubOrden" data-cs-select>
                            <option value="fecha-desc">Fecha (recientes primero)</option>
                            <option value="fecha-asc">Fecha (antiguas primero)</option>
                            <option value="titulo-asc">Título (A-Z)</option>
                            <option value="titulo-desc">Título (Z-A)</option>
                            <option value="vistas-desc">Más vistas</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosPub">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <!-- Barra de selección múltiple -->
                <div class="pub-sel-bar" id="pubSelBar">
                    <i class="fa-solid fa-square-check" aria-hidden="true"></i>
                    <span id="pubSelCount">0 seleccionadas</span>
                    <div class="pub-sel-bar__spacer"></div>
                    <?php if ($canChangeStatusPublicacion): ?>
                        <button type="button" id="btnCambiarEstadoSel" class="maintenance-secondary-button">
                            <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i> Cambiar estado
                        </button>
                    <?php endif; ?>
                    <?php if ($canDeletePublicacion): ?>
                        <button type="button" id="btnEliminarSel" class="maintenance-primary-button maintenance-primary-button--delete">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Eliminar
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Listado -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-newspaper'); ?>" aria-hidden="true"></i> Publicaciones registradas</h2>
                            <p id="totalPublicaciones">Consultando publicaciones...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionPublicacionesSuperior" aria-label="Paginación superior de publicaciones"></div>
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaPublicaciones">Mostrar</label>
                                <select id="registrosPorPaginaPublicaciones" name="registrosPorPaginaPublicaciones" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--publicaciones">
                            <thead>
                                <tr>
                                    <th scope="col"></th>
                                    <th scope="col">Título</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Fecha</th>
                                    <th scope="col">Autor</th>
                                    <th scope="col">Vistas</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaPublicacionesBody">
                                <tr>
                                    <td colspan="8" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando publicaciones...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenPublicaciones" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaPublicacionesInferior">Mostrar</label>
                                <select id="registrosPorPaginaPublicacionesInferior" name="registrosPorPaginaPublicacionesInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                            <div class="maintenance-pagination" id="paginacionPublicacionesInferior" aria-label="Paginación inferior de publicaciones"></div>
                        </div>
                    </footer>
                </section>

            </main>
        </section>
    </div>

    <!-- Modal Cambiar Estado -->
    <div class="maintenance-modal" id="modalEstadoPublicacion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoPublicacion" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="estado-publicacion"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEstadoPublicacion">Cambiar estado</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoPublicacion" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <p class="maintenance-confirmation-message" id="descripcionModalEstadoPublicacion">¿Deseas cambiar el estado de esta publicación?</p>
                <div class="maintenance-form__group">
                    <label for="selectNuevoEstadoPublicacion">Nuevo estado</label>
                    <select id="selectNuevoEstadoPublicacion" data-cs-select>
                        <option value="publicado">Publicado</option>
                        <option value="borrador">Borrador</option>
                        <option value="programado" disabled>Programado (próximamente)</option>
                    </select>
                </div>
                <div class="maintenance-form-message" id="mensajeEstadoPublicacion" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoPublicacion" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoPublicacion" title="Aceptar">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEstadoPublicacion">Aceptar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarPublicacion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarPublicacion" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-publicacion"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarPublicacion">Eliminar publicación</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarPublicacion" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarPublicacion">¿Deseas eliminar esta publicación?</p>
                    <p class="maintenance-confirmation-help">Esta acción no se puede deshacer.</p>
                </div>
                <div class="maintenance-form-message" id="mensajeEliminarPublicacion" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarPublicacion" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarPublicacion">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEliminarPublicacion">Eliminar</span>
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.__PERMISOS_PUBLICACIONES = {
            view: true,
            create: <?= json_encode($canCreatePublicacion ?? false); ?>,
            edit: <?= json_encode($canEditPublicacion ?? false); ?>,
            duplicate: <?= json_encode($canDuplicatePublicacion ?? false); ?>,
            changeStatus: <?= json_encode($canChangeStatusPublicacion ?? false); ?>,
            delete: <?= json_encode($canDeletePublicacion ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/contenido/publicaciones.js') ?>"></script>
</body>
</html>