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

$pageTitle = 'Tipo de grado académico';

$currentSection = 'colegiado';
$currentSubsection = 'grados_academicos';

/*
|--------------------------------------------------------------------------
| Permisos temporales
|--------------------------------------------------------------------------
|
| Más adelante se reemplazará por hasPermission().
*/

$canCreateGradoAcademico = true;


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
                    Administrar
                </span>

                <span class="admin-breadcrumb__separator">
                    &gt;
                </span>

                <span
                    class="admin-breadcrumb__current"
                    aria-current="page">
                    Tipo de grado académico
                </span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">

                <div class="maintenance-header__content">

                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tipo de grado académico</h1>

                    <p>
                        Administra los grados académicos
                        asignables a los colegiados.
                    </p>

                </div>

                <?php if ($canCreateGradoAcademico): ?>

                    <button
                        type="button"
                        class="maintenance-primary-button"
                        id="btnNuevoGradoAcademico">
                        <i
                            class="fa-solid fa-plus"
                            aria-hidden="true"></i>

                        <span>Nuevo grado académico</span>
                    </button>

                <?php endif; ?>

            </div>
            <!-- Barra de búsqueda y filtros -->
            <section
                class="maintenance-filter-bar"
                aria-label="Búsqueda y filtros de grados académicos">
                <div class="maintenance-search">

                    <i
                        class="fa-solid fa-magnifying-glass"
                        aria-hidden="true"></i>

                    <input
                        type="search"
                        id="buscarGradoAcademico"
                        name="buscarGradoAcademico"
                        placeholder="Buscar por nombre..."
                        autocomplete="off"
                        aria-label="Buscar grados académicos">

                </div>

                <div class="maintenance-filter">

                    <label for="filtrarGradoAcademico">
                        Estado
                    </label>

                    <select
                        id="filtrarGradoAcademico"
                        name="filtrarGradoAcademico" data-cs-select>
                        <option value="">
                            Todos los estados
                        </option>

                        <option value="1">
                            Activo
                        </option>

                        <option value="0">
                            Inactivo
                        </option>
                    </select>

                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosGradosAcademicos">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de categorías -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">

                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tipo de grado académico</h2>

                        <p id="totalGradosAcademicos">
                            Consultando grados académicos...
                        </p>
                    </div>

                    <div class="maintenance-list-controls">

                        <div
                            class="maintenance-pagination"
                            id="paginacionGradosAcademicosSuperior"
                            aria-label="Paginación superior de grados académicos">
                        </div>

                        <div class="maintenance-page-size">

                            <label for="registrosPorPaginaGradosAcademicos">
                                Mostrar
                            </label>

                            <select
                                id="registrosPorPaginaGradosAcademicos"
                                name="registrosPorPaginaGradosAcademicos" data-cs-select>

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

                    <table class="maintenance-data-table maintenance-data-table--grados-academicos">

                        <thead>
                            <tr>
                                <th scope="col" class="column-id">
                                    ID
                                </th>

                                <th scope="col">
                                    Nombre
                                </th>

                                <th scope="col">
                                    Estado
                                </th>

                                <th scope="col" class="column-actions">
                                    Acciones
                                </th>
                            </tr>
                        </thead>

                        <tbody id="tablaGradosAcademicosBody">

                            <tr>
                                <td
                                    colspan="4"
                                    class="maintenance-table-empty">
                                    <i
                                        class="fa-solid fa-spinner fa-spin"
                                        aria-hidden="true"></i>

                                    <span>Cargando grados académicos...</span>
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

                <footer class="maintenance-list-card__footer">

                    <span id="resumenGradosAcademicos" class="maintenance-list-summary">
                        Cargando registros...
                    </span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">

                        <div class="maintenance-page-size">

                            <label for="registrosPorPaginaGradosAcademicosInferior">
                                Mostrar
                            </label>

                            <select
                                id="registrosPorPaginaGradosAcademicosInferior"
                                name="registrosPorPaginaGradosAcademicosInferior" data-cs-select>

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
                            id="paginacionGradosAcademicosInferior"
                            aria-label="Paginación inferior de grados académicos">
                        </div>

                    </div>

                </footer>

            </section>

            <!-- Modal para crear y editar categorías -->
            <div
                class="maintenance-modal"
                id="modalGradoAcademico"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tituloModalGradoAcademico"
                hidden>
                <!-- Fondo oscuro -->
                <div
                    class="maintenance-modal__backdrop"
                    data-close-modal="categoria"></div>

                <!-- Ventana del modal -->
                <div class="maintenance-modal__dialog">

                    <header class="maintenance-modal__header">

                        <div>
                            <h2 id="tituloModalGradoAcademico">
                                Nuevo grado académico
                            </h2>

                            <p id="descripcionModalGradoAcademico">
                                Completa los datos del grado académico.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="maintenance-modal__close"
                            id="btnCerrarModalGradoAcademico"
                            aria-label="Cerrar formulario"
                            title="Cerrar">
                            <i
                                class="fa-solid fa-xmark"
                                aria-hidden="true"></i>
                        </button>

                    </header>

                    <form
                        id="formGradoAcademico"
                        class="maintenance-form"
                        novalidate>
                        <!-- Determina si se está creando o editando -->
                        <input
                            type="hidden"
                            id="modoFormularioGradoAcademico"
                            name="modo"
                            value="crear">

                        <!-- ID utilizado durante la edición -->
                        <input
                            type="hidden"
                            id="gradoAcademicoId"
                            name="ga_id"
                            value="">

                        <div class="maintenance-modal__body">

                            <!-- Mensaje general del formulario -->
                            <div
                                id="mensajeFormularioGradoAcademico"
                                class="maintenance-form-message"
                                role="alert"
                                aria-live="assertive"
                                hidden></div>

                            <!-- Campo nombre -->
                            <div class="maintenance-form__group">

                                <label for="gradoAcademicoNombre">
                                    Nombre
                                    <span
                                        class="maintenance-form__required"
                                        aria-hidden="true">
                                        *
                                    </span>
                                </label>

                                <input
                                    type="text"
                                    id="gradoAcademicoNombre"
                                    name="ga_nombre"
                                    maxlength="255"
                                    placeholder="Ejemplo: Bachiller"
                                    autocomplete="off"
                                    required>

                                <small
                                    class="maintenance-form__error"
                                    id="errorgradoAcademicoNombre"
                                    aria-live="polite"></small>

                            </div>


                        </div>

                        <footer class="maintenance-modal__footer">

                            <button
                                type="button"
                                class="maintenance-secondary-button"
                                id="btnCancelarGradoAcademico">
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="maintenance-primary-button"
                                id="btnGuardarGradoAcademico">
                                <i
                                    class="fa-solid fa-floppy-disk"
                                    aria-hidden="true"></i>

                                <span id="textobtnGuardarGradoAcademico">
                                    Guardar grado académico
                                </span>
                            </button>

                        </footer>

                    </form>

                </div>


            </div>

            <!-- Modal de confirmación para cambiar estado -->
            <div
                class="maintenance-modal"
                id="modalEstadoRegistroHabilitacion"
                role="dialog"
                aria-modal="true"
                aria-labelledby="titulomodalEstadoRegistroHabilitacion"
                aria-describedby="descripcionmodalEstadoRegistroHabilitacion"
                hidden>
                <!-- Fondo oscuro -->
                <div
                    class="maintenance-modal__backdrop"
                    data-close-modal="estado-categoria"></div>

                <!-- Ventana de confirmación -->
                <div
                    class="maintenance-modal__dialog
               maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">

                        <div>
                            <h2 id="titulomodalEstadoRegistroHabilitacion">
                                Cambiar estado
                            </h2>

                            <p>
                                Confirma la operación seleccionada.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="maintenance-modal__close"
                            id="btnCerrarmodalEstadoRegistroHabilitacion"
                            aria-label="Cerrar confirmación"
                            title="Cerrar">
                            <i
                                class="fa-solid fa-xmark"
                                aria-hidden="true"></i>
                        </button>

                    </header>

                    <div class="maintenance-modal__body">

                        <div
                            class="maintenance-confirmation-icon"
                            id="iconomodalEstadoRegistroHabilitacion"
                            aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">

                            <p
                                class="maintenance-confirmation-message"
                                id="descripcionmodalEstadoRegistroHabilitacion">
                                ¿Deseas cambiar el estado de esta categoría?
                            </p>

                            <p
                                class="maintenance-confirmation-help"
                                id="ayudamodalEstadoRegistroHabilitacion">
                                La categoría conservará sus relaciones existentes.
                            </p>

                        </div>

                        <!-- ID de la categoría seleccionada -->
                        <input
                            type="hidden"
                            id="gradoAcademicoEstadoId"
                            value="">

                        <!-- Nuevo estado que se aplicará -->
                        <input
                            type="hidden"
                            id="gradoAcademicoNuevoEstado"
                            value="">

                        <!-- Mensaje de error -->
                        <div
                            class="maintenance-form-message"
                            id="mensajeEstadoRegistroHabilitacion"
                            role="alert"
                            aria-live="assertive"
                            hidden></div>

                    </div>

                    <footer class="maintenance-modal__footer">

                        <button
                            type="button"
                            class="maintenance-secondary-button"
                            id="btnCancelarEstadoRegistroHabilitacion">
                            Cancelar
                        </button>

                        <button
                            type="button"
                            class="maintenance-primary-button"
                            id="btnConfirmarEstadoRegistroHabilitacion">
                            <i
                                class="fa-solid fa-power-off"
                                aria-hidden="true"></i>

                            <span id="textobtnConfirmarEstadoRegistroHabilitacion">
                                Confirmar
                            </span>
                        </button>

                    </footer>

                </div>
            </div>

            <!-- Modal de confirmación para eliminar categoría -->
            <div
                class="maintenance-modal"
                id="modalEliminarGradoAcademico"
                role="dialog"
                aria-modal="true"
                aria-labelledby="titulomodalEliminarGradoAcademico"
                aria-describedby="descripcionmodalEliminarGradoAcademico"
                hidden>
                <!-- Fondo oscuro -->
                <div
                    class="maintenance-modal__backdrop"
                    data-close-modal="eliminar-categoria"></div>

                <!-- Ventana de confirmación -->
                <div
                    class="maintenance-modal__dialog
               maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">

                        <div>
                            <h2 id="titulomodalEliminarGradoAcademico">
                                Eliminar categoría
                            </h2>

                            <p>
                                Confirma la eliminación permanente.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="maintenance-modal__close"
                            id="btnCerrarmodalEliminarGradoAcademico"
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
                                id="descripcionmodalEliminarGradoAcademico">
                                ¿Deseas eliminar permanentemente esta categoría?
                            </p>

                            <p class="maintenance-confirmation-help">
                                La operación solo se realizará si la categoría
                                no está asignada a ningún colegiado.
                                Esta acción no se puede deshacer.
                            </p>

                        </div>

                        <!-- Identificador de la categoría seleccionada -->
                        <input
                            type="hidden"
                            id="gradoAcademicoEliminarId"
                            value="">

                        <!-- Mensaje de error o bloqueo -->
                        <div
                            class="maintenance-form-message"
                            id="mensajeEliminarGradoAcademico"
                            role="alert"
                            aria-live="assertive"
                            hidden></div>

                    </div>

                    <footer class="maintenance-modal__footer">

                        <button
                            type="button"
                            class="maintenance-secondary-button"
                            id="btnCancelarEliminarGradoAcademico">
                            Cancelar
                        </button>

                        <button
                            type="button"
                            class="maintenance-primary-button
                       maintenance-primary-button--delete"
                            id="btnConfirmarEliminarGradoAcademico">
                            <i
                                class="fa-solid fa-trash-can"
                                aria-hidden="true"></i>

                            <span id="textobtnConfirmarEliminarGradoAcademico">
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
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/grados_academicos.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/colegiatura/colegiado/grados_academicos.js'); ?>"></script>

</body>

</html>