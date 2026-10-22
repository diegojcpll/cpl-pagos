<?php
// ==============================================================================
// VISTA: Incorporar Colegiados
// NOTA: Configuración y validación de permisos manejados por IncorporarColegiadosController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Incorporar colegiados</span>
                </nav>

                <!-- VISTA 1: LISTADO DE POSTULANTES -->
                <div id="vistaListaPostulantes">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-user-plus'); ?>" aria-hidden="true"></i> Incorporar colegiados</h1>
                            <p>Postulantes con expediente presentado, listos para registrarse como colegiado una vez aprobado su número de colegiatura por el padrón nacional (Art. 8 y 19 del Estatuto).</p>
                        </div>
                    </div>

                    <section class="maintenance-filter-bar">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarPostulante">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarPostulante" placeholder="Buscar por nombre o documento..." autocomplete="off">
                            </div>
                        </div>
                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosPostulante">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-user-plus'); ?>" aria-hidden="true"></i> Postulantes pendientes</h2>
                                <p id="totalPostulantes">Consultando postulantes...</p>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--incorporar-colegiados">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Nombres y apellidos</th>
                                        <th scope="col">Documento</th>
                                        <th scope="col">Contacto</th>
                                        <th scope="col">Trámite</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaPostulantesBody">
                                    <tr>
                                        <td colspan="6" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando postulantes...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
                <!-- FIN VISTA 1 -->

                <!-- VISTA 2: EXPEDIENTE + FORMULARIO DE INCORPORACIÓN -->
                <div id="vistaIncorporarColegiado" hidden>
                    <div class="expediente-profile">
                        <div class="expediente-profile__avatar" id="avatarPostulante" aria-hidden="true">--</div>

                        <div class="expediente-profile__info">
                            <h1 id="nombrePostulanteSeleccionado">Cargando postulante…</h1>

                            <div class="expediente-profile__meta">
                                <span class="expediente-profile__meta-item">
                                    <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                                    <span id="documentoPostulanteSeleccionado">Documento: -</span>
                                </span>

                                <span class="status-badge status-badge--neutral" id="badgeTramitePostulante">Sin trámite vinculado</span>
                            </div>
                        </div>

                        <div class="expediente-profile__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverListaPostulantes">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </div>

                    <div id="mensajeFormularioIncorporar" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <form id="formIncorporar" class="incorporar-layout" novalidate>
                        <input type="hidden" id="incorporarTcId" value="">

                        <div class="incorporar-layout__main">
                            <div class="expediente-tabs" role="tablist" aria-label="Secciones del postulante">
                                <button type="button" class="expediente-tabs__button is-active" role="tab" aria-selected="true" aria-controls="panelIdentificacionPostulante" data-tab-target="identificacion">
                                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                                    <span>Identificación</span>
                                </button>
                                <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelPerfilPostulante" data-tab-target="perfil">
                                    <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                                    <span>Perfil profesional</span>
                                </button>
                                <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelContactoPostulante" data-tab-target="contacto">
                                    <i class="fa-solid fa-address-book" aria-hidden="true"></i>
                                    <span>Contacto</span>
                                </button>
                                <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelDocumentosPostulante" data-tab-target="documentos">
                                    <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                                    <span>Documentos</span>
                                </button>
                                <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelDatosIncorporacion" data-tab-target="datos">
                                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                                    <span>Datos de incorporación</span>
                                </button>
                            </div>

                            <section class="expediente-tab-panel" id="panelIdentificacionPostulante" data-tab-panel="identificacion" role="tabpanel">
                                <div class="incorporar-card">
                                    <div class="incorporar-card__body maintenance-detail-grid" id="gridIdentificacionPostulante"></div>
                                </div>
                            </section>

                            <section class="expediente-tab-panel" id="panelPerfilPostulante" data-tab-panel="perfil" role="tabpanel" hidden>
                                <div class="incorporar-card">
                                    <div class="incorporar-card__body maintenance-detail-grid" id="gridPerfilPostulante"></div>
                                </div>
                            </section>

                            <section class="expediente-tab-panel" id="panelContactoPostulante" data-tab-panel="contacto" role="tabpanel" hidden>
                                <div class="incorporar-card">
                                    <div class="incorporar-card__body maintenance-detail-grid" id="gridContactoPostulante"></div>
                                </div>
                            </section>

                            <section class="expediente-tab-panel" id="panelDocumentosPostulante" data-tab-panel="documentos" role="tabpanel" hidden>
                                <div class="incorporar-card">
                                    <div class="incorporar-card__body" id="listaDocumentosPostulante"></div>
                                </div>
                            </section>

                            <section class="expediente-tab-panel" id="panelDatosIncorporacion" data-tab-panel="datos" role="tabpanel" hidden>
                                <div class="incorporar-card incorporar-form-card">
                                    <header class="incorporar-card__header">
                                        <span class="incorporar-card__icon incorporar-card__icon--accent"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span>
                                        <div>
                                            <h3 class="incorporar-card__title">Datos de incorporación</h3>
                                            <p class="incorporar-card__subtitle">Completa estos datos para finalizar el registro.</p>
                                        </div>
                                    </header>

                                    <div class="doc-aviso" id="avisoDocumentosIncorporar" role="status" hidden>
                                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                        <p data-aviso-texto></p>
                                        <button type="button" class="maintenance-secondary-button" id="btnIrADocumentos">
                                            <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                                            <span>Ir a Documentos</span>
                                        </button>
                                    </div>

                                    <div class="incorporar-card__body maintenance-form__grid">
                                        <div class="maintenance-form__group">
                                            <label for="incorporarNumColegiatura">Número de colegiatura (padrón nacional) <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="text" id="incorporarNumColegiatura" name="col_nro_registro_cpp" maxlength="255" placeholder="Ej: 014 - 566" autocomplete="off" required>
                                            <small class="maintenance-form__error" id="errorIncorporarNumColegiatura" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group">
                                            <label for="incorporarFecha">Fecha de incorporación <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <input type="date" id="incorporarFecha" name="fecha_incorporacion" required>
                                            <small class="maintenance-form__error" id="errorIncorporarFecha" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__group maintenance-form__group--full">
                                            <label for="incorporarCategoria">Categoría <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                            <select id="incorporarCategoria" name="cat_id" required data-cs-select>
                                                <option value="">Selecciona la categoría</option>
                                            </select>
                                            <small class="maintenance-form__error" id="errorIncorporarCategoria" aria-live="polite"></small>
                                        </div>

                                        <div class="maintenance-form__checkbox maintenance-form__group--full" id="filaCobrarDerecho">
                                            <input type="checkbox" id="incorporarCobrarDerecho" checked>
                                            <label for="incorporarCobrarDerecho">Registrar ahora el cobro del derecho de incorporación (queda anotado en Pagos)</label>
                                        </div>

                                        <div class="incorporar-credenciales incorporar-cobro maintenance-form__group--full" id="grupoCobroDerecho">
                                            <div class="maintenance-form__group">
                                                <label for="incorporarMontoDerecho">Monto del derecho (S/) <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                                <input type="number" id="incorporarMontoDerecho" name="monto_derecho" min="0" step="0.01" inputmode="decimal" autocomplete="off">
                                                <small class="maintenance-form__error" id="errorIncorporarMontoDerecho" aria-live="polite"></small>
                                            </div>

                                            <div class="maintenance-form__group">
                                                <label for="incorporarFormaPago">Forma de pago <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                                <select id="incorporarFormaPago" name="fp_codigo" data-cs-select>
                                                    <option value="">Selecciona...</option>
                                                </select>
                                                <small class="maintenance-form__error" id="errorIncorporarFormaPago" aria-live="polite"></small>
                                            </div>

                                            <div class="maintenance-form__group maintenance-form__group--full">
                                                <label for="incorporarReferencia">N.º de operación / voucher (opcional)</label>
                                                <input type="text" id="incorporarReferencia" name="referencia" maxlength="60" autocomplete="off" placeholder="Ej: 004812">
                                            </div>
                                        </div>

                                        <div class="maintenance-form__checkbox maintenance-form__group--full">
                                            <input type="checkbox" id="incorporarCrearUsuario" checked>
                                            <label for="incorporarCrearUsuario">Crear también su cuenta de acceso al portal del colegiado</label>
                                        </div>

                                        <div class="incorporar-credenciales maintenance-form__group--full" id="grupoCredencialesUsuario">
                                            <div class="maintenance-form__group">
                                                <label for="incorporarUsuario">Usuario</label>
                                                <input type="text" id="incorporarUsuario" name="usu_nombre_usuario" maxlength="50" autocomplete="off">
                                                <small class="maintenance-form__error" id="errorIncorporarUsuario" aria-live="polite"></small>
                                            </div>

                                            <div class="maintenance-form__group">
                                                <label for="incorporarPassword">Contraseña temporal</label>
                                                <input type="text" id="incorporarPassword" name="usu_password" maxlength="255" autocomplete="off">
                                                <small class="maintenance-form__error" id="errorIncorporarPassword" aria-live="polite"></small>
                                            </div>
                                        </div>
                                    </div>

                                    <footer class="incorporar-card__footer">
                                        <button type="button" class="maintenance-secondary-button" id="btnCancelarIncorporar" title="Cancelar">
                                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                            <span>Cancelar</span>
                                        </button>
                                        <button type="submit" class="maintenance-primary-button" id="btnGuardarIncorporar" title="Aceptar">
                                            <i class="fa-solid fa-check" id="iconoBtnGuardarIncorporar" aria-hidden="true"></i>
                                            <span id="textoBtnGuardarIncorporar">Aceptar</span>
                                        </button>
                                    </footer>
                                </div>
                            </section>
                        </div>
                    </form>
                </div>
                <!-- FIN VISTA 2 -->
            </main>
        </section>
    </div>

    <!-- Modal de confirmación final -->
    <div class="maintenance-modal" id="modalIncorporacionExitosa" role="dialog" aria-modal="true" aria-labelledby="tituloModalIncorporacionExitosa" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="incorporacion-exitosa"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalIncorporacionExitosa">Colegiado incorporado</h2>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--activate">
                    <i class="fa-solid fa-user-check" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="mensajeIncorporacionExitosa">El colegiado fue registrado correctamente.</p>
                    <p class="maintenance-confirmation-help" id="credencialesIncorporacionExitosa"></p>
                </div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-primary-button" id="btnCerrarIncorporacionExitosa">Entendido</button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.incorporarPermissions = {
            canCreate: <?= json_encode($canCreateIncorporacion ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/incorporacion/incorporar_colegiados.js') ?>"></script>
</body>
</html>