<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('miembros_vitalicios', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
*/

$pageTitle = 'Miembros vitalicios';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'colegiado';
$currentSubsection = 'miembros_vitalicios';

$canEditColegiado = hasPermission('miembros_vitalicios', 'edit');
$canExportColegiado = hasPermission('miembros_vitalicios', 'export');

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
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">
                    Dashboard
                </a>

                <span class="admin-breadcrumb__separator">&gt;</span>

                <span>Colegiado</span>

                <span class="admin-breadcrumb__separator">&gt;</span>

                <span class="admin-breadcrumb__current" aria-current="page">
                    Miembros vitalicios
                </span>
            </nav>

            <!-- Encabezado del mantenimiento: mismo patrón .maintenance-header
                 que categorias.php. Sin botón "Nuevo" -- esta página no crea
                 colegiados, solo gestiona su estado/categoría (la
                 incorporación de nuevos colegiados es un módulo aparte,
                 todavía no construido: "Incorporar colegiados"). -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Miembros vitalicios</h1>
                    <p>
                        Colegiados y su estado (Ordinario, Transitorio, Honorario o Vitalicio).
                        La condición de <strong>Vitalicio</strong> exige 70 años cumplidos y estar
                        al día en las cotizaciones (Art. 17° del Estatuto).
                    </p>
                </div>
            </div>

            <!-- Barra de búsqueda y filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de colegiados">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input
                        type="search"
                        id="buscarColegiado"
                        name="buscarColegiado"
                        placeholder="Buscar por nombre o DNI..."
                        autocomplete="off"
                        aria-label="Buscar colegiados">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoColegiado">Estado</label>
                    <select id="filtrarEstadoColegiado" name="filtrarEstadoColegiado" data-cs-select>
                        <option value="">Todos los estados</option>
                        <!-- Las opciones reales (Ordinario/Transitorio/Honorario/Vitalicio)
                             se completan por JS a partir de los datos cargados,
                             para no duplicar el catálogo de categorías aquí. -->
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>

                <?php if ($canExportColegiado): ?>
                    <button type="button" class="maintenance-secondary-button" id="btnExportarColegiados">
                        <i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i>
                        <span>Exportar</span>
                    </button>
                <?php endif; ?>
            </section>

            <!-- Listado de colegiados -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
                        <p id="totalColegiados">Consultando colegiados...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionColegiadosSuperior"
                            aria-label="Paginación superior de colegiados"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaColegiados">Mostrar</label>
                            <select id="registrosPorPaginaColegiados" name="registrosPorPaginaColegiados" data-cs-select>
                                <option value="todos" selected>Todos</option>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--miembros-vitalicios">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Colegiado</th>
                                <th scope="col">DNI</th>
                                <th scope="col">Edad</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaColegiadosBody">
                            <tr>
                                <td colspan="6" class="maintenance-table-empty">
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
                                <option value="todos" selected>Todos</option>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionColegiadosInferior"
                            aria-label="Paginación inferior de colegiados"></div>
                    </div>
                </footer>

            </section>

            <!-- =====================================================
                MODAL: VER (ficha de solo lectura)
            ===================================================== -->
            <div
                class="maintenance-modal"
                id="modalVerColegiado"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tituloModalVerColegiado"
                hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="ver-colegiado"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalVerColegiado">Ficha del colegiado</h2>
                            <p id="descripcionModalVerColegiado">Información registrada en el sistema.</p>
                        </div>

                        <button
                            type="button"
                            class="maintenance-modal__close"
                            id="btnCerrarModalVerColegiado"
                            aria-label="Cerrar"
                            title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <dl class="maintenance-detail-grid" id="verColegiadoContenido"></dl>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCerrarVerColegiado2">
                            Cerrar
                        </button>
                    </footer>
                </div>
            </div>

            <?php if ($canEditColegiado): ?>
                <!-- =====================================================
                    MODAL: EDITAR ESTADO DEL COLEGIADO
                ===================================================== -->
                <div
                    class="maintenance-modal"
                    id="modalEditarColegiado"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="tituloModalEditarColegiado"
                    hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="editar-colegiado"></div>

                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEditarColegiado">Editar estado del colegiado</h2>
                                <p id="descripcionModalEditarColegiado">
                                    Cambia la categoría/estado registrada del colegiado.
                                </p>
                            </div>

                            <button
                                type="button"
                                class="maintenance-modal__close"
                                id="btnCerrarModalEditarColegiado"
                                aria-label="Cerrar formulario"
                                title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formEditarColegiado" class="maintenance-form" novalidate>
                            <input type="hidden" id="editarColegiadoId" name="col_id" value="">

                            <div class="maintenance-modal__body">
                                <div
                                    id="mensajeFormularioColegiado"
                                    class="maintenance-form-message"
                                    role="alert"
                                    aria-live="assertive"
                                    hidden></div>

                                <div class="maintenance-form__group">
                                    <label>Colegiado</label>
                                    <p class="maintenance-form__static" id="editarColegiadoNombreDni"></p>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="editarColegiadoEstado">
                                        Estado
                                        <span class="maintenance-form__required" aria-hidden="true">*</span>
                                    </label>

                                    <select id="editarColegiadoEstado" name="cat_id" data-cs-select required></select>

                                    <small class="maintenance-form__error" id="errorEditarColegiadoEstado" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="editarColegiadoFechaNacimiento">
                                        Fecha de nacimiento
                                    </label>

                                    <input
                                        type="date"
                                        id="editarColegiadoFechaNacimiento"
                                        name="per_fecha_nacimiento">

                                    <small class="maintenance-form__help" id="ayudaEdadColegiado"></small>
                                    <small class="maintenance-form__error" id="errorEditarColegiadoFechaNacimiento" aria-live="polite"></small>
                                </div>

                                <!-- Solo se muestra cuando el Estado elegido es "Vitalicio" -->
                                <div class="maintenance-requisitos" id="bloqueRequisitosVitalicio" hidden>
                                    <p class="maintenance-requisitos__titulo">
                                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                        Requisitos del Art. 17° del Estatuto para acreditar Miembro Vitalicio
                                    </p>

                                    <ul class="maintenance-requisitos__lista" id="listaRequisitosVitalicio"></ul>

                                    <div class="maintenance-form__group">
                                        <label for="editarColegiadoResolucion">
                                            N° de resolución del Consejo Directivo
                                            <span class="maintenance-form__required" aria-hidden="true">*</span>
                                        </label>

                                        <input
                                            type="text"
                                            id="editarColegiadoResolucion"
                                            name="col_resolucion_vitalicio"
                                            maxlength="100"
                                            placeholder="Ej: R.C.D.N. 045-2026-CPP"
                                            autocomplete="off">

                                        <small class="maintenance-form__help">
                                            Documento con el que el Consejo Directivo acredita formalmente la condición (Art. 17°).
                                        </small>

                                        <small class="maintenance-form__error" id="errorEditarColegiadoResolucion" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="editarColegiadoFechaVitalicio">
                                            Fecha de acreditación
                                        </label>

                                        <input
                                            type="date"
                                            id="editarColegiadoFechaVitalicio"
                                            name="col_fecha_vitalicio">

                                        <small class="maintenance-form__help">
                                            Si se deja vacío, se registra la fecha de hoy.
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarEditarColegiado">
                                    Cancelar
                                </button>

                                <button type="submit" class="maintenance-primary-button" id="btnGuardarEditarColegiado">
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarColegiado">Guardar cambios</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

        </main>

    </section>

</div>

<script>
    window.miembrosVitaliciosPermissions = {
        canEdit: <?= $canEditColegiado ? 'true' : 'false'; ?>,
        canExport: <?= $canExportColegiado ? 'true' : 'false'; ?>,
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/gestion_colegiado/miembros_vitalicios.js?v=<?= assetVersion($projectRoot . '/assets/js/gestion_colegiado/miembros_vitalicios.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>

</body>

</html>
