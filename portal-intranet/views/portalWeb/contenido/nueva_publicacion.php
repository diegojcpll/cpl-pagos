<?php
// ==============================================================================
// VISTA: Nueva publicación (crear/editar, modo resuelto en el cliente vía ?id=)
// NOTA: Configuración y permisos manejados por NuevaPublicacionController.
// ==============================================================================
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<head>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/quill/1.3.7/quill.snow.min.css">
    <style>
        .ql-size-large {
            font-size: 1.5em;
        }

        .ql-size-small {
            font-size: 0.75em;
        }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/quill/1.3.7/quill.min.js"></script>
    <link rel="stylesheet" href="<?= asset('/assets/css/portalWeb/contenido/public.css') ?>">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0088FF',
                        'primary-hover': '#1a54c0'
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-50 min-h-screen">
    <?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">

            <main class="admin-page page relative">
                <!-- PANTALLA DE CARGA DE EDICIÓN (PREMIUM overlay con blur en el contenido) -->
                <?php if (isset($_GET['id'])): ?>
                <div id="loading-overlay" class="absolute inset-0 bg-white/80 backdrop-blur-[2px] z-[50] flex flex-col items-center justify-center transition-all duration-300">
                    <div class="flex flex-col items-center gap-4">
                        <!-- Spinner moderno de 2 colores -->
                        <div class="relative w-14 h-14">
                            <div class="absolute inset-0 rounded-full border-4 border-gray-100"></div>
                            <div class="absolute inset-0 rounded-full border-4 border-[#C90000] border-t-transparent animate-spin"></div>
                        </div>
                        <div class="text-center">
                            <p class="font-bold text-gray-800 text-base">Cargando publicación...</p>
                            <p class="text-xs text-gray-400 mt-1">Por favor espera un momento mientras preparamos el editor</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                    <a href="<?php echo INTRANET_BASE; ?>/dashboard">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Contenido</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <a href="<?php echo INTRANET_BASE; ?>/publicaciones">Publicaciones</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Nueva</span>
                </nav>

                <!-- Encabezado -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid fa-newspaper" aria-hidden="true"></i> <span id="npTituloPagina">Nueva publicación</span></h1>
                        <p id="npSubtituloPagina">Elige el tipo de contenido, completa los datos y guarda la publicación.</p>
                    </div>

                    <a href="<?php echo INTRANET_BASE; ?>/publicaciones" class="maintenance-secondary-button"
                        onclick="if (typeof window.__adminMarkInternalNavigation === 'function') window.__adminMarkInternalNavigation();">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <span>Volver a publicaciones</span>
                    </a>
                </div>
                <div class="np-publicacion-layout flex gap-5">
                    <!-- COLUMNA IZQUIERDA -->
                    <div class="flex-1" id="col-izquierda" style="display:flex;flex-direction:column;gap:20px;">
                        <!-- Tipo de Contenido -->
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                            <h2 class="font-semibold text-gray-800 text-base mb-4">Tipo de contenido</h2>
                            <div id="cs-tipo" class="cselect mb-2"></div>
                            <p class="text-xs text-gray-400">El tipo determina los campos adicionales y cómo se muestra
                                en el portal.</p>
                        </div>
                        <!-- Info General -->
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6" id="bloque-info-general">
                            <h2 class="font-semibold text-gray-800 text-base mb-2">Información general</h2>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Título de la
                                        publicación</label>
                                    <input type="text" placeholder="Escribe un título atractivo..."
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Resumen /
                                        Extracto</label>
                                    <textarea id="textarea-resumen"
                                        placeholder="Breve descripción que aparecerá en listados y buscadores..."
                                        class="np-textarea" rows="3" maxlength="300"
                                        oninput="contarChars(this, 'counter-resumen')"></textarea>
                                    <div class="flex items-center justify-between mt-[4px]">
                                        <span class="text-xs text-gray-400"> </span>
                                        <span id="counter-resumen" class="char-counter">0 / 300</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Editor + Archivos -->
                        <div class="editor-archivos-card" id="bloque-editor">
                            <div class="ea-header">
                                <div>
                                    <h2 class="font-semibold text-gray-800 text-base">Contenido y archivos</h2>
                                    <p class="text-xs text-gray-400 mt-0.5">Redacta el cuerpo y adjunta los archivos de
                                        la publicación</p>
                                </div>
                            </div>
                            <div class="ea-editor-wrap">
                                <div class="quill-toolbar-custom" id="quill-toolbar-custom">
                                    <div class="qtc-tools" id="quill-toolbar">
                                        <button class="qtc-btn" data-action="font" title="Fuente"><span
                                                class="qtc-aa">Aa</span></button>
                                        <div class="qtc-sep"></div>
                                        <button class="qtc-btn" data-action="align" title="Alineación">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <line x1="3" y1="6" x2="21" y2="6" />
                                                <line x1="3" y1="12" x2="15" y2="12" />
                                                <line x1="3" y1="18" x2="21" y2="18" />
                                            </svg>
                                        </button>
                                        <button class="qtc-btn qtc-bold" data-action="bold" title="Negrita">B</button>
                                        <button class="qtc-btn qtc-italic" data-action="italic"
                                            title="Cursiva">I</button>
                                        <button class="qtc-btn qtc-underline" data-action="underline"
                                            title="Subrayado">U</button>
                                        <button class="qtc-btn" type="button" data-action="image-modal"
                                            title="Insertar imagen" onclick="abrirModalSubir()">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                                <circle cx="8.5" cy="8.5" r="1.5" />
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M21 15l-5-5L5 21" />
                                            </svg>
                                        </button>

                                    </div>
                                    <div class="qtc-actions">
                                        <button class="qtc-action-btn qtc-save" title="Guardar"
                                            onclick="guardarContenido()">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M5 13l4 4L19 7" />
                                            </svg>
                                        </button>
                                        <button class="qtc-action-btn qtc-edit" title="Editar" onclick="modoEdicion()">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>
                                        <button class="qtc-action-btn qtc-delete" title="Eliminar contenido"
                                            onclick="limpiarEditor()">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                <div id="editor" class="quill-editor-body"></div>
                            </div>
                            <div class="ea-divisor"><span>Archivos adjuntos</span></div>
                            <div class="ea-files-section">
                                <div id="archivos-grid" class="archivos-preview-grid hidden"></div>
                                <button id="btn-agregar-mas" class="btn-agregar-mas hidden" onclick="abrirModalSubir()">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Agregar más archivos
                                </button>
                            </div>
                        </div>
                        <!-- ==========================================CAMPOS POR TIPO ========================================== -->
                        <!-- NOTICIA -->
                        <div id="campos-noticia"
                            class="tipo-campos-bloque bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
                            <h2 class="font-semibold text-gray-800 text-base mb-1">Campos del tipo: <span
                                    class="text-primary">Noticia</span></h2>
                            <p class="text-xs text-gray-400 mb-5">Campos específicos para noticias</p>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Fuente de la
                                        noticia</label>
                                    <input type="text" placeholder="Ej: CPL, Agencia Andina, etc."
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Autor /
                                        Periodista</label>
                                    <input type="text" placeholder="Nombre del autor original"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                            </div>
                        </div>
                        <!-- COMUNICADO -->
                        <div id="campos-comunicado"
                            class="tipo-campos-bloque bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
                            <h2 class="font-semibold text-gray-800 text-base mb-1">Campos del tipo: <span
                                    class="text-primary">Comunicado</span></h2>
                            <p class="text-xs text-gray-400 mb-5">Campos específicos para comunicados</p>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Número de
                                        comunicado</label>
                                    <input type="text" placeholder="Ej: COM-001-2026"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                            </div>
                        </div>

                        <!-- EVENTO -->
                        <div id="campos-evento"
                            class="tipo-campos-bloque bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
                            <h2 class="font-semibold text-gray-800 text-base mb-1">Campos del tipo: <span
                                    class="text-primary">Evento</span></h2>
                            <p class="text-xs text-gray-400 mb-5">Campos específicos para eventos</p>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">URL del video del evento</label>
                                    <div class="flex gap-2">
                                        <span class="inline-flex items-center px-3 rounded-l-xl border border-r-0 border-gray-200 bg-gray-50 text-gray-400">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z" />
                                            </svg>
                                        </span>
                                        <input type="url" id="inp-evento-video-url"
                                            placeholder="https://youtube.com/... o https://facebook.com/..."
                                            class="flex-1 border border-gray-200 rounded-r-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                    </div>
                                    <p class="text-[10px] text-gray-400 mt-1">YouTube, Facebook, Vimeo — solo se guarda el enlace.</p>
                                    <!-- Preview del video del evento -->
                                    <div id="evento-video-preview-wrap" class="hidden mt-3">
                                        <div class="rounded-xl overflow-hidden border border-gray-200" style="aspect-ratio:16/9">
                                            <iframe id="evento-video-preview-iframe" src="" class="w-full h-full" frameborder="0" allowfullscreen></iframe>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BOLETÍN -->
                        <div id="campos-boletin"
                            class="tipo-campos-bloque bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
                            <h2 class="font-semibold text-gray-800 text-base mb-1">Campos del tipo: <span
                                    class="text-primary">Boletín</span></h2>
                            <p class="text-xs text-gray-400 mb-5">Campos específicos para boletines</p>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Número de edición
                                        <span class="text-red-400">*</span></label>
                                    <input type="number" placeholder="Ej: 15"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Periodo <span
                                            class="text-red-400">*</span></label>
                                    <input type="text" placeholder="Ej: Marzo 2026"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                            </div>
                        </div>
                        <!-- CONVENIO -->
                        <div id="campos-convenio"
                            class="tipo-campos-bloque bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
                            <h2 class="font-semibold text-gray-800 text-base mb-1">Campos del tipo: <span
                                    class="text-primary">Convenio</span></h2>
                            <p class="text-xs text-gray-400 mb-5">Campos específicos para convenios</p>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Institución <span
                                            class="text-red-400">*</span></label>
                                    <input type="text" placeholder="Nombre de la institución"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Fecha de firma <span
                                            class="text-red-400">*</span></label>
                                    <input type="date"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Vigencia</label>
                                    <input type="text" placeholder="Ej: 2 años renovables"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                            </div>
                        </div>
                        <!-- CURSO -->
                        <div id="campos-curso"
                            class="tipo-campos-bloque bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
                            <h2 class="font-semibold text-gray-800 text-base mb-1">Campos del tipo: <span
                                    class="text-primary">Curso/Taller/Seminario</span></h2>
                            <p class="text-xs text-gray-400 mb-5">Campos específicos para cursos, talleres y seminarios
                            </p>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Modalidad <span
                                            class="text-red-400">*</span></label>
                                    <div id="cs-modalidad-curso" class="cselect"></div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-[6px]">Fecha inicio
                                            <span class="text-red-400">*</span></label>
                                        <input type="date"
                                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-[6px]">Fecha
                                            fin</label>
                                        <input type="date"
                                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Costo (S/)</label>
                                    <input type="number" placeholder="0.00"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">URL de Inscripción /
                                        Formulario (Google Forms)</label>
                                    <div class="flex gap-2">
                                        <span
                                            class="inline-flex items-center px-3 rounded-l-xl border border-r-0 border-gray-200 bg-gray-50 text-gray-400">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                            </svg>
                                        </span>
                                        <input type="url" id="inp-url-inscripcion" placeholder="https://forms.gle/..."
                                            class="flex-1 border border-gray-200 rounded-r-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                    </div>
                                    <p class="text-[10px] text-gray-400 mt-1">Si este curso requiere inscripción
                                        externa, pega el enlace aquí.</p>
                                </div>
                                <div class="flex items-center gap-3 py-2">
                                    <label class="flex items-center cursor-pointer">
                                        <input type="checkbox" class="sr-only toggle-input" />
                                        <div
                                            class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200">
                                            <div
                                                class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200">
                                            </div>
                                        </div>
                                    </label>
                                    <span class="text-sm font-medium text-gray-700">Otorga certificación</span>
                                </div>
                            </div>
                        </div>
                        <!-- RECONOCIMIENTO -->
                        <div id="campos-reconocimiento" class="tipo-campos-bloque hidden">
                            <div class="tipo-especial-card">
                                <div class="tipo-especial-header tipo-header-reconocimiento">
                                    <div class="tipo-especial-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="font-semibold text-base">Reconocimiento</h2>
                                        <p class="text-xs opacity-80 mt-0.5">Distinción a colegiados destacados del CPL</p>
                                    </div>
                                </div>
                                <div class="tipo-especial-body">
                                   <div class="tipo-foto-row">
                                        <div class="tipo-foto-upload" onclick="abrirModalParaCampoEspecial('foto-reconocimiento','prev-reconocimiento')">
                                            <div id="prev-reconocimiento" class="foto-preview-wrap">
                                                <div class="foto-placeholder">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300"
                                                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                                    </svg>
                                                    <span class="text-xs text-gray-400 mt-1">Foto del colegiado</span>
                                                    <span class="foto-upload-btn">Subir foto</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="tipo-foto-fields">

                                            <!-- SELECT COLEGIADO -->
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                                    Colegiado <span class="text-red-400">*</span>
                                                </label>
                                                <select id="rec-col-id"
                                                    class="w-full h-[42px] border border-gray-200 rounded-xl px-3 text-sm
                                                        text-gray-700 focus:outline-none focus:border-[#C90000]
                                                        focus:ring-2 focus:ring-[#C90000]/20"
                                                    onchange="_recActualizarTitulo()">
                                                    <option value="">Cargando colegiados...</option>
                                                </select>
                                                <!-- Filtro texto -->
                                                <input type="text" id="rec-col-search"
                                                    placeholder="Filtrar por nombre o DNI..."
                                                    oninput="_filtrarSelectColegiado('rec-col-id', this.value)"
                                                    class="mt-1 w-full h-[34px] border border-gray-100 rounded-lg px-3 text-xs
                                                        text-gray-600 focus:outline-none focus:border-[#C90000]" />
                                            </div>

                                            <!-- SELECT TIPO DE DISTINCIÓN -->
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                                    Tipo de distinción
                                                </label>
                                                <select id="rec-distincion"
                                                    class="w-full h-[42px] border border-gray-200 rounded-xl px-3 text-sm
                                                        text-gray-700 focus:outline-none focus:border-[#C90000]
                                                        focus:ring-2 focus:ring-[#C90000]/20">
                                                    <option value="">Seleccionar tipo...</option>
                                                    <option value="merito">Mérito profesional</option>
                                                    <option value="huesped ilustre">Huésped ilustre</option>
                                                    <option value="trayectoria">Trayectoria</option>
                                                    <option value="honorifica">Honorífica</option>
                                                </select>
                                            </div>

                                        </div>
                                    </div>

                                    <!-- CHECKBOX FOTO PERFIL -->
                                    <div class="mt-4 flex items-center gap-2 mb-2">
                                        <input type="checkbox" id="rec-usar-foto-perfil" onchange="_toggleFotoPerfil(this.checked)" class="w-4 h-4 text-[#C90000] border-gray-300 rounded focus:ring-[#C90000]">
                                        <label for="rec-usar-foto-perfil" class="text-sm text-gray-700 cursor-pointer select-none">
                                            Utilizar foto de perfil del colegiado
                                        </label>
                                    </div>

                                    <!-- Nombre generado automáticamente (visual, readonly) -->
                                    <div class="mt-3 px-3 py-2 bg-gray-50 border border-gray-100 rounded-xl flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400 shrink-0" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/>
                                        </svg>
                                        <span class="text-xs text-gray-400">Título generado:&nbsp;</span>
                                        <span id="rec-titulo-preview" class="text-xs font-medium text-gray-700 italic">
                                            Selecciona un colegiado...
                                        </span>
                                    </div>

                                    <!-- Descripción -->
                                    <div class="mt-4">
                                        <label class="block text-sm font-medium text-gray-700 mb-[6px]">
                                            Descripción / Reseña
                                            <span class="text-gray-400 font-normal text-xs ml-1">(formación académica, trayectoria, logros)</span>
                                        </label>
                                        <textarea id="rec-descripcion" rows="4"
                                            placeholder="Ej: Egresado de la Facultad de Ciencias Económicas, UNPRG 1997-2002. Maestría en Tributación y..."
                                            class="w-full h-[150px] border border-gray-200 rounded-xl px-3 py-2.5 text-sm resize-none
                                                focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors">
                                        </textarea>
                                        <p class="text-xs text-gray-400 mt-1">
                                            Esta descripción aparecerá en la tarjeta del reconocimiento en el portal.
                                        </p>
                                    </div>

                                    <!-- Archivos adjuntos (aparte de la foto principal) -->
                                    <div class="mt-5 pt-4 border-t border-gray-100">
                                        <p class="text-sm font-medium text-gray-700 mb-2">Archivos adjuntos</p>
                                        <p class="text-xs text-gray-400 mb-3">Documentos o imágenes adicionales de este reconocimiento (opcional)</p>
                                        <div id="archivos-grid-rec" class="archivos-preview-grid hidden"></div>
                                        <div id="drop-zone-rec" class="upload-drop-zone" onclick="abrirModalSubir()" style="cursor:pointer;">
                                            <div class="upload-icon-circle">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                </svg>
                                            </div>
                                            <div class="text-center">
                                                <p class="text-sm font-medium text-blue-500">Selecciona o arrastra tu archivo</p>
                                                <p class="text-xs text-gray-400 mt-0.5">PDF, JPG, PNG o video · máx. 100 MB</p>
                                            </div>
                                        </div>
                                        <button id="btn-agregar-mas-rec" class="btn-agregar-mas hidden" onclick="abrirModalSubir()">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                            </svg>
                                            Agregar más archivos
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- =========== MISIÓN, VISIÓN Y VALORES =========================================================== -->
                        <div id="campos-mision" class="tipo-campos-bloque hidden">
                            <div class="tipo-especial-card">
                                <!-- Tabs Misión / Visión / Valores -->
                                <div class="px-6 pt-5">
                                    <div class="flex gap-1 bg-gray-100 rounded-xl p-1" id="mv-tabs">
                                        <button onclick="mvCambiarTab('mision', this)"
                                            class="mv-tab active flex-1 text-sm font-medium py-2 px-3 rounded-[10px] transition-all cursor-pointer">
                                            Misión
                                        </button>
                                        <button onclick="mvCambiarTab('vision', this)"
                                            class="mv-tab flex-1 text-sm font-medium py-2 px-3 rounded-[10px] transition-all cursor-pointer">
                                            Visión
                                        </button>
                                        <button onclick="mvCambiarTab('valores', this)"
                                            class="mv-tab flex-1 text-sm font-medium py-2 px-3 rounded-[10px] transition-all cursor-pointer">
                                            Valores
                                        </button>
                                    </div>
                                </div>
                                <div class="tipo-especial-body">
                                    <!-- ── PANEL MISIÓN ── -->
                                    <div id="mv-panel-mision" class="mv-panel">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-green-100 text-green-600 shrink-0">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M3 21l1.9-5.7a8.5 8.5 0 113.8 3.8z" />
                                                </svg>
                                            </span>
                                            <p class="text-xs text-green-700 font-medium">Define el propósito y razón de
                                                ser del CPL</p>
                                        </div>
                                        <div class="mv-mision-top mt-4">
                                            <div class="mv-mision-foto" onclick="triggerFotoUpload('foto-mision')">
                                                <input type="file" id="foto-mision" class="hidden" accept="image/*"
                                                    onchange="previewFotoMision(this, 'prev-mision-wide')">

                                                <div id="prev-mision-wide" class="mv-mision-foto-preview">
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="w-9 h-9 text-gray-300" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="1.5">
                                                        <rect x="3" y="3" width="18" height="18" rx="2" />
                                                        <circle cx="8.5" cy="8.5" r="1.5" />
                                                        <polyline points="21 15 16 10 5 21" />
                                                    </svg>

                                                    <p class="text-xs text-gray-400 text-center mt-1">Foto principal</p>
                                                    <span class="foto-upload-btn">Subir imagen</span>
                                                </div>
                                            </div>

                                            <div class="mv-mision-fields">
                                                <input type="hidden" name="seccion-mision" value="mision" />

                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">
                                                        Título <span class="text-red-400">*</span>
                                                    </label>
                                                    <input type="text" id="mision-titulo"
                                                        placeholder="Ej: Nuestra misión institucional"
                                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                                </div>

                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">
                                                        Subtítulo
                                                        <span
                                                            class="text-gray-400 font-normal text-xs ml-1">(opcional)</span>
                                                    </label>
                                                    <input type="text" id="mision-subtitulo"
                                                        placeholder="Ej: Nuestra razón de ser"
                                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mv-mision-descripcion">
                                            <label class="block text-sm font-medium text-gray-700 mb-[6px]">
                                                Texto / Contenido <span class="text-red-400">*</span>
                                            </label>
                                            <textarea id="mision-texto" rows="5"
                                                placeholder="Ej: Somos el gremio que agrupa, representa y defiende los derechos de los periodistas de Lambayeque..."
                                                class="w-full  border border-gray-200 rounded-xl px-3 py-2.5 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors"></textarea>
                                        </div>

                                    </div>
                                    <!-- ── PANEL VISIÓN ── -->

                                    <div id="mv-panel-vision" class="mv-panel hidden">

                                        <div class="flex items-center gap-2">
                                            <span
                                                class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-blue-100 text-blue-600 shrink-0">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                            </span>
                                            <p class="text-xs text-blue-700 font-medium">
                                                Describe el futuro al que aspira el CPL
                                            </p>
                                        </div>

                                        <div class="mv-vision-top mt-4">
                                            <div class="mv-vision-foto" onclick="triggerFotoUpload('foto-vision')">
                                                <input type="file" id="foto-vision" class="hidden" accept="image/*"
                                                    onchange="previewFotoVision(this, 'prev-vision-wide')">

                                                <div id="prev-vision-wide" class="mv-vision-foto-preview">
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="w-9 h-9 text-gray-300" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="1.5">
                                                        <rect x="3" y="3" width="18" height="18" rx="2" />
                                                        <circle cx="8.5" cy="8.5" r="1.5" />
                                                        <polyline points="21 15 16 10 5 21" />
                                                    </svg>

                                                    <p class="text-xs text-gray-400 text-center mt-1">Foto principal</p>
                                                    <span class="foto-upload-btn">Subir imagen</span>
                                                </div>
                                            </div>

                                            <div class="mv-vision-fields">
                                                <input type="hidden" name="seccion-vision" value="vision" />

                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">
                                                        Título <span class="text-red-400">*</span>
                                                    </label>
                                                    <input type="text" id="vision-titulo"
                                                        placeholder="Ej: Nuestra visión de futuro"
                                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                                </div>

                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">
                                                        Subtítulo
                                                        <span
                                                            class="text-gray-400 font-normal text-xs ml-1">(opcional)</span>
                                                    </label>
                                                    <input type="text" id="vision-subtitulo"
                                                        placeholder="Ej: Hacia dónde vamos"
                                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mv-vision-descripcion">
                                            <label class="block text-sm font-medium text-gray-700 mb-[6px]">
                                                Texto / Contenido <span class="text-red-400">*</span>
                                            </label>
                                            <textarea id="vision-texto" rows="5"
                                                placeholder="Ej: Ser el colegio profesional referente en el norte del país, reconocido por la defensa de la libertad de prensa..."
                                                class="w-full h-[135px] border border-gray-200 rounded-xl px-3 py-2.5 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors"></textarea>
                                        </div>
                                    </div>
                                    <!-- ── PANEL VALORES ── -->
                                    <div id="mv-panel-valores" class="mv-panel hidden space-y-4">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-purple-100 text-purple-600 shrink-0">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.518 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.518-4.674z" />
                                                </svg>
                                            </span>
                                            <p class="text-xs text-purple-700 font-medium">Principios que rigen al CPL —
                                                gestiona cada valor individualmente</p>
                                        </div>
                                        <!-- Barra superior: contador + botón agregar -->
                                        <div class="flex items-center justify-between">
                                            <p class="text-xs text-gray-400"><span id="mv-valores-count">0</span>
                                                valores registrados</p>
                                            <?php renderBotonTerciario([
                                                'id' => 'btnNuevoValor',
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'onclick' => 'mvAgregarValor()',
                                                'icon' => $basePath . '/assets/img/plus_app.svg',
                                                'slot' => 'Nuevo valor',
                                                'bgColor' => '#C90000',
                                                'textColor' => '#FFFFFF',
                                                'borderColor' => '#C90000',
                                                'hoverBgColor' => '#FFFFFF',
                                                'hoverTextColor' => '#C90000',
                                                'iconColor' => '#FFFFFF',
                                                'iconHoverColor' => '#C90000',
                                                'extraClass' => 'rounded-[1000px] h-[34px] px-[14px] text-[13px] font-semibold shrink-0',
                                            ]); ?>
                                        </div>
                                        <!-- Descripción general de los valores -->
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-[6px]">
                                                Descripción general
                                            </label>
                                            <textarea id="valores-descripcion" rows="3"
                                                placeholder="Ej: Los valores institucionales que guían el actuar del CPL son..."
                                                class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors"></textarea>
                                        </div>
                                        <!-- Tabla de valores -->
                                        <div class="rounded-xl border border-gray-200 overflow-hidden">
                                            <table class="w-full text-sm" id="mv-valores-tabla">
                                                <thead>
                                                    <tr class="bg-gray-50 border-b border-gray-100">
                                                        <th class="text-left px-4 py-3 text-xs font-medium text-gray-500"
                                                            style="width:60px">Imagen</th>
                                                        <th
                                                            class="text-left px-4 py-3 text-xs font-medium text-gray-500">
                                                            Título</th>
                                                        <th
                                                            class="text-left px-4 py-3 text-xs font-medium text-gray-500">
                                                            Descripción</th>
                                                        <th class="text-center px-4 py-3 text-xs font-medium text-gray-500"
                                                            style="width:70px">Orden</th>
                                                        <th class="px-4 py-3" style="width:90px"></th>
                                                    </tr>
                                                </thead>
                                                <tbody id="mv-valores-body"></tbody>
                                            </table>
                                            <!-- Estado vacío -->
                                            <div id="mv-valores-vacio"
                                                class="py-12  h-[240px] text-center text-gray-400">
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    class="w-10 h-10 mx-auto mb-3 text-gray-200" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.518 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.518-4.674z" />
                                                </svg>
                                                <p class="text-sm font-medium">Sin valores registrados</p>
                                                <p class="text-xs mt-1">Haz clic en "Nuevo valor" para agregar el
                                                    primero</p>
                                            </div>
                                        </div>
                                    </div><!-- /mv-panel-valores -->

                                </div><!-- /tipo-especial-body -->
                            </div><!-- /tipo-especial-card -->
                        </div><!-- /campos-mision -->

                        <!-- CONSEJO DIRECTIVO -->
                        <div id="campos-junta" class="hidden">
                            <div class="np-section-card">
                                <div class="np-section-header">
                                    <p class="np-section-title">Consejo Directivo</p>
                                    <p class="np-section-desc">Asocia el periodo y los miembros del consejo desde los colegiados registrados</p>
                                </div>

                                <!-- Periodo -->
                                <div class="grid grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label class="np-label">Periodo de gestión <span class="text-red-400">*</span></label>
                                        <select id="junta-periodo-id"
                                            class="w-full h-[42px] border border-gray-200 rounded-xl px-3 text-sm text-gray-700 focus:outline-none focus:border-[#C90000] focus:ring-2 focus:ring-[#C90000]/20">
                                            <option value="">Cargando periodos...</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Miembros -->
                                <div class="flex items-center justify-between mb-3">
                                    <p class="text-sm font-semibold text-gray-800">Miembros del consejo</p>
                                    <button type="button" onclick="agregarMiembroJunta()"
                                        style="display:inline-flex;align-items:center;gap:4px;font-size:13px;font-weight:600;color:#C90000;background:none;border:none;cursor:pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        Agregar miembro
                                    </button>
                                </div>
                                <div id="junta-miembros-lista" class="space-y-3"></div>
                            </div>
                        </div>

                        <!-- GALERÍA DE DECANOS -->
                        <div id="campos-galeria" class="hidden">
                            <div class="np-section-card">
                                <div class="np-section-header">
                                    <p class="np-section-title">Galería de Decanos</p>
                                    <p class="np-section-desc">Registra los decanos con sus periodos de gestión desde los colegiados</p>
                                </div>

                                <div class="flex items-center justify-between mb-3">
                                    <p class="text-sm font-semibold text-gray-800">Decanos</p>
                                    <button type="button" onclick="agregarDecano()"
                                        style="display:inline-flex;align-items:center;gap:4px;font-size:13px;font-weight:600;color:#C90000;background:none;border:none;cursor:pointer">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        Agregar decano
                                    </button>
                                </div>
                                <div id="galeria-decanos-lista" class="space-y-3"></div>
                            </div>
                        </div>

                        <!-- ORGANIGRAMA -->
                        <div id="campos-organigrama" class="tipo-campos-bloque hidden">
                            <div class="tipo-especial-card">
                                <div class="tipo-especial-header tipo-header-organigrama">
                                    <div class="tipo-especial-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="font-semibold text-base">Organigrama estructural</h2>
                                        <p class="text-xs opacity-80 mt-0.5">Imagen del organigrama institucional del
                                            CPL</p>
                                    </div>
                                </div>
                                <div class="tipo-especial-body">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Imagen del
                                            organigrama <span class="text-red-400">*</span></label>
                                        <div class="tipo-foto-wide tipo-foto-organigrama"
                                            onclick="triggerFotoUpload('foto-organigrama')">
                                            <input type="file" id="foto-organigrama" class="hidden" accept="image/*"
                                                onchange="previewFotoWide(this,'prev-organigrama-wide')">
                                            <div id="prev-organigrama-wide" class="foto-wide-placeholder">
                                                <div class="organigrama-icon-wrap">
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="w-10 h-10 text-slate-400" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="1.3">
                                                        <rect x="3" y="3" width="7" height="5" rx="1" />
                                                        <rect x="14" y="3" width="7" height="5" rx="1" />
                                                        <rect x="8" y="16" width="8" height="5" rx="1" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M6.5 8v3.5h11V8M12 11.5v4.5" />
                                                    </svg>
                                                </div>
                                                <p class="text-sm text-gray-400 mt-3">Arrastra o haz clic para subir el
                                                    organigrama</p>
                                                <p class="text-xs text-gray-300 mt-1">PNG, JPG — Recomendado alta
                                                    resolución</p>
                                                <span class="foto-upload-btn mt-3">Seleccionar imagen</span>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-400 mt-2">El título y descripción del organigrama se
                                            gestionan en la columna de la derecha.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- VIDEOS INSTITUCIONALES -->
                        <div id="campos-videos"
                            class="tipo-campos-bloque bg-white rounded-xl border border-gray-200 shadow-sm p-6 hidden">
                            <h2 class="font-semibold text-gray-800 text-base mb-1">Campos del tipo: <span
                                    class="text-primary">Videos Institucionales</span></h2>
                            <p class="text-xs text-gray-400 mb-5">Pega la URL del video o sube uno local.</p>
                            
                            <!-- Toggle de origen -->
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Método de origen</label>
                                <div class="flex gap-2">
                                    <button type="button" id="btn-video-tipo-url" onclick="setVideoTipo('url')" 
                                        class="flex-1 py-2 px-3 border rounded-xl text-sm font-medium transition-colors bg-[#C90000] text-white border-transparent">
                                        Enlace / URL
                                    </button>
                                    <button type="button" id="btn-video-tipo-file" onclick="setVideoTipo('file')" 
                                        class="flex-1 py-2 px-3 border rounded-xl text-sm font-medium transition-colors bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100">
                                        Subir archivo
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <!-- Opción 1: URL -->
                                <div id="video-url-container">
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">URL del video <span
                                            class="text-red-400">*</span></label>
                                    <div class="flex gap-2">
                                        <span
                                            class="inline-flex items-center px-3 rounded-l-xl border border-r-0 border-gray-200 bg-gray-50 text-gray-400">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z" />
                                            </svg>
                                        </span>
                                        <input type="text" id="inp-video-url"
                                            placeholder="https://youtube.com/watch?v=..."
                                            class="flex-1 border border-gray-200 rounded-r-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                    </div>
                                    <p class="text-[10px] text-gray-400 mt-1">YouTube, Vimeo, Drive — se guarda el enlace o ruta local.</p>
                                </div>

                                <!-- Opción 2: Subir archivo local -->
                                <div id="video-file-container" class="hidden">
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Archivo de video <span
                                            class="text-red-400">*</span></label>
                                    <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 flex flex-col items-center justify-center bg-gray-50 hover:bg-gray-100 transition-colors cursor-pointer relative" style="min-height: 120px;">
                                        <input type="file" id="inp-video-file" accept="video/mp4,video/webm,video/quicktime,video/ogg" class="absolute inset-0 opacity-0 cursor-pointer" onchange="handleVideoFileSelect(this)" />
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-400 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                        </svg>
                                        <span class="text-xs text-gray-600 font-medium" id="inp-video-file-label">Arrastra o selecciona un video</span>
                                        <span class="text-[10px] text-gray-400 mt-1">MP4, WEBM, MOV, OGG (máx. 100 MB)</span>
                                    </div>
                                    <!-- Progress Bar -->
                                    <div id="video-upload-progress-container" class="hidden mt-3">
                                        <div class="w-full bg-gray-200 rounded-full h-1.5 dark:bg-gray-700">
                                            <div id="video-upload-progress" class="bg-[#C90000] h-1.5 rounded-full" style="width: 0%"></div>
                                        </div>
                                        <span class="text-[10px] text-gray-500 mt-1 block" id="video-upload-progress-text">Subiendo: 0%</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-[6px]">Duración</label>
                                    <input type="text" id="inp-video-duracion" placeholder="Ej: 12:34"
                                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors" />
                                </div>
                                <!-- Preview del video -->
                                <div id="video-preview-wrap" class="hidden">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Vista previa</label>
                                    <div class="rounded-xl overflow-hidden border border-gray-200 relative bg-black"
                                        style="aspect-ratio:16/9" id="video-preview-container">
                                        <iframe id="video-preview-iframe" src="" class="w-full h-full hidden" frameborder="0"
                                            allowfullscreen></iframe>
                                        <video id="video-preview-player" src="" class="w-full h-full hidden" controls></video>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div><!-- /col-izquierda -->
                    <!-- COLUMNA DERECHA -->
                    <div class="w-72 shrink-0 space-y-4">
                        <!-- Publicacion -->
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                            <h2 class="font-semibold text-gray-800 text-base mb-4">Publicación</h2>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Estado</label>
                                <div id="cs-estado-pub" class="cselect"></div>
                            </div>
                            <div class="mb-4 hidden" id="bloque-fecha-programacion">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5" for="pub_fecha_pub">Fecha de programación <span class="text-red-400">*</span></label>
                                <input type="datetime-local" id="pub_fecha_pub" name="pub_fecha_pub"
                                    class="w-full h-[40px] border border-gray-200 rounded-xl px-3 text-sm text-gray-700 focus:outline-none focus:border-[#C90000] focus:ring-2 focus:ring-[#C90000]/20 transition-colors" />
                                <p class="text-[10px] text-gray-400 mt-1">Establece la fecha y hora futura en la que la publicación pasará automáticamente a estado "publicado".</p>
                            </div>
                            <div class="flex items-start gap-3 py-3 border-t border-gray-100">
                                <div class="flex-1">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-400"
                                            viewBox="0 0 24 24" fill="currentColor">
                                            <path
                                                d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                        </svg>
                                        <span class="text-sm font-medium text-gray-800">Destacado</span>
                                    </div>
                                    <p class="text-xs text-gray-400">Mostrar en el banner principal del inicio</p>
                                </div>
                                <label class="flex items-center cursor-pointer mt-0.5">
                                    <input type="checkbox" class="sr-only toggle-input" />
                                    <div
                                        class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200">
                                        <div
                                            class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200">
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="flex items-start gap-3 py-3 border-t border-gray-100">
                                <div class="flex-1">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-500"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10" />
                                            <line x1="2" y1="12" x2="22" y2="12" />
                                            <path
                                                d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z" />
                                        </svg>
                                        <span class="text-sm font-medium text-gray-800">Público</span>
                                    </div>
                                    <p class="text-xs text-gray-400">Visible para todos los visitantes</p>
                                </div>
                                <label class="flex items-center cursor-pointer mt-0.5">
                                    <input type="checkbox" checked class="sr-only toggle-input" />
                                    <div
                                        class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200">
                                        <div
                                            class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200">
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Etiquetas -->
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                            <h2 class="font-semibold text-gray-800 text-base mb-1">Etiquetas</h2>
                            <p class="text-xs text-gray-400 mb-3">Estandarización de etiquetas para organizar el
                                contenido</p>
                            <div id="cs-etiqueta" class="cselect mb-3"></div>
                            <div id="tags-container" class="flex flex-wrap gap-2 mb-3">
                                <span class="tag-item">CPL <button onclick="quitarTag(this)">×</button></span>
                                <span class="tag-item">Institucional <button onclick="quitarTag(this)">×</button></span>
                            </div>
                            <div class="relative">
                                <input type="text" id="nueva-etiqueta" placeholder="Agregar nueva etiqueta"
                                    class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm pr-9 focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000] transition-colors"
                                    onkeydown="if(event.key==='Enter'){agregarTag()}" />
                                <button onclick="agregarTag()"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div id="contenedor-campos-derecha" class="campos-derecha">

                        </div>
                        <!-- tipos xxx -->
                        <!-- tipos xxx -->
                        <div class="mv-actions-card">
                            <!-- Acciones -->
                            <div class="flex gap-3">
                                <button type="button"
                                    class="flex-1 flex items-center justify-center gap-2 h-11 px-4 rounded-xl bg-gray-100 text-gray-700 font-medium text-sm border border-transparent hover:bg-gray-200 transition-colors"
                                    onclick="if (typeof window.__adminMarkInternalNavigation === 'function') window.__adminMarkInternalNavigation(); window.location.href='<?php echo INTRANET_BASE; ?>/publicaciones'">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                    Cancelar
                                </button>
                                <button type="button" id="btn-guardar-pub"
                                    class="flex-1 flex items-center justify-center gap-2 h-11 px-4 rounded-xl bg-[#C90000] text-white font-medium text-sm border border-transparent hover:bg-red-700 transition-colors">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                    <span>Guardar</span>
                                </button>
                            </div>
                        </div>
                    </div><!-- /col-derecha -->
                </div>
            </main>
        </section>
    </div>

    <!-- MODAL: NUEVO / EDITAR VALOR INSTITUCIONAL
     Clase mv-modal-overlay (definida en public.css) para el overlay=========== -->
    <div id="mv-modal-valor" class="mv-modal-overlay" onclick="mvCerrarModalFuera(event)">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 relative overflow-hidden">
            <button onclick="mvCerrarModal()"
                style="position:absolute;top:16px;right:16px;background:none;border:none;cursor:pointer;color:#9ca3af;padding:4px;"
                onmouseover="this.style.color='#374151'" onmouseout="this.style.color='#9ca3af'">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
            <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                <h2 class="text-base font-bold text-gray-900" id="mv-modal-titulo">Nuevo valor</h2>
                <p class="text-xs text-gray-400 mt-0.5">Agrega un principio institucional del CPL</p>
            </div>
            <input type="hidden" id="mv-edit-idx" value="-1" />
            <div class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-[8px]">
                        Imagen / ícono
                        <span class="text-gray-400 font-normal text-xs ml-1">(opcional)</span>
                    </label>
                    <div id="mv-img-preview" class="mv-img-preview-wrap" onclick="mvTriggerImgUpload()">
                        <div class="mv-img-placeholder">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" style="color:#d1d5db" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <circle cx="8.5" cy="8.5" r="1.5" />
                                <polyline points="21 15 16 10 5 21" />
                            </svg>
                            <span style="font-size:11px;color:#9ca3af">Clic para subir imagen</span>
                            <span style="font-size:10px;color:#d1d5db">PNG, JPG, SVG · opcional</span>
                        </div>
                    </div>
                    <input type="file" id="mv-val-img-input" class="hidden" accept="image/*"
                        onchange="mvPreviewImg(this)" />
                    <p class="text-xs text-gray-400 mt-1">Puede ser un ícono, logo o imagen representativa del valor.
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-[8px]">Título <span
                            class="text-red-400">*</span></label>
                    <input type="text" id="mv-val-titulo" placeholder="Ej: Ética"
                        style="width:100%;height:40px;padding:6px 12px;border-radius:10px;border:1px solid #e5e7eb;font-size:13px;outline:none;transition:border-color .15s,box-shadow .15s;font-family:inherit"
                        onfocus="this.style.borderColor='#0088ff';this.style.boxShadow='0 0 0 3px rgba(0,136,255,.12)'"
                        onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none'" />
                    <p id="mv-err-titulo" class="text-xs text-red-500 mt-1 hidden">Campo requerido</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-[8px]">Descripción</label>
                    <textarea id="mv-val-desc" rows="3"
                        placeholder="Ej: Actuamos con integridad y transparencia en todas nuestras decisiones..."
                        style="width:100%;padding:12px;border-radius:12px;border:1px solid #e5e7eb;font-size:13px;resize:none;outline:none;font-family:inherit;transition:border-color .15s,box-shadow .15s"
                        onfocus="this.style.borderColor='#0088ff';this.style.boxShadow='0 0 0 3px rgba(0,136,255,.12)'"
                        onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none'"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-[8px]">Orden de visualización</label>
                    <input type="number" id="mv-val-orden" value="1" min="1"
                        style="width:100%;height:40px;padding:6px 12px;border-radius:10px;border:1px solid #e5e7eb;font-size:13px;outline:none;transition:border-color .15s,box-shadow .15s;font-family:inherit"
                        onfocus="this.style.borderColor='#0088ff';this.style.boxShadow='0 0 0 3px rgba(0,136,255,.12)'"
                        onblur="this.style.borderColor='#e5e7eb';this.style.boxShadow='none'" />
                </div>
            </div>
            <div class="px-6 pb-6 pt-4 border-t border-gray-100 flex justify-end gap-3 bg-gray-50">
                <button type="button" onclick="mvCerrarModal()"
                    class="px-4 h-[38px] rounded-xl text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition-colors cursor-pointer">
                    Cancelar
                </button>
                <button type="button" onclick="mvGuardarValor()"
                    class="px-4 h-[38px] rounded-xl text-sm font-medium text-white bg-[#C90000] hover:bg-[#b00000] transition-colors cursor-pointer flex items-center gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/xl" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Aceptar
                </button>
            </div>
        </div>
    </div>
    <!-- MODAL: SUBIR ARCHIVO -->
    <div id="modal-subir" class="modal-upload-overlay" onclick="cerrarModalSubirFuera(event)">
        <div class="modal-upload-box">
            <div class="modal-upload-header">
                <h3 class="text-base font-semibold text-gray-900">Subir archivos</h3>
                <button onclick="cerrarModalSubir()" class="modal-close-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="modal-upload-tabs">
                <button class="modal-tab active" onclick="cambiarTab('computadora', this)">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2" />
                        <path stroke-linecap="round" d="M8 21h8M12 17v4" />
                    </svg>
                    Mi computadora
                </button>
                <button class="modal-tab" onclick="cambiarTab('multimedia', this)">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2" />
                        <circle cx="8.5" cy="8.5" r="1.5" />
                        <polyline points="21 15 16 10 5 21" />
                    </svg>
                    Mi multimedia
                </button>
            </div>
            <div id="tab-computadora" class="modal-tab-content">
                <div id="modal-drop-zone" class="modal-drop-area"
                    ondragover="event.preventDefault(); this.classList.add('dragging')"
                    ondragleave="this.classList.remove('dragging')" ondrop="handleModalDrop(event)"
                    onclick="document.getElementById('file-input-modal').click()">
                    <div class="upload-state" id="upload-state-default">
                        <div class="modal-upload-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-blue-400" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <div class="upload-sparkles"><span>✦</span><span>✦</span></div>
                        </div>
                        <p class="text-sm font-medium text-blue-500 mt-2">Selecciona o arrastra tu archivo</p>
                        <p class="text-xs text-gray-400 mt-1">PDF, JPG, PNG o video (MP4, WEBM, MOV) · máx. 100 MB cada archivo</p>
                    </div>
                    <div class="upload-state hidden" id="upload-state-loading">
                        <div class="upload-loading-ring"></div>
                        <p class="text-sm font-medium text-blue-500 mt-3" id="upload-filename-loading">archivo.pdf</p>
                        <p class="text-xs text-blue-400 font-semibold tracking-wide mt-1">CARGANDO</p>
                    </div>
                    <div class="upload-state hidden" id="upload-state-success">
                        <div class="upload-success-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-white" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <p class="text-sm font-medium text-gray-700 mt-3" id="upload-filename-success">archivo.pdf</p>
                        <p class="text-xs text-green-500 font-semibold tracking-wide mt-1">CARGADO CORRECTAMENTE</p>
                    </div>
                    <div class="upload-state hidden" id="upload-state-error">
                        <div class="upload-error-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-amber-600" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-red-500 mt-3">ERROR AL CARGAR EL ARCHIVO</p>
                        <p class="text-xs text-gray-400 mt-1" id="upload-error-msg">Revise el formato de su archivo</p>
                    </div>
                </div>
                <input type="file" id="file-input-modal" class="hidden" multiple accept=".pdf,.jpg,.jpeg,.png,.mp4,.webm,.mov" onchange="handleFileInputChange(this)" />
            </div>
            <div id="tab-multimedia" class="modal-tab-content hidden">
                <div class="relative mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                    </svg>
                    <input type="text" id="multimedia-search" oninput="filtrarMultimedia()"
                        placeholder="Buscar en multimedia..."
                        class="w-full pl-9 pr-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-2 focus:ring-[#C90000]/20 focus:border-[#C90000]" />
                </div>
                <div class="flex items-center gap-2 mb-4 flex-wrap">
                    <button onclick="filtrarTipoMedia(this, '')" class="media-filter-chip active">Todos</button>
                    <button onclick="filtrarTipoMedia(this, 'img')" class="media-filter-chip">Imágenes</button>
                    <button onclick="filtrarTipoMedia(this, 'vid')" class="media-filter-chip">Videos</button>
                    <button onclick="filtrarTipoMedia(this, 'doc')" class="media-filter-chip">Documentos</button>
                </div>
                <div id="multimedia-grid" class="modal-media-grid">
                    <div id="multimedia-loading" class="py-8 text-center text-gray-400 text-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 mx-auto mb-2 animate-spin text-blue-400"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Cargando multimedia...
                    </div>
                </div>
                <p id="multimedia-sel-count" class="text-xs text-gray-400 mt-3 hidden"></p>
            </div>
            <div class="modal-upload-footer">
                <?php renderBotonSecundario([
                    'id' => 'btn-modal-cancelar',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Cancelar',
                    'onclick' => 'cerrarModalSubir()',
                    'bgColor' => '#8E8E93',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#8E8E93',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#8E8E93',
                    'extraClass' => 'btn-modal-cancel h-[44px] px-[20px] rounded-[10px] text-[14px] font-medium justify-center',
                ]); ?>

                <?php renderBotonSecundario([
                    'id' => 'btn-modal-confirmar',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Agregar',
                    'onclick' => 'confirmarArchivos()',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'extraClass' => 'btn-modal-confirm h-[44px] px-[22px] rounded-[10px] text-[14px] font-medium justify-center',
                ]); ?>
            </div>
        </div>
    </div>
    <script>window.APP_BASE = '<?php echo rtrim(INTRANET_BASE, '/'); ?>';</script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/contenido/contenido.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/contenido/nueva_publicacion_api.js') ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('btnNuevoValor');

            if (btn) {
                btn.style.setProperty('font-size', '14px', 'important');
            }

            // Auto-detectar video local al cargar para edición
            setTimeout(() => {
                const urlInput = document.getElementById('inp-video-url');
                if (urlInput && urlInput.value) {
                    const val = urlInput.value.toLowerCase();
                    if (val.includes('/uploads/') || val.includes('.mp4') || val.includes('.webm') || val.includes('.mov') || val.includes('.ogg')) {
                        setVideoTipo('file');
                        const label = document.getElementById('inp-video-file-label');
                        if (label) label.textContent = 'Archivo actual: ' + urlInput.value.split('/').pop();
                        // Disparar evento de preview
                        urlInput.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                }
            }, 600);
        });

        function setVideoTipo(tipo) {
            const btnUrl = document.getElementById('btn-video-tipo-url');
            const btnFile = document.getElementById('btn-video-tipo-file');
            const urlContainer = document.getElementById('video-url-container');
            const fileContainer = document.getElementById('video-file-container');

            if (!btnUrl || !btnFile || !urlContainer || !fileContainer) return;

            if (tipo === 'url') {
                btnUrl.className = "flex-1 py-2 px-3 border rounded-xl text-sm font-medium transition-colors bg-[#C90000] text-white border-transparent";
                btnFile.className = "flex-1 py-2 px-3 border rounded-xl text-sm font-medium transition-colors bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100";
                urlContainer.classList.remove('hidden');
                fileContainer.classList.add('hidden');
            } else {
                btnFile.className = "flex-1 py-2 px-3 border rounded-xl text-sm font-medium transition-colors bg-[#C90000] text-white border-transparent";
                btnUrl.className = "flex-1 py-2 px-3 border rounded-xl text-sm font-medium transition-colors bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100";
                urlContainer.classList.add('hidden');
                fileContainer.classList.remove('hidden');
            }
        }

        function handleVideoFileSelect(input) {
            const file = input.files[0];
            if (!file) return;

            // Validar tamaño (máximo 5 GB)
            const maxSize = 5120 * 1024 * 1024; // 5 GB
            if (file.size > maxSize) {
                if (typeof mostrarToast === "function") {
                    mostrarToast('El archivo supera el máximo permitido de 100 MB.', 'danger');
                } else {
                    alert('El archivo supera el máximo permitido de 100 MB.');
                }
                input.value = '';
                return;
            }

            const label = document.getElementById('inp-video-file-label');
            const progressContainer = document.getElementById('video-upload-progress-container');
            const progressBar = document.getElementById('video-upload-progress');
            const progressText = document.getElementById('video-upload-progress-text');
            const urlInput = document.getElementById('inp-video-url');

            if (label) label.textContent = 'Subiendo: ' + file.name;
            if (progressContainer) progressContainer.classList.remove('hidden');

            const fd = new FormData();
            fd.append('archivo', file);

            const xhr = new XMLHttpRequest();
            xhr.open('POST', `${window.basePath}/api/portalweb/contenido/multimedia?action=subir`, true);

            xhr.upload.onprogress = function(e) {
                if (e.lengthComputable) {
                    const percent = Math.round((e.loaded / e.total) * 100);
                    if (progressBar) progressBar.style.width = percent + '%';
                    if (progressText) progressText.textContent = 'Subiendo: ' + percent + '%';
                }
            };

            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        const res = JSON.parse(xhr.responseText);
                        if (res.ok) {
                            if (typeof mostrarToast === "function") {
                                mostrarToast('Video subido correctamente ✓', 'success');
                            }
                            if (label) label.textContent = 'Video cargado: ' + file.name;
                            if (urlInput) {
                                urlInput.value = res.ruta;
                                // Disparar evento input para actualizar la vista previa
                                urlInput.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        } else {
                            if (typeof mostrarToast === "function") {
                                mostrarToast('Error al subir video: ' + res.msg, 'danger');
                            }
                            if (label) label.textContent = 'Error al subir';
                        }
                    } catch (err) {
                        if (typeof mostrarToast === "function") {
                            mostrarToast('Error al procesar respuesta del servidor.', 'danger');
                        }
                        if (label) label.textContent = 'Error';
                    }
                } else {
                    if (typeof mostrarToast === "function") {
                        mostrarToast('Error de conexión con el servidor.', 'danger');
                    }
                    if (label) label.textContent = 'Error';
                }
                if (progressContainer) progressContainer.classList.add('hidden');
            };

            xhr.send(fd);
        }
    </script>
</body>

</html>
