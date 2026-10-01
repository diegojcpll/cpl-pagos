<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
requireLogin('/login_admin.php');
$currentSection = 'contenido';
$currentSubsection = 'documentos';
require_once __DIR__ . '/../../includes/public/components/render-components.php';

// Permisos
$canViewDocumento = hasPermission('documentos', 'view');
$canCreateDocumento = hasPermission('documentos', 'create');
$canEditDocumento = hasPermission('documentos', 'edit');
$canDeleteDocumento = hasPermission('documentos', 'delete');
$canDownloadDocumento = hasPermission('documentos', 'download');
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentos Institucionales</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../../assets/css/documentos.css?v=<?php echo time(); ?>">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0088ff',
                        'primary-hover': '#0067c2'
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
                    <a href="#">Contenido</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Documentos</span>
                </nav>

                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="text-[32px] font-bold text-gray-900">Documentos institucionales</h1>
                        <p class="text-sm text-gray-500 mt-1">Gestiona los documentos oficiales del portal: estatutos,
                            reglamentos, actas y formatos descargables.</p>
                    </div>
                    <div class="shrink-0">
                        <?php if ($canCreateDocumento): ?>
                            <?php renderBotonPrincipal([
                                'id'             => 'btnNuevoDocumento',
                                'tag'            => 'button',
                                'type'           => 'button',
                                'onclick'        => 'abrirModal()',
                                'icon'           => $basePath . '/assets/img/plus_app.svg',
                                'slot'           => 'Nuevo documento',
                                'bgColor'        => '#C90000',
                                'textColor'      => '#FFFFFF',
                                'borderColor'    => '#C90000',
                                'hoverBgColor'   => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'iconColor'      => '#FFFFFF',
                                'iconHoverColor' => '#C90000',
                                'extraClass'     => 'rounded-[8px] doc-btn-primary--filter',
                            ]); ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ===== CHIPS DE CATEGORÍA ===== -->
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm px-4 py-3 mb-4">
                    <div class="flex items-center gap-2 flex-wrap">

                        <!-- Todas -->
                        <button class="cat-chip active" onclick="filtrarCategoria(this, '')" data-cat="">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16m-7 6h7"/>
                            </svg>
                            Todas
                        </button>

                        <!-- Normativa -->
                        <button class="cat-chip" onclick="filtrarCategoria(this, 'Normativa')" data-cat="Normativa">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            Normativa
                        </button>

                        <!-- Actas -->
                        <button class="cat-chip" onclick="filtrarCategoria(this, 'Actas')" data-cat="Actas">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            Actas
                        </button>

                        <!-- Formatos -->
                        <button class="cat-chip" onclick="filtrarCategoria(this, 'Formatos')" data-cat="Formatos">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                            </svg>
                            Formatos
                        </button>

                        <!-- Memorias -->
                        <button class="cat-chip" onclick="filtrarCategoria(this, 'Memorias')" data-cat="Memorias">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            Memorias
                        </button>

                        <!-- Convenios -->
                        <button class="cat-chip" onclick="filtrarCategoria(this, 'Convenios')" data-cat="Convenios">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Convenios
                        </button>

                        <!-- Estatutos — ícono de balanza/justicia -->
                        <button class="cat-chip cat-chip--estatutos" onclick="filtrarCategoria(this, 'Estatutos')" data-cat="Estatutos">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l9-3 9 3M3 6v12l9 3m-9-15l9 3m9-3v12l-9 3m9-15l-9 3M12 9v12"/>
                            </svg>
                            Estatutos
                        </button>

                        <!-- Sesión — ícono de personas/reunión -->
                        <button class="cat-chip cat-chip--sesion" onclick="filtrarCategoria(this, 'Sesion')" data-cat="Sesion">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            Sesión
                        </button>

                        <!-- Tribunal — ícono de tribunal/justicia -->
                        <button class="cat-chip cat-chip--tribunal" onclick="filtrarCategoria(this, 'Tribunal')" data-cat="Tribunal">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-5 0h5"/>
                            </svg>
                            Tribunal
                        </button>

                    </div>
                </div>

                <!-- ===== TABLA DOCUMENTOS ===== -->
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 gap-3">
                        <div>
                            <h3 class="font-semibold text-gray-800 text-sm">Documentos</h3>
                            <p class="text-xs text-gray-400">Todos los documentos del repositorio</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="doc-search-wrap">
                                <input type="text" id="doc-search" oninput="buscarDocumentos()"
                                    placeholder="Buscar documento..." class="doc-search-input" style="width:220px"/>
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"/>
                                    <path stroke-linecap="round" d="M21 21l-4.35-4.35"/>
                                </svg>
                            </div>
                            <button id="btn-orden" onclick="toggleOrden()" class="doc-orden-btn">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18M7 12h10M11 20h2"/>
                                </svg>
                                <span id="orden-label">A–Z</span>
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm" id="docs-table">
                            <thead>
                                <tr class="border-b border-gray-100">
                                    <th class="text-left px-5 py-3 text-gray-500 font-medium text-xs">Documento</th>
                                    <th class="text-center px-3 py-3 text-gray-500 font-medium text-xs">Categoría</th>
                                    <th class="text-center px-3 py-3 text-gray-500 font-medium text-xs">Páginas</th>
                                    <th class="text-center px-3 py-3 text-gray-500 font-medium text-xs">Descargas</th>
                                    <th class="text-center px-3 py-3 text-gray-500 font-medium text-xs">Estado</th>
                                    <th class="px-3 py-3"></th>
                                </tr>
                            </thead>
                            <tbody id="docs-tbody">
                                <tr>
                                    <td colspan="6" style="padding:40px;text-align:center;color:#9ca3af;font-size:13px">Cargando...</td>
                                </tr>
                            </tbody>
                        </table>

                        <div id="docs-empty" class="hidden py-14 text-center text-gray-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto mb-3 text-gray-200"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <p class="text-sm font-medium">Sin resultados</p>
                            <p class="text-xs mt-1">Intenta con otra búsqueda o categoría</p>
                        </div>
                    </div>
                </div>

            </main>
        </section>
    </div>


    <!-- ===== MODAL: Crear / Editar Documento ===== -->
    <div id="modal-doc" class="doc-modal-overlay" onclick="cerrarModalFuera(event)">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-y-auto"
            style="max-height:90vh;position:relative" id="modal-doc-box">

            <button onclick="cerrarModal()"
                class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 z-10"
                style="background:none;border:none;cursor:pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                <h2 class="text-lg font-bold text-gray-900" id="modal-doc-titulo">Crear documento</h2>
                <p class="text-sm text-gray-400 mt-0.5" id="modal-doc-subtitulo">Agrega un nuevo documento al
                    repositorio institucional</p>
            </div>

            <div class="px-6 py-5 space-y-4">

                <div>
                    <label class="doc-label">Nombre del documento</label>
                    <?php renderInputPrincipal([
                        'type'        => 'text',
                        'name'        => 'nombre_documento',
                        'id'          => 'modal-nombre-doc',
                        'placeholder' => 'Ej: Estatuto del CPL',
                        'textColor'   => '#374151',
                    ]); ?>
                </div>

                <div>
                    <label class="doc-label">Descripción</label>
                    <?php renderInputPrincipal([
                        'tag'         => 'textarea',
                        'name'        => 'descripcion_documento',
                        'id'          => 'modal-desc-doc',
                        'placeholder' => 'Breve descripción del documento',
                        'textColor'   => '#374151',
                        'attributes'  => ['rows' => '3'],
                    ]); ?>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="doc-label">Categoría</label>
                        <?php renderSelectPrincipal([
                            'id'         => 'modal-cat-doc',
                            'name'       => 'categoria_documento',
                            'selected'   => 'Normativa',
                            'options'    => [
                                'Normativa' => 'Normativa',
                                'Actas'     => 'Actas',
                                'Formatos'  => 'Formatos',
                                'Memorias'  => 'Memorias',
                                'Convenios' => 'Convenios',
                                'Estatutos' => 'Estatutos',
                                'Sesion'    => 'Sesión',
                                'Tribunal'  => 'Tribunal',
                                'Otros'     => 'Otros',
                            ],
                            'textColor'  => '#374151',
                            'extraClass' => 'w-full',
                        ]); ?>
                    </div>
                    <div>
                        <label class="doc-label">Orden de visualización</label>
                        <?php renderInputPrincipal([
                            'type'       => 'number',
                            'name'       => 'orden_documento',
                            'id'         => 'modal-orden-doc',
                            'inputValue' => '1',
                            'textColor'  => '#374151',
                            'attributes' => ['min' => '1'],
                        ]); ?>
                    </div>
                </div>

                <!-- Zona upload -->
                <div id="modal-upload-section">
                    <label class="doc-label">Archivo PDF</label>
                    <div class="upload-zone-doc" onclick="document.getElementById('pdf-input').click()">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 text-blue-300" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                        </svg>
                        <p class="text-sm font-medium text-blue-500">Seleccionar o arrastrar archivo PDF</p>
                        <p class="text-xs text-gray-400">PDF · máx. 50 MB</p>
                        <input type="file" id="pdf-input" accept=".pdf" class="hidden"
                            onclick="event.stopPropagation()"/>
                    </div>
                </div>

                <div class="space-y-3 pt-1">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-gray-700">Publicar documento</p>
                            <p class="text-xs text-gray-400">Debe estar activo para mostrarse en el portal publico.</p>
                        </div>
                        <input type="checkbox" id="modal-doc-publicar" checked class="sr-only toggle-input" />
                        <label for="modal-doc-publicar"
                            class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200 shrink-0 cursor-pointer">
                            <span class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200"></span>
                        </label>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-gray-700">Permitir descarga</p>
                            <p class="text-xs text-gray-400">Muestra el boton de descarga junto al PDF.</p>
                        </div>
                        <input type="checkbox" id="modal-doc-descarga" checked class="sr-only toggle-input" />
                        <label for="modal-doc-descarga"
                            class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200 shrink-0 cursor-pointer">
                            <span class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200"></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-6 pb-6 flex justify-end gap-3 pt-2">
                <?php renderBotonSecundario([
                    'id'             => 'btnCancelarDocumento',
                    'tag'            => 'button',
                    'type'           => 'button',
                    'slot'           => 'X Cancelar',
                    'onclick'        => 'cerrarModal()',
                    'bgColor'        => '#858585',
                    'textColor'      => '#FFFFFF',
                    'borderColor'    => '#858585',
                    'hoverBgColor'   => '#FFFFFF',
                    'hoverTextColor' => '#858585',
                    'extraClass'     => 'h-[42px] px-5 rounded-[8px] text-[14px] font-semibold justify-center',
                ]); ?>
                <?php renderBotonSecundario([
                    'id'             => 'modal-doc-btn-guardar',
                    'tag'            => 'button',
                    'type'           => 'button',
                    'slot'           => '✓ Aceptar',
                    'onclick'        => 'guardarDocumento()',
                    'bgColor'        => '#C90000',
                    'textColor'      => '#FFFFFF',
                    'borderColor'    => '#C90000',
                    'hoverBgColor'   => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'extraClass'     => 'h-[42px] px-[18px] rounded-[8px] text-[14px] font-semibold justify-center',
                ]); ?>
            </div>
        </div>
    </div>

    <!-- Script cselect inline (si tu renderSelectPrincipal genera un cselect custom) -->
    <script>
        function toggleCselect(id) {
            const dropdown = document.getElementById('csel-cat-dropdown');
            const arrow    = document.getElementById('csel-cat-arrow');
            const btn      = document.getElementById('csel-cat-btn');
            if (!dropdown) return;
            const isOpen = dropdown.style.display === 'block';
            if (isOpen) {
                dropdown.style.display = 'none';
                if (arrow) arrow.style.transform = 'rotate(0deg)';
                if (btn) { btn.style.borderColor = '#e5e7eb'; btn.style.boxShadow = 'none'; btn.style.borderBottomLeftRadius = '12px'; btn.style.borderBottomRightRadius = '12px'; }
            } else {
                dropdown.style.display = 'block';
                if (arrow) arrow.style.transform = 'rotate(180deg)';
                if (btn) { btn.style.borderColor = '#0088ff'; btn.style.boxShadow = '0 0 0 3px rgba(0,136,255,.12)'; btn.style.borderBottomLeftRadius = '0'; btn.style.borderBottomRightRadius = '0'; }
            }
        }

        function setCselect(id, val, optEl) {
            const valSpan = document.getElementById('csel-cat-val');
            if (valSpan) valSpan.textContent = val;
            document.querySelectorAll('#csel-cat-dropdown div').forEach(o => {
                o.classList.remove('selected');
                o.style.background  = '#fff';
                o.style.color       = '#374151';
                o.style.fontWeight  = '400';
            });
            optEl.classList.add('selected');
            optEl.style.background  = '#eff6ff';
            optEl.style.color       = '#C90000';
            optEl.style.fontWeight  = '500';
            const dropdown = document.getElementById('csel-cat-dropdown');
            if (dropdown) dropdown.style.display = 'none';
            const arrow = document.getElementById('csel-cat-arrow');
            if (arrow) arrow.style.transform = 'rotate(0deg)';
            const btn = document.getElementById('csel-cat-btn');
            if (btn) { btn.style.borderColor = '#e5e7eb'; btn.style.boxShadow = 'none'; btn.style.borderBottomLeftRadius = '12px'; btn.style.borderBottomRightRadius = '12px'; }
            const hidden = document.getElementById('modal-cat-doc');
            if (hidden) hidden.value = val;
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('#csel-cat') && !e.target.closest('#csel-cat-btn')) {
                const dropdown = document.getElementById('csel-cat-dropdown');
                if (dropdown && dropdown.style.display === 'block') {
                    dropdown.style.display = 'none';
                    const arrow = document.getElementById('csel-cat-arrow');
                    if (arrow) arrow.style.transform = 'rotate(0deg)';
                    const btn = document.getElementById('csel-cat-btn');
                    if (btn) { btn.style.borderColor = '#e5e7eb'; btn.style.boxShadow = 'none'; btn.style.borderBottomLeftRadius = '12px'; btn.style.borderBottomRightRadius = '12px'; }
                }
        }
        });
    </script>

    <!-- MODAL ELIMINAR DOCUMENTO -->
    <div id="modal-eliminar-doc" class="modal-overlay hidden fixed inset-0 bg-black/40 z-[999] flex items-center justify-center p-4" onclick="if(event.target===this)docCerrarEliminar()">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6 relative">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-gray-900">Eliminar documento</h3>
                    <p class="text-sm text-gray-500">¿Estás seguro?</p>
                </div>
            </div>
            <p class="text-sm text-gray-500 mb-5">Esta acción eliminará permanentemente el documento y su archivo adjunto.</p>
            <div class="flex justify-end gap-3">
                <button onclick="docCerrarEliminar()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                    Cancelar
                </button>
                <button id="btn-confirmar-eliminar-doc"
                    class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors">
                    Eliminar
                </button>
            </div>
        </div>
    </div>

    <script src="<?php echo BASE_PATH; ?>/assets/js/admin-menu.js"></script>
    <!-- <script>
        // Inyectar BASE_PATH para documentos.js
        const BASE_PATH = '<php echo $jsBasePath; ?>';
    </script> -->

    <script>
        // Permisos para documentos
        const PERMISOS_DOCUMENTOS = {
            view: <?php echo json_encode($canViewDocumento); ?>,
            create: <?php echo json_encode($canCreateDocumento); ?>,
            edit: <?php echo json_encode($canEditDocumento); ?>,
            delete: <?php echo json_encode($canDeleteDocumento); ?>,
            download: <?php echo json_encode($canDownloadDocumento); ?>
        };
    </script>
    
    <script src="../../assets/js/documentos.js?v=<?php echo time(); ?>"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('btnNuevoDocumento');
            if (!btn) return;
            btn.style.setProperty('height',          '44px',        'important');
            btn.style.setProperty('min-height',      '44px',        'important');
            btn.style.setProperty('max-height',      '44px',        'important');
            btn.style.setProperty('padding-top',     '0',           'important');
            btn.style.setProperty('padding-bottom',  '0',           'important');
            btn.style.setProperty('font-size',       '16px',        'important');
            btn.style.setProperty('font-weight',     '450',         'important');
            btn.style.setProperty('display',         'inline-flex', 'important');
            btn.style.setProperty('align-items',     'center',      'important');
            btn.style.setProperty('justify-content', 'center',      'important');
        });
    </script>
</body>
</html>
