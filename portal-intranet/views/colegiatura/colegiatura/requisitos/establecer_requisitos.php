<?php
// ==============================================================================
// VISTA: Cumplimiento_de_requisitos
// NOTA: Configuración y validación de permisos manejados por EstablecerRequisitosController.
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
                    <span>Requisitos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Control de requisitos</span>
                </nav>

                <!-- VISTA 1: LISTA DE COLEGIADOS -->
                <div id="vistaColegiados">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-square-check'); ?>" aria-hidden="true"></i> Control de requisitos</h1>
                            <p>Selecciona un colegiado para marcar qué requisitos de su expediente ya presentó.</p>
                        </div>
                    </div>

                    <section class="maintenance-filter-bar">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarColegiado">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarColegiado" placeholder="Buscar por Nº de colegiatura o nombres..." autocomplete="off">
                            </div>
                        </div>
                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-square-check'); ?>" aria-hidden="true"></i>Control de requisitos</h2>
                                <p id="totalColegiados">Consultando registros...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionColegiadosSuperior" aria-label="Paginación superior de colegiados"></div>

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
                            <table class="maintenance-data-table maintenance-data-table--requisitos-colegiados">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Nombres y apellidos</th>
                                        <th scope="col">Nº de colegiatura</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Requisitos cumplidos</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaColegiadosBody">
                                    <tr>
                                        <td colspan="5" class="maintenance-table-empty">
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

                                <div class="maintenance-pagination" id="paginacionColegiadosInferior" aria-label="Paginación inferior de colegiados"></div>
                            </div>
                        </footer>
                    </section>
                </div>

                <!-- VISTA 2: CHECKLIST DE REQUISITOS DEL COLEGIADO -->
                <div id="vistaRequisitosColegiado" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1 id="tituloColegiadoSeleccionado"><i class="fa-solid <?= e($moduleIcon ?? 'fa-square-check'); ?>" aria-hidden="true"></i> Requisitos del colegiado</h1>
                            <p id="subtituloColegiadoSeleccionado">Nº de colegiatura: -</p>
                        </div>
                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverColegiados">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver a colegiados</span>
                            </button>
                            <?php if ($canEditRequisitos ?? false): ?>
                                <button type="button" class="maintenance-primary-button" id="btnCumplioRequisitos" title="Marca como presentados todos los requisitos pendientes de este colegiado">
                                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                    <span>Cumplió con los requisitos</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-square-check'); ?>" aria-hidden="true"></i> Checklist del expediente</h2>
                                <p id="totalDetalleRequisitos">Consultando requisitos...</p>
                            </div>
                        </header>

                        <div id="mensajeDetalleRequisitos" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--requisitos-detalle">
                                <thead>
                                    <tr>
                                        <th scope="col">Requisito</th>
                                        <th scope="col">Descripción</th>
                                        <th scope="col">Abreviatura</th>
                                        <th scope="col" class="column-actions">Presentado</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaDetalleRequisitosBody">
                                    <tr>
                                        <td colspan="4" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando checklist...</span>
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

    <?php if ($canEditRequisitos ?? false): ?>
        <!-- Modal: confirmar que el colegiado cumplió con todos los requisitos -->
        <div class="maintenance-modal" id="modalCumplioRequisitos" role="dialog" aria-modal="true" aria-labelledby="tituloModalCumplioRequisitos" hidden>
            <div class="maintenance-modal__backdrop" data-close-modal="cumplio-requisitos"></div>
            <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                <header class="maintenance-modal__header">
                    <div>
                        <h2 id="tituloModalCumplioRequisitos">Cumplió con los requisitos</h2>
                        <p>Confirma la operación seleccionada.</p>
                    </div>
                    <button type="button" class="maintenance-modal__close" id="btnCerrarModalCumplioRequisitos" aria-label="Cerrar confirmación" title="Cerrar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </header>

                <div class="maintenance-modal__body">
                    <div class="maintenance-confirmation-icon maintenance-confirmation-icon--activate" aria-hidden="true">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>

                    <div class="maintenance-confirmation-content">
                        <p class="maintenance-confirmation-message" id="descripcionModalCumplioRequisitos">¿Confirmas que el colegiado cumplió con todos los requisitos?</p>
                        <p class="maintenance-confirmation-help">Se marcarán como presentados los requisitos que aún estén pendientes. Podrás corregir cada uno después desde el checklist.</p>
                    </div>

                    <div class="maintenance-form-message" id="mensajeModalCumplioRequisitos" role="alert" aria-live="assertive" hidden></div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarCumplioRequisitos" title="Cancelar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="button" class="maintenance-primary-button" id="btnConfirmarCumplioRequisitos">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                        <span id="textoBtnConfirmarCumplioRequisitos">Sí, cumplió</span>
                    </button>
                </footer>
            </div>
        </div>
    <?php endif; ?>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.establecerRequisitosPermissions = {
            canEdit: <?= json_encode($canEditRequisitos ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/requisitos/establecer_requisitos.js') ?>"></script>
</body>
</html>