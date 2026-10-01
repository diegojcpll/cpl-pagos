<?php

// /portal-admin/Sistema_Seguridad/Usuarios.php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('gestion_usuarios', 'view');
$canCreateUser = hasPermission('gestion_usuarios', 'create');
$canEditUser = hasPermission('gestion_usuarios', 'edit');
$canExportUser = hasPermission('gestion_usuarios', 'export');
$canDisableUser = hasPermission('gestion_usuarios', 'disable');
$canSuspendUser = hasPermission('gestion_usuarios', 'suspend');
$canDeleteUser = hasPermission('gestion_usuarios', 'delete');
$hasUserActions = $canEditUser || $canDisableUser || $canSuspendUser || $canDeleteUser;
$pageTitle = 'Gestión de Usuarios';
$currentSection = 'sistema';
$currentSubsection = 'gestion_usuarios';
?>

<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de usuarios</title>
    <link rel="stylesheet" href="../../assets/css/usuarios.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Guardamos el ID del usuario actual en sesión
        const currentUserId = <?php echo $_SESSION['user']['id'] ?? 'null'; ?>;

        // Variables de permisos para el JavaScript
        const userPermissions = {
            canCreate: <?php echo $canCreateUser ? 'true' : 'false'; ?>,
            canEdit: <?php echo $canEditUser ? 'true' : 'false'; ?>,
            canExport: <?php echo $canExportUser ? 'true' : 'false'; ?>,
            canDisable: <?php echo $canDisableUser ? 'true' : 'false'; ?>,
            canSuspend: <?php echo $canSuspendUser ? 'true' : 'false'; ?>,
            canDelete: <?php echo $canDeleteUser ? 'true' : 'false'; ?>,
            canAnyAction: <?php echo $hasUserActions ? 'true' : 'false'; ?>
        };
/*
        const permisosUpdatedAt = Number(<?php echo $_SESSION['user']['permisos_updated_at'] ?? 0; ?>);
        const lastCheckedPermisos = Number(localStorage.getItem('lastCheckedPermisos')) || 0;

        // Solo recargamos si realmente hay una diferencia y el valor nuevo es mayor a 0
        if (permisosUpdatedAt > 0 && permisosUpdatedAt > lastCheckedPermisos) {
            console.log('Detectada actualización de permisos. Sincronizando...');
            localStorage.setItem('lastCheckedPermisos', permisosUpdatedAt);

            // Usamos un pequeño delay para asegurar que el localStorage se guardó
            setTimeout(() => {
                location.reload();
            }, 100);
        }
            */
    </script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            --color-black: #000000;
            --color-gray: #686868;
            --color-primary: #0088FF;
            --color-primary-hover: #0067C2;
            --color-secondary: #8E8E93;
            --color-secondary-hover: #565659;
            --color-danger: #ED1925;
            --color-danger-hover: #B92A2D;

            /* Chips de estado */
            --chip-active: #DCFCE7;
            --chip-active-text: #15803D;
            --chip-inactive: #E5E7EB;
            --chip-inactive-text: #374151;
            --chip-error: #FEE2E2;
            --chip-error-text: #DC2626;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
        }

        /* Clases ICS Estandarizadas */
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
            transition: background-color .2s;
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

        .btn-danger {
            background: var(--color-danger);
            color: #fff;
        }

        .btn-danger:hover {
            background: var(--color-danger-hover);
        }

        .text-body {
            font-size: 14px;
            font-weight: 400;
        }

        .text-small {
            font-size: 12px;
            font-weight: 400;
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

        .admin-page {
            padding: 32px !important;
        }

        .usuarios-filter-control {
            height: 44px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background-color: #ffffff;
            font-size: 13px;
            color: #374151;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .usuarios-filter-control::placeholder {
            color: #9ca3af;
        }

        .usuarios-filter-control:focus {
            border-color: #C90000;
            box-shadow: 0 0 0 2px rgba(201, 0, 0, 0.2);
        }

        .usuarios-filter-select {
            appearance: auto;
        }

        .usuarios-pagination {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid #f3f4f6;
            background: #ffffff;
        }

        .usuarios-pagination__text {
            font-size: 13px;
            color: #6b7280;
        }

        .usuarios-pagination__actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .usuarios-pagination__btn {
            min-height: 34px;
            padding: 7px 14px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #ffffff;
            color: #4b5563;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .usuarios-pagination__btn:hover {
            background: #f9fafb;
            color: #111827;
        }

        .usuarios-pagination__btn--active {
            background: #f9fafb;
            color: #111827;
            font-weight: 700;
        }

        .usuarios-pagination__btn--disabled,
        .usuarios-pagination__btn:disabled {
            color: #cbd5e1;
            background: #ffffff;
            cursor: not-allowed;
            pointer-events: none;
        }

        /* icono svg*/
        /* Select principal con ícono SVG */
        .select-principal,
        select.select-principal,
        .input-principal.select-principal {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;

            width: 100%;
            height: 40px;
            padding-right: 38px !important;

            background-color: #ffffff;
            background-image: url("data:image/svg+xml,%3Csvg width='16' height='16' viewBox='0 0 24 24' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M6 9L12 15L18 9' stroke='%236B7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px 16px;

            cursor: pointer;
        }

        /* Quita flecha nativa en IE/Edge antiguo */
        .select-principal::-ms-expand,
        select.select-principal::-ms-expand {
            display: none;
        }

        /* Focus rojo del estándar */
        .select-principal:focus,
        select.select-principal:focus,
        .input-principal.select-principal:focus {
            border-color: #C90000 !important;
            box-shadow: 0 0 0 2px rgba(201, 0, 0, 0.2) !important;
            outline: none;
        }

        .usuario-rol-select {
            width: 100%;
            height: 40px;
            padding: 0 12px;
            border: 2px solid #D1D5DB;
            border-radius: 8px;
            background: #FFFFFF;
            color: #374151;
            font-size: 13px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .usuario-rol-select:focus {
            border-color: #C90000;
            /* box-shadow: 0 0 0 2px rgba(201, 0, 0, 0.2);*/
        }

        .suspension-duration-btn {
            width: 100%;
            height: 40px;
            padding: 0 12px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background: #FFFFFF;
            color: #374151;
            font-size: 13px;
            font-weight: 500;
            text-align: center;
            cursor: pointer;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease, color 0.2s ease;
        }

        .suspension-duration-btn:hover {
            background: #F9FAFB;
            border-color: #C90000;
            color: #C90000;
        }

        .suspension-duration-btn:focus {
            border-color: #C90000;
            box-shadow: 0 0 0 2px rgba(201, 0, 0, 0.2);
        }

        .suspension-duration-btn.active {
            border-color: #C90000;
            background: #FFF5F5;
            color: #C90000;
            font-weight: 700;
        }
    </style>
</head>

<body class="bg-gray-50 min-h-screen text-gray-800 font-sans">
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

                    <span class="admin-breadcrumb__current">Gestión de usuarios</span>
                </nav>

                <!-- Encabezado -->
                <div class="flex items-top justify-between mb-6">
                    <div class="flex flex-col gap-1">
                        <h1 class="text-[32px] font-bold text-black">Gestión de usuarios</h1>
                        <p class="text-body text-gray-500 mt-0.5">
                            Administra colegiados, staff y sus permisos de acceso al sistema
                        </p>
                    </div>
                    <!--<?php if (!empty($canCreateUser)): ?>
                        <button onclick="abrirModalNuevoUsuario()" class="btn btn-primary rounded-full">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Nuevo Usuario
                        </button>
                    <?php endif; ?> -->
                </div>

                <div class="usuarios-stats">

                    <div class="usuario-stat-card usuario-stat-total">
                        <div class="usuario-stat-icon">
                            <i class="fa-solid fa-users"></i>
                        </div>

                        <div class="usuario-stat-info">
                            <strong id="count-total">0</strong>
                            <span>Total usuarios</span>
                        </div>
                    </div>

                    <div class="usuario-stat-card usuario-stat-activos">
                        <div class="usuario-stat-icon">
                            <i class="fa-solid fa-check"></i>
                        </div>

                        <div class="usuario-stat-info">
                            <strong id="count-activos">0</strong>
                            <span>Activos</span>
                        </div>
                    </div>

                    <div class="usuario-stat-card usuario-stat-inactivos">
                        <div class="usuario-stat-icon">
                            <i class="fa-solid fa-pause"></i>
                        </div>

                        <div class="usuario-stat-info">
                            <strong id="count-inactivos">0</strong>
                            <span>Inactivos</span>
                        </div>
                    </div>

                    <div class="usuario-stat-card usuario-stat-suspendidos">
                        <div class="usuario-stat-icon">
                            <i class="fa-solid fa-ban"></i>
                        </div>

                        <div class="usuario-stat-info">
                            <strong id="count-suspendidos">0</strong>
                            <span>Suspendidos</span>
                        </div>
                    </div>

                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-8">

                    <div class="px-6 py-5 flex items-start justify-between border-b border-gray-100">
                        <div>
                            <h2 class="text-[18px] font-bold text-gray-900">Listado de usuarios</h2>
                            <p class="text-[13px] text-gray-500 mt-1" id="text-resultados-top">Cargando...</p>
                        </div>
                        <div class="px-1 py-4 flex gap-3  border-gray-100 bg-white">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>
                                <input type="text" id="filtro-busqueda"
                                    placeholder="Buscar por nombre, correo o DNI/DOC..."
                                    class="usuarios-filter-control w-full pl-9 pr-3 text-gray-700">
                            </div>
                            <div class="relative w-48 flex-shrink-0">
                                <select id="filtro-rol"
                                    class="select-animado w-full pl-4 pr-10 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#C90000] focus:border-transparent outline-none text-[13px] appearance-none bg-white cursor-pointer transition-all h-[42px]">
                                    <option value="">Todos los roles</option>
                                </select>
                                <i
                                    class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none transition-all duration-200"></i>
                            </div>

                            <div class="relative w-48 flex-shrink-0">
                                <select id="filtro-estado"
                                    class="select-animado w-full pl-4 pr-10 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#C90000] focus:border-transparent outline-none text-[13px] appearance-none bg-white cursor-pointer transition-all h-[42px]">
                                    <option value="">Todos los estados</option>
                                    <option value="1">Activos</option>
                                    <option value="0">Inactivos</option>
                                    <option value="2">Suspendidos</option>
                                </select>
                                <i
                                    class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none transition-all duration-200"></i>
                            </div>
                            <?php if (!empty($canExportUser)): ?>
                                <?php renderBotonPrincipal([
                                    'id' => 'btnExportarUsuarios',
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'slot' => 'Exportar',
                                    'bgColor' => '#858585',
                                    'textColor' => '#FFFFFF',
                                    'borderColor' => '#858585',
                                    'hoverBgColor' => '#FFFFFF',
                                    'hoverTextColor' => '#858585',
                                    'extraClass' => 'usuarios-btn-secondary--filter rounded-[8px]',
                                ]); ?>
                            <?php endif; ?>

                            <?php if (!empty($canCreateUser)): ?>
                                <?php renderBotonPrincipal([
                                    'id' => 'abrirNuevoUsuario',
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'slot' => 'Nuevo usuario',
                                    'bgColor' => '#C90000',
                                    'textColor' => '#FFFFFF',
                                    'borderColor' => '#C90000',
                                    'hoverBgColor' => '#FFFFFF',
                                    'hoverTextColor' => '#C90000',
                                    'iconColor' => '#FFFFFF',
                                    'iconHoverColor' => '#C90000',
                                    'extraClass' => 'usuarios-btn-primary--filter rounded-[8px]',
                                ]); ?>
                            <?php endif; ?>
                        </div>


                    </div>
                    <!-- <div class="px-6 py-4 flex gap-3 border-b border-gray-100 bg-white">
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input type="text" id="filtro-busqueda" placeholder="Buscar por nombre, correo o DNI/DOC..."
                                class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-[13px] focus:outline-none focus:border-primary text-gray-700">
                        </div>
                        <div class="w-56">
                            <select id="filtro-rol"
                                class="w-full px-3 py-2 border border-gray-200 rounded-lg text-[13px] text-gray-600 focus:outline-none focus:border-primary bg-white cursor-pointer">
                                <option value="">Todos los Roles</option>
                            </select>
                        </div>
                        <div class="w-56 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                            </div>
                            <select id="filtro-estado"
                                class="w-full pl-9 pr-3 py-2 border border-gray-200 rounded-lg text-[13px] text-gray-600 focus:outline-none focus:border-primary bg-white cursor-pointer">
                                <option value="">Todos los Estados</option>
                                <option value="1">Activos</option>
                                <option value="0">Inactivos</option>
                                <option value="2">Suspendidos</option>
                            </select>
                        </div>
                    </div>   -->

                    <div class="overflow-x-auto w-full">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class=" border-gray-200 bg-gray-50" style="height:52px;">
                                    <th class="px-5 py-3 text-[12.5px] font-semibold text-gray-600 tracking-wide">
                                        Usuario</th>
                                    <th class="px-5 py-3 text-[12.5px] font-semibold text-gray-600 tracking-wide">
                                        DNI/DOC</th>
                                    <th class="px-5 py-3 text-[12.5px] font-semibold text-gray-600 tracking-wide">Rol
                                    </th>
                                    <th class="px-5 py-3 text-[12.5px] font-semibold text-gray-600 tracking-wide">
                                        Estado</th>
                                    <th class="px-5 py-3 text-[12.5px] font-semibold text-gray-600 tracking-wide">Ultimo
                                        acceso</th>
                                    <?php if ($hasUserActions): ?>
                                        <th class="px-5 py-3 text-center text-[12.5px] font-semibold text-gray-600 tracking-wide">
                                            Acciones</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody id="tabla-usuarios-body">
                            </tbody>
                        </table>
                    </div>

                    <div
                        class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex items-center justify-between rounded-b-[20px]">
                        <span class="text-[13px] text-gray-500 font-medium" id="usuarios-pagination-text">Mostrando 0-0
                            de 0 usuarios</span>
                        <div class="flex gap-2">
                            <button id="usuarios-prev-page"
                                class="w-8 h-8 flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-white hover:text-gray-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fa-solid fa-chevron-left text-[11px]"></i>
                            </button>
                            <button id="usuarios-next-page"
                                class="w-8 h-8 flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-white hover:text-gray-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fa-solid fa-chevron-right text-[11px]"></i>
                            </button>
                        </div>
                    </div>
                </div>

            </main>
        </section>
    </div>

    <div id="modal-nuevo-usuario" class="fixed inset-0 bg-black/40 hidden items-center justify-center p-4"
        style="z-index: 99999;">

        <div class="bg-white rounded-[20px] shadow-2xl w-full max-w-[760px] relative flex flex-col"
            onclick="event.stopPropagation()">

            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-[20px] font-bold text-black">Agregar nuevo usuario</h2>

                <button type="button" onclick="cerrarModalNuevoUsuario()"
                    class="text-gray-400 hover:text-red-500 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6">

                <!-- DATOS PERSONALES -->
                <div class="mb-5">
                    <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-3">
                        Datos Personales
                    </h3>

                    <div class="grid grid-cols-12 gap-3 mb-3">
                        <div class="col-span-3">
                            <label for="new-tipo-doc" class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Tipo de documento
                            </label>

                            <?php renderSelectPrincipal([
                                'name' => 'new_tipo_doc',
                                'id' => 'new-tipo-doc',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Tipo de documento',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div class="col-span-3">
                            <label for="new-num-doc" class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Número de documento
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_num_doc',
                                'id' => 'new-num-doc',
                                'placeholder' => 'Dígitos',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => [
                                    'type' => 'text',
                                    'autocomplete' => 'off',
                                ],
                            ]); ?>
                        </div>

                        <div class="col-span-6">
                            <label for="new-nombres-completos"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Nombre completo
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_nombres_completos',
                                'id' => 'new-nombres-completos',
                                'placeholder' => 'Juan Perez Gomez',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => [
                                    'type' => 'text',
                                    'autocomplete' => 'off',
                                ],
                            ]); ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 gap-3 mb-3">
                        <div class="col-span-6">
                            <label for="new-nacionalidad"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Nacionalidad
                            </label>

                            <?php renderSelectPrincipal([
                                'name' => 'new_nacionalidad',
                                'id' => 'new-nacionalidad',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Seleccionar',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div class="col-span-6">
                            <label class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Género
                            </label>

                            <div class="flex items-center gap-4 h-[40px]">
                                <label class="text-[13px] text-gray-700 flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="new-genero" value="M" checked class="accent-[#C90000]" />
                                    Masculino
                                </label>

                                <label class="text-[13px] text-gray-700 flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="new-genero" value="F" class="accent-[#C90000]" />
                                    Femenino
                                </label>

                                <label class="text-[13px] text-gray-700 flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="new-genero" value="O" class="accent-[#C90000]" />
                                    Otro
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="new-direccion" class="block text-[12px] font-medium text-gray-700 mb-1">
                            Dirección
                        </label>

                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'new_direccion',
                            'id' => 'new-direccion',
                            'placeholder' => 'Dirección de domicilio(Opcional)',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                            'attributes' => [
                                'type' => 'text',
                                'autocomplete' => 'off',
                            ],
                        ]); ?>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="new-departamento"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Departamento
                            </label>

                            <?php renderSelectPrincipal([
                                'name' => 'new_departamento',
                                'id' => 'new-departamento',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Departamento',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div>
                            <label for="new-provincia"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Provincia
                            </label>

                            <?php renderSelectPrincipal([
                                'name' => 'new_provincia',
                                'id' => 'new-provincia',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Provincia',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div>
                            <label for="new-distrito" class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Distrito
                            </label>

                            <?php renderSelectPrincipal([
                                'name' => 'new_distrito',
                                'id' => 'new-distrito',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Distrito',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>
                    </div>
                </div>

                <!-- CONTACTO Y CUENTA -->
                <div>
                    <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-3">
                        Contacto y cuenta
                    </h3>

                    <div class="grid grid-cols-12 gap-3 mb-3">
                        <div class="col-span-3">
                            <label for="new-telefono" class="block text-[12px] font-medium text-gray-700 mb-1">
                                Teléfono fijo
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_telefono',
                                'id' => 'new-telefono',
                                'placeholder' => 'Opcional',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => [
                                    'type' => 'tel',
                                    'autocomplete' => 'off',
                                ],
                            ]); ?>
                        </div>

                        <div class="col-span-3">
                            <label for="new-celular" class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Celular
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_celular',
                                'id' => 'new-celular',
                                'placeholder' => 'Número',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => [
                                    'type' => 'tel',
                                    'autocomplete' => 'off',
                                ],
                            ]); ?>
                        </div>

                        <div class="col-span-3">
                            <label for="new-correo" class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Email
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_correo',
                                'id' => 'new-correo',
                                'placeholder' => 'correo@ejemplo.com',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => [
                                    'type' => 'email',
                                    'autocomplete' => 'off',
                                ],
                            ]); ?>
                        </div>

                        <div class="col-span-3 relative">
                            <label for="btn-roles" class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Rol
                            </label>
                            <button type="button" id="btn-roles" onclick="toggleRolesDropdown(event)"
                                class="usuario-rol-select flex items-center justify-between text-left cursor-pointer">
                                <span id="roles-texto" class="truncate pr-2">Seleccionar</span>

                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div id="roles-dropdown"
                                class="hidden absolute top-full left-0 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl z-20 max-h-40 overflow-y-auto py-1">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-4">
                            <label for="new-username" class="block text-[12px] font-medium text-gray-700 mb-1">
                                Nombre de usuario
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_username',
                                'id' => 'new-username',
                                'placeholder' => '',
                                'extraClass' => 'input-principal--readonly',
                                'textColor' => '#6B7280',
                                'attributes' => [
                                    'type' => 'text',
                                    'readonly' => 'readonly',
                                ],
                            ]); ?>
                        </div>

                        <div class="col-span-4 relative">
                            <label for="new-contrasena"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Contraseña
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_contrasena',
                                'id' => 'new-contrasena',
                                'placeholder' => 'Contraseña',
                                'extraClass' => 'input-validar pr-9',
                                'textColor' => '#374151',
                                'attributes' => [
                                    'type' => 'password',
                                    'autocomplete' => 'new-password',
                                ],
                            ]); ?>

                            <button type="button" onclick="toggleVerContrasena('new-contrasena', this)"
                                class="absolute right-3 top-[32px] text-gray-400 hover:text-gray-600">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>

                        <div class="col-span-4">
                            <label class="block text-[12px] font-medium text-gray-700 mb-1">
                                Estado
                            </label>

                            <div class="flex items-center gap-4 h-[40px]">
                                <label class="text-[13px] text-gray-700 flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="new-estado" value="1" checked class="accent-[#C90000]" />
                                    Activo
                                </label>

                                <label class="text-[13px] text-gray-700 flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="new-estado" value="0" class="accent-[#C90000]" />
                                    Inactivo
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 flex items-center justify-end gap-3">

                <?php renderBotonTerciario([
                    'id' => 'btnCancelarNuevoUsuario',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Cancelar',
                    'onclick' => 'cerrarModalNuevoUsuario()',
                    'bgColor' => '#858585',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#858585',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#858585',
                    'extraClass' => 'rounded-[8px]',
                ]); ?>

                <?php renderBotonTerciario([
                    'id' => 'btnGuardarNuevoUsuario',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Guardar',
                    'onclick' => 'crearNuevoUsuario()',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'hoverBorderColor' => '#C90000',
                    'extraClass' => 'rounded-[8px]',
                ]); ?>

            </div>

        </div>
    </div>
    <div id="modal-suspender" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-[20px] shadow-2xl w-full max-w-[500px] relative flex flex-col"
            onclick="event.stopPropagation()">

            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-[20px] font-bold text-black">Suspender usuario</h2>
                <button onclick="cerrarModalSuspender()" class="text-gray-400 hover:text-red-500 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6">
                <p class="text-body text-gray-500 leading-relaxed mb-5">
                    Configura la duración de la suspensión para <span id="suspension-nombre"
                        class="font-bold text-gray-900"></span>. El usuario no podrá acceder al sistema durante este
                    periodo.
                </p>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" onclick="seleccionarDuracion(this, 'dias')"
                            class="btn-duracion suspension-duration-btn active">
                            Por días
                        </button>

                        <button type="button" onclick="seleccionarDuracion(this, 'semanas')"
                            class="btn-duracion suspension-duration-btn">
                            Por semanas
                        </button>

                        <button type="button" onclick="seleccionarDuracion(this, 'meses')"
                            class="btn-duracion suspension-duration-btn">
                            Por meses
                        </button>

                        <button type="button" onclick="seleccionarDuracion(this, 'fecha')"
                            class="btn-duracion suspension-duration-btn">
                            Hasta fecha
                        </button>
                    </div>

                    <div>
                        <label id="label-cantidad"
                            class="block text-[12px] font-medium text-gray-700 mb-1 required">Cantidad de
                            días</label>
                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'input_duracion',
                            'id' => 'input-duracion',
                            'placeholder' => 'Ingrese la duración',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                            'attributes' => [
                                'type' => 'number',
                                'value' => '7',
                                'min' => '1',
                                'oninput' => 'actualizarResumenSuspension()',
                            ],
                        ]); ?>
                    </div>

                    <div class="bg-[#FEE2E2] border border-red-200 rounded-lg p-3 flex gap-3 items-start mt-2">
                        <svg class="w-5 h-5 text-[#DC2626] shrink-0" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <div>
                            <p class="text-[12.5px] font-bold text-[#DC2626] mb-0.5">Resumen de suspensión</p>
                            <p id="texto-resumen" class="text-[12.5px] text-[#DC2626]">El usuario estará suspendido
                                durante 7 días</p>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="px-6 py-4 flex items-center justify-end gap-3 border-t border-gray-100 bg-gray-50 rounded-b-[20px]">

                <?php renderBotonTerciario([
                    'id' => 'btnCancelarSuspension',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Cancelar',
                    'onclick' => 'cerrarModalSuspender()',
                    'bgColor' => '#858585',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#858585',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#858585',
                    'extraClass' => 'rounded-[8px]',
                ]); ?>

                <?php renderBotonTerciario([
                    'id' => 'btn-confirmar-suspension',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Confirmar suspensión',
                    'onclick' => 'confirmarSuspension()',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'hoverBorderColor' => '#C90000',
                    'extraClass' => 'rounded-[8px]',
                ]); ?>

            </div>

        </div>
    </div>

    <div id="modal-editar-usuario" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-[20px] shadow-2xl w-full max-w-[640px] relative flex flex-col"
            onclick="event.stopPropagation()">

            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-[20px] font-bold text-black">Editar datos de usuario</h2>

                <button type="button" onclick="cerrarModalEditar()"
                    class="text-gray-400 hover:text-red-500 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6">
                <input type="hidden" id="edit-usu-id">

                <!-- UBICACIÓN -->
                <div class="mb-5">
                    <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-3">
                        Ubicación
                    </h3>

                    <div class="mb-3">
                        <label for="edit-direccion" class="block text-[12px] font-medium text-gray-700 mb-1">
                            Dirección
                        </label>

                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'edit_direccion',
                            'id' => 'edit-direccion',
                            'placeholder' => 'Dirección de domicilio(Opcional)',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                            'attributes' => [
                                'type' => 'text',
                                'autocomplete' => 'off',
                            ],
                        ]); ?>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="edit-departamento"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Departamento
                            </label>

                            <?php renderSelectPrincipal([
                                'name' => 'edit_departamento',
                                'id' => 'edit-departamento',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Departamento',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div>
                            <label for="edit-provincia"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Provincia
                            </label>

                            <?php renderSelectPrincipal([
                                'name' => 'edit_provincia',
                                'id' => 'edit-provincia',
                                'selectedValue' => '',
                                'options' => [
                                    ['value' => '', 'label' => 'Provincia'],
                                ],
                                'placeholder' => 'Provincia',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div>
                            <label for="edit-distrito"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Distrito
                            </label>

                            <?php renderSelectPrincipal([
                                'name' => 'edit_distrito',
                                'id' => 'edit-distrito',
                                'selectedValue' => '',
                                'options' => [
                                    ['value' => '', 'label' => 'Distrito'],
                                ],
                                'placeholder' => 'Distrito',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>
                    </div>
                </div>

                <!-- CONTACTO Y PERMISOS -->
                <div>
                    <h3 class="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-3">
                        Contacto y Permisos
                    </h3>

                    <div class="grid grid-cols-12 gap-3 mb-3">
                        <div class="col-span-4">
                            <label for="edit-telefono" class="block text-[12px] font-medium text-gray-700 mb-1">
                                Teléfono fijo
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'edit_telefono',
                                'id' => 'edit-telefono',
                                'placeholder' => 'Opcional',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => [
                                    'type' => 'tel',
                                    'autocomplete' => 'off',
                                ],
                            ]); ?>
                        </div>

                        <div class="col-span-4">
                            <label for="edit-celular" class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Celular
                            </label>

                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'edit_celular',
                                'id' => 'edit-celular',
                                'placeholder' => 'Celular',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => [
                                    'type' => 'tel',
                                    'autocomplete' => 'off',
                                ],
                            ]); ?>
                        </div>

                        <div class="col-span-4 relative">
                            <label for="edit-btn-roles"
                                class="block text-[12px] font-medium text-gray-700 mb-1 required">
                                Roles asignados
                            </label>

                            <button type="button" id="edit-btn-roles" onclick="toggleRolesDropdownEdit(event)"
                                class="usuario-rol-select flex items-center justify-between text-left cursor-pointer">
                                <span id="edit-roles-texto" class="truncate pr-2">
                                    Seleccionar
                                </span>

                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div id="edit-roles-dropdown"
                                class="hidden absolute top-full left-0 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl z-20 max-h-40 overflow-y-auto py-1">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit-correo" class="block text-[12px] font-medium text-gray-700 mb-1 required">
                            Email
                        </label>

                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'edit_correo',
                            'id' => 'edit-correo',
                            'placeholder' => 'correo@ejemplo.com',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                            'attributes' => [
                                'type' => 'email',
                                'autocomplete' => 'off',
                            ],
                        ]); ?>
                    </div>

                    <!-- Botón para revelar el campo de contraseña -->
                    <div id="edit-btn-cambiar-contrasena-container" class="mt-2">
                        <button type="button" onclick="mostrarCampoContrasenaEdit()"
                            class="flex items-center gap-1.5 px-3 py-2.5 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 bg-gray-50 hover:bg-gray-100 transition-colors cursor-pointer w-full justify-center">
                            <svg class="w-3.5 h-3.5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m0 0a2 2 0 01-2 2m2-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3m-6 0a6 6 0 1112 0v-1m0 1H9" />
                            </svg>
                            Cambiar contraseña
                        </button>
                    </div>

                    <!-- Contenedor del input de contraseña, inicia oculto -->
                    <div class="relative hidden animate-fadeIn" id="edit-contrasena-container">
                        <label for="edit-contrasena" class="block text-[12px] font-medium text-gray-700 mb-1">
                            Contraseña (Dejar en blanco para mantener la actual)
                        </label>

                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'edit_contrasena',
                            'id' => 'edit-contrasena',
                            'placeholder' => 'Nueva contraseña (Opcional)',
                            'extraClass' => 'input-validar pr-9',
                            'textColor' => '#374151',
                            'attributes' => [
                                'type' => 'password',
                                'autocomplete' => 'new-password',
                            ],
                        ]); ?>

                        <button type="button" onclick="toggleVerContrasena('edit-contrasena', this)"
                            class="absolute right-3 top-[32px] text-gray-400 hover:text-gray-600">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div
                class="px-6 py-4 flex items-center justify-end gap-3 border-t border-gray-100 bg-gray-50 rounded-b-[20px]">
                <?php renderBotonTerciario([
                    'id' => 'btnCancelarEditarUsuario',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Cancelar',
                    'onclick' => 'cerrarModalEditar()',
                    'bgColor' => '#858585',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#858585',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#858585',
                    'extraClass' => 'rounded-[8px]',
                ]); ?>

                <?php renderBotonTerciario([
                    'id' => 'btnGuardarEditarUsuario',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Guardar',
                    'onclick' => 'guardarEdicionUsuario()',
                    'bgColor' => '#C90000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#C90000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#C90000',
                    'hoverBorderColor' => '#C90000',
                    'extraClass' => 'rounded-[8px]',
                ]); ?>
            </div>
        </div>
    </div>

    <!-- MODAL: VER DETALLES DE USUARIO -->
    <div id="modal-ver-usuario" class="fixed inset-0 bg-black/40 z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-[20px] shadow-2xl w-full max-w-[600px] relative flex flex-col max-h-[90vh]"
            onclick="event.stopPropagation()">

            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-[20px] font-bold text-black flex items-center gap-2">
                    <svg class="w-6 h-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    Detalles del usuario
                </h2>
                <button onclick="cerrarModalVerUsuario()" class="text-gray-400 hover:text-red-500 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Content (Scrollable) -->
            <div class="p-6 overflow-y-auto space-y-6" style="max-height: calc(90vh - 120px);">
                <!-- User Profile Header Summary -->
                <div class="flex items-center gap-4 bg-gray-50 rounded-2xl p-4 border border-gray-100">
                    <div id="ver-usuario-avatar" class="w-16 h-16 rounded-full flex items-center justify-center text-[20px] font-bold bg-[#e0f2fe] text-[#0284c7] flex-shrink-0">
                        --
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 id="ver-usuario-nombre" class="text-[18px] font-bold text-gray-900 truncate">--</h3>
                        <p id="ver-usuario-correo" class="text-[13px] text-gray-500 truncate">--</p>
                        <div class="flex flex-wrap items-center gap-2 mt-1.5" id="ver-usuario-chips">
                            <!-- Status and Roles Chips go here -->
                        </div>
                    </div>
                </div>

                <!-- Detail Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Personal Info Card -->
                    <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm space-y-3">
                        <h4 class="text-[13px] font-bold text-gray-700 border-b border-gray-100 pb-2 mb-2 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                            Información Personal
                        </h4>
                        <div>
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Tipo y Número Doc.</div>
                            <div id="ver-usuario-doc" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Género</div>
                            <div id="ver-usuario-genero" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Nacionalidad</div>
                            <div id="ver-usuario-nacionalidad" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                    </div>

                    <!-- Account Info Card -->
                    <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm space-y-3">
                        <h4 class="text-[13px] font-bold text-gray-700 border-b border-gray-100 pb-2 mb-2 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                            Cuenta del Sistema
                        </h4>
                        <div>
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Nombre de usuario</div>
                            <div id="ver-usuario-username" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Cargos / Roles</div>
                            <div id="ver-usuario-roles-list" class="flex flex-wrap gap-1 mt-1">--</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Último acceso</div>
                            <div id="ver-usuario-ultimo-acceso" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                    </div>
                </div>

                <!-- Contact & Location Card -->
                <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm space-y-4">
                    <h4 class="text-[13px] font-bold text-gray-700 border-b border-gray-100 pb-2 mb-2 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L22 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                        Contacto y Ubicación
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Celular</div>
                            <div id="ver-usuario-celular" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Teléfono Fijo</div>
                            <div id="ver-usuario-telefono" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Dirección</div>
                            <div id="ver-usuario-direccion" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="text-[11px] uppercase font-bold text-gray-400 tracking-wider mb-0.5">Ubicación (Ubigeo)</div>
                            <div id="ver-usuario-ubigeo" class="text-[13px] font-semibold text-gray-800">--</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 border-t border-gray-100 flex justify-end">
                <button type="button" onclick="cerrarModalVerUsuario()" class="h-10 px-6 rounded-xl bg-gray-100 text-gray-700 font-medium text-[14px] hover:bg-gray-200 transition-colors">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>
    <script src="../../assets/js/usuarios.js?v=<?php echo time(); ?>"></script>
</body>

</html>