<?php
// ==============================================================================
// VISTA: Configuración de Constancias
// NOTA: Configuración y validación de permisos manejados por ConfigConstanciaController.
// ==============================================================================
?>
<!DOCTYPE html>
<html lang="es">
<?php require VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <?php require VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page page">
                <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                    <a href="<?= e($basePath ?? '') . '/dashboard'; ?>">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Colegiatura</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Administrar</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Configuración de constancias</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-file-shield'); ?>" aria-hidden="true"></i> Configuración de constancias</h1>
                        <p>Define cuántas veces puede descargar un colegiado cada constancia ya emitida. El nombre, grupo y monto del trámite se administran en Tipo de trámites.</p>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-file-shield'); ?>" aria-hidden="true"></i> Tipos de constancia</h2>
                            <p id="totalConfigConstancias">Consultando configuración...</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--config-constancias">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Tipo de constancia</th>
                                    <th scope="col">Trámite origen</th>
                                    <th scope="col" class="column-money">Monto (S/)</th>
                                    <th scope="col">Descargas permitidas</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaConfigConstanciasBody">
                                <tr>
                                    <td colspan="6" class="maintenance-table-empty">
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
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarConfigConstancia" title="Cancelar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarConfigConstancia" title="Aceptar">
                        <i class="fa-solid fa-check" id="iconoBtnGuardarConfigConstancia" aria-hidden="true"></i>
                        <span id="textoBtnGuardarConfigConstancia">Aceptar</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.configConstanciasPermissions = {
            canEdit: <?= json_encode($canEditConfigConstancia ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/administrar/config_constancias.js') ?>"></script>
</body>
</html>