<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('convocatoria_asamblea', 'view');

$pageTitle = 'Convocatoria a asamblea';
$currentSection = 'eventos';
$currentSubsection = 'convocatoria_asamblea';

$canCreateConvocatoria = hasPermission('convocatoria_asamblea', 'create');
$canEditConvocatoria = hasPermission('convocatoria_asamblea', 'edit');
$canDeleteConvocatoria = hasPermission('convocatoria_asamblea', 'delete');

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

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Eventos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Convocatoria</span>
            </nav>

            <!-- VISTA 1: LISTADO DE CONVOCATORIAS -->
            <div id="vistaListaConvocatorias">

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Convocatoria a asamblea</h1>
                    <p>Registra las convocatorias a Asamblea Departamental (Art. 56-58 del Estatuto): fecha, lugar, hora y agenda.</p>
                </div>

                <?php if ($canCreateConvocatoria): ?>
                    <button type="button" class="maintenance-primary-button" id="btnNuevaConvocatoria">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Nueva convocatoria</span>
                    </button>
                <?php endif; ?>
            </div>

            <section class="maintenance-filter-bar">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarConvocatoria" placeholder="Buscar por lugar o agenda..." autocomplete="off">
                </div>

                <div class="maintenance-filter">
                    <label for="filtrarEstadoConvocatoria">Estado</label>
                    <select id="filtrarEstadoConvocatoria" name="filtrarEstadoConvocatoria" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="Programada">Programada</option>
                        <option value="Realizada">Realizada</option>
                        <option value="Cancelada">Cancelada</option>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosConvocatoria">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">

                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Convocatorias registradas</h2>
                        <p id="totalConvocatorias">Consultando registros...</p>
                    </div>

                    <div class="maintenance-list-controls">

                        <div
                            class="maintenance-pagination"
                            id="paginacionConvocatoriasSuperior"
                            aria-label="Paginación superior de convocatorias">
                        </div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaConvocatorias">Mostrar</label>
                            <select id="registrosPorPaginaConvocatorias" name="registrosPorPaginaConvocatorias" data-cs-select>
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
                    <table class="maintenance-data-table maintenance-data-table--convocatoria-asamblea">
                        <thead>
                            <tr>
                                <th scope="col">Tipo</th>
                                <th scope="col">Fecha</th>
                                <th scope="col">Hora</th>
                                <th scope="col">Lugar</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Asistentes</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaConvocatoriasBody">
                            <tr>
                                <td colspan="7" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando convocatorias...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">

                    <span id="resumenConvocatorias" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaConvocatoriasInferior">Mostrar</label>
                            <select id="registrosPorPaginaConvocatoriasInferior" name="registrosPorPaginaConvocatoriasInferior" data-cs-select>
                                <option value="todos">Todos</option>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div
                            class="maintenance-pagination"
                            id="paginacionConvocatoriasInferior"
                            aria-label="Paginación inferior de convocatorias">
                        </div>

                    </div>

                </footer>
            </section>

            </div>
            <!-- FIN VISTA 1 -->

            <!-- VISTA 2: FORMULARIO DE CONVOCATORIA A PANTALLA COMPLETA
                 (antes era un modal ancho; con ~9 campos + agenda, el
                 profe pidió que este tipo de formulario "con bastantes
                 detalles" viva en su propia pantalla, no en un modal con
                 scroll, siguiendo el mismo mecanismo de vistas ya usado
                 en Sanciones/Establecer requisitos.) -->
            <div id="vistaFormularioConvocatoria" hidden>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> <span id="tituloVistaFormularioConvocatoria">Nueva convocatoria</span></h1>
                        <p id="descripcionModalConvocatoria">Completa los datos de la convocatoria.</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverListaConvocatoria">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver al listado</span>
                        </button>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <form id="formConvocatoria" class="maintenance-form" novalidate>
                        <input type="hidden" id="modoFormularioConvocatoria" name="modo" value="crear">
                        <input type="hidden" id="convocatoriaId" name="conv_id" value="">

                        <div class="maintenance-modal__body">

                            <div id="mensajeFormularioConvocatoria" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__grid">

                                <div class="maintenance-form__group">
                                    <label for="convocatoriaTipo">Tipo de asamblea <span class="maintenance-form__required">*</span></label>
                                    <select id="convocatoriaTipo" name="conv_tipo" required data-cs-select>
                                        <option value="">Selecciona el tipo</option>
                                        <option value="Ordinaria">Ordinaria</option>
                                        <option value="Extraordinaria">Extraordinaria</option>
                                    </select>
                                    <small class="maintenance-form__error" id="errorConvocatoriaTipo" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="convocatoriaEstado">Estado <span class="maintenance-form__required">*</span></label>
                                    <select id="convocatoriaEstado" name="conv_estado" required data-cs-select>
                                        <option value="Programada">Programada</option>
                                        <option value="Realizada">Realizada</option>
                                        <option value="Cancelada">Cancelada</option>
                                    </select>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="convocatoriaFecha">Fecha de la sesión <span class="maintenance-form__required">*</span></label>
                                    <input type="date" id="convocatoriaFecha" name="conv_fecha" required>
                                    <small class="maintenance-form__error" id="errorConvocatoriaFecha" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="convocatoriaHora">Hora <span class="maintenance-form__required">*</span></label>
                                    <input type="time" id="convocatoriaHora" name="conv_hora" required>
                                    <small class="maintenance-form__error" id="errorConvocatoriaHora" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group maintenance-form__group--full">
                                    <label for="convocatoriaLugar">Lugar <span class="maintenance-form__required">*</span></label>
                                    <input type="text" id="convocatoriaLugar" name="conv_lugar" maxlength="255" placeholder="Ej: Sede del Colegio, Colón 643 - Chiclayo" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorConvocatoriaLugar" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group maintenance-form__group--full">
                                    <label for="convocatoriaAgenda">Agenda (orden del día) <span class="maintenance-form__required">*</span></label>
                                    <textarea id="convocatoriaAgenda" name="conv_agenda" rows="4" placeholder="1. ...&#10;2. ..." required></textarea>
                                    <small class="maintenance-form__error" id="errorConvocatoriaAgenda" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="convocatoriaFechaPublicacion">Fecha de publicación/envío</label>
                                    <input type="date" id="convocatoriaFechaPublicacion" name="conv_fecha_publicacion">
                                    <small class="maintenance-form__error" id="errorConvocatoriaFechaPublicacion" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="convocatoriaFechaSegunda">Fecha de segunda citación (si no hubiera quórum)</label>
                                    <input type="date" id="convocatoriaFechaSegunda" name="conv_fecha_segunda_citacion">
                                    <small class="maintenance-form__error" id="errorConvocatoriaFechaSegunda" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="convocatoriaHoraSegunda">Hora de segunda citación</label>
                                    <input type="time" id="convocatoriaHoraSegunda" name="conv_hora_segunda_citacion">
                                    <small class="maintenance-form__error" id="errorConvocatoriaHoraSegunda" aria-live="polite"></small>
                                </div>

                            </div>

                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarConvocatoria">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarConvocatoria">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span id="textoBtnGuardarConvocatoria">Guardar convocatoria</span>
                            </button>
                        </footer>
                    </form>
                </section>

            </div>
            <!-- FIN VISTA 2 -->

        </main>
    </section>
</div>

<!-- Modal eliminar -->
<div class="maintenance-modal" id="modalEliminarConvocatoria" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarConvocatoria" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-convocatoria"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
        <header class="maintenance-modal__header">
            <h2 id="tituloModalEliminarConvocatoria">Eliminar convocatoria</h2>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarConvocatoria" aria-label="Cerrar confirmación">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="maintenance-modal__body">
            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </div>
            <div class="maintenance-confirmation-content">
                <p class="maintenance-confirmation-message" id="descripcionModalEliminarConvocatoria">¿Deseas eliminar esta convocatoria?</p>
                <p class="maintenance-confirmation-help">Solo se puede eliminar si aún no tiene asistencias registradas. Esta acción no se puede deshacer.</p>
            </div>
            <input type="hidden" id="convocatoriaEliminarId" value="">
            <div class="maintenance-form-message" id="mensajeEliminarConvocatoria" role="alert" aria-live="assertive" hidden></div>
        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarConvocatoria">Cancelar</button>
            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarConvocatoria">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                <span id="textoBtnConfirmarEliminarConvocatoria">Eliminar</span>
            </button>
        </footer>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="<?= e($basePath); ?>/assets/js/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/convocatoria_asamblea.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/convocatoria_asamblea.js'); ?>"></script>
</body>
</html>
