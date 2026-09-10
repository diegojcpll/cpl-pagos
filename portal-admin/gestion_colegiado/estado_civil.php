<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Página nueva pedida por "Arquitectura del software CPL.docx"
| (Colegiado > Administrar > Estado civil). Por ahora es solo el
| cascarón -- sidebar + encabezado, mismo patrón que categorias.php --
| hasta que el docente entregue los campos/datos definitivos del
| mantenimiento (tabla, formulario, etc.).
*/

$pageTitle = 'Estado civil';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'colegiado';
$currentSubsection = 'estado_civil';

/*
|--------------------------------------------------------------------------
| Rutas de los componentes administrativos
|--------------------------------------------------------------------------
*/

$adminHead = __DIR__ . '/../partials/admin_head.php';
$adminTopbar = __DIR__ . '/../partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/../partials/admin_sidebar.php';

if (!is_file($adminHead) || !is_file($adminTopbar) || !is_file($adminSidebar)) {
    exit('Faltan componentes administrativos.');
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<?php require $adminHead; ?>

<?php require $adminTopbar; ?>

<div class="admin-layout" id="adminLayout">

    <?php require $adminSidebar; ?>

    <section class="admin-content">

        <main class="admin-page page">

            <!-- Ruta de navegación -->
            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Estado civil</span>
            </nav>

            <!-- Encabezado del mantenimiento -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Estado civil</h1>
                    <p>Administra los estados civiles asignables a los colegiados.</p>
                </div>
            </div>

            <!-- Contenido pendiente: esta página todavía no tiene tabla ni
                 formulario -- se completará cuando lleguen los campos
                 definitivos de este mantenimiento. -->
            <section class="maintenance-list-card">
                <div class="maintenance-table-empty">
                    <i class="fa-solid fa-clock" aria-hidden="true"></i>
                    <span>Esta sección está en preparación. Pronto podrás administrar los estados civiles aquí.</span>
                </div>
            </section>

        </main>
    </section>
</div>

</body>

</html>
