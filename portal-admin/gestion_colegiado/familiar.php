<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');

$pageTitle = 'Gestión de familiares';
$currentSection = 'colegiado';
$currentSubsection = 'familiar';

$canCreateRegistro = true;

$adminHead = __DIR__ . '/../partials/admin_head.php';
$adminTopbar = __DIR__ . '/../partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/../partials/admin_sidebar.php';

if (!is_file($adminHead)) {
    exit('No se encontró el encabezado administrativo.');
}

if (!is_file($adminTopbar)) {
    exit('No se encontró la barra superior administrativa.');
}

if (!is_file($adminSidebar)) {
    exit('No se encontró la barra lateral administrativa.');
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
                <span>Colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Familiares</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Gestión de familiares</h1>
                    <p>Administra la información de los familiares asociados al colegiado.</p>
                </div>

                <?php if ($canCreateRegistro): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoFamiliar">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo familiar</span>
                    </button>
                <?php endif; ?>
            </div>

            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de familiares">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarFamiliar" name="buscarFamiliar" placeholder="Buscar por nombre o vínculo..." autocomplete="off" aria-label="Buscar familiares">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoFamiliar">Estado</label>
                    <select id="filtrarEstadoFamiliar" name="filtrarEstadoFamiliar" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosFamiliar">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Familiares registrados</h2>
                        <p id="totalFamiliares">Consultando familiares...</p>
                    </div>

                    <div class="maintenance-list-controls">

                        <div class="maintenance-pagination" id="paginacionFamiliaresSuperior" aria-label="Paginación superior de familiares"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaFamiliares">Mostrar</label>
                            <select id="registrosPorPaginaFamiliares" name="registrosPorPaginaFamiliares" data-cs-select>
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
                    <table class="maintenance-data-table maintenance-data-table--familiar">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre completo</th>
                                <th scope="col">Vínculo</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaFamiliaresBody">
                            <tr>
                                <td colspan="5" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando familiares...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenFamiliares" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaFamiliaresInferior">Mostrar</label>
                            <select id="registrosPorPaginaFamiliaresInferior" name="registrosPorPaginaFamiliaresInferior" data-cs-select>
                                <option value="todos">Todos</option>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionFamiliaresInferior" aria-label="Paginación inferior de familiares"></div>

                    </div>
                </footer>
            </section>

            <div class="maintenance-modal" id="modalFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalFamiliar" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="familiar"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalFamiliar">Nuevo familiar</h2>
                            <p id="descripcionModalFamiliar">Completa los datos del familiar.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalFamiliar" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formFamiliar" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioFamiliar" name="modo" value="crear">
                        <input type="hidden" id="familiarId" name="fam_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioFamiliar" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="familiarNombre">Nombre completo <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="familiarNombre" name="fam_apenom" maxlength="255" placeholder="Ejemplo: Juan Pérez" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorFamiliarNombre" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="familiarVinculo">Vínculo <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <select id="familiarVinculo" name="vf_id" required data-cs-select>
                                    <option value="">Seleccione un vínculo</option>
                                    <option value="1">Padre</option>
                                    <option value="2">Madre</option>
                                    <option value="3">Cónyuge</option>
                                    <option value="4">Hijo</option>
                                    <option value="5">Otro</option>
                                </select>
                                <small class="maintenance-form__error" id="errorFamiliarVinculo" aria-live="polite"></small>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarFamiliar">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarFamiliar">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span id="textoBtnGuardarFamiliar">Guardar familiar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <div class="maintenance-modal" id="modalEstadoFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoFamiliar" aria-describedby="descripcionModalEstadoFamiliar" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-familiar"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoFamiliar">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoFamiliar" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoFamiliar" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoFamiliar">¿Deseas cambiar el estado de este familiar?</p>
                            <p class="maintenance-confirmation-help" id="ayudaModalEstadoFamiliar">El familiar conservará sus datos asociados.</p>
                        </div>

                        <input type="hidden" id="familiarEstadoId" value="">
                        <input type="hidden" id="familiarNuevoEstado" value="">
                        <div class="maintenance-form-message" id="mensajeEstadoFamiliar" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoFamiliar">Cancelar</button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoFamiliar">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoFamiliar">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <div class="maintenance-modal" id="modalEliminarFamiliar" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarFamiliar" aria-describedby="descripcionModalEliminarFamiliar" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-familiar"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarFamiliar">Eliminar familiar</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarFamiliar" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarFamiliar">¿Deseas eliminar permanentemente a este familiar?</p>
                            <p class="maintenance-confirmation-help">La operación elimina el registro y no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="familiarEliminarId" value="">
                        <div class="maintenance-form-message" id="mensajeEliminarFamiliar" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarFamiliar">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarFamiliar">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarFamiliar">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>

<script src="<?= e($basePath); ?>/assets/js/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/gestion_colegiado/familiar.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/gestion_colegiado/familiar.js'); ?>"></script>

</body>
</html>

