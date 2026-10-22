<?php
// ==============================================================================
// VISTA: Mesa de Partes
// NOTA: Configuración y validación de permisos manejados por MesaPartesController.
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
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Gestión operativa</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Mesa de partes</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-inbox'); ?>" aria-hidden="true"></i> Mesa de partes</h1>
                        <p>Gestiona las solicitudes recibidas desde el portal público.</p>
                    </div>
                </div>

                <!-- Indicadores -->
                <section class="mesa-stats admin-metrics" aria-label="Indicadores de mesa de partes">
                    <button type="button" class="metric-card metric-card--orange metric-card--clickable mesa-stat-card is-active" data-tipo="">
                        <div class="metric-card__icon mesa-stat-card__icon mesa-stat-card__icon--total">
                            <i class="fa-solid fa-inbox" aria-hidden="true"></i>
                        </div>
                        <div class="metric-card__data mesa-stat-card__content">
                            <strong class="metric-card__value" id="mesaStatTotal">0</strong>
                            <span class="metric-card__label">Total solicitudes</span>
                        </div>
                    </button>

                    <button type="button" class="metric-card metric-card--green metric-card--clickable mesa-stat-card" data-tipo="Natural">
                        <div class="metric-card__icon mesa-stat-card__icon mesa-stat-card__icon--natural">
                            <i class="fa-solid fa-user" aria-hidden="true"></i>
                        </div>
                        <div class="metric-card__data mesa-stat-card__content">
                            <strong class="metric-card__value" id="mesaStatNaturales">0</strong>
                            <span class="metric-card__label">Persona natural</span>
                        </div>
                    </button>

                    <button type="button" class="metric-card metric-card--red metric-card--clickable mesa-stat-card" data-tipo="Juridica">
                        <div class="metric-card__icon mesa-stat-card__icon mesa-stat-card__icon--juridica">
                            <i class="fa-solid fa-building" aria-hidden="true"></i>
                        </div>
                        <div class="metric-card__data mesa-stat-card__content">
                            <strong class="metric-card__value" id="mesaStatJuridicas">0</strong>
                            <span class="metric-card__label">Persona jurídica</span>
                        </div>
                    </button>
                </section>

                <!-- Filtros -->
                <section class="maintenance-filter-bar" aria-label="Búsqueda de mesa de partes">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="mesaSearch">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="mesaSearch" placeholder="Buscar por ID, solicitante, tipo persona, asunto o estado..." autocomplete="off" aria-label="Buscar solicitudes">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="mesaFiltroTipo">Tipo</label>
                        <select id="mesaFiltroTipo" name="mesaFiltroTipo" data-cs-select>
                            <option value="">Todos los tipos</option>
                            <option value="Natural">Natural</option>
                            <option value="Juridica">Jurídica</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosMesa">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <!-- Listado -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-inbox'); ?>" aria-hidden="true"></i> Solicitudes registradas</h2>
                            <p id="totalMesaPartes">Consultando solicitudes...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionMesaPartesSuperior" aria-label="Paginación superior de mesa de partes"></div>
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaMesaPartes">Mostrar</label>
                                <select id="registrosPorPaginaMesaPartes" name="registrosPorPaginaMesaPartes" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--mesa-partes">
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Solicitante</th>
                                    <th scope="col">Asunto</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Fecha límite</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaMesaPartesBody">
                                <tr>
                                    <td colspan="6" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando solicitudes...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenMesaPartes" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaMesaPartesInferior">Mostrar</label>
                                <select id="registrosPorPaginaMesaPartesInferior" name="registrosPorPaginaMesaPartesInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                            <div class="maintenance-pagination" id="paginacionMesaPartesInferior" aria-label="Paginación inferior de mesa de partes"></div>
                        </div>
                    </footer>
                </section>

            </main>
        </section>
    </div>

    <!-- Modales -->
    <div class="maintenance-modal" id="modalVerMesaParte" role="dialog" aria-modal="true" aria-labelledby="tituloModalVerMesaParte" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="ver-mesa-parte"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalVerMesaParte">Detalle de mesa de partes</h2>
                    <p>Información completa de la solicitud recibida.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalVerMesaParte" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-detail-grid">
                    <div class="maintenance-detail-field"><p>ID</p><p id="verMesaId">-</p></div>
                    <div class="maintenance-detail-field"><p>Tipo persona</p><p id="verMesaTipoPersona">-</p></div>
                    <div class="maintenance-detail-field"><p>Solicitante</p><p id="verMesaSolicitante">-</p></div>
                    <div class="maintenance-detail-field"><p>Doc. identidad</p><p id="verMesaDocumento">-</p></div>
                    <div class="maintenance-detail-field"><p>Condición en el Colegio</p><p id="verMesaColegiado">-</p></div>
                    <div class="maintenance-detail-field"><p>Correo</p><p id="verMesaCorreo">-</p></div>
                    <div class="maintenance-detail-field"><p>Teléfono</p><p id="verMesaTelefono">-</p></div>
                    <div class="maintenance-detail-field"><p>Dirección</p><p id="verMesaDireccion">-</p></div>
                    <div class="maintenance-detail-field"><p>Asunto</p><p id="verMesaAsunto">-</p></div>
                    <div class="maintenance-detail-field"><p>Estado</p><p id="verMesaEstado">-</p></div>
                    <div class="maintenance-detail-field"><p>Fecha límite</p><p id="verMesaFechaLimite">-</p></div>
                    <div class="maintenance-detail-field"><p>Observación</p><p id="verMesaObservacion">-</p></div>
                </div>
                <div>
                    <p class="maintenance-detail-label">Mensaje</p>
                    <p id="verMesaMensaje">Sin mensaje.</p>
                </div>
                <div>
                    <p class="maintenance-detail-label">Archivos adjuntos PDF</p>
                    <div id="verMesaPdfContent" class="mesa-pdf-box">
                        <p class="maintenance-detail-label">No hay archivo PDF adjunto.</p>
                    </div>
                </div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCerrarVerMesaParte">Cerrar</button>
            </footer>
        </div>
    </div>

    <!-- Modal Gestionar -->
    <div class="maintenance-modal" id="modalGestionarMesaParte" role="dialog" aria-modal="true" aria-labelledby="tituloModalGestionarMesaParte" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="gestionar-mesa-parte"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalGestionarMesaParte">Gestionar solicitud</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalGestionarMesaParte" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <p class="maintenance-confirmation-message" id="descripcionModalGestionarMesaParte">Confirma la acción seleccionada.</p>
                <div class="maintenance-form__group" id="campoAreaDestinoMesa" hidden>
                    <label for="gestionarMesaAreaDestino">Área destino</label>
                    <select id="gestionarMesaAreaDestino" data-cs-select>
                        <option value="">Seleccione un área</option>
                        <option value="Decanato">Decanato</option>
                        <option value="Secretaría">Secretaría</option>
                        <option value="Administración">Administración</option>
                        <option value="Tesorería">Tesorería</option>
                        <option value="Asesoría Legal">Asesoría Legal</option>
                        <option value="Mesa de Partes">Mesa de Partes</option>
                    </select>
                </div>
                <div class="maintenance-form__group">
                    <label for="gestionarMesaObservacion">Observación / comentario</label>
                    <textarea id="gestionarMesaObservacion" rows="4" placeholder="Escriba una observación o comentario..."></textarea>
                </div>
                <div class="maintenance-form-message" id="mensajeGestionarMesaParte" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarGestionarMesaParte" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarGestionarMesaParte">
                    <span id="textoBtnConfirmarGestionarMesaParte">Confirmar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarMesaParte" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarMesaParte" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-mesa-parte"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarMesaParte">Eliminar solicitud</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarMesaParte" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarMesaParte">¿Deseas eliminar esta solicitud?</p>
                    <p class="maintenance-confirmation-help">Esta acción eliminará permanentemente el registro y todos sus documentos adjuntos subidos al servidor.</p>
                </div>
                <div class="maintenance-form-message" id="mensajeEliminarMesaParte" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarMesaParte" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarMesaParte">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    Eliminar
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.__PERMISOS_MESA_PARTES = {
            view: true,
            review: <?= json_encode($canReviewMesaPartes ?? false); ?>,
            accept: <?= json_encode($canAcceptMesaPartes ?? false); ?>,
            observe: <?= json_encode($canObserveMesaPartes ?? false); ?>,
            reject: <?= json_encode($canRejectMesaPartes ?? false); ?>,
            derive: <?= json_encode($canDeriveMesaPartes ?? false); ?>,
            delete: <?= json_encode($canDeleteMesaPartes ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/gestion_operativa/mesa_partes.js') ?>"></script>
</body>
</html>