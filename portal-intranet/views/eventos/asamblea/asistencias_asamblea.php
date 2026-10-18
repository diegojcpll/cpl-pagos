<?php
// ==============================================================================
// VISTA: Asistencias de Asamblea General
// NOTA: Permisos ($can*), $preAsamId y $asistenciaRutas los arma
//       AsistenciasAsambleaController::index(). Sin lógica de negocio aquí.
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
                    <span>Eventos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span><?= $esCeremonia ? 'Ceremonias oficiales' : 'Asamblea General'; ?></span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Asistencias</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-clipboard-check'); ?>" aria-hidden="true"></i> <?= $esCeremonia ? 'Asistencias ceremonias' : 'Asistencias asamblea'; ?></h1>
                        <p><?= $esCeremonia
                            ? 'Asistencia de los colegiados convocados a la ceremonia. "Marcar a todos" registra en bloque; al cerrar la ceremonia se generan las multas (DEUDA) por falta injustificada.'
                            : 'Asistencia de colegiados convocados. "Marcar a todos" registra en bloque; al cerrar la asamblea se generan las multas (DEUDA) por falta injustificada.'; ?></p>
                    </div>

                    <div class="maintenance-header__actions">
                        <?php if ($canGenerar): ?>
                            <button type="button" class="maintenance-primary-button" id="btnGenerarPadron" disabled>
                                <i class="fa-solid fa-users" aria-hidden="true"></i>
                                <span>Generar asistencia</span>
                            </button>
                        <?php endif; ?>

                        <?php if ($canCerrar): ?>
                            <button type="button" class="maintenance-secondary-button" id="btnCerrarAsamblea" disabled>
                                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                                <span>Cerrar y generar multas</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="maintenance-form-message asistencia-aviso" id="avisoAsistencia" role="status" aria-live="polite" hidden></div>

                <section class="admin-metrics asistencia-resumen" aria-label="Resumen de la asistencia">
                    <article class="metric-card metric-card--gray">
                        <div class="metric-card__icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
                        <div class="metric-card__data">
                            <span class="metric-card__value" id="resumenConvocados">0</span>
                            <span class="metric-card__label">Convocados</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--green">
                        <div class="metric-card__icon"><i class="fa-solid fa-user-check" aria-hidden="true"></i></div>
                        <div class="metric-card__data">
                            <span class="metric-card__value" id="resumenAsistieron">0</span>
                            <span class="metric-card__label">Asistieron</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--red">
                        <div class="metric-card__icon"><i class="fa-solid fa-user-xmark" aria-hidden="true"></i></div>
                        <div class="metric-card__data">
                            <span class="metric-card__value" id="resumenFaltas">0</span>
                            <span class="metric-card__label" id="resumenFaltasEtiqueta">Faltas</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--yellow">
                        <div class="metric-card__icon"><i class="fa-solid fa-file-circle-check" aria-hidden="true"></i></div>
                        <div class="metric-card__data">
                            <span class="metric-card__value" id="resumenJustificadas">0</span>
                            <span class="metric-card__label">Falta justif. (Fj)</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--cyan">
                        <div class="metric-card__icon"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></div>
                        <div class="metric-card__data">
                            <span class="metric-card__value" id="resumenMulta">0.00</span>
                            <span class="metric-card__label" id="resumenMultaEtiqueta">Multa estimada (S/)</span>
                        </div>
                    </article>
                </section>

                <p class="maintenance-form-message asistencia-quorum" id="panelQuorum" role="status" aria-live="polite" hidden></p>

                <section class="maintenance-filter-bar" aria-label="Evento, búsqueda y filtros de la asistencia">
                    <div class="maintenance-filter asistencia-selector">
                        <label for="selectAsambleaAsistencia"><?= $esCeremonia ? 'Ceremonia' : 'Asamblea'; ?></label>
                        <select id="selectAsambleaAsistencia" name="selectAsambleaAsistencia" data-cs-select>
                            <option value=""><?= $esCeremonia ? 'Cargando ceremonias...' : 'Cargando asambleas...'; ?></option>
                        </select>
                    </div>

                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarAsistencia">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarAsistencia" name="buscarAsistencia" placeholder="Buscar por nombre, N° colegiatura o DNI..." autocomplete="off" aria-label="Buscar en la asistencia">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarCondicionAsistencia">Condición</label>
                        <select id="filtrarCondicionAsistencia" name="filtrarCondicionAsistencia" data-cs-select>
                            <option value="">Todos</option>
                            <option value="A">Asistió</option>
                            <option value="F">Falta</option>
                            <option value="J">Falta justificada (Fj)</option>
                            <option value="T">Tardanza</option>
                            <option value="TJ">Tardanza justificada (Tf)</option>
                            <option value="multa:1">Con multa</option>
                            <option value="multa:0">Sin multa</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosAsistencia">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header asistencia-encabezado">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-clipboard-check'); ?>" aria-hidden="true"></i> <span id="tituloTablaAsistencia"><?= $esCeremonia ? 'Asistencia de la ceremonia' : 'Asistencia de la asamblea'; ?></span></h2>
                            <p id="totalAsistencia"><?= $esCeremonia ? 'Selecciona una ceremonia...' : 'Selecciona una asamblea...'; ?></p>
                        </div>

                        <div class="maintenance-list-controls">
                            <?php if ($canMarcar): ?>
                                <button type="button" class="maintenance-primary-button" id="btnMarcarTodos" title="Marcar asistencia a todos los colegiados" disabled>
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    <span>Marcar a todos</span>
                                </button>

                                <button type="button" class="maintenance-secondary-button" id="btnReiniciar" title="Reiniciar: todos quedan con falta" disabled>
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                    <span>Reiniciar</span>
                                </button>
                            <?php endif; ?>

                            <div class="maintenance-pagination" id="paginacionAsistenciaSuperior" aria-label="Paginación superior de la asistencia"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaAsistencia">Mostrar</label>
                                <select id="registrosPorPaginaAsistencia" name="registrosPorPaginaAsistencia" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--asistencia">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">
                                        <?php if ($canMarcar || $canDeleteAsis): ?>
                                            <label class="id-select">
                                                <input type="checkbox" id="checkTodasAsistencias" aria-label="Seleccionar todos los colegiados de la página">
                                                <span>ID</span>
                                            </label>
                                        <?php else: ?>
                                            ID
                                        <?php endif; ?>
                                    </th>
                                    <th scope="col">Colegiado</th>
                                    <th scope="col">N° coleg.</th>
                                    <th scope="col">Habilitación</th>
                                    <th scope="col" id="columnaCondicion" title="Condición: A = Asistió · T = Tardanza · F = Falta">
                                        <span class="cond-rg cond-rg--head" id="encabezadoCondicion"><span class="cond-slot">A</span><span class="cond-slot">T</span><span class="cond-slot">F</span></span>
                                    </th>
                                    <th scope="col" class="column-actions" id="columnaUltima">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaAsistenciaBody">
                                <tr>
                                    <td colspan="7" class="maintenance-table-empty">
                                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                        <span><?= $esCeremonia ? 'Selecciona una ceremonia para ver la asistencia.' : 'Selecciona una asamblea para ver la asistencia.'; ?></span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenAsistencia" class="maintenance-list-summary"><?= $esCeremonia ? 'Selecciona una ceremonia...' : 'Selecciona una asamblea...'; ?></span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaAsistenciaInferior">Mostrar</label>
                                <select id="registrosPorPaginaAsistenciaInferior" name="registrosPorPaginaAsistenciaInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionAsistenciaInferior" aria-label="Paginación inferior de la asistencia"></div>
                        </div>
                    </footer>
                </section>

                <!-- Modal Revisión de justificación / verificación de pago -->
                <div class="maintenance-modal" id="modalRevisionAsistencia" role="dialog" aria-modal="true" aria-labelledby="tituloModalRevisionAsistencia" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="revision-asistencia"></div>
                    <div class="maintenance-modal__dialog asistencia-modal-revision">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalRevisionAsistencia">Revisión de falta justificada</h2>
                                <p id="subtituloModalRevisionAsistencia">—</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalRevisionAsistencia" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formRevisionAsistencia" class="maintenance-form" novalidate>
                            <input type="hidden" id="revisionAsistenciaId" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeRevisionAsistencia" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form__group">
                                    <label id="etiquetaDocumentoRevision">Documento de justificación</label>
                                    <div class="asistencia-documento">
                                        <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                                        <p>Enviado desde el <strong>Buzón de trámite</strong> del colegiado.</p>
                                        <small id="pistaDocumentoRevision">Módulo de buzón de trámite pendiente — se muestra la información disponible.</small>
                                        <button type="button" class="maintenance-secondary-button" id="btnVerDocumentoRevision">
                                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                            <span id="textoBtnVerDocumentoRevision">Ver justificación</span>
                                        </button>
                                        <div class="asistencia-documento__vista" id="vistaPreviaDocumentoRevision" hidden>
                                            <p id="textoVistaPreviaRevision">El archivo adjunto llegará desde el Buzón de trámite del colegiado (módulo pendiente).</p>
                                            <p id="justificacionVistaPreviaRevision">—</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="maintenance-form__group" id="grupoDecisionRevision">
                                    <label>Resultado de la revisión</label>
                                    <div class="asistencia-decision">
                                        <button type="button" class="asistencia-decision__opcion" id="btnDecisionAprobar" data-decision="aprobar">
                                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                                            <span id="textoDecisionAprobar">Aprobar — Falta justificada (Fj)</span>
                                        </button>
                                        <button type="button" class="asistencia-decision__opcion" id="btnDecisionRechazar" data-decision="rechazar">
                                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                            <span id="textoDecisionRechazar">Rechazar — Falta (F)</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="maintenance-form__group" id="grupoObservacionRevision">
                                    <label for="observacionRevisionAsistencia" id="etiquetaObservacionRevision">Observación del revisor (opcional)</label>
                                    <input type="text" id="observacionRevisionAsistencia" name="asis_justificacion" maxlength="255" placeholder="Motivo de la aprobación o del rechazo" autocomplete="off">
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarRevisionAsistencia" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarRevisionAsistencia">
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                    <span>Guardar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>

                <!-- Modal de confirmación (generar, marcar todos, reiniciar, cerrar, quitar) -->
                <div class="maintenance-modal" id="modalConfirmarAsistencia" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmarAsistencia" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="confirmar-asistencia"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalConfirmarAsistencia">Confirmar</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalConfirmarAsistencia" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconoModalConfirmarAsistencia" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="textoModalConfirmarAsistencia">¿Continuar?</p>
                            </div>

                            <div class="maintenance-form-message" id="mensajeConfirmarAsistencia" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarConfirmarAsistencia" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnAceptarConfirmarAsistencia">
                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                <span id="textoBtnAceptarConfirmarAsistencia">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.familiaConvocatoria = <?= json_encode($esCeremonia ? 'ceremonia' : 'asamblea'); ?>;
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.asistenciaAsambleaPermissions = {
            canGenerate: <?= json_encode($canGenerar ?? false); ?>,
            canMark: <?= json_encode($canMarcar ?? false); ?>,
            canEdit: <?= json_encode($canEditAsis ?? false); ?>,
            canClose: <?= json_encode($canCerrar ?? false); ?>,
            canDelete: <?= json_encode($canDeleteAsis ?? false); ?>
        };
        window.asistenciaAsambleaPreset = <?= json_encode($preAsamId ?? 0); ?>;
        window.asistenciaRutas = <?= json_encode($asistenciaRutas ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/shared/maintenance-pagination.js') ?>"></script>
    <script src="<?= asset('/assets/js/eventos/asamblea/asistencias_asamblea.js') ?>"></script>
</body>
</html>
