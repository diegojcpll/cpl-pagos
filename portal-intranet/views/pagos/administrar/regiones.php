<?php

declare(strict_types=1);

// ==============================================================================
// VISTA: Regiones naturales
// NOTA: Configuración y permisos manejados por RegionController.
// REGION_NATURAL no tiene columna de estado -- esta página no tiene
// filtro de estado, switch en el modal, ni acción cambiar_estado.
// ==============================================================================

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>

<?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

<div class="admin-layout" id="adminLayout">

    <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

    <section class="admin-content">

        <main class="admin-page page">

            <!-- Ruta de navegación -->
            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/dashboard'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Pagos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Administrar</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Regiones</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Regiones</h1>
                    <p>Administra las regiones naturales del país.</p>
                </div>

                <?php if ($canCreateRegion): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevaRegion">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo registro</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Barra de búsqueda -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda de regiones naturales">
                <div class="maintenance-filter maintenance-filter--busqueda">
                    <label for="buscarRegion">Búsqueda</label>
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarRegion" name="buscarRegion" placeholder="Buscar por nombre o abreviatura..." autocomplete="off" aria-label="Buscar regiones naturales">
                    </div>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosRegion">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de regiones naturales -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Regiones naturales registradas</h2>
                        <p id="totalRegiones">Consultando registros...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionRegionesSuperior" aria-label="Paginación superior de regiones naturales"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaRegiones">Mostrar</label>
                            <select id="registrosPorPaginaRegiones" name="registrosPorPaginaRegiones" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--regiones">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Abreviatura</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaRegionesBody">
                            <tr>
                                <td colspan="4" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando registros...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenRegiones" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaRegionesInferior">Mostrar</label>
                            <select id="registrosPorPaginaRegionesInferior" name="registrosPorPaginaRegionesInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionRegionesInferior" aria-label="Paginación inferior de regiones naturales"></div>
                    </div>
                </footer>

            </section>

            <!-- Modal para crear y editar regiones naturales -->
            <div class="maintenance-modal" id="modalRegion" role="dialog" aria-modal="true" aria-labelledby="tituloModalRegion" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="region"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalRegion">Nueva región natural</h2>
                            <p id="descripcionModalRegion">Disponible al registrar ubigeos.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalRegion" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formRegion" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioRegion" name="modo" value="crear">
                        <input type="hidden" id="regionId" name="regnat_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioRegion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="regionNombre">
                                    Nombre
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <input type="text" id="regionNombre" name="regnat_nombre" maxlength="255" placeholder="Ej: Costa" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorRegionNombre" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="regionAbreviatura">Abreviatura</label>
                                <input type="text" id="regionAbreviatura" name="regnat_abreviatura" maxlength="50" placeholder="Ej: CST" autocomplete="off">
                                <small class="maintenance-form__error" id="errorRegionAbreviatura" aria-live="polite"></small>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarRegion" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarRegion" title="Aceptar">
                                <i class="fa-solid fa-check" id="iconoBtnGuardarRegion" aria-hidden="true"></i>
                                <span id="textoBtnGuardarRegion">Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal de confirmación para eliminar región natural -->
            <div class="maintenance-modal" id="modalEliminarRegion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarRegion" aria-describedby="descripcionModalEliminarRegion" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-region"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarRegion">Eliminar registro</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarRegion" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarRegion">¿Deseas eliminar permanentemente este registro?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si la región no tiene ubigeos asignados. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="regionEliminarId" value="">

                        <div class="maintenance-form-message" id="mensajeEliminarRegion" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarRegion" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarRegion">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarRegion">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.regionPermissions = {
        canCreate: <?= json_encode($canCreateRegion); ?>,
        canEdit: <?= json_encode($canEditRegion); ?>,
        canDelete: <?= json_encode($canDeleteRegion); ?>
    };
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/administrar/regiones.js') ?>"></script>

</body>

</html>
