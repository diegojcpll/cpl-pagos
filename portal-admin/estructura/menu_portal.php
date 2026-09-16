<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('menu_portal', 'view');
$canEditMenu = hasPermission('menu_portal', 'edit');
$canDeleteMenu = hasPermission('menu_portal', 'delete');

require_once __DIR__ . '/../../core/db.php';
$pdo = DB::connect();

$pageTitle = 'Menu del Portal';
$currentSection = 'estructura';
$currentSubsection = 'menu_portal';

try {
    // Obtener todos los ítems del menú ordenados
    $stmt = $pdo->query("SELECT * FROM portal_menu ORDER BY men_orden ASC");
    $allItems = $stmt->fetchAll();

    // Organizar en jerarquía correctamente
    $menuTree = [];
    $lookup = [];

    foreach ($allItems as $row) {
        $row['children'] = [];
        $lookup[$row['men_id']] = $row;
    }

    foreach ($lookup as $id => &$item) {
        if ($item['men_id_padre'] === null || $item['men_id_padre'] == 0) {
            $menuTree[] = &$item;
        } else {
            $pId = $item['men_id_padre'];
            if (isset($lookup[$pId])) {
                $lookup[$pId]['children'][] = &$item;
            } else {
                $menuTree[] = &$item;
            }
        }
    }
    unset($item);

    // Obtener páginas para el modal
    $paginasDisponibles = $pdo->query("SELECT pag_id, pag_nombre FROM portal_pagina WHERE pag_estado = 1 ORDER BY pag_nombre ASC")->fetchAll();
} catch (Exception $e) {
    $menuTree = [];
    $paginasDisponibles = [];
    $allItems = [];
}

$tipoLabels = [
    'pagina_interna' => 'Página',
    'seccion' => 'Sección',
    'enlace_externo' => 'Enlace',
];

/**
 * Función recursiva para renderizar los items en el panel de administración
 */
function renderAdminMenuItem($item, $tipoLabels, $canEdit, $canDelete, $level = 0, $parentHidden = false)
{
    $hasChildren = !empty($item['children']);
    $isChild = $level > 0;
    $indentClass = $isChild ? ' pi-item-card--child' : '';

    // Si el padre o algún ancestro está oculto, este item también se fuerza a estar oculto visualmente
    $itemHidden = !$item['men_estado'] || $parentHidden;
?>
    <div class="pi-item-group" data-group-id="<?php echo htmlspecialchars($item['men_id']); ?>">
        <div class="pi-item-card<?php echo $indentClass; ?><?php echo $itemHidden ? ' is-disabled' : ''; ?>"
            draggable="true" data-id="<?php echo htmlspecialchars($item['men_id']); ?>"
            data-tipo="<?php echo htmlspecialchars($item['men_tipo']); ?>"
            data-visible="<?php echo $itemHidden ? '0' : '1'; ?>">

            <div class="pi-item-card__drag">
                <i class="fa-solid fa-grip-vertical"></i>
            </div>

            <?php if ($item['men_tipo'] === 'seccion'): ?>
                <button class="pi-item-card__chevron"
                    onclick="toggleItemExpand(this, '<?php echo htmlspecialchars($item['men_id']); ?>')">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
            <?php else: ?>
                <div class="pi-item-card__chevron" style="visibility: hidden;"></div>
            <?php endif; ?>

            <div class="pi-item-card__icon">
                <i class="<?php echo htmlspecialchars($item['men_icono'] ?? 'fa-solid fa-file'); ?>"></i>
            </div>
            <div class="pi-item-card__content">
                <div class="pi-item-card__header">
                    <h3><?php echo htmlspecialchars($item['men_nombre']); ?></h3>
                    <span
                        class="pi-badge-tipo"><?php echo htmlspecialchars($tipoLabels[$item['men_tipo']] ?? $item['men_tipo']); ?></span>
                </div>
                <p class="pi-item-card__url"><?php echo htmlspecialchars($item['men_url_externa'] ?: 'Página interna'); ?>
                </p>
            </div>

            <div class="pi-item-card__actions">
                <?php if (!empty($canEdit) || !empty($canDelete)): ?>
                    <button class="pi-actions-btn" onclick="toggleActions(this)" title="Más opciones">
                        <i class="fa-solid fa-ellipsis"></i>
                    </button>
                    <div class="pi-actions-dropdown">
                        <?php if (!empty($canEdit)): ?>
                            <button onclick="editItem('<?php echo htmlspecialchars($item['men_id']); ?>')" class="pi-action-item">
                                <i class="fa-solid fa-pen"></i> Editar
                            </button>
                            <button onclick="toggleVisibility('<?php echo htmlspecialchars($item['men_id']); ?>')"
                                class="pi-action-item js-visibility-btn" <?php echo $parentHidden ? ' style="display: none;"' : ''; ?>>
                                <i class="fa-solid fa-eye<?php echo $item['men_estado'] ? '-slash' : ''; ?>"></i>
                                <?php echo $item['men_estado'] ? 'Ocultar' : 'Mostrar'; ?>
                            </button>
                        <?php endif; ?>
                        <?php if (!empty($canDelete)): ?>
                            <button onclick="deleteItem('<?php echo htmlspecialchars($item['men_id']); ?>')"
                                class="pi-action-item pi-action-item--danger">
                                <i class="fa-solid fa-trash"></i> Eliminar
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="pi-item-children" id="children-<?php echo htmlspecialchars($item['men_id']); ?>"
            style="<?php echo $hasChildren ? 'display:flex;' : 'display:none;'; ?>">
            <?php if ($hasChildren) {
                foreach ($item['children'] as $child) {
                    renderAdminMenuItem($child, $tipoLabels, $canEdit, $canDelete, $level + 1, $itemHidden);
                }
            } ?>
        </div>
    </div>
<?php
}

/**
 * Función recursiva para renderizar los items en la vista previa
 */
function renderPreviewMenuItem($item, $level = 0, $parentHidden = false)
{
    $hasChildren = !empty($item['children']);
    $itemHidden = !$item['men_estado'] || $parentHidden;
?>
    <div class="pi-preview-menu__item-wrapper" data-id="<?php echo htmlspecialchars($item['men_id']); ?>"
        style="<?php echo $itemHidden ? 'display:none;' : ''; ?>">
        <div class="pi-preview-menu__item"
            style="<?php echo $level > 0 ? 'padding-left: ' . (16 + ($level * 12)) . 'px;' : ''; ?>">
            <i class="<?php echo htmlspecialchars($item['men_icono'] ?? 'fa-solid fa-file'); ?>"></i>
            <span><?php echo htmlspecialchars($item['men_nombre']); ?></span>
            <?php if ($hasChildren): ?>
                <i class="fa-solid fa-chevron-right pi-preview-menu__chevron"></i>
            <?php endif; ?>
        </div>
        <?php if ($hasChildren): ?>
            <div class="pi-preview-menu__children" style="display:none;">
                <?php foreach ($item['children'] as $child) {
                    renderPreviewMenuItem($child, $level + 1, $itemHidden);
                } ?>
            </div>
        <?php endif; ?>
    </div>
<?php
}

/**
 * Función recursiva para mostrar secciones en el selector de padre
 */
function renderParentOptions($items, $level = 0, $selectedId = null)
{
    foreach ($items as $item) {
        if ($item['men_tipo'] === 'seccion') {
            $indent = str_repeat('&nbsp;&nbsp;', $level);
            $selected = ($selectedId == $item['men_id']) ? ' selected' : '';
            echo '<option value="' . $item['men_id'] . '"' . $selected . '>' . $indent . htmlspecialchars($item['men_nombre']) . '</option>';
            if (!empty($item['children'])) {
                renderParentOptions($item['children'], $level + 1, $selectedId);
            }
        }
    }
}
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

                    <span class="admin-breadcrumb__current">Menú del portal</span>
                </nav>

                <!-- Page header -->
                <div class="pi-page-header">
                    <div class="pi-page-header__left">
                        <h1 class="pi-page-header__title">Menú del portal</h1>
                        <p class="pi-page-header__subtitle">Configura los elementos y secciones destacadas que se
                            mostrarán en la página principal del portal.</p>
                    </div>
                    <?php if (!empty($canEditMenu) || !empty($canDeleteMenu)): ?>
                        <?php renderBotonPrincipal([
                            'id' => 'btnGuardarMenu',
                            'tag' => 'button',
                            'type' => 'button',
                            'onclick' => 'openSaveModal()',
                            'icon' => $basePath . '/assets/img/save_app.svg',
                            'slot' => 'Guardar',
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

                <!-- Two column layout -->
                <div class="pi-two-column">
                    <!-- Left column: Configuration -->
                    <div class="pi-column-left">
                        <article class="pi-config-section">
                            <div class="pi-config-section__header">
                                <div class="pi-config-section__header-left">
                                    <h2>Secciones destacadas</h2>
                                    <p>Selecciona qué secciones mostrar y su orden de aparición</p>

                                </div>
                                <?php if (!empty($canEditMenu)): ?>
                                    <?php renderBotonPrincipal([
                                        'id' => 'btnNuevoItem',
                                        'tag' => 'button',
                                        'type' => 'button',
                                        'onclick' => 'openItemModal()',
                                        'icon' => $basePath . '/assets/img/plus_app.svg',
                                        'slot' => 'Nuevo Ítem',
                                        'bgColor' => '#C90000',
                                        'textColor' => '#FFFFFF',
                                        'borderColor' => '#C90000',
                                        'hoverBgColor' => '#FFFFFF',
                                        'hoverTextColor' => '#C90000',
                                        'iconColor' => '#FFFFFF',
                                        'iconHoverColor' => '#C90000',
                                        'extraClass' => 'rounded-lg text-sm font-semibold ',
                                    ]); ?>
                                <?php endif; ?>
                            </div>

                            <div class="pi-items-list">
                                <?php if (empty($menuTree)): ?>
                                    <p class="empty-state">No hay ítems configurados.</p>
                                <?php else: ?>
                                    <?php foreach ($menuTree as $item) {
                                        renderAdminMenuItem($item, $tipoLabels, $canEditMenu, $canDeleteMenu);
                                    } ?>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>

                    <!-- Right column: Preview -->
                    <div class="pi-column-right">
                        <article class="pi-preview-section">
                            <div class="pi-preview-section__header">
                                <h2>Vista previa</h2>
                                <p>Así se verá en el portal</p>
                            </div>

                            <div class="pi-preview-box">
                                <div class="pi-preview-header">
                                    <div class="pi-preview-logo">
                                        <i class="fa-solid fa-building"></i>
                                        <span>CPL</span>
                                    </div>
                                </div>

                                <nav class="pi-preview-menu">
                                    <?php foreach ($menuTree as $item) {
                                        renderPreviewMenuItem($item);
                                    } ?>
                                </nav>
                            </div>
                        </article>

                        <article class="pi-info-section">
                            <h3>Información</h3>
                            <div class="pi-info-box">
                                <?php
                                $totalCount = count($allItems);
                                $activeCount = count(array_filter($allItems, fn($i) => $i['men_estado']));
                                ?>
                                <p><strong>Total de ítems:</strong> <?php echo $totalCount; ?></p>
                                <p id="active-count"><strong>Ítems activos:</strong> <?php echo $activeCount; ?></p>
                                <p class="pi-info-hint"><i class="fa-solid fa-lightbulb"></i> Arrastra los items para
                                    cambiar su orden y jerarquía</p>
                            </div>
                        </article>
                    </div>
                </div>

            </main>
        </section>
    </div>

    <!-- Modal para agregar/editar item -->
    <div id="itemModal" class="pi-modal" style="display:none;">
        <div class="pi-modal__content">
            <header class="pi-modal__header">
                <div>
                    <h2 id="itemModalTitle">Agregar ítem al menú</h2>
                    <p id="itemModalSubtitle">Crea un nuevo elemento en la navegación principal</p>
                </div>
                <button class="pi-modal__close" onclick="closeItemModal()" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </header>
            <div class="pi-modal__body">
                <input type="hidden" id="men_id">
                <div class="pi-form-group">
                    <label for="item_tipo">Tipo de ítem</label>
                    <select id="item_tipo" name="item_tipo" class="pi-select" onchange="updatePageSelector()">
                        <option value="pagina_interna">Página interna</option>
                        <option value="seccion">Sección con subítems</option>
                        <option value="enlace_externo">Enlace externo</option>
                    </select>
                </div>

                <div class="pi-form-group">
                    <label for="item_padre">Ubicación (Padre)</label>
                    <select id="item_padre" class="pi-select">
                        <option value="">-- Ítem Raíz --</option>
                        <?php renderParentOptions($menuTree); ?>
                    </select>
                </div>

                <!-- Para SECCIÓN: Solo nombre -->
                <div class="pi-form-group" id="sectionNameField" style="display:none;">
                    <label for="item_nombre">Nombre de la sección</label>
                    <input type="text" id="item_nombre" name="item_nombre" class="pi-input"
                        placeholder="Ej: Institucional, Servicios">
                    <small class="pi-form-group__help">Las secciones agrupan páginas relacionadas</small>
                </div>

                <!-- Para PÁGINA INTERNA: Selector de página existente -->
                <div class="pi-form-group" id="pageSelector" style="display:flex;">
                    <label for="item_pagina">Seleccionar página</label>
                    <select id="item_pagina" name="item_pagina" class="pi-select">
                        <option value="">Seleccionar página existente</option>
                        <?php foreach ($paginasDisponibles as $pag): ?>
                            <option value="<?php echo $pag['pag_id']; ?>">
                                <?php echo htmlspecialchars($pag['pag_nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="pi-form-group__help">Solo puedes agregar páginas creadas en &quot;Páginas del
                        portal&quot;</small>
                </div>

                <!-- Para ENLACE EXTERNO: Nombre y URL -->
                <div class="pi-form-group" id="linkNameField" style="display:none;">
                    <label for="item_link_nombre">Nombre del enlace</label>
                    <input type="text" id="item_link_nombre" name="item_link_nombre" class="pi-input"
                        placeholder="Ej: Portal de transparencia">
                </div>

                <div class="pi-form-group" id="urlField" style="display:none;">
                    <label for="item_url">URL externa</label>
                    <input type="url" id="item_url" name="item_url" class="pi-input" placeholder="https://ejemplo.com">
                    <small class="pi-form-group__help">El enlace se abrirá en una nueva pestaña</small>
                </div>

                <!-- Icono - visible para todos los tipos -->
                <div class="pi-form-group">
                    <label for="item_icono">Icono</label>
                    <select id="item_icono" name="item_icono" class="pi-select">
                        <option value="fa-solid fa-house">Inicio</option>
                        <option value="fa-solid fa-file" selected>Documento</option>
                        <option value="fa-solid fa-users">Usuarios</option>
                        <option value="fa-solid fa-building">Edificio</option>
                        <option value="fa-solid fa-calendar">Calendario</option>
                        <option value="fa-solid fa-phone">Teléfono</option>
                        <option value="fa-solid fa-briefcase">Maletín</option>
                        <option value="fa-solid fa-image">Imagen</option>
                        <option value="fa-solid fa-link">Enlace</option>
                        <option value="fa-solid fa-newspaper">Periódico</option>
                        <option value="fa-solid fa-envelope">Correo</option>
                        <option value="fa-solid fa-info-circle">Información</option>
                    </select>
                </div>

                <!-- Visibilidad - siempre visible -->
                <div class="pi-toggle-field">
                    <div class="pi-toggle-field__info">
                        <p class="pi-toggle-field__title">Visible</p>
                        <p class="pi-toggle-field__description">Mostrar en el menú público</p>
                    </div>
                    <label class="pi-switch">
                        <input type="checkbox" id="item_visible" name="item_visible" checked>
                        <span class="pi-switch__slider"></span>
                    </label>
                </div>
            </div>
            <footer class="pi-modal__footer">
                <footer class="pi-modal__footer">
                    <?php renderBotonTerciario([
                        'id' => 'btnCancelarItem',
                        'tag' => 'button',
                        'type' => 'button',
                        'onclick' => 'closeItemModal()',
                        'slot' => 'X Cancelar',
                        'bgColor' => '#858585',
                        'textColor' => '#FFFFFF',
                        'borderColor' => '#858585',
                        'hoverBgColor' => '#FFFFFF',
                        'hoverTextColor' => '#858585',
                        'extraClass' => 'rounded-lg text-sm font-semibold ',
                    ]); ?>

                    <?php renderBotonTerciario([
                        'id' => 'btnGuardarItem',
                        'tag' => 'button',
                        'type' => 'button',
                        'onclick' => 'saveItem()',
                        'slot' => '✓ Aceptar',
                        'bgColor' => '#C90000',
                        'textColor' => '#FFFFFF',
                        'borderColor' => '#C90000',
                        'hoverBgColor' => '#FFFFFF',
                        'hoverTextColor' => '#C90000',
                        'iconColor' => '#FFFFFF',
                        'iconHoverColor' => '#C90000',
                        'extraClass' => 'rounded-lg text-sm font-semibold ',
                    ]); ?>
                </footer>
            </footer>
        </div>
    </div>

    <style>
        .admin-page {

            padding: 32px;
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
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            background: #0088ff;
            color: white;
            border: none;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background .15s;
            height: 30px;
        }

        .pi-btn-primary:hover {
            background: #0067c2;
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

        /*.pi-btn-small {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            background: #C90000;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s;
            height: 44px;
            border: 1px solid transparent;
        }

        .pi-btn-small:hover {
            background: #ffffff;
            color: #C90000;
            border: 1.5px solid #C90000;
        }*/

        /* ── Two Column Layout ───────────────────────── */
        .pi-two-column {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 24px;
        }

        @media (max-width: 1200px) {
            .pi-two-column {
                grid-template-columns: 1fr;
            }
        }

        /* ── Config Section ──────────────────────────── */
        .pi-config-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px;
        }

        .pi-config-section__header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }

        .pi-config-section__header-left {
            flex: 1;
            min-width: 0;
        }

        .pi-config-section__header h2 {
            font-size: 20px;
            font-weight: 600;
            color: #1F2937;
            margin: 0 0 4px;
        }

        .pi-config-section__header p {
            font-size: 14px;
            color: #6B7280;
            margin: 0;
        }

        /* ── Items List ──────────────────────────────── */
        .pi-items-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .pi-item-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            cursor: grab;
            transition: all .15s;
        }

        .pi-item-card:active {
            cursor: grabbing;
            opacity: 0.7;
        }

        .pi-item-card:hover {
            background: #f3f4f6;
            border-color: #d1d5db;
        }

        .pi-item-card.is-disabled {
            background: #f3f4f6;
        }

        .pi-item-card.is-disabled> :not(.pi-item-card__actions) {
            opacity: 0.5;
        }

        .pi-item-children {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 8px;
            padding-left: 28px;
            min-height: 5px;
        }

        .pi-item-card__drag {
            color: #9ca3af;
            cursor: grab;
            flex-shrink: 0;
        }

        .pi-item-card__chevron {
            width: 24px;
            height: 24px;
            border: none;
            background: none;
            color: #6b7280;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 12px;
            transition: transform .2s, color .2s;
        }

        .pi-item-card__chevron:hover {
            color: #111;
        }

        .pi-item-card__chevron.expanded {
            transform: rotate(90deg);
        }

        .pi-item-card__icon {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border-radius: 6px;
            color: #3b82f6;
            font-size: 14px;
            flex-shrink: 0;
        }

        .pi-item-card__content {
            flex: 1;
            min-width: 0;
        }

        .pi-item-card__header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }

        .pi-item-card__content h3 {
            font-size: 13px;
            font-weight: 600;
            color: #111;
            margin: 0;
        }

        .pi-item-card__url {
            font-size: 12px;
            color: #6b7280;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pi-item-card--child {
            background: #ffffff;
            border-color: #f3f4f6;
        }

        .pi-item-card--child .pi-item-card__icon {
            background: #f9fafb;
        }

        .pi-badge-tipo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            height: 24px;
            padding: 0 8px;
            border-radius: 12px;
            border: 1px solid #d1d5db;
            background: white;
            color: #6b7280;
            font-size: 11px;
            font-weight: 600;
        }

        .pi-item-card__visibility {
            display: none;
        }

        .pi-item-card__actions {
            display: flex;
            gap: 6px;
            flex-shrink: 0;
            position: relative;
        }

        .pi-actions-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: rgba(60, 60, 67, 0.3);
            border-radius: 50%;
            color: white;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all .15s;
        }

        .pi-actions-btn:hover {
            background: #565659;
        }

        .pi-actions-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            min-width: 140px;
            display: none;
            flex-direction: column;
            gap: 0;
            z-index: 1001;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-top: 6px;
        }

        .pi-actions-dropdown.active {
            display: flex;
        }

        .pi-action-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            background: none;
            border: none;
            color: #374151;
            font-size: 13px;
            cursor: pointer;
            text-align: left;
            transition: background .15s;
        }

        .pi-action-item:first-child {
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }

        .pi-action-item:last-child {
            border-bottom-left-radius: 8px;
            border-bottom-right-radius: 8px;
        }

        .pi-action-item:hover {
            background: #f9fafb;
        }

        .pi-action-item--danger {
            color: #ff383c;
        }

        .pi-action-item--danger:hover {
            background: rgba(255, 56, 60, 0.1);
        }

        .pi-action-item i {
            font-size: 14px;
        }

        /* ── Mini Toggle ─────────────────────────────── */
        .pi-mini-toggle {
            position: relative;
            display: inline-block;
            width: 36px;
            height: 20px;
            cursor: pointer;
        }

        .pi-mini-toggle input {
            display: none;
        }

        .pi-mini-toggle__slider {
            position: absolute;
            inset: 0;
            background: #d1d5db;
            border-radius: 10px;
            transition: background .3s;
        }

        .pi-mini-toggle input:checked+.pi-mini-toggle__slider {
            background: #10b981;
        }

        .pi-mini-toggle__slider::before {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: white;
            top: 2px;
            left: 2px;
            transition: left .3s;
        }

        .pi-mini-toggle input:checked+.pi-mini-toggle__slider::before {
            left: 18px;
        }

        /* ── Preview Section ─────────────────────────── */
        .pi-preview-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .pi-preview-section__header h2 {
            font-size: 20px;
            font-weight: 600;
            color: #1F2937;
            margin: 0 0 4px;
        }

        .pi-preview-section__header p {
            font-size: 13px;
            color: #6B7280;
            margin: 0;
        }

        .pi-preview-box {
            margin-top: 16px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            background: white;
        }

        .pi-preview-header {
            padding: 12px 16px;
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }

        .pi-preview-logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #dc2626;
        }

        .pi-preview-logo i {
            font-size: 20px;
        }

        .pi-preview-menu {
            display: flex;
            flex-direction: column;
        }

        .pi-preview-menu__item-wrapper {
            display: flex;
            flex-direction: column;
        }

        .pi-preview-menu__item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            color: #374151;
            font-size: 13px;
            transition: background .15s;
            position: relative;
        }

        .pi-preview-menu__item:hover {
            background: #f9fafb;
        }

        .pi-preview-menu__item i:not(.pi-preview-menu__chevron) {
            font-size: 14px;
            color: #6b7280;
        }

        .pi-preview-menu__chevron {
            margin-left: auto;
            font-size: 12px;
            color: #d1d5db;
            transition: transform .2s;
        }

        .pi-preview-menu__chevron.expanded {
            transform: rotate(90deg);
        }

        .pi-preview-menu__children {
            display: flex;
            flex-direction: column;
            border-left: 2px solid #e5e7eb;
            margin-left: 8px;
        }

        /* ── Info Section ────────────────────────────── */
        .pi-info-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 16px;
        }

        .pi-info-section h3 {
            font-size: 20px;
            font-weight: 600;
            color: #1F2937;
            margin: 0 0 12px;
        }

        .pi-info-box {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .pi-info-box p {
            font-size: 14px;
            color: #6B7280;
            margin: 0;
        }

        .pi-info-box strong {
            color: #111;
        }

        .pi-info-hint {
            padding: 10px;
            background: #fef3c7;
            border-left: 3px solid #f59e0b;
            color: #92400e !important;
            border-radius: 4px;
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
            max-height: 90vh;
            display: flex;
            flex-direction: column;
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
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            overflow-y: auto;
            flex: 1;
        }

        .pi-modal__footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            padding: 16px 14px;

        }

        .pi-modal__footer .pi-btn-secondary {
            background: white;
            border: 1px solid #d1d5db;
            color: #374151;
        }

        .pi-modal__footer .pi-btn-secondary:hover {
            background: #f3f4f6;
        }

        .pi-modal__footer .pi-btn-primary {
            background: #0088ff;
            border-radius: 6px;
            padding: 9px 18px;
            height: auto;
        }

        .pi-modal__footer .pi-btn-primary:hover {
            background: #0067c2;
        }

        /* ── Form ────────────────────────────────────── */
        .pi-form-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .pi-form-group label {
            font-size: 14px;
            font-weight: 600;
            color: #1f2937;
        }

        .pi-input,
        .pi-select {
            padding: 10px 12px;
            border: 2px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            color: #111;
            background: white;
            outline: none;
            transition: all .2s;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
        }

        .pi-input:focus,
        .pi-select:focus {
            border-color: #c90000;
            box-shadow: 0 0 0 3px rgba(201, 0, 0, 0.12);
        }

        .pi-select option {
            background: #ffffff;
            color: #111111;
        }

        .pi-form-group__help {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }

        /* ── Toggle Field ────────────────────────────── */
        .pi-toggle-field {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            gap: 16px;
        }

        .pi-toggle-field__info {
            flex: 1;
        }

        .pi-toggle-field__title {
            font-size: 14px;
            font-weight: 600;
            color: #111;
            margin: 0;
        }

        .pi-toggle-field__description {
            font-size: 13px;
            color: #6b7280;
            margin: 4px 0 0;
        }

        /* ── Switch Toggle ──────────────────────────── */
        .pi-switch {
            position: relative;
            display: inline-block;
            width: 54px;
            height: 30px;
            cursor: pointer;
            flex-shrink: 0;
        }

        .pi-switch input {
            display: none;
        }

        .pi-switch__slider {
            position: absolute;
            inset: 0;
            background: #d1d5db;
            border-radius: 15px;
            transition: background .3s;
            border: 1px solid #d1d5db;
        }

        .pi-switch input:checked+.pi-switch__slider {
            background: #c90000;
            border-color: #c90000;
        }

        .pi-switch__slider::before {
            content: '';
            position: absolute;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: white;
            top: 1px;
            left: 2px;
            transition: left .3s;
        }

        .pi-switch input:checked+.pi-switch__slider::before {
            left: 25px;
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
        // Toggle actions dropdown
        function toggleActions(button) {
            // Cerrar todos los otros dropdowns
            document.querySelectorAll('.pi-actions-dropdown.active').forEach(dropdown => {
                if (dropdown !== button.nextElementSibling) {
                    dropdown.classList.remove('active');
                }
            });

            // Toggle el actual
            const dropdown = button.nextElementSibling;
            dropdown.classList.toggle('active');
        }

        // Cerrar dropdown cuando se hace click fuera
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.pi-item-card__actions')) {
                document.querySelectorAll('.pi-actions-dropdown.active').forEach(dropdown => {
                    dropdown.classList.remove('active');
                });
            }
        });

        // Toggle item expand/collapse - Sincroniza con preview
        function toggleItemExpand(button, itemId) {
            const childrenContainer = document.getElementById(`children-${itemId}`);
            const previewWrapper = document.querySelector(`.pi-preview-menu__item-wrapper[data-id="${itemId}"]`);

            if (childrenContainer) {
                const isHidden = childrenContainer.style.display === 'none';
                childrenContainer.style.display = isHidden ? 'flex' : 'none';
                button.classList.toggle('expanded');

                // Sincronizar con preview
                if (previewWrapper) {
                    const previewChevron = previewWrapper.querySelector('.pi-preview-menu__chevron');
                    const previewChildren = previewWrapper.querySelector('.pi-preview-menu__children');

                    if (previewChevron) {
                        previewChevron.classList.toggle('expanded');
                    }
                    if (previewChildren) {
                        previewChildren.style.display = isHidden ? 'flex' : 'none';
                    }
                }
            }
        }

        // Llamado desde el checkbox (onchange) — el estado YA cambió, lo leemos directo
        function toggleVisibilityFromCheckbox(checkbox, id) {
            const isVisible = checkbox.checked;
            applyVisibility(id, isVisible, checkbox);
        }

        // Llamado desde el dropdown — invertimos el estado actual del item
        function toggleVisibility(id) {
            const itemCard = document.querySelector(`.pi-item-card[data-id="${id}"]`);
            if (!itemCard) return;

            // Leer el estado actual desde el atributo data-visible (fuente de verdad en el DOM)
            // Siempre usar data-visible; si no existe, inferirlo desde la clase is-disabled
            const rawVisible = itemCard.dataset.visible;
            const currentVisible = (rawVisible !== undefined && rawVisible !== '') ?
                rawVisible === '1' :
                !itemCard.classList.contains('is-disabled');

            // Invertir el estado
            const newVisible = !currentVisible;
            _setVisibleRecursive(id, newVisible, itemCard);
            syncAllVisibilities();
        }

        // Paso 1: actualiza data-visible en el card y en todos sus descendientes.
        // NO toca clases CSS ni la vista previa — eso lo hace syncAllVisibilities().
        // Así, cuando syncAllVisibilities se ejecuta, el árbol de data-visible es 100% consistente.
        function _setVisibleRecursive(id, isVisible, target) {
            const itemCard = target.classList?.contains('pi-item-card') ?
                target :
                target.closest?.('.pi-item-card');

            if (itemCard) {
                itemCard.dataset.visible = isVisible ? '1' : '0';

                // Actualizar también el texto del botón de visibilidad del card
                const visBtn = itemCard.querySelector('.js-visibility-btn');
                if (visBtn) {
                    const iconClass = isVisible ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
                    const label = isVisible ? 'Ocultar' : 'Mostrar';
                    visBtn.innerHTML = `<i class="${iconClass}"></i> ${label}`;
                }
            }

            // Propagar el mismo estado a todos los hijos directos (y sus descendientes)
            const childrenContainer = document.getElementById(`children-${id}`);
            if (childrenContainer) {
                Array.from(childrenContainer.children).forEach(group => {
                    const childCard = group.querySelector('.pi-item-card');
                    if (childCard) {
                        _setVisibleRecursive(childCard.dataset.id, isVisible, childCard);
                    }
                });
            }
        }

        // Función legacy — mantiene compatibilidad con toggleVisibilityFromCheckbox y editItem
        function applyVisibility(id, isVisible, target) {
            _setVisibleRecursive(id, isVisible, target);
            syncAllVisibilities();
        }

        // Paso 2: recorre el árbol completo con los data-visible ya estabilizados
        // y aplica clases CSS, muestra/oculta botones y sincroniza la vista previa.
        function syncAllVisibilities() {
            const itemsList = document.querySelector('.pi-items-list');
            if (!itemsList) return;

            const traverse = (container, parentHidden) => {
                Array.from(container.children).forEach(group => {
                    const card = group.querySelector('.pi-item-card');
                    if (card) {
                        const id = card.dataset.id;
                        const childrenContainer = group.querySelector('.pi-item-children');
                        const isVisible = card.dataset.visible === '1';

                        if (parentHidden) {
                            // Regla de negocio: padre oculto → hijo forzado a oculto visualmente
                            card.classList.add('is-disabled');
                            // Ocultar botón individual (no debe configurarse mientras el padre esté oculto)
                            const visBtn = card.querySelector('.js-visibility-btn');
                            if (visBtn) visBtn.style.display = 'none';
                            // Ocultar en vista previa
                            const previewEl = document.querySelector(`.pi-preview-menu__item-wrapper[data-id="${id}"]`);
                            if (previewEl) previewEl.style.display = 'none';
                            // Propagar ocultación a descendientes
                            if (childrenContainer) traverse(childrenContainer, true);
                        } else {
                            // Padre visible → respetar el estado propio del card
                            card.classList.toggle('is-disabled', !isVisible);
                            // Habilitar botón individual
                            const visBtn = card.querySelector('.js-visibility-btn');
                            if (visBtn) visBtn.style.display = '';
                            // Sincronizar vista previa
                            const previewEl = document.querySelector(`.pi-preview-menu__item-wrapper[data-id="${id}"]`);
                            if (previewEl) previewEl.style.display = isVisible ? '' : 'none';
                            // Propagar a descendientes: si este card está oculto, sus hijos también
                            if (childrenContainer) traverse(childrenContainer, !isVisible);
                        }
                    }
                });
            };

            traverse(itemsList, false);
            updateActiveItemsCount();
        }

        // Contador: lee items no deshabilitados
        function updateActiveItemsCount() {
            const totalActive = document.querySelectorAll('.pi-item-card:not(.is-disabled)').length;
            const para = document.querySelector('.pi-info-box #active-count');
            if (para) para.innerHTML = `<strong>Ítems activos:</strong> ${totalActive}`;
        }

        // Sincronizar el orden de la vista previa con el DOM del admin
        function syncPreviewOrder() {
            const previewMenu = document.querySelector('.pi-preview-menu');
            const traverseItems = (container, level) => {
                const groups = container.children;
                return Array.from(groups).map(group => {
                    const card = group.querySelector('.pi-item-card');
                    if (card) {
                        const id = card.dataset.id;
                        const childrenContainer = group.querySelector('.pi-item-children');
                        const previewItem = document.querySelector(`.pi-preview-menu__item-wrapper[data-id="${id}"]`);

                        if (previewItem) {
                            const innerDiv = previewItem.querySelector('.pi-preview-menu__item');
                            if (innerDiv) {
                                innerDiv.style.paddingLeft = level > 0 ? `${16 + (level * 12)}px` : '';
                            }

                            const previewChildren = previewItem.querySelector('.pi-preview-menu__children');
                            if (childrenContainer && previewChildren) {
                                const newChildrenOrder = traverseItems(childrenContainer, level + 1);
                                newChildrenOrder.forEach(child => previewChildren.appendChild(child));
                            }
                        }
                        return previewItem;
                    }
                }).filter(Boolean);
            };

            const itemsList = document.querySelector('.pi-items-list');
            if (itemsList && previewMenu) {
                const newRootOrder = traverseItems(itemsList, 0);
                newRootOrder.forEach(item => previewMenu.appendChild(item));
            }
        }

        // Expandir secciones por defecto al cargar
        document.addEventListener('DOMContentLoaded', () => {
            // Identificar secciones que tienen hijos y expandirlas
            document.querySelectorAll('.pi-item-children').forEach(container => {
                if (container.children.length > 0) {
                    const id = container.id.replace('children-', '');
                    const card = document.querySelector(`.pi-item-card[data-id="${id}"]`);
                    if (card) {
                        const chevron = card.querySelector('.pi-item-card__chevron');
                        if (chevron) {
                            container.style.display = 'flex';
                            chevron.classList.add('expanded');

                            // Sync preview
                            const previewWrapper = document.querySelector(`.pi-preview-menu__item-wrapper[data-id="${id}"]`);
                            if (previewWrapper) {
                                const previewChevron = previewWrapper.querySelector('.pi-preview-menu__chevron');
                                const previewChildren = previewWrapper.querySelector('.pi-preview-menu__children');
                                if (previewChevron) previewChevron.classList.add('expanded');
                                if (previewChildren) previewChildren.style.display = 'flex';
                            }
                        }
                    }
                }
            });

            // Inicializar data-visible en todos los cards según su estado actual (de BD vía PHP)
            document.querySelectorAll('.pi-item-card').forEach(card => {
                card.dataset.visible = card.classList.contains('is-disabled') ? '0' : '1';
            });

            // Sincronizar visibilidades y estados de botones
            syncAllVisibilities();
        });

        // Modal
        function openItemModal() {
            document.getElementById('itemModal').style.display = 'flex';
            document.getElementById('itemModalTitle').textContent = 'Agregar ítem al menú';
            document.getElementById('itemModalSubtitle').textContent = 'Crea un nuevo elemento en la navegación principal';

            // Reset form with defaults
            document.getElementById('men_id').value = '';
            document.getElementById('item_tipo').value = 'pagina_interna';
            document.getElementById('item_padre').value = '';
            document.getElementById('item_nombre').value = '';
            document.getElementById('item_link_nombre').value = '';
            document.getElementById('item_pagina').value = '';
            document.getElementById('item_url').value = '';
            document.getElementById('item_icono').value = 'fa-solid fa-file';
            document.getElementById('item_visible').checked = true;

            updatePageSelector();
        }

        function closeItemModal() {
            document.getElementById('itemModal').style.display = 'none';
        }

        function saveItem() {
            const men_id = document.getElementById('men_id').value;
            const itemType = document.getElementById('item_tipo').value;
            let itemName = '';
            let pageId = null;
            let externalUrl = '';

            if (itemType === 'pagina_interna') {
                pageId = document.getElementById('item_pagina').value;
                if (!pageId) {
                    alert('Por favor selecciona una página');
                    return;
                }
                itemName = document.querySelector(`#item_pagina option[value="${pageId}"]`).textContent;
            } else if (itemType === 'seccion') {
                itemName = document.getElementById('item_nombre').value.trim();
                if (!itemName) {
                    alert('Por favor ingresa el nombre de la sección');
                    return;
                }
            } else if (itemType === 'enlace_externo') {
                itemName = document.getElementById('item_link_nombre').value.trim();
                externalUrl = document.getElementById('item_url').value.trim();
                if (!itemName || !externalUrl) {
                    alert('Por favor completa el nombre y la URL');
                    return;
                }
            }

            const data = {
                men_id: men_id,
                men_nombre: itemName,
                men_tipo: itemType,
                men_id_padre: document.getElementById('item_padre').value,
                men_pag_id: pageId,
                men_url_externa: externalUrl,
                men_icono: document.getElementById('item_icono').value,
                men_estado: document.getElementById('item_visible').checked ? 1 : 0
            };

            fetch('guardar_menu.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                })
                .then(r => r.json())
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
                    alert('Ocurrió un error al guardar');
                });
        }

        function openSaveModal() {
            const items = [];

            // Obtener jerarquía recursivamente de la UI
            const traverse = (container, parentId) => {
                const groups = container.children;
                Array.from(groups).forEach((group, index) => {
                    const card = group.querySelector('.pi-item-card');
                    if (card) {
                        items.push({
                            id: card.dataset.id,
                            parent_id: parentId,
                            orden: index,
                            visible: card.classList.contains('is-disabled') ? 0 : 1
                        });
                        const childrenContainer = group.querySelector('.pi-item-children');
                        if (childrenContainer) {
                            traverse(childrenContainer, card.dataset.id);
                        }
                    }
                });
            };

            const itemsList = document.querySelector('.pi-items-list');
            traverse(itemsList, null);

            fetch('actualizar_orden_menu.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        items
                    })
                })
                .then(r => r.json())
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
                    alert('Ocurrió un error al actualizar el orden');
                });
        }

        // ... rest of methods ...
        function updatePageSelector() {
            const tipo = document.getElementById('item_tipo').value;

            // Ocultar todos primero
            document.getElementById('pageSelector').style.display = 'none';
            document.getElementById('sectionNameField').style.display = 'none';
            document.getElementById('linkNameField').style.display = 'none';
            document.getElementById('urlField').style.display = 'none';

            // Mostrar según tipo
            if (tipo === 'pagina_interna') {
                document.getElementById('pageSelector').style.display = 'flex';
            } else if (tipo === 'seccion') {
                document.getElementById('sectionNameField').style.display = 'flex';
            } else if (tipo === 'enlace_externo') {
                document.getElementById('linkNameField').style.display = 'flex';
                document.getElementById('urlField').style.display = 'flex';
            }
        }

        // Eliminar ítem — valida que esté oculto antes de proceder
        function deleteItem(id) {
            const itemCard = document.querySelector(`.pi-item-card[data-id="${id}"]`);

            // Validar en el DOM: si el card no tiene is-disabled, está visible → bloquear
            const isVisible = itemCard ?
                (itemCard.dataset.visible === '1' && !itemCard.classList.contains('is-disabled')) :
                true; // si no encuentra el card, bloquear por seguridad

            if (isVisible) {
                alert('No se puede eliminar el ítem porque está visible en el menú.\nOcúltelo primero e intente nuevamente.');
                return;
            }

            if (!confirm('¿Está seguro de que desea eliminar este ítem? Esta acción no se puede deshacer.')) {
                return;
            }

            fetch(`eliminar_menu_item.php?id=${id}`)
                .then(r => r.json())
                .then(result => {
                    if (result.success) {
                        // Quitar el grupo del DOM sin recargar
                        const group = itemCard ?
                            itemCard.closest('.pi-item-group') :
                            document.querySelector(`.pi-item-group[data-group-id="${id}"]`);
                        if (group) group.remove();

                        // Quitar del preview también
                        const previewEl = document.querySelector(`.pi-preview-menu__item-wrapper[data-id="${id}"]`);
                        if (previewEl) previewEl.remove();

                        syncAllVisibilities();
                        alert(result.message);
                    } else {
                        alert(result.message);
                    }
                })
                .catch(() => alert('Ocurrió un error al intentar eliminar el ítem.'));
        }

        // Editar item — carga datos de BD pero prioriza el estado visual actual del DOM
        function editItem(id) {
            fetch(`get_menu_item.php?id=${id}`)
                .then(r => r.json())
                .then(data => {
                    if (data.men_id) {
                        openItemModal();
                        document.getElementById('itemModalTitle').textContent = 'Editar ítem';
                        document.getElementById('itemModalSubtitle').textContent = 'Modifica el elemento del menú';

                        document.getElementById('men_id').value = data.men_id;
                        document.getElementById('item_tipo').value = data.men_tipo;
                        document.getElementById('item_padre').value = data.men_id_padre || '';

                        updatePageSelector();

                        if (data.men_tipo === 'pagina_interna') {
                            document.getElementById('item_pagina').value = data.men_pag_id;
                        } else if (data.men_tipo === 'seccion') {
                            document.getElementById('item_nombre').value = data.men_nombre;
                        } else if (data.men_tipo === 'enlace_externo') {
                            document.getElementById('item_link_nombre').value = data.men_nombre;
                            document.getElementById('item_url').value = data.men_url_externa;
                        }

                        document.getElementById('item_icono').value = data.men_icono;

                        // Priorizar el estado visual actual del DOM sobre el valor de la BD.
                        // Si el usuario ya ocultó el ítem sin guardar, la tarjeta tendrá la
                        // clase 'is-disabled' y debemos reflejarlo en el toggle del modal.
                        const itemCard = document.querySelector(`.pi-item-card[data-id="${id}"]`);
                        const visibleEnDOM = itemCard ?
                            !itemCard.classList.contains('is-disabled') :
                            parseInt(data.men_estado) === 1;

                        document.getElementById('item_visible').checked = visibleEnDOM;
                    }
                });
        }


        // Drag and drop — mejorado para múltiples niveles
        let draggedElement = null;

        document.addEventListener('dragstart', (e) => {
            draggedElement = e.target.closest('.pi-item-group');
            if (draggedElement) {
                setTimeout(() => draggedElement.style.opacity = '0.4', 0);
            }
        });

        document.addEventListener('dragend', () => {
            if (draggedElement) {
                draggedElement.style.opacity = '';
                draggedElement = null;
            }
            syncPreviewOrder();
            syncAllVisibilities();
        });

        document.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (!draggedElement) return;

            // 1. Detectar si estamos sobre un contenedor de hijos (soltar dentro de sección)
            const childrenContainer = e.target.closest('.pi-item-children');
            if (childrenContainer && !childrenContainer.contains(draggedElement)) {
                // Solo permitir si el padre es una sección
                const parentCard = childrenContainer.parentElement.querySelector('.pi-item-card');
                if (parentCard && parentCard.dataset.tipo === 'seccion') {
                    childrenContainer.appendChild(draggedElement);
                    childrenContainer.style.display = 'flex';
                    const chevron = parentCard.querySelector('.pi-item-card__chevron');
                    if (chevron) chevron.classList.add('expanded');
                    return;
                }
            }

            // 2. Detectar si estamos sobre un grupo (reordenar hermanos)
            const targetGroup = e.target.closest('.pi-item-group');
            if (targetGroup && targetGroup !== draggedElement && !draggedElement.contains(targetGroup)) {
                const rect = targetGroup.getBoundingClientRect();
                const mid = rect.top + rect.height / 2;

                if (e.clientY < mid) {
                    targetGroup.parentNode.insertBefore(draggedElement, targetGroup);
                } else {
                    targetGroup.parentNode.insertBefore(draggedElement, targetGroup.nextSibling);
                }
            }

            // 3. Permitir soltar en la lista raíz si está vacía o al final
            const itemsList = e.target.closest('.pi-items-list');
            if (itemsList && itemsList === e.target) {
                itemsList.appendChild(draggedElement);
            }
        });
    </script>

    <script src="<?php echo BASE_PATH; ?>/assets/js/shared/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('btnNuevoItem');

            if (!btn) return;

            btn.style.setProperty('height', '40px', 'important');
            btn.style.setProperty('min-height', '40px', 'important');
            btn.style.setProperty('max-height', '40px', 'important');
            btn.style.setProperty('padding-top', '0', 'important');
            btn.style.setProperty('padding-bottom', '0', 'important');
            btn.style.setProperty('font-size', '14px', 'important');
            btn.style.setProperty('display', 'inline-flex', 'important');
            btn.style.setProperty('align-items', 'center', 'important');
            btn.style.setProperty('justify-content', 'center', 'important');
        });
    </script>
</body>

</html>