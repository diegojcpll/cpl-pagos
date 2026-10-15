<?php

/**
 * Header Component - Portal Público CPL
 * Incluye: Top Bar, Header (Logo + Búsqueda) y Navbar Dinámico
 * Uso: <?php include __DIR__ . '/header.php'; ?>
 */

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../config/routes.php';
require_once __DIR__ . '/../../config/portal_config.php';

$portalConfig = getPortalConfig();
$contacto = $portalConfig['contacto'] ?? [];
$headerRedes = $portalConfig['redes'] ?? [];
$logoPrincipal = !empty($contacto['cdl_logo_principal']) ? rtrim(BASE_PATH, '/') . '/' . ltrim($contacto['cdl_logo_principal'], '/') : BASE_PATH . '/assets/img/logo-cpl.png';
$isHomePage = !empty($isHomePage);
$intranetUrl = 'https://intranet.cpplambayeque.pe/';
$correoInstitucionalUrl = 'https://webmail.cpplambayeque.pe/';

function getSocialIconClass($nombre) {
    $map = [
        'facebook' => 'fab fa-facebook-f',
        'twitter' => 'fab fa-twitter',
        'instagram' => 'fab fa-instagram',
        'tiktok' => 'fab fa-tiktok',
        'youtube' => 'fab fa-youtube',
        'linkedin' => 'fab fa-linkedin-in',
        'whatsapp' => 'fab fa-whatsapp',
        'telegram' => 'fab fa-telegram-plane',
        'pinterest' => 'fab fa-pinterest',
        'github' => 'fab fa-github',
        'email' => 'fas fa-envelope'
    ];
    $key = mb_strtolower(trim($nombre));
    return $map[$key] ?? '';
}

// Variable para saber qué pestaña Nivel 1 pintar de amarillo
$categoria_actual = isset($key_cat) ? $key_cat : '';

// Cargar colores guardados
$colores = $portalConfig['colores'] ?? [];

function hexToRgba($hex, $alpha = 1) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6) {
        return 'rgba(255, 255, 255, ' . floatval($alpha) . ')';
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return sprintf('rgba(%d, %d, %d, %s)', $r, $g, $b, floatval($alpha));
}

function hexToRgbString($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6) {
        return '255, 255, 255';
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return "$r, $g, $b";
}

// Preparar solo las variables que tengan valor (no sobrescribir estilos del tema si están vacías)
$cssVars = [];
$map = [
    'topbar.fondo' => '--topbar-fondo',
    'topbar.texto' => '--topbar-texto',
    'header.fondo' => '--header-fondo',
    'header.texto' => '--header-texto',
    'footer.fondo' => '--footer-fondo',
    'footer.texto' => '--footer-texto',
    'footer.enlaces' => '--footer-enlaces',
    'navbar.fondo' => '--navbar-fondo',
    'navbar.texto' => '--navbar-texto',
    'navbar.activo' => '--navbar-activo',
];

foreach ($map as $key => $varName) {
    [$sec, $campo] = explode('.', $key);
    $val = $colores[$sec][$campo] ?? '';
    if ($val !== null && $val !== '') {
        $cssVars[$varName] = $val;
    }
}

if (!empty($cssVars)) {
    $footerTexto = $colores['footer']['texto'] ?? '';
    $cssVars['--footer-texto-muted'] = !empty($footerTexto) ? hexToRgba($footerTexto, 0.75) : 'rgba(255, 255, 255, 0.75)';

    echo "<style>\n:root{\n";
    foreach ($cssVars as $name => $value) {
        echo "    $name: " . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . ";\n";
    }
    echo "}\n";

    // Reglas que aplican las variables (solo se inyectan si hay al menos una variable)
    echo "\n/* Aplicaciones globales de la identidad visual */\n";
    echo ".top-bar { background: var(--topbar-fondo) !important; color: var(--topbar-texto) !important; }\n";
    echo ".top-bar a { color: var(--topbar-texto) !important; }\n\n";
    echo ".header { background: var(--header-fondo) !important; color: var(--header-texto) !important; }\n";
    echo ".header a { color: inherit; }\n\n";
    echo "@media (min-width: 993px) {\n";
    echo "    .navbar { background: var(--navbar-fondo) !important; }\n";
    echo "    .navbar .navbar__link { color: var(--navbar-texto) !important; }\n";
    echo "    .navbar .navbar__link--active { color: var(--navbar-activo) !important; border-color: var(--navbar-activo) !important; }\n";
    echo "}\n\n";
    echo ".footer { background: var(--footer-fondo) !important; color: var(--footer-texto-muted) !important; }\n";
    echo ".footer__col-title { color: var(--footer-texto) !important; }\n";
    echo ".footer__contact-item, .footer__contact-item span, .footer__schedule, .footer__schedule span, .footer__social a, .footer__bottom .container, .footer__bottom a { color: inherit !important; }\n";
    echo ".footer__link:hover, .footer__social a:hover, .footer__bottom a:hover { color: var(--footer-enlaces) !important; }\n\n";

    echo "</style>\n";
}

?>

<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-KP46R9X7"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->

<div class="top-bar" id="topBar">
    <div class="container top-bar__inner">
        <div class="top-bar__social">
            <?php if (!empty($headerRedes)): ?>
                <?php foreach ($headerRedes as $red): ?>
                    <?php
                        $iconPath = !empty($red['icono_ruta']) ? rtrim(BASE_PATH, '/') . '/' . ltrim($red['icono_ruta'], '/') : '';
                        $iconClass = getSocialIconClass($red['nombre'] ?? '');
                    ?>
                    <a href="<?php echo htmlspecialchars($red['cdlrs_enlace'] ?? '#'); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo htmlspecialchars($red['nombre'] ?? 'Red social'); ?>" title="<?php echo htmlspecialchars($red['nombre'] ?? ''); ?>">
                        <?php if (!empty($iconPath)): ?>
                            <img src="<?php echo htmlspecialchars($iconPath); ?>" alt="<?php echo htmlspecialchars($red['nombre'] ?? 'Icono'); ?>" class="h-5 w-5 object-contain">
                        <?php elseif (!empty($iconClass)): ?>
                            <i class="<?php echo htmlspecialchars($iconClass); ?>"></i>
                        <?php else: ?>
                            <span class="text-xs font-semibold"><?php echo htmlspecialchars($red['nombre'] ?? 'Red'); ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <a href="#" aria-label="Facebook" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" aria-label="Instagram" title="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" aria-label="TikTok" title="TikTok"><i class="fab fa-tiktok"></i></a>
            <?php endif; ?>
        </div>

        <div class="top-bar__links">
            <a href="<?php echo defined('INTRANET_URL') ? INTRANET_URL : BASE_PATH . '/portal-intranet'; ?>/" id="linkAdministrador" target="_blank" rel="noopener">
                <i class="fas fa-briefcase"></i>
                <span>Administrador</span>
            </a>

            <!-- <a href="#" id="linkColegiado"> -->
            <!-- <a href="<?php echo $intranetUrl; ?>" id="linkAdministrador" target="_blank">
                <i class="fas fa-graduation-cap"></i>
                <span>Colegiado</span>
            </a>

            <a href="<?php echo $correoInstitucionalUrl; ?>" id="linkCorreo" target="_blank" rel="noopener noreferrer">
                <i class="far fa-envelope"></i>
                <span>Correo Institucional</span>
            </a> -->
        </div>
    </div>
</div>

<header class="header <?= $isHomePage ? 'home-public-header' : ''; ?>" id="header">
    <div class="container header__inner">
        <!-- <a href="<?php echo BASE_PATH; ?>/portal-public/" class="header__brand" id="headerBrand"> -->
        <a href="<?php echo BASE_PATH; ?>/" class="header__brand" id="headerBrand">
            <img src="<?php echo htmlspecialchars($logoPrincipal); ?>" alt="Logo CPL" class="header__logo" id="headerLogo">

            <div class="header__title">
                <p>Colegio de Periodistas del Perú</p>
                <p>Consejo Departamental de Lambayeque</p>
            </div>
        </a>

        <div class="header__search" id="headerSearch">
            <?php
            $variant = 'secundario';
            $name = 'buscar';
            $id = 'searchInput';
            $formId = 'headerSearchForm';
            $inputValue = $_GET['buscar'] ?? '';
            $placeholder = 'Busca algo de tu interés...';
            $buttonLabel = 'Buscar';
            $method = 'GET';
            $action = BASE_PATH . '/portal-public/buscar.php';
            $icon = BASE_PATH . '/assets/img/magnifyingglass.svg';
            $bgColor = '#F7F7F7';
            $borderColor = '#858585';
            $focusBorderColor = '#858585';
            $placeholderColor = '#5F5F5F';
            $iconColor = '#5F5F5F';
            $iconFocusColor = '#5F5F5F';
            $iconFilledColor = '#5F5F5F';
            include __DIR__ . '/components/barra-busqueda.php';
            ?>
        </div>

        <button class="navbar__toggle header__menu-toggle" id="navbarToggle" aria-label="Menú de navegación" aria-expanded="false" aria-controls="navbarMenu">
            <span class="navbar__toggle-icon navbar__toggle-icon--open" aria-hidden="true"><i class="fas fa-bars text-xl"></i></span>
            <span class="navbar__toggle-icon navbar__toggle-icon--close" aria-hidden="true"><i class="fas fa-times text-xl"></i></span>
        </button>
    </div>
</header>

<nav class="navbar <?= $isHomePage ? 'home-public-navbar' : ''; ?>" id="navbar">
    <ul class="navbar__menu hidden md:flex" id="navbarMenu">
        <li class="navbar__sheet-head" aria-hidden="false">
            <div>
                <span class="navbar__sheet-title">Menú</span>
                <span class="navbar__sheet-subtitle">Colegio Departamental de Periodistas de Lambayeque</span>
            </div>
            <button type="button" class="navbar__sheet-close" id="navbarClose" aria-label="Cerrar menú">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </li>
        <?php foreach ($SITEMAP as $key => $item): ?>
            <?php
            $es_activo = ($key === $categoria_actual);
            $tiene_sub = isset($item['sub']) && !empty($item['sub']);
            ?>
            <li class="group relative navbar__item <?= $tiene_sub ? 'navbar__item--has-submenu' : ''; ?>">
                <a href="<?php echo $tiene_sub ? '#' : $item['url']; ?>"
                    data-nav-link="<?php echo htmlspecialchars((string) ($item['label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                    class="navbar__link <?php echo $es_activo ? 'navbar__link--active border-b-2 border-brand-yellow pb-1' : ''; ?>">
                    <?php echo $item['label']; ?>
                    <?php if ($tiene_sub): ?>
                        <i class="fas fa-chevron-down navbar__chevron text-[9px] ml-1"></i>
                    <?php endif; ?>
                </a>

                <?php if ($tiene_sub): ?>
                    <div class="navbar__dropdown absolute hidden group-hover:block bg-white text-gray-800 top-full left-0 min-w-[260px] shadow-lg border border-gray-200 z-50 py-2">
                        <div class="absolute -top-4 left-0 w-full h-4"></div>

                        <?php foreach ($item['sub'] as $subKey => $subItem): ?>
                            <div class="navbar__submenu-item relative group/submenu">
                                <?php
                                $pages = isset($subItem['pages']) ? $subItem['pages'] : [];
                                $es_opcion_unica = (count($pages) === 1);
                                $subItemUrl = isset($subItem['url']) ? $subItem['url'] : '#';
                                ?>

                                <?php if ($es_opcion_unica): ?>
                                    <?php $singlePage = reset($pages); ?>
                                    <a href="<?php echo $singlePage['url']; ?>"
                                        class="navbar__dropdown-link block px-5 py-3 text-[13px] text-gray-700 hover:bg-gray-100 hover:text-[#B80201] transition-colors">
                                        <?php echo $subItem['label']; ?>
                                    </a>
                                <?php else: ?>
                                    <a href="<?php echo $subItemUrl; ?>"
                                        class="navbar__dropdown-link navbar__submenu-trigger block px-5 py-3 text-[13px] text-gray-700 hover:bg-gray-100 cursor-pointer flex items-center justify-between group-hover/submenu:text-[#B80201] transition-colors">
                                        <span><?php echo $subItem['label']; ?></span>
                                        <i class="fas fa-chevron-right navbar__submenu-chevron text-[10px] text-gray-400 group-hover/submenu:text-[#B80201]"></i>
                                    </a>

                                    <?php if (!empty($pages)): ?>
                                        <div class="navbar__submenu-panel absolute hidden group-hover/submenu:block bg-white text-gray-800 top-0 left-full min-w-[240px] shadow-lg border border-gray-200 py-2">
                                            <div class="absolute top-0 -left-2 w-2 h-full"></div>

                                            <?php foreach ($pages as $pageKey => $pageItem): ?>
                                                <a href="<?php echo $pageItem['url']; ?>"
                                                    class="navbar__dropdown-link block px-5 py-3 text-[13px] text-gray-700 hover:bg-gray-100 hover:text-[#B80201] transition-colors">
                                                    <?php echo $pageItem['label']; ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>

        <!-- Links del top-bar exclusivos para móvil (Administrador, Colegiado, Correo) -->
        <li class="top-bar-mobile-links">
            <a href="<?php echo defined('INTRANET_URL') ? INTRANET_URL : BASE_PATH . '/portal-intranet'; ?>/" class="top-bar-mobile-link">
                <i class="fas fa-briefcase"></i>
                <span>Administrador</span>
            </a>
            <!--
            <a href="<?php echo BASE_PATH; ?>/login.php" class="top-bar-mobile-link">
                <i class="fas fa-graduation-cap"></i>
                <span>Colegiado</span>
            </a>

            <a href="<?php echo $correoInstitucionalUrl; ?>" class="top-bar-mobile-link" target="_blank" rel="noopener noreferrer">
                <i class="far fa-envelope"></i>
                <span>Correo Institucional</span>
            </a>
            -->
        </li>
    </ul>
</nav>
<div class="navbar__overlay" id="navbarOverlay" hidden></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const header = document.getElementById('header');
    const nav = document.getElementById('navbar');
    const toggle = document.getElementById('navbarToggle');
    const closeButton = document.getElementById('navbarClose');
    const menu = document.getElementById('navbarMenu');
    const overlay = document.getElementById('navbarOverlay');

    if (!nav || !toggle || !menu || nav.dataset.mobileReady === 'true') return;
    nav.dataset.mobileReady = 'true';

    const mobileQuery = window.matchMedia('(max-width: 992px)');

    function closeMobileMenu() {
        menu.classList.remove('navbar__menu--open');
        nav.classList.remove('navbar--open');
        toggle.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('nav-drawer-open');

        if (overlay) {
            overlay.hidden = true;
        }

        nav.querySelectorAll('.navbar__item--open').forEach(function (item) {
            item.classList.remove('navbar__item--open');
        });
    }

    function openMobileMenu() {
        menu.classList.add('navbar__menu--open');
        nav.classList.add('navbar--open');
        toggle.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add('nav-drawer-open');

        if (overlay) {
            overlay.hidden = false;
        }
    }

    function syncToViewport() {
        if (!mobileQuery.matches) {
            closeMobileMenu();
        }
    }

    function syncScrolledHeader() {
        if (!header) return;
        header.classList.toggle('header--scrolled', window.scrollY > 12);
    }

    toggle.addEventListener('click', function (event) {
        event.stopPropagation();
        event.stopImmediatePropagation();

        if (menu.classList.contains('navbar__menu--open')) {
            closeMobileMenu();
        } else {
            openMobileMenu();
        }
    });

    menu.querySelectorAll('.navbar__item--has-submenu > .navbar__link').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (!mobileQuery.matches) return;

            event.preventDefault();
            event.stopImmediatePropagation();
            const item = link.closest('.navbar__item');
            if (item) {
                item.classList.toggle('navbar__item--open');
            }
        });
    });

    menu.querySelectorAll('.navbar__dropdown-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (mobileQuery.matches) {
                closeMobileMenu();
            }
        });
    });

    if (overlay) {
        overlay.addEventListener('click', closeMobileMenu);
    }

    if (closeButton) {
        closeButton.addEventListener('click', function (event) {
            event.preventDefault();
            closeMobileMenu();
        });
    }

    document.addEventListener('click', function (event) {
        if (!mobileQuery.matches) return;
        if (!nav.contains(event.target)) {
            closeMobileMenu();
        }
    });

    window.addEventListener('resize', syncToViewport);
    window.addEventListener('scroll', syncScrolledHeader, { passive: true });
    syncToViewport();
    syncScrolledHeader();
});
</script>
