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

$pageTitle = 'Incorporar colegiados';
$currentSection = 'colegiatura';
$currentSubsection = 'incorporar_colegiados';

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
                <span>Incorporación</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Incorporar colegiados</span>
            </nav>

            <!-- VISTA 1: LISTADO DE POSTULANTES -->
            <div id="vistaListaPostulantes">

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Incorporar colegiados</h1>
                    <p>Postulantes con expediente presentado, listos para registrarse como colegiado una vez aprobado su número de colegiatura por el padrón nacional (Art. 8 y 19 del Estatuto).</p>
                </div>
            </div>

            <section class="maintenance-filter-bar">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="buscarPostulante" placeholder="Buscar por nombre o documento..." autocomplete="off">
                </div>
                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosPostulante">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Postulantes pendientes</h2>
                        <p id="totalPostulantes">Consultando postulantes...</p>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--incorporar-colegiados">
                        <thead>
                            <tr>
                                <th scope="col">Nombres y apellidos</th>
                                <th scope="col">Documento</th>
                                <th scope="col">Contacto</th>
                                <th scope="col">Trámite</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaPostulantesBody">
                            <tr>
                                <td colspan="5" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando postulantes...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            </div>
            <!-- FIN VISTA 1 -->

            <!-- VISTA 2: EXPEDIENTE + FORMULARIO DE INCORPORACIÓN A
                 PANTALLA COMPLETA (antes modal ancho; combina un detalle
                 de solo lectura de 15 campos + documentos + un
                 formulario de 5 campos, así que era el caso más extremo
                 de "necesita bastantes detalles" -- mismo mecanismo de
                 vistas usado en Convocatoria, Curso/Evento, Información
                 laboral y Sanciones.) -->
            <div id="vistaIncorporarColegiado" hidden>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Incorporar colegiado</h1>
                        <p>Revisa el expediente y completa los datos de incorporación.</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverListaPostulantes">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver al listado</span>
                        </button>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <form id="formIncorporar" class="maintenance-form" novalidate>
                        <input type="hidden" id="incorporarTcId" value="">

                        <div class="maintenance-modal__body">

                            <div id="mensajeFormularioIncorporar" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <p class="maintenance-detail-label">Datos del expediente presentado</p>
                            <div class="maintenance-detail-grid" id="gridDatosPostulante"></div>

                            <div id="listaDocumentosPostulante"></div>

                            <hr>

                            <p class="maintenance-detail-label">Datos de incorporación</p>

                            <div class="maintenance-form__grid">

                                <div class="maintenance-form__group">
                                    <label for="incorporarNumColegiatura">Número de colegiatura (padrón nacional) <span class="maintenance-form__required">*</span></label>
                                    <input type="text" id="incorporarNumColegiatura" name="col_nro_registro_cpp" maxlength="255" placeholder="Ej: 014 - 566" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorIncorporarNumColegiatura" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="incorporarFecha">Fecha de incorporación <span class="maintenance-form__required">*</span></label>
                                    <input type="date" id="incorporarFecha" name="fecha_incorporacion" required>
                                    <small class="maintenance-form__error" id="errorIncorporarFecha" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="incorporarCategoria">Categoría <span class="maintenance-form__required">*</span></label>
                                    <select id="incorporarCategoria" name="cat_id" required data-cs-select>
                                        <option value="">Selecciona la categoría</option>
                                    </select>
                                    <small class="maintenance-form__error" id="errorIncorporarCategoria" aria-live="polite"></small>
                                </div>

                            </div>

                            <div class="maintenance-form__checkbox">
                                <input type="checkbox" id="incorporarCrearUsuario" checked>
                                <label for="incorporarCrearUsuario">Crear también su cuenta de acceso al portal del colegiado</label>
                            </div>

                            <div class="maintenance-form__grid" id="grupoCredencialesUsuario">

                                <div class="maintenance-form__group">
                                    <label for="incorporarUsuario">Usuario</label>
                                    <input type="text" id="incorporarUsuario" name="usu_nombre_usuario" maxlength="50" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorIncorporarUsuario" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="incorporarPassword">Contraseña temporal</label>
                                    <input type="text" id="incorporarPassword" name="usu_password" maxlength="255" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorIncorporarPassword" aria-live="polite"></small>
                                </div>

                            </div>

                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarIncorporar">Cancelar</button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarIncorporar">
                                <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                                <span id="textoBtnGuardarIncorporar">Incorporar colegiado</span>
                            </button>
                        </footer>
                    </form>
                </section>

            </div>
            <!-- FIN VISTA 2 -->

        </main>
    </section>
</div>

<!-- Modal de confirmación final (muestra el resultado, incluida la contraseña temporal) -->
<div class="maintenance-modal" id="modalIncorporacionExitosa" role="dialog" aria-modal="true" aria-labelledby="tituloModalIncorporacionExitosa" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="incorporacion-exitosa"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
        <header class="maintenance-modal__header">
            <h2 id="tituloModalIncorporacionExitosa">Colegiado incorporado</h2>
        </header>
        <div class="maintenance-modal__body">
            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--activate">
                <i class="fa-solid fa-user-check" aria-hidden="true"></i>
            </div>
            <div class="maintenance-confirmation-content">
                <p class="maintenance-confirmation-message" id="mensajeIncorporacionExitosa">El colegiado fue registrado correctamente.</p>
                <p class="maintenance-confirmation-help" id="credencialesIncorporacionExitosa"></p>
            </div>
        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-primary-button" id="btnCerrarIncorporacionExitosa">Entendido</button>
        </footer>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/colegiado/incorporar_colegiados.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/colegiatura/colegiado/incorporar_colegiados.js'); ?>"></script>
</body>
</html>
