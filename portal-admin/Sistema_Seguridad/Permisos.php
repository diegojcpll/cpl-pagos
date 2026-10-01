<?php

// portal-admin/Sistema_Seguridad/Permisos.php

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('gestion_permisos', 'view');
$canEditPermisos = hasPermission('gestion_permisos', 'edit');
$pageTitle = 'Permisos por Cargo';
$currentSection = 'sistema';
$currentSubsection = 'gestion_permisos';
?>

<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permisos por cargo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0088FF',
                        'primary-hover': '#0067C2',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>


    <style>
        /* ── Fuente (doc pág. 17-18) ── */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            --color-red: #ED1925;
            --color-black: #000000;
            --color-dark: #201E1F;
            --color-gray: #686868;
            --color-yellow: #FFBE00;

            --color-primary: #C90000;
            --color-primary-hover: #C90000;
            --color-secondary: #8E8E93;
            --color-secondary-hover: #565659;
            --color-danger: #FF383C;
            --color-danger-hover: #B92A2D;

            --chip-saved: #DBEAFE;
            --chip-saved-text: #1D4ED8;
            --chip-active: #DCFCE7;
            --chip-active-text: #15803D;
            --chip-error: #FEE2E2;
            --chip-error-text: #DC2626;
            --chip-processing: #FEF3C7;
            --chip-processing-text: #D97706;
            --chip-inactive: #E5E7EB;
            --chip-inactive-text: #374151;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
        }


        .btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            height: 34px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 400;
            cursor: pointer;
            transition: background-color .2s, opacity .2s;
            white-space: nowrap;
            border: none;
        }

        .btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        /* Primario (#0088FF → hover #0067C2) */
        .btn-primary {
            background: var(--color-primary);
            color: #fff;
        }

        .btn-primary:hover:not(:disabled) {
            background: var(--color-primary-hover);
        }

        /* Secundario (#8E8E93 → hover #565659) */
        .btn-secondary {
            background: var(--color-secondary);
            color: #fff;
        }

        .btn-secondary:hover:not(:disabled) {
            background: var(--color-secondary-hover);
        }


        .chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            height: 30px;
            padding: 7px 14px;
            border-radius: 100px;
            font-size: 13px;
            font-weight: 400;
            white-space: nowrap;
        }

        .chip-processing {
            background: var(--chip-processing);
            color: var(--chip-processing-text);
        }


        .badge-changed {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: var(--chip-processing);
            color: var(--chip-processing-text);
            border: 0.5px solid #FDE68A;
            border-radius: 100px;
            padding: 3px 10px;
            font-size: 12px;
            font-weight: 500;
        }

        .toggle-check {
            appearance: none;
            -webkit-appearance: none;
            width: 16px;
            height: 16px;
            border: 1.5px solid #D1D5DB;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
            background: white;
            flex-shrink: 0;
        }

        .toggle-check:hover {
            border-color: var(--color-primary);
        }

        .toggle-check:checked {
            background: var(--color-primary);
            border-color: var(--color-primary);
        }

        .toggle-check:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        h1 {
            font-weight: 700;
            color: var(--color-black);
        }

        h2 {
            font-size: 24px;
            font-weight: 700;
            color: var(--color-black);
        }

        h3 {
            font-size: 20px;
            font-weight: 600;
            color: var(--color-black);
        }

        .text-body {
            font-size: 14px;
            font-weight: 400;
        }

        .text-small {
            font-size: 12px;
            font-weight: 400;
        }

        .text-btn {
            font-size: 13px;
            font-weight: 400;
        }


        /* ══════════════════════════════════════════
           SIDEBAR DE ROLES
        ══════════════════════════════════════════ */
        .sidebar-roles {
            width: 210px;
            flex-shrink: 0;
            background: white;
            border-bottom: 1px solid #E5E7EB;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
        }

        .sidebar-section {
            border-bottom: 0.5px solid #F3F4F6;
        }

        .sidebar-section:last-child {
            border-bottom: none;
        }

        .sidebar-section-title {
            padding: 10px 14px 8px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .05em;
            color: ##6B7280;
            background: #F9FAFB;
        }

        .sidebar-role-btn {
            height: 42px;
            padding: 0 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 500;
            color: #374151;
            text-align: left;
            background: white;
            border: none;
            border-left: 3px solid transparent;
            cursor: pointer;
            transition: all .1s;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-role-btn:hover {
            background: #F9FAFB;
            color: #111827;
        }

        .sidebar-role-btn.active.colegiado {
            border-left-color: var(--color-primary);
            background: #EFF6FF;
            color: #1D4ED8;
            font-weight: 600;
        }

        .dot-colegiado {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #9CA3AF;
            flex-shrink: 0;
        }

        .sidebar-role-btn.active .dot-colegiado {
            background: var(--color-primary);
        }

        /* ══════════════════════════════════════════
           TABLA
        ══════════════════════════════════════════ */
        table {
            border-collapse: collapse;
        }

        .section-header-row td {
            background: #F9FAFB;
        }

        .module-row td,
        .submodule-row td {
            padding: 8px 12px;
            height: 48px;
            border-bottom: 1px solid #E5E7EB;
            font-size: 14px;
            font-weight: 400;
        }

        /* COLORES */
        .module-row td {
            background: #F9FAFB;
        }

        .module-row td:first-child p {
            font-size: 14px;
            font-weight: 500;
        }

        .submodule-row td:first-child span {
            font-size: 13px;
            color: #6B7280;
        }

        .submodule-row td {
            background: #FFFFFF;
        }

        .module-row:hover td {
            background: #EEF2FF;
        }


        .submodule-row:hover td {
            background: #F9FAFB;
        }

        .chevron {
            transition: transform .2s;
            display: inline-block;
        }

        .chevron.open {
            transform: rotate(90deg);
        }

        /* ── CONTENEDOR DE NOTIFICACIONES ── */
        #toast-container {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 130000;
            display: flex;
            flex-direction: column;
            gap: 12px;
            pointer-events: none;
        }

        .toast-custom {
            pointer-events: auto;
            min-width: 320px;
            max-width: 420px;
            border-radius: 16px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            border: 2px solid transparent;
            background-color: #ffffff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            animation: slideInRight 0.3s ease forwards;
        }

        .toast-custom.hiding {
            animation: slideOutRight 0.3s ease forwards;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .toast-success {
            background-color: #f0fdf4;
            border-color: #4ade80;
            color: #22c55e;
        }

        .toast-error {
            background-color: #fef2f2;
            border-color: #ff5a5f;
            color: #ff3b3f;
        }

        .toast-warning {
            background-color: #fff7ed;
            border-color: #fdba74;
            color: #ea580c;
        }

        .toast-content {
            display: flex;
            flex-direction: column;
        }

        .toast-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .toast-message {
            font-size: 14px;
            font-weight: 500;
        }

        /* ── OVERLAY PARA CONFIRMACIÓN ── */
        #confirm-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(3px);
            z-index: 140000;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 60px;
            opacity: 0;
            animation: fadeInOverlay 0.2s ease forwards;
        }

        #confirm-overlay.hiding {
            animation: fadeOutOverlay 0.2s ease forwards;
        }

        .toast-confirm-centered {
            background-color: #fff7ed;
            border: 2px solid #fdba74;
            border-radius: 16px;
            color: #ea580c;
            padding: 24px 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            min-width: 350px;
            max-width: 420px;
            transform: translateY(-30px);
            animation: dropDownConfirm 0.3s ease forwards;
        }

        .toast-confirm-title { font-size: 20px; font-weight: 700; color: #ea580c; margin-bottom: 4px; display: block; }
        .toast-confirm-msg { font-size: 14px; font-weight: 400; color: #ea580c; margin-bottom: 16px; display: block; }
        .toast-confirm-buttons { display: flex; gap: 12px; justify-content: center; }
        .btn-toast-cancel, .btn-toast-confirm { border: none; padding: 8px 20px; border-radius: 99px; font-size: 14px; font-weight: 500; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: background-color 0.2s; }
        .btn-toast-cancel { background-color: #8c939d; color: white; }
        .btn-toast-cancel:hover { background-color: #717680; }
        .btn-toast-confirm { background-color: #FFBE00; color: #000; }
        .btn-toast-confirm:hover { background-color: #e0a800; }

        #confirm-overlay.hiding .toast-confirm-centered {
            animation: pullUpConfirm 0.2s ease forwards;
        }

        @keyframes fadeInOverlay {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes fadeOutOverlay {
            from {
                opacity: 1;
            }

            to {
                opacity: 0;
            }
        }

        @keyframes dropDownConfirm {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        @keyframes pullUpConfirm {
            from {
                transform: translateY(0);
                opacity: 1;
            }

            to {
                transform: translateY(-30px);
                opacity: 0;
            }
        }

        .admin-page {
            padding: 32px !important;
        }

        /* =========================
   BREADCRUMB ADMIN
========================= */
        .admin-breadcrumb {
            width: fit-content;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            padding: 10px 10px 10px 0;
            margin: 0 0 0px 0;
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
            color: #ED1925;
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

        .required::after {
            content: " *";
            color: var(--color-danger);
            font-weight: 700;
            margin-left: 2px;
        }
    </style>
</head>

<body class="bg-gray-50 min-h-screen text-gray-800">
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

                    <span class="admin-breadcrumb__current">Permisos por cargo</span>
                </nav>


                <!-- ── Header ── -->
                <div class="flex items-end justify-between mb-8">
                    <div class="flex flex-col gap-1">
                        <h1 class="text-[32px] font-bold text-black ">Permisos por cargo</h1>
                        <!-- Cuerpo de texto 14px 400 -->
                        <p class="text-body text-gray-500 mt-0.5">
                            Define qué acciones puede realizar cada cargo en cada módulo del sistema
                        </p>
                    </div>
                    <?php if ($canEditPermisos): ?>
                        <?php renderBotonPrincipal([
                            'id' => 'btnGuardarPermisos',
                            'tag' => 'button',
                            'type' => 'button',
                            'onclick' => 'guardarPermisos()',
                            'icon' => $basePath . '/assets/img/save_app.svg',
                            'slot' => 'Guardar permisos',
                            'bgColor' => '#C90000',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#C90000',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#C90000',
                            'iconColor' => '#FFFFFF',
                            'iconHoverColor' => '#C90000',
                            'extraClass' => 'rounded-[8px]',
                        ]); ?>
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
                            <table class="w-full text-left" style="table-layout:auto; min-width:700px;">
                                <colgroup>
                                    <col style="width:auto">
                                    <col style="width:90px">
                                    <col style="width:90px">
                                    <col style="width:90px">
                                    <col style="width:100px">
                                    <col style="width:100px">
                                </colgroup>
                                <thead>
                                    <tr id="matrix-header" class="border-b border-gray-200 bg-gray-50"
                                        style="height:52px;"></tr>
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
                                    'id' => 'btnGuardarPermisos',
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

    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>
    <script>
        // ── Permisos de edición ─────────────────────────────────────────────────────
        const CAN_EDIT = <?php echo json_encode($canEditPermisos); ?>;

        // ── Roles desde la base de datos ───────────────────────────────────────────
        let ALL_ROLES = [];
        const MAIN_ACTIONS = ['view', 'create', 'edit', 'delete'];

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
            dashboard: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#3b82f6" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>`, iconBg: '#eff6ff' },
            contenido: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#8b5cf6" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`, iconBg: '#f5f3ff' },
            ambientes: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#7c3aed" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18V7L12 3 3 7v14z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 21V12h6v9"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6"/></svg>`, iconBg: '#ede9fe' },
            estructura: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#06b6d4" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>`, iconBg: '#ecfeff' },
            agenda: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#f59e0b" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>`, iconBg: '#fffbeb' },
            bolsa_laboral: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#10b981" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>`, iconBg: '#ecfdf5' },
            gestion_operativa: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#ef4444" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`, iconBg: '#fee2e2' },
            tramites: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#f97316" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>`, iconBg: '#fff7ed' },
            sistema: { icon: `<svg class="w-3.5 h-3.5" fill="none" stroke="#9333ea" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>`, iconBg: '#faf5ff' }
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
                            ...(MENU_ICONS[m.key] || { icon: '', iconBg: '#f3f4f6' })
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
                MENU.forEach(m => { openSections[r.id][m.key] = true; });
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
            const role = ALL_ROLES.find(r => r.id === currentRoleId) || { nombre: '' };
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
                                <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0"
                                    style="background:${m.iconBg}">${m.icon}</div>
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
                                        <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0"
                                            style="background:${m.iconBg}">${m.icon}</div>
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
                                <td class="px-3 py-2" style="padding-left:3rem;">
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
                                <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0"
                                    style="background:${m.iconBg}">${m.icon}</div>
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
                            class="text-gray-500 hover:text-black text-lg px-2" ${disabled ? 'disabled style="opacity: 0.4; cursor: not-allowed;"' : ''}>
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
                        permisos.push({ mod_key: moduleKey, perm_key: permKey, perm_label: label });
                    }
                });
            });

            setSaveButtonsDisabled(true);

            fetch('<?php echo $basePath; ?>/api/permisos.php?action=guardar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cargo_id: currentRoleId, permisos })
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
                <div style="display:flex; align-items:center; gap: 20px; width: 100%;">
                    <div style="flex-shrink:0;">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    </div>
                    <div class="toast-content" style="flex:1;">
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

        /* Toast Helpers (copiados de Roles.php) */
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

        document.addEventListener('DOMContentLoaded', function () {
            console.log('DOM loaded, calling init()');
            init();
        });
        </script>
        <div id="toast-container"></div>
        </body>
        </html>