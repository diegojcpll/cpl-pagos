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
            <main class="admin-page">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Estructura</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Etiquetas</span>
                </nav>

                <!-- Encabezado: mismo patrón .maintenance-header que categorias.php
                     y el resto de páginas unificadas. Sin botón: "Nueva etiqueta"
                     vive junto al buscador de la tabla, no aquí (mismo criterio que
                     ambiente.php antes de moverlo -- ver commit de Roles.php para
                     el precedente de dejarlo donde ya estaba cuando no es un botón
                     de alcance general de la página). -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?php echo htmlspecialchars($moduleIcon); ?>" aria-hidden="true"></i> Etiquetas predeterminadas</h1>
                        <p>Las etiquetas marcadas como <strong>Sistema</strong> no se pueden eliminar.</p>
                    </div>
                </div>

                <!-- Toast -->
                <div id="toast"
                    class="hidden fixed bottom-6 right-6 z-50 flex items-center gap-3 text-white text-sm px-4 py-3 rounded-xl shadow-xl">
                    <span id="toast-msg"></span>
                </div>

                <!-- Tabla etiquetas -->
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-800 text-sm">Lista de etiquetas</h3>
                            <p class="text-xs text-gray-400 mt-0.5">Se muestran al crear o editar publicaciones</p>
                        </div>
                        <!-- Buscador + Botón Nuevo -->
                        <div class="flex items-center gap-3">

                            <!-- Buscador -->
                            <div class="relative eti-search-wrap">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8" />
                                    <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                                </svg>

                                <input type="text" id="eti-search" oninput="etiFiltrar()"
                                    placeholder="Buscar etiqueta..." class="eti-search-input" />
                            </div>

                            <?php if ($canCreateEtiqueta): ?>
                                <?php renderBotonPrincipal([
                                    'id' => 'btnNuevaEtiqueta',
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'onclick' => 'etiAbrirModal()',
                                    'icon' => $basePath . '/assets/img/plus_app.svg',
                                    'slot' => 'Nueva etiqueta',
                                    'bgColor' => '#C90000',
                                    'textColor' => '#F1F1F1',
                                    'borderColor' => '#C90000',
                                    'hoverBgColor' => '#FFFFFF',
                                    'hoverTextColor' => '#C90000',
                                    'iconColor' => '#F1F1F1',
                                    'iconHoverColor' => '#C90000',
                                    'extraClass' => 'rounded-[8px] h-[44px] px-[18px] text-[15px] font-semibold shrink-0',
                                ]); ?>
                            <?php endif; ?>

                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm" id="eti-table">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/50">
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium text-xs">Nombre</th>
                                    <th class="text-center px-6 py-3 text-gray-500 font-medium text-xs w-32">Tipo</th>
                                    <th class="text-center px-6 py-3 text-gray-500 font-medium text-xs w-28">Estado</th>
                                    <th class="px-6 py-3 w-12"></th>
                                </tr>
                            </thead>
                            <tbody id="eti-tbody">
                                <tr>
                                    <td colspan="4" class="px-6 py-10 text-center text-gray-400 text-sm">Cargando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Sin resultados -->
                    <div id="eti-empty" class="hidden py-12 text-center text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 mx-auto mb-2 text-gray-200" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                        <p class="text-sm font-medium">Sin etiquetas</p>
                        <p class="text-xs mt-1">Crea la primera con el botón "Nuevo"</p>
                    </div>

                    <div id="paginacion-etiquetas"></div>
                </div>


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
    <script src="<?php echo $basePath; ?>/assets/js/contenido.js?v=<?php echo assetVersion($projectRoot . '/assets/js/contenido.js'); ?>"></script>
    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>

    <script>
        window.tipoPermisos = {
            etiCanCreate: <?php echo json_encode($canCreateEtiqueta); ?>,
            etiCanEdit: <?php echo json_encode($canEditEtiqueta); ?>,
            etiCanDelete: <?php echo json_encode($canDeleteEtiqueta); ?>
        };

        window._renderEtiqueta = function(e) {
            function escHtml(s) {
                return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }

            const canEdit = window.tipoPermisos?.etiCanEdit;
            const canDelete = window.tipoPermisos?.etiCanDelete;
            const esSistema = e.eti_configurable == 0;
            const activo = e.eti_estado == 1;

            const chipTipo = esSistema ?
                `<span class="eti-chip eti-chip--sistema">
                       <svg xmlns="http://www.w3.org/2000/svg" class="eti-chip-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                       Sistema
                   </span>` :
                `<span class="eti-chip eti-chip--usuario">Usuario</span>`;

            const chipEstado = activo ?
                `<span class="eti-chip eti-chip--activo">
                       <svg xmlns="http://www.w3.org/2000/svg" class="eti-chip-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                       Activo
                   </span>` :
                `<span class="eti-chip eti-chip--inactivo">Inactiva</span>`;

            const tagPreview = `<span class="eti-tag-preview">
                <svg xmlns="http://www.w3.org/2000/svg" class="eti-tag-preview-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                ${escHtml(e.eti_nombre)}
            </span>`;

            const menuItems = [];
            if (canEdit) {
                if (esSistema) {
                    menuItems.push(`
                        <div class="eti-dd-item" onclick="etiCambiarEstado(${e.eti_id})">
                            <span>Cambiar estado</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                        </div>`);
                } else {
                    menuItems.push(`
                        <div class="eti-dd-item" onclick="etiAbrirModal(${e.eti_id});etiCerrarDropdowns()">
                            <span>Editar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487z"/></svg>
                        </div>
                        <div class="eti-dd-item" onclick="etiCambiarEstado(${e.eti_id})">
                            <span>Cambiar estado</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                        </div>`);
                }
            }
            if (canDelete && !esSistema) {
                menuItems.push(`
                    <div class="eti-dd-separator"></div>
                    <div class="eti-dd-item eti-dd-danger" onclick="etiPedirEliminar(${e.eti_id},'${escHtml(e.eti_nombre)}')">
                        <span>Eliminar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </div>`);
            }

            const hasActions = menuItems.length > 0;
            return `
            <tr class="eti-table-row">
                <td class="eti-td">
                    <div class="eti-tag-preview-row">
                        ${tagPreview}
                        ${esSistema ? '<span class="eti-protegida-label">· Protegida</span>' : ''}
                    </div>
                </td>
                <td class="eti-td eti-td--center">${chipTipo}</td>
                <td class="eti-td eti-td--center">${chipEstado}</td>
                <td class="eti-td">
                    ${hasActions ? `
                    <div class="eti-actions-wrap">
                        <button onclick="etiToggleDropdown(this,${e.eti_id})" class="eti-actions-toggle">···</button>
                        <div class="eti-dropdown" id="eti-dd-${e.eti_id}">
                            ${menuItems.join('')}
                        </div>
                    </div>
                    ` : ''}
                </td>
            </tr>`;
        };

        // Arrancar solo etiquetas
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                etiCargarTabla();
                initToggles();
            });
        } else {
            etiCargarTabla();
            initToggles();
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('btnNuevaEtiqueta')?.classList.add('etq-btn-nueva-44');
        });
    </script>
</body>

</html>