<?php
include __DIR__ . '/admin_menu.php';
require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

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
    // "Portal web" ya no es el módulo de nivel superior -- ahora vive
    // DENTRO de "Administración" (ver admin_menu.php). Estas mismas
    // secciones ahora resuelven al área 'administracion'.
    'dashboard' => 'administracion',
    'contenido' => 'administracion',
    'gestion_operativa' => 'administracion',
    'configuracion' => 'administracion',
    'sistema' => 'administracion',
    'estructura' => 'administracion',
    'ambientes' => 'administracion',
    'colegiatura' => 'colegiatura',
    'colegiado' => 'colegiatura',
    // Dashboard del área: ítem plano de nivel superior, ya no anidado
    // dentro del acordeón "colegiado" (ver admin_menu.php).
    'colegiatura_dashboard' => 'colegiatura',
    'eventos' => 'eventos',
    // Dashboard del área: ítem plano de nivel superior, ya no anidado
    // dentro del acordeón "eventos" (ver admin_menu.php).
    'eventos_dashboard' => 'eventos',
    'Pagos' => 'Pagos',
    // Dashboard del área: ítem plano de nivel superior, ya no anidado
    // dentro del acordeón "Pagos" (ver admin_menu.php).
    'pagos_dashboard' => 'Pagos',
];

$currentArea = $adminAreaPorSeccion[$currentSection] ?? 'administracion';

/*
|--------------------------------------------------------------------------
| Navegación AJAX (ver assets/js/shared/admin-ajax-nav.js)
|--------------------------------------------------------------------------
| Generalizado tras auditar las ~65 páginas del sidebar: se revisó cada
| vista por 3 motivos de ruptura (modal fuera de .admin-content, <select
| data-cs-select> sin re-inicializar, JS propio sin re-ejecutar en la
| segunda visita) y se corrigieron de forma genérica en View::render()/
| admin-ajax-nav.js/custom-select.js -- no hizo falta tocar cada vista.
|
| Las páginas cuyo JS exponía funciones globales llamadas por
| onclick="..." inline en el HTML (ver SCRIPTS_GLOBALES_LEGACY en
| admin-ajax-nav.js) ya se migraron todas a addEventListener: agenda,
| ambientes, etiquetas, accesos_rapidos, gestion_cargos,
| gestion_usuarios, identidad_visual, pagina_inicio.
*/
if (!function_exists('esAjaxNavPiloto')) {
    function esAjaxNavPiloto(string $key): string
    {
        // No se pasa por variable (global/parámetro): las vistas se
        // renderizan dentro de una closure aislada (ver View::render()),
        // así que una variable asignada aquí arriba no llega a
        // $GLOBALS -- se hardcodea la whitelist dentro de la función.
        static $piloto = [
            'agenda', 'ambientes', 'etiquetas', 'accesos_rapidos', 'gestion_cargos', 'gestion_usuarios', 'identidad_visual', 'pagina_inicio', 'bolsa_laboral', 'comisiones', 'documentos', 'multimedia', 'publicaciones', 'mesa_partes',
            'gestion_tickets', 'tramites', 'gestion_permisos', 'datos_generales_colegio',
            'tipo_tramites', 'aseguradora', 'centro_laboral', 'estado_civil',
            'grados_academicos', 'vinculo_familiar', 'situaciones_laborales', 'ubigeo',
            'datos_generales', 'centros_estudio', 'familiar', 'formaciones_profesionales',
            'informacion_laboral', 'expediente', 'categorias', 'config_constancias',
            'estados_habilitacion', 'nacionalidades', 'requisitos', 'incorporar_colegiados',
            'trazabilidad_expedientes', 'traslados_adscripcion', 'establecer_requisitos', 'ver_requisitos',
            'generar_constancias', 'tipo_evento', 'curso_evento', 'inscripcion',
            'asistencias_evento', 'asistencias_asamblea', 'convocatoria_asamblea', 'asistencias_ceremonia', 'convocatoria_ceremonia', 'concepto_cobro', 'parametros_economicos', 'informe_economico', 'cuotas_extraordinarias', 'persona',
            'forma_pago', 'tipo_comprobante_pago', 'tipo_documento_identidad', 'regiones',
            'colegiado_pago', 'gestionar_pagos_eventos', 'dashboard', 'colegiatura_dashboard',
            'eventos_dashboard', 'pagos_dashboard', 'sanciones', 'miembros_vitalicios', 'exoneraciones_cuotas', 'renuncias_orden',
            'reportes_colegiado', 'reportes_colegiatura',
            'reportes_graficos_1', 'reportes_graficos_2', 'reportes_graficos_3', 'reportes_graficos_4', 'reportes_graficos_5', 'reportes_graficos_6', 'reportes_graficos_7', 'reportes_graficos_8', 'reportes_graficos_9',
        ];

        return in_array($key, $piloto, true) ? '1' : '0';
    }
}

function adminMenuItemVisible(array $item): bool
{
    // Módulo de permisos que existe en Asignar permisos pero no tiene entrada propia en el menú lateral.
    if (($item['sidebar'] ?? true) === false) {
        return false;
    }

    // Entrada que se muestra con cualquiera de varios permisos (ej. Página de inicio).
    if (!empty($item['permission_any'])) {
        return hasAnyPermission($item['permission_any']);
    }

    if (!empty($item['permission'])) {
        return hasPermission($item['permission']['mod'], $item['permission']['perm']);
    }

    // Ítem "Próximamente" (sin url todavía, ver admin_menu.php): se
    // muestra siempre, deshabilitado — no depende de permisos porque no
    // hay página real que proteger.
    if (!empty($item['disabled'])) {
        return true;
    }

    // Submenú de 3 niveles (colegiado/Colegiatura, ver admin_menu.php):
    // visible si algún ítem de algún grupo es visible.
    if (!empty($item['groups'])) {
        foreach ($item['groups'] as $group) {
            foreach ($group['items'] as $groupItem) {
                if (adminMenuItemVisible($groupItem)) {
                    return true;
                }
            }
        }
        return false;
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
    if (($item['area'] ?? 'administracion') !== $currentArea) {
        continue;
    }

    if (!adminMenuItemVisible($item)) {
        continue;
    }

    if (!empty($item['groups'])) {
        foreach ($item['groups'] as $groupIndex => $group) {
            $item['groups'][$groupIndex]['items'] = array_values(array_filter($group['items'], 'adminMenuItemVisible'));
        }
        // Un grupo sin ítems visibles (todos ocultos por permiso) no se
        // muestra ni con su subtítulo.
        $item['groups'] = array_values(array_filter(
            $item['groups'],
            static fn(array $group): bool => $group['items'] !== []
        ));
    } elseif (!empty($item['children'])) {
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
                $hasGroups = isset($item['groups']);
                $hasChildren = isset($item['children']);
                $isParentActive = $currentSection === $item['key'];
                $hasActiveChild = false;

                if ($hasGroups) {
                    // Recorre los 3 niveles (colegiado/Colegiatura, ver
                    // admin_menu.php) solo para saber si hay que abrir el
                    // grupo — los "Próximamente" (disabled) nunca están
                    // activos, no tienen url que comparar.
                    foreach ($item['groups'] as $group) {
                        foreach ($group['items'] as $groupItem) {
                            if (empty($groupItem['disabled']) && $currentSubsection === $groupItem['key']) {
                                $hasActiveChild = true;
                                break 2;
                            }
                        }
                    }
                } elseif ($hasChildren) {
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
                    <?php if ($hasGroups || $hasChildren): ?>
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
                            <?php if ($hasGroups): ?>
                                <?php foreach ($item['groups'] as $group): ?>
                                    <?php
                                    // Grupo con nombre ("Administrar", "Información del
                                    // colegiado", etc.): es un acordeón anidado más, con su
                                    // propio botón que se abre/cierra igual que el nivel de
                                    // arriba (colegiado/Colegiatura) — no solo un rótulo.
                                    $isSubgroupActive = false;
                                    if (!empty($group['label'])) {
                                        foreach ($group['items'] as $groupItem) {
                                            if (empty($groupItem['disabled']) && $currentSubsection === $groupItem['key']) {
                                                $isSubgroupActive = true;
                                                break;
                                            }
                                        }
                                    }
                                    ?>
                                    <?php if (!empty($group['label'])): ?>
                                        <div class="admin-sidebar__group admin-sidebar__group--sub <?php echo $isSubgroupActive ? 'is-open has-active' : ''; ?>">
                                            <button
                                                type="button"
                                                class="admin-sidebar__sublink admin-sidebar__sublink--toggle <?php echo $isSubgroupActive ? 'is-active' : ''; ?>"
                                                data-toggle-menu
                                                aria-expanded="<?php echo $isSubgroupActive ? 'true' : 'false'; ?>"
                                            >
                                                <span class="admin-sidebar__link-main">
                                                    <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($group['label']); ?></span>
                                                </span>
                                                <i class="fa-solid fa-angle-down admin-sidebar__chevron admin-sidebar__chevron--sub"></i>
                                            </button>
                                            <div class="admin-sidebar__submenu">
                                                <?php foreach ($group['items'] as $groupItem): ?>
                                                    <?php if (!empty($groupItem['disabled'])): ?>
                                                        <span class="admin-sidebar__sublink admin-sidebar__sublink--disabled" title="Próximamente">
                                                            <i class="<?php echo htmlspecialchars($groupItem['icon']); ?>"></i>
                                                            <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($groupItem['label']); ?></span>
                                                            <span class="admin-sidebar__soon-badge">Pronto</span>
                                                        </span>
                                                    <?php else: ?>
                                                        <a
                                                            href="<?php echo htmlspecialchars($groupItem['url']); ?>"
                                                            class="admin-sidebar__sublink <?php echo $currentSubsection === $groupItem['key'] ? 'is-active' : ''; ?>"
                                                            data-ajax-nav="<?php echo esAjaxNavPiloto($groupItem['key']); ?>"
                                                        >
                                                            <i class="<?php echo htmlspecialchars($groupItem['icon']); ?>"></i>
                                                            <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($groupItem['label']); ?></span>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($group['items'] as $groupItem): ?>
                                            <?php if (!empty($groupItem['disabled'])): ?>
                                                <span class="admin-sidebar__sublink admin-sidebar__sublink--disabled" title="Próximamente">
                                                    <i class="<?php echo htmlspecialchars($groupItem['icon']); ?>"></i>
                                                    <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($groupItem['label']); ?></span>
                                                    <span class="admin-sidebar__soon-badge">Pronto</span>
                                                </span>
                                            <?php else: ?>
                                                <a
                                                    href="<?php echo htmlspecialchars($groupItem['url']); ?>"
                                                    class="admin-sidebar__sublink <?php echo $currentSubsection === $groupItem['key'] ? 'is-active' : ''; ?>"
                                                    data-ajax-nav="<?php echo esAjaxNavPiloto($groupItem['key']); ?>"
                                                >
                                                    <i class="<?php echo htmlspecialchars($groupItem['icon']); ?>"></i>
                                                    <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($groupItem['label']); ?></span>
                                                </a>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($item['children'] as $child): ?>
                                    <a
                                        href="<?php echo htmlspecialchars($child['url']); ?>"
                                        class="admin-sidebar__sublink <?php echo $currentSubsection === $child['key'] ? 'is-active' : ''; ?>"
                                        data-ajax-nav="<?php echo esAjaxNavPiloto($child['key']); ?>"
                                    >
                                        <i class="<?php echo htmlspecialchars($child['icon']); ?>"></i>
                                        <span class="admin-sidebar__link-text"><?php echo htmlspecialchars($child['label']); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <a
                            href="<?php echo htmlspecialchars($item['url']); ?>"
                            class="admin-sidebar__link <?php echo $isParentActive ? 'is-active' : ''; ?>"
                            data-ajax-nav="<?php echo esAjaxNavPiloto($item['key']); ?>"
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

    <!-- Restaura el scroll del sidebar ANTES del primer pintado (no en
         DOMContentLoaded, que ya llega tarde y se ve como un salto visible):
         este script corre en cuanto .admin-sidebar__body existe en el DOM,
         mientras el navegador todavía está parseando el resto de la página.
         El guardado de la posición (on scroll/click/pagehide) sigue en
         assets/js/shared/admin-menu.js. -->
    <script>
        (function () {
            try {
                var body = document.getElementById('adminSidebar')
                    ?.querySelector('.admin-sidebar__body');
                var saved = sessionStorage.getItem('cpl-admin-sidebar-scroll-top');

                if (body && saved !== null) {
                    body.scrollTop = Number(saved);
                }
            } catch (e) {
                // sessionStorage puede fallar (modo privado, etc.) -- sin
                // restauración no es crítico, el sidebar simplemente abre
                // arriba del todo.
            }
        })();
    </script>
    <script src="<?php echo asset('/assets/js/shared/admin-ajax-nav.js'); ?>"></script>
</aside>
