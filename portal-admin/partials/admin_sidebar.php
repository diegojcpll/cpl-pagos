<?php
include __DIR__ . '/admin_menu.php';
require_once __DIR__ . '/../../api/auth.php';

$currentSection = $currentSection ?? null;
$currentSubsection = $currentSubsection ?? null;

/*
|--------------------------------------------------------------------------
| Áreas del panel (tarjetas de inicio.php)
|--------------------------------------------------------------------------
|
| Cada página del panel declara $currentSection para saber qué CSS cargar
| (ver admin_head.php). Ese mismo valor se usa aquí para saber a qué
| "área" (tarjeta de inicio.php) pertenece, y así mostrar solo el
| sidebar de esa área en vez de todo el menú del panel.
*/

$adminAreaPorSeccion = [
    'dashboard' => 'portal_web',
    'contenido' => 'portal_web',
    'gestion_operativa' => 'portal_web',
    'configuracion' => 'portal_web',
    'sistema' => 'portal_web',
    'estructura' => 'portal_web',
    'ambientes' => 'portal_web',
    'colegiatura' => 'colegiatura',
    'gestion_colegiado' => 'colegiatura',
    'eventos' => 'eventos',
    'pagos' => 'pagos',
];

$currentArea = $adminAreaPorSeccion[$currentSection] ?? 'portal_web';

function adminMenuItemVisible(array $item): bool
{
    if (!empty($item['permission'])) {
        return hasPermission($item['permission']['mod'], $item['permission']['perm']);
    }

    if (!empty($item['children'])) {
        foreach ($item['children'] as $child) {
            if (adminMenuItemVisible($child)) {
                return true;
            }
        }
        return false;
    }
    return true;
}

$visibleAdminMenu = [];
foreach ($adminMenu as $item) {
    if (($item['area'] ?? 'portal_web') !== $currentArea) {
        continue;
    }

    if (!adminMenuItemVisible($item)) {
        continue;
    }

    if (!empty($item['children'])) {
        $item['children'] = array_values(array_filter($item['children'], 'adminMenuItemVisible'));
    }

    $visibleAdminMenu[] = $item;
}
?>

<aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-sidebar__header">
        <div class="admin-sidebar__brand">
            <div class="admin-sidebar__brand-icon">
                <i class="fa-solid fa-building"></i>
            </div>

            <span class="admin-sidebar__brand-text">CPL Admin</span>

            <button
                type="button"
                class="admin-sidebar__collapse-btn"
                id="sidebarToggle"
                aria-label="Contraer o expandir menú"
                title="Contraer o expandir menú"
            >
                <i class="fa-solid fa-bars-staggered"></i>
            </button>
        </div>
    </div>

    <div class="admin-sidebar__body">
        <nav class="admin-sidebar__nav">
            <?php foreach ($visibleAdminMenu as $item): ?>
                <?php
                $hasChildren = isset($item['children']);
                $isParentActive = $currentSection === $item['key'];
                $hasActiveChild = false;

                if ($hasChildren) {
                    foreach ($item['children'] as $child) {
                        if ($currentSubsection === $child['key']) {
                            $hasActiveChild = true;
                            break;
                        }
                    }
                }

                $groupClass = ($isParentActive || $hasActiveChild) ? 'is-open has-active' : '';
                ?>

                <div class="admin-sidebar__group <?php echo $groupClass; ?>">
                    <?php if ($hasChildren): ?>
                        <button
                            type="button"
                            class="admin-sidebar__link admin-sidebar__link--toggle <?php echo ($isParentActive || $hasActiveChild) ? 'is-active' : ''; ?>"
                            data-toggle-menu
                            aria-expanded="<?php echo ($isParentActive || $hasActiveChild) ? 'true' : 'false'; ?>"
                        >
                            <span class="admin-sidebar__link-main">
                                <i class="<?php echo htmlspecialchars($item['icon']); ?>"></i>
                                <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($item['label']); ?></span>
                            </span>
                            <i class="fa-solid fa-angle-down admin-sidebar__chevron"></i>
                        </button>

                        <div class="admin-sidebar__submenu">
                            <?php foreach ($item['children'] as $child): ?>
                                <a
                                    href="<?php echo htmlspecialchars($child['url']); ?>"
                                    class="admin-sidebar__sublink <?php echo $currentSubsection === $child['key'] ? 'is-active' : ''; ?>"
                                >
                                    <i class="<?php echo htmlspecialchars($child['icon']); ?>"></i>
                                    <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($child['label']); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <a
                            href="<?php echo htmlspecialchars($item['url']); ?>"
                            class="admin-sidebar__link <?php echo $isParentActive ? 'is-active' : ''; ?>"
                        >
                            <span class="admin-sidebar__link-main">
                                <i class="<?php echo htmlspecialchars($item['icon']); ?>"></i>
                                <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($item['label']); ?></span>
                            </span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </nav>
    </div>
</aside>
