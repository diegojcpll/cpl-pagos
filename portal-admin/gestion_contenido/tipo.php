<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('tipos_contenido', 'view');

$currentSection = 'contenido';
$currentSubsection = 'tipos_contenido';

$canCreateTipo = hasPermission('tipos_contenido', 'create');
$canEditTipo = hasPermission('tipos_contenido', 'edit');
$canDeleteTipo = hasPermission('tipos_contenido', 'delete');
$canAnyAction = $canCreateTipo || $canEditTipo || $canDeleteTipo;

?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tipos de contenido</title>
    <link rel="stylesheet" href="../../assets/css/administracion/gestion_contenido/contenido.css?v=<?php echo time(); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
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

                    <span class="admin-breadcrumb__current">Tipo de contenido</span>
                </nav>
                <!-- Encabezado -->
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="text-[32px] font-bold text-gray-900">Tipos de contenido</h1>
                        <p class="text-sm text-gray-500 mt-1">Configura los tipos de contenido disponibles en el portal.
                        </p>
                        </p>

                    </div>

                </div>

                <!-- Toast -->
                <div id="toast"
                    class="hidden fixed bottom-6 right-6 z-50 flex items-center gap-3 text-white text-sm px-4 py-3 rounded-xl shadow-xl">
                    <span id="toast-msg"></span>
                </div>

                <!-- Tabla -->
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-semibold text-gray-800">Tipos configurados</h2>
                            <p class="text-sm text-gray-500 mt-0.5">
                                Lista de todos los tipos de contenido disponibles en el sistema
                            </p>
                        </div>

                        <?php if ($canCreateTipo): ?>
                            <?php renderBotonPrincipal([
                                'id' => 'btnNuevoTipo',
                                'tag' => 'button',
                                'type' => 'button',
                                'onclick' => 'abrirModal()',
                                'icon' => $basePath . '/assets/img/plus_app.svg',
                                'slot' => 'Nuevo tipo',
                                'bgColor' => '#C90000',
                                'textColor' => '#F1F1F1',
                                'borderColor' => '#C90000',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'iconColor' => '#F1F1F1',
                                'iconHoverColor' => '#C90000',
                                'extraClass' => 'rounded-[8px] h-[44px] px-[18px] text-[14px] font-semibold shrink-0',
                            ]); ?>
                        <?php endif; ?>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-100">
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Nombre</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Slug</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Descripción</th>
                                    <!-- Campos y Publicaciones: encabezado centrado -->
                                    <th class="text-center px-6 py-3 text-gray-500 font-medium">Campos</th>
                                    <th class="text-center px-6 py-3 text-gray-500 font-medium">Publicaciones</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Estado</th>
                                    <?php if ($canAnyAction): ?>
                                        <th class="px-6 py-3"></th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody id="tabla-tipos">
                                <tr>
                                    <td colspan="<?php echo $canAnyAction ? 7 : 6; ?>" class="px-6 py-10 text-center text-gray-400 text-sm">Cargando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div id="paginacion-tipos"></div>
                </div>
            </main>
        </section>

    </div>


    <!-- ===== MODAL CREAR / EDITAR ===== -->
    <div id="modal-tipo" class="modal-overlay" onclick="cerrarModalFuera(event)">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 modal-scroll relative">

            <button onclick="cerrarModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 z-10"
                style="background:none;border:none;cursor:pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                <h2 id="modal-titulo" class="text-lg font-bold text-gray-900">Crear tipo de contenido</h2>
                <p class="text-sm text-gray-400 mt-0.5">Define un nuevo tipo de contenido con campos personalizados</p>
            </div>

            <input type="hidden" id="edit-id" value="" />

            <div class="px-6 py-5 space-y-5">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-[8px]">Nombre del tipo</label>
                        <?php renderInputPrincipal([
                            'type' => 'text',
                            'name' => 'nombre',
                            'id' => 'inp-nombre',
                            'placeholder' => 'Ej: Noticias',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                        ]); ?>
                        <p id="err-nombre" class="text-xs text-red-500 mt-1 hidden">Campo requerido</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-[8px]">Slug (URL)</label>
                        <?php renderInputPrincipal([
                            'type' => 'text',
                            'name' => 'slug',
                            'id' => 'inp-slug',
                            'placeholder' => 'Ej: noticias',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                        ]); ?>
                        <p id="err-slug" class="text-xs text-red-500 mt-1 hidden">Campo requerido</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-[8px]">Descripción</label>
                    <?php renderInputPrincipal([
                        'tag' => 'textarea',
                        'name' => 'descripcion',
                        'id' => 'inp-desc',
                        'placeholder' => 'Describe el propósito de este tipo de contenido',
                        'textColor' => '#374151',
                        'attributes' => [
                            'rows' => '2',
                        ],
                    ]); ?>
                </div>

                <!-- <div>
                    <div class="flex items-start justify-between mb-2">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Campos personalizados</p>
                             <p class="text-xs text-gray-400">Define los campos que tendrán las publicaciones de este tipo</p> -->
                <!-- </div>
                        <button onclick="agregarCampo()"
                            style="display:inline-flex;align-items:center;gap:4px;font-size:13px;font-weight:600;color:#C90000;background:none;border:none;cursor:pointer;white-space:nowrap"
                            onmouseover="this.style.color='#C90000'" onmouseout="this.style.color='#C90000'">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            Agregar campo
                        </button>
                    </div>
                    <div id="lista-campos" class="space-y-2"></div> -->
                <!-- </div> -->

                <div>
                    <p class="text-sm font-semibold text-gray-800 mb-3">Configuración</p>
                    <div class="border border-gray-100 rounded-xl overflow-hidden">
                        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100">
                            <div>
                                <p class="text-sm font-medium text-gray-800">Estado activo</p>
                                <p class="text-xs text-gray-400">Permite crear publicaciones de este tipo</p>
                            </div>
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" id="tog-estado" checked class="sr-only toggle-input" />
                                <div
                                    class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200">
                                    <div
                                        class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200">
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Footer: Cancelar + Aceptar -->

            <div class="px-6 pb-6 flex justify-end gap-3 pt-2">
                <?php renderBotonSecundario([
                    'id' => 'btnCancelarTipo',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'X Cancelar',
                    'onclick' => 'cerrarModal()',

                    'bgColor' => '#858585',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#858585',

                    'extraClass' => 'text-[14px] font-semibold justify-center',
                ]); ?>

                <?php renderBotonSecundario([
                    'id' => 'btn-guardar',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => '✓ Aceptar',
                    'onclick' => 'guardarTipo()',

                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',

                    'extraClass' => 'h-[42px] px-[18px] rounded-[8px] text-[14px] font-semibold justify-center',
                ]); ?>

                <span id="eti-btn-txt" style="display:none;">Aceptar</span>
            </div>
        </div>
    </div>


    <!-- ===== MODAL ELIMINAR ===== -->
    <div id="modal-eliminar" class="modal-overlay" onclick="cerrarEliminarFuera(event)">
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
                    <h3 class="font-bold text-gray-900">Eliminar tipo</h3>
                    <p class="text-sm text-gray-500" id="txt-eliminar">¿Estás seguro?</p>
                </div>
            </div>
            <p class="text-sm text-gray-500 mb-5">Esta acción no se puede deshacer. Solo se puede eliminar si no tiene
                publicaciones asociadas.</p>
            <div class="px-6 pb-6 flex justify-end gap-3 pt-2">
                <?php renderBotonTerciario([
                    'id' => 'btnCancelarEliminar',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'X Cancelar',
                    'onclick' => 'cerrarEliminar()',

                    'bgColor' => '#858585',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#858585',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#858585',
                    'extraClass' => 'h-[42px] px-5 rounded-[8px] text-[14px] font-semibold justify-center',
                ]); ?>

                <?php renderBotonTerciario([
                    'id' => 'btn-confirmar-eliminar',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Eliminar',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'extraClass' => 'h-[42px] px-5 rounded-[8px] text-[14px] font-semibold justify-center',
                ]); ?>
            </div>
        </div>
    </div>

    <script src="../../assets/js/administracion/gestion_contenido/contenido.js?v=<?php echo time(); ?>"></script>
    <script src="<?php echo $basePath; ?>/assets/js/shared/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>

    <script>
        window.tipoPermisos = {
            canCreate: <?php echo json_encode($canCreateTipo); ?>,
            canEdit: <?php echo json_encode($canEditTipo); ?>,
            canDelete: <?php echo json_encode($canDeleteTipo); ?>,
        };
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('btnNuevoTipo');

            if (!btn) return;

            btn.style.setProperty('height', '44px', 'important');
            btn.style.setProperty('min-height', '44px', 'important');
            btn.style.setProperty('max-height', '44px', 'important');
            btn.style.setProperty('padding-top', '0', 'important');
            btn.style.setProperty('padding-bottom', '0', 'important');
            btn.style.setProperty('font-size', '16px', 'important');
            btn.style.setProperty('font-weight', '450', 'important');
            btn.style.setProperty('display', 'inline-flex', 'important');
            btn.style.setProperty('align-items', 'center', 'important');
            btn.style.setProperty('justify-content', 'center', 'important');
        });
    </script>
</body>

</html>