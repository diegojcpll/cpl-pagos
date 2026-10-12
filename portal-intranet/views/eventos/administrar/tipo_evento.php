<?php
// ==============================================================================
// VISTA: Tipo de evento
// NOTA: Configuración y validación de permisos manejados por TipoEventoController.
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
                    <span>Administrar</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Tipo de evento</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-tags'); ?>" aria-hidden="true"></i> Tipo de evento</h1>
                        <p>Gestiona los tipos de curso y evento del sistema.</p>
                    </div>

                    <?php if ($canCreateTipoEvento): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoTipoEvento">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo registro</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de tipo de evento">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarTipoEvento">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarTipoEvento" name="buscarTipoEvento" placeholder="Buscar por nombre o tipo..." autocomplete="off" aria-label="Buscar tipo de evento">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoTipoEvento">Estado</label>
                        <select id="filtrarEstadoTipoEvento" name="filtrarEstadoTipoEvento" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosTipoEvento">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-tags'); ?>" aria-hidden="true"></i> Tipo de eventos registrados</h2>
                            <p id="totalTiposEvento">Consultando registros...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionTiposEventoSuperior" aria-label="Paginación superior de tipos de evento"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaTiposEvento">Mostrar</label>
                                <select id="registrosPorPaginaTiposEvento" name="registrosPorPaginaTiposEvento" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--categorias">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaTiposEventoBody">
                                <tr>
                                    <td colspan="5" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando registros...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenTiposEvento" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaTiposEventoInferior">Mostrar</label>
                                <select id="registrosPorPaginaTiposEventoInferior" name="registrosPorPaginaTiposEventoInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionTiposEventoInferior" aria-label="Paginación inferior de tipos de evento"></div>
                        </div>
                    </footer>
                </section>

                <!-- Modal Crear/Editar -->
                <div class="maintenance-modal" id="modalTipoEvento" role="dialog" aria-modal="true" aria-labelledby="tituloModalTipoEvento" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="tipo-evento"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalTipoEvento">Nuevo tipo de curso / evento</h2>
                                <p id="descripcionModalTipoEvento">Define el tipo y nombre del registro.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalTipoEvento" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formTipoEvento" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioTipoEvento" name="modo" value="crear">
                            <input type="hidden" id="tipoEventoId" name="tce_id" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioTipoEvento" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="tipoEventoNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="tipoEventoNombre" name="tce_nombre" maxlength="255" placeholder="Ej: Capacitación" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorTipoEventoNombre" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="tipoEventoTipo">Tipo</label>
                                    <input type="text" id="tipoEventoTipo" name="tce_tipo" maxlength="1" placeholder="Ej: C" autocomplete="off">
                                    <small class="maintenance-form__help">Un solo carácter (Ej: C = Curso, E = Evento).</small>
                                    <small class="maintenance-form__error" id="errorTipoEventoTipo" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group maintenance-form__group--switch">
                                    <label for="tipoEventoEstado">
                                        Estado activo
                                        <small class="maintenance-form__help">El tipo estará disponible en el sistema.</small>
                                    </label>
                                    <label class="maintenance-switch">
                                        <input type="checkbox" id="tipoEventoEstado" checked>
                                        <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                    </label>
                                </div>
                            </div>

                            <!-- TEMPORAL, solo esta pantalla (a pedido del profesor, mientras se define
                                 si se aplica a todo el sistema): ícono + texto fijo "Cancelar" / "Aceptar"
                                 (ya no el nombre del tipo -- eso lo dice el título del modal). -->
                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarTipoEvento" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarTipoEvento" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarTipoEvento" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarTipoEvento">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>

                <!-- Modal Cambiar Estado -->
                <div class="maintenance-modal" id="modalEstadoTipoEvento" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoTipoEvento" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado-tipo-evento"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstadoTipoEvento">Cambiar estado</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoTipoEvento" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconoModalEstadoTipoEvento" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEstadoTipoEvento">¿Deseas cambiar el estado de este registro?</p>
                                <p class="maintenance-confirmation-help" id="ayudaModalEstadoTipoEvento">El registro conservará sus relaciones existentes.</p>
                            </div>

                            <input type="hidden" id="tipoEventoEstadoId" value="">
                            <input type="hidden" id="tipoEventoNuevoEstado" value="">
                            <div class="maintenance-form-message" id="mensajeEstadoTipoEvento" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoTipoEvento" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoTipoEvento">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEstadoTipoEvento">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarTipoEvento" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarTipoEvento" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-tipo-evento"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarTipoEvento">Eliminar registro</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarTipoEvento" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarTipoEvento">¿Deseas eliminar permanentemente este registro?</p>
                                <p class="maintenance-confirmation-help">La operación solo se realizará si el tipo no tiene cursos o eventos registrados. Esta acción no se puede deshacer.</p>
                            </div>

                            <input type="hidden" id="tipoEventoEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarTipoEvento" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarTipoEvento" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarTipoEvento">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarTipoEvento">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.tipoEventoPermissions = {
            canCreate: <?= json_encode($canCreateTipoEvento ?? false); ?>,
            canEdit: <?= json_encode($canEditTipoEvento ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoTipoEvento ?? false); ?>,
            canDelete: <?= json_encode($canDeleteTipoEvento ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/eventos/administrar/tipo_evento.js') ?>"></script>
</body>
</html>