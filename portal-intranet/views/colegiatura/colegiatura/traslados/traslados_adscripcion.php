<?php
// ==============================================================================
// VISTA: Traslados de adscripción (Estatuto/Reglamento Art. 49 a 52)
// NOTA: Configuración y validación de permisos manejados por TrasladoAdscripcionController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Traslados de adscripción</span>
                </nav>

                <!-- VISTA 1: LISTADO -->
                <div id="vistaListaTraslados">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-right-left'); ?>" aria-hidden="true"></i> Traslados de adscripción</h1>
                            <p>Cambio del registro de un colegiado de un Consejo Departamental a otro: salidas desde esta sede y llegadas desde otras (Art. 49 a 52 del Estatuto).</p>
                        </div>

                        <?php if (!empty($canCreateTraslado)): ?>
                            <button type="button" class="maintenance-primary-button" id="btnNuevoTraslado">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Nuevo traslado</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <section class="maintenance-filter-bar">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarTraslado">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarTraslado" placeholder="Buscar por nombre, documento o sede..." autocomplete="off">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtroTipoTraslado">Tipo</label>
                            <select id="filtroTipoTraslado" data-cs-select>
                                <option value="">Todos</option>
                                <option value="Saliente">Salientes</option>
                                <option value="Entrante">Entrantes</option>
                            </select>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtroEstadoTraslado">Estado</label>
                            <select id="filtroEstadoTraslado" data-cs-select>
                                <option value="">Todos</option>
                                <option value="Solicitado">Solicitado</option>
                                <option value="Aprobado">Aprobado</option>
                                <option value="Completado">Completado</option>
                                <option value="Rechazado">Rechazado</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosTraslado">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-right-left'); ?>" aria-hidden="true"></i> Traslados registrados</h2>
                                <p id="totalTraslados">Consultando traslados...</p>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--traslados">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Solicitante</th>
                                        <th scope="col">Tipo</th>
                                        <th scope="col">Sede de origen</th>
                                        <th scope="col">Sede de destino</th>
                                        <th scope="col">Fecha</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaTrasladosBody">
                                    <tr>
                                        <td colspan="8" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando traslados...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
                <!-- FIN VISTA 1 -->

                <!-- VISTA 2: REGISTRO / GESTIÓN DE UN TRASLADO -->
                <div id="vistaTraslado" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid fa-right-left" aria-hidden="true"></i> <span id="tituloVistaTraslado">Nuevo traslado</span> <span class="status-badge status-badge--neutral" id="badgeEstadoTraslado" hidden></span></h1>
                            <p id="descripcionVistaTraslado">Registra la solicitud y verifica los requisitos de los Art. 49 y 50.</p>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnVolverListaTraslados">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver al listado</span>
                        </button>
                    </div>

                    <section class="maintenance-list-card">
                        <form id="formTraslado" class="maintenance-form" novalidate>
                            <input type="hidden" id="trasladoId" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioTraslado" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Tipo de traslado</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="trasladoTipo">Dirección del traslado <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="trasladoTipo" required data-cs-select>
                                                <option value="">Selecciona el tipo</option>
                                                <option value="Saliente">Saliente — un colegiado de esta sede pasa a otra sede</option>
                                                <option value="Entrante">Entrante — un colegiado de otra sede pasa a esta sede</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorTrasladoTipo" aria-live="polite"></small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Saliente -->
                                <div class="maintenance-form-section" id="bloqueSaliente" hidden>
                                    <h3 class="maintenance-form-section__title">Colegiado que se traslada</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="trasladoColegiado">Colegiado <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="trasladoColegiado" data-cs-select>
                                                <option value="">Selecciona al colegiado</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorTrasladoColegiado" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoSedeDestino">Sede de destino <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="trasladoSedeDestino" data-cs-select>
                                                <option value="">Selecciona la sede</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorTrasladoSedeDestino" aria-live="polite"></small>
                                        </div>
                                    </div>

                                    <div id="panelVerificacion" class="traslado-verificacion" hidden>
                                        <h4 class="traslado-verificacion__title"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Requisitos del Art. 49 (verificados con los datos del sistema)</h4>
                                        <ul class="traslado-verificacion__lista" id="listaVerificacion"></ul>
                                        <p class="maintenance-form__help">El Art. 49.d (sin sentencia por delito doloso) se acredita con la declaración jurada de la lista de documentos.</p>
                                    </div>
                                </div>

                                <!-- Entrante -->
                                <div class="maintenance-form-section" id="bloqueEntrante" hidden>
                                    <h3 class="maintenance-form-section__title">Colegiado que llega</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="trasladoTipoDoc">Tipo de documento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="trasladoTipoDoc" data-cs-select>
                                                <option value="">Selecciona</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorTrasladoTipoDoc" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoNroDoc">N° de documento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="text" id="trasladoNroDoc" maxlength="30" autocomplete="off">
                                            <small class="maintenance-form__error" id="errorTrasladoNroDoc" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoApePaterno">Apellido paterno <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="text" id="trasladoApePaterno" maxlength="100" autocomplete="off">
                                            <small class="maintenance-form__error" id="errorTrasladoApePaterno" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoApeMaterno">Apellido materno</label>
                                            <input type="text" id="trasladoApeMaterno" maxlength="100" autocomplete="off">
                                        </div>

                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="trasladoNombres">Nombres <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="text" id="trasladoNombres" maxlength="150" autocomplete="off">
                                            <small class="maintenance-form__error" id="errorTrasladoNombres" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoEmail">Correo electrónico</label>
                                            <input type="email" id="trasladoEmail" maxlength="150" autocomplete="off">
                                            <small class="maintenance-form__error" id="errorTrasladoEmail" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoCelular">Celular</label>
                                            <input type="text" id="trasladoCelular" maxlength="30" autocomplete="off">
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoSedeOrigen">Sede de origen <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="trasladoSedeOrigen" data-cs-select>
                                                <option value="">Selecciona la sede</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorTrasladoSedeOrigen" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoNroRegistro">N° de registro CPP</label>
                                            <input type="text" id="trasladoNroRegistro" maxlength="50" placeholder="Ej: 014 - 306" autocomplete="off">
                                            <p class="maintenance-form__help">El registro se traslada con el colegiado (Art. 7 y 49); es obligatorio para completar.</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Documentos Art. 50 -->
                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Documentos de la solicitud (Art. 50)</h3>
                                    <div class="traslado-documentos" id="listaDocumentosTraslado"></div>
                                </div>

                                <!-- Pago -->
                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Derecho de traslado y pagos (Art. 50.f, 51 y 52)</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="trasladoReciboNro">N° de recibo</label>
                                            <input type="text" id="trasladoReciboNro" maxlength="50" autocomplete="off">
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoReciboFecha">Fecha del recibo</label>
                                            <input type="date" id="trasladoReciboFecha">
                                            <small class="maintenance-form__error" id="errorTrasladoReciboFecha" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoCosto">Derecho de traslado (S/)</label>
                                            <input type="text" id="trasladoCosto" inputmode="decimal" value="0.00" autocomplete="off">
                                            <small class="maintenance-form__error" id="errorTrasladoCosto" aria-live="polite"></small>
                                            <p class="maintenance-form__help" id="textoReparto">Monto fijado por resolución administrativa anual. Se reparte 50 % para la sede de destino y 50 % para el Consejo Directivo Nacional (Art. 51).</p>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="trasladoPagosAdelantados">Pagos adelantados que se trasladan (S/)</label>
                                            <input type="text" id="trasladoPagosAdelantados" inputmode="decimal" value="0.00" autocomplete="off">
                                            <small class="maintenance-form__error" id="errorTrasladoPagosAdelantados" aria-live="polite"></small>
                                            <p class="maintenance-form__help" id="textoPagosAdelantados">Los pagos adelantados a la sede de origen pasan a la nueva sede (Art. 52).</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Seguimiento (solo traslados ya registrados) -->
                                <div class="maintenance-form-section" id="bloqueSeguimiento" hidden>
                                    <h3 class="maintenance-form-section__title">Seguimiento</h3>
                                    <ul class="traslado-seguimiento" id="listaSeguimiento"></ul>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer traslado-footer">
                                <div class="traslado-footer__flujo" id="accionesFlujoTraslado" hidden>
                                    <button type="button" class="maintenance-primary-button" id="btnAprobarTraslado" hidden>
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                        <span>Aprobar</span>
                                    </button>
                                    <button type="button" class="maintenance-secondary-button" id="btnRechazarTraslado" hidden>
                                        <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                        <span>Rechazar</span>
                                    </button>
                                    <button type="button" class="maintenance-primary-button" id="btnCompletarTraslado" hidden>
                                        <i class="fa-solid fa-flag-checkered" aria-hidden="true"></i>
                                        <span>Completar traslado</span>
                                    </button>
                                    <button type="button" class="maintenance-secondary-button" id="btnRegistrarAviso" hidden>
                                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                                        <span>Registrar aviso al Consejo Nacional</span>
                                    </button>
                                </div>

                                <div class="traslado-footer__guardar" id="accionesGuardarTraslado">
                                    <button type="button" class="maintenance-secondary-button" id="btnCancelarTraslado">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        <span>Cancelar</span>
                                    </button>
                                    <button type="submit" class="maintenance-primary-button" id="btnGuardarTraslado">
                                        <i class="fa-solid fa-check" id="iconoBtnGuardarTraslado" aria-hidden="true"></i>
                                        <span id="textoBtnGuardarTraslado">Aceptar</span>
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
        window.trasladoPermisos = {
            crear: <?= json_encode($canCreateTraslado ?? false); ?>,
            editar: <?= json_encode($canEditTraslado ?? false); ?>,
            eliminar: <?= json_encode($canDeleteTraslado ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/traslados/traslados_adscripcion.js') ?>"></script>
</body>
</html>
