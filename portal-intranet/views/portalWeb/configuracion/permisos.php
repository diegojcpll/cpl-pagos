<?php
// ==============================================================================
// VISTA: Portal web > Configuración > Asignar permisos
// NOTA: $canEditPermisos y $permisosRutas los arma PermisoController::index().
//       Los cargos, el catálogo de módulos y los permisos se cargan por AJAX.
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
                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Asignar permisos</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-key'); ?>" aria-hidden="true"></i> Asignar permisos</h1>
                        <p>Define qué acciones puede realizar cada cargo en cada módulo del sistema.</p>
                    </div>

                    <?php if ($canEditPermisos): ?>
                        <button type="button" class="maintenance-primary-button" id="btnGuardarPermisos" disabled>
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            <span>Guardar permisos</span>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="maintenance-form-message permisos-aviso" id="avisoPermisos" role="status" aria-live="polite" hidden></div>

                <section class="maintenance-filter-bar" aria-label="Búsqueda de módulos">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarModuloPermiso">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarModuloPermiso" name="buscarModuloPermiso" placeholder="Buscar módulo o sección..." autocomplete="off" aria-label="Buscar módulo o sección">
                        </div>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarBusquedaPermiso">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <div class="permisos-layout">
                    <aside class="maintenance-list-card permisos-cargos" aria-label="Cargos">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid fa-user-tag" aria-hidden="true"></i> Cargos</h2>
                                <p id="totalCargosPermisos">Consultando cargos...</p>
                            </div>
                        </header>

                        <nav class="permisos-cargos__lista" id="listaCargosPermisos" aria-label="Lista de cargos"></nav>
                    </aside>

                    <section class="maintenance-list-card permisos-matriz-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-key'); ?>" aria-hidden="true"></i> <span id="tituloMatrizPermisos">Permisos</span></h2>
                                <p id="descripcionMatrizPermisos">Selecciona un cargo para ver sus permisos.</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <span class="status-badge status-badge--info permisos-cambios" id="badgeCambiosPermisos" hidden>
                                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Cambios sin guardar
                                </span>

                                <?php if ($canEditPermisos): ?>
                                    <button type="button" class="permisos-enlace" id="btnActivarTodoPermisos">Activar todo</button>
                                    <span class="permisos-separador" aria-hidden="true">·</span>
                                    <button type="button" class="permisos-enlace" id="btnDesactivarTodoPermisos">Desactivar todo</button>
                                <?php endif; ?>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table permisos-matriz">
                                <thead>
                                    <tr id="encabezadoMatrizPermisos"></tr>
                                </thead>
                                <tbody id="cuerpoMatrizPermisos"></tbody>
                            </table>
                        </div>

                        <?php if ($canEditPermisos): ?>
                            <footer class="permisos-matriz-card__pie">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarPermisos" disabled>Cancelar</button>
                                <button type="button" class="maintenance-primary-button" id="btnGuardarPermisosPie" disabled>
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                    <span>Guardar</span>
                                </button>
                            </footer>
                        <?php endif; ?>
                    </section>
                </div>

                <!-- Modal: cambios sin guardar al cambiar de cargo -->
                <div class="maintenance-modal" id="modalDescartarPermisos" role="dialog" aria-modal="true" aria-labelledby="tituloModalDescartarPermisos" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="descartar-permisos"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalDescartarPermisos">Cambios sin guardar</h2>
                                <p>Confirma antes de cambiar de cargo.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalDescartarPermisos" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--deactivate" aria-hidden="true">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message">Tienes cambios sin guardar en los permisos actuales. ¿Deseas descartarlos y cambiar de cargo?</p>
                                <p class="maintenance-confirmation-help">Los cambios descartados no se pueden recuperar.</p>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarDescartarPermisos" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--deactivate" id="btnConfirmarDescartarPermisos">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                                <span>Descartar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.permisosRutas = <?= json_encode($permisosRutas ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.permisosPuedeEditar = <?= json_encode($canEditPermisos ?? false); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/configuracion/permisos.js') ?>"></script>
</body>
</html>
