<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

requireLogin('/login_admin.php');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Página nueva pedida por "Arquitectura del software CPL.docx"
| (Portal web > Configuración > Gestionar datos generales del colegio).
| Por ahora es solo el cascarón -- sidebar + encabezado, mismo patrón que
| categorias.php -- hasta que el docente entregue los campos/datos
| definitivos (nombre legal, RUC, dirección institucional, etc.).
*/

$pageTitle = 'Datos generales del colegio';
$currentSection = 'configuracion';
$currentSubsection = 'datos_generales_colegio';

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once __DIR__ . '/../partials/admin_head.php'; ?>

<body class="bg-gray-50 min-h-screen text-gray-800">
    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>
        <section class="admin-content">

            <main class="admin-page page">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Gestionar datos generales del colegio</span>
                </nav>

                <!-- Encabezado: mismo patrón .maintenance-header que categorias.php -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?php echo htmlspecialchars($moduleIcon); ?>" aria-hidden="true"></i> Datos generales del colegio</h1>
                        <p>Administra la información institucional general del Colegio de Periodistas.</p>
                    </div>
                </div>

                <!-- Contenido pendiente: esta página todavía no tiene
                     formulario -- se completará cuando lleguen los campos
                     definitivos de este mantenimiento. -->
                <section class="maintenance-list-card">
                    <div class="maintenance-table-empty">
                        <i class="fa-solid fa-clock" aria-hidden="true"></i>
                        <span>Esta sección está en preparación. Pronto podrás administrar los datos generales del colegio aquí.</span>
                    </div>
                </section>

            </main>
        </section>
    </div>

</body>
</html>
