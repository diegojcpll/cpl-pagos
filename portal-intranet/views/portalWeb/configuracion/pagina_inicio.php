<?php
/**
 * Vista: Portal web > Configuración > Página de inicio.
 * Cuatro pestañas: Banners principales y Accesos rápidos (permiso accesos_rapidos) y
 * Reconocimientos y Convenios (permiso pagina_inicio). Sin lógica de negocio: todo lo que usa
 * lo arma PaginaInicioController::index(). Reemplaza a las pantallas «Banners y accesos
 * rápidos» y «Página de Inicio» de antes.
 */
require_once PROJECT_ROOT . '/includes/public/components/render-components.php';

// Pestañas según los permisos de cada módulo; la primera disponible es la que se abre.
$pestanas = [];

if ($verBanners) {
    $pestanas[] = ['id' => 'banners', 'etiqueta' => 'Banners principales'];
    $pestanas[] = ['id' => 'accesos', 'etiqueta' => 'Accesos rápidos'];
}

if ($verInicio) {
    $pestanas[] = ['id' => 'reconocimientos', 'etiqueta' => 'Reconocimientos'];
    $pestanas[] = ['id' => 'convenios', 'etiqueta' => 'Convenios'];
}

$pestanaInicial = $pestanas[0]['id'] ?? 'banners';

// Textos de las secciones que se arman con publicaciones.
$seccionesPublicacion = [
    'reconocimientos' => [
        'plural' => 'reconocimientos',
        'singular' => 'reconocimiento',
        'buscar' => 'Buscar reconocimiento…',
    ],
    'convenios' => [
        'plural' => 'convenios',
        'singular' => 'convenio',
        'buscar' => 'Buscar convenio…',
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Inter', 'sans-serif'],
                }
            }
        }
    }
</script>

<body class="bg-gray-50 min-h-screen text-gray-800 font-sans">
    <?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>
        <section class="admin-content">

            <main class="admin-page page">
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e($basePath ?? ''); ?>/dashboard">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Página de inicio</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-house'); ?>" aria-hidden="true"></i> Página de inicio</h1>
                        <p>Configura lo que se muestra en la página de inicio del portal: banners, accesos rápidos, reconocimientos y convenios.</p>
                    </div>
                </div>

                <div class="flex border-b border-gray-200 mb-6 gap-6 flex-wrap" role="tablist" aria-label="Secciones de la página de inicio">
                    <?php foreach ($pestanas as $pestana): ?>
                        <?php $activa = $pestana['id'] === $pestanaInicial; ?>
                        <button type="button" id="tab-<?= e($pestana['id']); ?>" data-pi-tab="<?= e($pestana['id']); ?>"
                            role="tab" aria-selected="<?= $activa ? 'true' : 'false'; ?>"
                            class="pb-3 text-[14px] font-medium border-b-[3px] transition-colors <?= $activa ? 'border-[#C90000] text-[#C90000]' : 'border-transparent text-gray-500 hover:text-gray-800'; ?>">
                            <?= e($pestana['etiqueta']); ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="bg-white rounded-[20px] border border-gray-200 shadow-sm overflow-hidden mb-8">

                    <?php if ($verBanners): ?>
                    <div id="content-banners" data-pi-panel="banners" class="<?= $pestanaInicial === 'banners' ? 'block' : 'hidden'; ?>">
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
                                        <select id="filtro-tipo-banners" data-cs-select>
                                            <option value="">Todos los tipos</option>
                                            <option value="carrusel">Carrusel (Noticias)</option>
                                            <option value="popup">Pop-up (Publicidad)</option>
                                        </select>
                                    </div>

                                    <div class="relative w-48 flex-shrink-0">
                                        <select id="filtro-estado-banners" data-cs-select>
                                            <option value="">Todos los estados</option>
                                            <option value="1">Activos</option>
                                            <option value="0">Inactivos</option>
                                        </select>
                                    </div>
                                </div>

                                <?php if ($canCreateAcceso): ?>
                                    <div class="flex gap-3 w-full md:w-auto justify-end flex-shrink-0">
                                        <?php renderBotonPrincipal([
                                            'id' => 'btn-crear-banner-interno',
                                            'tag' => 'button',
                                            'type' => 'button',
                                            'slot' => 'Nuevo banner',
                                            'bgColor' => '#C90000',
                                            'textColor' => '#FFFFFF',
                                            'borderColor' => '#C90000',
                                            'hoverBgColor' => '#FFFFFF',
                                            'hoverTextColor' => '#C90000',
                                            'iconColor' => '#FFFFFF',
                                            'iconHoverColor' => '#C90000',
                                            'extraClass' => 'rounded-lg h-[44px]',
                                        ]); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="p-6">
                            <div id="banners-grid" class="grid grid-cols-1 md:grid-cols-3 gap-4"></div>
                        </div>
                    </div>

                    <div id="content-accesos" data-pi-panel="accesos" data-pi-seccion="accesos_rapidos" class="<?= $pestanaInicial === 'accesos' ? 'block' : 'hidden'; ?>">
                        <div class="pi-barra">
                            <div class="pi-barra__visible">
                                <?php if ($canEditAcceso): ?>
                                    <div class="toggle-switch" data-pi-visible="accesos_rapidos" data-active="true"
                                        role="switch" aria-checked="true" aria-label="Mostrar los accesos rápidos en el portal" tabindex="0"
                                        title="Visible en el portal: clic para ocultar toda la fila de accesos rápidos"></div>
                                <?php endif; ?>
                                <span class="pi-barra__texto" data-pi-visible-texto="accesos_rapidos">Visible en el portal</span>
                            </div>
                            <p class="pi-barra__ayuda">Cada acceso activo se muestra en el inicio, del número más alto al más bajo. No hay un máximo.</p>
                        </div>
                        <p id="accesos-aviso" class="pi-aviso hidden" role="status">
                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                            <span></span>
                        </p>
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
                                        <select id="filtro-estado-accesos" data-cs-select>
                                            <option value="">Todos los estados</option>
                                            <option value="1">Activos</option>
                                            <option value="0">Inactivos</option>
                                        </select>
                                    </div>
                                </div>

                                <?php if ($canCreateAcceso): ?>
                                    <div class="flex gap-3 w-full md:w-auto justify-end flex-shrink-0">
                                        <?php renderBotonPrincipal([
                                            'id' => 'btn-crear-acceso-interno',
                                            'tag' => 'button',
                                            'type' => 'button',
                                            'slot' => 'Nuevo acceso',
                                            'bgColor' => '#C90000',
                                            'textColor' => '#FFFFFF',
                                            'borderColor' => '#C90000',
                                            'hoverBgColor' => '#FFFFFF',
                                            'hoverTextColor' => '#C90000',
                                            'iconColor' => '#FFFFFF',
                                            'iconHoverColor' => '#C90000',
                                            'extraClass' => 'rounded-lg h-[44px]',
                                        ]); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="p-6">
                            <div id="accessGrid" class="grid grid-cols-1 md:grid-cols-3 gap-4"></div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($verInicio): ?>
                        <?php foreach ($seccionesPublicacion as $clave => $texto): ?>
                            <div id="content-<?= e($clave); ?>" data-pi-panel="<?= e($clave); ?>" data-pi-seccion="<?= e($clave); ?>"
                                class="<?= $pestanaInicial === $clave ? 'block' : 'hidden'; ?>">

                                <div class="pi-barra">
                                    <div class="pi-barra__visible">
                                        <?php if ($canEditInicio): ?>
                                            <div class="toggle-switch" data-pi-visible="<?= e($clave); ?>" data-active="true"
                                                role="switch" aria-checked="true" aria-label="Mostrar los <?= e($texto['plural']); ?> en el portal" tabindex="0"
                                                title="Visible en el portal: clic para ocultar esta sección"></div>
                                        <?php endif; ?>
                                        <span class="pi-barra__texto" data-pi-visible-texto="<?= e($clave); ?>">Visible en el portal</span>
                                    </div>

                                    <div class="pi-seg" role="group" aria-label="Fuente de los <?= e($texto['plural']); ?>">
                                        <button type="button" data-pi-modo="automatico" aria-pressed="true" <?= $canEditInicio ? '' : 'disabled'; ?>>Automático</button>
                                        <button type="button" data-pi-modo="manual" aria-pressed="false" <?= $canEditInicio ? '' : 'disabled'; ?>>Selección manual</button>
                                    </div>
                                </div>

                                <div class="p-6 pi-cuerpo">
                                    <p class="pi-estado-carga" data-pi-carga>Cargando…</p>

                                    <div data-pi-auto class="pi-auto">
                                        <span class="pi-auto__texto">Mostrar los <?= e($texto['plural']); ?> más recientes</span>
                                        <div class="pi-stepper" role="group" aria-label="Cantidad de <?= e($texto['plural']); ?> a mostrar">
                                            <button type="button" data-pi-menos aria-label="Mostrar uno menos" <?= $canEditInicio ? '' : 'disabled'; ?>>−</button>
                                            <output data-pi-cantidad aria-live="polite">3</output>
                                            <button type="button" data-pi-mas aria-label="Mostrar uno más" <?= $canEditInicio ? '' : 'disabled'; ?>>+</button>
                                        </div>
                                    </div>

                                    <div data-pi-manual class="pi-cols hidden">
                                        <section class="pi-col" aria-label="<?= e(ucfirst($texto['plural'])); ?> disponibles">
                                            <h3 class="pi-col__titulo">Disponibles <span class="pi-col__cuenta">(<span data-pi-total-disponibles>0</span>)</span></h3>
                                            <div class="relative mb-3">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                                                </div>
                                                <input type="text" data-pi-buscar placeholder="<?= e($texto['buscar']); ?>" autocomplete="off"
                                                    class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#C90000] focus:border-transparent outline-none text-[13px] transition-all h-[40px]">
                                            </div>
                                            <div data-pi-disponibles class="pi-lista"></div>
                                        </section>
                                        <section class="pi-col" aria-label="<?= e(ucfirst($texto['plural'])); ?> que se mostrarán">
                                            <h3 class="pi-col__titulo">Se mostrará en el portal <span class="pi-col__cuenta">(<span data-pi-total-seleccion>0</span>)</span></h3>
                                            <p class="pi-col__ayuda">El número más alto se muestra primero.</p>
                                            <div data-pi-seleccion class="pi-lista"></div>
                                        </section>
                                    </div>

                                    <div class="pi-previa">
                                        <p class="pi-previa__titulo">Vista previa: así se verá en la página de inicio</p>
                                        <div data-pi-preview class="pi-cards" aria-live="polite"></div>
                                    </div>

                                    <?php if ($canVerPublicaciones): ?>
                                        <p class="pi-enlace">
                                            Los <?= e($texto['plural']); ?> se crean y editan en
                                            <a href="<?= e($basePath ?? ''); ?>/publicaciones">Publicaciones</a>.
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </main>

    <?php if ($verBanners): ?>
    <div id="modal-banner" class="fixed inset-0 bg-black/40 hidden items-center justify-center p-4 modal-overlay-topmost modal-overlay-blur">
        <div id="modal-banner-content" class="bg-white rounded-[20px] shadow-2xl w-full max-w-[760px] relative flex flex-col">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 id="modal-banner-title" class="text-[20px] font-bold text-black">Agregar nuevo banner</h2>
                <button id="btnCerrarModalBanner" class="text-gray-400 hover:text-red-500 transition-colors">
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
                        <select id="banner-type" required data-cs-select>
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
                    <button type="button" id="btnCancelarModalBanner" class="maintenance-secondary-button" title="Cancelar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" id="btnGuardarBanner" class="maintenance-primary-button" title="Aceptar">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Aceptar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-acceso" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center p-4 modal-overlay-blur">
        <div id="modal-acceso-content" class="bg-white rounded-[20px] shadow-2xl w-full max-w-[500px] relative flex flex-col">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 id="modal-acceso-title" class="text-[20px] font-bold text-black">Agregar acceso rápido</h2>
                <button id="btnCerrarModalAcceso" class="text-gray-400 hover:text-red-500 transition-colors">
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
                    <button type="button" id="btnCancelarAcceso" class="maintenance-secondary-button" title="Cancelar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" id="btnGuardarAcceso" class="maintenance-primary-button" title="Aceptar">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                        <span>Aceptar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
        </section>
    </div>

    <?php /* Debe ir DESPUÉS de #adminLayout y ANTES del JS: la navegación del menú (AJAX) solo
             vuelve a ejecutar los scripts que están ahí; en <head> no se ejecutaba y los botones
             Editar/Eliminar no aparecían hasta recargar con F5. */ ?>
    <script>
        window.accesosPermisos = {
            canCreate: <?php echo $canCreateAcceso ? 'true' : 'false'; ?>,
            canEdit: <?php echo $canEditAcceso ? 'true' : 'false'; ?>,
            canDelete: <?php echo $canDeleteAcceso ? 'true' : 'false'; ?>
        };
        window.paginaInicioConfig = {
            pestanaInicial: <?php echo json_encode($pestanaInicial); ?>,
            pestanas: <?php echo json_encode(array_column($pestanas, 'id')); ?>,
            verBanners: <?php echo $verBanners ? 'true' : 'false'; ?>,
            verInicio: <?php echo $verInicio ? 'true' : 'false'; ?>,
            canEditInicio: <?php echo $canEditInicio ? 'true' : 'false'; ?>
        };
    </script>
    <?php if ($verBanners): ?>
        <script src="<?= asset('/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js') ?>"></script>
    <?php endif; ?>
    <script src="<?= asset('/assets/js/portalWeb/configuracion/pagina_inicio_secciones.js') ?>"></script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
</body>

</html>
