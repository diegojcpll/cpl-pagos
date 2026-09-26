<?php
// ==============================================================================
// VISTA: Datos generales del colegio (identidad legal)
// NOTA: Configuración y validación de permisos manejados por DatosGeneralesColegioController.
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
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Datos generales del colegio</span>
                </nav>

                <!-- Encabezado -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-landmark'); ?>" aria-hidden="true"></i> Datos generales del colegio</h1>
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
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-landmark'); ?>" aria-hidden="true"></i> Identidad legal del colegio</h2>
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
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.datosGeneralesColegioPermissions = {
            canEdit: <?= json_encode($canEditDatosGeneralesColegio ?? false); ?>
        };
    </script>

    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/administracion/sistema_seguridad/datos_generales_colegio.js') ?>"></script>
</body>
</html>
