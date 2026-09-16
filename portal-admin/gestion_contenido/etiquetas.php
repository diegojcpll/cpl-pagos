<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('etiquetas', 'view');

$pageTitle = 'Etiquetas';
$currentSection = 'configuracion';
$currentSubsection = 'etiquetas';

$canCreateEtiqueta = hasPermission('etiquetas', 'create');
$canEditEtiqueta = hasPermission('etiquetas', 'edit');
$canDeleteEtiqueta = hasPermission('etiquetas', 'delete');
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once __DIR__ . '/../partials/admin_head.php'; ?>

<body class="bg-gray-50 min-h-screen">
    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">
            <main class="admin-page page">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Etiquetas</span>
                </nav>

                <!-- Encabezado: mismo patrón .maintenance-header que categorias.php
                     y el resto de páginas unificadas. -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?php echo htmlspecialchars($moduleIcon); ?>" aria-hidden="true"></i> Etiquetas</h1>
                        <p>Las etiquetas marcadas como <strong>Sistema</strong> no se pueden eliminar.</p>
                    </div>

                    <?php if ($canCreateEtiqueta): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevaEtiqueta">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nueva etiqueta</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Toast -->
                <div id="toast"
                    class="hidden fixed bottom-6 right-6 z-50 flex items-center gap-3 text-white text-sm px-4 py-3 rounded-xl shadow-xl">
                    <span id="toast-msg"></span>
                </div>

                <!-- Barra de búsqueda y filtros -->
                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de etiquetas">
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="eti-search" name="eti-search"
                            placeholder="Buscar etiqueta..." autocomplete="off" aria-label="Buscar etiquetas">
                    </div>

                    <div class="maintenance-filter">
                        <label for="eti-filtro-estado">Estado</label>
                        <select id="eti-filtro-estado" name="eti-filtro-estado" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactiva</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="eti-btn-limpiar">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <!-- Listado de etiquetas -->
                <section class="maintenance-list-card">

                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?php echo htmlspecialchars($moduleIcon); ?>" aria-hidden="true"></i> Etiquetas registradas</h2>
                            <p id="eti-total">Consultando etiquetas...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="eti-paginacion-superior"
                                aria-label="Paginación superior de etiquetas"></div>

                            <div class="maintenance-page-size">
                                <label for="eti-registros-por-pagina">Mostrar</label>
                                <select id="eti-registros-por-pagina" name="eti-registros-por-pagina" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10" selected>10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--etiquetas" id="eti-table">
                            <thead>
                                <tr>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>

                            <tbody id="eti-tbody">
                                <tr>
                                    <td colspan="4" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando etiquetas...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="eti-resumen" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="eti-registros-por-pagina-inferior">Mostrar</label>
                                <select id="eti-registros-por-pagina-inferior" name="eti-registros-por-pagina-inferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10" selected>10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="eti-paginacion-inferior"
                                aria-label="Paginación inferior de etiquetas"></div>
                        </div>
                    </footer>

                </section>


                <!-- =====================================================
                    MODAL CREAR / EDITAR ETIQUETA
                ===================================================== -->
                <div id="eti-modal" class="modal-overlay" onclick="etiCerrarModalFuera(event)">
                    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 relative">

                        <button onclick="etiCerrarModal()"
                            class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 z-10 eti-modal-close">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>

                        <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                            <h2 id="eti-modal-titulo" class="text-base font-bold text-gray-900">Nueva etiqueta</h2>
                            <p class="text-sm text-gray-400 mt-0.5">Estará disponible al crear publicaciones</p>
                        </div>

                        <input type="hidden" id="eti-edit-id" value="">

                        <div class="px-6 py-5 space-y-4">
                            <div>
                                <label class="eti-form-label">
                                    Nombre de la etiqueta <span class="text-red-400">*</span>
                                </label>

                                <?php renderInputPrincipal([
                                    'type' => 'text',
                                    'name' => 'nombre_etiqueta',
                                    'id' => 'eti-inp-nombre',
                                    'placeholder' => 'Ej: Medio Ambiente',
                                    'extraClass' => 'input-validar',
                                    'textColor' => '#374151',
                                    'attributes' => [
                                        'onkeydown' => "if(event.key==='Enter') etiGuardar()",
                                    ],
                                ]); ?>

                                <p id="eti-err-nombre" class="text-xs text-red-500 mt-1 hidden">Campo requerido</p>
                            </div>

                            <!-- Preview -->
                            <div>
                                <label class="eti-form-label">
                                    Vista previa
                                </label>
                                <div class="eti-preview-box">
                                    <svg xmlns="http://www.w3.org/2000/svg"
                                        class="eti-preview-icon" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                    <span id="eti-preview-txt">
                                        Nombre de ejemplo
                                    </span>
                                </div>
                            </div>

                            <!-- Estado activo -->
                            <div class="eti-toggle-row">
                                <div>
                                    <p class="eti-toggle-title">Estado activo</p>
                                    <p class="eti-toggle-desc">La etiqueta aparece al crear
                                        publicaciones</p>
                                </div>
                                <label class="eti-switch-wrap">
                                    <input type="checkbox" id="eti-tog-estado" checked class="sr-only toggle-input" />
                                    <div
                                        class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200">
                                        <div
                                            class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200">
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        <div class="px-6 pb-6 flex justify-end gap-3 pt-1">
                            <?php renderBotonSecundario([
                                'id' => 'btnCancelarEtiqueta',
                                'tag' => 'button',
                                'type' => 'button',
                                // Antes decía "X Cancelar" -- mismo bug ya
                                // encontrado y corregido en ambiente.php y
                                // Roles.php (una "X" mayúscula suelta como
                                // texto, no un ícono real).
                                'slot' => 'Cancelar',
                                'onclick' => 'etiCerrarModal()',

                                'bgColor' => '#858585',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#858585',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#858585',
                                'extraClass' => 'h-[42px] px-5 rounded-[8px] text-[14px] font-semibold justify-center',
                            ]); ?>

                            <?php renderBotonSecundario([
                                'id' => 'eti-btn-guardar',
                                'tag' => 'button',
                                'type' => 'button',
                                'slot' => '✓ Aceptar',
                                'onclick' => 'etiGuardar()',

                                'bgColor' => '#C90000',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#C90000',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'extraClass' => 'h-[42px] px-[18px] rounded-[8px] text-[14px] font-semibold  justify-center',
                            ]); ?>

                            <span id="eti-btn-txt" class="hidden">Aceptar</span>
                        </div>
                    </div>
                </div>

                <!-- =====================================================
                    MODAL ELIMINAR ETIQUETA
                ===================================================== -->
                <div id="eti-modal-del" class="modal-overlay" onclick="if(event.target===this)etiCerrarDel()">
                    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900">Eliminar etiqueta</h3>
                                <p class="text-sm text-gray-500" id="eti-del-txt">¿Estás seguro?</p>
                            </div>
                        </div>
                        <p class="text-sm text-gray-500 mb-5">Esta acción eliminará la etiqueta y la desvinculará de
                            todas las publicaciones que la usen.</p>
                        <div class="flex justify-end gap-3">
                            <button onclick="etiCerrarDel()" class="eti-btn-cancelar-del">
                                Cancelar
                            </button>
                            <button id="eti-btn-confirmar-del" class="eti-btn-confirmar-del">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                Eliminar
                            </button>
                        </div>
                    </div>
                </div>

            </main>
        </section>
    </div>

    <!-- Sin "?v=..." este script quedaba pegado al cache del navegador --
         cualquier cambio en contenido.js (usado también por etiFiltrar,
         etiRenderTabla, etc.) no se reflejaba hasta un hard-refresh manual.
         Mismo mecanismo de cache-busting que admin-menu.js abajo. -->
    <script src="<?php echo $basePath; ?>/assets/js/administracion/gestion_contenido/contenido.js?v=<?php echo assetVersion($projectRoot . '/assets/js/administracion/gestion_contenido/contenido.js'); ?>"></script>
    <script src="<?php echo $basePath; ?>/assets/js/shared/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>

    <script>
        window.tipoPermisos = {
            etiCanCreate: <?php echo json_encode($canCreateEtiqueta); ?>,
            etiCanEdit: <?php echo json_encode($canEditEtiqueta); ?>,
            etiCanDelete: <?php echo json_encode($canDeleteEtiqueta); ?>
        };

        // La carga inicial de la tabla ya la dispara el propio
        // DOMContentLoaded de contenido.js (ve que exista #eti-tbody y llama
        // etiCargarTabla()) -- llamarla también aquí duplicaba el fetch a
        // api/etiquetas.php en cada carga de la página. initToggles() sí
        // hace falta aquí para pintar bien el switch "Estado activo" del
        // modal apenas carga el documento.
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initToggles);
        } else {
            initToggles();
        }
    </script>
</body>

</html>