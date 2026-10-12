<?php
// ==============================================================================
// VISTA: Miembros Vitalicios
// NOTA: Configuración y validación de permisos manejados por MiembrosVitaliciosController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Miembros vitalicios</span>
                </nav>

                <!-- VISTA 1: LISTADO DE MIEMBROS VITALICIOS -->
                <div id="vistaListaMiembrosVitalicios">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-award'); ?>" aria-hidden="true"></i> Miembros vitalicios</h1>
                            <p>
                                Colegiados que ya son <strong>Vitalicio</strong> o que ya cumplen los 70 años
                                exigidos por el Art. 17° del Estatuto para solicitarlo (además de estar al
                                día en las cotizaciones). Los demás colegiados no aparecen aquí todavía.
                            </p>
                        </div>
                    </div>

                    <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de colegiados">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarColegiado">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarColegiado" name="buscarColegiado" placeholder="Buscar por nombre o DNI..." autocomplete="off" aria-label="Buscar colegiados">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarEstadoColegiado">Estado</label>
                            <select id="filtrarEstadoColegiado" name="filtrarEstadoColegiado" data-cs-select>
                                <option value="">Todos los estados</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>

                        <?php if ($canExportColegiado): ?>
                            <button type="button" class="maintenance-secondary-button" id="btnExportarColegiados">
                                <i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i>
                                <span>Exportar</span>
                            </button>
                        <?php endif; ?>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-award'); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
                                <p id="totalColegiados">Consultando colegiados...</p>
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
                            <table class="maintenance-data-table maintenance-data-table--miembros-vitalicios">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Colegiado</th>
                                        <th scope="col">DNI</th>
                                        <th scope="col">Edad</th>
                                        <th scope="col">Estado</th>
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
                </div>
                <!-- FIN VISTA 1 -->

                <!-- MODAL: VER (ficha de solo lectura) -->
                <div class="maintenance-modal" id="modalVerColegiado" role="dialog" aria-modal="true" aria-labelledby="tituloModalVerColegiado" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="ver-colegiado"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalVerColegiado">Ficha del colegiado</h2>
                                <p id="descripcionModalVerColegiado">Información registrada en el sistema.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalVerColegiado" aria-label="Cerrar" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>
                        <div class="maintenance-modal__body">
                            <dl class="maintenance-detail-grid" id="verColegiadoContenido"></dl>
                        </div>
                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCerrarVerColegiado2">Cerrar</button>
                        </footer>
                    </div>
                </div>

                <?php if ($canEditColegiado): ?>
                    <!-- VISTA 2: REVISAR SOLICITUD DE MIEMBRO VITALICIO -->
                    <div id="vistaFormularioMiembroVitalicio" hidden>
                        <div class="maintenance-header">
                            <div class="maintenance-header__content">
                                <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-award'); ?>" aria-hidden="true"></i> Solicitud de Miembro Vitalicio</h1>
                                <p id="descripcionModalEditarColegiado">Revisa el requisito del Art. 17° del Estatuto y aprueba o rechaza la solicitud.</p>
                            </div>
                            <div class="maintenance-header__actions">
                                <button type="button" class="maintenance-secondary-button" id="btnVolverListaMiembroVitalicio">
                                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                    <span>Volver al listado</span>
                                </button>
                            </div>
                        </div>

                        <section class="maintenance-list-card">
                            <div class="maintenance-form">
                                <input type="hidden" id="editarColegiadoId" value="">
                                <input type="hidden" id="editarColegiadoDocumentoRutaRelativa" value="">
                                <input type="hidden" id="editarColegiadoDocumentoNombre" value="">

                                <div class="maintenance-modal__body">
                                    <div id="mensajeFormularioColegiado" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                    <div class="maintenance-form__group">
                                        <label>Colegiado</label>
                                        <p class="maintenance-form__static" id="editarColegiadoNombreDni"></p>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="editarColegiadoFechaNacimiento">Fecha de nacimiento</label>
                                        <input type="date" id="editarColegiadoFechaNacimiento" name="per_fecha_nacimiento">
                                        <small class="maintenance-form__help" id="ayudaEdadColegiado"></small>
                                        <small class="maintenance-form__error" id="errorEditarColegiadoFechaNacimiento" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-requisitos" id="bloqueRequisitosVitalicio">
                                        <p class="maintenance-requisitos__titulo">
                                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i> Requisitos del Art. 17° del Estatuto
                                        </p>
                                        <ul class="maintenance-requisitos__lista" id="listaRequisitosVitalicio"></ul>
                                    </div>

                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="editarColegiadoDocumentoInput">Documento presentado</label>
                                            <div class="maintenance-document-field">
                                                <a href="#" id="enlaceDocumentoColegiado" class="maintenance-document-field__link" target="_blank" rel="noopener" hidden>
                                                    <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                                                    <span id="nombreDocumentoColegiado"></span>
                                                </a>
                                                <p class="maintenance-form__help" id="sinDocumentoColegiado">Aún no se ha adjuntado ningún documento.</p>
                                                <label for="editarColegiadoDocumentoInput" class="maintenance-secondary-button maintenance-document-field__upload">
                                                    <i class="fa-solid fa-upload" aria-hidden="true"></i>
                                                    <span id="textoSubirDocumentoColegiado">Adjuntar documento</span>
                                                </label>
                                                <input type="file" id="editarColegiadoDocumentoInput" accept=".pdf,.jpg,.jpeg,.png" class="maintenance-document-field__input">
                                            </div>
                                            <small class="maintenance-form__help">PDF, JPG o PNG, máx. 8MB.</small>
                                            <small class="maintenance-form__error" id="errorEditarColegiadoDocumento" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label>Estado</label>
                                            <p><span class="status-badge" id="badgeEstadoSolicitudColegiado"></span></p>
                                            <small class="maintenance-form__help">Se actualiza al aprobar o rechazar, abajo.</small>
                                        </div>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="editarColegiadoObservacion">Descripción / Observación</label>
                                        <textarea id="editarColegiadoObservacion" name="observacion" rows="3" maxlength="500" placeholder="Detalle de la revisión, motivo del rechazo, condiciones, etc."></textarea>
                                        <small class="maintenance-form__error" id="errorEditarColegiadoObservacion" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-form__grid maintenance-form__grid--3">
                                        <div class="maintenance-form__group">
                                            <label for="editarColegiadoDocumentoAprobacion">Documento de aprobación</label>
                                            <input type="text" id="editarColegiadoDocumentoAprobacion" name="documento_aprobacion" maxlength="150" placeholder="Ej: Art. 17° - R.C.D.N. 045-2026-CPP" autocomplete="off">
                                            <small class="maintenance-form__help">Artículo del Estatuto y/o N.° de resolución que sustenta la decisión.</small>
                                            <small class="maintenance-form__error" id="errorEditarColegiadoDocumentoAprobacion" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="editarColegiadoFechaResolucion">Fecha</label>
                                            <input type="date" id="editarColegiadoFechaResolucion" name="fecha_resolucion">
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="editarColegiadoAprobadoPor">Aprobado por</label>
                                            <select id="editarColegiadoAprobadoPor" name="aprobado_por" data-cs-select>
                                                <option value="">Selecciona un órgano</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorEditarColegiadoAprobadoPor" aria-live="polite"></small>
                                        </div>
                                    </div>
                                </div>

                                <footer class="maintenance-modal__footer">
                                    <button type="button" class="maintenance-secondary-button" id="btnCancelarEditarColegiado" title="Cancelar">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        <span>Cancelar</span>
                                    </button>
                                    <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnRechazarSolicitudColegiado">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        <span>Rechazar</span>
                                    </button>
                                    <button type="button" class="maintenance-primary-button" id="btnAprobarSolicitudColegiado">
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                        <span id="textoBtnAprobarColegiado">Aprobar</span>
                                    </button>
                                </footer>
                            </div>
                        </section>
                    </div>
                <?php endif; ?>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.miembrosVitaliciosPermissions = {
            canEdit: <?= json_encode($canEditColegiado ?? false); ?>,
            canExport: <?= json_encode($canExportColegiado ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/miembrosVitalicios/miembros_vitalicios.js') ?>"></script>
</body>
</html>