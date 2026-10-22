<?php
// ==============================================================================
// VISTA: Generar Constancias
// NOTA: Configuración y validación de permisos manejados por GenerarConstanciasController.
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
                    <span>Constancias</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Generar constancias</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-file-invoice'); ?>" aria-hidden="true"></i> Generar constancias</h1>
                        <p>Para atención presencial: genera directamente una constancia ya aprobada para un colegiado. La descarga (con el formato oficial) la realiza el colegiado desde su portal, con su cuenta.</p>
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
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-file-invoice'); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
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
                        <table class="maintenance-data-table maintenance-data-table--generar-constancias">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Nombres y apellidos</th>
                                    <th scope="col">Nº de colegiatura</th>
                                    <th scope="col">Habilitación</th>
                                    <th scope="col">Acceso al portal</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaColegiadosBody">
                                <tr>
                                    <td colspan="6" class="maintenance-table-empty">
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
            </main>
        </section>
    </div>

    <!-- Modal Generar constancia -->
    <div class="maintenance-modal" id="modalGenerarConstancia" role="dialog" aria-modal="true" aria-labelledby="tituloModalGenerarConstancia" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="generar-constancia"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalGenerarConstancia">Generar constancia</h2>
                    <p id="subtituloModalGenerarConstancia">Selecciona el tipo de constancia a emitir.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalGenerarConstancia" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form id="formGenerarConstancia" class="maintenance-form" novalidate>
                <input type="hidden" id="generarColId" value="">

                <div class="maintenance-modal__body">
                    <div id="mensajeFormularioGenerarConstancia" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="maintenance-form__group">
                        <label for="generarTipo">Tipo de constancia <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                        <select id="generarTipo" name="tit_id" required data-cs-select>
                        </select>
                        <small class="maintenance-form__error" id="errorGenerarTipo" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="generarFormaPago">Forma de pago <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                        <select id="generarFormaPago" name="fp_codigo" data-cs-select>
                        </select>
                        <small class="maintenance-form__hint">El cobro queda registrado en Pagos (caja y reportes). Si el colegiado pagó el año completo, la constancia es gratuita y no se cobra.</small>
                        <small class="maintenance-form__error" id="errorGenerarFormaPago" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="generarReferencia">N.º de operación / voucher (opcional)</label>
                        <input type="text" id="generarReferencia" name="referencia" maxlength="60" autocomplete="off" placeholder="Ej: 004812">
                    </div>

                    <div class="maintenance-form__group">
                        <label for="generarObservacion">Observación (opcional)</label>
                        <textarea id="generarObservacion" name="observacion" rows="2" maxlength="500" placeholder="Ej: entregado en ventanilla el ..."></textarea>
                    </div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarGenerarConstancia" title="Cancelar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarGenerarConstancia">
                        <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
                        <span id="textoBtnGuardarGenerarConstancia">Generar constancia</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Modal de confirmación final -->
    <div class="maintenance-modal" id="modalConstanciaGenerada" role="dialog" aria-modal="true" aria-labelledby="tituloModalConstanciaGenerada" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="constancia-generada"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalConstanciaGenerada">Constancia generada</h2>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--activate">
                    <i class="fa-solid fa-file-circle-check" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="mensajeConstanciaGenerada">La constancia fue generada y aprobada.</p>
                    <p class="maintenance-confirmation-help">El colegiado ya puede descargarla desde su portal, con su propia cuenta.</p>
                </div>
                <div class="maintenance-form-message" id="mensajeDescargaConstancia" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCerrarConstanciaGenerada">Entendido</button>
                <button type="button" class="maintenance-primary-button" id="btnDescargarConstancia">
                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                    <span id="textoBtnDescargarConstancia">Descargar</span>
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.generarConstanciaPermissions = {
            canCreate: <?= json_encode($canCreateConstancia ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/constancias/generar_constancias.js') ?>"></script>
</body>
</html>