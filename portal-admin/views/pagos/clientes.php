<?php
// ==============================================================================
// VISTA: Cliente (cascarón -- módulo pendiente de implementación)
// NOTA: Configuración y permisos manejados por ClienteController.
// Sin enlace en el sidebar, accesible solo por URL directa.
// ==============================================================================
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">

            <main class="admin-page page">

                <!-- Ruta de navegación -->
                <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                    <a href="<?= e($basePath ?? '') . '/portal-admin/dashboard'; ?>">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Pagos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Cliente</span>
                </nav>

                <!-- Encabezado del mantenimiento -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-user-tie'); ?>" aria-hidden="true"></i> Cliente</h1>
                        <p>Módulo pendiente de implementación por el equipo asignado.</p>
                    </div>
                </div>

                <!-- Listado (placeholder hasta que se implemente el CRUD) -->
                <section class="maintenance-list-card">

                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-user-tie'); ?>" aria-hidden="true"></i> Cliente</h2>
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

    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
</body>

</html>
