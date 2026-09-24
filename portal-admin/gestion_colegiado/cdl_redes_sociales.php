<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('cdl_redes_sociales', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Los 3 archivos que llegaron (portal-admin/eventos/cdl_redes_sociales.php)
| vivían en Eventos, pero CDL_REDES_SOCIALES son los enlaces reales del
| colegio a cada red social (FK cdl_id -> CDL_DATOS_GENERALES, FK rs_id
| -> REDES_SOCIALES, catálogo agregado en colegiado > Administrar). Se
| ubica junto a "Datos del colegiado" (misma tabla CDL_DATOS_GENERALES)
| en Información del colegiado, no en Eventos.
|
| El formulario conserva el <select> de colegio tal como lo construyó el
| equipo, aunque hoy solo exista un registro en CDL_DATOS_GENERALES -- el
| modelo de datos soporta más de uno y no corresponde restringirlo aquí.
*/

$pageTitle = 'Redes sociales del colegio';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'colegiado';
$currentSubsection = 'cdl_redes_sociales';

$canCreateCdlRedSocial = hasPermission('cdl_redes_sociales', 'create');
$canEditCdlRedSocial = hasPermission('cdl_redes_sociales', 'edit');
$canChangeEstadoCdlRedSocial = hasPermission('cdl_redes_sociales', 'change_status');
$canDeleteCdlRedSocial = hasPermission('cdl_redes_sociales', 'delete');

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
                <a href="<?= e($basePath . '/portal-admin/dashboard'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Información del colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Redes sociales del colegio</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Redes sociales del colegio</h1>
                    <p>Gestiona los enlaces de redes sociales del colegio.</p>
                </div>

                <?php if ($canCreateCdlRedSocial): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoCdlRedSocial">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo enlace</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Barra de búsqueda y filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de enlaces">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarCdlRedSocial" name="buscarCdlRedSocial" placeholder="Buscar por colegio, red social o enlace..." autocomplete="off" aria-label="Buscar enlaces">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarRedCdlRedSocial">Red social</label>
                    <select id="filtrarRedCdlRedSocial" name="filtrarRedCdlRedSocial" data-cs-select>
                        <option value="">Todas las redes</option>
                    </select>
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoCdlRedSocial">Estado</label>
                    <select id="filtrarEstadoCdlRedSocial" name="filtrarEstadoCdlRedSocial" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosCdlRedSocial">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de enlaces -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Enlaces registrados</h2>
                        <p id="totalCdlRedesSociales">Consultando enlaces...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionCdlRedesSocialesSuperior" aria-label="Paginación superior de enlaces"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaCdlRedesSociales">Mostrar</label>
                            <select id="registrosPorPaginaCdlRedesSociales" name="registrosPorPaginaCdlRedesSociales" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--cdl-redes-sociales">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Colegio</th>
                                <th scope="col">Red social</th>
                                <th scope="col">Enlace</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaCdlRedesSocialesBody">
                            <tr>
                                <td colspan="6" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando enlaces...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenCdlRedesSociales" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaCdlRedesSocialesInferior">Mostrar</label>
                            <select id="registrosPorPaginaCdlRedesSocialesInferior" name="registrosPorPaginaCdlRedesSocialesInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionCdlRedesSocialesInferior" aria-label="Paginación inferior de enlaces"></div>
                    </div>
                </footer>

            </section>

            <!-- Modal para crear y editar enlaces -->
            <div class="maintenance-modal" id="modalCdlRedSocial" role="dialog" aria-modal="true" aria-labelledby="tituloModalCdlRedSocial" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="cdl-red-social"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalCdlRedSocial">Nuevo enlace</h2>
                            <p id="descripcionModalCdlRedSocial">Enlace de red social del colegio.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalCdlRedSocial" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formCdlRedSocial" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioCdlRedSocial" name="modo" value="crear">
                        <input type="hidden" id="cdlRedSocialId" name="cdlrs_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioCdlRedSocial" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="cdlRedSocialCdl">
                                    Colegio
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <select id="cdlRedSocialCdl" name="cdl_id" data-cs-select required>
                                    <option value="">Selecciona un colegio...</option>
                                </select>
                                <small class="maintenance-form__error" id="errorCdlRedSocialCdl" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="cdlRedSocialRed">
                                    Red social
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <select id="cdlRedSocialRed" name="rs_id" data-cs-select required>
                                    <option value="">Selecciona una red social...</option>
                                </select>
                                <small class="maintenance-form__error" id="errorCdlRedSocialRed" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="cdlRedSocialEnlace">Enlace</label>
                                <input type="text" id="cdlRedSocialEnlace" name="cdlrs_enlace" maxlength="255" placeholder="Ej: https://facebook.com/cplambayeque" autocomplete="off">
                                <small class="maintenance-form__error" id="errorCdlRedSocialEnlace" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group maintenance-form__group--switch">
                                <label for="cdlRedSocialEstado">
                                    Estado activo
                                    <small class="maintenance-form__help">El enlace aparece en los datos del colegio.</small>
                                </label>
                                <label class="maintenance-switch">
                                    <input type="checkbox" id="cdlRedSocialEstado" checked>
                                    <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarCdlRedSocial" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarCdlRedSocial" title="Aceptar">
                                <i class="fa-solid fa-check" id="iconoBtnGuardarCdlRedSocial" aria-hidden="true"></i>
                                <span id="textoBtnGuardarCdlRedSocial">Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal de confirmación para cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoCdlRedSocial" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoCdlRedSocial" aria-describedby="descripcionModalEstadoCdlRedSocial" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-cdl-red-social"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoCdlRedSocial">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoCdlRedSocial" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoCdlRedSocial" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoCdlRedSocial">¿Deseas cambiar el estado de este enlace?</p>
                            <p class="maintenance-confirmation-help" id="ayudaModalEstadoCdlRedSocial">El enlace conservará sus datos.</p>
                        </div>

                        <input type="hidden" id="cdlRedSocialEstadoId" value="">
                        <input type="hidden" id="cdlRedSocialNuevoEstado" value="">

                        <div class="maintenance-form-message" id="mensajeEstadoCdlRedSocial" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoCdlRedSocial">Cancelar</button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoCdlRedSocial">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoCdlRedSocial">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal de confirmación para eliminar enlace -->
            <div class="maintenance-modal" id="modalEliminarCdlRedSocial" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarCdlRedSocial" aria-describedby="descripcionModalEliminarCdlRedSocial" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-cdl-red-social"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarCdlRedSocial">Eliminar enlace</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarCdlRedSocial" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarCdlRedSocial">¿Deseas eliminar permanentemente este enlace?</p>
                            <p class="maintenance-confirmation-help">Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="cdlRedSocialEliminarId" value="">

                        <div class="maintenance-form-message" id="mensajeEliminarCdlRedSocial" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarCdlRedSocial">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarCdlRedSocial">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarCdlRedSocial">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.cdlRedSocialPermissions = {
        canCreate: <?= json_encode($canCreateCdlRedSocial); ?>,
        canEdit: <?= json_encode($canEditCdlRedSocial); ?>,
        canChangeStatus: <?= json_encode($canChangeEstadoCdlRedSocial); ?>,
        canDelete: <?= json_encode($canDeleteCdlRedSocial); ?>
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/cdl_redes_sociales.js?v=<?= assetVersion($projectRoot . '/assets/js/colegiatura/colegiado/cdl_redes_sociales.js'); ?>"></script>

</body>

</html>