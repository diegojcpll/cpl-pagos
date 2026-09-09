<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');

$pageTitle = 'Gestión de datos generales';
$currentSection = 'colegiado';
$currentSubsection = 'datos_generales';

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
                <span class="admin-breadcrumb__current" aria-current="page">Datos generales</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Gestión de datos generales</h1>
                    <p>Administra la información institucional y de contacto del colegio.</p>
                </div>

                <?php if ($canCreateRegistro): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevaDatosGenerales">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nuevo registro</span>
                    </button>
                <?php endif; ?>
            </div>

            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de datos generales">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarDatosGenerales" name="buscarDatosGenerales" placeholder="Buscar por razón social o email..." autocomplete="off" aria-label="Buscar datos generales">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoDatosGenerales">Estado</label>
                    <select id="filtrarEstadoDatosGenerales" name="filtrarEstadoDatosGenerales" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosDatosGenerales">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Registros</h2>
                        <p id="totalDatosGenerales">Consultando registros...</p>
                    </div>

                    <div class="maintenance-list-controls">

                        <div class="maintenance-pagination" id="paginacionDatosGeneralesSuperior" aria-label="Paginación superior de registros"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaDatosGenerales">Mostrar</label>
                            <select id="registrosPorPaginaDatosGenerales" name="registrosPorPaginaDatosGenerales" data-cs-select>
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
                    <table class="maintenance-data-table maintenance-data-table--datos-generales">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Razón social</th>
                                <th scope="col">Email</th>
                                <th scope="col">Teléfono</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaDatosGeneralesBody">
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
                    <span id="resumenDatosGenerales" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaDatosGeneralesInferior">Mostrar</label>
                            <select id="registrosPorPaginaDatosGeneralesInferior" name="registrosPorPaginaDatosGeneralesInferior" data-cs-select>
                                <option value="todos">Todos</option>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionDatosGeneralesInferior" aria-label="Paginación inferior de registros"></div>

                    </div>
                </footer>
            </section>

            <div class="maintenance-modal" id="modalDatosGenerales" role="dialog" aria-modal="true" aria-labelledby="tituloModalDatosGenerales" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="datos-generales"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalDatosGenerales">Nuevo registro</h2>
                            <p id="descripcionModalDatosGenerales">Completa los datos del registro.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalDatosGenerales" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formDatosGenerales" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioDatosGenerales" name="modo" value="crear">
                        <input type="hidden" id="datosGeneralesId" name="cdl_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioDatosGenerales" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="datosGeneralesRazonSocial">Razón social <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="datosGeneralesRazonSocial" name="cdl_razon_social_sunat" maxlength="255" placeholder="Ejemplo: Colegio de Periodistas" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorDatosGeneralesRazonSocial" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="datosGeneralesEmail">Email <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="email" id="datosGeneralesEmail" name="cdl_email" maxlength="255" placeholder="Ejemplo: contacto@colegio.pe" autocomplete="off" required>
                                <small class="maintenance-form__error" id="errorDatosGeneralesEmail" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="datosGeneralesTelefono">Teléfono</label>
                                <input type="text" id="datosGeneralesTelefono" name="cdl_telefono" maxlength="50" placeholder="Ejemplo: 074-228661" autocomplete="off">
                            </div>

                            <div class="maintenance-form__group">
                                <label for="datosGeneralesCelular">Celular</label>
                                <input type="text" id="datosGeneralesCelular" name="cdl_celular" maxlength="50" placeholder="Ejemplo: 966 144 357" autocomplete="off">
                            </div>

                            <div class="maintenance-form__group">
                                <label for="datosGeneralesHorario">Horario de atención</label>
                                <input type="text" id="datosGeneralesHorario" name="cdl_horario_atencion" maxlength="255" placeholder="Ejemplo: Lunes a viernes de 09:00 a 18:00" autocomplete="off">
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarDatosGenerales">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarDatosGenerales">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span id="textoBtnGuardarDatosGenerales">Guardar registro</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <div class="maintenance-modal" id="modalEstadoDatosGenerales" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoDatosGenerales" aria-describedby="descripcionModalEstadoDatosGenerales" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-datos-generales"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoDatosGenerales">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoDatosGenerales" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoDatosGenerales" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoDatosGenerales">¿Deseas cambiar el estado de este registro?</p>
                            <p class="maintenance-confirmation-help" id="ayudaModalEstadoDatosGenerales">El registro conservará su información existente.</p>
                        </div>

                        <input type="hidden" id="datosGeneralesEstadoId" value="">
                        <input type="hidden" id="datosGeneralesNuevoEstado" value="">
                        <div class="maintenance-form-message" id="mensajeEstadoDatosGenerales" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoDatosGenerales">Cancelar</button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoDatosGenerales">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoDatosGenerales">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <div class="maintenance-modal" id="modalEliminarDatosGenerales" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarDatosGenerales" aria-describedby="descripcionModalEliminarDatosGenerales" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-datos-generales"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarDatosGenerales">Eliminar registro</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarDatosGenerales" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarDatosGenerales">¿Deseas eliminar permanentemente este registro?</p>
                            <p class="maintenance-confirmation-help">La operación elimina el registro de forma definitiva y no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="datosGeneralesEliminarId" value="">
                        <div class="maintenance-form-message" id="mensajeEliminarDatosGenerales" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarDatosGenerales">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarDatosGenerales">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarDatosGenerales">Eliminar</span>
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
<script src="<?= e($basePath); ?>/assets/js/gestion_colegiado/datos_generales.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/gestion_colegiado/datos_generales.js'); ?>"></script>

</body>
</html>

