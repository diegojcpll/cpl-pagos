<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
*/

$pageTitle = 'Información laboral';
$currentSection = 'colegiado';
$currentSubsection = 'informacion_laboral';

/*
|--------------------------------------------------------------------------
| Permisos temporales
|--------------------------------------------------------------------------
|
| Más adelante se reemplazará por hasPermission().
*/

$canCreateInformacionLaboral = true;
$canEditInformacionLaboral = true;
$canDeleteInformacionLaboral = true;


/*
|--------------------------------------------------------------------------
| Rutas de los componentes administrativos
|--------------------------------------------------------------------------
*/

$adminHead = __DIR__ . '/../partials/admin_head.php';
$adminTopbar = __DIR__ . '/../partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/../partials/admin_sidebar.php';

/*
|--------------------------------------------------------------------------
| Validar componentes requeridos
|--------------------------------------------------------------------------
*/

if (!is_file($adminHead)) {
    exit('No se encontró el encabezado administrativo.');
}

if (!is_file($adminTopbar)) {
    exit('No se encontró la barra superior administrativa.');
}

if (!is_file($adminSidebar)) {
    exit('No se encontró la barra lateral administrativa.');
}

/*
|--------------------------------------------------------------------------
| Función para escapar contenido
|--------------------------------------------------------------------------
*/

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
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
            <nav
                class="admin-breadcrumb"
                aria-label="Ruta de navegación">
                <a href="<?= e(
                                $basePath . '/portal-admin/dashboard.php'
                            ); ?>">
                    Dashboard
                </a>

                <span class="admin-breadcrumb__separator">
                    &gt;
                </span>

                <span>
                    Colegiado
                </span>

                <span class="admin-breadcrumb__separator">
                    &gt;
                </span>

                <span>
                    Información del colegiado
                </span>

                <span class="admin-breadcrumb__separator">
                    &gt;
                </span>

                <span
                    class="admin-breadcrumb__current"
                    aria-current="page">
                    Información laboral
                </span>
            </nav>

            <!-- VISTA 1: LISTA DE COLEGIADOS -->
            <div id="vistaColegiados">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Información laboral</h1>
                        <p>Selecciona un colegiado para consultar o gestionar su información laboral.</p>
                    </div>
                </div>

                <section class="maintenance-filter-bar">
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarColegiado" placeholder="Buscar por Nº de colegiatura o nombres..." autocomplete="off">
                    </div>
                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">

                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
                            <p id="totalColegiados">Consultando registros...</p>
                        </div>

                        <div class="maintenance-list-controls">

                            <div
                                class="maintenance-pagination"
                                id="paginacionColegiadosSuperior"
                                aria-label="Paginación superior de colegiados">
                            </div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaColegiados">Mostrar</label>
                                <select id="registrosPorPaginaColegiados" name="registrosPorPaginaColegiados" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                        </div>

                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--informacion-laboral-colegiados">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">Nº de colegiatura</th>
                                    <th scope="col">Nombres y apellidos</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaColegiadosBody">
                                <tr>
                                    <td colspan="3" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando colegiados...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">

                        <span id="resumenColegiados" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaColegiadosInferior">Mostrar</label>
                                <select id="registrosPorPaginaColegiadosInferior" name="registrosPorPaginaColegiadosInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div
                                class="maintenance-pagination"
                                id="paginacionColegiadosInferior"
                                aria-label="Paginación inferior de colegiados">
                            </div>

                        </div>

                    </footer>
                </section>
            </div>
            <!-- FIN VISTA 1 -->

            <!-- VISTA 2: INFORMACIÓN LABORAL DEL COLEGIADO -->
            <div id="vistaInformacionLaboralColegiado" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloColegiadoSeleccionado"><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Información laboral del colegiado</h1>
                        <p id="subtituloColegiadoSeleccionado">Nº de colegiatura: -</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverColegiados">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a colegiados</span>
                        </button>
                        <?php if ($canCreateInformacionLaboral): ?>
                            <button type="button" class="maintenance-primary-button" id="btnNuevaInformacionLaboral">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Nuevo registro laboral</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <section class="maintenance-list-card">

                    <header class="maintenance-list-card__header">

                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Registros laborales</h2>

                            <p id="totalInformacionLaboral">
                                Consultando información laboral...
                            </p>
                        </div>

                        <div class="maintenance-list-controls">

                            <div
                                class="maintenance-pagination"
                                id="paginacionInformacionLaboralSuperior"
                                aria-label="Paginación superior de información laboral">
                            </div>

                            <div class="maintenance-page-size">

                                <label for="registrosPorPaginaInformacionLaboral">
                                    Mostrar
                                </label>

                                <select
                                    id="registrosPorPaginaInformacionLaboral"
                                    name="registrosPorPaginaInformacionLaboral" data-cs-select>

                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>

                                </select>

                                <span class="maintenance-page-size__suffix">
                                    por página
                                </span>

                            </div>

                        </div>

                    </header>

                    <div class="maintenance-table-wrapper">

                        <table class="maintenance-data-table maintenance-data-table--informacion-laboral-detalle">

                            <thead>
                                <tr>
                                    <th scope="col">
                                        Centro laboral
                                    </th>

                                    <th scope="col">
                                        Cargo
                                    </th>

                                    <th scope="col">
                                        Ubicación
                                    </th>

                                    <th scope="col">
                                        Teléfono
                                    </th>

                                    <th scope="col">
                                        Actual
                                    </th>

                                    <?php if (
                                        $canEditInformacionLaboral
                                        || $canDeleteInformacionLaboral
                                    ): ?>
                                        <th
                                            scope="col"
                                            class="column-actions">
                                            Acciones
                                        </th>
                                    <?php endif; ?>
                                </tr>
                            </thead>

                            <tbody id="tablaInformacionLaboralBody">

                                <tr>
                                    <td
                                        colspan="<?= (
                                                        $canEditInformacionLaboral
                                                        || $canDeleteInformacionLaboral
                                                    ) ? 6 : 5; ?>"
                                        class="maintenance-table-empty">

                                        <i
                                            class="fa-solid fa-spinner fa-spin"
                                            aria-hidden="true"></i>

                                        <span>
                                            Cargando información laboral...
                                        </span>
                                    </td>
                                </tr>

                            </tbody>

                        </table>

                    </div>

                    <footer class="maintenance-list-card__footer">

                        <span id="resumenInformacionLaboral" class="maintenance-list-summary">
                            Cargando registros...
                        </span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">

                            <div class="maintenance-page-size">

                                <label for="registrosPorPaginaInformacionLaboralInferior">
                                    Mostrar
                                </label>

                                <select
                                    id="registrosPorPaginaInformacionLaboralInferior"
                                    name="registrosPorPaginaInformacionLaboralInferior" data-cs-select>

                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>

                                </select>

                                <span class="maintenance-page-size__suffix">
                                    por página
                                </span>

                            </div>

                            <div
                                class="maintenance-pagination"
                                id="paginacionInformacionLaboralInferior"
                                aria-label="Paginación inferior de información laboral">
                            </div>

                        </div>

                    </footer>

                </section>

            </div>
            <!-- FIN VISTA 2 -->

            <!-- VISTA 3: FORMULARIO DE INFORMACIÓN LABORAL A PANTALLA
                 COMPLETA (antes modal ancho; con 9 campos seguía
                 necesitando scroll interno incluso tras achicar el
                 espaciado global de los modales, así que pasa a su
                 propia pantalla, mismo mecanismo de vistas usado en
                 Convocatoria, Curso/Evento y Sanciones). El colegiado
                 ya no se elige aquí: llega implícito desde la VISTA 2
                 (colId por el hidden de abajo), igual que formacionColId
                 en formaciones_profesionales.php. -->
            <div id="vistaFormularioInformacionLaboral" hidden>

                <div class="maintenance-header">

                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> <span id="tituloVistaFormularioInformacionLaboral">Nuevo registro laboral</span></h1>

                        <p id="descripcionModalInformacionLaboral">
                            Completa los datos del centro laboral.
                        </p>
                    </div>

                    <div class="maintenance-header__actions">
                        <button
                            type="button"
                            class="maintenance-secondary-button"
                            id="btnVolverListaInformacionLaboral">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver al listado</span>
                        </button>
                    </div>

                </div>

                <section class="maintenance-list-card">

                    <form
                        id="formInformacionLaboral"
                        class="maintenance-form"
                        novalidate>

                        <input
                            type="hidden"
                            id="modoFormularioInformacionLaboral"
                            name="modo"
                            value="crear">

                        <input
                            type="hidden"
                            id="informacionLaboralId"
                            name="il_id"
                            value="">

                        <input
                            type="hidden"
                            id="informacionLaboralColId"
                            name="col_id"
                            value="">

                        <input
                            type="hidden"
                            id="informacionLaboralUbigeoId"
                            name="ubigeo_id"
                            value="">

                        <div class="maintenance-modal__body">

                            <div
                                id="mensajeFormularioInformacionLaboral"
                                class="maintenance-form-message"
                                role="alert"
                                aria-live="assertive"
                                hidden></div>

                            <div class="maintenance-form__grid">

                                <div
                                    class="maintenance-form__group maintenance-form__group--full">

                                    <label for="informacionLaboralCentro">
                                        Centro laboral
                                        <span
                                            class="maintenance-form__required"
                                            aria-hidden="true">
                                            *
                                        </span>
                                    </label>

                                    <select
                                        id="informacionLaboralCentro"
                                        name="cl_id"
                                        data-cs-select
                                        required>
                                        <option value="">Selecciona un centro laboral...</option>
                                    </select>

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralCentro"
                                        aria-live="polite"></small>

                                </div>

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralRuc">
                                        RUC
                                    </label>

                                    <input
                                        type="text"
                                        id="informacionLaboralRuc"
                                        name="il_ruc"
                                        maxlength="11"
                                        inputmode="numeric"
                                        placeholder="Se completa según el centro laboral"
                                        autocomplete="off"
                                        readonly>

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralRuc"
                                        aria-live="polite"></small>

                                </div>

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralCargo">
                                        Cargo
                                    </label>

                                    <input
                                        type="text"
                                        id="informacionLaboralCargo"
                                        name="il_cargo"
                                        maxlength="255"
                                        placeholder="Ejemplo: Periodista"
                                        autocomplete="organization-title">

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralCargo"
                                        aria-live="polite"></small>

                                </div>

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralFechaInicio">
                                        Fecha de inicio
                                    </label>

                                    <input
                                        type="date"
                                        id="informacionLaboralFechaInicio"
                                        name="il_fecha_inicio">

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralFechaInicio"
                                        aria-live="polite"></small>

                                </div>

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralFechaFin">
                                        Fecha de fin
                                    </label>

                                    <input
                                        type="date"
                                        id="informacionLaboralFechaFin"
                                        name="il_fecha_fin">

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralFechaFin"
                                        aria-live="polite"></small>

                                </div>

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralTelefono">
                                        Teléfono
                                    </label>

                                    <input
                                        type="tel"
                                        id="informacionLaboralTelefono"
                                        name="il_telefono"
                                        maxlength="255"
                                        placeholder="Ejemplo: 074226661"
                                        autocomplete="tel">

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralTelefono"
                                        aria-live="polite"></small>

                                </div>

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralCorreo">
                                        Correo corporativo
                                    </label>

                                    <input
                                        type="email"
                                        id="informacionLaboralCorreo"
                                        name="il_correo_corporativo"
                                        maxlength="255"
                                        placeholder="correo@empresa.com"
                                        autocomplete="email">

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralCorreo"
                                        aria-live="polite"></small>

                                </div>

                            </div>

                            <!-- Ubicación del centro laboral: cascada
                                 Departamento -> Provincia -> Distrito.
                                 Provincia y Distrito se habilitan recién
                                 al elegir el nivel anterior (ver
                                 informacion_laboral.js). -->
                            <div class="maintenance-form__grid maintenance-form__grid--3">

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralDepartamento">
                                        Departamento
                                    </label>

                                    <select
                                        id="informacionLaboralDepartamento"
                                        name="departamento_id" data-cs-select>
                                        <option value="">
                                            Selecciona un departamento
                                        </option>
                                    </select>

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralDepartamento"
                                        aria-live="polite"></small>

                                </div>

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralProvincia">
                                        Provincia
                                    </label>

                                    <select
                                        id="informacionLaboralProvincia"
                                        data-cs-select
                                        disabled>
                                        <option value="">
                                            Selecciona una provincia
                                        </option>
                                    </select>

                                </div>

                                <div class="maintenance-form__group">

                                    <label for="informacionLaboralDistrito">
                                        Distrito
                                    </label>

                                    <select
                                        id="informacionLaboralDistrito"
                                        data-cs-select
                                        disabled>
                                        <option value="">
                                            Selecciona un distrito
                                        </option>
                                    </select>

                                    <small
                                        class="maintenance-form__error"
                                        id="errorInformacionLaboralUbigeo"
                                        aria-live="polite"></small>

                                </div>

                            </div>

                            <div class="maintenance-form__group">
                                <div class="maintenance-form__checkbox">
                                    <input type="checkbox" id="informacionLaboralActual">
                                    <label for="informacionLaboralActual">Es el centro laboral actual del colegiado</label>
                                </div>
                            </div>

                        </div>

                        <footer class="maintenance-modal__footer">

                            <button
                                type="button"
                                class="maintenance-secondary-button"
                                id="btnCancelarInformacionLaboral">
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="maintenance-primary-button"
                                id="btnGuardarInformacionLaboral">

                                <i
                                    class="fa-solid fa-floppy-disk"
                                    aria-hidden="true"></i>

                                <span id="textoBtnGuardarInformacionLaboral">
                                    Guardar registro
                                </span>
                            </button>

                        </footer>

                    </form>

                </section>

            </div>
            <!-- FIN VISTA 2 -->

            <!-- Modal de confirmación para eliminar información laboral -->
            <div
                class="maintenance-modal"
                id="modalEliminarInformacionLaboral"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tituloModalEliminarInformacionLaboral"
                aria-describedby="descripcionModalEliminarInformacionLaboral"
                hidden>

                <div
                    class="maintenance-modal__backdrop"
                    data-close-modal="eliminar-informacion-laboral"></div>

                <div
                    class="maintenance-modal__dialog
               maintenance-modal__dialog--confirmation">

                    <header class="maintenance-modal__header">

                        <div>
                            <h2 id="tituloModalEliminarInformacionLaboral">
                                Eliminar información laboral
                            </h2>

                            <p>
                                Confirma la eliminación permanente.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="maintenance-modal__close"
                            id="btnCerrarModalEliminarInformacionLaboral"
                            aria-label="Cerrar confirmación"
                            title="Cerrar">

                            <i
                                class="fa-solid fa-xmark"
                                aria-hidden="true"></i>
                        </button>

                    </header>

                    <div class="maintenance-modal__body">

                        <div
                            class="maintenance-confirmation-icon
                       maintenance-confirmation-icon--delete"
                            aria-hidden="true">

                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">

                            <p
                                class="maintenance-confirmation-message"
                                id="descripcionModalEliminarInformacionLaboral">
                                ¿Deseas eliminar permanentemente este registro laboral?
                            </p>

                            <p class="maintenance-confirmation-help">
                                Esta acción no se puede deshacer.
                            </p>

                        </div>

                        <input
                            type="hidden"
                            id="informacionLaboralEliminarId"
                            value="">

                        <div
                            class="maintenance-form-message"
                            id="mensajeEliminarInformacionLaboral"
                            role="alert"
                            aria-live="assertive"
                            hidden></div>

                    </div>

                    <footer class="maintenance-modal__footer">

                        <button
                            type="button"
                            class="maintenance-secondary-button"
                            id="btnCancelarEliminarInformacionLaboral">
                            Cancelar
                        </button>

                        <button
                            type="button"
                            class="maintenance-primary-button
                       maintenance-primary-button--delete"
                            id="btnConfirmarEliminarInformacionLaboral">

                            <i
                                class="fa-solid fa-trash-can"
                                aria-hidden="true"></i>

                            <span id="textoBtnConfirmarEliminarInformacionLaboral">
                                Eliminar
                            </span>
                        </button>

                    </footer>

                </div>
            </div>
        </main>
    </section>
</div>



<script>
    window.basePath = <?= json_encode(
                            $basePath,
                            JSON_UNESCAPED_SLASHES
                                | JSON_UNESCAPED_UNICODE
                        ); ?>;
</script>

<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/informacion_laboral.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/colegiatura/colegiado/informacion_laboral.js'); ?>"></script>

</body>

</html>