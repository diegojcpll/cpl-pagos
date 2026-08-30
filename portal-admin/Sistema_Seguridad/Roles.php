<?php

// portal-admin/Sistema_Seguridad/Roles.php

if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';

requireLogin('/login_admin.php');
// Permitimos ver si tiene permiso específico de cargos O el general de usuarios
if (!hasPermission('gestion_cargos', 'view') && !hasPermission('gestion_usuarios', 'view')) {
    header('Location: ' . BASE_PATH . '/portal-admin/dashboard.php');
    exit;
}

$currentSection = 'sistema';
$currentSubsection = 'gestion_cargos';

$canCreate = hasPermission('gestion_cargos', 'create');
$canEdit   = hasPermission('gestion_cargos', 'edit'); // También aplica a "Asignar"
$canDelete = hasPermission('gestion_cargos', 'delete');
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de cargos | Admin</title>
    <link rel="stylesheet" href="../../assets/css/contenido.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#C90000',
                        'primary-hover': '#A80000'
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .user-row:hover { background-color: #f9fafb; }
        .admin-table thead tr { border-bottom: 1px solid #f3f4f6; background-color: #f9fafb; }
        .admin-table th { color: #6b7280; font-weight: 500; font-size: 12px; }
        .admin-page {
            padding: 32px !important;
        }
        .modal-overlay {
            position: fixed; inset: 0; background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(2px); display: none; align-items: center;
            justify-content: center; z-index: 9999; padding: 1rem;
        }
        .modal-overlay.active { display: flex; }
        .modal-card {
            background: white; border-radius: 16px; width: 100%; max-width: 450px;
            transform: scale(0.95); opacity: 0; transition: all 0.2s ease-out;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .modal-overlay.active .modal-card { transform: scale(1); opacity: 1; }

        .role-chip {
            display: inline-flex; align-items: center; gap: 5px; font-size: 11px;
            font-weight: 500; padding: 2px 10px; border-radius: 999px;
            background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;
        }
        .pag-btn {
            @apply flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 text-sm font-medium transition-all hover:bg-gray-50;
        }
        .pag-btn.active { @apply bg-[#C90000] text-white border-[#C90000] hover:bg-[#A80000]; }
        .pag-btn.disabled { @apply opacity-40 cursor-not-allowed hover:bg-transparent; }

        .toggle-check {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            border: 1.5px solid #D1D5DB;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
            background: white;
            flex-shrink: 0;
            position: relative;
        }

        .toggle-check:hover { border-color: #C90000; }
        .toggle-check:checked { background: #C90000; border-color: #C90000; }
        .toggle-check:disabled { opacity: 0.4; cursor: not-allowed; }

        /* ── TOAST NOTIFICATIONS ── */
        #toast-container { position: fixed; top: 24px; right: 24px; z-index: 130000; display: flex; flex-direction: column; gap: 12px; pointer-events: none; }
        .toast-custom { pointer-events: auto; min-width: 320px; max-width: 420px; border-radius: 16px; padding: 16px 20px; display: flex; align-items: center; gap: 16px; border: 2px solid transparent; background-color: #ffffff; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); animation: slideInRight 0.3s ease forwards; }
        .toast-custom.hiding { animation: slideOutRight 0.3s ease forwards; }
        @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideOutRight { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
        .toast-success { background-color: #f0fdf4; border-color: #4ade80; color: #22c55e; }
        .toast-error { background-color: #fef2f2; border-color: #ff5a5f; color: #ff3b3f; }
        .toast-warning { background-color: #fff7ed; border-color: #fdba74; color: #ea580c; }
        .toast-content { display: flex; flex-direction: column; }
        .toast-title { font-size: 18px; font-weight: 700; margin-bottom: 2px; }
        .toast-message { font-size: 14px; font-weight: 500; }

        /* TOAST DE CONFIRMACIÓN (Basado en usuarios.css) */
        #confirm-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.4); backdrop-filter: blur(3px);
            z-index: 140000; display: flex; justify-content: center; align-items: flex-start; padding-top: 60px;
            opacity: 0; animation: fadeInOverlay 0.2s ease forwards;
        }
        #confirm-overlay.hiding { animation: fadeOutOverlay 0.2s ease forwards; }
        @keyframes fadeInOverlay { from { opacity: 0; } to { opacity: 1; } }
        @keyframes fadeOutOverlay { from { opacity: 1; } to { opacity: 0; } }

        .toast-confirm-centered {
            background-color: #fef2f2; border: 2px solid #ff5a5f; border-radius: 16px; color: #ff3b3f;
            padding: 24px 20px; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            min-width: 350px; max-width: 420px; transform: translateY(-30px);
            animation: dropDownConfirm 0.3s ease forwards;
        }
        #confirm-overlay.hiding .toast-confirm-centered { animation: pullUpConfirm 0.2s ease forwards; }
        @keyframes dropDownConfirm { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        @keyframes pullUpConfirm { from { transform: translateY(0); opacity: 1; } to { transform: translateY(-30px); opacity: 0; } }

        .toast-confirm-title { font-size: 20px; font-weight: 700; color: #ff3b3f; margin-bottom: 4px; display: block; }
        .toast-confirm-msg { font-size: 14px; font-weight: 400; color: #ff3b3f; margin-bottom: 16px; display: block; }
        .toast-confirm-buttons { display: flex; gap: 12px; justify-content: center; }
        .btn-toast-cancel, .btn-toast-confirm { border: none; padding: 8px 20px; border-radius: 99px; font-size: 14px; font-weight: 500; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: background-color 0.2s; }
        .btn-toast-cancel { background-color: #8c939d; color: white; }
        .btn-toast-cancel:hover { background-color: #717680; }
        .btn-toast-confirm { background-color: #ff3b3f; color: white; }
        .btn-toast-confirm:hover { background-color: #e02f33; }
    </style>
</head>

<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">
            <main class="admin-page">
                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <a href="#">Sistema</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Gestión de cargos</span>
                </nav>


                <!-- ── Header ── -->
                <div class="flex items-end justify-between mb-8">
                    <div class="flex flex-col gap-1">
                        <h1 class="text-[32px] font-bold text-black">Gestión de cargos</h1>
                        <!-- Cuerpo de texto 14px 400 -->
                        <p class="text-body text-gray-500 mt-0.5">Administra los roles del sistema y asignaciones al personal.</p>
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-6 items-start">
                    <!-- Left: Biblioteca de Cargos -->
                    <div class="col-span-12 lg:col-span-4 flex flex-col overflow-hidden">
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/30">
                                <h3 class="font-semibold text-gray-800 text-sm">Lista de cargos</h3>
                                <?php if($canCreate): ?>
                                <button onclick="cargoAbrirModal()" class="w-8 h-8 flex items-center justify-center bg-[#C90000] text-white rounded-lg hover:bg-white hover:text-[#C90000] border border-[#C90000] transition-all">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                </button>
                                <?php endif; ?>
                            </div>
                            
                            <div class="p-4 border-b border-gray-100">
                                <div class="relative">
                                    <input type="text" id="cargo-search" oninput="cargoFiltrar()" placeholder="Buscar cargo..." class="w-full pl-9 pr-4 py-2 bg-white border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-[#C90000]/10 focus:border-[#C90000] outline-none transition-all">
                                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8" /><path d="M21 21l-4.35-4.35" /></svg>
                                </div>
                            </div>

                            <div class="p-3 space-y-2" id="cargo-list">
                                <!-- Cargos dinámicos -->
                            </div>

                            <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/30" id="cargo-pagination">
                                <!-- Paginación cargos -->
                            </div>
                        </div>
                    </div>

                    <!-- Right: Personal Institucional -->
                    <div class="col-span-12 lg:col-span-8 flex flex-col overflow-hidden">
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-gray-50/30">
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-sm">Lista de personal</h3>
                                    <p class="text-xs text-gray-400 mt-0.5">Asignación de cargos por usuario</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="relative w-full md:w-96">
                                        <input type="text" id="user-search" oninput="userFiltrar()" placeholder="Buscar por nombre, apellidos, email o cargo..." class="w-full pl-9 pr-4 py-2 bg-white border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-[#C90000]/10 focus:border-[#C90000] outline-none transition-all">
                                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8" /><path d="M21 21l-4.35-4.35" /></svg>
                                    </div>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-sm admin-table">
                                    <thead>
                                        <tr>
                                            <th class="px-6 py-3 text-left">Personal</th>
                                            <th class="px-6 py-3 text-left">Cargos actuales</th>
                                            <th class="px-6 py-3 text-center w-28">Estado</th>
                                            <th class="px-6 py-3 w-12"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100" id="user-tbody">
                                        <!-- Usuarios dinámicos -->
                                    </tbody>
                                </table>
                            </div>

                            <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between bg-gray-50/30" id="user-pagination">
                                <!-- Paginación usuarios -->
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <!-- MODAL: Configurar Cargo -->
    <div id="modal-cargo" class="modal-overlay" onclick="cerrarAlClickearFuera(event, 'modal-cargo')">
        <div class="modal-card" id="modal-cargo-content" onclick="event.stopPropagation()">
            <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-gray-900" id="cargo-modal-title">Configurar cargo</h2>
                    <p class="text-sm text-gray-400 mt-0.5">Define los detalles del rol institucional</p>
                </div>
                <button onclick="cargoCerrarModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <form onsubmit="cargoGuardar(event)" class="p-6 space-y-4">
                <input type="hidden" id="cargo-id">
                <div>
                    <label class="block text-[13px] font-medium text-[#374151] mb-1.5">Nombre descriptivo <span class="text-red-400">*</span></label>
                    <input type="text" id="inp-cargo-nombre" required placeholder="Ej: Director de Economía" class="w-full h-[44px] px-3 border border-gray-300 rounded-xl text-sm focus:border-[#C90000] focus:ring-2 focus:ring-[#C90000]/10 outline-none transition-all">
                </div>
                <div>
                    <label class="block text-[13px] font-medium text-[#374151] mb-1.5">Siglas / Abreviatura</label>
                    <input type="text" id="inp-cargo-siglas" placeholder="Ej: DE" readonly class="w-full h-[44px] px-3 border border-gray-300 rounded-xl text-sm bg-gray-100 cursor-not-allowed focus:border-[#C90000] focus:ring-2 focus:ring-[#C90000]/10 outline-none transition-all">
                </div>
                <div class="px-0 pb-0 flex justify-end gap-3 pt-4">
                    <button type="button" onclick="cargoCerrarModal()" class="h-[42px] px-5 rounded-[8px] text-[14px] font-semibold bg-[#858585] text-white hover:bg-white hover:text-[#858585] border border-[#858585] transition-all">X Cancelar</button>
                    <button type="submit" class="h-[42px] px-[18px] rounded-[8px] text-[14px] font-semibold bg-[#C90000] text-white hover:bg-white hover:text-[#C90000] border border-[#C90000] transition-all">✓ Aceptar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Asignar Cargos (Múltiple) -->
    <div id="modal-asignacion" class="modal-overlay" onclick="cerrarAlClickearFuera(event, 'modal-asignacion')">
        <div class="modal-card max-w-xl" id="modal-asignacion-content" onclick="event.stopPropagation()">
            <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Gestión de Asignaciones</h2>
                    <p class="text-sm text-gray-400 mt-0.5" id="asig-subtitle">Usuario: <span class="font-bold text-[#C90000]" id="asig-user-name">...</span></p>
                </div>
                <button onclick="asigCerrarModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            
            <div class="p-6 max-h-[50vh] overflow-y-auto custom-scrollbar border-b border-gray-50" id="asig-cargo-grid">
                <!-- Checklist de cargos dinámico -->
            </div>

            <div class="p-6 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                <p class="text-xs text-gray-500 font-medium italic">* Los cambios se aplican al confirmar</p>
                <div class="flex gap-3">
                    <button onclick="asigCerrarModal()" class="h-[42px] px-5 rounded-[8px] text-[14px] font-semibold bg-[#858585] text-white hover:bg-white hover:text-[#858585] border border-[#858585] transition-all">X Cancelar</button>
                    <button onclick="asigConfirmar()" class="h-[42px] px-[18px] rounded-[8px] text-[14px] font-semibold bg-[#C90000] text-white hover:bg-white hover:text-[#C90000] border border-[#C90000] transition-all">✓ Actualizar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?php echo BASE_PATH; ?>/assets/js/admin-menu.js"></script>

    <div id="toast-container"></div>

    <script>
        let allCargos = [];
        let allUsers = [];
        let cargoCurrentPage = 1;
        let userCurrentPage = 1;
        const cargoItemsPerPage = 8;
        const userItemsPerPage = 10;
        
        let filteredCargos = [];
        let filteredUsers = [];
        
        let currentEditingUserId = null;

        const canEdit = <?php echo json_encode($canEdit); ?>;
        const canDelete = <?php echo json_encode($canDelete); ?>;
        const currentSessionUserId = <?php echo json_encode($_SESSION['user']['id'] ?? null); ?>;

        document.addEventListener('DOMContentLoaded', () => {
            cargarDatos();
        });

        async function cargarDatos() {
            try {
                const [cRes, uRes] = await Promise.all([
                    fetch('../../api/cargos.php?action=listar').then(r => r.json()),
                    fetch('../../api/usuarios.php?action=listar').then(r => r.json())
                ]);
                
                if (cRes.success) allCargos = cRes.data;
                if (uRes.success) allUsers = uRes.data;
                
                cargoFiltrar();
                userFiltrar();
            } catch (err) { console.error("Error al cargar datos", err); }
        }

        function cargoFiltrar() {
            const search = document.getElementById('cargo-search').value.toLowerCase();
            filteredCargos = allCargos.filter(c => c.cargo_nombre.toLowerCase().includes(search));
            cargoCurrentPage = 1;
            renderCargos();
        }

        function renderCargos() {
            const container = document.getElementById('cargo-list');
            const start = (cargoCurrentPage - 1) * cargoItemsPerPage;
            const end = start + cargoItemsPerPage;
            const paginated = filteredCargos.slice(start, end);

            if (paginated.length === 0) {
                container.innerHTML = '<p class="text-center py-10 text-gray-400 text-sm">No se encontraron cargos.</p>';
                renderCargoPagination(0);
                return;
            }

            container.innerHTML = paginated.map(c => `
                <div class="flex items-center justify-between p-3 rounded-xl border border-gray-100 hover:bg-gray-50 transition-all">
                    <div class="flex items-center gap-3">
                        <div class="role-chip">${c.cargo_abreviatura || c.cargo_nombre.substring(0,2).toUpperCase()}</div>
                        <p class="text-sm font-semibold text-gray-800">${c.cargo_nombre}</p>
                    </div>
                    <div class="flex items-center gap-1">
                        ${canEdit ? `
                        <button onclick="cargoAbrirModal(${c.cargo_id})" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-[#0088FF] hover:bg-white rounded-lg transition-all border border-transparent hover:border-blue-100">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487z"/></svg>
                        </button>` : ''}
                        ${canDelete ? `
                        <button onclick="cargoEliminar(${c.cargo_id})" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-[#C90000] hover:bg-white rounded-lg transition-all border border-transparent hover:border-red-100">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>` : ''}
                    </div>
                </div>
            `).join('');
            
            renderCargoPagination(filteredCargos.length);
        }

        function renderCargoPagination(total) {
            const container = document.getElementById('cargo-pagination');
            const totalPages = Math.ceil(total / cargoItemsPerPage);
            
            container.innerHTML = `
                <span class="text-xs text-gray-400 font-medium">${Math.min(total, (cargoCurrentPage-1)*cargoItemsPerPage + 1)} - ${Math.min(total, cargoCurrentPage*cargoItemsPerPage)} de ${total}</span>
                <div class="flex items-center gap-2">
                    <button onclick="cargoGoToPage(${cargoCurrentPage-1})" class="pag-btn ${cargoCurrentPage === 1 ? 'disabled' : ''}" ${cargoCurrentPage === 1 ? 'disabled' : ''}>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M15 19l-7-7 7-7" /></svg>
                    </button>
                    <button class="pag-btn active">${cargoCurrentPage}</button>
                    <button onclick="cargoGoToPage(${cargoCurrentPage+1})" class="pag-btn ${cargoCurrentPage >= totalPages || totalPages === 0 ? 'disabled' : ''}" ${cargoCurrentPage >= totalPages || totalPages === 0 ? 'disabled' : ''}>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7" /></svg>
                    </button>
                </div>
            `;
        }

        function cargoGoToPage(p) { cargoCurrentPage = p; renderCargos(); }

        function userFiltrar() {
            const search = document.getElementById('user-search').value.toLowerCase().trim();
            filteredUsers = allUsers.filter(u => {
                const nombreCompleto = `${u.per_nombres} ${u.per_ape_paterno} ${u.per_ape_materno}`.toLowerCase();
                const email = (u.per_email || '').toLowerCase();
                const dni = (u.per_nro_dociden || '').toLowerCase();
                const rolesText = (u.rol || '').toLowerCase();
                return nombreCompleto.includes(search) || email.includes(search) || dni.includes(search) || rolesText.includes(search);
            });
            userCurrentPage = 1;
            renderUsers();
        }

        function renderUsers() {
            const container = document.getElementById('user-tbody');
            const start = (userCurrentPage - 1) * userItemsPerPage;
            const end = start + userItemsPerPage;
            const paginated = filteredUsers.slice(start, end);

            if (paginated.length === 0) {
                container.innerHTML = '<tr><td colspan="4" class="text-center py-12 text-gray-400">No se encontró personal.</td></tr>';
                renderUserPagination(0);
                return;
            }

            container.innerHTML = paginated.map(u => `
                <tr class="user-row transition-all">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-gray-100 flex items-center justify-center font-bold text-xs text-gray-400">
                                ${u.per_nombres[0]}${u.per_ape_paterno[0]}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900">${u.per_nombres} ${u.per_ape_paterno}</p>
                                <p class="text-[11px] text-gray-400">${u.per_email}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex flex-wrap gap-1.5">
                            ${(u.rol || 'Sin cargo').split(',').slice(0,2).map(r => `<span class="role-chip">${r.trim()}</span>`).join('')}
                            ${(u.rol || '').split(',').length > 2 ? `<span style="font-size:10px;color:#9ca3af">+${(u.rol || '').split(',').length - 2}</span>` : ''}
                        </div>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <span class="inline-flex items-center gap-1 font-medium px-3 py-1 rounded-full ${u.usu_estado == 1 ? 'bg-green-50 text-green-700 border-green-100' : 'bg-red-50 text-red-700 border-red-100'} text-[11px] border">
                            ${u.usu_estado == 1 ? '<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M5 13l4 4L19 7"/></svg> Activo' : 'Suspendido'}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        ${canEdit ? `<button onclick="asigAbrirModal(${u.usu_id})" class="text-[#C90000] hover:underline font-bold text-xs whitespace-nowrap">ASIGNAR</button>` : ''}
                    </td>
                </tr>
            `).join('');
            
            renderUserPagination(filteredUsers.length);
        }

        function renderUserPagination(total) {
            const container = document.getElementById('user-pagination');
            const totalPages = Math.ceil(total / userItemsPerPage);
            container.innerHTML = `
                <span class="text-xs text-gray-400 font-medium">Mostrando ${Math.min(total, userItemsPerPage)} de ${total}</span>
                <div class="flex items-center gap-2">
                    <button onclick="userGoToPage(${userCurrentPage-1})" class="pag-btn ${userCurrentPage === 1 ? 'disabled' : ''}" ${userCurrentPage === 1 ? 'disabled' : ''}>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M15 19l-7-7 7-7" /></svg>
                    </button>
                    <button class="pag-btn active">${userCurrentPage}</button>
                    <button onclick="userGoToPage(${userCurrentPage+1})" class="pag-btn ${userCurrentPage >= totalPages || totalPages === 0 ? 'disabled' : ''}" ${userCurrentPage >= totalPages || totalPages === 0 ? 'disabled' : ''}>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 5l7 7-7 7" /></svg>
                    </button>
                </div>
            `;
        }
        function userGoToPage(p) { userCurrentPage = p; renderUsers(); }

        function generateCargoAbreviatura(text) {
            if (!text || !text.trim()) return '';
            return text
                .trim()
                .split(/\s+/)
                .filter(word => word.length)
                .map(word => word.substring(0, 3).toUpperCase())
                .join('.');
        }

        document.addEventListener('input', (event) => {
            const target = event.target;
            if (target.id === 'inp-cargo-nombre') {
                document.getElementById('inp-cargo-siglas').value = generateCargoAbreviatura(target.value);
            }
        });

        function cargoAbrirModal(id = null) {
            const form = document.querySelector('#modal-cargo form');
            form.reset();
            document.getElementById('cargo-id').value = '';
            document.getElementById('cargo-modal-title').textContent = "Nuevo cargo";
            if (id) {
                const c = allCargos.find(x => x.cargo_id == id);
                document.getElementById('cargo-id').value = c.cargo_id;
                document.getElementById('inp-cargo-nombre').value = c.cargo_nombre;
                document.getElementById('inp-cargo-siglas').value = c.cargo_abreviatura || generateCargoAbreviatura(c.cargo_nombre);
                document.getElementById('cargo-modal-title').textContent = "Editar cargo";
            }
            document.getElementById('modal-cargo').classList.add('active');
        }
        function cargoCerrarModal() { document.getElementById('modal-cargo').classList.remove('active'); }

        async function cargoGuardar(e) {
            e.preventDefault();
            const btn = e.target.querySelector('button[type="submit"]');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = 'Procesando...';
            
            const id = document.getElementById('cargo-id').value;
            const data = { id: id, nombre: document.getElementById('inp-cargo-nombre').value, abreviatura: document.getElementById('inp-cargo-siglas').value, estado: 1 };
            try {
                const res = await fetch(`../../api/cargos.php?action=${id ? 'editar' : 'crear'}`, { method: 'POST', body: JSON.stringify(data), headers: {'Content-Type': 'application/json'} });
                const json = await res.json();
                if (json.success) { showCustomToast('success', '¡Éxito!', json.message); cargoCerrarModal(); cargarDatos(); } else showCustomToast('error', '¡Error!', json.message);
            } catch (err) { showCustomToast('error', '¡Error!', 'Conexión fallida'); }
            finally { btn.disabled = false; btn.innerHTML = originalText; }
        }

        async function cargoEliminar(id) {
            showConfirmAction('¿Estás seguro de eliminar este cargo? Esta acción no se puede deshacer.', async () => {
                try {
                    const r = await fetch('../../api/cargos.php?action=eliminar', { method: 'POST', body: JSON.stringify({id}), headers: {'Content-Type': 'application/json'} });
                    const json = await r.json();
                    if (json.success) { showCustomToast('success', '¡Eliminado!', json.message); cargarDatos(); } else showCustomToast('error', '¡Error!', json.message);
                } catch (e) { showCustomToast('error', '¡Error!', 'Conexión fallida'); }
            });
        }

        function asigAbrirModal(userId) {
            currentEditingUserId = userId;
            const u = allUsers.find(x => x.usu_id == userId);
            document.getElementById('asig-user-name').textContent = `${u.per_nombres} ${u.per_ape_paterno}`;
            renderAsigGrid(u.rol || '');
            document.getElementById('modal-asignacion').classList.add('active');
        }

        function renderAsigGrid(rolesStr) {
            const container = document.getElementById('asig-cargo-grid');
            const userRoles = rolesStr.split(',').map(r => r.trim());
            container.innerHTML = `<p class="text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-4">Cargos disponibles</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    ${allCargos.map(c => `<label class="flex items-center justify-between p-3 border border-gray-100 rounded-xl cursor-pointer hover:bg-gray-50 transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-gray-50 flex items-center justify-center font-bold text-[10px] text-gray-400 group-hover:bg-white transition-colors">${c.cargo_abreviatura || c.cargo_nombre.substring(0,2).toUpperCase()}</div>
                            <span class="text-sm font-medium text-gray-700 group-hover:text-gray-900">${c.cargo_nombre}</span>
                        </div>
                        <input type="checkbox" name="asig-check" value="${c.cargo_id}" ${userRoles.includes(c.cargo_nombre) ? 'checked' : ''} class="toggle-check">
                    </label>`).join('')}
                </div>`;
        }

        function asigCerrarModal() { document.getElementById('modal-asignacion').classList.remove('active'); }

        async function asigConfirmar() {
            const btn = document.querySelector('#modal-asignacion button[onclick="asigConfirmar()"]');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = 'Procesando...';

            const selected = Array.from(document.querySelectorAll('input[name="asig-check"]:checked')).map(i => i.value);
            try {
                const res = await fetch('../../api/cargos.php?action=sincronizar_roles_usuario', { method: 'POST', body: JSON.stringify({usu_id: currentEditingUserId, cargos: selected}), headers: {'Content-Type': 'application/json'} });
                const json = await res.json();
                if (json.success) {
                    if (currentEditingUserId === currentSessionUserId) {
                        showCustomToast('success', '¡Éxito!', 'Tus roles se actualizaron. Recargando para aplicar los cambios.');
                        asigCerrarModal();
                        setTimeout(() => window.location.reload(), 800);
                    } else {
                        showCustomToast('success', '¡Éxito!', 'Cargos actualizados correctamente');
                        asigCerrarModal();
                        cargarDatos();
                    }
                } else {
                    showCustomToast('error', '¡Error!', json.message);
                }
            } catch (e) { showCustomToast('error', '¡Error!', 'Conexión fallida'); }
            finally { btn.disabled = false; btn.innerHTML = originalText; }
        }

        /* Confirm Toast Helper */
        function showConfirmAction(message, onConfirmCallback) {
            const overlay = document.createElement('div');
            overlay.id = 'confirm-overlay';

            const box = document.createElement('div');
            box.className = 'toast-confirm-centered';

            box.innerHTML = `
                <div style="display:flex; align-items:center; gap: 20px; width: 100%;">
                    <div style="flex-shrink:0;">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#ff3b3f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    </div>
                    <div class="toast-content" style="flex:1;">
                        <span class="toast-confirm-title">¡Cuidado!</span>
                        <span class="toast-confirm-msg">${message}</span>
                        <div class="toast-confirm-buttons">
                            <button class="btn-toast-cancel" id="btn-cancel-toast">Cancelar</button>
                            <button class="btn-toast-confirm" id="btn-confirm-toast">Eliminar</button>
                        </div>
                    </div>
                </div>`;

            overlay.appendChild(box);
            document.body.appendChild(overlay);

            const closeOverlay = () => {
                overlay.classList.add('hiding');
                overlay.addEventListener('animationend', () => overlay.remove());
            };

            box.querySelector('#btn-cancel-toast').onclick = closeOverlay;
            box.querySelector('#btn-confirm-toast').onclick = () => {
                closeOverlay();
                if (onConfirmCallback) onConfirmCallback();
            };
        }

        function cerrarAlClickearFuera(event, modalId) {
            if (event.target.id === modalId) {
                if (modalId === 'modal-cargo') cargoCerrarModal();
                if (modalId === 'modal-asignacion') asigCerrarModal();
            }
        }

        /* Toast Helpers */
        function getToastContainer() { let container = document.getElementById('toast-container'); if (!container) { container = document.createElement('div'); container.id = 'toast-container'; document.body.appendChild(container); } return container; }
        function showCustomToast(type, title, message) {
            const container = getToastContainer(); const toast = document.createElement('div'); toast.className = `toast-custom toast-${type}`;
            let iconHtml = '';
            if (type === 'success') iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 5.09 19.5 4.5 21 8.8 18.5 12 21 15.2 19.5 19.5 15.09 18.91 12 22 8.91 18.91 4.5 19.5 3 15.2 5.5 12 3 8.8 4.5 4.5 8.91 5.09"></polygon><polyline points="9 12 11 14 15 10"></polyline></svg>`;
            else if (type === 'warning') iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`;
            else iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#ff3b3f" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`;
            toast.innerHTML = `<div style="flex-shrink:0;">${iconHtml}</div><div class="toast-content"><span class="toast-title">${title}</span><span class="toast-message">${message}</span></div>`;
            container.appendChild(toast);
            setTimeout(() => { toast.classList.add('hiding'); toast.addEventListener('animationend', () => toast.remove()); }, 3500);
        }
    </script>
</body>
</html>
