<?php
// ==============================================================================
// VISTA: Trazabilidad de expedientes
// NOTA: Configuración y validación de permisos manejados por TrazabilidadExpedientesController.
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
                    <span>Incorporación</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Trazabilidad de expedientes</span>
                </nav>

                <!-- VISTA 1: LISTADO DE EXPEDIENTES -->
                <div id="vistaListaExpedientes">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-timeline'); ?>" aria-hidden="true"></i> Trazabilidad de expedientes</h1>
                            <p>Consulta las etapas procesales por las que pasa cada expediente de colegiatura (Art. 8, 19 y 20 del Estatuto).</p>
                        </div>
                    </div>

                    <section class="maintenance-filter-bar">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarExpediente">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarExpediente" placeholder="Buscar por Nº de expediente o postulante..." autocomplete="off">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtroEstadoExpediente">Estado</label>
                            <select id="filtroEstadoExpediente" name="filtroEstadoExpediente" data-cs-select>
                                <option value="">Todos los estados</option>
                                <option value="Pendiente">Pendiente</option>
                                <option value="En revisión">En revisión</option>
                                <option value="Observados">Observados</option>
                                <option value="Aprobados">Aprobados</option>
                                <option value="Derivado">Derivado</option>
                                <option value="Rechazados">Rechazados</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosExpediente">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-timeline'); ?>" aria-hidden="true"></i> Expedientes registrados</h2>
                                <p id="totalExpedientes">Consultando expedientes...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionExpedientesSuperior" aria-label="Paginación superior de expedientes"></div>

                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaExpedientes">Mostrar</label>
                                    <select id="registrosPorPaginaExpedientes" name="registrosPorPaginaExpedientes" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--trazabilidad-expedientes">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Postulante</th>
                                        <th scope="col">Nº de expediente</th>
                                        <th scope="col">Fecha de ingreso</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col">Días en trámite</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaExpedientesBody">
                                    <tr>
                                        <td colspan="7" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando expedientes...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenExpedientes" class="maintenance-list-summary">Cargando registros...</span>

                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaExpedientesInferior">Mostrar</label>
                                    <select id="registrosPorPaginaExpedientesInferior" name="registrosPorPaginaExpedientesInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>

                                <div class="maintenance-pagination" id="paginacionExpedientesInferior" aria-label="Paginación inferior de expedientes"></div>
                            </div>
                        </footer>
                    </section>
                </div>
                <!-- FIN VISTA 1 -->

                <!-- VISTA 2: DETALLE DE TRAZABILIDAD -->
                <div id="vistaDetalleExpediente" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1 id="tituloDetalleExpediente"><i class="fa-solid <?= e($moduleIcon ?? 'fa-timeline'); ?>" aria-hidden="true"></i> Expediente</h1>
                            <p id="subtituloDetalleExpediente">Postulante: -</p>
                        </div>
                        <div class="maintenance-header__actions">
                            <?php if (!empty($canRegistrarEtapa)): ?>
                            <button type="button" class="maintenance-primary-button" id="btnAbrirRegistrarEtapa">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Registrar etapa</span>
                            </button>
                            <?php endif; ?>
                            <button type="button" class="maintenance-secondary-button" id="btnVolverListaExpedientes">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </div>

                    <div class="timeline-tracker-card">
                        <ol class="timeline-tracker" id="lineaTiempoProcesal"></ol>
                    </div>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Historial de etapas procesales</h2>
                                <p>Trazabilidad cronológica de las revisiones y dictámenes del expediente.</p>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--trazabilidad-historial">
                                <thead>
                                    <tr>
                                        <th scope="col">Etapa</th>
                                        <th scope="col">Fecha / hora</th>
                                        <th scope="col">Responsable</th>
                                        <th scope="col">Acción realizada</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Documento</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaTrazabilidadBody">
                                    <tr>
                                        <td colspan="6" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando etapas procesales...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
                <!-- FIN VISTA 2 -->
            </main>
        </section>
    </div>

    <?php if (!empty($canRegistrarEtapa)): ?>
    <!-- Modal: Registrar etapa procesal -->
    <div class="maintenance-modal" id="modalRegistrarEtapa" role="dialog" aria-modal="true" aria-labelledby="tituloModalRegistrarEtapa" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="registrar-etapa"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalRegistrarEtapa">Registrar etapa procesal</h2>
                    <p id="subtituloModalRegistrarEtapa">Deja constancia del avance real del expediente.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalRegistrarEtapa" aria-label="Cerrar formulario">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form id="formRegistrarEtapa" class="maintenance-form" novalidate>
                <input type="hidden" id="etapaTcId" value="">

                <div class="maintenance-modal__body">
                    <div id="mensajeFormularioEtapa" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="maintenance-form__grid maintenance-form__grid--3">
                        <div class="maintenance-form__group">
                            <label for="etapaNombre">Etapa procesal <span class="maintenance-form__required">*</span></label>
                            <select id="etapaNombre" name="tce_etapa" required data-cs-select>
                                <option value="">Selecciona la etapa</option>
                                <option value="Mesa de Partes">Mesa de Partes</option>
                                <option value="Comisión Calificadora">Comisión Calificadora</option>
                                <option value="Notificación">Notificación</option>
                                <option value="Dictamen Final">Dictamen Final</option>
                                <option value="Derivación al Consejo Nacional">Derivación al Consejo Nacional</option>
                            </select>
                            <small class="maintenance-form__error" id="errorEtapaNombre" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="etapaEstado">Estado de la etapa <span class="maintenance-form__required">*</span></label>
                            <select id="etapaEstado" name="tce_estado_etapa" required data-cs-select>
                                <option value="Completado">Completado</option>
                                <option value="En trámite">En trámite</option>
                                <option value="Observado">Observado</option>
                            </select>
                            <small class="maintenance-form__error" id="errorEtapaEstado" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="etapaFechaHora">Fecha y hora <span class="maintenance-form__required">*</span></label>
                            <input type="datetime-local" id="etapaFechaHora" name="tce_fecha_hora" required>
                            <small class="maintenance-form__error" id="errorEtapaFechaHora" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="etapaResponsable">Responsable <span class="maintenance-form__required">*</span></label>
                            <input type="text" id="etapaResponsable" name="tce_responsable" maxlength="150" placeholder="Ej: Secretaría General" autocomplete="off" required>
                            <small class="maintenance-form__error" id="errorEtapaResponsable" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="etapaDocumento">Documento (opcional)</label>
                            <input type="text" id="etapaDocumento" name="tce_documento" maxlength="255" placeholder="Ej: Resolución decanal Nº 045-2026" autocomplete="off">
                            <small class="maintenance-form__error" id="errorEtapaDocumento" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="etapaArchivoUrl">Enlace del documento (opcional)</label>
                            <input type="url" id="etapaArchivoUrl" name="tce_archivo_url" maxlength="255" placeholder="https://..." autocomplete="off">
                            <small class="maintenance-form__error" id="errorEtapaArchivoUrl" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group maintenance-form__group--full">
                            <label for="etapaAccion">Acción realizada <span class="maintenance-form__required">*</span></label>
                            <textarea id="etapaAccion" name="tce_accion" rows="3" maxlength="2000" placeholder="Describe el trámite realizado en esta etapa" required></textarea>
                            <small class="maintenance-form__error" id="errorEtapaAccion" aria-live="polite"></small>
                        </div>
                    </div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarEtapa">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarEtapa">
                        <i class="fa-solid fa-check" id="iconoBtnGuardarEtapa" aria-hidden="true"></i>
                        <span id="textoBtnGuardarEtapa">Aceptar</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.trazabilidadPermissions = {
            canRegistrarEtapa: <?= json_encode(!empty($canRegistrarEtapa)); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/incorporacion/trazabilidad_expedientes.js') ?>"></script>
</body>
</html>
