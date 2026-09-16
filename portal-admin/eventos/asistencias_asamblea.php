<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('asistencias_asamblea', 'view');

$pageTitle = 'Asistencias';
$currentSection = 'eventos';
$currentSubsection = 'asistencias_asamblea';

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

// Si se llega desde "Convocatoria > Ver asistencias" con ?conv_id=,
// la vista de checklist se abre directo (sin pasar por el listado).
$convIdInicial = (int) ($_GET['conv_id'] ?? 0);
?>
<?php require $adminHead; ?>

<?php require $adminTopbar; ?>

<div class="admin-layout" id="adminLayout">

    <?php require $adminSidebar; ?>

    <section class="admin-content">
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Eventos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Asamblea General</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Asistencias</span>
            </nav>

            <!-- VISTA 1: LISTA DE CONVOCATORIAS -->
            <div id="vistaConvocatorias">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Asistencias</h1>
                        <p>Selecciona una convocatoria para registrar quién asistió y verificar el quórum.</p>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Convocatorias registradas</h2>
                            <p id="totalConvocatorias">Consultando convocatorias...</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--asistencias-convocatorias">
                            <thead>
                                <tr>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Fecha</th>
                                    <th scope="col">Hora</th>
                                    <th scope="col">Lugar</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaConvocatoriasBody">
                                <tr>
                                    <td colspan="6" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando convocatorias...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <!-- VISTA 2: CHECKLIST DE ASISTENCIA -->
            <div id="vistaAsistencia" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloConvocatoriaSeleccionada"><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Asistencia</h1>
                        <p id="subtituloConvocatoriaSeleccionada">-</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverConvocatorias">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a convocatorias</span>
                        </button>
                    </div>
                </div>

                <div id="mensajeAsistencia" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>Quórum</h2>
                            <p id="resumenQuorum">Consultando...</p>
                        </div>
                    </header>
                    <div class="maintenance-detail-grid" id="gridQuorum"></div>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>Padrón de miembros hábiles</h2>
                            <p id="totalPadron">Cargando padrón...</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--asistencia-detalle">
                            <thead>
                                <tr>
                                    <th scope="col">Nº de colegiatura</th>
                                    <th scope="col">Nombres y apellidos</th>
                                    <th scope="col" class="column-actions">Presente</th>
                                </tr>
                            </thead>
                            <tbody id="tablaAsistenciaBody">
                                <tr>
                                    <td colspan="3" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando padrón...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.convIdInicial = <?= (int) $convIdInicial; ?>;
</script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/eventos/asistencias_asamblea.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/eventos/asistencias_asamblea.js'); ?>"></script>
</body>
</html>
