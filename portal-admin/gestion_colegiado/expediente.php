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

$pageTitle = 'Expediente';
$currentSection = 'colegiatura';
$currentSubsection = 'expediente';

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
                <span>Expediente del colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Expediente</span>
            </nav>

            <!-- VISTA 1: LISTA DE COLEGIADOS -->
            <div id="vistaColegiados">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Expediente</h1>
                        <p>Selecciona un colegiado para ver su ficha completa: datos personales, formación, experiencia laboral, familiares, sanciones y requisitos.</p>
                    </div>
                </div>

                <section class="maintenance-filter-bar">
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarColegiado" placeholder="Buscar por Nº de colegiatura o nombres..." autocomplete="off">
                    </div>
                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">

                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
                            <p id="totalColegiados">Consultando registros...</p>
                        </div>

                        <div class="maintenance-list-controls">

                            <div
                                class="maintenance-pagination"
                                id="paginacionColegiadosSuperior"
                                aria-label="Paginación superior de colegiados">
                            </div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaColegiados">Mostrar</label>
                                <select id="registrosPorPaginaColegiados" name="registrosPorPaginaColegiados" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                        </div>

                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--expediente-colegiados">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">Nº de colegiatura</th>
                                    <th scope="col">Nombres y apellidos</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaColegiadosBody">
                                <tr>
                                    <td colspan="3" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando colegiados...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">

                        <span id="resumenColegiados" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaColegiadosInferior">Mostrar</label>
                                <select id="registrosPorPaginaColegiadosInferior" name="registrosPorPaginaColegiadosInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div
                                class="maintenance-pagination"
                                id="paginacionColegiadosInferior"
                                aria-label="Paginación inferior de colegiados">
                            </div>

                        </div>

                    </footer>
                </section>
            </div>

            <!-- VISTA 2: EXPEDIENTE (solo lectura) -->
            <div id="vistaExpediente" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloColegiadoSeleccionado"><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Expediente</h1>
                        <p id="subtituloColegiadoSeleccionado">Nº de colegiatura: -</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverColegiados">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a colegiados</span>
                        </button>
                    </div>
                </div>

                <div id="mensajeExpediente" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                <!-- Datos personales y de colegiatura -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>Datos personales y de colegiatura</h2>
                        </div>
                    </header>
                    <div class="maintenance-detail-grid" id="gridDatosGenerales"></div>
                </section>

                <!-- Formación profesional -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>Formación profesional</h2>
                        </div>
                    </header>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--expediente-formacion">
                            <thead>
                                <tr>
                                    <th scope="col">Centro de estudios</th>
                                    <th scope="col">Facultad</th>
                                    <th scope="col">Especialidad</th>
                                    <th scope="col">Grado</th>
                                    <th scope="col">Fecha de título</th>
                                </tr>
                            </thead>
                            <tbody id="tablaFormacionBody"></tbody>
                        </table>
                    </div>
                </section>

                <!-- Experiencia laboral -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>Experiencia laboral</h2>
                        </div>
                    </header>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--expediente-laboral">
                            <thead>
                                <tr>
                                    <th scope="col">Centro laboral</th>
                                    <th scope="col">Cargo</th>
                                    <th scope="col">Inicio</th>
                                    <th scope="col">Fin</th>
                                </tr>
                            </thead>
                            <tbody id="tablaLaboralBody"></tbody>
                        </table>
                    </div>
                </section>

                <!-- Familiares -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>Familiares</h2>
                        </div>
                    </header>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--expediente-familiares">
                            <thead>
                                <tr>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Vínculo</th>
                                    <th scope="col">Documento</th>
                                    <th scope="col">Contacto</th>
                                    <th scope="col" class="column-actions">Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tablaFamiliaresBody"></tbody>
                        </table>
                    </div>
                </section>

                <!-- Sanciones -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>Sanciones</h2>
                        </div>
                    </header>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--expediente-sanciones">
                            <thead>
                                <tr>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Motivo</th>
                                    <th scope="col">Órgano</th>
                                    <th scope="col">Inicio</th>
                                    <th scope="col">Fin</th>
                                    <th scope="col" class="column-actions">Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tablaSancionesBody"></tbody>
                        </table>
                    </div>
                </section>

                <!-- Requisitos -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2>Requisitos</h2>
                            <p id="totalRequisitosExpediente">-</p>
                        </div>
                    </header>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--expediente-requisitos">
                            <thead>
                                <tr>
                                    <th scope="col">Requisito</th>
                                    <th scope="col" class="column-actions">Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tablaRequisitosBody"></tbody>
                        </table>
                    </div>
                </section>

            </div>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/expediente.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/colegiatura/colegiado/expediente.js'); ?>"></script>
</body>

</html>