<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('estado_civil', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Según "Arquitectura del software CPL.docx" -- currentSection debe
| coincidir con la clave del ítem padre en admin_menu.php (Colegiado >
| Administrar).
*/

$pageTitle = 'Estado civil';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'colegiado';
$currentSubsection = 'estado_civil';

$canCreateEstadoCivil = hasPermission('estado_civil', 'create');
$canEditEstadoCivil = hasPermission('estado_civil', 'edit');
$canChangeEstadoEstadoCivil = hasPermission('estado_civil', 'change_status');
$canDeleteEstadoCivil = hasPermission('estado_civil', 'delete');

/*
|--------------------------------------------------------------------------
| Rutas de los componentes administrativos
|--------------------------------------------------------------------------
*/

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

            <!-- Ruta de navegación -->
            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Administrar</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Estado civil</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Estado civil</h1>
                    <p>Administra los estados civiles asignables a los colegiados.</p>
                </div>

                <?php if ($canCreateEstadoCivil): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoEstadoCivil">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo estado civil</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Barra de búsqueda y filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de estados civiles">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarEstadoCivil" name="buscarEstadoCivil" placeholder="Buscar por nombre o abreviatura..." autocomplete="off" aria-label="Buscar estados civiles">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoEstadoCivil">Estado</label>
                    <select id="filtrarEstadoEstadoCivil" name="filtrarEstadoEstadoCivil" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosEstadoCivil">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de estados civiles -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Estados civiles registrados</h2>
                        <p id="totalEstadosCiviles">Consultando estados civiles...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionEstadosCivilesSuperior" aria-label="Paginación superior de estados civiles"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaEstadosCiviles">Mostrar</label>
                            <select id="registrosPorPaginaEstadosCiviles" name="registrosPorPaginaEstadosCiviles" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--categorias">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Abreviatura</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaEstadosCivilesBody">
                            <tr>
                                <td colspan="5" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando estados civiles...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenEstadosCiviles" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaEstadosCivilesInferior">Mostrar</label>
                            <select id="registrosPorPaginaEstadosCivilesInferior" name="registrosPorPaginaEstadosCivilesInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionEstadosCivilesInferior" aria-label="Paginación inferior de estados civiles"></div>
                    </div>
                </footer>

            </section>

            <!-- Modal para crear y editar estados civiles -->
            <div class="maintenance-modal" id="modalEstadoCivil" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoCivil" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-civil"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoCivil">Nuevo estado civil</h2>
                            <p id="descripcionModalEstadoCivil">Disponible al registrar colegiados.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoCivil" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formEstadoCivil" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioEstadoCivil" name="modo" value="crear">
                        <input type="hidden" id="estadoCivilId" name="ecv_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioEstadoCivil" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="estadoCivilNombre">
                                    Nombre
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <input type="text" id="estadoCivilNombre" name="ecv_nombre" maxlength="255" placeholder="Ej: Soltero/a" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorEstadoCivilNombre" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="estadoCivilAbreviatura">
                                    Abreviatura
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <input type="text" id="estadoCivilAbreviatura" name="ecv_abreviatura" maxlength="3" placeholder="Ej: SOL" autocomplete="off" required>
                                <small class="maintenance-form__help">Máximo 3 caracteres.</small>
                                <small class="maintenance-form__error" id="errorEstadoCivilAbreviatura" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group maintenance-form__group--switch">
                                <label for="estadoCivilEstado">
                                    Estado civil activo
                                    <small class="maintenance-form__help">Aparece al registrar colegiados.</small>
                                </label>
                                <label class="maintenance-switch">
                                    <input type="checkbox" id="estadoCivilEstado" checked>
                                    <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoCivil">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarEstadoCivil">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span id="textoBtnGuardarEstadoCivil">Guardar estado civil</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal de confirmación para cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoEstadoCivil" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoEstadoCivil" aria-describedby="descripcionModalEstadoEstadoCivil" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="cambiar-estado-civil"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoEstadoCivil">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoEstadoCivil" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoEstadoCivil" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoEstadoCivil">¿Deseas cambiar el estado de este registro?</p>
                            <p class="maintenance-confirmation-help" id="ayudaModalEstadoEstadoCivil">El registro conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="estadoCivilEstadoId" value="">
                        <input type="hidden" id="estadoCivilNuevoEstado" value="">

                        <div class="maintenance-form-message" id="mensajeEstadoEstadoCivil" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoEstadoCivil">Cancelar</button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoEstadoCivil">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoEstadoCivil">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal de confirmación para eliminar estado civil -->
            <div class="maintenance-modal" id="modalEliminarEstadoCivil" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarEstadoCivil" aria-describedby="descripcionModalEliminarEstadoCivil" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-estado-civil"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarEstadoCivil">Eliminar estado civil</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarEstadoCivil" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarEstadoCivil">¿Deseas eliminar permanentemente este estado civil?</p>
                            <p class="maintenance-confirmation-help">Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="estadoCivilEliminarId" value="">

                        <div class="maintenance-form-message" id="mensajeEliminarEstadoCivil" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarEstadoCivil">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarEstadoCivil">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarEstadoCivil">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.estadoCivilPermissions = {
        canCreate: <?= json_encode($canCreateEstadoCivil); ?>,
        canEdit: <?= json_encode($canEditEstadoCivil); ?>,
        canChangeStatus: <?= json_encode($canChangeEstadoEstadoCivil); ?>,
        canDelete: <?= json_encode($canDeleteEstadoCivil); ?>
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/estado_civil.js?v=<?= assetVersion($projectRoot . '/assets/js/colegiatura/colegiado/estado_civil.js'); ?>"></script>

</body>

</html>