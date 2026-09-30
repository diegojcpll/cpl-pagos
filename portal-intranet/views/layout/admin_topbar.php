<?php
// Logo por defecto: vive dentro de portal-intranet/, así que sí es alcanzable
// desde su propio subdominio (a diferencia de assets/img/ en la raíz
// compartida, que solo ve portal-public/portal-colegiado).
$adminLogoPath = INTRANET_BASE . '/public/assets/img/logo-cpl.png';
$dbFile = __DIR__ . '/../../../core/db.php';
if (!class_exists('DB') && file_exists($dbFile)) {
    require_once $dbFile;
}
if (class_exists('DB')) {
    try {
        $pdo = DB::connect();
        $stmtLogo = $pdo->query("SELECT cdl_logo_principal FROM CDL_DATOS_GENERALES LIMIT 1");
        $rowLogo = $stmtLogo->fetch(PDO::FETCH_ASSOC);
        if (!empty($rowLogo['cdl_logo_principal'])) {
            // El logo institucional que sube el admin desde "Identidad
            // visual" se guarda en assets/uploads/logos/ de la RAÍZ
            // compartida (ver IdentidadVisualService::$rutaBase =
            // PROJECT_ROOT), fuera del alcance de este subdominio -- por
            // eso se usa MAIN_SITE_URL (apunta al dominio principal) en
            // vez de INTRANET_BASE.
            $adminLogoPath = rtrim(MAIN_SITE_URL, '/') . '/' . ltrim($rowLogo['cdl_logo_principal'], '/');
        }
    } catch (Throwable $e) {
        // Usar logo por defecto si falla la consulta
    }
}
?>
<header class="admin-topbar">
    <div class="admin-topbar__brand">
        <div class="intranet-topbar__logo">
            <img src="<?php echo htmlspecialchars($adminLogoPath, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo CPL" class="admin-topbar__logo-img">
        </div>
        <div class="admin-topbar__brand-text">
            <p>COLEGIO DE PERIODISTAS DEL PERÚ</p>
            <p>CONSEJO DEPARTAMENTAL DE LAMBAYEQUE</p>
        </div>
    </div>
    
    <div class="admin-topbar__actions">
        <a href="<?php echo INTRANET_BASE; ?>/" class="admin-topbar__notif" aria-label="Volver al inicio" data-tooltip="Inicio">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
        </a>

        <button onclick = "window.open('https://cpplambayeque.pe/manuales_de_usuario/manual_de_usuario_portal_admin.mp4')" type="button" class="admin-topbar__notif" aria-label="Ver ayuda" data-tooltip="Ayuda">
            <img src="<?php echo INTRANET_BASE; ?>/public/assets/img/ayuda_2.svg" alt="" class="admin-topbar__notif-icon" aria-hidden="true">
        </button>

        <!-- <button type="button" class="admin-topbar__notif" aria-label="Notificaciones">
            <i class="fa-regular fa-bell"></i>
            <span class="admin-topbar__badge">3</span>
        </button> -->

        <?php
            if (session_status() === PHP_SESSION_NONE) {
                session_name('ADMIN_SESSION');
                session_start();
            }

            $loggedUser = null;
            if (function_exists('currentUser')) {
                $loggedUser = currentUser();
            } elseif (!empty($_SESSION['user'])) {
                $loggedUser = $_SESSION['user'];
            }

            $displayName = 'Administrador';
            $initials = 'AD';

            if (!empty($loggedUser)) {
                $displayName = trim(($loggedUser['nombres'] ?? '') . ' ' . ($loggedUser['apellido'] ?? '')) ?: ($loggedUser['username'] ?? 'Administrador');
                $initials = trim(strtoupper(substr($loggedUser['nombres'] ?? '', 0, 1) . substr($loggedUser['apellido'] ?? '', 0, 1)));
                if ($initials === '') {
                    $initials = strtoupper(substr($loggedUser['username'] ?? 'AD', 0, 2));
                }
            }
        ?>

        <div class="admin-topbar__user admin-topbar__user-dropdown">
            <div class="admin-avatar admin-avatar--sm"><?php echo htmlspecialchars($initials); ?></div>
            <button type="button" class="admin-topbar__user-toggle" aria-haspopup="true" aria-expanded="false">
                <span class="admin-topbar__user-name"><?php echo htmlspecialchars($displayName); ?></span>
                <i class="fa-solid fa-chevron-down admin-topbar__user-chevron"></i>
            </button>
            <div class="admin-topbar__user-menu">
                <a href="<?php echo INTRANET_BASE; ?>/logout.php" class="admin-topbar__logout-menu-item" title="Cerrar sesión">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Cerrar sesión</span>
                </a>
            </div>
        </div>
    </div>
</header>

