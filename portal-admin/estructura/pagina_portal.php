<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('paginas_institucionales', 'view');
$canCreatePage = hasPermission('paginas_institucionales', 'create');
$canEditPage = hasPermission('paginas_institucionales', 'edit');
$canDisablePage = hasPermission('paginas_institucionales', 'disable');
$canDeletePage = hasPermission('paginas_institucionales', 'delete');
$canAnyAction = $canEditPage || $canDisablePage || $canDeletePage;

require_once __DIR__ . '/../../core/db.php';
$pdo = DB::connect();

$pageTitle = 'Páginas del Portal';

$currentSection = 'estructura';
$currentSubsection = 'pagina_portal';

// Obtener todas las páginas con su layout y tipo de contenido
try {
    $stmt = $pdo->query("SELECT p.*, l.lay_nombre, l.lay_vista, tc.tc_nombre 
                         FROM portal_pagina p
                         JOIN portal_layout l ON p.pag_lay_id = l.lay_id
                         LEFT JOIN tipo_contenido tc ON p.pag_tc_id = tc.tc_id
                         ORDER BY p.pag_id DESC");
    $paginas = $stmt->fetchAll();

    // Obtener layouts para el modal
    $layouts = $pdo->query("SELECT * FROM portal_layout WHERE lay_estado = 1")->fetchAll();

    // Obtener tipos de contenido para el modal
    $tiposContenido = $pdo->query("SELECT * FROM tipo_contenido WHERE tc_estado = 1")->fetchAll();
} catch (Exception $e) {
    $paginas = [];
    $layouts = [];
    $tiposContenido = [];
}

// Mapeo de iconos por vista de layout
$layoutIcons = [
    'layout_info' => 'fa-solid fa-table-list',
    'layout_info_descarga' => 'fa-regular fa-file-arrow-down',
    'layout_pagina' => 'fa-solid fa-file-lines',
    'layout_galeria' => 'fa-regular fa-images',
    'layout_video' => 'fa-solid fa-video',
    'layout_documentos' => 'fa-solid fa-file-pdf',
];
?>
<!DOCTYPE html>
<html lang="es">

<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<body>
    <?php include __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout">
        <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">


            <main class="admin-page">
                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <a href="#">Estructura</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Páginas del portal</span>
                </nav>

                <!-- Page header -->
                <div class="pi-page-header">
                    <div class="pi-page-header__left">
                        <h1 class="pi-page-header__title">Páginas del portal</h1>
                        <p class="pi-page-header__subtitle">Gestiona las páginas públicas del portal basadas en layouts
                            predeterminados.</p>
                    </div>
                    <?php if (!empty($canCreatePage)): ?>
                        <?php renderBotonPrincipal([
                            'id' => 'btnNuevaPagina',
                            'tag' => 'button',
                            'type' => 'button',
                            'onclick' => 'openPageModal()',
                            'icon' => $basePath . '/assets/img/plus_app.svg',
                            'slot' => 'Nueva página',
                            'bgColor' => '#C90000',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#C90000',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#C90000',
                            'iconColor' => '#FFFFFF',
                            'iconHoverColor' => '#C90000',
                            'extraClass' => 'h-11 min-h-11 px-[18px] py-0 rounded-lg text-sm font-semibold shrink-0',
                        ]); ?>
                    <?php endif; ?>
                </div>

                <!-- Table -->
                <div class="pi-table-section">
                    <h2 class="pi-table-section__title">Listado de páginas</h2>

                    <div class="pi-table-wrapper">
                        <table class="pi-table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Layout</th>
                                    <th>Tipo de contenido</th>
                                    <th class="pi-table--center">Estado</th>
                                    <?php if ($canAnyAction): ?>
                                        <th class="pi-table--center">Acciones</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($paginas)): ?>
                                    <tr>
                                        <td colspan="<?php echo $canAnyAction ? 5 : 4; ?>" class="pi-table__empty">No hay
                                            páginas configuradas</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($paginas as $p):
                                        $icon = $layoutIcons[$p['lay_vista']] ?? 'fa-solid fa-file';
                                    ?>
                                        <tr>
                                            <td class="pi-table__name"><?php echo htmlspecialchars($p['pag_nombre']); ?></td>
                                            <td class="pi-table__layout">
                                                <i class="<?php echo htmlspecialchars($icon); ?> pi-table__layout-icon"></i>
                                                <?php echo htmlspecialchars($p['lay_nombre']); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($p['tc_nombre'] ?? 'Sin asignar'); ?></td>
                                            <td class="pi-table--center">
                                                <span
                                                    class="pi-badge <?php echo $p['pag_estado'] ? 'pi-badge--active' : 'pi-badge--hidden'; ?>">
                                                    <?php echo $p['pag_estado'] ? 'Activa' : 'Oculta'; ?>
                                                </span>
                                            </td>
                                            <?php if ($canAnyAction): ?>
                                                <td class="pi-table--center">
                                                    <div class="pi-actions-wrapper">
                                                        <button class="pi-actions-btn" onclick="toggleActions(this)"
                                                            aria-label="Acciones">
                                                            <i class="fa-solid fa-ellipsis"></i>
                                                        </button>
                                                        <div class="pi-actions-dropdown">
                                                            <?php if (!empty($canEditPage)): ?>
                                                                <button onclick="editPage(<?php echo $p['pag_id']; ?>)">
                                                                    <i class="fa-solid fa-pen"></i> Editar
                                                                </button>
                                                            <?php endif; ?>
                                                            <?php if (!empty($canDisablePage)): ?>
                                                                <button onclick="toggleStatus(this, <?php echo $p['pag_id']; ?>)">
                                                                    <i
                                                                        class="fa-solid fa-eye<?php echo $p['pag_estado'] ? '-slash' : ''; ?>"></i>
                                                                    <?php echo $p['pag_estado'] ? 'Ocultar' : 'Activar'; ?>
                                                                </button>
                                                            <?php endif; ?>
                                                            <?php if (!empty($canDeletePage)): ?>
                                                                <button class="pi-actions-dropdown__danger"
                                                                    onclick="deletePage(<?php echo $p['pag_id']; ?>)">
                                                                    <i class="fa-solid fa-trash"></i> Eliminar
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </section>
    </div>

    <!-- Modal nueva/editar página -->
    <div id="pageModal" class="pi-modal" style="display:none;">
        <div class="pi-modal__content">
            <header class="pi-modal__header">
                <div>
                    <h2 id="pageModalTitle">Crear nueva página</h2>
                    <p id="pageModalSubtitle">Configura una nueva página del portal basada en un layout predeterminado.
                    </p>
                </div>
                <button class="pi-modal__close" onclick="closePageModal()" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </header>
            <div class="pi-modal__body">
                <input type="hidden" id="pag_id" name="pag_id">
                <div class="pi-form-group">
                    <label for="pag_nombre">Nombre de la página</label>
                    <input type="text" id="pag_nombre" name="pag_nombre"
                        placeholder="Ej: Noticias, Comunicados, Boletines" required>
                </div>

                <div class="pi-form-group">
                    <label for="pag_layout">Layout (estructura visual)</label>
                    <select id="pag_layout" name="pag_layout" required>
                        <option value="">Seleccionar layout</option>
                        <?php foreach ($layouts as $l): ?>
                            <option value="<?php echo $l['lay_id']; ?>"><?php echo htmlspecialchars($l['lay_nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="pi-form-group">
                    <label for="pag_tipo">Tipo de contenido</label>
                    <select id="pag_tipo" name="pag_tipo" required>
                        <option value="">Seleccionar tipo de contenido</option>
                        <?php foreach ($tiposContenido as $tc): ?>
                            <option value="<?php echo $tc['tc_id']; ?>"><?php echo htmlspecialchars($tc['tc_nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="pi-form-group__help">El contenido se obtiene de los tipos de contenido
                        configurados</small>
                </div>

                <div class="pi-form-group">
                    <label for="pag_orden">Ordenar por</label>
                    <select id="pag_orden" name="pag_orden">
                        <option value="recientes">Recientes</option>
                        <option value="masvistos">Más vistos</option>
                    </select>
                </div>

                <div class="pi-form-group pi-form-group--toggle">
                    <label for="pag_activo" class="pi-toggle-label">
                        <div class="pi-toggle-switch">
                            <input type="checkbox" id="pag_activo" name="pag_activo" value="1" checked>
                            <span class="pi-toggle-slider"></span>
                        </div>
                        <div class="pi-toggle-content">
                            <span class="pi-toggle-title">Estado</span>
                            <span class="pi-toggle-description">La página será visible en el portal</span>
                        </div>
                    </label>
                </div>
            </div>
            <footer class="pi-modal__footer">
                <button class="pi-btn-secondary" onclick="closePageModal()">Cancelar</button>
                <button class="pi-btn-primary" onclick="savePage()">Guardar página</button>
            </footer>
        </div>
    </div>

    <style>
        .admin-page {
            padding: 10px 10px 30px 10px;
            padding: 20px;
        }

        /* ── Breadcrumb ──────────────────────────────── */
        .pi-breadcrumb {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 20px;
        }

        .pi-breadcrumb a {
            color: #6b7280;
            text-decoration: none;
        }

        .pi-breadcrumb a:hover {
            color: #111;
        }

        .pi-breadcrumb strong {
            color: #111;
            font-weight: 600;
        }

        .pi-breadcrumb__sep {
            font-size: 10px;
            color: #9ca3af;
        }

        /* ── Page header ─────────────────────────────── */
        .pi-page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 28px;
            gap: 16px;
        }

        .pi-page-header__title {
            font-size: 32px;
            font-weight: 700;
            color: #111;
            margin: 0 0 4px;
        }

        .pi-page-header__subtitle {
            font-size: 14px;
            color: #6b7280;
            margin: 0;
        }

        /* ── Buttons ─────────────────────────────────── */
        .pi-btn-primary {
            width: auto;
            height: 30px;
            align-items: center;
            gap: 4px;
            padding: 7px 14px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
            transition: background .15s;
        }

        .pi-btn-primary:hover {
            background: #2563eb;
        }

        .pi-btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: background .15s;
        }

        .pi-btn-secondary:hover {
            background: #e5e7eb;
        }

        /* ── Table section ───────────────────────────── */
        .pi-table-section {}

        .pi-table-section__title {
            font-size: 15px;
            font-weight: 600;
            color: #111;
            margin: 0 0 14px;
        }

        .pi-table-wrapper {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            overflow: visible;
        }

        .pi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 14px;
        }

        .pi-table thead tr {
            background: #fff;
        }

        .pi-table th {
            padding: 12px 16px;
            text-align: left;
            font-weight: 500;
            color: #6b7280;
            font-size: 13px;
            border-bottom: 1px solid #e5e7eb;
        }

        /* Redondear esquinas superiores */
        .pi-table thead tr:first-child th:first-child {
            border-top-left-radius: 10px;
        }

        .pi-table thead tr:first-child th:last-child {
            border-top-right-radius: 10px;
        }

        /* Redondear esquinas inferiores */
        .pi-table tbody tr:last-child td:first-child {
            border-bottom-left-radius: 10px;
        }

        .pi-table tbody tr:last-child td:last-child {
            border-bottom-right-radius: 10px;
        }

        .pi-table--center {
            text-align: center !important;
        }

        .pi-table td {
            padding: 14px 16px;
            color: #111;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }

        .pi-table tbody tr:last-child td {
            border-bottom: none;
        }

        .pi-table tbody tr:hover {
            background: #fafafa;
        }

        .pi-table__name {
            font-weight: 500;
        }

        .pi-table__layout {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #374151;
        }

        .pi-table__layout-icon {
            color: #6b7280;
            font-size: 13px;
        }

        .pi-table__empty {
            text-align: center;
            color: #9ca3af;
            padding: 32px;
        }

        /* ── Badges ──────────────────────────────────── */
        .pi-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .pi-badge--active {
            background: #d1fae5;
            color: #065f46;
        }

        .pi-badge--hidden {
            background: #e5e7eb;
            color: #374151;
        }

        /* ── Actions dropdown ────────────────────────── */
        .pi-actions-wrapper {
            position: relative;
            display: inline-block;
        }

        .pi-actions-btn {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 50%;
            background: #e5e7eb;
            color: #374151;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .15s;
        }

        .pi-actions-btn:hover {
            background: #d1d5db;
        }

        .pi-actions-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .15);
            min-width: 150px;
            z-index: 500;
            overflow: hidden;
            margin-top: 4px;
        }

        .pi-actions-dropdown.is-open {
            display: block;
        }

        .pi-actions-dropdown button {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            padding: 9px 14px;
            border: none;
            background: none;
            font-size: 13px;
            color: #374151;
            cursor: pointer;
            text-align: left;
        }

        .pi-actions-dropdown button:hover {
            background: #f9fafb;
        }

        .pi-actions-dropdown__danger {
            color: #dc2626 !important;
        }

        .pi-actions-dropdown__danger:hover {
            background: #fef2f2 !important;
        }

        /* ── Modal ───────────────────────────────────── */
        .pi-modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .pi-modal__content {
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 480px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .2);
        }

        .pi-modal__header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 20px 24px;
            border-bottom: 1px solid #e5e7eb;
        }

        .pi-modal__header h2 {
            font-size: 17px;
            font-weight: 600;
            margin: 0 0 6px;
            color: #111;
        }

        .pi-modal__header p {
            font-size: 13px;
            color: #6b7280;
            margin: 0;
        }

        .pi-modal__close {
            border: none;
            background: none;
            font-size: 16px;
            color: #6b7280;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
        }

        .pi-modal__close:hover {
            color: #111;
            background: #f3f4f6;
        }

        .pi-modal__body {
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .pi-modal__footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            padding: 16px 24px;
            border-top: 1px solid #e5e7eb;
        }

        /* ── Form ────────────────────────────────────── */
        .pi-form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .pi-form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }

        .pi-form-group input,
        .pi-form-group select {
            padding: 9px 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            color: #111;
            outline: none;
            transition: border-color .15s;
        }

        .pi-form-group input:focus,
        .pi-form-group select:focus {
            border-color: #3b82f6;
        }

        .pi-form-group__help {
            font-size: 12px;
            color: #6b7280;
            margin-top: 3px;
        }

        /* ── Toggle Switch ──────────────────────────── */
        .pi-form-group--toggle {
            flex-direction: row;
        }

        .pi-toggle-label {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .pi-toggle-switch {
            position: relative;
            width: 44px;
            height: 24px;
            flex-shrink: 0;
        }

        .pi-toggle-switch input {
            display: none;
        }

        .pi-toggle-slider {
            position: absolute;
            inset: 0;
            background: #d1d5db;
            border-radius: 12px;
            transition: background .3s;
        }

        .pi-toggle-switch input:checked+.pi-toggle-slider {
            background: #3b82f6;
        }

        .pi-toggle-slider::before {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: white;
            top: 2px;
            left: 2px;
            transition: left .3s;
        }

        .pi-toggle-switch input:checked+.pi-toggle-slider::before {
            left: 22px;
        }

        .pi-toggle-content {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .pi-toggle-title {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }

        .pi-toggle-description {
            font-size: 12px;
            color: #6b7280;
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
    </style>

    <script>
        // Dropdown actions
        function toggleActions(btn) {
            const dd = btn.nextElementSibling;
            document.querySelectorAll('.pi-actions-dropdown.is-open').forEach(el => {
                if (el !== dd) el.classList.remove('is-open');
            });
            dd.classList.toggle('is-open');
        }
        document.addEventListener('click', e => {
            if (!e.target.closest('.pi-actions-wrapper')) {
                document.querySelectorAll('.pi-actions-dropdown.is-open')
                    .forEach(el => el.classList.remove('is-open'));
            }
        });

        // Modal
        function openPageModal() {
            document.getElementById('pageModal').style.display = 'flex';
            document.getElementById('pageModalTitle').textContent = 'Crear nueva página';
            document.getElementById('pageModalSubtitle').textContent = 'Configura una nueva página del portal basada en un layout predeterminado.';

            // Limpiar formulario
            document.getElementById('pag_id').value = '';
            document.getElementById('pag_nombre').value = '';
            document.getElementById('pag_layout').value = '';
            document.getElementById('pag_tipo').value = '';
            document.getElementById('pag_orden').value = 'recientes';
            document.getElementById('pag_activo').checked = true;
        }

        function closePageModal() {
            document.getElementById('pageModal').style.display = 'none';
        }

        function savePage() {
            const pag_id = document.getElementById('pag_id').value;
            const pag_nombre = document.getElementById('pag_nombre').value.trim();
            const pag_lay_id = document.getElementById('pag_layout').value;
            const pag_tc_id = document.getElementById('pag_tipo').value;
            const pag_orden_contenido = document.getElementById('pag_orden').value;
            const pag_estado = document.getElementById('pag_activo').checked ? 1 : 0;

            if (!pag_nombre || !pag_lay_id) {
                alert('Por favor completa los campos obligatorios (Nombre y Layout)');
                return;
            }

            const data = {
                pag_id,
                pag_nombre,
                pag_lay_id,
                pag_tc_id,
                pag_orden_contenido,
                pag_estado
            };

            fetch('guardar_pagina.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert(result.message);
                        location.reload();
                    } else {
                        alert(result.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ocurrió un error al guardar la página');
                });
        }

        // Editar página
        function editPage(id) {
            fetch(`get_pagina.php?id=${id}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.text().then(text => {
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            console.error("Respuesta no es JSON:", text);
                            throw new Error("La respuesta del servidor no es un JSON válido");
                        }
                    });
                })
                .then(data => {
                    if (data.success === false) {
                        alert('Error: ' + data.message);
                        return;
                    }

                    if (data.pag_id) {
                        document.getElementById('pageModal').style.display = 'flex';
                        document.getElementById('pageModalTitle').textContent = 'Editar página';
                        document.getElementById('pageModalSubtitle').textContent = 'Modifica la configuración de esta página del portal.';

                        // Llenar campos
                        document.getElementById('pag_id').value = data.pag_id;
                        document.getElementById('pag_nombre').value = data.pag_nombre;
                        document.getElementById('pag_layout').value = data.pag_lay_id;
                        document.getElementById('pag_tipo').value = data.pag_tc_id || '';
                        document.getElementById('pag_orden').value = data.pag_orden_contenido;
                        document.getElementById('pag_activo').checked = parseInt(data.pag_estado) === 1;
                    } else {
                        alert('Error al cargar datos de la página');
                    }
                })
                .catch(error => {
                    console.error('Error detallado:', error);
                    alert('Ocurrió un error al obtener los datos: ' + error.message);
                });
        }

        function toggleStatus(btn, id) {
            const row = btn.closest('tr');
            const badge = row.querySelector('.pi-badge');
            const isActivating = btn.innerText.trim() === 'Activar';
            const nuevoEstado = isActivating ? 1 : 0;

            fetch('cambiar_estado_pagina.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        pag_id: id,
                        pag_estado: nuevoEstado
                    })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        if (isActivating) {
                            badge.textContent = 'Activa';
                            badge.className = 'pi-badge pi-badge--active';
                            btn.innerHTML = '<i class="fa-solid fa-eye-slash"></i> Ocultar';
                        } else {
                            badge.textContent = 'Oculta';
                            badge.className = 'pi-badge pi-badge--hidden';
                            btn.innerHTML = '<i class="fa-solid fa-eye"></i> Activar';
                        }
                    } else {
                        alert('Error al actualizar el estado: ' + (result.message || 'Error desconocido'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ocurrió un error al intentar cambiar el estado');
                });
        }

        function deletePage(id) {
            // Buscar la fila de esta página para leer su estado visual actual
            const btn = document.querySelector(`button[onclick="deletePage(${id})"]`);
            const row = btn ? btn.closest('tr') : null;
            const badge = row ? row.querySelector('.pi-badge') : null;

            // Validar en el DOM: si el badge dice "Activa", está visible → bloquear
            const isActive = badge ? badge.classList.contains('pi-badge--active') : true;

            if (isActive) {
                alert('No se puede eliminar esta página porque está activa/visible.\nOcúltela primero usando "Ocultar" e intente nuevamente.');
                return;
            }

            if (!confirm('¿Está seguro de que desea eliminar esta página? Esta acción no se puede deshacer.')) {
                return;
            }

            fetch(`eliminar_pagina.php?id=${id}`)
                .then(r => r.json())
                .then(result => {
                    if (result.success) {
                        // Eliminar la fila del DOM sin recargar
                        if (row) row.remove();
                        alert(result.message);
                    } else {
                        alert(result.message);
                    }
                })
                .catch(() => alert('Ocurrió un error al intentar eliminar la página.'));
        }
    </script>

    <script src="<?php echo BASE_PATH; ?>/assets/js/shared/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
</body>

</html>