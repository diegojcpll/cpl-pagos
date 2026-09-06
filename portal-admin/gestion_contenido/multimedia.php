<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
requireLogin('/login_admin.php');
requirePermission('multimedia', 'view');
$canDeleteMultimedia = hasPermission('multimedia', 'delete');
$currentSection = 'contenido';
$currentSubsection = 'multimedia';

$pageTitle = 'Biblioteca multimedia';
$adminHead = __DIR__ . '/../partials/admin_head.php';

?>

<!DOCTYPE html>
<html lang="es">

<?php require_once $adminHead; ?>

<script>
    window.multimediaPermissions = {
        canDelete: <?php echo $canDeleteMultimedia ? 'true' : 'false'; ?>
    };
</script>

<script>
    // Esta página necesita el color "primary" (usado por text-primary
    // en el modal de detalle y el enlace a la publicación vinculada).
    tailwind.config = { theme: { extend: { colors: { primary: '#0088FF', 'primary-hover': '#1a54c0' } } } }
</script>

<style>
        .view-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #9ca3af;
            cursor: pointer;
            transition: all .15s
        }

        .view-btn.active {
            border-color: #d1d5db;
            color: #0088FF
        }

        .media-card {
            border-radius: 12px;
            border: 1.5px solid #e5e7eb;
            background: #fff;
            overflow: visible;
            cursor: pointer;
            transition: box-shadow .15s, border-color .15s;
            position: relative
        }

        .media-card:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
            border-color: #d1d5db
        }

        .media-card.selected {
            border-color: #C90000;
            box-shadow: 0 0 0 3px rgba(0, 136, 255, .15)
        }

        .media-card-grid {
            border-radius: 12px;
            border: 1.5px solid #e5e7eb;
            background: #fff;
            overflow: hidden;
            cursor: default;
            transition: box-shadow .15s, border-color .15s, background-color .15s;
            position: relative
        }

        .media-card-grid:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
            border-color: #d1d5db
        }

        .media-card-grid.selected {
            border-color: #C90000;
            box-shadow: 0 0 0 3px rgba(201, 0, 0, .15);
            background-color: #fef2f2
        }

        .media-card-grid .media-card-chk {
            position: absolute;
            top: 0.75rem;
            left: 0.75rem;
            width: 1.15rem;
            height: 1.15rem;
            z-index: 10;
            border: 2px solid #ffffff;
            border-radius: 0.45rem;
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .media-card-grid.selected .media-card-chk {
            opacity: 1;
        }

        .media-thumb {
            width: 100%;
            aspect-ratio: 1/1;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            position: relative;
            overflow: hidden;
            border-radius: 10px 10px 0 0
        }

        .media-thumb.img-green {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0)
        }

        .media-thumb.img-blue {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe)
        }

        .media-thumb.img-gray {
            background: #f3f4f6
        }

        .tag-chip {
            display: inline-flex;
            align-items: center;
            font-size: 13px;
            padding: 3px 9px;
            border-radius: 999px;
            background: #e5e7eb;
            color: #374151;
            font-weight: 500;
            cursor: pointer;
            transition: all .15s;
            border: 1.5px solid transparent
        }



        .tag-chip.active {
            background: #C90000;
            color: #fff;
            border-color: #C90000;
        }

        .tag-chip.active svg {
            color: #fff;
        }

        .tag-chip:hover {
            background: #f3f4f6;
            border-color: #C90000;
            color: #C90000;
        }

        .tag-chip:hover svg {
            color: #C90000;
        }


        .usado-badge {
            background: #f3f4f6;
            color: #6b7280;
            font-size: 11px;
            padding: 3px 9px;
            border-radius: 6px;
            white-space: nowrap;
            font-weight: 500
        }

        .list-row:hover {
            background: #f9fafb
        }

        .list-row.selected {
            background: #eff6ff
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 1.8rem;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .15);
            min-width: 160px;
            z-index: 9999;
            list-style: none;
            padding: 6px;
            margin: 0
        }

        .dropdown-menu.open {
            display: block
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 7px;
            font-size: 13px;
            color: #374151;
            cursor: pointer;
            transition: background .12s;
            white-space: nowrap
        }

        .dropdown-item:hover {
            background: #f3f4f6
        }

        .dropdown-item.danger {
            color: #dc2626
        }

        .dropdown-item.danger:hover {
            background: #fee2e2
        }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .4);
            z-index: 50;
            align-items: center;
            justify-content: center
        }

        .modal-overlay.active {
            display: flex
        }

        .btn-sm {
            border: 1px solid #e5e7eb;
            background: #fff;
            border-radius: 9999px;
            padding: 5px 12px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            color: #374151;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: background .12s;
            white-space: nowrap
        }

        .btn-sm:hover {
            background: #f3f4f6
        }

        .btn-sm-danger {
            border-color: #fca5a5;
            color: #dc2626
        }

        .btn-sm-danger:hover {
            background: #fee2e2
        }

        .btn-sm-primary {
            border-color: #93c5fd;
            color: #0088FF
        }

        .btn-sm-primary:hover {
            background: #eff6ff
        }

        #vista-tarjetas {
            display: none
        }

        .eti-tag-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #e0f2fe;
            color: #0369a1;
            font-weight: 500
        }

        /* Skeleton loader */
        @keyframes skeleton-shine {
            0% {
                background-position: -200% 0
            }

            100% {
                background-position: 200% 0
            }
        }

        .skeleton {
            background: linear-gradient(90deg, #f3f4f6 25%, #e5e7eb 50%, #f3f4f6 75%);
            background-size: 200% 100%;
            animation: skeleton-shine 1.4s infinite
        }

        .med-custom-select {
            position: relative;
            width: 230px;
            flex-shrink: 0;
        }

        .med-custom-select__btn {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border: 1px solid #D1D5DB;
            border-radius: 12px;
            background: #FFFFFF;
            color: #111827;
            font-size: 14px;
            font-weight: 400;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            cursor: pointer;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .med-custom-select__btn:hover,
        .med-custom-select__btn:focus {
            outline: none;
            border-color: #C90000;
        }

        .med-custom-select.is-open .med-custom-select__btn {
            border-color: #D1D5DB;
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
        }

        .med-custom-select__icon {
            width: 15px;
            height: 15px;
            color: #C90000;
            transition: transform 0.18s ease;
        }

        .med-custom-select.is-open .med-custom-select__icon {
            transform: rotate(180deg);
        }

        .med-custom-select__menu {
            position: absolute;
            top: 100%;
            left: 0;
            z-index: 9999;
            width: 100%;
            padding: 0;
            background: #FFFFFF;
            border: 1px solid #D1D5DB;
            border-top: none;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
            overflow: hidden;
            display: none;
        }

        .med-custom-select.is-open .med-custom-select__menu {
            display: block;
        }

        .med-custom-select__option {
            width: 100%;
            min-height: 42px;
            padding: 0 14px;
            border: none;
            border-bottom: 1px solid #F1F1F1;
            background: #FFFFFF;
            color: #111827;
            font-size: 14px;
            font-weight: 400;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .med-custom-select__option:last-child {
            border-bottom: none;
        }

        .med-custom-select__option:hover {
            background: #E5E7EB;
            color: #111827;
        }

        .med-custom-select__option.is-selected,
        .med-custom-select__option.is-selected:hover {
            background: #FAE1E1;
            color: #C90000;
            font-weight: 600;
        }
    </style>

<body class="bg-gray-50 min-h-screen">
    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">

            <main class="flex-1 p-8">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span>Contenido</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Multimedia</span>
                </nav>

                <!-- Encabezado -->
                <div class="flex items-start justify-between mb-6">
                    <div>
                        <h1 class="flex items-center gap-2 text-[32px] font-bold text-gray-900">
                            <i class="fa-solid <?php echo htmlspecialchars($moduleIcon, ENT_QUOTES, 'UTF-8'); ?> text-[#c90000] text-[24px]" aria-hidden="true"></i>
                            Biblioteca Multimedia
                        </h1>
                        <p class="text-sm text-gray-500 mt-1">Archivos subidos desde las publicaciones. Solo lectura —
                            los archivos se gestionan desde cada publicación.</p>
                    </div>
                    <span id="med-total-badge"
                        class="text-xs bg-gray-100 text-gray-500 px-3 py-1.5 rounded-full font-medium self-end mb-1">Cargando...</span>
                </div>

                <!-- Filtros por etiqueta (se llenan dinámicamente) -->
                <div class="flex items-center gap-2 mb-3 flex-wrap" id="etiqueta-chips-wrap">
                    <span class="text-sm text-gray-500 font-medium mr-1">Etiquetas:</span>

                    <button onclick="filtrarEtiqueta(this,'')" class="tag-chip active" data-eti="">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path d="M4 6h16M4 12h16m-7 6h7" />
                        </svg>
                        Todas
                    </button>
                    <!-- Las demás etiquetas se cargan por JS -->
                </div>

                <!-- Barra de filtros + acciones + vistas -->
                <div
                    class="bg-white rounded-xl border border-gray-200 shadow-sm px-4 py-3 mb-4 flex items-center gap-3 flex-nowrap">
                    <div class="relative flex-1 min-w-[500px]">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8" />
                            <path stroke-linecap="round" d="M21 21l-4.35-4.35" />
                        </svg>
                        <input type="text" id="med-search" oninput="medFiltrar()" placeholder="Buscar archivos..."
                            class="w-full h-[44px] pl-9 pr-3 text-sm text-[#111111] placeholder:text-[#757575] border border-[#d1d5db] rounded-[12px] focus:outline-none focus:ring-0 focus:border-[#C90000] transition-colors" />
                    </div>

                    <!-- Filtro tipo -->
                    <!-- Filtro tipo personalizado -->
                    <div class="med-custom-select" id="medCustomTipo">
                        <button type="button" class="med-custom-select__btn" onclick="medToggleTipoSelect(event)">
                            <span id="medTipoTexto">Todos los tipos</span>

                            <svg class="med-custom-select__icon" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div class="med-custom-select__menu" id="medTipoMenu">
                            <button type="button" class="med-custom-select__option is-selected" data-value=""
                                onclick="medSeleccionarTipo(this)">
                                Todos los tipos
                            </button>

                            <button type="button" class="med-custom-select__option" data-value="img"
                                onclick="medSeleccionarTipo(this)">
                                Imágenes
                            </button>

                            <button type="button" class="med-custom-select__option" data-value="doc"
                                onclick="medSeleccionarTipo(this)">
                                Documentos
                            </button>

                            <button type="button" class="med-custom-select__option" data-value="vid"
                                onclick="medSeleccionarTipo(this)">
                                Videos
                            </button>

                            <button type="button" class="med-custom-select__option" data-value="aud"
                                onclick="medSeleccionarTipo(this)">
                                Audio
                            </button>
                        </div>

                        <input type="hidden" id="med-filtro-tipo" value="">
                    </div>

                    <!-- Acciones masivas -->
                    <?php if ($canDeleteMultimedia): ?>
                        <div id="med-sel-info" class="hidden flex items-center gap-2">
                            <span id="med-sel-count" class="text-xs text-blue-700 bg-blue-50 px-2 py-1 rounded">0
                                sel.</span>
                        </div>
                        <button onclick="medSelAll()" class="btn-sm btn-sm-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            Todo
                        </button>
                        <button onclick="medEliminarSel()" class="btn-sm btn-sm-danger">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Eliminar sel.
                        </button>
                        <button onclick="medDeselAll()" class="btn-sm">✕</button>
                    <?php endif; ?>

                    <div class="flex-1"></div>

                    <!-- Toggle vista -->
                    <button id="btn-lista" onclick="setVista('lista')" class="view-btn active" title="Vista lista">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <line x1="8" y1="6" x2="21" y2="6" />
                            <line x1="8" y1="12" x2="21" y2="12" />
                            <line x1="8" y1="18" x2="21" y2="18" />
                            <line x1="3" y1="6" x2="3.01" y2="6" />
                            <line x1="3" y1="12" x2="3.01" y2="12" />
                            <line x1="3" y1="18" x2="3.01" y2="18" />
                        </svg>
                    </button>
                    <button id="btn-tarjetas" onclick="setVista('tarjetas')" class="view-btn" title="Vista tarjetas">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7" rx="1" />
                            <rect x="14" y="3" width="7" height="7" rx="1" />
                            <rect x="3" y="14" width="7" height="7" rx="1" />
                            <rect x="14" y="14" width="7" height="7" rx="1" />
                        </svg>
                    </button>
                </div>

                <!-- Vista lista -->
                <div id="vista-lista" class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div id="lista-container">
                        <div class="py-12 text-center text-gray-400 text-sm" id="med-loading">Cargando archivos...</div>
                    </div>
                    <div id="med-empty-lista" class="hidden py-16 text-center text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <p class="text-sm font-medium">Sin archivos</p>
                        <p class="text-xs mt-1">Los archivos aparecen aquí cuando subes desde una publicación</p>
                    </div>
                </div>

                <!-- Vista tarjetas -->
                <div id="vista-tarjetas">
                    <div id="grid-container" class="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-3"></div>
                    <div id="med-empty-grid"
                        class="hidden py-16 text-center text-gray-400 bg-white rounded-xl border border-gray-200">
                        <p class="text-sm font-medium">Sin archivos</p>
                    </div>
                </div>

                <div id="paginacion-multimedia"></div>

            </main>
        </section>

        <!-- Modal detalle -->
        <div id="modal-detalle" class="modal-overlay" onclick="cerrarDetalle(event)">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden">
                <div class="flex items-center justify-between px-6 pt-5 pb-4 border-b border-gray-100">
                    <h2 class="text-base font-bold text-gray-900 truncate pr-4" id="modal-nombre">Archivo</h2>
                    <button
                        onclick="document.getElementById('modal-detalle').classList.remove('active');document.body.style.overflow=''"
                        class="text-gray-400 hover:text-gray-600 shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="px-6 py-5 space-y-4">
                    <!-- VISTA PREVIA IMG - SE VISUALICE MEJOR -->
                    <div id="modal-thumb"
                        class="w-full h-64 bg-gray-100 rounded-xl flex items-center justify-center overflow-hidden"></div>
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Tipo</p>
                            <p id="modal-tipo" class="font-medium text-gray-700">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Tamaño</p>
                            <p id="modal-size" class="font-medium text-gray-700">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Fecha</p>
                            <p id="modal-fecha" class="font-medium text-gray-700">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Usado en</p>
                            <p id="modal-usado" class="font-medium text-gray-700">—</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-2">Etiquetas (de sus publicaciones)</p>
                        <div id="modal-tags" class="flex flex-wrap gap-2"></div>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-1.5">Publicaciones vinculadas</p>
                        <div id="modal-pubs" class="space-y-1"></div>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-1.5">Enlace</p>
                        <div class="flex items-center gap-2 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2">
                            <p class="text-xs text-gray-500 flex-1 truncate" id="modal-url">/uploads/archivo</p>
                            <button onclick="copiarURL()" class="text-primary hover:text-primary-hover shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de confirmación personalizado -->
        <div id="modal-confirm" class="modal-overlay" onclick="cerrarConfirmModal(event)">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 overflow-hidden">
                <div class="px-6 py-5 space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="w-12 h-12 rounded-lg bg-red-50 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4v2m0-12a9 9 0 110 18 9 9 0 010-18z" />
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-base font-bold text-gray-900" id="confirm-title">Confirmar acción</h3>
                            <p class="text-sm text-gray-600 mt-1" id="confirm-message">¿Estás seguro?</p>
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 flex gap-3 justify-end">
                    <button onclick="cerrarConfirmModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                        Cancelar
                    </button>
                    <button id="confirm-btn" onclick="ejecutarConfirm()" class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Eliminar
                    </button>
                </div>
            </div>
        </div>

        <!-- Contenedor de notificaciones -->
        <div id="toast-container" class="fixed bottom-6 right-6 z-50 space-y-3"></div>
    </div>

    <script>
        /* ─── Estado global ──────────────────────────────────── */
        let _medData = [];   // todos los archivos cargados
        let _medFiltrados = [];
        let _medCurrentPage = 1;
        const _medPerPage = 12;
        let _etiquetaActiva = '';
        let _vistaActual = 'lista';
        const MED_API = '<?php echo BASE_PATH; ?>/api/multimedia.php';
        const ETI_API = '<?php echo BASE_PATH; ?>/api/etiquetas.php';

        let _confirmCallback = null;
        const CAN_DELETE_MULTIMEDIA = Boolean(window.multimediaPermissions?.canDelete);

        function canDeleteMultimediaAction() {
            return CAN_DELETE_MULTIMEDIA;
        }

        /* ─── Modal de confirmación personalizado ──────────────── */
        function mostrarConfirm(titulo, mensaje, callback) {
            document.getElementById('confirm-title').textContent = titulo;
            document.getElementById('confirm-message').textContent = mensaje;
            _confirmCallback = callback;
            document.getElementById('modal-confirm').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarConfirmModal(event) {
            if (event && event.target !== document.getElementById('modal-confirm')) return;
            document.getElementById('modal-confirm').classList.remove('active');
            document.body.style.overflow = '';
            _confirmCallback = null;
        }

        function ejecutarConfirm() {
            if (_confirmCallback) _confirmCallback();
            cerrarConfirmModal();
        }

        /* ─── Notificaciones Toast ─────────────────────────────── */
        function mostrarToast(mensaje, tipo = 'success', duracion = 4000) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            
            let bgColor, textColor, iconSVG;
            if (tipo === 'success') {
                bgColor = 'bg-green-50';
                textColor = 'text-green-800';
                iconSVG = '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>';
            } else if (tipo === 'error') {
                bgColor = 'bg-red-50';
                textColor = 'text-red-800';
                iconSVG = '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l6-6m0 0l-6-6m6 6l6-6m0 0l-6 6" /></svg>';
            } else {
                bgColor = 'bg-blue-50';
                textColor = 'text-blue-800';
                iconSVG = '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>';
            }

            toast.className = `flex items-center gap-3 px-4 py-3 rounded-lg border border-gray-200 shadow-lg animate-slideIn ${bgColor} ${textColor}`;
            toast.innerHTML = `
                <div class="shrink-0">
                    ${iconSVG}
                </div>
                <p class="text-sm font-medium">${mensaje}</p>
                <button onclick="this.parentElement.remove()" class="ml-auto shrink-0 hover:opacity-75">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            `;
            
            container.appendChild(toast);
            
            if (duracion > 0) {
                setTimeout(() => {
                    toast.style.animation = 'slideOut 0.3s ease-out forwards';
                    setTimeout(() => toast.remove(), 300);
                }, duracion);
            }
        }

        /* ─── Estilos para animaciones ───────────────────────────── */
        if (!document.getElementById('toast-styles')) {
            const style = document.createElement('style');
            style.id = 'toast-styles';
            style.innerHTML = `
                @keyframes slideIn {
                    from {
                        transform: translateX(400px);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                @keyframes slideOut {
                    from {
                        transform: translateX(0);
                        opacity: 1;
                    }
                    to {
                        transform: translateX(400px);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        }

        /* ─── Cargar archivos desde API ──────────────────────── */
        async function medCargar() {
            const loading = document.getElementById('med-loading');
            if (loading) loading.style.display = 'block';

            try {
                // Cargar archivos Y etiquetas en paralelo
                const [resMed, resEti] = await Promise.all([
                    fetch(MED_API + '?action=listar'),
                    fetch(ETI_API + '?action=listar')
                ]);

                const jsonMed = await resMed.json();
                const jsonEti = await resEti.json();

                if (!jsonMed.ok) throw new Error(jsonMed.msg);

                _medData = jsonMed.data;

                // Badge total
                const badge = document.getElementById('med-total-badge');
                if (badge) badge.textContent = _medData.length + ' archivo' + (_medData.length !== 1 ? 's' : '');

                const todasEtiquetas = (jsonEti.ok && jsonEti.data)
                    ? jsonEti.data.filter(e => e.eti_estado == 1)
                    : [];

                _cargarEtiquetasChips(todasEtiquetas);

                // Renderizar archivos
                medFiltrar(true);

            } catch (e) {
                console.error('Error cargando multimedia:', e);
                const lc = document.getElementById('lista-container');
                if (lc) lc.innerHTML = `<div class="py-12 text-center text-red-400 text-sm">Error: ${e.message}</div>`;
            }
        }

        function medToggleTipoSelect(event) {
            event.stopPropagation();

            const select = document.getElementById('medCustomTipo');

            if (!select) return;

            select.classList.toggle('is-open');
        }

        function medSeleccionarTipo(option) {
            const select = document.getElementById('medCustomTipo');
            const input = document.getElementById('med-filtro-tipo');
            const texto = document.getElementById('medTipoTexto');
            const opciones = document.querySelectorAll('.med-custom-select__option');

            if (!select || !input || !texto) return;

            opciones.forEach(item => item.classList.remove('is-selected'));

            option.classList.add('is-selected');
            input.value = option.dataset.value || '';
            texto.textContent = option.textContent.trim();

            select.classList.remove('is-open');

            medFiltrar();
        }

        document.addEventListener('click', function (event) {
            const select = document.getElementById('medCustomTipo');

            if (!select) return;

            if (!select.contains(event.target)) {
                select.classList.remove('is-open');
            }
        });

        /* ─── Cargar chips de etiquetas únicas ───────────────── */
        function _cargarEtiquetasChips(etiquetas) {
            const wrap = document.getElementById('etiqueta-chips-wrap');
            if (!wrap) return;

            // Reconstruir desde cero
            wrap.innerHTML = `
                <span class="text-sm text-gray-500 font-medium mr-1">Etiquetas:</span>
                <button onclick="filtrarEtiqueta(this,'')" class="tag-chip active" data-eti="">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path d="M4 6h16M4 12h16m-7 6h7" />
                    </svg>
                    Todas
                </button>`;

            etiquetas.forEach(eti => {
                const btn = document.createElement('button');
                btn.className = 'tag-chip';
                btn.dataset.eti = eti.eti_nombre;
                btn.textContent = eti.eti_nombre;
                btn.onclick = function () { filtrarEtiqueta(this, eti.eti_nombre); };
                wrap.appendChild(btn);
            });
        }

        /* ─── Filtrar ─────────────────────────────────────────── */
        function medFiltrar(resetPage = true) {
            const q = (document.getElementById('med-search')?.value || '').toLowerCase().trim();
            const tipo = document.getElementById('med-filtro-tipo')?.value || '';

            _medFiltrados = _medData.filter(m => {
                const okQ = !q || (m.med_nombre || '').toLowerCase().includes(q);
                const okTipo = !tipo || m.med_tipo === tipo;
                const okEti = !_etiquetaActiva || (m.etiquetas || []).some(e => e.eti_nombre === _etiquetaActiva);
                return okQ && okTipo && okEti;
            });

            if (resetPage) _medCurrentPage = 1;
            medRenderizar();
        }

        function filtrarEtiqueta(btn, nombre) {
            document.querySelectorAll('[data-eti]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            _etiquetaActiva = nombre;
            medFiltrar(true);
        }

        /* ─── Renderizar ambas vistas ─────────────────────────── */
        function medRenderizar() {
            const start = (_medCurrentPage - 1) * _medPerPage;
            const end = start + _medPerPage;
            const pageData = _medFiltrados.slice(start, end);

            _renderLista(pageData);
            _renderGrid(pageData);
            renderMedPagination();
        }

        function renderMedPagination() {
            const container = document.getElementById('paginacion-multimedia');
            if (!container) return;
            
            const totalPages = Math.ceil(_medFiltrados.length / _medPerPage);
            
            if (totalPages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = `<div class="flex items-center gap-2 mt-6 justify-end">`;
            
            html += `<button onclick="_medCurrentPage--; medRenderizar()" 
                        class="px-3 py-1.5 rounded-lg border border-gray-200 text-sm font-medium hover:bg-gray-50 transition-colors ${_medCurrentPage === 1 ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'text-gray-700'}" 
                        ${_medCurrentPage === 1 ? 'disabled' : ''}>Anterior</button>`;

            for (let i = 1; i <= totalPages; i++) {
                const isCurrent = (i === _medCurrentPage);
                html += `<button onclick="_medCurrentPage = ${i}; medRenderizar()" 
                            class="w-8 h-8 flex items-center justify-center rounded-lg text-sm font-medium transition-colors 
                            ${isCurrent ? 'bg-[#c90000] text-white' : 'text-gray-600 hover:bg-gray-100'}">${i}</button>`;
            }

            html += `<button onclick="_medCurrentPage++; medRenderizar()" 
                        class="px-3 py-1.5 rounded-lg border border-gray-200 text-sm font-medium hover:bg-gray-50 transition-colors ${_medCurrentPage === totalPages ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'text-gray-700'}" 
                        ${_medCurrentPage === totalPages ? 'disabled' : ''}>Siguiente</button>`;
            
            html += `</div>`;
            container.innerHTML = html;
        }

        function _iconSVG(tipo) {
            if (tipo === 'img') return `<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>`;
            if (tipo === 'vid') return `<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z"/></svg>`;
            if (tipo === 'aud') return `<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>`;
            return `<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`;
        }

        function _formatSize(bytes) {
            if (!bytes) return '—';
            if (bytes > 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
            return Math.round(bytes / 1024) + ' KB';
        }

        function _formatFecha(iso) {
            if (!iso) return '—';
            const d = new Date(iso);
            return isNaN(d) ? '—' : d.toLocaleDateString('es-PE', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        function _renderLista(items) {
            const lc = document.getElementById('lista-container');
            const empty = document.getElementById('med-empty-lista');
            const loading = document.getElementById('med-loading');
            if (loading) loading.style.display = 'none';
            if (!lc) return;

            if (items.length === 0) {
                lc.innerHTML = '';
                if (empty) empty.classList.remove('hidden');
                return;
            }
            if (empty) empty.classList.add('hidden');

            lc.innerHTML = items.map(m => {
                const etiquetasHtml = (m.etiquetas || []).map(e =>
                    `<span class="eti-tag-pill">${e.eti_nombre}</span>`
                ).join('');
                const canDelete = canDeleteMultimediaAction();
                return `
            <div class="list-row border-b border-gray-50 transition-colors flex items-center gap-4 px-5 py-3.5"
                 data-id="${m.med_id}" data-nombre="${(m.med_nombre || '').toLowerCase()}" data-tipo="${m.med_tipo}">
                ${canDelete ? `<input type="checkbox" onclick="event.stopPropagation();toggleSelectRow(this)"
                    class="media-row-chk w-4 h-4 rounded border-gray-300 accent-primary flex-shrink-0 cursor-pointer"/>` : ''} 
                <div class="w-9 h-9 bg-gray-100 rounded-lg flex items-center justify-center shrink-0 cursor-pointer overflow-hidden"
                    onclick="abrirDetalle(${m.med_id})">
                    ${m.med_tipo === 'img'
                        ? `<img src="${m.med_ruta}" alt="${m.med_nombre || ''}" class="w-full h-full object-cover"
                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <div class="w-full h-full hidden items-center justify-center">${_iconSVG(m.med_tipo)}</div>`
                        : _iconSVG(m.med_tipo)}
                </div>
                <div class="flex-1 min-w-0 cursor-pointer" onclick="abrirDetalle(${m.med_id})">
                    <p class="text-sm font-medium text-gray-800 truncate">${m.med_nombre || '—'}</p>
                    <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                        <span class="text-xs text-gray-400">${_formatFecha(m.med_created_at)}</span>
                        ${etiquetasHtml}
                    </div>
                </div>
                <div class="text-right shrink-0 hidden sm:block cursor-pointer" onclick="abrirDetalle(${m.med_id})">
                    <p class="text-sm text-gray-500">${_formatSize(m.med_tamanio)}</p>
                </div>
                <span class="usado-badge shrink-0">Usado en ${m.usado_en || 0}</span>
                <div class="relative shrink-0" onclick="event.stopPropagation()">
                    <button onclick="toggleDropdown(this)"
                        class="w-7 h-7 flex items-center justify-center rounded-full text-gray-500 bg-gray-100 hover:bg-gray-200 text-lg leading-none">···</button>
                    <div class="dropdown-menu">
                        <div class="dropdown-item" onclick="copiarEnlaceMed('${m.med_ruta}')">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                            </svg>
                            Copiar enlace
                        </div>
                        ${canDelete ? `<div class="border-t border-gray-100 my-1"></div>
                        <div class="dropdown-item danger" onclick="medEliminarUno(${m.med_id})">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Eliminar
                        </div>` : ''}
                    </div>
                </div>
            </div>`;
            }).join('');
        }

        function _renderGrid(items) {
            const gc = document.getElementById('grid-container');
            const empty = document.getElementById('med-empty-grid');
            if (!gc) return;

            if (items.length === 0) {
                gc.innerHTML = '';
                if (empty) empty.classList.remove('hidden');
                return;
            }
            if (empty) empty.classList.add('hidden');

            gc.innerHTML = items.map(m => {
                const colorClass = m.med_tipo === 'img' ? 'img-blue' : 'img-gray';
                const thumbContent = m.med_tipo === 'img' 
                    ? `<img src="${m.med_ruta}" alt="${m.med_nombre}" class="w-full h-full object-cover">`
                    : `${_iconSVG(m.med_tipo).replace('w-5 h-5', 'w-10 h-10')}`;
                const canDelete = canDeleteMultimediaAction();
                
                return `
            <div class="media-card-grid" data-id="${m.med_id}" data-nombre="${(m.med_nombre || '').toLowerCase()}" data-tipo="${m.med_tipo}">
                <div class="media-thumb ${colorClass} relative">
                    ${thumbContent}
                    ${canDelete ? `<input type="checkbox" onclick="event.stopPropagation();toggleSelectCard(this)"
                        class="media-card-chk accent-primary cursor-pointer" />` : ''}
                </div>
                <div class="p-3 cursor-pointer" onclick="abrirDetalle(${m.med_id})">
                    <p class="text-xs font-medium text-gray-800 truncate">${m.med_nombre || '—'}</p>
                    <div class="flex items-center justify-between mt-1.5">
                        <span class="text-xs text-gray-400">${_formatSize(m.med_tamanio)}</span>
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full uppercase">${m.med_tipo}</span>
                    </div>
                </div>
            </div>`;
            }).join('');
        }

        /* ─── Vista ───────────────────────────────────────────── */
        function setVista(v) {
            _vistaActual = v;
            document.getElementById('vista-lista').style.display = v === 'lista' ? 'block' : 'none';
            document.getElementById('vista-tarjetas').style.display = v === 'tarjetas' ? 'block' : 'none';
            document.getElementById('btn-lista').classList.toggle('active', v === 'lista');
            document.getElementById('btn-tarjetas').classList.toggle('active', v === 'tarjetas');
        }

        /* ─── Selección masiva ────────────────────────────────── */
        function toggleSelectRow(cb) {
            cb.closest('.list-row').classList.toggle('selected', cb.checked);
            actualizarSelBar();
        }

        function toggleSelectCard(cb) {
            cb.closest('.media-card-grid').classList.toggle('selected', cb.checked);
            actualizarSelBar();
        }

        function medSelAll() {
            if (_vistaActual === 'lista') {
                document.querySelectorAll('.list-row').forEach(r => {
                    r.classList.add('selected');
                    const cb = r.querySelector('.media-row-chk');
                    if (cb) cb.checked = true;
                });
            } else {
                document.querySelectorAll('.media-card-grid').forEach(r => {
                    r.classList.add('selected');
                    const cb = r.querySelector('.media-card-chk');
                    if (cb) cb.checked = true;
                });
            }
            actualizarSelBar();
        }

        function medDeselAll() {
            document.querySelectorAll('.list-row.selected, .media-card-grid.selected').forEach(r => {
                r.classList.remove('selected');
                const cb = r.querySelector('.media-row-chk, .media-card-chk');
                if (cb) cb.checked = false;
            });
            actualizarSelBar();
        }

        function actualizarSelBar() {
            const n = document.querySelectorAll('.list-row.selected, .media-card-grid.selected').length;
            const info = document.getElementById('med-sel-info');
            const count = document.getElementById('med-sel-count');
            if (info) info.classList.toggle('hidden', n === 0);
            if (count) count.textContent = n + ' sel.';
        }

        /* ─── Eliminar ────────────────────────────────────────── */
        async function medEliminarUno(id) {
            cerrarTodosDropdowns();
            if (!canDeleteMultimediaAction()) {
                mostrarToast('No tienes permisos para eliminar archivos.', 'error', 4000);
                return;
            }
            mostrarConfirm(
                'Eliminar archivo',
                '¿Estás seguro que deseas eliminar este archivo permanentemente?',
                async () => {
                    try {
                        const res = await fetch(MED_API + '?action=eliminar', {
                            method: 'POST', headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ med_id: id })
                        });
                        const json = await res.json();
                        if (!json.ok) throw new Error(json.msg);
                        _medData = _medData.filter(m => m.med_id != id);
                        medRenderizar(_medData);
                        mostrarToast('Archivo eliminado correctamente', 'success', 4000);
                    } catch (e) { 
                        mostrarToast('Error: ' + e.message, 'error', 5000);
                    }
                }
            );
        }

        async function medEliminarSel() {
            if (!canDeleteMultimediaAction()) {
                mostrarToast('No tienes permisos para eliminar archivos.', 'error', 4000);
                return;
            }
            const ids = Array.from(document.querySelectorAll('.list-row.selected, .media-card-grid.selected'))
                .map(r => parseInt(r.dataset.id)).filter(Boolean);
            if (!ids.length) return;
            
            mostrarConfirm(
                `Eliminar ${ids.length} archivo(s)`,
                `¿Estás seguro que deseas eliminar ${ids.length} archivo(s) permanentemente?`,
                async () => {
                    try {
                        const res = await fetch(MED_API + '?action=eliminar_multiple', {
                            method: 'POST', headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ ids })
                        });
                        const json = await res.json();
                        if (!json.ok) throw new Error(json.msg);
                        _medData = _medData.filter(m => !ids.includes(m.med_id));
                        medRenderizar(_medData);
                        actualizarSelBar();
                        mostrarToast(`${ids.length} archivo(s) eliminado(s) correctamente`, 'success', 4000);
                    } catch (e) { 
                        mostrarToast('Error: ' + e.message, 'error', 5000);
                    }
                }
            );
        }

        /* ─── Modal detalle ───────────────────────────────────── */
        function abrirDetalle(id) {
            const m = _medData.find(x => x.med_id == id);
            if (!m) return;

            document.getElementById('modal-nombre').textContent = m.med_nombre;
            document.getElementById('modal-tipo').textContent = { img: 'Imagen', vid: 'Video', doc: 'Documento', aud: 'Audio' }[m.med_tipo] || m.med_tipo;
            document.getElementById('modal-size').textContent = _formatSize(m.med_tamanio);
            document.getElementById('modal-fecha').textContent = _formatFecha(m.med_created_at);
            document.getElementById('modal-usado').textContent = (m.usado_en || 0) + ' publicación(es)';
            document.getElementById('modal-url').textContent = m.med_ruta || '';

            const tagsWrap = document.getElementById('modal-tags');
            tagsWrap.innerHTML = (m.etiquetas || []).map(e =>
                `<span class="eti-tag-pill">${e.eti_nombre}</span>`
            ).join('') || '<span class="text-xs text-gray-400 italic">Sin etiquetas</span>';

            const pubsWrap = document.getElementById('modal-pubs');
            pubsWrap.innerHTML = (m.publicaciones || []).map(p =>
                `<a href="../gestion_contenido/nueva_publicacion.php?id=${p.pub_id}"
                class="block text-xs text-primary hover:underline truncate">${p.pub_titulo}</a>`
            ).join('') || '<span class="text-xs text-gray-400 italic">Sin publicaciones</span>';

            const thumb = document.getElementById('modal-thumb');
            if (m.med_tipo === 'img') {
                thumb.innerHTML = `<img src="${m.med_ruta}" alt="${m.med_nombre}" class="w-full h-full object-contain"
                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                    <div class="hidden items-center justify-center w-full h-full">${_iconSVG(m.med_tipo).replace('w-5 h-5', 'w-16 h-16')}</div>`;
            } else {
                thumb.innerHTML = `<div class="flex items-center justify-center w-full h-full">${_iconSVG(m.med_tipo).replace('w-5 h-5', 'w-16 h-16')}</div>`;
            }

            document.getElementById('modal-detalle').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarDetalle(e) {
            if (e.target === document.getElementById('modal-detalle')) {
                document.getElementById('modal-detalle').classList.remove('active');
                document.body.style.overflow = '';
            }
        }

        function copiarURL() {
            const url = document.getElementById('modal-url').textContent;
            navigator.clipboard.writeText(url).then(() => {
                const btn = document.querySelector('[onclick="copiarURL()"]');
                if (btn) {
                    btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
                    setTimeout(() => btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>', 1500);
                }
            });
        }

        function copiarEnlaceMed(ruta) {
            navigator.clipboard.writeText(ruta || '').then(() => {
                mostrarToast('Enlace copiado al portapapeles', 'success', 3000);
            });
            cerrarTodosDropdowns();
        }

        /* ─── Dropdown ────────────────────────────────────────── */
        function toggleDropdown(btn) {
            const menu = btn.nextElementSibling;
            const isOpen = menu.classList.contains('open');
            cerrarTodosDropdowns();
            if (!isOpen) menu.classList.add('open');
        }
        function cerrarTodosDropdowns() {
            document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
        }

        document.addEventListener('click', e => {
            if (!e.target.closest('.relative')) cerrarTodosDropdowns();
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.getElementById('modal-detalle').classList.remove('active');
                document.getElementById('modal-confirm').classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        /* ─── Init ─────────────────────────────────────────────── */
        document.addEventListener('DOMContentLoaded', medCargar);
    </script>
    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>
</body>

</html>