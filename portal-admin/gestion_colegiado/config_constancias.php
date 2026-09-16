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
*/

$pageTitle = 'Configuración de constancias';
$currentSection = 'colegiatura';
$currentSubsection = 'config_constancias';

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

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Colegiatura</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Administrar</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Configuración de constancias</span>
            </nav>

            <!-- Encabezado: sin botón "Nuevo" -- los tipos de trámite ya se
                 crean/editan en Portal web > Configuración > Tipo de trámites;
                 esta pantalla solo ajusta el límite de descargas de las
                 constancias que ese catálogo puede generar. -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Configuración de constancias</h1>
                    <p>Define cuántas veces puede descargar un colegiado cada constancia ya emitida. El nombre, grupo y monto del trámite se administran en Tipo de trámites.</p>
                </div>
            </div>

            <!-- Lista fija (2 tipos de constancia conocidos: Habilidad y No
                 adeudo) -- sin buscador ni paginación, porque este conjunto
                 no crece desde aquí. -->
            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tipos de constancia</h2>
                        <p id="totalConfigConstancias">Consultando configuración...</p>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--config-constancias">
                        <thead>
                            <tr>
                                <th scope="col">Tipo de constancia</th>
                                <th scope="col">Trámite origen</th>
                                <th scope="col">Monto (S/)</th>
                                <th scope="col">Descargas permitidas</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaConfigConstanciasBody">
                            <tr>
                                <td colspan="5" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando configuración...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </section>
</div>

<!-- Modal editar -->
<div class="maintenance-modal" id="modalConfigConstancia" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfigConstancia" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="config-constancia"></div>
    <div class="maintenance-modal__dialog">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalConfigConstancia">Editar configuración</h2>
                <p id="subtituloModalConfigConstancia">Ajusta el límite de descargas de esta constancia.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalConfigConstancia" aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formConfigConstancia" class="maintenance-form" novalidate>
            <input type="hidden" id="configConstanciaTitId" value="">

            <div class="maintenance-modal__body">

                <div id="mensajeFormularioConfigConstancia" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                <div class="maintenance-form__group">
                    <label for="configConstanciaDescargas">Descargas permitidas por constancia emitida (0 = sin límite) <span class="maintenance-form__required">*</span></label>
                    <input type="number" id="configConstanciaDescargas" name="tit_numero_descargas" min="0" step="1" required>
                    <small class="maintenance-form__error" id="errorConfigConstanciaDescargas" aria-live="polite"></small>
                </div>

            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarConfigConstancia">Cancelar</button>
                <button type="submit" class="maintenance-primary-button" id="btnGuardarConfigConstancia">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    <span id="textoBtnGuardarConfigConstancia">Guardar cambios</span>
                </button>
            </footer>
        </form>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/config_constancias.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/colegiatura/colegiado/config_constancias.js'); ?>"></script>
</body>

</html>