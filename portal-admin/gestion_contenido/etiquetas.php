<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('etiquetas', 'view');

$currentSection = 'contenido';
$currentSubsection = 'etiquetas';

$canCreateEtiqueta = hasPermission('etiquetas', 'create');
$canEditEtiqueta = hasPermission('etiquetas', 'edit');
$canDeleteEtiqueta = hasPermission('etiquetas', 'delete');
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiquetas</title>
    <link rel="stylesheet" href="../../assets/css/contenido.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { primary: '#0088FF', 'primary-hover': '#0088FF' } } }
        }
    </script>
</head>

<body class="bg-gray-50 min-h-screen" style="font-family:'Inter',sans-serif">
    <?php include __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">
            <main class="flex-1 p-8">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <a href="#">Estructura</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Etiquetas</span>
                </nav>

                <!-- Encabezado -->
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="text-[32px] font-bold text-gray-900">Etiquetas predeterminadas</h1>
                        <p class="text-sm text-gray-500 mt-1">
                            Las etiquetas marcadas como <strong>Sistema</strong> no se pueden eliminar.
                        </p>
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
                            <div class="relative" style="width:220px">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8" />
                                    <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                                </svg>

                                <input type="text" id="eti-search" oninput="etiFiltrar()"
                                    placeholder="Buscar etiqueta..."
                                    style="width:100%;height:44px;padding:0 12px 0 36px;border:1px solid #d1d5db ;border-radius: 12px;font-size:14px;outline:none;font-family:inherit;transition:border-color .15s,box-shadow .15s"
                                    onfocus="this.style.borderColor='#C90000';this.style.boxShadow='0 0 0 3px rgba(201,0,0,.12)'"
                                    onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none'" />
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
                            class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 z-10"
                            style="background:none;border:none;cursor:pointer;padding:2px">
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
                                <label
                                    style="display:block;font-size:13px;font-weight:500;color:#374151;margin-bottom:7px">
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
                                <label
                                    style="display:block;font-size:13px;font-weight:500;color:#374151;margin-bottom:7px">
                                    Vista previa
                                </label>
                                <div
                                    style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#f9fafb;border-radius:10px;border:1px solid #e5e7eb">
                                    <svg xmlns="http://www.w3.org/2000/svg"
                                        style="width:14px;height:14px;color:#0088FF;flex-shrink:0" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                    <span id="eti-preview-txt"
                                        style="font-size:12px;font-weight:500;background:#e0f2fe;color:#0369a1;padding:2px 10px;border-radius:999px">
                                        Nombre de ejemplo
                                    </span>
                                </div>
                            </div>

                            <!-- Estado activo -->
                            <div
                                style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border:1px solid #f3f4f6;border-radius:10px">
                                <div>
                                    <p style="font-size:13px;font-weight:500;color:#1f2937">Estado activo</p>
                                    <p style="font-size:11px;color:#9ca3af;margin-top:1px">La etiqueta aparece al crear
                                        publicaciones</p>
                                </div>
                                <label style="display:flex;align-items:center;cursor:pointer">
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
                                'slot' => 'X Cancelar',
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

                            <span id="eti-btn-txt" style="display:none;">Aceptar</span>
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
                            <button onclick="etiCerrarDel()"
                                style="display:inline-flex;align-items:center;height:34px;padding:0 16px;border-radius:1000px;background:#8e8e93;color:#fff;font-size:13px;cursor:pointer;border:none"
                                onmouseover="this.style.background='#7a7a80'"
                                onmouseout="this.style.background='#8e8e93'">
                                Cancelar
                            </button>
                            <button id="eti-btn-confirmar-del"
                                style="display:inline-flex;align-items:center;gap:5px;height:34px;padding:0 16px;border-radius:1000px;background:#ff383c;color:#fff;font-size:13px;cursor:pointer;border:none"
                                onmouseover="this.style.background='#b92a2d'"
                                onmouseout="this.style.background='#ff383c'">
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

    <script src="../../assets/js/contenido.js"></script>
    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>

    <script>
        window.tipoPermisos = {
            etiCanCreate: <?php echo json_encode($canCreateEtiqueta); ?>,
            etiCanEdit: <?php echo json_encode($canEditEtiqueta); ?>,
            etiCanDelete: <?php echo json_encode($canDeleteEtiqueta); ?>
        };

        window._renderEtiqueta = function (e) {
            function escHtml(s) {
                return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }

            const canEdit = window.tipoPermisos?.etiCanEdit;
            const canDelete = window.tipoPermisos?.etiCanDelete;
            const esSistema = e.eti_configurable == 0;
            const activo = e.eti_estado == 1;

            const chipTipo = esSistema
                ? `<span style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:500;padding:2px 10px;border-radius:999px;background:#fef3c7;color:#92400e">
                       <svg xmlns="http://www.w3.org/2000/svg" style="width:10px;height:10px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                       Sistema
                   </span>`
                : `<span style="font-size:11px;font-weight:500;padding:2px 10px;border-radius:999px;background:#f0fdf4;color:#166534">Usuario</span>`;

            const chipEstado = activo
                ? `<span style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:500;padding:3px 10px;border-radius:999px;background:#dcfce7;color:#15803d">
                       <svg xmlns="http://www.w3.org/2000/svg" style="width:10px;height:10px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                       Activo
                   </span>`
                : `<span style="font-size:11px;font-weight:500;padding:3px 10px;border-radius:999px;background:#f3f4f6;color:#6b7280">Inactiva</span>`;

            const tagPreview = `<span style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:500;padding:3px 10px;border-radius:999px;background:#e0f2fe;color:#0369a1">
                <svg xmlns="http://www.w3.org/2000/svg" style="width:11px;height:11px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                ${escHtml(e.eti_nombre)}
            </span>`;

            const menuItems = [];
            if (canEdit) {
                if (esSistema) {
                    menuItems.push(`
                        <div class="eti-dd-item" onclick="etiCambiarEstado(${e.eti_id})">
                            <span>Cambiar estado</span>
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                        </div>`);
                } else {
                    menuItems.push(`
                        <div class="eti-dd-item" onclick="etiAbrirModal(${e.eti_id});etiCerrarDropdowns()">
                            <span>Editar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487z"/></svg>
                        </div>
                        <div class="eti-dd-item" onclick="etiCambiarEstado(${e.eti_id})">
                            <span>Cambiar estado</span>
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                        </div>`);
                }
            }
            if (canDelete && !esSistema) {
                menuItems.push(`
                    <div style="height:1px;background:#f3f4f6;margin:3px 0"></div>
                    <div class="eti-dd-item eti-dd-danger" onclick="etiPedirEliminar(${e.eti_id},'${escHtml(e.eti_nombre)}')">
                        <span>Eliminar</span>
                        <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </div>`);
            }

            const hasActions = menuItems.length > 0;
            return `
            <tr style="border-bottom:1px solid #f9fafb;transition:background .1s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                <td style="padding:12px 24px">
                    <div style="display:flex;align-items:center;gap:10px">
                        ${tagPreview}
                        ${esSistema ? '<span style="font-size:10px;color:#9ca3af;font-style:italic">· Protegida</span>' : ''}
                    </div>
                </td>
                <td style="padding:12px 24px;text-align:center">${chipTipo}</td>
                <td style="padding:12px 24px;text-align:center">${chipEstado}</td>
                <td style="padding:12px 24px">
                    ${hasActions ? `
                    <div style="position:relative;display:inline-block">
                        <button onclick="etiToggleDropdown(this,${e.eti_id})"
                            style="width:32px;height:32px;border-radius:50%;background:#f3f4f6;border:none;cursor:pointer;font-size:15px;display:flex;align-items:center;justify-content:center;color:#6b7280;letter-spacing:1px;transition:background .12s"
                            onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">···</button>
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
            document.addEventListener('DOMContentLoaded', function () {
                etiCargarTabla();
                initToggles();
            });
        } else {
            etiCargarTabla();
            initToggles();
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('btnNuevaEtiqueta');

            if (!btn) return;

            btn.style.setProperty('height', '44px', 'important');
            btn.style.setProperty('min-height', '44px', 'important');
            btn.style.setProperty('max-height', '44px', 'important');
            btn.style.setProperty('padding-top', '0', 'important');
            btn.style.setProperty('padding-bottom', '0', 'important');
            btn.style.setProperty('font-size', '16px', 'important');
            btn.style.setProperty('display', 'inline-flex', 'important');
            btn.style.setProperty('align-items', 'center', 'important');
            btn.style.setProperty('justify-content', 'center', 'important');
        });
    </script>
</body>

</html>
