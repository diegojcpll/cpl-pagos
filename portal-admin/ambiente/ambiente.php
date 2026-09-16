<?php
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/api/auth.php';
require_once dirname(__DIR__, 2) . '/includes/public/components/render-components.php';

requireLogin('/login_admin.php');
requirePermission('ambientes', 'view');
$canCreateAmbiente = hasPermission('ambientes', 'create');
$canEditAmbiente = hasPermission('ambientes', 'edit');
$canDisableAmbiente = hasPermission('ambientes', 'disable');
$canDeleteAmbiente = hasPermission('ambientes', 'delete');
$hasAnyAmbienteAction = $canEditAmbiente || $canDisableAmbiente || $canDeleteAmbiente;

$pageTitle = 'Ambientes';
$currentSection = 'ambientes';
$currentSubsection = 'ambientes';

// Pasar permisos a JavaScript
$ambientePermissions = [
    'canCreate' => $canCreateAmbiente,
    'canEdit' => $canEditAmbiente,
    'canDisable' => $canDisableAmbiente,
    'canDelete' => $canDeleteAmbiente
];

$ambienteRoutes = [
    'listar' => $basePath . '/api/ambiente.php?action=listar',
    'guardar' => $basePath . '/portal-admin/actions/ambiente/guardar_ambiente.php',
    'actualizar' => $basePath . '/portal-admin/actions/ambiente/actualizar_ambiente.php',
    'estado' => $basePath . '/portal-admin/actions/ambiente/cambiar_estado_ambiente.php',
    'eliminar' => $basePath . '/portal-admin/actions/ambiente/eliminar_ambiente.php',
];

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// La tabla ahora se pinta por AJAX (api/ambiente.php?action=listar), igual
// que categorias.php -- ya no se consulta la BD ni se resuelve la ruta de
// imagen aquí (esa lógica se trasladó a api/ambiente.php, que es quien
// ahora entrega los datos).
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once __DIR__ . '/../partials/admin_head.php'; ?>

<!-- Sin "font-sans": ver el comentario en Sistema_Seguridad/configuracion.php
     -- esa clase, sin tailwind.config personalizado, pisaba la tipografía
     institucional (Inter) de global.css en toda la página, topbar/sidebar
     incluidos. -->

<body class="bg-gray-50 min-h-screen text-gray-800">
    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page page">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo e($basePath); ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Ambientes</span>
                </nav>

                <!-- Encabezado: mismo patrón .maintenance-header que categorias.php
                     y el resto de páginas unificadas (mismo motivo que Permisos.php,
                     Banners_AccesosRapidos.php, pagina_inicio.php e Identidad Visual).
                     Sin botón: "Nuevo Ambiente" vive junto al buscador/filtro, no aquí. -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?php echo e($moduleIcon); ?>" aria-hidden="true"></i> Ambientes</h1>
                        <p>Administra los espacios disponibles para alquiler y sus tarifas</p>
                    </div>

                    <?php if ($canCreateAmbiente): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoAmbiente">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo Ambiente</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Barra de búsqueda y filtros -->
                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de ambientes">
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarAmbiente" name="buscarAmbiente"
                            placeholder="Buscar por nombre..." autocomplete="off" aria-label="Buscar ambientes">
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoAmbiente">Estado</label>
                        <select id="filtrarEstadoAmbiente" name="filtrarEstadoAmbiente" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo / Mantenimiento</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosAmbiente">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <!-- Listado de ambientes -->
                <section class="maintenance-list-card">

                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?php echo e($moduleIcon); ?>" aria-hidden="true"></i> Ambientes registrados</h2>
                            <p id="totalAmbientes">Consultando ambientes...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionAmbientesSuperior"
                                aria-label="Paginación superior de ambientes"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaAmbientes">Mostrar</label>
                                <select id="registrosPorPaginaAmbientes" name="registrosPorPaginaAmbientes" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--ambientes">
                            <thead>
                                <tr>
                                    <th scope="col">Ambiente</th>
                                    <th scope="col">Capacidad</th>
                                    <th scope="col">Precio Base</th>
                                    <th scope="col">Estado</th>
                                    <?php if ($hasAnyAmbienteAction): ?>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>

                            <tbody id="tablaAmbientesBody">
                                <tr>
                                    <td colspan="<?php echo $hasAnyAmbienteAction ? 5 : 4; ?>" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando ambientes...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenAmbientes" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaAmbientesInferior">Mostrar</label>
                                <select id="registrosPorPaginaAmbientesInferior" name="registrosPorPaginaAmbientesInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionAmbientesInferior"
                                aria-label="Paginación inferior de ambientes"></div>
                        </div>
                    </footer>

                </section>

            </main>
        </section>
    </div>
    <!-- ===================== MODAL: NUEVO AMBIENTE ===================== -->
    <div id="modal-nuevo-ambiente" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center">
        <div class="ambiente-modal" onclick="event.stopPropagation()">

            <button type="button" onclick="cerrarModalNuevoAmbiente()" class="ambiente-modal__close">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="ambiente-modal__header">
                <h2>Nuevo Ambiente</h2>
                <p>Complete los datos del nuevo espacio. Los campos con * son obligatorios.</p>
            </div>

            <div class="ambiente-modal__body">

                <div class="form-group">
                    <label for="new-nombre" class="form-label">Nombre <span>*</span></label>
                    <input type="text" id="new-nombre" placeholder="Ej: Auditorio principal" class="input-principal"
                        autocomplete="off">
                    <div class="field-error-message" id="error-new-nombre"></div>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label for="new-capacidad" class="form-label">Capacidad (personas) <span>*</span></label>
                        <input type="number" id="new-capacidad" placeholder="Ej: 100" min="1" class="input-principal">
                        <div class="field-error-message" id="error-new-capacidad"></div>
                    </div>

                    <div class="form-group">
                        <label for="new-precio" class="form-label">Precio Base (S/) <span>*</span></label>
                        <input type="number" id="new-precio" placeholder="Ej: 500.00" min="0" step="0.01"
                            class="input-principal">
                        <div class="field-error-message" id="error-new-precio"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="new-imagen" class="form-label">Ruta de imagen</label>
                    <input type="text" id="new-imagen" placeholder="/assets/img/ambientes/nombre.jpg"
                        class="input-principal" autocomplete="off">
                    <div class="field-error-message" id="error-new-imagen"></div>
                </div>

                <div class="form-group">
                    <label for="new-estado" class="form-label">Estado <span>*</span></label>

                    <div class="select-principal-wrapper">
                        <select id="new-estado" class="input-principal select-principal">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo / Mantenimiento</option>
                        </select>

                        <i class="fa-solid fa-chevron-down select-principal-icon"></i>
                    </div>

                    <div class="field-error-message" id="error-new-estado"></div>
                </div>

            </div>

            <div class="ambiente-modal__footer">
                <?php renderBotonSecundario([
                    'id' => 'btnCancelarNuevoAmbiente',
                    'tag' => 'button',
                    'type' => 'button',
                    'onclick' => 'cerrarModalNuevoAmbiente()',
                    // Antes decía "X Cancelar" -- una "X" mayúscula suelta
                    // (parece un intento fallido de símbolo "✗" a juego con
                    // el "✓" de "Aceptar" de abajo) que quedó como texto
                    // literal. El otro modal de esta página (Editar
                    // Ambiente) usa "Cancelar" a secas, sin prefijo.
                    'slot' => 'Cancelar',
                    'bgColor' => '#8E8E93',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#8E8E93',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#8E8E93',
                    'hoverBorderColor' => '#8E8E93',
                    'extraClass' => 'shrink-0',
                ]); ?>

                <?php renderBotonPrincipal([
                    'id' => 'btnCrearAmbiente',
                    'tag' => 'button',
                    'type' => 'button',
                    'onclick' => 'crearNuevoAmbiente()',

                    'slot' => '✓ Aceptar',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'iconColor' => '#FFFFFF',
                    'iconHoverColor' => '#C90000',
                    'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
                ]); ?>
            </div>

        </div>
    </div>

    <!-- ===================== MODAL: EDITAR AMBIENTE ===================== -->
    <div id="modal-editar-ambiente" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center">
        <div class="ambiente-modal" onclick="event.stopPropagation()">

            <button type="button" onclick="cerrarModalEditar()" class="ambiente-modal__close">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="ambiente-modal__header">
                <h2>Editar Ambiente</h2>
                <p>Modifica los datos del ambiente seleccionado. Los campos con * son obligatorios.</p>
            </div>

            <div class="ambiente-modal__body">
                <input type="hidden" id="edit-id">

                <div class="form-group">
                    <label for="edit-nombre" class="form-label">Nombre <span>*</span></label>
                    <input type="text" id="edit-nombre" placeholder="Ej: Auditorio principal" class="input-principal"
                        autocomplete="off">
                    <div class="field-error-message" id="error-edit-nombre"></div>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label for="edit-capacidad" class="form-label">Capacidad (personas) <span>*</span></label>
                        <input type="number" id="edit-capacidad" placeholder="Ej: 100" min="1" class="input-principal">
                        <div class="field-error-message" id="error-edit-capacidad"></div>
                    </div>

                    <div class="form-group">
                        <label for="edit-precio" class="form-label">Precio Base (S/) <span>*</span></label>
                        <input type="number" id="edit-precio" placeholder="Ej: 500.00" min="0" step="0.01"
                            class="input-principal">
                        <div class="field-error-message" id="error-edit-precio"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit-imagen" class="form-label">Ruta de imagen</label>
                    <input type="text" id="edit-imagen" placeholder="/assets/img/ambientes/nombre.jpg"
                        class="input-principal" autocomplete="off">
                    <div class="field-error-message" id="error-edit-imagen"></div>
                </div>

                <div class="form-group">
                    <label for="edit-estado" class="form-label">Estado <span>*</span></label>

                    <div class="select-principal-wrapper">
                        <select id="edit-estado" class="input-principal select-principal">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo / Mantenimiento</option>
                        </select>

                        <i class="fa-solid fa-chevron-down select-principal-icon"></i>
                    </div>

                    <div class="field-error-message" id="error-edit-estado"></div>
                </div>
            </div>

            <div class="ambiente-modal__footer">
                <?php renderBotonSecundario([
                    'id' => 'btnCancelarEditarAmbiente',
                    'tag' => 'button',
                    'type' => 'button',
                    'onclick' => 'cerrarModalEditar()',
                    'slot' => 'Cancelar',
                    'bgColor' => '#8E8E93',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#8E8E93',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#8E8E93',
                    'hoverBorderColor' => '#8E8E93',
                    'extraClass' => 'shrink-0',
                ]); ?>

                <?php renderBotonPrincipal([
                    'id' => 'btnGuardarEditarAmbiente',
                    'tag' => 'button',
                    'type' => 'button',
                    'onclick' => 'guardarEdicionAmbiente()',
                    'icon' => $basePath . '/assets/img/save_app.svg',
                    'slot' => 'Guardar Cambios',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'iconColor' => '#FFFFFF',
                    'iconHoverColor' => '#C90000',
                    'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
                ]); ?>
            </div>

        </div>
    </div>

    <script>
        window.ambienteRoutes = <?php echo json_encode($ambienteRoutes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

        // Permisos disponibles para el usuario actual
        const ambientesPermissions = {
            canCreate: <?php echo $ambientePermissions['canCreate'] ? 'true' : 'false'; ?>,
            canEdit: <?php echo $ambientePermissions['canEdit'] ? 'true' : 'false'; ?>,
            canDisable: <?php echo $ambientePermissions['canDisable'] ? 'true' : 'false'; ?>,
            canDelete: <?php echo $ambientePermissions['canDelete'] ? 'true' : 'false'; ?>
        };
    </script>

    <script src="<?php echo e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
    <script src="<?php echo e($basePath); ?>/assets/js/administracion/ambiente/ambiente.js?v=<?php echo assetVersion($projectRoot . '/assets/js/administracion/ambiente/ambiente.js'); ?>"></script>
</body>

</html>