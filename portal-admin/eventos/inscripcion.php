<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('inscripcion', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Los 3 archivos que llegaron (portal-admin/eventos/inscripcion.php) ya
| vivían conceptualmente en el lugar correcto: admin_menu.php ya tenía un
| ítem "Inscripción" (clave 'inscripcion_eventos', deshabilitado, sin
| URL) en Eventos > Eventos, justo debajo de "Gestionar eventos". Se
| reemplaza ese cascarón en su lugar -- se renombra la clave a
| 'inscripcion' (coincide con la tabla real y con el módulo de permisos
| que ya usan los 3 archivos originales).
|
| Nota importante sobre ins_estado: a diferencia de todos los demás
| "estado" del sistema, INSCRIPCION.ins_estado NO es un booleano '1'/'0'
| -- los 2 registros reales tienen ins_estado = 'I' (código categórico,
| probablemente "Inscrito"). Por eso este formulario NO tiene switch
| Activo/Inactivo ni acción cambiar_estado: se editaría con un campo de
| texto corto que preserva el código real, para no sobrescribirlo con un
| valor booleano incorrecto (ver comentario en api/inscripcion.php).
*/

$pageTitle = 'Inscripciones';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'eventos';
$currentSubsection = 'inscripcion';

$canCreateInscripcion = hasPermission('inscripcion', 'create');
$canEditInscripcion = hasPermission('inscripcion', 'edit');
$canDeleteInscripcion = hasPermission('inscripcion', 'delete');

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
                <span>Eventos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Inscripciones</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Inscripciones</h1>
                    <p>Gestiona las inscripciones de personas a cursos y eventos.</p>
                </div>

                <?php if ($canCreateInscripcion): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevaInscripcion">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nueva inscripción</span>
                    </button>
                <?php endif; ?>
            </div>

            <!-- Barra de búsqueda y filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de inscripciones">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarInscripcion" name="buscarInscripcion" placeholder="Buscar por persona o curso..." autocomplete="off" aria-label="Buscar inscripciones">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarCursoInscripcion">Curso / Evento</label>
                    <select id="filtrarCursoInscripcion" name="filtrarCursoInscripcion" data-cs-select>
                        <option value="">Todos los cursos</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosInscripcion">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado de inscripciones -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Inscripciones registradas</h2>
                        <p id="totalInscripciones">Consultando inscripciones...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionInscripcionesSuperior" aria-label="Paginación superior de inscripciones"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaInscripciones">Mostrar</label>
                            <select id="registrosPorPaginaInscripciones" name="registrosPorPaginaInscripciones" data-cs-select>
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
                    <table class="maintenance-data-table maintenance-data-table--inscripcion">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Persona</th>
                                <th scope="col">Curso / Evento</th>
                                <th scope="col">Costo</th>
                                <th scope="col">Fecha</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tablaInscripcionesBody">
                            <tr>
                                <td colspan="7" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando inscripciones...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenInscripciones" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaInscripcionesInferior">Mostrar</label>
                            <select id="registrosPorPaginaInscripcionesInferior" name="registrosPorPaginaInscripcionesInferior" data-cs-select>
                                <option value="todos">Todos</option>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionInscripcionesInferior" aria-label="Paginación inferior de inscripciones"></div>
                    </div>
                </footer>

            </section>

            <!-- Modal para crear y editar inscripciones -->
            <div class="maintenance-modal" id="modalInscripcion" role="dialog" aria-modal="true" aria-labelledby="tituloModalInscripcion" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="inscripcion"></div>

                <div class="maintenance-modal__dialog">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalInscripcion">Nueva inscripción</h2>
                            <p id="descripcionModalInscripcion">Registra la inscripción de una persona a un curso.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalInscripcion" aria-label="Cerrar formulario" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <form id="formInscripcion" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioInscripcion" name="modo" value="crear">
                        <input type="hidden" id="inscripcionId" name="ins_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioInscripcion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__group">
                                <label for="inscripcionPersona">
                                    Persona
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <select id="inscripcionPersona" name="per_id" data-cs-select required>
                                    <option value="">Selecciona una persona...</option>
                                </select>
                                <small class="maintenance-form__error" id="errorInscripcionPersona" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="inscripcionCurso">
                                    Curso / Evento
                                    <span class="maintenance-form__required" aria-hidden="true">*</span>
                                </label>
                                <select id="inscripcionCurso" name="ce_id" data-cs-select required>
                                    <option value="">Selecciona un curso o evento...</option>
                                </select>
                                <small class="maintenance-form__error" id="errorInscripcionCurso" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__grid">
                                <div class="maintenance-form__group">
                                    <label for="inscripcionCosto">Costo</label>
                                    <input type="number" id="inscripcionCosto" name="ins_costo" step="0.01" min="0" placeholder="0.00">
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="inscripcionFecha">Fecha</label>
                                    <input type="datetime-local" id="inscripcionFecha" name="ins_fecha">
                                </div>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="inscripcionEstado">
                                    Código de estado
                                    <small class="maintenance-form__help">Código de 1 carácter (ej. "I" = Inscrito). No es un interruptor activo/inactivo -- se conserva el código real de la inscripción.</small>
                                </label>
                                <input type="text" id="inscripcionEstado" name="ins_estado" maxlength="1" placeholder="I" autocomplete="off">
                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarInscripcion">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarInscripcion">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span id="textoBtnGuardarInscripcion">Guardar inscripción</span>
                            </button>
                        </footer>
                    </form>
                </div>
            </div>

            <!-- Modal de confirmación para eliminar inscripción -->
            <div class="maintenance-modal" id="modalEliminarInscripcion" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarInscripcion" aria-describedby="descripcionModalEliminarInscripcion" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-inscripcion"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarInscripcion">Eliminar inscripción</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarInscripcion" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarInscripcion">¿Deseas eliminar permanentemente esta inscripción?</p>
                            <p class="maintenance-confirmation-help">Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="inscripcionEliminarId" value="">

                        <div class="maintenance-form-message" id="mensajeEliminarInscripcion" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarInscripcion">Cancelar</button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarInscripcion">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarInscripcion">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>
        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.inscripcionPermissions = {
        canCreate: <?= json_encode($canCreateInscripcion); ?>,
        canEdit: <?= json_encode($canEditInscripcion); ?>,
        canDelete: <?= json_encode($canDeleteInscripcion); ?>
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/inscripcion.js?v=<?= assetVersion($projectRoot . '/assets/js/inscripcion.js'); ?>"></script>

</body>

</html>
