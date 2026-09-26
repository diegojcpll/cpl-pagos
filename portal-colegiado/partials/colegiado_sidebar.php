<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
portal_start_session();
$currentSection = $currentSection ?? 'dashboard';

// Registrar visita para accesos frecuentes
if (isset($currentSection) && $currentSection !== 'dashboard') {
    if (!isset($_SESSION['accesos_frecuentes'])) { $_SESSION['accesos_frecuentes'] = []; }
    $_SESSION['accesos_frecuentes'][$currentSection] = ($_SESSION['accesos_frecuentes'][$currentSection] ?? 0) + 1;
}

// Obtener el usuario de la sesion
$user = $_SESSION['user'] ?? null;
$displayName = $user ? htmlspecialchars($user['per_nombres'] . ' ' . $user['per_ape_paterno']) : 'Colegiado';

// Lógica para mostrar la foto en el header si existe
$fotoSidebar = !empty($user['per_foto']) ? BASE_PATH . '/' . $user['per_foto'] : null;

$menuItems = [
    ['key' => 'dashboard', 'icon' => 'fa-solid fa-border-all', 'label' => 'Dashboard', 'url' => BASE_PATH . '/portal-colegiado/dashboard.php'],
    ['key' => 'perfil', 'icon' => 'fa-regular fa-user', 'label' => 'Perfil de usuario', 'url' => BASE_PATH . '/portal-colegiado/perfil/index.php'],
    ['key' => 'ficha', 'icon' => 'fa-regular fa-address-card', 'label' => 'Ficha Institucional', 'url' => BASE_PATH . '/portal-colegiado/ficha-institucional/index.php'],
    ['key' => 'habilidad', 'icon' => 'fa-regular fa-id-card', 'label' => 'Mi habilidad', 'url' => BASE_PATH . '/portal-colegiado/habilidad/index.php'],
    ['key' => 'eventos', 'icon' => 'fa-solid fa-chalkboard-user', 'label' => 'Cursos y eventos', 'url' => BASE_PATH . '/portal-colegiado/eventos/index.php'],
    ['key' => 'Pagos', 'icon' => 'fa-solid fa-credit-card', 'label' => 'Mis Pagos', 'url' => BASE_PATH . '/portal-colegiado/Pagos/index.php'],
    ['key' => 'tramites', 'icon' => 'fa-regular fa-folder-open', 'label' => 'Buzon de tramites', 'url' => BASE_PATH . '/portal-colegiado/tramites/index.php'],
    ['key' => 'correo', 'icon' => 'fa-regular fa-envelope-open', 'label' => 'Correo institucional', 'url' => BASE_PATH . '/portal-colegiado/correo/index.php'],
    ['key' => 'soporte', 'icon' => 'fa-regular fa-circle-question', 'label' => 'Soporte y ayuda', 'url' => BASE_PATH . '/portal-colegiado/soporte/index.php'],
];
?>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<div class="fixed top-0 left-0 right-0 h-[90px] intranet-topbar flex items-center justify-between px-3 sm:px-5 z-[1000] shadow-lg">
    <div class="flex items-center gap-3 sm:gap-5 z-10 min-w-0">
        <!-- Botón hamburguesa (solo visible en móvil/tablet) -->
        <button id="sidebarToggleBtn" class="intranet-hamburger" aria-label="Abrir menú" type="button">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div>
            <!-- AQUÍ SE AUMENTÓ EL TAMAÑO (cambio de h-14 a h-16) -->
            <img src="https://cpplambayeque.pe/assets/uploads/logos/logo-principal_1780922321.png" alt="Logo CPL" class="h-12 sm:h-16 object-contain">
        </div>
        <div class="intranet-topbar__titulo flex flex-col justify-center min-w-0">
            <p class="text-white font-normal text-[12px] lg:text-[14px] leading-tight uppercase tracking-wider m-0 truncate">COLEGIO DE PERIODISTAS DEL PERÚ</p>
            <p class="text-white font-normal text-[12px] lg:text-[14px] leading-tight uppercase tracking-wide m-0 truncate">CONSEJO DEPARTAMENTAL DE LAMBAYEQUE</p>
        </div>
    </div>
    <div class="relative z-10">
        <button id="profileDropdownBtn" class="flex items-center gap-3 bg-[#ED1925] pl-2 pr-2 sm:pr-4 py-2 rounded-2xl hover:bg-red-700 transition-colors shadow-sm focus:outline-none border border-red-500 cursor-pointer">

            <div class="w-10 h-10 rounded-full bg-slate-50 border-2 border-white/20 shadow-sm overflow-hidden flex items-center justify-center shrink-0">
                <?php if($fotoSidebar): ?>
                    <img src="<?php echo $fotoSidebar; ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <i class="fa-solid fa-user text-slate-300 text-[20px]"></i>
                <?php endif; ?>
            </div>

            <div class="hidden sm:flex flex-col items-start justify-center text-left">
                <span class="text-white font-bold text-[13px] leading-tight tracking-wide"><?php echo $displayName; ?></span>
                <span class="text-white/80 font-normal text-[11px] leading-tight mt-0.5">Colegiado</span>
            </div>
        </button>
        <div id="profileMenu" class="intranet-dropdown absolute top-full right-0 mt-3 w-48 bg-white rounded-2xl py-2 hidden z-[1001] shadow-xl border border-slate-100">
            <div class="px-4 py-2 border-b border-slate-50 mb-1">
                <p class="text-[12px] font-bold text-slate-400 uppercase">Sesion activa</p>
                <p class="text-[13px] font-extrabold text-slate-900 truncate"><?php echo $displayName; ?></p>
            </div>
            <a href="<?php echo BASE_PATH; ?>/logout.php" class="flex items-center gap-3 px-4 py-2.5 text-[14px] text-slate-600 font-semibold hover:bg-red-50 hover:text-[#ED1925] transition-colors no-underline">
                <i class="fa-solid fa-arrow-right-from-bracket text-[16px]"></i>
                Cerrar sesion
            </a>
        </div>
    </div>
</div>
<div id="sidebarBackdrop" class="intranet-backdrop"></div>
<aside id="colegiadoSidebar" class="intranet-sidebar-shell" style="margin-top: 90px; height: calc(100vh - 90px);">
    <div class="intranet-sidebar flex flex-col h-full">
        <div class="intranet-nav-scroll">
            <div class="intranet-sidebar__brand">
                <div>
                    <p class="intranet-sidebar__eyebrow">Intranet</p>
                    <p class="intranet-sidebar__title">Portal colegiado</p>
                </div>
            </div>
            <nav class="intranet-nav">
                <?php foreach ($menuItems as $item):
                    $active = ($currentSection === $item['key']); ?>
                    <a href="<?php echo $item['url']; ?>" class="intranet-nav__item<?php echo $active ? ' is-active' : ''; ?>">
                        <span class="intranet-nav__icon">
                            <i class="<?php echo $item['icon']; ?>"></i>
                        </span>
                        <span class="intranet-nav__label"><?php echo $item['label']; ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="shrink-0 pt-6 px-3 pb-6">
            <a href="<?php echo BASE_PATH; ?>/logout.php" class="btn-primario flex items-center justify-center gap-2 text-center w-full no-underline">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                Cerrar sesion
            </a>
        </div>
    </div>
</aside>
<style>
main.flex-1 {
    margin-top: 90px !important;
    height: calc(100vh - 90px) !important;
}
.intranet-nav__label {
    font-family: "Inter", "Segoe UI", Arial, sans-serif;
    font-size: 15px;
    font-weight: 500;
    color: #111111;
}
.intranet-nav__icon i {
    color: #ef2b2d;
    font-size: 18px;
}
.intranet-nav__item.is-active .intranet-nav__label {
    color: #ef2b2d;
}
.intranet-nav__item,
.intranet-nav__item.is-active {
    border-left: none !important;
}
.intranet-nav__item::before {
    display: none !important;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('profileDropdownBtn');
    const menu = document.getElementById('profileMenu');
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        menu.classList.toggle('hidden');
    });
    document.addEventListener('click', function(e) {
        if (!menu.contains(e.target) && !btn.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });

    // --- Sidebar deslizable (off-canvas) para móvil/tablet ---
    const sidebar = document.getElementById('colegiadoSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');

    function openSidebar() {
        sidebar.classList.add('is-open');
        backdrop.classList.add('is-open');
    }
    function closeSidebar() {
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-open');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.contains('is-open') ? closeSidebar() : openSidebar();
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }
    // Cierra el panel al elegir una opción del menú (mejora la navegación táctil)
    if (sidebar) {
        sidebar.querySelectorAll('.intranet-nav__item').forEach(function(link) {
            link.addEventListener('click', closeSidebar);
        });
    }
    // Si se vuelve a escritorio, aseguramos que el panel quede en su estado normal
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 1024) {
            closeSidebar();
        }
    });
});
</script>