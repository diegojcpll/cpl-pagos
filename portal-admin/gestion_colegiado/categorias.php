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

$pageTitle = 'Gestión de categorías';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'colegiatura';
$currentSubsection = 'categorias';

/*
|--------------------------------------------------------------------------
| Permisos temporales
|--------------------------------------------------------------------------
|
| Más adelante se reemplazará por hasPermission().
*/

$canCreateCategoria = true;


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
                    Colegiatura
                </span>

                <span class="admin-breadcrumb__separator">
                    &gt;
                </span>

                <span
                    class="admin-breadcrumb__current"
                    aria-current="page">
                    Categorías
                </span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">

                <div class="maintenance-header__content">

                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Gestión de categorías</h1>

                    <p>
                        Administra las categorías asignables
                        a los colegiados.
                    </p>

                </div>

                <?php if ($canCreateCategoria): ?>

                    <button
                        type="button"
                        class="maintenance-primary-button"
                        id="btnNuevaCategoria">
                        <i
                            class="fa-solid fa-plus"
                            aria-hidden="true"></i>

                        <span>Nueva categoría</span>
                    </button>

                <?php endif; ?>

            </div>
            <!-- Barra de búsqueda y filtros -->
            <section
                class="maintenance-filter-bar"
                aria-label="Búsqueda y filtros de categorías">
                <div class="maintenance-search">

                    <i
                        class="fa-solid fa-magnifying-glass"
                        aria-hidden="true"></i>

                    <input
                        type="search"
                        id="buscarCategoria"
                        name="buscarCategoria"
                        placeholder="Buscar por nombre o abreviatura..."
                        autocomplete="off"
                        aria-label="Buscar categorías">

                </div>

                <div class="maintenance-filter">

                    <label for="filtrarEstadoCategoria">
                        Estado
                    </label>

                    <select
                        id="filtrarEstadoCategoria"
                        name="filtrarEstadoCategoria"
                        data-cs-select>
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

                <button
                    type="button"
                    class="maintenance-secondary-button"
                    id="btnLimpiarFiltrosCategoria">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de categorías -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">

                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Categorías registradas</h2>

                        <p id="totalCategorias">
                            Consultando categorías...
                        </p>
                    </div>

                    <div class="maintenance-list-controls">

                        <div
                            class="maintenance-pagination"
                            id="paginacionCategoriasSuperior"
                            aria-label="Paginación superior de categorías">
                        </div>

                        <div class="maintenance-page-size">

                            <label for="registrosPorPaginaCategorias">
                                Mostrar
                            </label>

                            <select
                                id="registrosPorPaginaCategorias"
                                name="registrosPorPaginaCategorias" data-cs-select>

                                <option value="todos">
                                    Todos
                                </option>

                                <option value="5">
                                    5
                                </option>

                                <option value="10">
                                    10
                                </option>

                                <option value="15">
                                    15
                                </option>

                            </select>

                            <span class="maintenance-page-size__suffix">
                                por página
                            </span>

                        </div>

                    </div>

                </header>

                <div class="maintenance-table-wrapper">

                    <table class="maintenance-data-table maintenance-data-table--categorias">

                        <thead>
                            <tr>
                                <th scope="col" class="column-id">
                                    ID
                                </th>

                                <th scope="col">
                                    Nombre
                                </th>

                                <th scope="col">
                                    Abreviatura
                                </th>

                                <th scope="col">
                                    Estado
                                </th>

                                <th scope="col" class="column-actions">
                                    Acciones
                                </th>
                            </tr>
                        </thead>

                        <tbody id="tablaCategoriasBody">

                            <tr>
                                <td
                                    colspan="5"
                                    class="maintenance-table-empty">
                                    <i
                                        class="fa-solid fa-spinner fa-spin"
                                        aria-hidden="true"></i>

                                    <span>Cargando categorías...</span>
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

                <footer class="maintenance-list-card__footer">

                    <span id="resumenCategorias" class="maintenance-list-summary">
                        Cargando registros...
                    </span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">

                        <div class="maintenance-page-size">

                            <label for="registrosPorPaginaCategoriasInferior">
                                Mostrar
                            </label>

                            <select
                                id="registrosPorPaginaCategoriasInferior"
                                name="registrosPorPaginaCategoriasInferior" data-cs-select>

                                <option value="todos">Todos</option>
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
                            id="paginacionCategoriasInferior"
                            aria-label="Paginación inferior de categorías">
                        </div>

                    </div>

                </footer>

            </section>

            <!-- Modal para crear y editar categorías -->
            <div
                class="maintenance-modal"
                id="modalCategoria"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tituloModalCategoria"
                hidden>
                <!-- Fondo oscuro -->
                <div
                    class="maintenance-modal__backdrop"
                    data-close-modal="categoria"></div>

                <!-- Ventana del modal -->
                <div class="maintenance-modal__dialog">

                    <header class="maintenance-modal__header">

                        <div>
                            <h2 id="tituloModalCategoria">
                                Nueva categoría
                            </h2>

                            <p id="descripcionModalCategoria">
                                Completa los datos de la categoría.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="maintenance-modal__close"
                            id="btnCerrarModalCategoria"
                            aria-label="Cerrar formulario"
                            title="Cerrar">
                            <i
                                class="fa-solid fa-xmark"
                                aria-hidden="true"></i>
                        </button>

                    </header>

                    <form
                        id="formCategoria"
                        class="maintenance-form"
                        novalidate>
                        <!-- Determina si se está creando o editando -->
                        <input
                            type="hidden"
                            id="modoFormularioCategoria"
                            name="modo"
                            value="crear">

                        <!-- ID utilizado durante la edición -->
                        <input
                            type="hidden"
                            id="categoriaId"
                            name="cat_id"
                            value="">

                        <div class="maintenance-modal__body">

                            <!-- Mensaje general del formulario -->
                            <div
                                id="mensajeFormularioCategoria"
                                class="maintenance-form-message"
                                role="alert"
                                aria-live="assertive"
                                hidden></div>

                            <!-- Campo nombre -->
                            <div class="maintenance-form__group">

                                <label for="categoriaNombre">
                                    Nombre
                                    <span
                                        class="maintenance-form__required"
                                        aria-hidden="true">
                                        *
                                    </span>
                                </label>

                                <input
                                    type="text"
                                    id="categoriaNombre"
                                    name="cat_nombre"
                                    maxlength="255"
                                    placeholder="Ejemplo: Ordinario"
                                    autocomplete="off"
                                    required>

                                <small
                                    class="maintenance-form__error"
                                    id="errorCategoriaNombre"
                                    aria-live="polite"></small>

                            </div>

                            <!-- Campo abreviatura -->
                            <div class="maintenance-form__group">

                                <label for="categoriaAbreviatura">
                                    Abreviatura
                                    <span
                                        class="maintenance-form__required"
                                        aria-hidden="true">
                                        *
                                    </span>
                                </label>

                                <input
                                    type="text"
                                    id="categoriaAbreviatura"
                                    name="cat_abreviatura"
                                    maxlength="3"
                                    placeholder="Ejemplo: ORD"
                                    autocomplete="off"
                                    required>

                                <small class="maintenance-form__help">
                                    Ingresa exactamente tres letras.
                                </small>

                                <small
                                    class="maintenance-form__error"
                                    id="errorCategoriaAbreviatura"
                                    aria-live="polite"></small>

                            </div>

                        </div>

                        <footer class="maintenance-modal__footer">

                            <button
                                type="button"
                                class="maintenance-secondary-button"
                                id="btnCancelarCategoria">
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="maintenance-primary-button"
                                id="btnGuardarCategoria">
                                <i
                                    class="fa-solid fa-floppy-disk"
                                    aria-hidden="true"></i>

                                <span id="textoBtnGuardarCategoria">
                                    Guardar categoría
                                </span>
                            </button>

                        </footer>

                    </form>

                </div>


            </div>

            <!-- Modal de confirmación para cambiar estado -->
            <div
                class="maintenance-modal"
                id="modalEstadoCategoria"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tituloModalEstadoCategoria"
                aria-describedby="descripcionModalEstadoCategoria"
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
                            <h2 id="tituloModalEstadoCategoria">
                                Cambiar estado
                            </h2>

                            <p>
                                Confirma la operación seleccionada.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="maintenance-modal__close"
                            id="btnCerrarModalEstadoCategoria"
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
                            id="iconoModalEstadoCategoria"
                            aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">

                            <p
                                class="maintenance-confirmation-message"
                                id="descripcionModalEstadoCategoria">
                                ¿Deseas cambiar el estado de esta categoría?
                            </p>

                            <p
                                class="maintenance-confirmation-help"
                                id="ayudaModalEstadoCategoria">
                                La categoría conservará sus relaciones existentes.
                            </p>

                        </div>

                        <!-- ID de la categoría seleccionada -->
                        <input
                            type="hidden"
                            id="categoriaEstadoId"
                            value="">

                        <!-- Nuevo estado que se aplicará -->
                        <input
                            type="hidden"
                            id="categoriaNuevoEstado"
                            value="">

                        <!-- Mensaje de error -->
                        <div
                            class="maintenance-form-message"
                            id="mensajeEstadoCategoria"
                            role="alert"
                            aria-live="assertive"
                            hidden></div>

                    </div>

                    <footer class="maintenance-modal__footer">

                        <button
                            type="button"
                            class="maintenance-secondary-button"
                            id="btnCancelarEstadoCategoria">
                            Cancelar
                        </button>

                        <button
                            type="button"
                            class="maintenance-primary-button"
                            id="btnConfirmarEstadoCategoria">
                            <i
                                class="fa-solid fa-power-off"
                                aria-hidden="true"></i>

                            <span id="textoBtnConfirmarEstadoCategoria">
                                Confirmar
                            </span>
                        </button>

                    </footer>

                </div>
            </div>

            <!-- Modal de confirmación para eliminar categoría -->
            <div
                class="maintenance-modal"
                id="modalEliminarCategoria"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tituloModalEliminarCategoria"
                aria-describedby="descripcionModalEliminarCategoria"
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
                            <h2 id="tituloModalEliminarCategoria">
                                Eliminar categoría
                            </h2>

                            <p>
                                Confirma la eliminación permanente.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="maintenance-modal__close"
                            id="btnCerrarModalEliminarCategoria"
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
                                id="descripcionModalEliminarCategoria">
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
                            id="categoriaEliminarId"
                            value="">

                        <!-- Mensaje de error o bloqueo -->
                        <div
                            class="maintenance-form-message"
                            id="mensajeEliminarCategoria"
                            role="alert"
                            aria-live="assertive"
                            hidden></div>

                    </div>

                    <footer class="maintenance-modal__footer">

                        <button
                            type="button"
                            class="maintenance-secondary-button"
                            id="btnCancelarEliminarCategoria">
                            Cancelar
                        </button>

                        <button
                            type="button"
                            class="maintenance-primary-button
                       maintenance-primary-button--delete"
                            id="btnConfirmarEliminarCategoria">
                            <i
                                class="fa-solid fa-trash-can"
                                aria-hidden="true"></i>

                            <span id="textoBtnConfirmarEliminarCategoria">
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

<script src="<?= e($basePath); ?>/assets/js/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>

<script src="<?= e($basePath); ?>/assets/js/gestion_colegiado/categorias.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/gestion_colegiado/categorias.js'); ?>"></script>

</body>

</html>