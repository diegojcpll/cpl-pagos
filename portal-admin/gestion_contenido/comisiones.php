<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
requireLogin('/login_admin.php');
requirePermission('comisiones', 'view');
require_once __DIR__ . '/../../includes/public/components/render-components.php';

$currentSection = 'contenido';
$currentSubsection = 'comisiones';

$canCreateComision = hasPermission('comisiones', 'create');
$canEditComision = hasPermission('comisiones', 'edit');
$canDeleteComision = hasPermission('comisiones', 'delete');
?>

<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comisiones</title>
    <script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="../../assets/css/comisiones.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="../../assets/css/comisiones_admin.css?v=<?php echo time(); ?>">


    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#C90000',
                        'primary-hover': '#C90000'
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">

            <main class="flex-1 p-8">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <a href="#">Contenido</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Comisiones</span>
                </nav>
                <!-- Encabezado -->
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="text-[32px] font-bold text-gray-900">Comisiones</h1>
                        <p class="text-sm text-gray-500 mt-1">Gestiona las comisiones institucionales del CPL: título,
                            responsable, descripción y funciones.</p>
                    </div>
                </div>

                <!-- Toast -->
                <div id="com-toast"
                    class="hidden fixed bottom-6 right-6 z-50 flex items-center gap-3 text-white text-sm px-4 py-3 rounded-xl shadow-xl">
                    <span id="com-toast-msg"></span>
                </div>

                <!-- Barra filtros -->
                <div
                    class="bg-white rounded-xl border border-gray-200 shadow-sm px-4 py-3 mb-4 flex items-center gap-3 flex-wrap">
                    <div class="relative flex-1 min-w-48 h-[44px]">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8" />
                            <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                        </svg>

                        <input type="text" id="com-search" oninput="comFiltrar()" placeholder="Buscar comisión..."
                            class="w-full h-[44px] pl-9 pr-3 text-sm text-[#111111] placeholder:text-[#757575] border border-[#d1d5db] rounded-[12px] focus:outline-none focus:ring-0 focus:border-[#C90000] transition-colors" />
                    </div>
                    <!-- Filtro estado -->
                    <div class="com-cselect" id="csel-com-estado" style="width:160px; height:44px;">
                        <button type="button"
                            class="com-cselect-btn h-[44px] border border-[#d1d5db] rounded-[12px] focus:outline-none focus:ring-0 focus:border-[#C90000]"
                            onclick="comToggleCselect('csel-com-estado')">
                            <span id="csel-com-estado-val">Todos los estados</span>

                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#9ca3af"
                                stroke-width="2">
                                <path d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div class="com-cselect-dropdown">
                            <div class="com-cselect-opt selected"
                                onclick="comSetCselect('csel-com-estado','','Todos los estados',this);comFiltrar()">
                                Todos los estados
                            </div>

                            <div class="com-cselect-opt"
                                onclick="comSetCselect('csel-com-estado','1','Activo',this);comFiltrar()">
                                Activo
                            </div>

                            <div class="com-cselect-opt"
                                onclick="comSetCselect('csel-com-estado','0','Inactivo',this);comFiltrar()">
                                Inactivo
                            </div>
                        </div>
                    </div>
                    <?php if ($canCreateComision): ?>
                        <?php renderBotonPrincipal([
                            'id' => 'btnNuevaComision',
                            'tag' => 'button',
                            'type' => 'button',
                            'onclick' => 'comAbrirModal()',
                            'icon' => $basePath . '/assets/img/plus_app.svg',
                            'slot' => 'Nueva comisión',
                            'bgColor' => '#C90000',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#C90000',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#C90000',
                            'iconColor' => '#FFFFFF',
                            'iconHoverColor' => '#C90000',
                            'extraClass' => 'com-btn-secondary--filter rounded-[8px]',
                        ]); ?>
                    <?php endif; ?>
                </div>

                <!-- Tabla -->
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <h2 class="font-semibold text-gray-800 text-base">Lista de comisiones</h2>
                            <p class="text-xs text-gray-400 mt-0.5">Administra las comisiones que se muestran en el
                                portal institucional</p>
                        </div>
                        <span id="com-count-badge"
                            class="text-xs bg-gray-100 text-gray-500 px-2.5 py-1 rounded-full font-medium">0
                            comisiones</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm" id="com-table">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/50">
                                    <th class="text-left px-5 py-3 text-gray-500 font-medium text-xs w-14">Icono</th>
                                    <th class="text-left px-5 py-3 text-gray-500 font-medium text-xs">Comisión</th>
                                    <th class="text-left px-5 py-3 text-gray-500 font-medium text-xs">Responsable</th>
                                    <th class="text-center px-5 py-3 text-gray-500 font-medium text-xs w-24">Funciones
                                    </th>
                                    <th class="text-center px-5 py-3 text-gray-500 font-medium text-xs w-20">Orden</th>
                                    <th class="text-center px-5 py-3 text-gray-500 font-medium text-xs w-28">Estado</th>
                                    <th class="px-5 py-3 w-12"></th>
                                </tr>
                            </thead>
                            <tbody id="com-tbody">
                                <!-- JS rellena aquí -->
                            </tbody>
                        </table>
                    </div>
                    <!-- Sin resultados -->
                    <div id="com-empty" class="hidden py-16 text-center text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <p class="text-sm font-medium">No hay comisiones</p>
                        <p class="text-xs mt-1">Crea la primera comisión usando el botón superior</p>
                    </div>
                </div>

            </main>
        </section>
    </div>

    <!-- ========== MODAL CREAR / EDITAR COMISIÓN ================================== -->
    <div id="com-modal" class="com-modal-overlay" onclick="comCerrarModalFuera(event)">
        <div class="com-modal-box" id="com-modal-box">

            <!-- Cerrar -->
            <button onclick="comCerrarModal()" class="com-modal-close">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <!-- Header -->
            <div class="com-modal-header">
                <h2 id="com-modal-titulo" class="text-lg font-bold text-gray-900">Nueva comisión</h2>
                <p id="com-modal-subtitulo" class="text-sm text-gray-400 mt-0.5">Completa los datos de la comisión
                    institucional</p>
            </div>

            <input type="hidden" id="com-edit-id" value="">

            <div class="com-modal-body">

                <!-- Icono + Título en misma fila -->
                <div class="com-icon-titulo-row">
                    <!-- Icono upload -->
                    <div>
                        <label class="com-label">Icono <span class="com-label-opt">(opcional)</span></label>
                        <div class="com-icon-upload" onclick="document.getElementById('com-icon-input').click()"
                            id="com-icon-wrap">
                            <input type="file" id="com-icon-input" class="hidden" accept="image/*,.svg"
                                onchange="comPreviewIcon(this)">
                            <div id="com-icon-preview" class="com-icon-placeholder">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-300" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-xs text-gray-400 mt-1 leading-tight text-center">Subir icono</span>
                            </div>
                        </div>
                    </div>
                    <!-- Título -->
                    <div class="flex-1">
                        <label class="com-label">Título de la comisión <span class="text-red-400">*</span></label>
                        <?php renderInputPrincipal([
                            'type' => 'text',
                            'name' => 'titulo',
                            'id' => 'com-inp-titulo',
                            'placeholder' => 'Ej: Comisión de Ética y Defensa Profesional',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                        ]); ?>
                        <p id="com-err-titulo" class="text-xs text-red-500 mt-1 hidden">Campo requerido</p>
                    </div>
                </div>

                <!-- Responsable + Orden -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="com-label">Responsable</label>

                        <?php renderInputPrincipal([
                            'type' => 'text',
                            'name' => 'responsable',
                            'id' => 'com-inp-responsable',
                            'placeholder' => 'Ej: Mg. Juan Pérez Ríos',
                            'textColor' => '#374151',
                        ]); ?>
                    </div>

                    <div>
                        <label class="com-label">Orden de visualización</label>

                        <?php renderInputPrincipal([
                            'type' => 'number',
                            'name' => 'orden',
                            'id' => 'com-inp-orden',
                            'inputValue' => '1',
                            'attributes' => [
                                'min' => '1',
                            ],
                            'textColor' => '#374151',
                        ]); ?>
                    </div>
                </div>

                <!-- Descripción -->
                <div>
                    <label class="com-label">Descripción general</label>

                    <?php renderInputPrincipal([
                        'tag' => 'textarea',
                        'name' => 'descripcion',
                        'id' => 'com-inp-desc',
                        'placeholder' => 'Ej: Supervisa principios éticos, buenas prácticas periodísticas...',
                        'textColor' => '#374151',
                        'attributes' => [
                            'rows' => '3',
                        ],
                    ]); ?>
                </div>

                <!-- Estado Activo/Inactivo -->
                <div class="flex items-center justify-between py-3 border-t border-b border-gray-100 my-2">
                    <div>
                        <p class="text-sm font-semibold text-gray-800">Estado de la comisión</p>
                        <p class="text-xs text-gray-400">Define si la comisión se mostrará públicamente</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="com-tog-activo" class="com-toggle-input hidden" checked />
                        <label for="com-tog-activo" class="com-toggle-label w-11 h-6 bg-gray-200 rounded-full flex items-center p-1 cursor-pointer transition-colors relative">
                            <span class="com-toggle-dot w-4 h-4 bg-white rounded-full transition-transform shadow-sm"></span>
                        </label>
                        <span id="com-tog-activo-lbl" class="text-xs font-semibold text-red-600">Activo</span>
                    </div>
                </div>

                <!-- Funciones -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Funciones principales</p>
                            <p class="text-xs text-gray-400">Agrega cada función como un ítem de lista</p>
                        </div>
                        <button onclick="comAgregarFuncion()"
                            style="display:inline-flex;align-items:center;gap:4px;font-size:13px;font-weight:600;color:#C90000;background:none;border:none;cursor:pointer"
                            onmouseover="this.style.color='#C90000'" onmouseout="this.style.color='#C90000'">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            Agregar función
                        </button>
                    </div>
                    <div id="com-funciones-lista" class="space-y-2"></div>
                    <p id="com-funciones-vacio" class="text-xs text-gray-400 italic py-2 text-center">Aún no hay
                        funciones. Haz clic en "Agregar función".</p>
                </div>
            </div><!-- /body -->

            <!-- Footer -->
            <div class="com-modal-footer">
                <?php renderBotonSecundario([
                    'id' => 'btnCancelarComision',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'X Cancelar',
                    'onclick' => 'comCerrarModal()',
                    'bgColor' => '#858585',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#858585',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#858585',
                    'extraClass' => 'h-[42px] px-5 rounded-[8px] font-semibold justify-center',
                ]); ?>
                <?php renderBotonSecundario([
                    'id' => 'com-btn-guardar',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => '✓ Aceptar',
                    'onclick' => 'comGuardar()',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'extraClass' => 'h-[42px] px-[18px] rounded-[8px] text-[14px] font-light justify-center',
                ]); ?>

                <span id="com-btn-txt" style="display:none;">Aceptar</span>
            </div>
        </div>
    </div>

    <!-- ===   ================================================
      MOD   AL ELIMINAR
         =================================================== -->
    <div id="com-modal-del" class="com-modal-overlay" onclick="if(event.target===this)comCerrarDel()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-gray-900">Eliminar comisión</h3>
                    <p class="text-sm text-gray-500" id="com-del-txt">¿Estás seguro?</p>
                </div>
            </div>
            <p class="text-sm text-gray-500 mb-5">Esta acción eliminará también todas las funciones asociadas y no se
                puede de shacer.</p>
            <div class="  flex justify-end gap-3">
                <button onclick="comCerrarDel()"
                    style="display:inline-flex;align-items:center;height:34px;padding:0 16px;border-radius:1000px;background:#8e8e93;color:#fff;font-size:13px;cursor:pointer;border:none"
                    onmouseover="this.style.background='#7a7a80'" onmouseout="this.style.background='#8e8e93'">
                    Cancelar
                    </button>
                        <button id="com-btn-confirmar-del"
                        style="display:inline-flex;align-items:center;gap:5px;height:34px;padding:0 16px;border-radius:1000px;background:#ff383c;color:#fff;font-size:13px;cursor:pointer;border:none"
                        onmouseover="this.style.background='#b92a2d'" onmouseout="this.style.background='#ff383c'">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">

                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>  Eliminar
                    </button>
            </div>
        </div>
    </div>

    <!-- ===========  ========================================
       MODAL VER D  ETALLE (funciones)
       =======  ============================================ -->
    <div id="com-modal-ver" class="com-modal-overlay" onclick="if(event.target===this)comCerrarVer()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden">
            <div class="flex items-start gap-4 px-6 pt-6 pb-4 border-b border-gray-100">
                <div id="com-ver-icon"
                    class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center shrink-0"></div>
                <div class="flex-1 min-w-0">
                    <h2 id="com-ver-titulo" class="text-base font-bold text-gray-900"></h2>
                    <p id="com-ver-responsable" class="text-xs text-gray-400 mt-0.5"></p>
                </div>
                <button onclick="comCerrarVer()" class="text-gray-400 hover:text-gray-600 shrink-0"
                    style="background:none;border:none;cursor:pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="px-6 py-5 space-y-4">
                <div id="com-ver-desc-wrap">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Descripción</p>
                    <p id="com-ver-desc" class="text-sm text-gray-700 leading-relaxed"></p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Funciones principales
                    </p>
                    <ul id="com-ver-funciones" class="space-y-1.5"></ul>
                    <p id="com-ver-sin-func" class="text-sm text-gray-400 italic hidden">Sin funciones registradas.</p>
                </div>
            </div>
            <div class="px-6 pb-5 flex justify-end">
                <button onclick="comCerrarVer()"
                    style="height:34px;padding:0 16px;border-radius:1000px;background:#8e8e93;color:#fff;font-size:13px;cursor:pointer;border:none"
                    onmouseover="this.style.background='#7a7a80'" onmouseout="this.style.background='#8e8e93'">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>
    <script src="../../assets/js/comisiones.js"></script>
    <script>
        window._comPermisos = {
            view: <?php echo json_encode($canEditComision); ?>,
            edit: <?php echo json_encode($canEditComision); ?>,
            create: <?php echo json_encode($canCreateComision); ?>,
            delete: <?php echo json_encode($canDeleteComision); ?>
        };
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('btnNuevaComision');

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
    <script>
        console.log('Permisos:', window._comPermisos);
    </script>
</body>

</html>
