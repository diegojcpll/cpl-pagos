<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('ubigeo', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Reubicado de Colegiatura -> Colegiado (Administrar), según
| "Arquitectura del software CPL.docx" -- currentSection debe coincidir
| con la clave del ítem padre en admin_menu.php.
*/

$pageTitle = 'Ubigeo';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'colegiado';
$currentSubsection = 'ubigeo';

$canCreateUbigeo = hasPermission('ubigeo', 'create');
$canEditUbigeo = hasPermission('ubigeo', 'edit');
$canDeleteUbigeo = hasPermission('ubigeo', 'delete');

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
                <span class="admin-breadcrumb__current" aria-current="page">Ubigeo</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Ubigeo</h1>
                    <p>Gestiona los códigos de ubicación geográfica del país.</p>
                </div>

                <?php if ($canCreateUbigeo): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevoUbigeo">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo registro</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Barra de búsqueda y filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de ubigeo">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarUbigeo" name="buscarUbigeo" placeholder="Buscar por código, departamento, provincia o distrito..." autocomplete="off" aria-label="Buscar ubigeo">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarRegionUbigeo">Región natural</label>
                    <select id="filtrarRegionUbigeo" name="filtrarRegionUbigeo" data-cs-select>
                        <option value="">Todas las regiones</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosUbigeo">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de ubigeos -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Ubigeos registrados</h2>
                        <p id="totalUbigeos">Consultando ubigeos...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionUbigeosSuperior" aria-label="Paginación superior de ubigeos"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaUbigeos">Mostrar</label>
                            <select id="registrosPorPaginaUbigeos" name="registrosPorPaginaUbigeos" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--ubigeo">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">Código</th>
                                <th scope="col">Departamento</th>
                                <th scope="col">Provincia</th>
                                <th scope="col">Distrito</th>
                                <th scope="col">Región natural</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaUbigeosBody">
                            <tr>
                                <td colspan="6" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando ubigeos...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenUbigeos" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaUbigeosInferior">Mostrar</label>
                            <select id="registrosPorPaginaUbigeosInferior" name="registrosPorPaginaUbigeosInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionUbigeosInferior" aria-label="Paginación inferior de ubigeos"></div>
                    </div>
                </footer>

            </section>

            <!-- Modal para crear y editar ubigeos -->
            <div class="maintenance-modal" id="modalUbigeo" role="dialog" aria-modal="true" aria-labelledby="tituloModalUbigeo" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="ubigeo"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalUbigeo">Nuevo registro de ubigeo</h2>
                            <p id="descripcionModalUbigeo">Código de ubicación geográfica del país.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalUbigeo" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formUbigeo" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioUbigeo" name="modo" value="crear">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioUbigeo" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__grid">
                                <div class="maintenance-form__group">
                                    <label for="ubigeoCodigo">
                                        Código
                                        <span class="maintenance-form__required" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text" id="ubigeoCodigo" name="ubigeo_id" maxlength="6" inputmode="numeric" placeholder="Ej: 010101" autocomplete="off" required>
                                    <small class="maintenance-form__help">Exactamente 6 dígitos.</small>
                                    <small class="maintenance-form__error" id="errorUbigeoCodigo" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="ubigeoRegion">Región natural</label>
                                    <select id="ubigeoRegion" name="regnat_id" data-cs-select>
                                        <option value="">Sin asignar</option>
                                    </select>
                                </div>
                            </div>

                            <div class="maintenance-form__grid">
                                <div class="maintenance-form__group">
                                    <label for="ubigeoDepartamento">
                                        Departamento
                                        <span class="maintenance-form__required" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text" id="ubigeoDepartamento" name="ubigeo_dep" maxlength="255" placeholder="Ej: LAMBAYEQUE" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorUbigeoDepartamento" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="ubigeoProvincia">
                                        Provincia
                                        <span class="maintenance-form__required" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text" id="ubigeoProvincia" name="ubigeo_prov" maxlength="255" placeholder="Ej: CHICLAYO" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorUbigeoProvincia" aria-live="polite"></small>
                                </div>
                            </div>

                            <div class="maintenance-form__grid">
                                <div class="maintenance-form__group">
                                    <label for="ubigeoDistrito">
                                        Distrito
                                        <span class="maintenance-form__required" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text" id="ubigeoDistrito" name="ubigeo_dis" maxlength="255" placeholder="Ej: CHICLAYO" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorUbigeoDistrito" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="ubigeoCapital">Capital legal</label>
                                    <input type="text" id="ubigeoCapital" name="ubigeo_nomcapitallegal" maxlength="255" placeholder="Ej: Chiclayo" autocomplete="off">
                                </div>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarUbigeo">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarUbigeo">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span id="textoBtnGuardarUbigeo">Guardar registro</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal para asignar región natural -->
            <div class="maintenance-modal" id="modalRegionUbigeo" role="dialog" aria-modal="true" aria-labelledby="tituloModalRegionUbigeo" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="region-ubigeo"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalRegionUbigeo">Asignar región natural</h2>
                            <p id="descripcionModalRegionUbigeo">¿A qué región pertenece?</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalRegionUbigeo" aria-label="Cerrar" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <input type="hidden" id="ubigeoRegionCodigo" value="">

                        <div class="maintenance-form__group">
                            <label for="ubigeoRegionSeleccion">Región natural</label>
                            <select id="ubigeoRegionSeleccion" name="regnat_id" data-cs-select>
                                <option value="">Sin asignar</option>
                            </select>
                        </div>

                        <div class="maintenance-form-message" id="mensajeRegionUbigeo" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarRegionUbigeo">Cancelar</button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarRegionUbigeo">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarRegionUbigeo">Guardar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal de confirmación para eliminar ubigeo -->
            <div class="maintenance-modal" id="modalEliminarUbigeo" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarUbigeo" aria-describedby="descripcionModalEliminarUbigeo" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-ubigeo"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarUbigeo">Eliminar registro</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarUbigeo" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarUbigeo">¿Deseas eliminar permanentemente este registro?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si el registro no está en uso por personas, familiares o información laboral. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="ubigeoEliminarCodigo" value="">

                        <div class="maintenance-form-message" id="mensajeEliminarUbigeo" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarUbigeo">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarUbigeo">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarUbigeo">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.ubigeoPermissions = {
        canCreate: <?= json_encode($canCreateUbigeo); ?>,
        canEdit: <?= json_encode($canEditUbigeo); ?>,
        canDelete: <?= json_encode($canDeleteUbigeo); ?>
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/ubigeo.js?v=<?= assetVersion($projectRoot . '/assets/js/colegiatura/ubigeo.js'); ?>"></script>

</body>

</html>