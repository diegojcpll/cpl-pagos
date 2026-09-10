<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('trabajador', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Reubicado de portal-admin/eventos/trabajador.php -- TRABAJADOR tiene una
| FK real desde PAGO (fk_pago_tra_id: quién de nuestro personal registró
| el pago), no tiene nada que ver con Eventos. Pertenece a Pagos >
| Administrar, junto al resto de catálogos de esa sección.
*/

$pageTitle = 'Trabajadores';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'pagos';
$currentSubsection = 'trabajador';

$canCreateTrabajador = hasPermission('trabajador', 'create');
$canEditTrabajador = hasPermission('trabajador', 'edit');
$canChangeEstadoTrabajador = hasPermission('trabajador', 'change_status');
$canDeleteTrabajador = hasPermission('trabajador', 'delete');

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
                <span>Pagos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Trabajadores</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Trabajadores</h1>
                    <p>Administra al personal que registra pagos del colegio.</p>
                </div>

                <?php if ($canCreateTrabajador): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoTrabajador">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo trabajador</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Barra de búsqueda y filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de trabajadores">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarTrabajador" name="buscarTrabajador" placeholder="Buscar por apellidos, nombres o documento..." autocomplete="off" aria-label="Buscar trabajadores">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoTrabajador">Estado</label>
                    <select id="filtrarEstadoTrabajador" name="filtrarEstadoTrabajador" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosTrabajador">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de trabajadores -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Trabajadores registrados</h2>
                        <p id="totalTrabajadores">Consultando trabajadores...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionTrabajadoresSuperior" aria-label="Paginación superior de trabajadores"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaTrabajadores">Mostrar</label>
                            <select id="registrosPorPaginaTrabajadores" name="registrosPorPaginaTrabajadores" data-cs-select>
                                <option value="todos">Todos</option>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--trabajadores">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Apellidos y nombres</th>
                                <th scope="col">N° documento</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaTrabajadoresBody">
                            <tr>
                                <td colspan="5" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando trabajadores...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenTrabajadores" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaTrabajadoresInferior">Mostrar</label>
                            <select id="registrosPorPaginaTrabajadoresInferior" name="registrosPorPaginaTrabajadoresInferior" data-cs-select>
                                <option value="todos">Todos</option>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionTrabajadoresInferior" aria-label="Paginación inferior de trabajadores"></div>
                    </div>
                </footer>

            </section>

            <!-- Modal para crear y editar trabajadores -->
            <div class="maintenance-modal" id="modalTrabajador" role="dialog" aria-modal="true" aria-labelledby="tituloModalTrabajador" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="trabajador"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalTrabajador">Nuevo trabajador</h2>
                            <p id="descripcionModalTrabajador">Disponible al registrar pagos.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalTrabajador" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formTrabajador" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioTrabajador" name="modo" value="crear">
                        <input type="hidden" id="trabajadorId" name="tra_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioTrabajador" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="trabajadorNombre">
                                    Apellidos y nombres
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <input type="text" id="trabajadorNombre" name="tra_apellidos_nombres" maxlength="255" placeholder="Ej: García López, Juan Carlos" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorTrabajadorNombre" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="trabajadorDocumento">N° de documento</label>
                                <input type="text" id="trabajadorDocumento" name="tra_nro_dociden" maxlength="15" inputmode="numeric" placeholder="Ej: 12345678" autocomplete="off">
                                <small class="maintenance-form__help">Solo números, de 6 a 15 dígitos.</small>
                                <small class="maintenance-form__error" id="errorTrabajadorDocumento" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group maintenance-form__group--switch">
                                <label for="trabajadorEstado">
                                    Estado activo
                                    <small class="maintenance-form__help">El trabajador aparece al registrar pagos.</small>
                                </label>
                                <label class="maintenance-switch">
                                    <input type="checkbox" id="trabajadorEstado" checked>
                                    <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarTrabajador">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarTrabajador">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span id="textoBtnGuardarTrabajador">Guardar trabajador</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal de confirmación para cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoTrabajador" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoTrabajador" aria-describedby="descripcionModalEstadoTrabajador" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-trabajador"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoTrabajador">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoTrabajador" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoTrabajador" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoTrabajador">¿Deseas cambiar el estado de este trabajador?</p>
                            <p class="maintenance-confirmation-help" id="ayudaModalEstadoTrabajador">El trabajador conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="trabajadorEstadoId" value="">
                        <input type="hidden" id="trabajadorNuevoEstado" value="">

                        <div class="maintenance-form-message" id="mensajeEstadoTrabajador" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoTrabajador">Cancelar</button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoTrabajador">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoTrabajador">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal de confirmación para eliminar trabajador -->
            <div class="maintenance-modal" id="modalEliminarTrabajador" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarTrabajador" aria-describedby="descripcionModalEliminarTrabajador" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-trabajador"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarTrabajador">Eliminar trabajador</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarTrabajador" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarTrabajador">¿Deseas eliminar permanentemente este trabajador?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si el trabajador no tiene pagos registrados. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="trabajadorEliminarId" value="">

                        <div class="maintenance-form-message" id="mensajeEliminarTrabajador" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarTrabajador">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarTrabajador">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarTrabajador">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.trabajadorPermissions = {
        canCreate: <?= json_encode($canCreateTrabajador); ?>,
        canEdit: <?= json_encode($canEditTrabajador); ?>,
        canChangeStatus: <?= json_encode($canChangeEstadoTrabajador); ?>,
        canDelete: <?= json_encode($canDeleteTrabajador); ?>
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/trabajador.js?v=<?= assetVersion($projectRoot . '/assets/js/trabajador.js'); ?>"></script>

</body>

</html>
