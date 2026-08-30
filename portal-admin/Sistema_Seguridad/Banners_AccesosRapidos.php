<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('accesos_rapidos', 'view');
$canCreateAcceso = hasPermission('accesos_rapidos', 'create');
$canEditAcceso = hasPermission('accesos_rapidos', 'edit');
$canDeleteAcceso = hasPermission('accesos_rapidos', 'delete');

$pageTitle = 'Banners y Accesos Rápidos';
$currentSection = 'sistema';
$currentSubsection = 'accesos_rapidos';
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banners y Accesos Rápidos</title>
    <link rel="stylesheet" href="../../assets/css/Banners_AccesosRapidos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#C90000',
                        'primary-hover': '#B92A2D',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }

        window.accesosPermisos = {
            canCreate: <?php echo $canCreateAcceso ? 'true' : 'false'; ?>,
            canEdit: <?php echo $canEditAcceso ? 'true' : 'false'; ?>,
            canDelete: <?php echo $canDeleteAcceso ? 'true' : 'false'; ?>
        };
    </script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            --color-black: #000000;
            --color-gray: #686868;
            --color-primary: #C90000;
            --color-primary-hover: #B92A2D;
            --color-secondary: #8E8E93;
            --color-secondary-hover: #565659;
            --color-danger: #ED1925;
            --color-danger-hover: #B92A2D;
        }

        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 44px;
            padding: 0 24px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all .2s;
            border: none;
            white-space: nowrap;
        }

        .btn-primary {
            background: var(--color-primary);
            color: #fff;
        }

        .btn-primary:hover {
            background: var(--color-primary-hover);
        }

        .btn-secondary {
            background: var(--color-secondary);
            color: #fff;
        }

        .btn-secondary:hover {
            background: var(--color-secondary-hover);
        }

        .text-body {
            font-size: 14px;
            font-weight: 400;
        }

        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
         .required::after {
            content: " *";
            color: var(--color-danger);
            font-weight: 700;
            margin-left: 2px;
        }

        .admin-page {
            padding: 32px !important;
        }

        /* BREADCRUMB CLONADO DE USUARIOS */
        .admin-breadcrumb {
            width: fit-content;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            padding: 10px 10px 10px 0;
            margin: 0;
            font-size: 15px;
            line-height: 1;
            color: #686868;
        }

        .admin-breadcrumb a {
            color: #686868;
            font-weight: 400;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .admin-breadcrumb a:hover {
            color: #C90000;
        }

        .admin-breadcrumb__separator {
            color: #686868;
            font-weight: 400;
        }

        .admin-breadcrumb__current {
            color: #000000;
            font-weight: 600;
            font-size: 15px;
        }

        .filter-control {
            height: 44px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background-color: #ffffff;
            font-size: 13px;
            color: #374151;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .filter-control:focus {
            border-color: #C90000;
            box-shadow: 0 0 0 2px rgba(201, 0, 0, 0.2);
        }
    </style>
</head>

<body class="bg-gray-50 min-h-screen text-gray-800 font-sans">
    <?php include __DIR__ . '/../partials/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">

            <main class="admin-page">
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <a href="#">Sistema</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Banners y accesos rápidos</span>
                </nav>

                <div class="flex items-end justify-between mb-10">
                    <div class="flex flex-col gap-1">
                        <h1 class="text-[32px] font-bold text-black">Banners y accesos rápidos</h1>
                        <p class="text-body text-gray-500 mt-0.5">Gestiona los espacios publicitarios y accesos rápidos
                            del portal web.</p>
                    </div>
                </div>

                <div class="flex border-b border-gray-200 mb-6 gap-6">
                    <button onclick="switchTab('banners')" id="tab-banners"
                        class="pb-3 text-[14px] font-medium border-b-[3px] border-[#C90000] text-[#C90000] transition-colors">
                        Banners principales
                    </button>
                    <button onclick="switchTab('accesos')" id="tab-accesos"
                        class="pb-3 text-[14px] font-medium border-b-[3px] border-transparent text-gray-500 hover:text-gray-800 transition-colors">
                        Accesos rápidos
                    </button>
                </div>

                <div class="bg-white rounded-[20px] border border-gray-200 shadow-sm overflow-hidden mb-8">

                    <div id="content-banners" class="block">
                        <div class="p-6 border-b border-gray-100 bg-white">
                            <div class="flex flex-col md:flex-row gap-4 items-center justify-between">
                                <div class="flex flex-1 gap-4 w-full">
                                    <div class="relative flex-1">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                                        </div>
                                        <input type="text" id="filtro-busqueda-banners" placeholder="Buscar por nombre..."
                                            class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#C90000] focus:border-transparent outline-none text-[13px] transition-all h-[42px]">
                                    </div>

                                    <div class="relative w-48 flex-shrink-0">
                                        <select id="filtro-tipo-banners"
                                            class="select-animado w-full pl-4 pr-10 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#C90000] focus:border-transparent outline-none text-[13px] appearance-none bg-white cursor-pointer transition-all h-[42px]">
                                            <option value="">Todos los tipos</option>
                                            <option value="carrusel">Carrusel (Noticias)</option>
                                            <option value="popup">Pop-up (Publicidad)</option>
                                        </select>
                                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none transition-all duration-200"></i>
                                    </div>

                                    <div class="relative w-48 flex-shrink-0">
                                        <select id="filtro-estado-banners"
                                            class="select-animado w-full pl-4 pr-10 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#C90000] focus:border-transparent outline-none text-[13px] appearance-none bg-white cursor-pointer transition-all h-[42px]">
                                            <option value="">Todos los estados</option>
                                            <option value="1">Activos</option>
                                            <option value="0">Inactivos</option>
                                        </select>
                                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none transition-all duration-200"></i>
                                    </div>
                                </div>

                                <?php if ($canCreateAcceso): ?>
                                    <div class="flex gap-3 w-full md:w-auto justify-end flex-shrink-0">
                                        <?php renderBotonPrincipal([
                                            'id' => 'btn-crear-banner-interno',
                                            'tag' => 'button',
                                            'type' => 'button',
                                            'onclick' => 'openBannerModal()',
                                            'slot' => 'Nuevo banner',
                                            'bgColor' => '#C90000',
                                            'textColor' => '#FFFFFF',
                                            'borderColor' => '#C90000',
                                            'hoverBgColor' => '#FFFFFF',
                                            'hoverTextColor' => '#C90000',
                                            'iconColor' => '#FFFFFF',
                                            'iconHoverColor' => '#C90000',
                                            'extraClass' => 'rounded-xl shadow-sm h-[42px]',
                                        ]); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="p-6">
                            <div id="banners-grid" class="grid grid-cols-1 md:grid-cols-3 gap-4"></div>
                        </div>
                    </div>

                    <div id="content-accesos" class="hidden">
                        <div class="p-6 border-b border-gray-100 bg-white">
                            <div class="flex flex-col md:flex-row gap-4 items-center justify-between">
                                <div class="flex flex-1 gap-4 w-full">
                                    <div class="relative flex-1">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                                        </div>
                                        <input type="text" id="filtro-busqueda-accesos" placeholder="Buscar por nombre..."
                                            class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#C90000] focus:border-transparent outline-none text-[13px] transition-all h-[42px]">
                                    </div>

                                    <div class="relative w-48 flex-shrink-0">
                                        <select id="filtro-estado-accesos"
                                            class="select-animado w-full pl-4 pr-10 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#C90000] focus:border-transparent outline-none text-[13px] appearance-none bg-white cursor-pointer transition-all h-[42px]">
                                            <option value="">Todos los estados</option>
                                            <option value="1">Activos</option>
                                            <option value="0">Inactivos</option>
                                        </select>
                                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none transition-all duration-200"></i>
                                    </div>
                                </div>

                                <?php if ($canCreateAcceso): ?>
                                    <div class="flex gap-3 w-full md:w-auto justify-end flex-shrink-0">
                                        <?php renderBotonPrincipal([
                                            'id' => 'btn-crear-acceso-interno',
                                            'tag' => 'button',
                                            'type' => 'button',
                                            'onclick' => 'openAccessModal()',
                                            'slot' => 'Nuevo acceso',
                                            'bgColor' => '#C90000',
                                            'textColor' => '#FFFFFF',
                                            'borderColor' => '#C90000',
                                            'hoverBgColor' => '#FFFFFF',
                                            'hoverTextColor' => '#C90000',
                                            'iconColor' => '#FFFFFF',
                                            'iconHoverColor' => '#C90000',
                                            'extraClass' => 'rounded-xl shadow-sm h-[42px]',
                                        ]); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="p-6">
                            <div id="accessGrid" class="grid grid-cols-1 md:grid-cols-3 gap-4"></div>
                        </div>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <div id="modal-banner" class="fixed inset-0 bg-black/40 hidden items-center justify-center p-4" style="z-index: 99999;">
        <div class="bg-white rounded-[20px] shadow-2xl w-full max-w-[760px] relative flex flex-col"
            onclick="event.stopPropagation()">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 id="modal-banner-title" class="text-[20px] font-bold text-black">Agregar nuevo banner</h2>
                <button onclick="closeBannerModal()" class="text-gray-400 hover:text-red-500 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="form-banner" class="flex flex-col">
                <div class="p-6">
                    <div class="mb-5">
                        <label class="block text-[12px] font-medium text-gray-700 mb-2 required">Imagen del
                            banner</label>
                        <div id="banner-dropzone"
                            class="mt-1 relative flex flex-col items-center justify-center px-6 py-8 border-2 border-[#C90000] border-dashed rounded-[12px] bg-white hover:bg-[#FEF2F2] transition-colors cursor-pointer group">
                            <input id="banner-image" name="banner-image" type="file"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                accept=".jpg, .jpeg, .png, .webp">

                            <div id="dropzone-default"
                                class="flex flex-col items-center pointer-events-none transition-opacity w-full">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#C90000"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="mb-3">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="12" y1="18" x2="12" y2="12"></line>
                                    <polyline points="9 15 12 12 15 15"></polyline>
                                </svg>
                                <p class="text-[14px] font-medium text-[#C90000] text-center leading-tight">Selecciona
                                    o<br>arrastra tu archivo</p>
                                <p class="text-[11px] text-gray-500 mt-2">JPG, PNG o WEBP · máx. 5 MB</p>
                            </div>

                            <div id="dropzone-uploading"
                                class="hidden flex items-center justify-center gap-4 pointer-events-none w-full px-4">
                                <svg class="animate-spin h-8 w-8 text-[#C90000] flex-shrink-0"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                    </path>
                                </svg>
                                <div class="flex flex-col text-left overflow-hidden w-full max-w-[200px]">
                                    <p id="upload-filename"
                                        class="text-[13px] font-medium text-gray-800 truncate w-full"></p>
                                    <p id="upload-filesize" class="text-[11px] text-gray-500"></p>
                                    <p class="text-[10px] font-bold text-[#C90000] tracking-wider mt-0.5 uppercase">
                                        Cargando</p>
                                </div>
                            </div>

                            <div id="dropzone-error"
                                class="hidden flex items-center justify-center gap-3 pointer-events-none w-full px-2">
                                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#ED1925"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    class="flex-shrink-0">
                                    <path
                                        d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z">
                                    </path>
                                    <line x1="12" y1="9" x2="12" y2="13"></line>
                                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                                </svg>
                                <div class="flex flex-col text-left">
                                    <p class="text-[12px] font-bold text-[#ED1925] uppercase tracking-wide">Error al
                                        cargar el archivo</p>
                                    <p id="error-message-text" class="text-[11px] text-gray-700 leading-tight mt-0.5">
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="block text-[12px] font-medium text-gray-700 mb-1 required">Nombre
                            referencial</label>
                        <input type="text" id="banner-name" required placeholder="Ej: Banner Fiestas Patrias"
                            class="filter-control w-full px-3 py-2 text-[13px]" />
                    </div>

                    <div class="mb-3">
                        <label class="block text-[12px] font-medium text-gray-700 mb-1 required">Tipo de banner</label>
                        <select id="banner-type" required
                            class="filter-control w-full px-3 py-2 text-[13px] cursor-pointer">
                            <option value="carrusel">Carrusel (Noticias)</option>
                            <option value="popup">Pop-up (Publicidad)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="block text-[12px] font-medium text-gray-700 mb-1">URL de destino</label>
                        <input type="url" id="banner-link" placeholder="https://"
                            class="filter-control w-full px-3 py-2 text-[13px]" />
                    </div>
                </div>

                <div
                    class="px-6 py-4 flex items-center justify-end gap-3 border-t border-gray-100 bg-gray-50 rounded-b-[20px]">
                    <button type="button" onclick="closeBannerModal()"
                        class="btn btn-secondary rounded-full">Cancelar</button>
                    <button type="submit" class="btn btn-primary rounded-full">Guardar banner</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-acceso" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-[20px] shadow-2xl w-full max-w-[500px] relative flex flex-col"
            onclick="event.stopPropagation()">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 id="modal-acceso-title" class="text-[20px] font-bold text-black">Agregar acceso rápido</h2>
                <button onclick="closeAccessModal()" class="text-gray-400 hover:text-red-500 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="form-acceso" class="flex flex-col">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-[12px] font-medium text-gray-700 mb-1 required">Nombre del acceso
                            </label>
                        <input type="text" id="access-name" placeholder="Ej: Portal de Transparencia" required
                            class="filter-control w-full px-3 py-2 text-[13px]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-gray-700 mb-1 required">URL de destino
                            </label>
                        <input type="url" id="access-link" placeholder="https://" required
                            class="filter-control w-full px-3 py-2 text-[13px]" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-gray-700 mb-2 required">Ícono</label>
                        <input type="hidden" id="access-icon" required />
                        <div id="icon-picker" class="grid grid-cols-6 gap-2"></div>
                        <p id="icon-error" class="text-[11px] text-red-500 mt-1 hidden">Selecciona un ícono</p>
                    </div>
                </div>
                <div
                    class="px-6 py-4 flex items-center justify-end gap-3 border-t border-gray-100 bg-gray-50 rounded-b-[20px]">
                    <?php renderBotonTerciario([
                        'id' => 'btnCancelarAcceso',
                        'tag' => 'button',
                        'type' => 'button',
                        'slot' => 'Cancelar',
                        'onclick' => 'closeAccessModal()',
                        'bgColor' => '#858585',
                        'textColor' => '#FFFFFF',
                        'borderColor' => '#858585',
                        'hoverBgColor' => '#FFFFFF',
                        'hoverTextColor' => '#858585',
                        'extraClass' => 'rounded-[8px]',
                    ]); ?>

                    <?php renderBotonTerciario([
                        'id' => 'btnGuardarAcceso',
                        'tag' => 'button',
                        'type' => 'submit',
                        'slot' => 'Guardar acceso',
                        'bgColor' => '#C90000',
                        'textColor' => '#FFFFFF',
                        'borderColor' => '#C90000',
                        'hoverBgColor' => '#FFFFFF',
                        'hoverTextColor' => '#C90000',
                        'hoverBorderColor' => '#C90000',
                        'extraClass' => 'rounded-[8px]',
                    ]); ?>
                </div>
            </form>
        </div>
    </div>

    <script src="../../assets/js/Banners_AccesosRapidos.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/Banners_AccesosRapidos.js'); ?>"></script>
    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>
</body>

</html>
