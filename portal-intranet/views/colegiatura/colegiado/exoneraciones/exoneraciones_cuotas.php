<?php
// ==============================================================================
// VISTA: Exoneración de cuotas (Reglamento, Título VIII, Art. 76 a 79)
// NOTA: Configuración y validación de permisos manejados por ExoneracionCuotaController.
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
                    <span>Colegiado</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Exoneración de cuotas</span>
                </nav>

                <!-- VISTA 1: LISTADO -->
                <div id="vistaListaExoneraciones">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-hand-holding-dollar'); ?>" aria-hidden="true"></i> Exoneración de cuotas</h1>
                            <p>Solicitudes de colegiados que no pueden ejercer (salud, ausencia del país u otra causal) y piden no pagar la cuota ordinaria (Art. 76 a 79 del Reglamento).</p>
                        </div>

                        <?php if (!empty($canCreateExoneracion)): ?>
                            <button type="button" class="maintenance-primary-button" id="btnNuevaExoneracion">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Nueva solicitud</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <section class="maintenance-filter-bar">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarExoneracion">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarExoneracion" placeholder="Buscar por nombre, documento o N° de registro..." autocomplete="off">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtroCausalExoneracion">Causal</label>
                            <select id="filtroCausalExoneracion" data-cs-select>
                                <option value="">Todas</option>
                                <option value="Salud">Salud</option>
                                <option value="Ausencia del país">Ausencia del país</option>
                                <option value="Otra">Otra</option>
                            </select>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtroEstadoExoneracion">Estado</label>
                            <select id="filtroEstadoExoneracion" data-cs-select>
                                <option value="">Todos</option>
                                <option value="Solicitada">Solicitada</option>
                                <option value="Otorgada">Otorgada</option>
                                <option value="Rechazada">Rechazada</option>
                                <option value="Revocada">Revocada</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosExoneracion">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-hand-holding-dollar'); ?>" aria-hidden="true"></i> Solicitudes de exoneración</h2>
                                <p id="totalExoneraciones">Consultando solicitudes...</p>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--exoneraciones">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Colegiado</th>
                                        <th scope="col">Causal</th>
                                        <th scope="col">Solicitud</th>
                                        <th scope="col">Inicio</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaExoneracionesBody">
                                    <tr>
                                        <td colspan="7" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando solicitudes...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
                <!-- FIN VISTA 1 -->

                <!-- VISTA 2: REGISTRO / GESTIÓN DE UNA SOLICITUD -->
                <div id="vistaExoneracion" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i> <span id="tituloVistaExoneracion">Nueva solicitud</span> <span class="status-badge status-badge--neutral" id="badgeEstadoExoneracion" hidden></span></h1>
                            <p id="descripcionVistaExoneracion">Registra la solicitud y verifica los documentos del Art. 78.</p>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnVolverListaExoneraciones">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver al listado</span>
                        </button>
                    </div>

                    <section class="maintenance-list-card">
                        <form id="formExoneracion" class="maintenance-form" novalidate>
                            <input type="hidden" id="exoneracionId" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioExoneracion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Colegiado</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="exoColegiado">Colegiado <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="exoColegiado" data-cs-select>
                                                <option value="">Selecciona al colegiado</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorExoColegiado" aria-live="polite"></small>
                                            <p class="maintenance-form__help">No aparecen los honorarios (no cotizan) ni los vitalicios (ya están exonerados de la cuota mensual, Art. 17).</p>
                                        </div>
                                    </div>

                                    <div id="panelVerificacionExo" class="traslado-verificacion" hidden>
                                        <h4 class="traslado-verificacion__title"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Constancia de no adeudos (verificada con los datos del sistema)</h4>
                                        <ul class="traslado-verificacion__lista" id="listaVerificacionExo"></ul>
                                    </div>
                                </div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Causal (Art. 76)</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="exoCausal">Causal <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="exoCausal" data-cs-select>
                                                <option value="">Selecciona la causal</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorExoCausal" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group" id="grupoAusenciaDesde" hidden>
                                            <label for="exoAusenciaDesde">Fuera del país desde <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="date" id="exoAusenciaDesde">
                                            <small class="maintenance-form__error" id="errorExoAusenciaDesde" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group" id="grupoAusenciaHasta" hidden>
                                            <label for="exoAusenciaHasta">Hasta (retorno previsto) <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="date" id="exoAusenciaHasta">
                                            <small class="maintenance-form__error" id="errorExoAusenciaHasta" aria-live="polite"></small>
                                            <p class="maintenance-form__help">Debe ser una ausencia de más de seis meses consecutivos.</p>
                                        </div>

                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="exoDetalle">Detalle de la causal <span id="marcaDetalleObligatorio" class="maintenance-form__required" aria-hidden="true" hidden>*</span></label>
                                            <textarea id="exoDetalle" rows="3" maxlength="500" placeholder="Describe brevemente la situación"></textarea>
                                            <small class="maintenance-form__error" id="errorExoDetalle" aria-live="polite"></small>
                                        </div>
                                    </div>
                                </div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Solicitante (Art. 77)</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="exoSolicitante">Presenta la solicitud</label>
                                            <select id="exoSolicitante" data-cs-select>
                                                <option value="Colegiado">El propio colegiado</option>
                                                <option value="Representante">Un representante acreditado</option>
                                            </select>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="exoMedio">Medio</label>
                                            <select id="exoMedio" data-cs-select>
                                                <option value="Escrito">Por escrito</option>
                                                <option value="Plataforma virtual">A través de la plataforma virtual</option>
                                            </select>
                                        </div>

                                        <div class="maintenance-form__group" id="grupoReprNombre" hidden>
                                            <label for="exoReprNombre">Nombre del representante <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="text" id="exoReprNombre" maxlength="150" autocomplete="off">
                                            <small class="maintenance-form__error" id="errorExoReprNombre" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group" id="grupoReprDocumento" hidden>
                                            <label for="exoReprDocumento">Documento del representante <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="text" id="exoReprDocumento" maxlength="30" autocomplete="off">
                                            <small class="maintenance-form__error" id="errorExoReprDocumento" aria-live="polite"></small>
                                        </div>
                                    </div>
                                </div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Documentos de la solicitud (Art. 78)</h3>
                                    <div class="traslado-documentos" id="listaDocumentosExo"></div>

                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="exoTasaRecibo">N° de recibo de la tasa</label>
                                            <input type="text" id="exoTasaRecibo" maxlength="50" autocomplete="off">
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="exoAporteRecibo">N° de recibo de la aportación mensual adelantada</label>
                                            <input type="text" id="exoAporteRecibo" maxlength="50" autocomplete="off">
                                        </div>
                                    </div>
                                </div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Resolución del Consejo Directivo Departamental (Art. 79)</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="exoResolucionNro">N° de resolución</label>
                                            <input type="text" id="exoResolucionNro" maxlength="100" placeholder="Ej: Resolución N.° 015-2026-CDD-CPL" autocomplete="off">
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="exoResolucionFecha">Fecha de la resolución</label>
                                            <input type="date" id="exoResolucionFecha">
                                            <small class="maintenance-form__error" id="errorExoResolucionFecha" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="exoFechaInicio">La exoneración rige desde</label>
                                            <input type="date" id="exoFechaInicio">
                                            <small class="maintenance-form__error" id="errorExoFechaInicio" aria-live="polite"></small>
                                            <p class="maintenance-form__help">Desde esa fecha dejan de generarse sus cuotas mensuales.</p>
                                        </div>
                                    </div>
                                    <p class="maintenance-form__help">La resolución se completa antes de otorgar la exoneración y se registra luego su publicación.</p>
                                </div>

                                <div class="maintenance-form-section" id="bloqueSeguimientoExo" hidden>
                                    <h3 class="maintenance-form-section__title">Seguimiento</h3>
                                    <ul class="traslado-seguimiento" id="listaSeguimientoExo"></ul>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer traslado-footer">
                                <div class="traslado-footer__flujo" id="accionesFlujoExo" hidden>
                                    <button type="button" class="maintenance-primary-button" id="btnOtorgarExo" hidden>
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                        <span>Otorgar</span>
                                    </button>
                                    <button type="button" class="maintenance-secondary-button" id="btnRechazarExo" hidden>
                                        <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                        <span>Rechazar</span>
                                    </button>
                                    <button type="button" class="maintenance-primary-button" id="btnPublicarExo" hidden>
                                        <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                                        <span>Registrar publicación</span>
                                    </button>
                                    <button type="button" class="maintenance-secondary-button" id="btnRevocarExo" hidden>
                                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                                        <span>Revocar (volver al régimen regular)</span>
                                    </button>
                                </div>

                                <div class="traslado-footer__guardar" id="accionesGuardarExo">
                                    <button type="button" class="maintenance-secondary-button" id="btnCancelarExo">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        <span>Cancelar</span>
                                    </button>
                                    <button type="submit" class="maintenance-primary-button" id="btnGuardarExo">
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                        <span id="textoBtnGuardarExo">Aceptar</span>
                                    </button>
                                </div>
                            </footer>
                        </form>
                    </section>
                </div>
                <!-- FIN VISTA 2 -->
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.exoneracionPermisos = {
            crear: <?= json_encode($canCreateExoneracion ?? false); ?>,
            editar: <?= json_encode($canEditExoneracion ?? false); ?>,
            eliminar: <?= json_encode($canDeleteExoneracion ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas.js') ?>"></script>
</body>
</html>
