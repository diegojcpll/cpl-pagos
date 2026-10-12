<?php
// ==============================================================================
// VISTA: Comisiones
// NOTA: Configuración y validación de permisos manejados por ComisionController.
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
                    <span>Contenido</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Comisiones</span>
                </nav>

                <!-- VISTA 1: LISTADO DE COMISIONES -->
                <div id="vistaListaComisiones">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-rectangle-list'); ?>" aria-hidden="true"></i> Comisiones</h1>
                            <p>Gestiona las comisiones institucionales del CPL: título, responsable, descripción y funciones.</p>
                        </div>

                        <?php if ($canCreateComision): ?>
                            <button type="button" class="maintenance-primary-button" id="btnNuevaComision">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Nueva comisión</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- Filtros -->
                    <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de comisiones">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarComision">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarComision" placeholder="Buscar comisión..." autocomplete="off" aria-label="Buscar comisiones">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarEstadoComision">Estado</label>
                            <select id="filtrarEstadoComision" name="filtrarEstadoComision" data-cs-select>
                                <option value="">Todos los estados</option>
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosComision">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <!-- Listado -->
                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-rectangle-list'); ?>" aria-hidden="true"></i> Comisiones registradas</h2>
                                <p id="totalComisiones">Consultando comisiones...</p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionComisionesSuperior" aria-label="Paginación superior de comisiones"></div>
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaComisiones">Mostrar</label>
                                    <select id="registrosPorPaginaComisiones" name="registrosPorPaginaComisiones" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--comisiones">
                                <thead>
                                    <tr>
                                        <th scope="col">Icono</th>
                                        <th scope="col">Comisión</th>
                                        <th scope="col">Responsable</th>
                                        <th scope="col">Funciones</th>
                                        <th scope="col">Orden</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaComisionesBody">
                                    <tr>
                                        <td colspan="7" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando comisiones...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenComisiones" class="maintenance-list-summary">Cargando registros...</span>
                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaComisionesInferior">Mostrar</label>
                                    <select id="registrosPorPaginaComisionesInferior" name="registrosPorPaginaComisionesInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                                <div class="maintenance-pagination" id="paginacionComisionesInferior" aria-label="Paginación inferior de comisiones"></div>
                            </div>
                        </footer>
                    </section>
                </div>
                <!-- FIN VISTA 1 -->

                <!-- VISTA 2: FORMULARIO DE COMISIÓN -->
                <div id="vistaFormularioComision" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1 id="tituloModalComision">Nueva comisión</h1>
                            <p id="descripcionModalComision">Completa los datos de la comisión institucional.</p>
                        </div>
                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverListaComision">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                        <form id="formComision" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioComision" value="crear">
                            <input type="hidden" id="comisionId" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioComision" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="com-icon-titulo-row">
                                    <div class="maintenance-form__group">
                                        <label for="comisionIconoInput">Icono <span class="com-label-opt">(opcional)</span></label>
                                        <div class="com-icon-upload" id="comisionIconoWrap">
                                            <input type="file" id="comisionIconoInput" accept="image/*,.svg" hidden>
                                            <div id="comisionIconoPreview" class="com-icon-placeholder">
                                                <i class="fa-regular fa-image" aria-hidden="true"></i>
                                                <span>Subir icono</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="maintenance-form__group com-icon-titulo-row__campo">
                                        <label for="comisionTitulo">Título de la comisión <span class="maintenance-form__required">*</span></label>
                                        <input type="text" id="comisionTitulo" name="com_titulo" maxlength="255" placeholder="Ej: Comisión de Ética y Defensa Profesional" autocomplete="off" required>
                                        <small class="maintenance-form__error" id="errorComisionTitulo" aria-live="polite"></small>
                                    </div>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="comisionResponsable">Responsable</label>
                                        <input type="text" id="comisionResponsable" name="com_responsable" maxlength="255" placeholder="Ej: Mg. Juan Pérez Ríos" autocomplete="off">
                                    </div>
                                    <div class="maintenance-form__group">
                                        <label for="comisionOrden">Orden de visualización</label>
                                        <input type="number" id="comisionOrden" name="com_orden" value="1" min="1">
                                    </div>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="comisionDescripcion">Descripción general</label>
                                    <textarea id="comisionDescripcion" name="com_descripcion" rows="3" maxlength="1000" placeholder="Ej: Supervisa principios éticos, buenas prácticas periodísticas..."></textarea>
                                </div>

                                <div class="maintenance-form__group">
                                    <div class="maintenance-form__checkbox">
                                        <input type="checkbox" id="comisionActiva" checked>
                                        <label for="comisionActiva">Comisión activa (visible públicamente)</label>
                                    </div>
                                </div>

                                <div class="maintenance-form__group">
                                    <div class="com-funciones-header">
                                        <div>
                                            <label>Funciones principales</label>
                                            <p class="maintenance-form__help">Agrega cada función como un ítem de lista.</p>
                                        </div>
                                        <button type="button" id="btnAgregarFuncion" class="com-link-btn">
                                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                            Agregar función
                                        </button>
                                    </div>
                                    <div id="comisionFuncionesLista"></div>
                                    <p id="comisionFuncionesVacio" class="maintenance-form__help">Aún no hay funciones. Haz clic en "Agregar función".</p>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarComision" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarComision" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarComision" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarComision">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </section>
                </div>
                <!-- FIN VISTA 2 -->

            </main>
        </section>
    </div>

    <!-- Modales adicionales de interacción -->
    <div class="maintenance-modal" id="modalEstadoComision" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoComision" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="estado-comision"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEstadoComision">Cambiar estado</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoComision" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon" id="iconoModalEstadoComision">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEstadoComision">
                        ¿Deseas cambiar el estado de esta comisión?
                    </p>
                </div>
                <input type="hidden" id="comisionEstadoId" value="">
                <div class="maintenance-form-message" id="mensajeEstadoComision" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoComision" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoComision">
                    <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEstadoComision">Confirmar</span>
                </button>
            </footer>
        </div>
    </div>

    <div class="maintenance-modal" id="modalEliminarComision" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarComision" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-comision"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarComision">Eliminar comisión</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarComision" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarComision">¿Deseas eliminar esta comisión?</p>
                    <p class="maintenance-confirmation-help">Esta acción eliminará también todas las funciones asociadas y no se puede deshacer.</p>
                </div>
                <input type="hidden" id="comisionEliminarId" value="">
                <div class="maintenance-form-message" id="mensajeEliminarComision" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarComision" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarComision">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEliminarComision">Eliminar</span>
                </button>
            </footer>
        </div>
    </div>

    <div class="maintenance-modal" id="modalVerComision" role="dialog" aria-modal="true" aria-labelledby="tituloModalVerComision" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="ver-comision"></div>
        <div class="maintenance-modal__dialog">
            <header class="maintenance-modal__header">
                <div class="com-ver-header">
                    <div id="comisionVerIcono" class="com-table-icon"></div>
                    <div>
                        <h2 id="tituloModalVerComision"></h2>
                        <p id="comisionVerResponsable"></p>
                    </div>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalVerComision" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div id="comisionVerDescripcionWrap">
                    <p class="com-ver-etiqueta">Descripción</p>
                    <p id="comisionVerDescripcion"></p>
                </div>
                <div>
                    <p class="com-ver-etiqueta">Funciones principales</p>
                    <ul id="comisionVerFunciones" class="com-ver-lista"></ul>
                    <p id="comisionVerSinFunciones" class="maintenance-form__help" hidden>Sin funciones registradas.</p>
                </div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCerrarVerComision">Cerrar</button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.__PERMISOS_COMISIONES = {
            view: <?= json_encode($canViewComision ?? false); ?>,
            edit: <?= json_encode($canEditComision ?? false); ?>,
            create: <?= json_encode($canCreateComision ?? false); ?>,
            delete: <?= json_encode($canDeleteComision ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/contenido/comisiones.js') ?>"></script>
</body>
</html>