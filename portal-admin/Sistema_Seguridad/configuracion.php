<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('identidad_visual', 'view');
$canEditVisual = hasPermission('identidad_visual', 'edit');

$botonTerciarioRojoConfig = [
    'bgColor' => '#C90000',
    'textColor' => '#FFFFFF',
    'borderColor' => '#C90000',
    'hoverBgColor' => '#FFFFFF',
    'hoverTextColor' => '#C90000',
    'iconColor' => '#FFFFFF',
    'iconHoverColor' => '#C90000',
    'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
];

$pageTitle = 'Identidad Visual';
$currentSection = 'estructura';
$currentSubsection = 'identidad_visual';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <?php include __DIR__ . '/../partials/admin_head.php'; ?>


    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel</title>

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Pickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@simonwep/pickr/dist/themes/monolith.min.css" />

    <style>
        /* H1 32px/700 · H2 24px/700 · H3 20px/600
           Cuerpo 14px/400 · Botones 13px/400 · Small 12px/400 */
        h1 {
            font-size: 32px;
            font-weight: 700;
        }



        h2 {
            font-size: 24px;
            font-weight: 700;
        }

        h3 {
            font-size: 20px;
            font-weight: 600;
        }

        /* =============================================
           BOTONES (ICS: BOTONES)
           Height 34px · Padding 7px 14px · gap ícono-etiqueta 4px
           Primario  #0088FF → hover #0067C2
           Secundario #8E8E93 → hover #565659
           Destructivo #FF383C → hover #B92A2D
           Deshabilitado: mismo color 40% opacidad
           Primera letra mayúscula · verbo infinitivo
           ============================================= */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            height: 34px;
            padding: 7px 14px;
            border-radius: 10%;
            font-size: 13px;
            font-weight: 400;
            cursor: pointer;
            transition: background-color .2s, opacity .2s;
            white-space: nowrap;
            border: none;
        }

        .btn:disabled {
            opacity: 1;
            cursor: not-allowed;
            filter: opacity(0.4);
        }

        /* Primario */
        .btn-primary {
            background-color: #0088FF;
            color: #ffffff;
        }

        .btn-primary:hover:not(:disabled) {
            background-color: #0067C2;
        }

        /* Secundario */
        .btn-secondary {
            background-color: #8E8E93;
            color: #ffffff;
        }

        .btn-secondary:hover:not(:disabled) {
            background-color: #565659;
        }

        /* Destructivo */
        .btn-destructive {
            background-color: #FF383C;
            color: #ffffff;
        }

        .btn-destructive:hover:not(:disabled) {
            background-color: #B92A2D;
        }

        /* Botón circular (solo ícono) — editor / acciones */
        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 500px;
            border: none;
            cursor: pointer;
            transition: opacity .2s;
        }

        .btn-icon:hover:not(:disabled) {
            opacity: .85;
        }

        .btn-icon svg {
            display: block;
            margin: 0;
        }

        /* =============================================
           INPUTS (ICS: INPUTS)
           Height 40px · border-radius 10px
           Padding H 12px · Padding V 6px
           Label → gap 8px → Input → gap 4px → mensaje
           ============================================= */
        .field-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            /* separación label-input */
        }

        .field-label {
            font-size: 14px;
            font-weight: 600;
            color: #374151;
        }

        .field-label.required::after {
            content: " *";
            color: #FF383C;
            font-weight: 600;
            margin-left: 2px;
        }

        .field-input {
            height: 40px;
            width: 100%;
            padding: 6px 12px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 400;
            color: #111827;
            background: #ffffff;
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .field-input::placeholder {
            color: #9ca3af;
        }

        .field-input:focus {
            border-color: #c90000;
            /* box-shadow: 0 0 0 3px rgba(201, 0, 0, 0.12);*/

        }

        /* Error state */
        .field-input.error {
            border-color: #FF383C;
        }

        .field-error {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-top: 4px;
            /* separación input-mensaje */
            font-size: 12px;
            color: #FF383C;
        }

        /* =============================================
           UPLOAD ZONE — Subir Archivo (ICS: SUBIR ARCHIVO)
           Border-radius 20px · border 2px dashed
           Padding interno 24px–32px
           Ícono → gap 16px → título → gap 8px → subtítulo
           Estados: default, hover/pressed
           ============================================= */
        .upload-zone {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 16px;
            border: 2px dashed #93c5fd;
            border-radius: 20px;
            padding: 28px 24px;
            background: #eff6ff;
            cursor: pointer;
            transition: background-color .2s, border-color .2s;
            text-align: center;
        }

        .upload-zone:hover,
        .upload-zone.pressed {
            background: #dbeafe;
            border-color: #60a5fa;
        }

        .upload-zone .upload-icon {
            /* separación ícono → título: 16px (gap cubre esto) */
            margin-bottom: 8px;
            /* gap ícono-título */
        }

        .upload-zone .upload-title {
            font-size: 14px;
            font-weight: 600;
            color: #0088FF;
            margin-bottom: 0;
        }

        .upload-zone .upload-subtitle {
            font-size: 12px;
            font-weight: 400;
            color: #6b7280;
            margin-top: 0;
        }

        .upload-zone-compact {
            padding: 14px 14px;
            min-height: 120px;
        }

        .upload-zone-compact .upload-icon svg {
            width: 28px;
            height: 28px;
        }

        .upload-zone-compact .upload-title {
            font-size: 13px;
        }

        .upload-zone-compact .upload-subtitle {
            font-size: 11px;
        }

        .upload-zone-compact .replace-label {
            font-size: 11px;
            padding: 4px 8px;
        }

        .simbologia-row-grid {
            grid-template-columns: minmax(160px, 200px) 1fr;
        }

        .simbologia-row .field-label {
            display: block;
            font-size: 13px;
            margin-bottom: 4px;
        }

        .simbologia-row .field-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }

        .simbologia-row .field-input,
        .simbologia-row textarea {
            font-size: 13px;
        }

        .simbologia-row .sim-nombre {
            max-width: 280px;
        }

        .simbologia-row .sim-abreviatura {
            max-width: 110px;
        }

        .simbologia-row .grid.gap-2.md\:grid-cols-\[1\.15fr_0\.7fr_auto\] {
            align-items: start;
            grid-template-columns: minmax(0, 1fr) minmax(0, 0.75fr) minmax(0, 220px);
        }

        #simbologia-colores-content .simbologia-row .grid.gap-2.md\:grid-cols-\[1\.15fr_0\.7fr_auto\] {
            display: grid !important;
            align-items: start;
            grid-template-columns: minmax(0, 1fr) minmax(0, 0.7fr) minmax(0, 220px) !important;
            gap: 0.5rem !important;
        }

        #simbologia-colores-content .simbologia-row .field-group {
            min-width: 0 !important;
        }

        #simbologia-colores-content .simbologia-row .sim-color-name {
            max-width: 280px !important;
            width: 100% !important;
        }

        #simbologia-colores-content .simbologia-row .sim-color-abreviatura {
            max-width: 110px !important;
            width: 100% !important;
        }

        .simbologia-row .flex.items-center.justify-end.gap-2.flex-nowrap {
            gap: 0.5rem;
            align-items: center;
            justify-content: flex-end;
            min-width: 0;
        }

        .simbologia-row .flex.items-center.justify-end.gap-2.flex-nowrap>button {
            align-self: flex-end;
            margin-top: 0;
            margin-bottom: 0;
        }

        .simbologia-row .switch-wrapper {
            position: relative;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0;
            padding-top: 22px;
        }

        .simbologia-row .switch-wrapper .switch-track {
            margin-left: -6px;
        }

        .simbologia-row .switch-wrapper::before {
            position: absolute;
            top: 0;
            left: 0;
            content: "Visible";
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            letter-spacing: .02em;
        }

        .simbologia-row .btn-destructive {
            margin-top: 22px;
        }

        .simbologia-row.simbologia-row-disabled {
            filter: grayscale(100%);
            opacity: 0.6;
        }

        .simbologia-row.simbologia-row-disabled .field-input,
        .simbologia-row.simbologia-row-disabled textarea,
        .simbologia-row.simbologia-row-disabled .color-picker,
        .simbologia-row.simbologia-row-disabled .switch-wrapper {
            opacity: 0.8;
        }

        @media (max-width: 900px) {
            .simbologia-row-grid {
                grid-template-columns: 1fr;
            }
        }

        .switch-wrapper {
            display: inline-flex;
            align-items: center;
            cursor: pointer;
        }

        .switch-input {
            display: none;
        }

        .switch-track {
            position: relative;
            width: 64px;
            height: 34px;
            padding: 2px;
            border-radius: 100px;
            background-color: rgba(60, 60, 67, 0.3);
            transition: background-color .25s ease;
            flex-shrink: 0;
        }

        .switch-thumb {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 30px;
            height: 30px;
            border-radius: 100%;
            background: #ffffff;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .25);
            transition: transform .25s ease;
        }

        /* 🔹 Estado activado */
        .switch-input:checked+.switch-track {
            background-color: #c90000;
            /* 100% opacidad */
        }

        .switch-input:checked+.switch-track .switch-thumb {
            transform: translateX(30px);
        }

        /* =============================================
           TABS PRINCIPALES
           fondo contenedor gris · tab activo fondo blanco + sombra
           ============================================= */
        .tab-bar {
            display: flex;
            background: #e5e7eb;
            border-radius: 10px;
            padding: 6px;
            gap: 6px;
        }

        .tab-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 34px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 400;
            color: #6b7280;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: background .15s, color .15s, box-shadow .15s;
            white-space: nowrap;
        }

        .tab-btn:hover {
            background: #d1d5db;
        }

        .tab-btn.active {
            background: #ffffff;
            color: #111827;
            font-weight: 600;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .12);
        }

        .tab-btn i {
            font-size: 14px;
        }

        /* Sub-tabs colores */
        .color-tab-bar {
            display: flex;
            background: #f3f4f6;
            border-radius: 8px;
            padding: 4px;
            gap: 4px;
            margin-bottom: 24px;
        }

        .color-tab-btn {
            flex: 1;
            height: 34px;
            padding: 0 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 400;
            color: #6b7280;
            background: transparent;
            border: none;
            cursor: pointer;
            transition: background .15s, color .15s, box-shadow .15s;
        }

        .color-tab-btn:hover {
            background: #e5e7eb;
        }

        .color-tab-btn.active {
            background: #ffffff;
            color: #111827;
            font-weight: 600;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .1);
        }

        /* =============================================
           COLOR PICKER INLINE
           Input color + input texto sincronizados
           ============================================= */
        .color-field-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .color-text-input {
            flex: 1;
            height: 40px;
            padding: 6px 12px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 14px;
            /* igual */
            font-weight: 400;
            /* igual */
            font-family: 'Inter', sans-serif;
            /* igual */
            outline: none;
        }

        .color-text-input:focus {
            border-color: #c90000;
            /*box-shadow: 0 0 0 3px rgba(201, 0, 0, 0.12);*/
        }

        .color-picker {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 2px solid #d1d5db;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .color-picker:hover {
            border-color: #0088FF;
        }

        .pickr .pcr-button {
            border: 2px solid #d1d5db !important;
            border-radius: 10px !important;
        }

        /* hover */
        .pickr .pcr-button:hover {
            border-color: #0088FF !important;
        }

        /* =============================================
           TABLA REDES SOCIALES
           Row height 48-56px · padding celda 12px H 8px V
           Border-radius contenedor 16px
           ============================================= */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .data-table thead th {
            padding: 8px 12px;
            text-align: left;
            vertical-align: middle;
            font-size: 13px;
            font-weight: 600;
            color: #6b7280;
            border-bottom: 1px solid #f3f4f6;
        }

        .data-table thead th:first-child,
        .data-table td.social-icon-cell {
            text-align: center;
        }

        .data-table tbody tr {
            border-bottom: 1px solid #f3f4f6;
            transition: background .15s;
            height: 52px;
        }

        .data-table tbody tr:hover {
            background: #f9fafb;
        }

        .data-table tbody td {
            padding: 8px 12px;
            vertical-align: middle;
        }

        /* Upload zone pequeña (ícono de red social) */
        .upload-zone-sm {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border: 2px dashed #93c5fd;
            border-radius: 12px;
            background: #eff6ff;
            cursor: pointer;
            transition: background .2s, border-color .2s;
        }

        .upload-zone-sm:hover {
            background: #dbeafe;
            border-color: #60a5fa;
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


        .admin-page {
            padding: 32px !important;
        }



        <?php if (!$canEditVisual): ?>
            .no-edit .btn,
            .no-edit .btn-icon {
                display: none !important;
            }

            .no-edit .upload-zone,
            .no-edit .upload-zone-sm,
            .no-edit .switch-wrapper,
            .no-edit .field-input,
            .no-edit .color-picker,
            .no-edit .color-text-input,
            .no-edit .pi-search-input,
            .no-edit .pi-select {
                pointer-events: none;
                opacity: .65;
            }

            .no-edit .field-input,
            .no-edit .pi-select,
            .no-edit .color-text-input {
                background: #f3f4f6;
            }

        <?php endif; ?>

        /* TOAST NOTIFICATIONS (copiado de Permisos.php) - SIEMPRE DISPONIBLE */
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
    </style>

</head>

<body class="bg-gray-50 min-h-screen font-sans<?php echo $canEditVisual ? '' : ' no-edit'; ?>">
    <?php include __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <!-- CONTENIDO PRINCIPAL -->
        <section class="admin-content">


            <main class="admin-page">
                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <a href="#">Estructura</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Identidad visual</span>
                </nav>

                <div>

                    <!-- ── Encabezado ── -->
                    <div class="flex items-start justify-between mb-6">

                        <!-- TEXTO -->
                        <div class="flex-1">
                            <h1 class="text-[32px] font-bold text-gray-900">Identidad visual</h1>
                            <p class="text-gray-500 whitespace-nowrap">
                                Personaliza la apariencia del portal web del CPL
                            </p>
                        </div>

                        <!-- BOTONES -->
                        <div class="flex justify-end gap-3">
                            <?php if ($canEditVisual): ?>
                                <?php renderBotonPrincipal([
                                    'id' => 'btnCancelarIdentidad',
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'onclick' => 'cancelarCambios()',
                                    'icon' => $basePath . '/assets/img/close_app.svg',
                                    'slot' => 'Cancelar',
                                    'bgColor' => '#8E8E93',
                                    'textColor' => '#FFFFFF',
                                    'borderColor' => '#8E8E93',
                                    'hoverBgColor' => '#FFFFFF',
                                    'hoverTextColor' => '#8E8E93',
                                    'hoverBorderColor' => '#8E8E93',
                                    'iconColor' => '#FFFFFF',
                                    'iconHoverColor' => '#8E8E93',
                                    'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
                                ]); ?>

                                <?php renderBotonPrincipal([
                                    'id' => 'btnGuardar',
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'onclick' => 'guardarIdentidad()',
                                    'icon' => $basePath . '/assets/img/save_app.svg',
                                    'slot' => 'Guardar cambios',
                                    'bgColor' => '#C90000',
                                    'textColor' => '#FFFFFF',
                                    'borderColor' => '#C90000',
                                    'hoverBgColor' => '#FFFFFF',
                                    'hoverTextColor' => '#C90000',
                                    'iconColor' => '#FFFFFF',
                                    'iconHoverColor' => '#C90000',
                                    'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
                                ]); ?>
                            <?php endif; ?>
                        </div>

                    </div>

                    <!-- ── Tabs principales ── -->
                    <div class="tab-bar mb-6" id="main-tabs">

                        <button class="tab-btn active" data-tab="logos">
                            <i class="fa-solid fa-image"></i>
                            Logos
                        </button>

                        <button class="tab-btn" data-tab="simbologia">
                            <i class="fa-solid fa-shapes"></i>
                            Simbología
                        </button>

                        <button class="tab-btn" data-tab="colores">
                            <i class="fa-solid fa-palette"></i>
                            Colores
                        </button>

                        <button class="tab-btn" data-tab="redes">
                            <i class="fa-solid fa-share-nodes"></i>
                            Redes sociales
                        </button>

                        <button class="tab-btn" data-tab="contacto">
                            <i class="fa-solid fa-envelope"></i>
                            Contacto
                        </button>

                        <button class="tab-btn" data-tab="faq">
                            <i class="fa-solid fa-circle-question"></i>
                            Preguntas frecuentes
                        </button>

                    </div>

                    <!-- ════════════════════════════
                         TAB: LOGOS
                         ════════════════════════════ -->
                    <div class="tab-content" id="logos-content">
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                            <!-- H2 24px/700 -->
                            <h2 class="text-[20px] font-bold text-gray-800 mb-6">
                                Logos del portal
                            </h2>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                                <!-- Logo Principal -->
                                <div class="field-group">
                                    <label class="field-label">Logo principal</label>
                                    <div class="upload-zone relative overflow-hidden"
                                        onclick="document.getElementById('logo-principal-input').click()"
                                        id="zone-logo-principal">
                                        <div class="upload-content flex flex-col items-center justify-center gap-2">
                                            <div class="upload-icon">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-blue-300"
                                                    fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                    stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                            <p class="upload-title text-sm font-semibold">Selecciona tu archivo</p>
                                            <p class="upload-subtitle text-xs text-gray-500">PNG, JPG o SVG · máx. 10 MB
                                            </p>
                                        </div>
                                        <img id="preview-logo-principal"
                                            class="hidden absolute inset-0 w-full h-full object-contain p-2 bg-white" />
                                        <span
                                            class="replace-label hidden absolute bottom-2 left-2 text-white text-xs px-2 py-1 rounded"
                                            style="background-color: #8E8E93;">Subir nuevo logo</span>
                                        <input type="file" id="logo-principal-input" class="hidden"
                                            accept=".png,.jpg,.jpeg,.svg"
                                            onchange="handleImagePreview(this, 'preview-logo-principal')" />
                                    </div>
                                </div>

                                <!-- Logo Modo Oscuro -->
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Logo modo oscuro</h3>
                                    </label>
                                    <div class="upload-zone relative overflow-hidden"
                                        onclick="document.getElementById('logo-oscuro-input').click()"
                                        id="zone-logo-oscuro">
                                        <div class="upload-content flex flex-col items-center justify-center gap-2">
                                            <div class="upload-icon">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-blue-300"
                                                    fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                    stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                            <p class="upload-title text-sm font-semibold">Selecciona tu archivo</p>
                                            <p class="upload-subtitle text-xs text-gray-500">PNG, JPG o SVG · máx. 10 MB
                                            </p>
                                        </div>
                                        <img id="preview-logo-oscuro"
                                            class="hidden absolute inset-0 w-full h-full object-contain p-2 bg-gray-900" />
                                        <span
                                            class="replace-label hidden absolute bottom-2 left-2 text-white text-xs px-2 py-1 rounded"
                                            style="background-color: #8E8E93;">Subir nuevo logo</span>
                                        <input type="file" id="logo-oscuro-input" class="hidden"
                                            accept=".png,.jpg,.jpeg,.svg"
                                            onchange="handleImagePreview(this, 'preview-logo-oscuro')" />
                                    </div>
                                </div>

                                <!-- Favicon -->
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Favicon</h3>
                                    </label>
                                    <div class="upload-zone relative overflow-hidden"
                                        onclick="document.getElementById('favicon-input').click()" id="zone-favicon">
                                        <div class="upload-content flex flex-col items-center justify-center gap-2">
                                            <div class="upload-icon">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-blue-300"
                                                    fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                    stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                            <p class="upload-title text-sm font-semibold">Selecciona tu archivo</p>
                                            <p class="upload-subtitle text-xs text-gray-500">ICO, PNG, JPG o SVG · máx.
                                                1 MB</p>
                                        </div>
                                        <img id="preview-favicon"
                                            class="hidden absolute inset-0 w-full h-full object-contain p-2 bg-white" />
                                        <span
                                            class="replace-label hidden absolute bottom-2 left-2 text-white text-xs px-2 py-1 rounded"
                                            style="background-color: #8E8E93;">Subir nuevo favicon</span>
                                        <input type="file" id="favicon-input" class="hidden"
                                            accept=".ico,.png,.jpg,.jpeg,.svg"
                                            onchange="handleImagePreview(this, 'preview-favicon')" />
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- ════════════════════════════
                         TAB: SIMBOLOGÍA
                         ════════════════════════════ -->
                    <div class="tab-content hidden" id="simbologia-content">
                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                            <div class="flex flex-col gap-4">
                                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-2">
                                    <div>
                                        <h2 class="text-[20px] font-bold text-gray-800">Simbología institucional</h2>
                                    </div>
                                </div>

                                <div class="color-tab-bar sub-tab-bar mb-4" id="simbologia-subtabs">
                                    <button class="color-tab-btn active" data-subtab="simbologia-list">Simbología
                                        institucional</button>
                                    <button class="color-tab-btn" data-subtab="simbologia-colores">Colores
                                        institucionales</button>
                                </div>

                                <div class="sub-tab-content" id="simbologia-list-content">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-800">Lista de símbolos</h3>
                                        <?php if ($canEditVisual): ?>
                                            <?php renderBotonTerciario(array_merge($botonTerciarioRojoConfig, [
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'onclick' => 'addSimbologiaRow()',
                                                'slot' => 'Agregar símbolo',
                                            ])); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div id="simbologia-list" class="space-y-6"></div>
                                </div>

                                <div class="sub-tab-content hidden" id="simbologia-colores-content">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-lg font-semibold text-gray-800">Colores de la simbología</h3>
                                        <?php if ($canEditVisual): ?>
                                            <?php renderBotonTerciario(array_merge($botonTerciarioRojoConfig, [
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'onclick' => 'addSimbologiaColorRow()',
                                                'slot' => 'Agregar color',
                                            ])); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div id="simbologia-colors-list" class="space-y-6 mb-6"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ════════════════════════════
                         TAB: COLORES
                         ════════════════════════════ -->
                <div class="tab-content hidden" id="colores-content">
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                        <h2 class="text-[20px] font-bold text-gray-800 mb-6">Colores del portal</h2>

                        <!-- Sub-tabs colores -->
                        <div class="color-tab-bar" id="color-tabs">
                            <button class="color-tab-btn active" data-color-tab="topbar">Topbar</button>
                            <button class="color-tab-btn" data-color-tab="header">Header</button>
                            <button class="color-tab-btn" data-color-tab="navbar">Navbar</button>
                            <button class="color-tab-btn" data-color-tab="footer">Footer</button>
                        </div>

                        <!-- Helper macro: cada sección de colores sigue el mismo patrón -->

                        <!-- Topbar -->
                        <div class="color-tab-content" id="topbar-colors">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Color de fondo</h3>
                                    </label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="topbar" data-campo="fondo"></div>
                                        <input type="text" class="color-text-input" value="#FFFFFF" maxlength="7"
                                            data-seccion="topbar" data-campo="fondo">
                                    </div>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Color de texto</h3>
                                    </label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="topbar" data-campo="texto"></div>
                                        <input type="text" class="color-text-input" value="#4C4C4C" maxlength="7"
                                            data-seccion="topbar" data-campo="texto">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Header -->
                        <div class="color-tab-content hidden" id="header-colors">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Color de fondo</h3>
                                    </label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="header" data-campo="fondo"></div>
                                        <input type="text" class="color-text-input" value="#f7c1c1" maxlength="7"
                                            data-seccion="header" data-campo="fondo">
                                    </div>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Color de texto</h3>
                                    </label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="header" data-campo="texto"></div>
                                        <input type="text" class="color-text-input" value="#1f2937" maxlength="7"
                                            data-seccion="header" data-campo="texto">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="color-tab-content hidden" id="footer-colors">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Color de fondo</h3>
                                    </label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="footer" data-campo="fondo"></div>
                                        <input type="text" class="color-text-input" value="#1f2937" maxlength="7"
                                            data-seccion="footer" data-campo="fondo">
                                    </div>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Color de texto</h3>
                                    </label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="footer" data-campo="texto"></div>
                                        <input type="text" class="color-text-input" value="#aefc55" maxlength="7"
                                            data-seccion="footer" data-campo="texto">
                                    </div>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Color de enlaces (hover)</h3>
                                    </label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="footer" data-campo="enlaces"></div>
                                        <input type="text" class="color-text-input" value="#0088FF" maxlength="7"
                                            data-seccion="footer" data-campo="enlaces">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Navbar -->
                        <div class="color-tab-content hidden" id="navbar-colors">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <div class="field-group">
                                    <label class="field-label">
                                        <h3>Color de fondo</h3>
                                    </label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="navbar" data-campo="fondo"></div>
                                        <input type="text" class="color-text-input" value="#1f2937" maxlength="7"
                                            data-seccion="navbar" data-campo="fondo">
                                    </div>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">Color de texto</label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="navbar" data-campo="texto"></div>
                                        <input type="text" class="color-text-input" value="#ffffff" maxlength="7"
                                            data-seccion="navbar" data-campo="texto">
                                    </div>
                                </div>
                                <div class="field-group">
                                    <label class="field-label">Color activo</label>
                                    <div class="color-field-row">
                                        <div class="color-picker" data-seccion="navbar" data-campo="activo"></div>
                                        <input type="text" class="color-text-input" value="#fbbf24" maxlength="7"
                                            data-seccion="navbar" data-campo="activo">
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- ════════════════════════════
                         TAB: REDES SOCIALES
                         ════════════════════════════ -->
                <div class="tab-content hidden" id="redes-content">
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-[20px] font-bold text-gray-800 mb-6">Redes sociales</h2>
                            <!-- Botón Secundario: Agregar (acción alternativa) -->
                            <?php if ($canEditVisual): ?>
                                <?php renderBotonTerciario(array_merge($botonTerciarioRojoConfig, [
                                    'id' => 'btnAgregarRedSocial',
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'onclick' => 'abrirModalRedesSociales()',
                                    'slot' => 'Agregar red social',
                                ])); ?>
                            <?php endif; ?>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Icono</th>
                                        <th>Nombre</th>
                                        <th>Link</th>
                                        <th>Visible</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="redes-list"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="modal-redes-sociales"
                    class="fixed inset-0 hidden z-[99999] flex items-center justify-center bg-black/40 px-4 py-6">
                    <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl overflow-hidden sm:max-w-xl">
                        <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-4">
                            <div class="flex items-center justify-between gap-4">
                                <h3 class="text-lg font-semibold text-slate-900">Seleccionar red social</h3>
                                <button type="button" onclick="cerrarModalRedesSociales()"
                                    class="text-slate-500 hover:text-slate-900">
                                    <span aria-hidden="true">×</span>
                                </button>
                            </div>
                            <p class="text-sm text-slate-600">Selecciona una red social disponible desde la tabla y se
                                agregará al formulario.</p>
                        </div>
                        <div class="p-6 max-h-[calc(100vh-140px)] overflow-y-auto">
                            <div id="modal-redes-list" class="grid grid-cols-1 sm:grid-cols-2 gap-4"></div>
                        </div>
                    </div>
                </div>

                <!-- ════════════════════════════
                         TAB: CONTACTO
                         ════════════════════════════ -->
                <div class="tab-content hidden" id="contacto-content">
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                        <h2 class="text-[20px] font-bold text-gray-800 mb-6">Información de contacto</h2>

                        <!-- Formulario: máx 2 columnas desktop, 1 mobile
                                 padding entre campos 24px → gap-6 -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                            <div class="field-group">
                                <label class="field-label required">Dirección</label>
                                <input type="text" id="contacto_direccion" class="field-input"
                                    placeholder="Jirón Cristobal Colón, N°643 Chiclayo – Perú"
                                    value="Jirón Cristobal Colón, N°643 Chiclayo – Perú">
                            </div>

                            <div class="field-group">
                                <label class="field-label required">Email</label>
                                <input type="email" id="contacto_email" class="field-input"
                                    placeholder="colegioperiodistaslambayeque@gmail.com"
                                    value="colegioperiodistaslambayeque@gmail.com">
                            </div>

                            <div class="field-group">
                                <label class="field-label required">Teléfono Fijo</label>
                                <input type="text" id="contacto_tel" class="field-input" placeholder="074-228661"
                                    value="074-228661">
                            </div>

                            <div class="field-group">
                                <label class="field-label required">Celular / Móvil</label>
                                <input type="text" id="contacto_cel" class="field-input" placeholder="(+51) 966 144 357"
                                    value="(+51) 966 144 357">
                            </div>

                            <!-- Horario: ancho completo -->
                            <div class="field-group md:col-span-2">
                                <label class="field-label required">Horario de Atención</label>
                                <input type="text" id="contacto_horario" class="field-input"
                                    placeholder="Lunes a viernes de 09:00 a.m. a 06:00 p.m."
                                    value="Lunes a viernes de 09:00 a.m. a 06:00 p.m.">
                            </div>

                        </div>
                    </div>
                </div>

                <!-- ════════════════════════════
                         TAB: PREGUNGAS FRECUENTES
                         ════════════════════════════ -->
                <div class="tab-content hidden" id="faq-content">
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-[20px] font-bold text-gray-800 m-0">Preguntas frecuentes</h2>
                            <?php if ($canEditVisual): ?>
                                <?php renderBotonTerciario(array_merge($botonTerciarioRojoConfig, [
                                    'tag' => 'button',
                                    'type' => 'button',
                                    'onclick' => 'addFaqRow()',
                                    'slot' => 'Agregar pregunta',
                                ])); ?>
                            <?php endif; ?>
                        </div>
                        <div id="faq-list" class="space-y-6"></div>
                    </div>
                </div>

    </div>
    </main>
    </section>
    </div>

    <!-- JS externo (sin tocar) -->
    <script src="../../assets/js/contenido.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@simonwep/pickr/dist/pickr.min.js"></script>
    <script>

        /* =============================================
           TABS PRINCIPALES
           ============================================= */
        const pickrInstances = {};

        document.addEventListener('DOMContentLoaded', function () {
            // Inicializar Pickr en todos los selectores
            document.querySelectorAll('.color-picker').forEach((el) => {
                const input = el.nextElementSibling;
                const seccion = el.dataset.seccion;
                const campo = el.dataset.campo;
                const key = `${seccion}-${campo}`;

                const pickr = Pickr.create({
                    el: el,
                    theme: 'monolith',
                    default: input.value || '#ffffff',
                    swatches: [
                        '#000000', '#ffffff', '#1f2937', '#0088FF', '#0067C2',
                        '#FF383C', '#B92A2D', '#8E8E93', '#565659', '#fbbf24',
                        '#10b981', '#3b82f6', '#a855f7', '#ec4899'
                    ],
                    components: {
                        preview: true,
                        opacity: true,
                        hue: true,
                        interaction: {
                            hex: false,
                            rgba: false,
                            input: true,
                            save: true
                        }
                    }
                });

                pickrInstances[key] = pickr;

                // Cuando cambia el color
                pickr.on('change', (color) => {
                    const hex = color.toHEXA().toString();
                    input.value = hex;
                    input.dispatchEvent(new Event('change')); // Notificar cambio
                });

                // Cuando escribe manualmente
                input.addEventListener('input', () => {
                    if (/^#[0-9A-F]{6,8}$/i.test(input.value)) {
                        pickr.setColor(input.value);
                    }
                });
            });

            cargarIdentidad(); // Cargar datos iniciales después de inicializar Pickr

            // — Tabs principales —
            const tabBtns = document.querySelectorAll('#main-tabs .tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');

            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    tabBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    tabContents.forEach(c => c.classList.add('hidden'));
                    const id = btn.dataset.tab + '-content';
                    document.getElementById(id).classList.remove('hidden');
                });
            });

            // — Sub-tabs colores —
            const colorBtns = document.querySelectorAll('#color-tabs .color-tab-btn');
            const colorContents = document.querySelectorAll('.color-tab-content');

            colorBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    colorBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');

                    colorContents.forEach(c => c.classList.add('hidden'));
                    const id = btn.dataset.colorTab + '-colors';
                    const targetContent = document.getElementById(id);
                    if (targetContent) {
                        targetContent.classList.remove('hidden');
                    }
                });
            });

            // Actualizar la apariencia al cambiar el estado del switch sin guardar
            document.addEventListener('change', function (event) {
                if (event.target.matches('.sim-visible, .sim-color-visible')) {
                    const row = event.target.closest('.simbologia-row');
                    if (row) {
                        row.classList.toggle('simbologia-row-disabled', !event.target.checked);
                    }
                }
            });
        });

        /* =============================================
           LOGOS — PREVIEW
           ============================================= */
        function handleImagePreview(input, previewId) {
            const file = input.files[0];
            const preview = document.getElementById(previewId);
            const zone = input.closest('.upload-zone');
            const content = zone ? zone.querySelector('.upload-content') : null;
            const replaceLabel = zone ? zone.querySelector('.replace-label') : null;

            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                    if (content) content.classList.add('opacity-0');
                    if (replaceLabel) replaceLabel.classList.remove('hidden');
                }
                reader.readAsDataURL(file);
            } else {
                preview.src = '';
                preview.classList.add('hidden');
                if (content) content.classList.remove('opacity-0');
                if (replaceLabel) replaceLabel.classList.add('hidden');
            }
        }

        function handleSimbologiaImagePreview(event) {
            const input = event.target;
            const previewId = input.dataset.previewId;
            const preview = document.getElementById(previewId);
            const zone = input.closest('.upload-zone');
            const content = zone ? zone.querySelector('.upload-content') : null;
            const replaceLabel = zone ? zone.querySelector('.replace-label') : null;

            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                    if (content) content.classList.add('opacity-0');
                    if (replaceLabel) replaceLabel.classList.remove('hidden');
                }
                reader.readAsDataURL(file);
            } else {
                preview.src = '';
                preview.classList.add('hidden');
                if (content) content.classList.remove('opacity-0');
                if (replaceLabel) replaceLabel.classList.add('hidden');
            }
        }

        function createSimbologiaRow(item = {}, index) {
            const imageId = `sim-image-${index}`;
            const previewId = `preview-sim-${index}`;
            const nombre = item.sim_nombre || '';
            const descripcion = item.sim_descripcion || '';
            const abreviatura = item.sim_abreviatura || '';
            const computedAbreviatura = abreviatura || getAbreviaturaFromText(nombre);
            const rutaImagen = item.sim_ruta_imagen || '';
            const hasImage = Boolean(rutaImagen);
            const imageSrc = hasImage ? '../../' + rutaImagen : '';
            const isDisabled = item.sim_estado === 0 || item.sim_estado === '0';
            const disabledClass = isDisabled ? 'simbologia-row-disabled' : '';

            return `
                <div class="simbologia-row bg-slate-50 border border-gray-200 rounded-xl p-4 ${disabledClass}" data-index="${index}" data-sim-id="${item.sim_id || ''}">
                    <div class="grid gap-4 lg:grid-cols-[220px_1fr] simbologia-row-grid">
                        <div class="space-y-4">
                            <label class="field-label">Imagen</label>
                            <div class="upload-zone upload-zone-compact relative overflow-hidden cursor-pointer" onclick="document.getElementById('${imageId}').click()">
                                <div class="upload-content flex flex-col items-center justify-center gap-2 py-4 ${hasImage ? 'opacity-0' : ''}">
                                    <div class="upload-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-blue-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <p class="upload-title text-sm font-semibold">Selecciona tu archivo</p>
                                    <p class="upload-subtitle text-xs text-gray-500">PNG, JPG o SVG · máx. 10 MB</p>
                                </div>
                                <img id="${previewId}" class="${hasImage ? '' : 'hidden'} absolute inset-0 w-full h-full object-contain p-2 bg-white" src="${imageSrc}" />
                                <span class="replace-label ${hasImage ? '' : 'hidden'} absolute bottom-2 left-2 text-white text-xs px-2 py-1 rounded" style="background-color: #8E8E93;">Subir nueva imagen</span>
                                <input type="file" id="${imageId}" class="hidden sim-image-input" accept=".png,.jpg,.jpeg,.svg" data-preview-id="${previewId}" onchange="handleSimbologiaImagePreview(event)" />
                            </div>
                                <input type="hidden" class="sim-ruta-imagen-actual" value="${rutaImagen}" />
                            <input type="hidden" class="sim-valor-hex" value="${item.sim_valor_hex || ''}" />
                        </div>

                        <div class="grid gap-2">
                            <div class="grid gap-2 md:grid-cols-[1.15fr_0.7fr_auto]">
                                <div class="field-group">
                                    <label class="field-label">Título</label>
                                    <input type="text" class="field-input sim-nombre" value="${nombre.replace(/"/g, '&quot;')}" placeholder="Nombre del símbolo" />
                                </div>
                                <div class="field-group">
                                    <label class="field-label">Abreviatura</label>
                                    <input type="text" class="field-input sim-abreviatura" maxlength="10" value="${computedAbreviatura.replace(/"/g, '&quot;')}" placeholder="Abr." readonly />
                                </div>
                                <div class="flex items-center justify-end gap-2 flex-nowrap">
                                    <label class="switch-wrapper">
                                        <input type="checkbox" class="switch-input sim-visible" ${item.sim_estado !== 0 ? 'checked' : ''} />
                                        <div class="switch-track"><div class="switch-thumb"></div></div>
                                    </label>
                                    <button type="button" class="btn-icon btn-destructive" title="Eliminar símbolo" onclick="removeSimbologiaRow(this)">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="field-label">Descripción</label>
                                <textarea class="field-input sim-descripcion h-20" placeholder="Descripción del símbolo">${descripcion.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function getAbreviaturaFromText(text) {
            if (!text || !text.trim()) return '';
            return text
                .trim()
                .split(/\s+/)
                .filter(word => word.length)
                .map((word, index) => {
                    const chunk = word.substring(0, 3);
                    if (index === 0) {
                        return chunk.charAt(0).toLowerCase() + chunk.slice(1).toLowerCase();
                    }
                    return chunk.charAt(0).toUpperCase() + chunk.slice(1).toLowerCase();
                })
                .join('');
        }

        document.addEventListener('input', (event) => {
            const target = event.target;
            if (target.classList.contains('sim-nombre')) {
                const row = target.closest('.simbologia-row');
                const abreviaturaInput = row ? row.querySelector('.sim-abreviatura') : null;
                if (abreviaturaInput) {
                    abreviaturaInput.value = getAbreviaturaFromText(target.value);
                }
            }
            if (target.classList.contains('sim-color-name')) {
                const row = target.closest('.simbologia-row');
                const abreviaturaInput = row ? row.querySelector('.sim-color-abreviatura') : null;
                if (abreviaturaInput) {
                    abreviaturaInput.value = getAbreviaturaFromText(target.value);
                }
            }
        });

        let simbologiaRowCounter = 2;
        let simbologiaColorCounter = 1;

        // Sub-tabs dentro de Simbología: alterna entre lista y colores
        (function () {
            const subBtns = document.querySelectorAll('.sub-tab-bar .color-tab-btn');
            if (subBtns && subBtns.length) {
                subBtns.forEach(btn => btn.addEventListener('click', function () {
                    subBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    document.querySelectorAll('.sub-tab-content').forEach(el => el.classList.add('hidden'));
                    const target = document.getElementById(this.dataset.subtab + '-content');
                    if (target) target.classList.remove('hidden');
                }));
            }
        })();

        function addSimbologiaRow(item = {}) {
            const list = document.getElementById('simbologia-list');
            const index = simbologiaRowCounter++;
            list.insertAdjacentHTML('beforeend', createSimbologiaRow(item, index));
        }

        function removeSimbologiaRow(button) {
            const row = button.closest('.simbologia-row');
            if (!row) return;
            const list = document.getElementById('simbologia-list');
            const rows = list.querySelectorAll('.simbologia-row');
            if (rows.length <= 2) {
                row.querySelectorAll('input, textarea').forEach(el => el.value = '');
                const preview = row.querySelector('img');
                if (preview) {
                    preview.src = '';
                    preview.classList.add('hidden');
                }
                const content = row.querySelector('.upload-content');
                if (content) content.classList.remove('opacity-0');
                const replaceLabel = row.querySelector('.replace-label');
                if (replaceLabel) replaceLabel.classList.add('hidden');
                return;
            }
            row.remove();
        }

        function renderSimbologiaRows(items) {
            const list = document.getElementById('simbologia-list');
            if (!list) return;
            list.innerHTML = '';
            items.forEach((item, index) => {
                list.insertAdjacentHTML('beforeend', createSimbologiaRow(item, index));
            });
            for (let i = items.length; i < 2; i++) {
                list.insertAdjacentHTML('beforeend', createSimbologiaRow({}, i));
            }
            simbologiaRowCounter = Math.max(2, items.length + 1);
        }

        // Añadir un nuevo color en el subtab de Simbología
        function addSimbologiaColorRow(data = {}) {
            const container = document.getElementById('simbologia-colors-list');
            if (!container) return;
            const campo = data.campo || `sim_custom_${simbologiaColorCounter++}`;
            const valor = data.valor || (data.hex || '#FFFFFF');
            const label = data.label || (data.nombre || 'Color personalizado');
            const description = data.description || data.descripcion || '';
            const abreviatura = data.abreviatura || data.abrev || '';
            const computedAbreviatura = abreviatura || getAbreviaturaFromText(label);
            const visible = data.visible !== undefined ? Boolean(data.visible) : true;

            const itemHtml = `
                <div class="simbologia-row bg-slate-50 border border-gray-200 rounded-xl p-4" data-campo="${campo}" data-sim-id="${data.sim_id || ''}">
                    <div class="grid gap-4 lg:grid-cols-[220px_1fr] simbologia-row-grid">
                        <div class="space-y-4">
                            <label class="field-label">Selector de color</label>
                            <div class="color-field-row">
                                <div class="color-picker" data-seccion="simbologia" data-campo="${campo}"></div>
                                <input type="text" class="color-text-input field-input" data-seccion="simbologia" data-campo="${campo}" value="${valor}" maxlength="7" />
                            </div>
                        </div>
                        <div class="grid gap-2">
                            <div class="grid gap-2 md:grid-cols-[1.15fr_0.7fr_auto]">
                                <div class="field-group">
                                    <label class="field-label">Nombre</label>
                                    <input type="text" class="field-input sim-color-name" value="${label}" />
                                </div>
                                <div class="field-group">
                                    <label class="field-label">Abreviatura</label>
                                    <input type="text" class="field-input sim-color-abreviatura" maxlength="10" value="${computedAbreviatura}" readonly />
                                </div>
                                <div class="flex items-center gap-2 justify-end">
                                    <label class="switch-wrapper">
                                        <input type="checkbox" class="switch-input sim-color-visible" ${visible ? 'checked' : ''} />
                                        <div class="switch-track"><div class="switch-thumb"></div></div>
                                    </label>
                                    <button type="button" class="btn-icon btn-destructive" title="Eliminar color" onclick="removeSimbologiaColorRow(this)">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="field-label">Descripción</label>
                                <textarea class="field-input h-20 sim-color-desc">${description}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            container.insertAdjacentHTML('beforeend', itemHtml);

            // Inicializar Pickr para el nuevo elemento
            const newRow = container.lastElementChild;
            const el = newRow.querySelector('.color-picker');
            const input = newRow.querySelector('.color-text-input');
            const key = `simbologia-${campo}`;
            if (pickrInstances[key]) {
                pickrInstances[key].destroyAndRemove();
            }
            const pickr = Pickr.create({
                el: el,
                theme: 'monolith',
                default: input.value || '#ffffff',
                swatches: [
                    '#000000', '#ffffff', '#1f2937', '#0088FF', '#0067C2',
                    '#FF383C', '#B92A2D', '#8E8E93', '#565659', '#fbbf24',
                    '#10b981', '#3b82f6', '#a855f7', '#ec4899'
                ],
                components: {
                    preview: true,
                    opacity: true,
                    hue: true,
                    interaction: {
                        hex: false,
                        rgba: false,
                        input: true,
                        save: true
                    }
                }
            });

            pickr.on('change', (color) => {
                const hex = color.toHEXA().toString();
                input.value = hex;
                input.dispatchEvent(new Event('input'));
            });

            input.addEventListener('input', () => {
                if (/^#[0-9A-F]{6}$/i.test(input.value)) {
                    pickr.setColor(input.value);
                }
            });

            pickrInstances[key] = pickr;
        }

        function removeSimbologiaColorRow(button) {
            const row = button.closest('.simbologia-row');
            if (!row) return;
            const campo = row.dataset.campo;
            const key = `simbologia-${campo}`;
            if (pickrInstances[key]) {
                try { pickrInstances[key].destroyAndRemove(); } catch (e) { }
                delete pickrInstances[key];
            }
            row.remove();
        }

        /* =============================================
           API — CARGAR / GUARDAR
           ============================================= */
        let redesSocialesDisponibles = [];

        async function cargarIdentidad() {
            try {
                const res = await fetch('../../api/configuracion.php?action=obtener');
                const json = await res.json();

                if (json.success) {
                    const data = json.data;
                    console.log('cargarIdentidad: datos recibidos', data);
                    redesSocialesDisponibles = data.disponibles || [];

                    // 1. Logos
                    if (data.contacto) {
                        if (data.contacto.cdl_logo_principal) {
                            const prev = document.getElementById('preview-logo-principal');
                            prev.src = '../../' + data.contacto.cdl_logo_principal;
                            prev.classList.remove('hidden');
                            prev.closest('.upload-zone').querySelector('.upload-content').classList.add('opacity-0');
                            prev.dataset.actual = data.contacto.cdl_logo_principal;
                            const label1 = prev.closest('.upload-zone').querySelector('.replace-label');
                            if (label1) label1.classList.remove('hidden');
                        }
                        if (data.contacto.cdl_logo_oscuro) {
                            const prev = document.getElementById('preview-logo-oscuro');
                            prev.src = '../../' + data.contacto.cdl_logo_oscuro;
                            prev.classList.remove('hidden');
                            prev.closest('.upload-zone').querySelector('.upload-content').classList.add('opacity-0');
                            prev.dataset.actual = data.contacto.cdl_logo_oscuro;
                            const label2 = prev.closest('.upload-zone').querySelector('.replace-label');
                            if (label2) label2.classList.remove('hidden');
                        }
                        if (data.contacto.cdl_favicon) {
                            const prev = document.getElementById('preview-favicon');
                            prev.src = '../../' + data.contacto.cdl_favicon;
                            prev.classList.remove('hidden');
                            prev.closest('.upload-zone').querySelector('.upload-content').classList.add('opacity-0');
                            prev.dataset.actual = data.contacto.cdl_favicon;
                            const label3 = prev.closest('.upload-zone').querySelector('.replace-label');
                            if (label3) label3.classList.remove('hidden');
                        }

                        // 2. Contacto
                        document.getElementById('contacto_direccion').value = data.contacto.cdl_direccion_fiscal || '';
                        document.getElementById('contacto_email').value = data.contacto.cdl_email || '';
                        document.getElementById('contacto_tel').value = data.contacto.cdl_telefono || '';
                        document.getElementById('contacto_cel').value = data.contacto.cdl_celular || '';
                        document.getElementById('contacto_horario').value = data.contacto.cdl_horario_atencion || '';
                    }

                    // 3. Simbología
                    if (data.simbologia) {
                        renderSimbologiaRows(data.simbologia);
                    }

                    // 3.1 Colores de simbología (subtab independiente)
                    renderSimbologiaColorRows(data.colores && data.colores.simbologia ? data.colores.simbologia : {});

                    // 4. Colores (solo valores string / hex)
                    if (data.colores) {
                        for (const seccion in data.colores) {
                            for (const campo in data.colores[seccion]) {
                                const valor = data.colores[seccion][campo];
                                // Evitar objetos (ej. entradas de simbología que contienen metadata)
                                if (typeof valor !== 'string') continue;
                                const input = document.querySelector(`.color-text-input[data-seccion="${seccion}"][data-campo="${campo}"]`);
                                if (input) {
                                    input.value = valor;
                                    const key = `${seccion}-${campo}`;
                                    if (pickrInstances[key]) {
                                        try {
                                            pickrInstances[key].setColor(valor);
                                        } catch (e) {
                                            console.warn('No se pudo setColor para', key, valor, e);
                                        }
                                    }
                                }
                            }
                        }
                    }

                    // 4. Redes Sociales
                    if (data.redes && data.redes.length > 0) {
                        console.log('cargarIdentidad: renderizando redes, count=', data.redes.length);
                        const list = document.getElementById('redes-list');
                        if (!list) { console.warn('cargarIdentidad: elemento #redes-list no existe'); }
                        list.innerHTML = '';
                        data.redes.forEach((red, index) => {
                            try {
                                agregarRedSocialExistente(red, index);
                            } catch (e) {
                                console.error('Error al agregar red social existente:', e, red, index);
                            }
                        });
                    } else {
                        console.log('cargarIdentidad: no hay redes en data.redes');
                    }

                    // 5. Preguntas Frecuentes
                    if (data.faqs) {
                        renderFaqRows(data.faqs);
                    }
                }
            } catch (error) {
                console.error('Error al cargar identidad:', error);
            }
        }

        function getSocialIconHtml(nombre) {
            const key = String(nombre || '').trim().toLowerCase();
            const iconMap = {
                'facebook': 'fab fa-facebook-f',
                'twitter': 'fab fa-twitter',
                'instagram': 'fab fa-instagram',
                'tiktok': 'fab fa-tiktok',
                'youtube': 'fab fa-youtube',
                'linkedin': 'fab fa-linkedin-in',
                'whatsapp': 'fab fa-whatsapp',
                'telegram': 'fab fa-telegram-plane',
                'pinterest': 'fab fa-pinterest',
                'github': 'fab fa-github',
                'email': 'fas fa-envelope'
            };
            const iconClass = iconMap[key] || '';

            if (iconClass) {
                return `<span class="h-10 w-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-600 text-base"><i class="${iconClass}"></i></span>`;
            }

            return `<span class="h-10 w-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-600 text-base font-semibold">${String(nombre || '').trim().charAt(0).toUpperCase() || '?'}</span>`;
        }

        function renderSocialIconCell(nombre) {
            return `
                <td class="social-icon-cell">
                    <div class="flex items-center justify-center">${getSocialIconHtml(nombre)}</div>
                </td>
            `;
        }

        function attachSocialNameListener(row) {
            const nameInput = row.querySelector('.red-nombre');
            if (!nameInput) return;
            nameInput.addEventListener('input', () => {
                const iconCell = row.querySelector('.social-icon-cell');
                if (iconCell) {
                    iconCell.innerHTML = `<div class="flex items-center justify-center">${getSocialIconHtml(nameInput.value)}</div>`;
                }
            });
        }

        function abrirModalRedesSociales() {
            renderRedesDisponibles();
            document.getElementById('modal-redes-sociales').classList.remove('hidden');
        }

        function cerrarModalRedesSociales() {
            document.getElementById('modal-redes-sociales').classList.add('hidden');
        }

        function escapeHtmlAttribute(value) {
            return String(value || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function hasSocialRow(nombre) {
            const key = String(nombre || '').trim().toLowerCase();
            return Array.from(document.querySelectorAll('#redes-list .red-nombre')).some(input => String(input.value || '').trim().toLowerCase() === key);
        }

        function renderRedesDisponibles() {
            const list = document.getElementById('modal-redes-list');
            list.innerHTML = '';

            if (!redesSocialesDisponibles.length) {
                list.innerHTML = '<p class="text-sm text-slate-500">No hay redes disponibles definidas en la tabla.</p>';
                return;
            }

            redesSocialesDisponibles.forEach(red => {
                const nombre = red.nombre || '';
                const abreviatura = red.abreviatura || '';
                const uso = red.uso || '';
                const iconClass = getSocialIconHtml(nombre);
                const safeName = escapeHtmlAttribute(nombre);
                const selected = hasSocialRow(nombre);
                const buttonClasses = selected ? 'flex items-center gap-3 rounded-xl border-2 border-slate-300 bg-slate-50 p-4 text-left opacity-60 cursor-not-allowed' : 'flex items-center gap-3 rounded-xl border-2 border-slate-300 p-4 text-left hover:border-slate-500 hover:bg-blue-50 transition cursor-pointer';

                let displayText = nombre;
                if (abreviatura) {
                    displayText = `${nombre} (${abreviatura})`;
                }

                list.insertAdjacentHTML('beforeend', `
                    <button type="button" ${selected ? 'disabled' : ''} onclick="seleccionarRedSocial('${safeName}')" class="${buttonClasses}" title="${escapeHtmlAttribute(uso || '')}">
                        <span class="h-10 w-10 flex items-center justify-center rounded-xl bg-white text-slate-700">${iconClass}</span>
                        <div class="flex-1">
                            <div class="font-medium text-slate-900">${escapeHtmlAttribute(displayText)}</div>
                            ${uso ? `<div class="text-xs text-slate-600">${escapeHtmlAttribute(uso)}</div>` : ''}
                        </div>
                        ${selected ? '<span class="text-xs font-semibold text-slate-700 bg-slate-200 px-2 py-1 rounded">Asignada</span>' : ''}
                    </button>
                `);
            });
        }

        function seleccionarRedSocial(nombre) {
            if (hasSocialRow(nombre)) {
                if (typeof showCustomToast === 'function') {
                    showCustomToast('warning', '¡Atención!', 'La red ya fue agregada.');
                }
                return;
            }
            agregarRedSocial(nombre);
            cerrarModalRedesSociales();
        }

        function agregarRedSocialPersonalizada() {
            cerrarModalRedesSociales();
            agregarRedSocial();
        }

        function agregarRedSocialExistente(red, index) {
            const list = document.getElementById('redes-list');
            const tr = document.createElement('tr');

            tr.innerHTML = `
                ${renderSocialIconCell(red.nombre)}
                <td>
                    <input type="text" value="${(red.nombre || '').replace(/"/g, '&quot;')}" class="field-input red-nombre" style="max-width:150px;" readonly>
                </td>
                <td>
                    <input type="url" value="${(red.cdlrs_enlace || '').replace(/"/g, '&quot;')}" class="field-input red-link" style="min-width:250px;">
                </td>
                <td>
                    <label class="switch-wrapper">
                        <input type="checkbox" ${red.cdlrs_estado == 1 ? 'checked' : ''} class="switch-input" onchange="toggleVisibilidad(this)"/>
                        <div class="switch-track"><div class="switch-thumb"></div></div>
                    </label>
                </td>
                <td>
                    <button onclick="eliminarRedSocial(this)" class="btn-icon btn-destructive">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </td>
            `;
            tr.classList.add('social-row');
            tr.dataset.iconoActual = '';
            list.appendChild(tr);
            attachSocialNameListener(tr);

            const linkInput = tr.querySelector('.red-link');
            linkInput.addEventListener('blur', function () {
                const val = this.value.trim();
                if (val !== '') {
                    try {
                        new URL(val);
                        this.classList.remove('error'); // Es válida
                    } catch (e) {
                        this.classList.add('error'); // Es inválida, aplica borde rojo
                        showCustomToast('warning', 'Formato incompleto', 'Asegúrate de incluir http:// o https:// en el enlace.');
                    }
                } else {
                    this.classList.remove('error'); // Si lo deja vacío, limpiamos la alerta
                }
            });
        }

        // Render per-symbol color pickers inside the Simbología -> Colores subtab
        function renderSimbologiaColorRows(colors = {}) {
            const container = document.getElementById('simbologia-colors-list');
            if (!container) return;
            container.innerHTML = '';

            const keys = Object.keys(colors);
            if (!keys.length) {
                return;
            }

            keys.forEach((campo) => {
                let valor = '#FFFFFF';
                let label = campo.replace(/_/g, ' ').replace(/\b\w/g, m => m.toUpperCase());
                let description = '';
                let abreviatura = '';
                let visible = true;

                // Support both simple string value or object with metadata
                const raw = colors[campo];
                if (raw) {
                    if (typeof raw === 'string') {
                        valor = raw;
                    } else if (typeof raw === 'object') {
                        valor = raw.valor || raw.hex || valor;
                        label = raw.label || label;
                        description = raw.description || description;
                        abreviatura = raw.abreviatura || '';
                        visible = raw.visible !== undefined ? Boolean(raw.visible) : visible;
                    }
                }
                const computedAbreviatura = abreviatura || getAbreviaturaFromText(label);
                const disabledClass = visible ? '' : 'simbologia-row-disabled';

                const itemHtml = `
                    <div class="simbologia-row bg-slate-50 border border-gray-200 rounded-xl p-4 ${disabledClass}" data-campo="${campo}" data-sim-id="${raw.sim_id || ''}">
                        <div class="grid gap-4 lg:grid-cols-[220px_1fr] simbologia-row-grid">
                            <div class="space-y-4">
                                <label class="field-label">Selector de color</label>
                                <div class="color-field-row">
                                    <div class="color-picker" data-seccion="simbologia" data-campo="${campo}"></div>
                                    <input type="text" class="color-text-input field-input" data-seccion="simbologia" data-campo="${campo}" value="${valor}" maxlength="7" />
                                </div>
                            </div>
                            <div class="grid gap-2">
                                <div class="grid gap-2 md:grid-cols-[1.15fr_0.7fr_auto]">
                                    <div class="field-group">
                                        <label class="field-label">Nombre</label>
                                        <input type="text" class="field-input sim-color-name" value="${label}" />
                                    </div>
                                    <div class="field-group">
                                        <label class="field-label">Abreviatura</label>
                                        <input type="text" class="field-input sim-color-abreviatura" maxlength="10" value="${computedAbreviatura}" readonly />
                                    </div>
                                    <div class="flex items-center gap-2 justify-end">
                                        <label class="switch-wrapper">
                                            <input type="checkbox" class="switch-input sim-color-visible" ${visible ? 'checked' : ''} />
                                            <div class="switch-track"><div class="switch-thumb"></div></div>
                                        </label>
                                        <button type="button" class="btn-icon btn-destructive" title="Eliminar color" onclick="removeSimbologiaColorRow(this)">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="field-label">Descripción</label>
                                    <textarea class="field-input h-20 sim-color-desc">${description}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                container.insertAdjacentHTML('beforeend', itemHtml);
            });

            document.querySelectorAll('#simbologia-colors-list .color-picker').forEach((el) => {
                const input = el.nextElementSibling;
                if (!input) return;
                const campo = el.dataset.campo;
                const key = `simbologia-${campo}`;
                if (pickrInstances[key]) {
                    pickrInstances[key].destroyAndRemove();
                }

                const pickr = Pickr.create({
                    el: el,
                    theme: 'monolith',
                    default: input.value || '#ffffff',
                    swatches: [
                        '#000000', '#ffffff', '#1f2937', '#0088FF', '#0067C2',
                        '#FF383C', '#B92A2D', '#8E8E93', '#565659', '#fbbf24',
                        '#10b981', '#3b82f6', '#a855f7', '#ec4899'
                    ],
                    components: {
                        preview: true,
                        opacity: true,
                        hue: true,
                        interaction: {
                            hex: false,
                            rgba: false,
                            input: true,
                            save: true
                        }
                    }
                });

                pickr.on('change', (color) => {
                    const hex = color.toHEXA().toString();
                    input.value = hex;
                    input.dispatchEvent(new Event('input'));
                });

                input.addEventListener('input', () => {
                    if (/^#[0-9A-F]{6}$/i.test(input.value)) {
                        pickr.setColor(input.value);
                    }
                });

                pickrInstances[key] = pickr;
            });
        }

        function handleImagePreviewSm(input, uid) {
            const file = input.files[0];
            const zone = input.closest('.upload-zone-sm');
            let img = zone.querySelector('img');

            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    if (!img) {
                        img = document.createElement('img');
                        img.className = 'absolute inset-0 w-full h-full object-contain p-1';
                        img.id = 'preview-' + uid;
                        zone.appendChild(img);
                        const svg = zone.querySelector('svg');
                        if (svg) svg.classList.add('hidden');
                    }
                    img.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        }

        // Toast helpers (copied from Permisos.php)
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

        function cancelarCambios() {
            window.location.reload();
        }

        async function guardarIdentidad() {
            // =========================================================
            // 1. VALIDACIÓN DE REDES SOCIALES
            // =========================================================
            const filasRedes = document.querySelectorAll('#redes-list tr');
            for (let fila of filasRedes) {
                const inputEnlace = fila.querySelector('.red-link');
                const switchActivo = fila.querySelector('.switch-input').checked;
                const urlValue = inputEnlace.value.trim();

                if (switchActivo) {
                    if (urlValue === '') {
                        showCustomToast('warning', 'Campo vacío', 'El enlace de la red social no puede estar vacío.');
                        document.querySelector('[data-tab="redes"]').click();
                        inputEnlace.focus();
                        inputEnlace.classList.add('error');
                        return;
                    }
                    try {
                        new URL(urlValue);
                        inputEnlace.classList.remove('error');
                    } catch (e) {
                        showCustomToast('warning', 'Formato incompleto', 'Asegúrate de incluir http:// o https:// en el enlace.');
                        document.querySelector('[data-tab="redes"]').click();
                        inputEnlace.focus();
                        inputEnlace.classList.add('error');
                        return;
                    }
                }
            }

            // =========================================================
            // 2. VALIDACIÓN DE CONTACTO (Campos Obligatorios)
            // =========================================================
            const camposContacto = [
                { id: 'contacto_direccion', nombre: 'Dirección' },
                { id: 'contacto_email', nombre: 'Email' },
                { id: 'contacto_tel', nombre: 'Teléfono Fijo' },
                { id: 'contacto_cel', nombre: 'Celular / Móvil' },
                { id: 'contacto_horario', nombre: 'Horario de Atención' }
            ];

            for (let campo of camposContacto) {
                const input = document.getElementById(campo.id);
                if (input.value.trim() === '') {
                    showCustomToast('warning', 'Campo obligatorio', `El campo "${campo.nombre}" en Información de contacto es obligatorio.`);
                    document.querySelector('[data-tab="contacto"]').click();
                    input.focus();
                    input.classList.add('error');
                    return;
                } else {
                    input.classList.remove('error');
                }
            }

            // =========================================================
            // 3. VALIDACIÓN DE LOGOS (Solo imágenes)
            // =========================================================
            const logoInputs = [
                { id: 'logo-principal-input', name: 'Logo principal' },
                { id: 'logo-oscuro-input', name: 'Logo modo oscuro' },
                { id: 'favicon-input', name: 'Favicon' }
            ];
            const validExtensions = ['jpg', 'jpeg', 'png', 'svg', 'ico'];

            for (let logo of logoInputs) {
                const fileInput = document.getElementById(logo.id);
                if (fileInput && fileInput.files.length > 0) {
                    const file = fileInput.files[0];
                    const extension = file.name.split('.').pop().toLowerCase();

                    if (!file.type.startsWith('image/') && !validExtensions.includes(extension)) {
                        showCustomToast('warning', 'Archivo inválido', `El archivo subido en "${logo.name}" debe ser una imagen (PNG, JPG, SVG o ICO).`);
                        document.querySelector('[data-tab="logos"]').click();
                        return;
                    }
                }
            }

            // =========================================================
            // 4. VALIDACIÓN DE SIMBOLOGÍA (Imágenes y campos completos)
            // =========================================================
            const simboloRows = document.querySelectorAll('#simbologia-list .simbologia-row');
            for (let row of simboloRows) {
                const nombre = row.querySelector('.sim-nombre').value.trim();
                const descripcion = row.querySelector('.sim-descripcion').value.trim();
                const rutaActual = row.querySelector('.sim-ruta-imagen-actual') ? row.querySelector('.sim-ruta-imagen-actual').value.trim() : '';
                const fileInput = row.querySelector('.sim-image-input');
                const file = fileInput && fileInput.files.length > 0 ? fileInput.files[0] : null;

                // Exigir que TODOS los campos estén llenos
                if (nombre === '' || descripcion === '' || (!file && rutaActual === '')) {
                    showCustomToast('warning', 'Símbolo incompleto', 'Completa el título, descripción e imagen. Si no usarás esta fila, elimínala con la papelera.');
                    document.querySelector('[data-tab="simbologia"]').click();

                    const subtabBtn = document.querySelector('[data-subtab="simbologia-list"]');
                    if (subtabBtn) subtabBtn.click();

                    if (nombre === '') row.querySelector('.sim-nombre').classList.add('error');
                    if (descripcion === '') row.querySelector('.sim-descripcion').classList.add('error');
                    return;
                } else {
                    row.querySelector('.sim-nombre').classList.remove('error');
                    row.querySelector('.sim-descripcion').classList.remove('error');
                }

                // Validar que el archivo sea una imagen
                if (file) {
                    const extension = file.name.split('.').pop().toLowerCase();
                    const validImageExtensions = ['jpg', 'jpeg', 'png', 'svg'];
                    if (!file.type.startsWith('image/') && !validImageExtensions.includes(extension)) {
                        showCustomToast('warning', 'Archivo inválido', `El archivo del símbolo "${nombre}" debe ser una imagen (PNG, JPG o SVG).`);
                        document.querySelector('[data-tab="simbologia"]').click();
                        const subtabBtn = document.querySelector('[data-subtab="simbologia-list"]');
                        if (subtabBtn) subtabBtn.click();
                        return;
                    }
                }
            }

            // =========================================================
            // 4.1 VALIDACIÓN DE COLORES DE SIMBOLOGÍA
            // =========================================================
            const simbologiaColorRows = document.querySelectorAll('#simbologia-colors-list .simbologia-row');
            for (let row of simbologiaColorRows) {
                const nombre = row.querySelector('.sim-color-name').value.trim();
                const descripcion = row.querySelector('.sim-color-desc').value.trim();

                // Exigir que la fila agregada tenga texto
                if (nombre === '' || descripcion === '') {
                    showCustomToast('warning', 'Color incompleto', 'Ingresa el nombre y descripción del color. Si no lo necesitas, elimínalo con la papelera.');
                    document.querySelector('[data-tab="simbologia"]').click();

                    const subtabBtn = document.querySelector('[data-subtab="simbologia-colores"]');
                    if (subtabBtn) subtabBtn.click();

                    if (nombre === '') row.querySelector('.sim-color-name').classList.add('error');
                    if (descripcion === '') row.querySelector('.sim-color-desc').classList.add('error');
                    return;
                } else {
                    row.querySelector('.sim-color-name').classList.remove('error');
                    row.querySelector('.sim-color-desc').classList.remove('error');
                }
            }

            // =========================================================
            // 5. VALIDACIÓN DE PREGUNTAS FRECUENTES (FAQ)
            // =========================================================
            const faqRows = document.querySelectorAll('#faq-list .faq-row');
            for (let row of faqRows) {
                const pregunta = row.querySelector('.faq-pregunta').value.trim();
                const respuesta = row.querySelector('.faq-respuesta').value.trim();

                // Exigir que la fila presente tenga ambos campos llenos
                if (pregunta === '' || respuesta === '') {
                    showCustomToast('warning', 'Pregunta incompleta', 'Completa la pregunta y la respuesta. Si no usarás esta fila, elimínala con la papelera.');
                    document.querySelector('[data-tab="faq"]').click(); // Cambia a FAQ

                    if (pregunta === '') {
                        row.querySelector('.faq-pregunta').focus();
                        row.querySelector('.faq-pregunta').classList.add('error');
                    } else {
                        row.querySelector('.faq-pregunta').classList.remove('error');
                    }

                    if (respuesta === '') {
                        // Si la pregunta estaba llena pero la respuesta no, hacemos focus en la respuesta
                        if (pregunta !== '') row.querySelector('.faq-respuesta').focus();
                        row.querySelector('.faq-respuesta').classList.add('error');
                    } else {
                        row.querySelector('.faq-respuesta').classList.remove('error');
                    }

                    return; // Detiene el proceso de guardado
                } else {
                    row.querySelector('.faq-pregunta').classList.remove('error');
                    row.querySelector('.faq-respuesta').classList.remove('error');
                }
            }

            // =========================================================
            // FIN VALIDACIONES - INICIO DE GUARDADO
            // =========================================================

            const btn = document.getElementById('btnGuardar');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = 'Guardando...';

            try {
                const fd = new FormData();
                fd.append('action', 'guardar');

                // 1. Contacto
                fd.append('contacto_direccion', document.getElementById('contacto_direccion').value);
                fd.append('contacto_email', document.getElementById('contacto_email').value);
                fd.append('contacto_tel', document.getElementById('contacto_tel').value);
                fd.append('contacto_cel', document.getElementById('contacto_cel').value);
                fd.append('contacto_horario', document.getElementById('contacto_horario').value);

                // 2. Logos
                const principal = document.getElementById('logo-principal-input').files[0];
                if (principal) fd.append('logo-principal', principal);
                fd.append('logo_principal_actual', document.getElementById('preview-logo-principal').dataset.actual || '');

                const oscuro = document.getElementById('logo-oscuro-input').files[0];
                if (oscuro) fd.append('logo-oscuro', oscuro);
                fd.append('logo_oscuro_actual', document.getElementById('preview-logo-oscuro').dataset.actual || '');

                const favicon = document.getElementById('favicon-input').files[0];
                if (favicon) fd.append('favicon', favicon);
                fd.append('favicon_actual', document.getElementById('preview-favicon').dataset.actual || '');

                // 3. Colores (excluir inputs dentro del subtab de simbología)
                document.querySelectorAll('.color-text-input').forEach(input => {
                    if (input.closest('#simbologia-colors-list')) return;
                    const seccion = input.dataset.seccion;
                    const campo = input.dataset.campo;
                    if (seccion && campo) {
                        fd.append(`colores[${seccion}][${campo}]`, input.value);
                    }
                });

                // 3.1 Colores de simbología
                let simbologiaIndex = 0;
                const simbologiaColorRowsInputs = document.querySelectorAll('#simbologia-colors-list .simbologia-row');
                simbologiaColorRowsInputs.forEach(row => {
                    const id = row.dataset.simId || '';
                    const nombre = row.querySelector('.sim-color-name') ? row.querySelector('.sim-color-name').value.trim() : '';
                    const descripcion = row.querySelector('.sim-color-desc') ? row.querySelector('.sim-color-desc').value.trim() : '';
                    const abreviatura = row.querySelector('.sim-color-abreviatura') ? row.querySelector('.sim-color-abreviatura').value.trim() : '';
                    const valorHex = row.querySelector('.color-text-input') ? row.querySelector('.color-text-input').value.trim() : '';
                    const visible = row.querySelector('.sim-color-visible') ? (row.querySelector('.sim-color-visible').checked ? 1 : 0) : 1;

                    if (!nombre && !descripcion && !abreviatura && !valorHex) return;

                    fd.append(`simbologia[${simbologiaIndex}][id]`, id);
                    fd.append(`simbologia[${simbologiaIndex}][nombre]`, nombre);
                    fd.append(`simbologia[${simbologiaIndex}][descripcion]`, descripcion);
                    fd.append(`simbologia[${simbologiaIndex}][abreviatura]`, abreviatura);
                    fd.append(`simbologia[${simbologiaIndex}][ruta_imagen_actual]`, '');
                    fd.append(`simbologia[${simbologiaIndex}][estado]`, visible);
                    fd.append(`simbologia[${simbologiaIndex}][valor_hex]`, valorHex);
                    simbologiaIndex++;
                });

                // 4. Simbología
                const simboloRowsItems = document.querySelectorAll('#simbologia-list .simbologia-row');
                simboloRowsItems.forEach((row) => {
                    const nombre = row.querySelector('.sim-nombre').value.trim();
                    const descripcion = row.querySelector('.sim-descripcion').value.trim();
                    const abreviatura = row.querySelector('.sim-abreviatura').value.trim();
                    const rutaActual = row.querySelector('.sim-ruta-imagen-actual') ? row.querySelector('.sim-ruta-imagen-actual').value.trim() : '';
                    const fileInput = row.querySelector('.sim-image-input');
                    const file = fileInput ? fileInput.files[0] : null;
                    const valorHex = row.querySelector('.sim-valor-hex') ? row.querySelector('.sim-valor-hex').value.trim() : '';
                    const visible = row.querySelector('.sim-visible') ? row.querySelector('.sim-visible').checked ? 1 : 0 : 1;
                    const id = row.dataset.simId || '';

                    if (!nombre && !descripcion && !abreviatura && !rutaActual && !file && !valorHex) return;

                    fd.append(`simbologia[${simbologiaIndex}][id]`, id);
                    fd.append(`simbologia[${simbologiaIndex}][nombre]`, nombre);
                    fd.append(`simbologia[${simbologiaIndex}][descripcion]`, descripcion);
                    fd.append(`simbologia[${simbologiaIndex}][abreviatura]`, abreviatura);
                    fd.append(`simbologia[${simbologiaIndex}][ruta_imagen_actual]`, rutaActual);
                    fd.append(`simbologia[${simbologiaIndex}][estado]`, visible);
                    fd.append(`simbologia[${simbologiaIndex}][valor_hex]`, valorHex);
                    if (file) {
                        fd.append(`sim_ruta_imagen_${simbologiaIndex}`, file);
                    }
                    simbologiaIndex++;
                });

                // 5. Redes Sociales
                const rows = document.querySelectorAll('#redes-list tr');
                rows.forEach((tr, index) => {
                    fd.append(`redes[${index}][nombre]`, tr.querySelector('.red-nombre').value);
                    fd.append(`redes[${index}][url]`, tr.querySelector('.red-link').value);
                    fd.append(`redes[${index}][visible]`, tr.querySelector('.switch-input').checked ? 1 : 0);
                    fd.append(`redes[${index}][icono_actual]`, tr.dataset.iconoActual || '');

                    const fileInput = tr.querySelector('input[type="file"]');
                    if (fileInput && fileInput.files[0]) {
                        fd.append(`redes_iconos_${index}`, fileInput.files[0]);
                    }
                });

                // 6. Preguntas Frecuentes
                let faqIndex = 0;
                document.querySelectorAll('#faq-list .faq-row').forEach(row => {
                    const id = row.dataset.faqId || '';
                    const pregunta = row.querySelector('.faq-pregunta').value.trim();
                    const respuesta = row.querySelector('.faq-respuesta').value.trim();
                    const visible = row.querySelector('.faq-visible').checked ? 1 : 0;

                    if (pregunta || respuesta) {
                        fd.append(`faqs[${faqIndex}][id]`, id);
                        fd.append(`faqs[${faqIndex}][pregunta]`, pregunta);
                        fd.append(`faqs[${faqIndex}][respuesta]`, respuesta);
                        fd.append(`faqs[${faqIndex}][estado]`, visible);
                        faqIndex++;
                    }
                });

                const res = await fetch('../../api/configuracion.php', {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();

                if (json.success) {
                    showCustomToast('success', '¡Éxito!', 'Configuración guardada correctamente');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    showCustomToast('error', '¡Error!', json.message || 'Error al guardar');
                }

            } catch (error) {
                console.error('Error al guardar:', error);
                showCustomToast('error', '¡Error!', 'Error de conexión');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }


        /* =============================================
           REDES SOCIALES — agregar / eliminar / toggle
           ============================================= */
        function agregarRedSocial(nombre = '') {
            const list = document.getElementById('redes-list');
            const tr = document.createElement('tr');
            const nombreSeguro = escapeHtmlAttribute(nombre);

            tr.innerHTML = `
                ${renderSocialIconCell(nombre)}
                <td>
                    <input type="text" value="${nombreSeguro}" placeholder="Nombre" class="field-input red-nombre" style="max-width:150px;" readonly>
                </td>
                <td>
                    <input type="url" placeholder="https://..." class="field-input red-link" style="min-width:250px;">
                </td>
                <td>
                    <label class="switch-wrapper">
                        <input type="checkbox" checked class="switch-input" onchange="toggleVisibilidad(this)"/>
                        <div class="switch-track"><div class="switch-thumb"></div></div>
                    </label>
                </td>
                <td>
                    <button onclick="eliminarRedSocial(this)" class="btn-icon btn-destructive">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </td>
            `;
            tr.classList.add('social-row');
            tr.dataset.iconoActual = '';
            list.appendChild(tr);
            attachSocialNameListener(tr);

            const linkInput = tr.querySelector('.red-link');
            linkInput.addEventListener('blur', function () {
                const val = this.value.trim();
                if (val !== '') {
                    try {
                        new URL(val);
                        this.classList.remove('error'); // Es válida
                    } catch (e) {
                        this.classList.add('error'); // Es inválida, aplica borde rojo
                    }
                } else {
                    this.classList.remove('error'); // Si lo deja vacío, limpiamos la alerta
                }
            });
        }

        function eliminarRedSocial(btn) {
            btn.closest('tr').remove();
        }

        function toggleVisibilidad(checkbox) {
            const row = checkbox.closest('tr');
            const nombre = row.querySelector('.red-nombre');
            const link = row.querySelector('.red-link');
            const on = checkbox.checked;

            [nombre, link].forEach(el => {
                if (!el) return;
                el.disabled = !on;
                el.style.opacity = on ? '1' : '0.4';
                el.style.cursor = on ? 'text' : 'not-allowed';
                el.style.background = on ? '#ffffff' : '#f3f4f6';
            });
        }

        /* =============================================
        PREGUNTAS FRECUENTES (FAQ)
        ============================================= */
        let faqRowCounter = 1;

        function createFaqRow(item = {}, index) {
            const id = item.pf_id || '';
            const pregunta = item.pf_nombre_pregunta || '';
            const respuesta = item.pf_nombre_respuesta || '';
            const isChecked = item.pf_estado !== undefined ? (item.pf_estado != 0 ? 'checked' : '') : 'checked';
            const disabledClass = !isChecked ? 'simbologia-row-disabled' : '';

            return `
                <div class="faq-row simbologia-row bg-slate-50 border border-gray-200 rounded-xl p-4 ${disabledClass}" data-faq-id="${id}" data-index="${index}">
                    <div class="grid gap-4 md:grid-cols-[1fr_auto]">
                        <div class="space-y-4">
                            <div class="field-group">
                                <label class="field-label">Pregunta</label>
                                <input type="text" class="field-input faq-pregunta" value="${pregunta.replace(/"/g, '&quot;')}" placeholder="Ej: ¿Cómo adjunto documentos a un trámite?" />
                            </div>
                            <div class="field-group">
                                <label class="field-label">Respuesta</label>
                                <textarea class="field-input faq-respuesta h-20" placeholder="Escribe la respuesta detallada aquí...">${respuesta.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</textarea>
                            </div>
                        </div>
                        <div class="flex flex-col items-center justify-start gap-4 pt-6">
                            <label class="switch-wrapper">
                                <input type="checkbox" class="switch-input faq-visible" ${isChecked} onchange="toggleFaqRow(this)" />
                                <div class="switch-track"><div class="switch-thumb"></div></div>
                            </label>
                            <button type="button" class="btn-icon btn-destructive" title="Eliminar pregunta" onclick="removeFaqRow(this)">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }

        function addFaqRow(item = {}) {
            const list = document.getElementById('faq-list');
            list.insertAdjacentHTML('beforeend', createFaqRow(item, faqRowCounter++));
        }

        function removeFaqRow(button) {
            const row = button.closest('.faq-row');
            if (row) row.remove();
        }

        function toggleFaqRow(checkbox) {
            const row = checkbox.closest('.faq-row');
            if (row) {
                row.classList.toggle('simbologia-row-disabled', !checkbox.checked);
            }
        }

        function renderFaqRows(items) {
            const list = document.getElementById('faq-list');
            if (!list) return;
            list.innerHTML = '';
            if (items && items.length > 0) {
                items.forEach((item, index) => {
                    list.insertAdjacentHTML('beforeend', createFaqRow(item, index));
                });
                faqRowCounter = items.length;
            } else {
                addFaqRow(); // Añadir una fila vacía por defecto
            }
        }
    </script>

    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>

    <div id="toast-container"></div>

</body>

</html>