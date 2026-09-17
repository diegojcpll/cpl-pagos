<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('centro_laboral', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| admin_menu.php tenía un ítem "Centro laboral" deshabilitado (sin URL,
| sin tabla) en Información del colegiado. Se creó el catálogo real
| CENTRO_LABORAL (ver extra_sql/adicional10_centro_laboral.sql) siguiendo
| el mismo patrón que CENTRO_EST_UNIV ("Centros de estudio"): antes,
| INFORMACION_LABORAL guardaba el nombre del empleador como texto libre
| -- ahora referencia esta tabla mediante cl_id.
*/

$pageTitle = 'Centro laboral';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'colegiado';
$currentSubsection = 'centro_laboral';

$canCreateCentroLaboral = hasPermission('centro_laboral', 'create');
$canEditCentroLaboral = hasPermission('centro_laboral', 'edit');
$canChangeEstadoCentroLaboral = hasPermission('centro_laboral', 'change_status');
$canDeleteCentroLaboral = hasPermission('centro_laboral', 'delete');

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
                <span class="admin-breadcrumb__current" aria-current="page">Centro laboral</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Centro laboral</h1>
                    <p>Administra el catálogo de centros laborales (empleadores) usado en Información laboral.</p>
                </div>

                <?php if ($canCreateCentroLaboral): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoCentroLaboral">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo registro</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Barra de búsqueda y filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de centros laborales">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarCentroLaboral" name="buscarCentroLaboral" placeholder="Buscar por nombre, RUC o ubicación..." autocomplete="off" aria-label="Buscar centros laborales">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoCentroLaboral">Estado</label>
                    <select id="filtrarEstadoCentroLaboral" name="filtrarEstadoCentroLaboral" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosCentroLaboral">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de centros laborales -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Centros laborales registrados</h2>
                        <p id="totalCentrosLaborales">Consultando registros...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionCentrosLaboralesSuperior" aria-label="Paginación superior de centros laborales"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaCentrosLaborales">Mostrar</label>
                            <select id="registrosPorPaginaCentrosLaborales" name="registrosPorPaginaCentrosLaborales" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--centro-laboral">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">RUC</th>
                                <th scope="col">Ubicación</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaCentrosLaboralesBody">
                            <tr>
                                <td colspan="6" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando registros...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenCentrosLaborales" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaCentrosLaboralesInferior">Mostrar</label>
                            <select id="registrosPorPaginaCentrosLaboralesInferior" name="registrosPorPaginaCentrosLaboralesInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionCentrosLaboralesInferior" aria-label="Paginación inferior de centros laborales"></div>
                    </div>
                </footer>

            </section>

            <!-- Modal para crear y editar centros laborales -->
            <div class="maintenance-modal" id="modalCentroLaboral" role="dialog" aria-modal="true" aria-labelledby="tituloModalCentroLaboral" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="centro-laboral"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalCentroLaboral">Nuevo centro laboral</h2>
                            <p id="descripcionModalCentroLaboral">Disponible al registrar información laboral.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalCentroLaboral" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formCentroLaboral" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioCentroLaboral" name="modo" value="crear">
                        <input type="hidden" id="centroLaboralId" name="cl_id" value="">
                        <input type="hidden" id="centroLaboralUbigeoId" name="ubigeo_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioCentroLaboral" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="centroLaboralNombre">
                                    Nombre del centro laboral
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <input type="text" id="centroLaboralNombre" name="cl_nombre" maxlength="255" placeholder="Ej: Municipalidad Distrital de Olmos" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorCentroLaboralNombre" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="centroLaboralRuc">RUC</label>
                                <input type="text" id="centroLaboralRuc" name="cl_ruc" maxlength="11" inputmode="numeric" placeholder="20103472891" autocomplete="off">
                                <small class="maintenance-form__error" id="errorCentroLaboralRuc" aria-live="polite"></small>
                            </div>

                            <!-- Ubicación en cascada Departamento -> Provincia -> Distrito
                                 (antes un solo <select> con las 3 concatenadas y sin forma
                                 de filtrar); Provincia y Distrito se habilitan recién al
                                 elegir el nivel anterior, mismo patrón que
                                 informacion_laboral.php / familiar.php. -->
                            <div class="maintenance-form__grid maintenance-form__grid--3">
                                <div class="maintenance-form__group">
                                    <label for="centroLaboralDepartamento">Departamento</label>
                                    <select id="centroLaboralDepartamento" data-cs-select>
                                        <option value="">Selecciona un departamento</option>
                                    </select>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="centroLaboralProvincia">Provincia</label>
                                    <select id="centroLaboralProvincia" data-cs-select disabled>
                                        <option value="">Selecciona una provincia</option>
                                    </select>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="centroLaboralDistrito">Distrito</label>
                                    <select id="centroLaboralDistrito" data-cs-select disabled>
                                        <option value="">Selecciona un distrito</option>
                                    </select>
                                </div>
                            </div>

                            <div class="maintenance-form__group maintenance-form__group--switch">
                                <label for="centroLaboralEstado">
                                    Estado activo
                                    <small class="maintenance-form__help">Disponible al registrar información laboral.</small>
                                </label>
                                <label class="maintenance-switch">
                                    <input type="checkbox" id="centroLaboralEstado" checked>
                                    <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarCentroLaboral">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarCentroLaboral">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span id="textoBtnGuardarCentroLaboral">Guardar registro</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal de confirmación para cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoCentroLaboral" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoCentroLaboral" aria-describedby="descripcionModalEstadoCentroLaboral" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-centro-laboral"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoCentroLaboral">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoCentroLaboral" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoCentroLaboral" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoCentroLaboral">¿Deseas cambiar el estado de este centro laboral?</p>
                            <p class="maintenance-confirmation-help" id="ayudaModalEstadoCentroLaboral">El centro laboral conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="centroLaboralEstadoId" value="">
                        <input type="hidden" id="centroLaboralNuevoEstado" value="">

                        <div class="maintenance-form-message" id="mensajeEstadoCentroLaboral" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoCentroLaboral">Cancelar</button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoCentroLaboral">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoCentroLaboral">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal de confirmación para eliminar centro laboral -->
            <div class="maintenance-modal" id="modalEliminarCentroLaboral" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarCentroLaboral" aria-describedby="descripcionModalEliminarCentroLaboral" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-centro-laboral"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarCentroLaboral">Eliminar registro</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarCentroLaboral" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarCentroLaboral">¿Deseas eliminar permanentemente este registro?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si el centro laboral no tiene información laboral registrada. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="centroLaboralEliminarId" value="">

                        <div class="maintenance-form-message" id="mensajeEliminarCentroLaboral" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarCentroLaboral">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarCentroLaboral">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarCentroLaboral">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.centroLaboralPermissions = {
        canCreate: <?= json_encode($canCreateCentroLaboral); ?>,
        canEdit: <?= json_encode($canEditCentroLaboral); ?>,
        canChangeStatus: <?= json_encode($canChangeEstadoCentroLaboral); ?>,
        canDelete: <?= json_encode($canDeleteCentroLaboral); ?>
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/centro_laboral.js?v=<?= assetVersion($projectRoot . '/assets/js/colegiatura/colegiado/centro_laboral.js'); ?>"></script>

</body>

</html>