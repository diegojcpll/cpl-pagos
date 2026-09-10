<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

/*
|--------------------------------------------------------------------------
| Protección administrativa
|--------------------------------------------------------------------------
*/

requireLogin('/login_admin.php');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
*/

$pageTitle = 'Aseguradora';
$basePath = BASE_PATH;

// Reubicado de Colegiatura -> Colegiado (Administrar), según
// "Arquitectura del software CPL.docx" -- currentSection debe coincidir
// con la clave del ítem padre en admin_menu.php para que el acordeón
// correcto se abra/resalte en el sidebar.
$currentSection = 'colegiado';
$currentSubsection = 'aseguradora';

?>

<!DOCTYPE html>
<html lang="es">

<?php require __DIR__ . '/../partials/admin_head.php'; ?>

<body>

    <?php require __DIR__ . '/../partials/admin_topbar.php'; ?>

    <div
        class="admin-layout"
        id="adminLayout">
        <?php require __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">

            <main class="admin-page page">

                <!-- Ruta de navegación -->
                <nav
                    class="admin-breadcrumb"
                    aria-label="Ruta de navegación">
                    <a href="<?= htmlspecialchars($basePath . '/portal-admin/dashboard.php', ENT_QUOTES, 'UTF-8'); ?>">
                        Dashboard
                    </a>

                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span>Colegiado</span>

                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span
                        class="admin-breadcrumb__current"
                        aria-current="page">
                        Aseguradora
                    </span>
                </nav>

                <!-- Encabezado del mantenimiento -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1>
                            <i class="fa-solid <?= htmlspecialchars($moduleIcon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                            Aseguradora
                        </h1>
                        <p>
                            Módulo pendiente de implementación por el equipo asignado.
                        </p>
                    </div>
                </div>

                <!-- Listado (placeholder hasta que se implemente el CRUD) -->
                <section class="maintenance-list-card">

                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>
                                <i class="fa-solid <?= htmlspecialchars($moduleIcon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                                Aseguradora
                            </h2>
                            <p>Próximamente disponible.</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Columna 1</th>
                                    <th scope="col">Columna 2</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr>
                                    <td colspan="3" class="maintenance-table-empty">
                                        <i class="fa-solid fa-hammer" aria-hidden="true"></i>
                                        <span>Módulo en construcción. Próximamente disponible.</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </section>

            </main>

        </section>

    </div>

    <script src="<?= htmlspecialchars(
                        $basePath . '/assets/js/admin-menu.js',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>

</body>

</html>
