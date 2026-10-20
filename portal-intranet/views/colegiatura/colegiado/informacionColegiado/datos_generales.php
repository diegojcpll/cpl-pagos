<?php
// ==============================================================================
// VISTA: Datos del colegiado
// NOTA: Configuración y validación de permisos manejados por ColegiadoController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Datos del colegiado</span>
                </nav>

                <!-- VISTA 1: LISTADO DE COLEGIADOS -->
                <div id="vistaListaColegiados">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-users-rectangle'); ?>" aria-hidden="true"></i> Datos del colegiado</h1>
                            <p>Administra los miembros de la Orden y su estado de habilitación.</p>
                        </div>

                        <?php if ($canCreateColegiado): ?>
                            <button type="button" class="maintenance-primary-button" id="btnNuevoColegiado">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Nuevo colegiado</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de colegiados">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarColegiado">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarColegiado" name="buscarColegiado" placeholder="Buscar por N° CPP, documento, apellidos o nombres..." autocomplete="off" aria-label="Buscar colegiados">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarEstadoColegiado">Habilitación</label>
                            <select id="filtrarEstadoColegiado" name="filtrarEstadoColegiado" data-cs-select>
                                <option value="">Todos los estados</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-users-rectangle'); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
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
                            <table class="maintenance-data-table maintenance-data-table--datos-generales">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Apellidos y nombres</th>
                                        <th scope="col">N° Documento</th>
                                        <th scope="col">N° Registro CPP</th>
                                        <th scope="col">Categoría</th>
                                        <th scope="col">Grado académico</th>
                                        <th scope="col">Habilitación</th>
                                        <th scope="col">Vigencia del carné</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaColegiadosBody">
                                    <tr>
                                        <td colspan="9" class="maintenance-table-empty">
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

                <!-- VISTA 2: FORMULARIO DE COLEGIADO A PANTALLA COMPLETA -->
                <div id="vistaFormularioColegiado" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-users-rectangle'); ?>" aria-hidden="true"></i> <span id="tituloVistaFormularioColegiado">Nuevo colegiado</span></h1>
                            <p id="descripcionModalColegiado">Completa los datos del colegiado.</p>
                        </div>

                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverListaColegiado">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                        <form id="formColegiado" class="maintenance-form" novalidate>
                            <input type="hidden" id="modoFormularioColegiado" name="modo" value="crear">
                            <input type="hidden" id="colegiadoId" name="col_id" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioColegiado" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Datos de colegiatura</h3>

                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="colegiadoPersona">Persona <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="colegiadoPersona" required data-cs-select>
                                                <option value="">— Selecciona una persona registrada —</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorColegiadoPersona" aria-live="polite"></small>
                                            <p class="maintenance-form__help">Si la persona no existe, regístrala primero en el mantenimiento de Personas. No se puede reasignar al editar.</p>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoNroRegistro">N° de registro CPP <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="text" id="colegiadoNroRegistro" name="col_nro_registro_cpp" maxlength="255" placeholder="Ej: 014 - 306" autocomplete="off" required>
                                            <small class="maintenance-form__error" id="errorColegiadoNroRegistro" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoFechaRegistro">Fecha de registro</label>
                                            <input type="date" id="colegiadoFechaRegistro" name="col_fecha_registro">
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoFechaVigencia">Vigencia del carné</label>
                                            <input type="date" id="colegiadoFechaVigencia" name="col_fecha_vigencia">
                                            <small class="maintenance-form__error" id="errorColegiadoFechaVigencia" aria-live="polite"></small>
                                            <p class="maintenance-form__help">El carné dura 2 años y se renueva (Art. 99.f). Se sugiere al elegir la fecha de registro.</p>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoFechaVencimiento">Vencimiento de habilidad</label>
                                            <input type="date" id="colegiadoFechaVencimiento" name="col_fecha_vencimiento_habilidad">
                                            <p class="maintenance-form__help">La constancia de habilidad dura 3 meses desde su emisión (Art. 47). Se calcula sola desde la fecha de registro.</p>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoCategoria">Categoría <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="colegiadoCategoria" required data-cs-select>
                                                <option value="">Selecciona la categoría</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorColegiadoCategoria" aria-live="polite"></small>
                                            <p class="maintenance-form__help" id="ayudaCategoriaHonorario" style="display:none">Honorario (Art. 15): es una distinción honorífica; no lleva N° de registro, estado de habilitación ni vencimiento.</p>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoEsthab">Estado de habilitación <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="colegiadoEsthab" required data-cs-select>
                                                <option value="">Selecciona el estado</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorColegiadoEsthab" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoGradoAcademico">Grado académico</label>
                                            <select id="colegiadoGradoAcademico" data-cs-select>
                                                <option value="">Sin especificar</option>
                                            </select>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoSituacionLaboral">Situación laboral</label>
                                            <select id="colegiadoSituacionLaboral" data-cs-select>
                                                <option value="">Sin especificar</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Datos familiares y de seguro</h3>

                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="colegiadoEstadoCivil">Estado civil</label>
                                            <select id="colegiadoEstadoCivil" data-cs-select>
                                                <option value="">Sin especificar</option>
                                                <option value="S">Soltero(a)</option>
                                                <option value="C">Casado(a)</option>
                                                <option value="V">Viudo(a)</option>
                                                <option value="D">Divorciado(a)</option>
                                                <option value="O">Conviviente</option>
                                            </select>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoNroHijos">N° hijos dependientes</label>
                                            <input type="number" id="colegiadoNroHijos" min="0" step="1" value="0">
                                            <small class="maintenance-form__error" id="errorColegiadoNroHijos" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoAseguradora">Aseguradora</label>
                                            <select id="colegiadoAseguradora" data-cs-select>
                                                <option value="">Sin especificar</option>
                                            </select>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="colegiadoSeguro">Seguro</label>
                                            <input type="text" id="colegiadoSeguro" maxlength="255" placeholder="Ej: EsSalud / EPS / SIS" autocomplete="off">
                                        </div>

                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="colegiadoTipoCobertura">Tipo de cobertura</label>
                                            <input type="text" id="colegiadoTipoCobertura" maxlength="255" placeholder="Ej: Titular + derechohabientes" autocomplete="off">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarColegiado">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarColegiado">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarColegiado" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarColegiado">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </section>
                </div>
                <!-- FIN VISTA 2 -->

                <!-- Modal Eliminar colegiado -->
                <div class="maintenance-modal" id="modalEliminarColegiado" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarColegiado" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-colegiado"></div>

                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarColegiado">Eliminar colegiado</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>

                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarColegiado" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarColegiado">¿Deseas eliminar permanentemente este colegiado?</p>
                                <p class="maintenance-confirmation-help">Solo se puede eliminar si no tiene registros relacionados (familiares, sanciones, formaciones, etc.). Esta acción no se puede deshacer.</p>
                            </div>

                            <input type="hidden" id="colegiadoEliminarId" value="">
                            <div class="maintenance-form-message" id="mensajeEliminarColegiado" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarColegiado" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarColegiado">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarColegiado">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.puedeCrearColegiado = <?= json_encode($canCreateColegiado ?? false); ?>;
        window.puedeEliminarColegiado = <?= json_encode($canEliminarColegiado ?? false); ?>;
        window.puedeEditarColegiado = <?= json_encode($canEditarColegiado ?? false); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/informacionColegiado/datos_generales.js') ?>"></script>
</body>
</html>