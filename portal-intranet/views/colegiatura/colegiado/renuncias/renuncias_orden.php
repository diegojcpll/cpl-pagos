<?php
// ==============================================================================
// VISTA: Renuncias a la Orden (Estatuto Art. 24.a y 88.d)
// NOTA: Configuración y validación de permisos manejados por RenunciaOrdenController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Renuncias a la Orden</span>
                </nav>

                <!-- VISTA 1: LISTADO -->
                <div id="vistaListaRenuncias">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-person-walking-arrow-right'); ?>" aria-hidden="true"></i> Renuncias a la Orden</h1>
                            <p>Colegiados que renuncian, de forma definitiva, a la Orden Profesional. Al aceptarse, su inscripción se retira de inmediato del registro (Art. 24.a y 88.d del Estatuto).</p>
                        </div>

                        <?php if (!empty($canCreateRenuncia)): ?>
                            <button type="button" class="maintenance-primary-button" id="btnNuevaRenuncia">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span>Nueva solicitud</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <section class="maintenance-filter-bar">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarRenuncia">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarRenuncia" placeholder="Buscar por nombre, documento o N° de registro..." autocomplete="off">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtroEstadoRenuncia">Estado</label>
                            <select id="filtroEstadoRenuncia" data-cs-select>
                                <option value="">Todos</option>
                                <option value="Solicitada">Solicitada</option>
                                <option value="Aceptada">Aceptada</option>
                                <option value="Rechazada">Rechazada</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosRenuncia">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-person-walking-arrow-right'); ?>" aria-hidden="true"></i> Solicitudes de renuncia</h2>
                                <p id="totalRenuncias">Consultando solicitudes...</p>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--renuncias">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Colegiado</th>
                                        <th scope="col">Solicitud</th>
                                        <th scope="col">Retiro del registro</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaRenunciasBody">
                                    <tr>
                                        <td colspan="6" class="maintenance-table-empty">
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
                <div id="vistaRenuncia" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid fa-person-walking-arrow-right" aria-hidden="true"></i> <span id="tituloVistaRenuncia">Nueva solicitud</span> <span class="status-badge status-badge--neutral" id="badgeEstadoRenuncia" hidden></span></h1>
                            <p id="descripcionVistaRenuncia">Registra la solicitud de renuncia del colegiado.</p>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnVolverListaRenuncias">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver al listado</span>
                        </button>
                    </div>

                    <section class="maintenance-list-card">
                        <form id="formRenuncia" class="maintenance-form" novalidate>
                            <input type="hidden" id="renunciaId" value="">

                            <div class="maintenance-modal__body">
                                <div id="mensajeFormularioRenuncia" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Colegiado</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="renColegiado">Colegiado <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="renColegiado" data-cs-select>
                                                <option value="">Selecciona al colegiado</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorRenColegiado" aria-live="polite"></small>
                                            <p class="maintenance-form__help">No aparecen los honorarios ni quienes ya no figuran en el registro (trasladados, retirados o expulsados).</p>
                                        </div>
                                    </div>

                                    <div id="panelInformacionRen" class="traslado-verificacion" hidden>
                                        <h4 class="traslado-verificacion__title"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Antes de aceptar (son avisos: la renuncia es un derecho del colegiado)</h4>
                                        <ul class="traslado-verificacion__lista" id="listaInformacionRen"></ul>
                                    </div>
                                </div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Solicitud</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="renMedio">Medio</label>
                                            <select id="renMedio" data-cs-select>
                                                <option value="Escrito">Por escrito</option>
                                                <option value="Plataforma virtual">A través de la plataforma virtual</option>
                                            </select>
                                        </div>

                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="renMotivo">Motivo (opcional)</label>
                                            <textarea id="renMotivo" rows="3" maxlength="500" placeholder="Si el colegiado lo indica en su carta"></textarea>
                                        </div>
                                    </div>

                                    <div class="traslado-documentos">
                                        <label class="traslado-check">
                                            <input type="checkbox" id="renDocCarta">
                                            <span><strong>Art. 24.a</strong> — Carta de renuncia firmada por el colegiado: solicitud de parte y de forma definitiva (obligatoria para aceptar)</span>
                                        </label>
                                        <label class="traslado-check">
                                            <input type="checkbox" id="renCarneDevuelto">
                                            <span><strong>Art. 9</strong> — Devolvió su carné y credencial (opcional)</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="maintenance-form-section">
                                    <h3 class="maintenance-form-section__title">Resolución (opcional)</h3>
                                    <div class="maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="renResolucionNro">N° de resolución</label>
                                            <input type="text" id="renResolucionNro" maxlength="100" placeholder="Ej: Resolución N.° 020-2026-CDD-CPL" autocomplete="off">
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="renResolucionFecha">Fecha de la resolución</label>
                                            <input type="date" id="renResolucionFecha">
                                            <small class="maintenance-form__error" id="errorRenResolucionFecha" aria-live="polite"></small>
                                        </div>
                                    </div>
                                </div>

                                <div class="maintenance-form-section" id="bloqueSeguimientoRen" hidden>
                                    <h3 class="maintenance-form-section__title">Seguimiento</h3>
                                    <ul class="traslado-seguimiento" id="listaSeguimientoRen"></ul>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer traslado-footer">
                                <div class="traslado-footer__flujo" id="accionesFlujoRen" hidden>
                                    <button type="button" class="maintenance-primary-button" id="btnAceptarRen" hidden>
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                        <span>Aceptar renuncia</span>
                                    </button>
                                    <button type="button" class="maintenance-secondary-button" id="btnRechazarRen" hidden>
                                        <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                        <span>Rechazar</span>
                                    </button>
                                </div>

                                <div class="traslado-footer__guardar" id="accionesGuardarRen">
                                    <button type="button" class="maintenance-secondary-button" id="btnCancelarRen">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        <span>Cancelar</span>
                                    </button>
                                    <button type="submit" class="maintenance-primary-button" id="btnGuardarRen">
                                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                                        <span id="textoBtnGuardarRen">Aceptar</span>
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
        window.renunciaPermisos = {
            crear: <?= json_encode($canCreateRenuncia ?? false); ?>,
            editar: <?= json_encode($canEditRenuncia ?? false); ?>,
            eliminar: <?= json_encode($canDeleteRenuncia ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiado/renuncias/renuncias_orden.js') ?>"></script>
</body>
</html>
