<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('datos_generales_colegio', 'view');


/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Se completa el cascarón según el estatuto (Colegio de Periodistas del
| Perú -- entidad autónoma de derecho público interno, Art. 3º del
| Reglamento del Estatuto) y la tabla real CDL_DATOS_GENERALES.
|
| CDL_DATOS_GENERALES es un registro único (1 sola fila, el consejo
| departamental de este colegio) -- por eso esta página NO usa el
| patrón de lista + modal de los demás mantenimientos, sino un
| formulario único en la propia página con Guardar/Cancelar en el
| encabezado, igual que ya hace api/configuracion.php con la misma
| tabla.
|
| División de campos con Identidad visual (Sistema_Seguridad/
| configuracion.php): esa página ya administra dirección fiscal,
| teléfono, celular, email, horario de atención y los logos -- esta
| página gestiona exclusivamente la identidad legal/institucional:
| RUC, razón social (SUNAT), nombre, registro de personas jurídicas,
| fecha de fundación y estado. Ningún campo se repite entre ambas.
|
| $currentSection se corrige a 'portal_web' (coincide con la clave del
| ítem padre real en admin_menu.php) -- el cascarón original usaba
| 'configuracion', que no resalta el módulo correcto en el sidebar.
*/

$pageTitle = 'Datos generales del colegio';

/** @var string $moduleIcon Definida en admin_head.php a partir de $moduleIconMap */

$currentSection = 'portal_web';
$currentSubsection = 'datos_generales_colegio';

$canEditDatosGeneralesColegio = hasPermission('datos_generales_colegio', 'edit');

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
                <span>Portal web</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Configuración</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Datos generales del colegio</span>
            </nav>

            <!-- Encabezado -->
            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Datos generales del colegio</h1>
                    <p>Administra la identidad legal e institucional del colegio: RUC, razón social, registro y fecha de fundación.</p>
                </div>

                <?php if ($canEditDatosGeneralesColegio): ?>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarDatosGeneralesColegio">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="submit" form="formDatosGeneralesColegio" class="maintenance-primary-button" id="btnGuardarDatosGeneralesColegio">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            <span id="textoBtnGuardarDatosGeneralesColegio">Guardar cambios</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Formulario de datos generales -->
            <section class="maintenance-list-card">

                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Identidad legal del colegio</h2>
                        <p id="estadoCargaDatosGeneralesColegio">Consultando datos generales...</p>
                    </div>
                </header>

                <form id="formDatosGeneralesColegio" class="maintenance-form" novalidate>
                    <input type="hidden" id="datosGeneralesColegioId" name="cdl_id" value="">

                    <div class="maintenance-modal__body">
                        <div id="mensajeFormularioDatosGeneralesColegio" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                        <div class="maintenance-form__group maintenance-form__group--full">
                            <label for="datosGeneralesColegioNombre">
                                Nombre del colegio
                                <span class="maintenance-form__required" aria-hidden="true">*</span>
                            </label>
                            <input type="text" id="datosGeneralesColegioNombre" name="cdl_nombre" maxlength="255" placeholder="Ej: Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque" autocomplete="off" required disabled>
                            <small class="maintenance-form__error" id="errorDatosGeneralesColegioNombre" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group maintenance-form__group--full">
                            <label for="datosGeneralesColegioRazonSocial">Razón social (SUNAT)</label>
                            <input type="text" id="datosGeneralesColegioRazonSocial" name="cdl_razon_social_sunat" maxlength="255" placeholder="Razón social registrada ante SUNAT" autocomplete="off" disabled>
                            <small class="maintenance-form__error" id="errorDatosGeneralesColegioRazonSocial" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__grid">
                            <div class="maintenance-form__group">
                                <label for="datosGeneralesColegioRuc">RUC</label>
                                <input type="text" id="datosGeneralesColegioRuc" name="cdl_ruc" maxlength="11" inputmode="numeric" placeholder="20103472891" autocomplete="off" disabled>
                                <small class="maintenance-form__error" id="errorDatosGeneralesColegioRuc" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="datosGeneralesColegioFechaFundacion">Fecha de fundación</label>
                                <input type="date" id="datosGeneralesColegioFechaFundacion" name="cdl_fecha_fundacion" disabled>
                            </div>
                        </div>

                        <div class="maintenance-form__group maintenance-form__group--full">
                            <label for="datosGeneralesColegioRegistroPj">Registro de Personas Jurídicas</label>
                            <input type="text" id="datosGeneralesColegioRegistroPj" name="cdl_registro_pj" maxlength="255" placeholder="Ej: Registro de Personas Jurídicas con Partida Nº 11196117" autocomplete="off" disabled>
                            <small class="maintenance-form__error" id="errorDatosGeneralesColegioRegistroPj" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group maintenance-form__group--switch">
                            <label for="datosGeneralesColegioEstado">
                                Estado activo
                                <small class="maintenance-form__help">El colegio departamental figura como institución activa.</small>
                            </label>
                            <label class="maintenance-switch">
                                <input type="checkbox" id="datosGeneralesColegioEstado" disabled>
                                <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                            </label>
                        </div>
                    </div>
                </form>
            </section>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.datosGeneralesColegioPermissions = {
        canEdit: <?= json_encode($canEditDatosGeneralesColegio); ?>
    };
</script>

<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/administracion/sistema_seguridad/datos_generales_colegio.js?v=<?= assetVersion($projectRoot . '/assets/js/administracion/sistema_seguridad/datos_generales_colegio.js'); ?>"></script>

</body>

</html>