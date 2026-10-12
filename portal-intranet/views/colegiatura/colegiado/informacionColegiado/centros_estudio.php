<?php
// ==============================================================================
// VISTA: Centros de Estudios
// NOTA: Configuración y validación de permisos manejados por CentroEstudioController.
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
                    <span>Información del colegiado</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Centros de estudios</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-building-columns'); ?>" aria-hidden="true"></i> Centros de estudios</h1>
                        <p>Administra las universidades e instituciones de procedencia académica.</p>
                    </div>

                    <?php if ($canCreateCentroEstudio): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoCentroEstudio">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo centro de estudio</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Filtros -->
                <section class="maintenance-filter-bar">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarCentroEstudio">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarCentroEstudio" placeholder="Buscar por nombre o ubicación..." autocomplete="off">
                        </div>
                    </div>
                    <div class="maintenance-filter">
                        <label for="filtrarEstadoCentroEstudio">Estado</label>
                        <select id="filtrarEstadoCentroEstudio" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosCentroEstudio">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <!-- Listado -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-building-columns'); ?>" aria-hidden="true"></i> Centros de estudio registrados</h2>
                            <p id="totalCentrosEstudio">Consultando registros...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionCentrosSuperior" aria-label="Paginación superior de centros de estudio"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaCentros">Mostrar</label>
                                <select id="registrosPorPaginaCentros" name="registrosPorPaginaCentros" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--centros-estudio">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Nombre de la institución</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Dep. / Provincia</th>
                                    <th scope="col">Gestión</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaCentrosEstudioBody">
                                <tr>
                                    <td colspan="7" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando centros de estudio...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenCentrosEstudio" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaCentrosInferior">Mostrar</label>
                                <select id="registrosPorPaginaCentrosInferior" name="registrosPorPaginaCentrosInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionCentrosInferior" aria-label="Paginación inferior de centros de estudio"></div>
                        </div>
                    </footer>
                </section>
            </main>
        </section>
    </div>

    <!-- Modal Formulario -->
    <div class="maintenance-modal" id="modalCentroEstudio" role="dialog" aria-modal="true" aria-labelledby="tituloModalCentroEstudio" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="centro-estudio"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalCentroEstudio">Nuevo centro de estudio</h2>
                    <p id="descripcionModalCentroEstudio">Completa los datos de la institución educativa.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalCentroEstudio" aria-label="Cerrar formulario">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form id="formCentroEstudio" class="maintenance-form" novalidate>
                <input type="hidden" id="modoFormularioCentroEstudio" value="crear">
                <input type="hidden" id="centroEstudioId" value="">

                <div class="maintenance-modal__body">
                    <div id="mensajeFormularioCentroEstudio" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="maintenance-form__group">
                        <label for="centroEstudioNombre">Nombre de la institución <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="centroEstudioNombre" name="ceu_nombre" maxlength="255" placeholder="Ej: Universidad Nacional Mayor de San Marcos" autocomplete="off" required>
                        <small class="maintenance-form__error" id="errorCentroEstudioNombre" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="centroEstudioTipo">Tipo de centro <span class="maintenance-form__required">*</span></label>
                        <select id="centroEstudioTipo" name="ceu_tipo" required data-cs-select>
                            <option value="Universidad">Universidad</option>
                            <option value="Escuela de Posgrado">Escuela de Posgrado</option>
                            <option value="Instituto">Instituto</option>
                        </select>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="centroEstudioGestion">Tipo de gestión <span class="maintenance-form__required">*</span></label>
                        <select id="centroEstudioGestion" name="ceu_tipo_gestion" required data-cs-select>
                            <option value="Pública">Pública</option>
                            <option value="Privada">Privada</option>
                        </select>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="centroEstudioDepProv">Departamento / Provincia <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="centroEstudioDepProv" name="ceu_dep_prov" maxlength="255" placeholder="Ej: Lambayeque/Chiclayo" autocomplete="off" required>
                        <small class="maintenance-form__error" id="errorCentroEstudioDepProv" aria-live="polite"></small>
                    </div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarCentroEstudio">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarCentroEstudio">
                        <i class="fa-solid fa-check" id="iconoBtnGuardarCentroEstudio" aria-hidden="true"></i>
                        <span id="textoBtnGuardarCentroEstudio">Aceptar</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Modal Cambiar Estado -->
    <div class="maintenance-modal" id="modalEstadoCentroEstudio" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoCentroEstudio" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="estado-centro-estudio"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEstadoCentroEstudio">Cambiar estado</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoCentroEstudio" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon" id="iconoModalEstadoCentroEstudio">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEstadoCentroEstudio">
                        ¿Deseas cambiar el estado de este centro de estudio?
                    </p>
                </div>
                <input type="hidden" id="centroEstudioEstadoId" value="">
                <div class="maintenance-form-message" id="mensajeEstadoCentroEstudio" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoCentroEstudio" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoCentroEstudio">
                    <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEstadoCentroEstudio">Confirmar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarCentroEstudio" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarCentroEstudio" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-centro-estudio"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarCentroEstudio">Eliminar centro de estudio</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarCentroEstudio" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarCentroEstudio">
                        ¿Deseas eliminar permanentemente este centro de estudio?
                    </p>
                    <p class="maintenance-confirmation-help">
                        La operación solo se realizará si no está asignado a ninguna formación académica. Esta acción no se puede deshacer.
                    </p>
                </div>
                <input type="hidden" id="centroEstudioEliminarId" value="">
                <div class="maintenance-form-message" id="mensajeEliminarCentroEstudio" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarCentroEstudio" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarCentroEstudio">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEliminarCentroEstudio">Eliminar</span>
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.centrosEstudioPermissions = {
            canCreate: <?= json_encode($canCreateCentroEstudio ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/informacionColegiado/centros_estudio.js') ?>"></script>
</body>
</html>