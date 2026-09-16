<?php

// portal-admin/Sistema_Seguridad/Permisos.php

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('gestion_permisos', 'view');
$canEditPermisos = hasPermission('gestion_permisos', 'edit');
$pageTitle = 'Asignar permisos';
$currentSection = 'sistema';
$currentSubsection = 'gestion_permisos';
?>

<!DOCTYPE html>
<html lang="es">
<?php require_once __DIR__ . '/../partials/admin_head.php'; ?>

<body class="bg-gray-50 min-h-screen text-gray-800">
    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">
            <main class="admin-page page">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Asignar permisos</span>
                </nav>


                <!-- Encabezado: mismo patrón .maintenance-header que categorias.php
                     y el resto de páginas ya unificadas (antes esta página usaba
                     clases Tailwind sueltas -- text-[32px], mb-8, etc. -- con un
                     título más grande y más separado del resto, de ahí el "salto"
                     visual al llegar desde otra página del panel). -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?php echo htmlspecialchars($moduleIcon); ?>" aria-hidden="true"></i> Asignar permisos</h1>
                        <p>Define qué acciones puede realizar cada cargo en cada módulo del sistema</p>
                    </div>
                    <?php if ($canEditPermisos): ?>
                        <button type="button" class="maintenance-primary-button" id="btnGuardarPermisos" onclick="guardarPermisos()">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            <span>Guardar permisos</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- ── Layout: sidebar + tabla ── -->
                <div class="flex gap-5 items-start">

                    <!-- Sidebar de roles -->
                    <div class="sidebar-roles">
                        <div id="roles-sidebar"></div>
                    </div>

                    <!-- Panel derecho -->
                    <div
                        class="flex-1 min-w-0 bg-white rounded-[20px] border border-gray-200 shadow-sm overflow-hidden">

                        <!-- Cabecera del panel -->
                        <div
                            class="px-5 py-4 border-b border-gray-100 flex items-start justify-between flex-wrap gap-2">
                            <div class="flex-1 min-w-0">
                                <!-- H2 24px 700 (doc pág. 17) -->
                                <h2 class="font-bold text-black text-[24px]" id="matrix-title">
                                    Permisos
                                </h2>

                            </div>
                            <div class="flex items-end gap-3 flex-shrink-0 self-end whitespace-nowrap">
                                <span id="badge-changed" class="badge-changed hidden">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                    </svg>
                                    Cambios sin guardar
                                </span>
                                <?php if ($canEditPermisos): ?>
                                    <button onclick="toggleAll(true)"
                                        class="text-[13px] text-[#C90000] hover:underline font-medium">
                                        Activar todo
                                    </button>
                                    <span class="text-gray-300">·</span>
                                    <button onclick="toggleAll(false)"
                                        class="text-[13px] text-[#C90000] hover:underline font-medium">
                                        Desactivar todo
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Tabla de permisos -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left permisos-matrix-table">
                                <colgroup>
                                    <col class="col-auto">
                                    <col class="col-90">
                                    <col class="col-90">
                                    <col class="col-90">
                                    <col class="col-100">
                                    <col class="col-100">
                                </colgroup>
                                <thead>
                                    <tr id="matrix-header" class="border-b border-gray-200 bg-gray-50 matrix-header-row"></tr>
                                </thead>
                                <tbody id="matrix-body"></tbody>
                            </table>
                        </div>

                        <!-- Footer del panel: botones terciarios globales -->
                        <div class="px-5 py-3 flex items-center justify-end gap-3 border-t border-gray-100">
                            <?php if ($canEditPermisos): ?>
                                <?php renderBotonTerciario([
                                    'id' => 'btnCancelarPermisos',
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'onclick' => 'resetCargo()',
                                    'slot' => 'Cancelar',
                                    'bgColor' => '#858585',
                                    'textColor' => '#FFFFFF',
                                    'borderColor' => '#858585',
                                    'hoverBgColor' => '#FFFFFF',
                                    'hoverTextColor' => '#858585',
                                    'extraClass' => 'rounded-[8px]',
                                ]); ?>
                            <?php endif; ?>

                            <?php if ($canEditPermisos): ?>
                                <?php renderBotonTerciario([
                                    'id' => 'btnGuardarPermisosFooter',
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'onclick' => 'guardarPermisos()',
                                    'icon' => $basePath . '/assets/img/save_app.svg',
                                    'slot' => 'Guardar',
                                    'bgColor' => '#C90000',
                                    'textColor' => '#FFFFFF',
                                    'borderColor' => '#C90000',
                                    'hoverBgColor' => '#FFFFFF',
                                    'hoverTextColor' => '#C90000',
                                    'hoverBorderColor' => '#C90000',
                                    'iconColor' => '#FFFFFF',
                                    'iconHoverColor' => '#C90000',
                                    'extraClass' => 'rounded-[8px]',
                                ]); ?>
                            <?php endif; ?>
                        </div>
                    </div><!-- /panel -->
                </div><!-- /layout -->

            </main>
        </section>
    </div>

    <script src="<?php echo $basePath; ?>/assets/js/shared/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
    <script>
        // ── Permisos de edición ─────────────────────────────────────────────────────
        const CAN_EDIT = <?php echo json_encode($canEditPermisos); ?>;

        // ── Roles desde la base de datos ───────────────────────────────────────────
        let ALL_ROLES = [];
        const MAIN_ACTIONS = ['view', 'create', 'edit', 'delete'];

        function getToastContainer() {
            let container = document.getElementById('toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toast-container';
                document.body.appendChild(container);
            }
            return container;
        }

        function showCustomToast(type, title, message) {
            const container = getToastContainer();
            const toast = document.createElement('div');
            toast.className = `toast-custom toast-${type}`;
            let iconHtml = '';
            if (type === 'success') iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 5.09 19.5 4.5 21 8.8 18.5 12 21 15.2 19.5 19.5 15.09 18.91 12 22 8.91 18.91 4.5 19.5 3 15.2 5.5 12 3 8.8 4.5 4.5 8.91 5.09"></polygon><polyline points="9 12 11 14 15 10"></polyline></svg>`;
            else if (type === 'warning') iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`;
            else iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#ff3b3f" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`;
            toast.innerHTML = `<div class="toast-icon-wrap">${iconHtml}</div><div class="toast-content"><span class="toast-title">${title}</span><span class="toast-message">${message}</span></div>`;
            container.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('hiding');
                toast.addEventListener('animationend', () => toast.remove());
            }, 3500);
        }

        function cargarRoles() {
            return fetch('<?php echo $basePath; ?>/api/cargos.php?action=listar')
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.data?.length) {
                        ALL_ROLES = data.data.map(c => ({
                            id: c.cargo_id.toString(),
                            nombre: c.cargo_nombre,
                            abreviatura: c.cargo_abreviatura,
                            groupKey: 'cargo',
                            cssClass: 'colegiado'
                        }));
                    }
                })
                .catch(e => console.error('Error cargos:', e));
        }

        // ── Íconos de módulos ───────────────────────────────────────────────────────
        const MENU_ICONS = {
            dashboard: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#3b82f6" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>`,
                cls: 'perm-icon-dashboard'
            },
            contenido: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#8b5cf6" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`,
                cls: 'perm-icon-contenido'
            },
            ambientes: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#7c3aed" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18V7L12 3 3 7v14z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 21V12h6v9"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6"/></svg>`,
                cls: 'perm-icon-ambientes'
            },
            estructura: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#06b6d4" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>`,
                cls: 'perm-icon-estructura'
            },
            agenda: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#f59e0b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>`,
                cls: 'perm-icon-agenda'
            },
            bolsa_laboral: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#10b981" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>`,
                cls: 'perm-icon-bolsa_laboral'
            },
            gestion_operativa: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#ef4444" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`,
                cls: 'perm-icon-gestion_operativa'
            },
            tramites: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#f97316" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>`,
                cls: 'perm-icon-tramites'
            },
            sistema: {
                icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#9333ea" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>`,
                cls: 'perm-icon-sistema'
            }
        };

        // ── Menú desde API ──────────────────────────────────────────────────────────
        let MENU = [];

        function cargarMenu() {
            return fetch('<?php echo $basePath; ?>/api/menu.php')
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.data?.length) {
                        MENU = data.data.map(m => ({
                            ...m,
                            subs: m.subs || [],
                            ...(MENU_ICONS[m.key] || {
                                icon: '',
                                cls: 'perm-icon-default'
                            })
                        }));
                    }
                })
                .catch(e => console.error('Error menú:', e));
        }

        let actionHeaders = [];

        function getMainActions() {
            const actionLabels = {
                'view': 'Ver',
                'create': 'Crear',
                'edit': 'Editar',
                'delete': 'Eliminar'
            };
            return MAIN_ACTIONS.map(key => ({
                key,
                label: actionLabels[key] || key.charAt(0).toUpperCase() + key.slice(1)
            }));
        }

        // ── Estado por defecto ──────────────────────────────────────────────────────
        function buildDefaultForGroup() {
            const s = {};
            if (!MENU.length) return s;
            MENU.forEach(m => {
                if (m.actions?.length) {
                    s[m.key] = Object.fromEntries(m.actions.map(a => [a.key, false]));
                }
                (m.subs || []).forEach(sub => {
                    if (sub.actions?.length) {
                        s[sub.key] = Object.fromEntries(sub.actions.map(a => [a.key, false]));
                    }
                });
            });
            return s;
        }

        // ── Estado de la UI ─────────────────────────────────────────────────────────
        let currentRoleId = null;
        let state = {};
        let savedState = {};
        let openSections = {};
        let openDropdownKey = null;

        function cloneState(value) {
            return JSON.parse(JSON.stringify(value));
        }

        function initState() {
            ALL_ROLES.forEach(r => {
                state[r.id] = buildDefaultForGroup();
                savedState[r.id] = cloneState(state[r.id]);
                openSections[r.id] = {};
                MENU.forEach(m => {
                    openSections[r.id][m.key] = true;
                });
            });
        }

        function loadRolePermissions(roleId) {
            if (!roleId) return Promise.resolve();

            return fetch('<?php echo $basePath; ?>/api/permisos.php?action=listar&cargo_id=' + encodeURIComponent(roleId))
                .then(r => r.json())
                .then(data => {
                    state[roleId] = buildDefaultForGroup();

                    if (data.success && Array.isArray(data.data)) {
                        data.data.forEach(perm => {
                            if (state[roleId][perm.mod_key] && typeof state[roleId][perm.mod_key][perm.perm_key] !== 'undefined') {
                                state[roleId][perm.mod_key][perm.perm_key] = true;
                            }
                        });
                    }

                    savedState[roleId] = cloneState(state[roleId]);
                })
                .catch(e => {
                    console.error('Error permisos:', e);
                });
        }

        // ── Render Sidebar ──────────────────────────────────────────────────────────
        function renderSidebar() {
            document.getElementById('roles-sidebar').innerHTML = `
            <div class="sidebar-section">
                <div class="sidebar-section-title">Cargos</div>
                ${ALL_ROLES.map(r => `
                    <button onclick="selectRole('${r.id}')"
                            class="sidebar-role-btn ${r.id === currentRoleId ? 'active ' + r.cssClass : ''}"
                            title="${r.nombre}">
                        <span class="dot-${r.cssClass} ${r.id === currentRoleId ? '' : 'opacity-30'}"></span>
                        <span class="truncate">${r.nombre}</span>
                    </button>
                `).join('')}
            </div>`;
        }

        // ── Render Matriz ──────────────────────────────────────────────────────────
        function renderMatrix() {
            const role = ALL_ROLES.find(r => r.id === currentRoleId) || {
                nombre: ''
            };
            document.getElementById('matrix-title').textContent = 'Permisos de ' + role.nombre;

            actionHeaders = getMainActions();

            document.getElementById('matrix-header').innerHTML = `
                <th class="px-3 py-3 text-left text-[12.5px] font-semibold text-gray-600">
                    Módulo / Sección
                </th>
                ${actionHeaders.map(a => `
                    <th class="px-3 py-3 text-center text-[12.5px] font-semibold text-gray-600">
                        ${a.label}
                    </th>
                `).join('')}
                <th class="px-3 py-3 text-center text-[12.5px] font-semibold text-gray-600">
                    Más permisos
                </th>
            `;

            let rows = '';

            MENU.forEach(m => {
                const open = openSections[currentRoleId][m.key];
                const hasSubs = m.subs.length > 0;
                const showParentRow = m.actions?.length > 0;

                if (hasSubs) {
                    // Fila contenedora: usamos padding nativo de tabla (px-3 py-2) para alineación simétrica absoluta
                    rows += `
                    <tr class="section-header-row border-b border-gray-100 cursor-pointer select-none"
                        onclick="toggleSection('${m.key}')">
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0 ${m.cls}">${m.icon}</div>
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-gray-800 text-[14px]">${m.label}</p>
                                    <svg class="w-3 h-3 text-gray-400 chevron ${open ? 'open' : ''}"
                                        fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </div>
                            </div>
                        </td>
                        ${actionHeaders.map(() => `<td class="px-3 py-2"></td>`).join('')}
                        <td class="px-3 py-2"></td>
                    </tr>`;

                    if (open) {
                        if (showParentRow) {
                            rows += `
                            <tr class="module-row border-b border-gray-50">
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0 ${m.cls}">${m.icon}</div>
                                        <p class="font-medium text-gray-800">${m.label}</p>
                                    </div>
                                </td>
                                ${actionHeaders.map(a =>
                                mkCell(m.key, a.key, m.actions.some(act => act.key === a.key))
                            ).join('')}
                                ${mkMoreCell(m.key, m.actions)}
                            </tr>`;
                        }

                        m.subs.forEach(sub => {
                            rows += `
                            <tr class="submodule-row border-b border-gray-50">
                                <td class="px-3 py-2 submodule-indent">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-2.5 h-2.5 text-gray-300 flex-shrink-0"
                                            fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                        <span class="text-[13px] text-gray-500">${sub.label}</span>
                                    </div>
                                </td>
                                ${actionHeaders.map(a =>
                                mkCell(sub.key, a.key, sub.actions.some(act => act.key === a.key))
                            ).join('')}
                                ${mkMoreCell(sub.key, sub.actions)}
                            </tr>`;
                        });
                    }

                } else {
                    rows += `
                    <tr class="module-row border-b border-gray-50">
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0 ${m.cls}">${m.icon}</div>
                                <p class="font-medium text-gray-800">${m.label}</p>
                            </div>
                        </td>
                        ${actionHeaders.map(a =>
                        mkCell(m.key, a.key, m.actions.some(act => act.key === a.key))
                    ).join('')}
                        ${mkMoreCell(m.key, m.actions)}
                    </tr>`;
                }
            });

            document.getElementById('matrix-body').innerHTML = rows;
        }

        function getExtraActions(actions) {
            return actions.filter(a => !MAIN_ACTIONS.includes(a.key));
        }

        function mkCell(key, perm, supported) {
            if (!supported) {
                return `<td class="px-3 py-2 text-center border-b border-gray-200"></td>`;
            }
            const val = !!(state[currentRoleId]?.[key]?.[perm]);
            const disabled = !CAN_EDIT ? 'disabled' : '';
            return `
            <td class="px-3 py-2 text-center border-b border-gray-200">
                <div class="flex justify-center items-center">
                    <input type="checkbox" class="toggle-check" ${val ? 'checked' : ''} ${disabled}
                           onchange="togglePerm('${key}','${perm}', this.checked)">
                </div>
            </td>`;
        }

        function mkMoreCell(key, actions) {
            const extras = getExtraActions(actions);

            if (!extras.length) {
                return `<td class="px-3 py-2 text-center border-b"></td>`;
            }

            const disabled = !CAN_EDIT ? 'disabled' : '';
            return `
            <td class="px-3 py-2 text-center border-b relative">
                <div class="relative inline-block">
                    <button onclick="toggleDropdown(event, this, '${key}')"
                            class="text-gray-500 hover:text-black text-lg px-2 perm-more-btn" ${disabled}>
                        ⋯
                    </button>

                    <div class="dropdown ${openDropdownKey === key ? '' : 'hidden'} absolute right-0 mt-2 w-44 bg-white border border-gray-200 rounded-lg shadow-lg z-50 p-2"
                        onclick="event.stopPropagation()">

                        ${extras.map(a => {
                const val = !!(state[currentRoleId]?.[key]?.[a.key]);
                return `
                                <label onclick="event.stopPropagation()" class="flex items-center justify-between px-2 py-1 text-sm hover:bg-gray-50 rounded cursor-pointer ${disabled ? 'opacity-50' : ''}">
                                    <span>${a.label}</span>
                                    <input type="checkbox"
                                        class="toggle-check"
                                        ${val ? 'checked' : ''}
                                        ${disabled}
                                        onclick="event.stopPropagation()"
                                        onchange="togglePerm('${key}','${a.key}', this.checked)">
                                </label>
                            `;
            }).join('')}

                    </div>
                </div>
            </td>`;
        }
        // ── Handlers ────────────────────────────────────────────────────────────────
        function togglePerm(key, perm, val) {
            if (!state[currentRoleId] || !state[currentRoleId][key]) return;

            if (val && perm !== 'view' && !state[currentRoleId][key]['view']) {
                showCustomToast('warning', '¡Atención!', 'Debe habilitar primero el permiso "Ver" para este módulo.');
                renderMatrix();
                return;
            }

            state[currentRoleId][key][perm] = val;

            if (perm === 'view' && !val) {
                Object.keys(state[currentRoleId][key]).forEach(p => {
                    if (p !== 'view') {
                        state[currentRoleId][key][p] = false;
                    }
                });
            }

            markChanged();
            renderMatrix();
        }

        function toggleSection(menuKey) {
            openSections[currentRoleId][menuKey] = !openSections[currentRoleId][menuKey];
            renderMatrix();
        }

        function toggleAll(val) {
            Object.keys(state[currentRoleId]).forEach(k => {
                Object.keys(state[currentRoleId][k]).forEach(p => {
                    state[currentRoleId][k][p] = val;
                });
            });
            markChanged();
            renderMatrix();
        }

        function setSaveButtonsDisabled(disabled) {
            document.querySelectorAll('[onclick="guardarPermisos()"]')
                .forEach(btn => btn.disabled = disabled);
        }

        function toggleDropdown(event, btn, key) {
            event.stopPropagation();
            openDropdownKey = openDropdownKey === key ? null : key;
            renderMatrix();
        }

        function resetCargo() {
            if (savedState[currentRoleId]) {
                state[currentRoleId] = cloneState(savedState[currentRoleId]);
            } else {
                state[currentRoleId] = buildDefaultForGroup();
            }
            document.getElementById('badge-changed').classList.add('hidden');
            renderMatrix();
        }

        let isDirty = false;

        function markChanged() {
            isDirty = true;
            document.getElementById('badge-changed').classList.remove('hidden');
        }

        function isStateChanged(roleId) {
            return JSON.stringify(state[roleId]) !== JSON.stringify(savedState[roleId]);
        }

        function selectRole(id) {
            if (isDirty && currentRoleId && isStateChanged(currentRoleId)) {
                showConfirmAction('Tienes cambios sin guardar en los permisos actuales. ¿Deseas descartarlos y cambiar de cargo?', () => {
                    executeRoleChange(id);
                });
            } else {
                executeRoleChange(id);
            }
        }

        function executeRoleChange(id) {
            currentRoleId = id;
            isDirty = false;
            document.getElementById('badge-changed').classList.add('hidden');
            renderSidebar();
            loadRolePermissions(id).then(() => renderMatrix());
        }

        function guardarPermisos() {
            const role = ALL_ROLES.find(r => r.id === currentRoleId);
            if (!role) return;

            const permisos = [];
            Object.entries(state[currentRoleId]).forEach(([moduleKey, actions]) => {
                Object.entries(actions).forEach(([permKey, allowed]) => {
                    if (allowed) {
                        const label = actionHeaders.find(a => a.key === permKey)?.label || permKey;
                        permisos.push({
                            mod_key: moduleKey,
                            perm_key: permKey,
                            perm_label: label
                        });
                    }
                });
            });

            setSaveButtonsDisabled(true);

            fetch('<?php echo $basePath; ?>/api/permisos.php?action=guardar', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        cargo_id: currentRoleId,
                        permisos
                    })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        savedState[currentRoleId] = cloneState(state[currentRoleId]);
                        document.getElementById('badge-changed').classList.add('hidden');
                        showCustomToast('success', '¡Éxito!', 'Permisos guardados para "' + role.nombre + '"');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showCustomToast('error', '¡Error!', data.message || 'No se pudieron guardar los permisos');
                    }
                })
                .catch(e => {
                    console.error('Error guardando permisos:', e);
                    showCustomToast('error', '¡Error!', 'Error de red al guardar. Revisa la consola.');
                })
                .finally(() => {
                    setSaveButtonsDisabled(false);
                });
        }

        /* Confirm Toast Helper (estilo igual a Roles.php) */
        function showConfirmAction(message, onConfirmCallback) {
            const overlay = document.createElement('div');
            overlay.id = 'confirm-overlay';

            const box = document.createElement('div');
            box.className = 'toast-confirm-centered';

            box.innerHTML = `
                <div class="confirm-toast-row">
                    <div class="toast-icon-wrap">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    </div>
                    <div class="toast-content">
                        <span class="toast-confirm-title">¡Cuidado!</span>
                        <span class="toast-confirm-msg">${message}</span>
                        <div class="toast-confirm-buttons">
                            <button class="btn-toast-cancel" id="btn-cancel-toast">Cancelar</button>
                            <button class="btn-toast-confirm" id="btn-confirm-toast">Descartar</button>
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

        function init() {
            Promise.all([cargarMenu(), cargarRoles()]).then(() => {
                if (ALL_ROLES.length) currentRoleId = ALL_ROLES[0].id;
                if (MENU.length) {
                    initState();
                    renderSidebar();
                    if (currentRoleId) {
                        loadRolePermissions(currentRoleId).then(() => renderMatrix());
                    }
                }
            });
        }
        document.addEventListener('click', () => {
            if (openDropdownKey !== null) {
                openDropdownKey = null;
                renderMatrix();
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            init();
        });
    </script>
    <div id="toast-container"></div>
</body>

</html>