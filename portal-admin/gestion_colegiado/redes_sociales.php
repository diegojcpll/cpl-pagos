<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('redes_sociales', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Los 3 archivos que llegaron (portal-admin/eventos/redes_sociales.php)
| vivían en Eventos, pero REDES_SOCIALES es un catálogo (como
| ASEGURADORA) sin relación con ese módulo: la tabla que realmente lo usa
| es CDL_REDES_SOCIALES (los enlaces del colegio a cada red), que
| referencia CDL_DATOS_GENERALES -- la misma tabla que ya gestiona
| portal-admin/gestion_colegiado/datos_generales.php ("Información del
| colegiado"). Por eso se ubica junto al resto de catálogos de colegiado
| > Administrar (Aseguradora, Estado civil, etc.), no en Eventos.
|
| Nota: la tabla en vivo tiene una columna adicional rs_icono_ruta que no
| viene en los 3 archivos originales ni en el esquema de referencia --
| se deja fuera de este formulario por ahora, fuera del alcance de lo
| que se integró.
*/

$pageTitle = 'Redes sociales';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'colegiado';
$currentSubsection = 'redes_sociales';

$canCreateRedSocial = hasPermission('redes_sociales', 'create');
$canEditRedSocial = hasPermission('redes_sociales', 'edit');
$canChangeEstadoRedSocial = hasPermission('redes_sociales', 'change_status');
$canDeleteRedSocial = hasPermission('redes_sociales', 'delete');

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
                <span>Administrar</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Redes sociales</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Redes sociales</h1>
                    <p>Gestiona las redes sociales disponibles para el colegio.</p>
                </div>

                <?php if ($canCreateRedSocial): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevaRedSocial">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nueva red social</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Barra de búsqueda y filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de redes sociales">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarRedSocial" name="buscarRedSocial" placeholder="Buscar por nombre, abreviatura o uso..." autocomplete="off" aria-label="Buscar redes sociales">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoRedSocial">Estado</label>
                    <select id="filtrarEstadoRedSocial" name="filtrarEstadoRedSocial" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosRedSocial">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de redes sociales -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Redes sociales registradas</h2>
                        <p id="totalRedesSociales">Consultando redes sociales...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionRedesSocialesSuperior" aria-label="Paginación superior de redes sociales"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaRedesSociales">Mostrar</label>
                            <select id="registrosPorPaginaRedesSociales" name="registrosPorPaginaRedesSociales" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--redes-sociales">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Abreviatura</th>
                                <th scope="col">Uso</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaRedesSocialesBody">
                            <tr>
                                <td colspan="6" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando redes sociales...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenRedesSociales" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaRedesSocialesInferior">Mostrar</label>
                            <select id="registrosPorPaginaRedesSocialesInferior" name="registrosPorPaginaRedesSocialesInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionRedesSocialesInferior" aria-label="Paginación inferior de redes sociales"></div>
                    </div>
                </footer>

            </section>

            <!-- Modal para crear y editar redes sociales -->
            <div class="maintenance-modal" id="modalRedSocial" role="dialog" aria-modal="true" aria-labelledby="tituloModalRedSocial" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="red-social"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalRedSocial">Nueva red social</h2>
                            <p id="descripcionModalRedSocial">Disponible en el portal del colegio.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalRedSocial" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formRedSocial" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioRedSocial" name="modo" value="crear">
                        <input type="hidden" id="redSocialId" name="rs_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioRedSocial" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="redSocialNombre">
                                    Nombre de la red social
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <input type="text" id="redSocialNombre" name="rs_nombre" maxlength="255" placeholder="Ej: Facebook" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorRedSocialNombre" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="redSocialAbreviatura">Abreviatura</label>
                                <input type="text" id="redSocialAbreviatura" name="rs_abreviatura" maxlength="3" placeholder="Ej: FB" autocomplete="off">
                                <small class="maintenance-form__error" id="errorRedSocialAbreviatura" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="redSocialUso">Uso</label>
                                <input type="text" id="redSocialUso" name="rs_uso" maxlength="255" placeholder="Ej: Publicaciones, anuncios, comunidades" autocomplete="off">
                                <small class="maintenance-form__error" id="errorRedSocialUso" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group maintenance-form__group--switch">
                                <label for="redSocialEstado">
                                    Estado activo
                                    <small class="maintenance-form__help">La red social aparece en el portal del colegio.</small>
                                </label>
                                <label class="maintenance-switch">
                                    <input type="checkbox" id="redSocialEstado" checked>
                                    <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarRedSocial" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarRedSocial" title="Aceptar">
                                <i class="fa-solid fa-check" id="iconoBtnGuardarRedSocial" aria-hidden="true"></i>
                                <span id="textoBtnGuardarRedSocial">Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal de confirmación para cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoRedSocial" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoRedSocial" aria-describedby="descripcionModalEstadoRedSocial" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-red-social"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoRedSocial">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoRedSocial" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoRedSocial" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoRedSocial">¿Deseas cambiar el estado de esta red social?</p>
                            <p class="maintenance-confirmation-help" id="ayudaModalEstadoRedSocial">La red social conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="redSocialEstadoId" value="">
                        <input type="hidden" id="redSocialNuevoEstado" value="">

                        <div class="maintenance-form-message" id="mensajeEstadoRedSocial" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoRedSocial">Cancelar</button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoRedSocial">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoRedSocial">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal de confirmación para eliminar red social -->
            <div class="maintenance-modal" id="modalEliminarRedSocial" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarRedSocial" aria-describedby="descripcionModalEliminarRedSocial" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-red-social"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarRedSocial">Eliminar red social</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarRedSocial" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarRedSocial">¿Deseas eliminar permanentemente esta red social?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si el colegio no tiene un enlace registrado con esta red social. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="redSocialEliminarId" value="">

                        <div class="maintenance-form-message" id="mensajeEliminarRedSocial" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarRedSocial">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarRedSocial">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarRedSocial">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.redSocialPermissions = {
        canCreate: <?= json_encode($canCreateRedSocial); ?>,
        canEdit: <?= json_encode($canEditRedSocial); ?>,
        canChangeStatus: <?= json_encode($canChangeEstadoRedSocial); ?>,
        canDelete: <?= json_encode($canDeleteRedSocial); ?>
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/redes_sociales.js?v=<?= assetVersion($projectRoot . '/assets/js/colegiatura/colegiado/redes_sociales.js'); ?>"></script>

</body>

</html>