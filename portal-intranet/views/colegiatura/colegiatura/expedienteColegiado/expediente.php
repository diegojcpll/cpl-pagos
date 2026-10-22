<?php
// ==============================================================================
// VISTA: Expediente del Colegiado
// NOTA: Configuración y validación de permisos manejados por ExpedienteController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Expediente</span>
                </nav>

                <!-- VISTA 1: LISTA DE COLEGIADOS -->
                <div id="vistaColegiados">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-folder-open'); ?>" aria-hidden="true"></i> Expediente</h1>
                            <p>Selecciona un colegiado para ver su ficha completa: datos personales, formación, experiencia laboral, familiares, sanciones y requisitos.</p>
                        </div>
                    </div>

                    <section class="maintenance-filter-bar">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarColegiado">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarColegiado" placeholder="Buscar por Nº de colegiatura o nombres..." autocomplete="off">
                            </div>
                        </div>
                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-folder-open'); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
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
                            <table class="maintenance-data-table maintenance-data-table--expediente-colegiados">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Nombres y apellidos</th>
                                        <th scope="col">Nº de colegiatura</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaColegiadosBody">
                                    <tr>
                                        <td colspan="4" class="maintenance-table-empty">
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

                <!-- VISTA 2: EXPEDIENTE (solo lectura) -->
                <div id="vistaExpediente" hidden>
                    <div class="expediente-profile">
                        <div class="expediente-profile__avatar" id="avatarColegiadoSeleccionado" aria-hidden="true">--</div>

                        <div class="expediente-profile__info">
                            <h1 id="tituloColegiadoSeleccionado">Cargando expediente…</h1>

                            <div class="expediente-profile__meta">
                                <span class="expediente-profile__meta-item">
                                    <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                                    <span id="subtituloColegiadoSeleccionado">Nº de colegiatura: -</span>
                                </span>

                                <span class="expediente-profile__meta-item">
                                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                    <span id="metaCategoriaColegiado">Sin categoría</span>
                                </span>

                                <span class="status-badge" id="badgeEstadoHabilitacion">-</span>
                            </div>
                        </div>

                        <div class="expediente-profile__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverColegiados">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver a colegiados</span>
                            </button>
                        </div>
                    </div>

                    <div id="mensajeExpediente" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <section class="admin-metrics expediente-stats" aria-label="Resumen del expediente">
                        <article class="metric-card metric-card--blue">
                            <div class="metric-card__icon"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i></div>
                            <div class="metric-card__data">
                                <span class="metric-card__value" id="statFormacion">0</span>
                                <span class="metric-card__label">Formación</span>
                            </div>
                        </article>

                        <article class="metric-card metric-card--purple">
                            <div class="metric-card__icon"><i class="fa-solid fa-briefcase" aria-hidden="true"></i></div>
                            <div class="metric-card__data">
                                <span class="metric-card__value" id="statLaboral">0</span>
                                <span class="metric-card__label">Exp. laboral</span>
                            </div>
                        </article>

                        <article class="metric-card metric-card--orange">
                            <div class="metric-card__icon"><i class="fa-solid fa-people-roof" aria-hidden="true"></i></div>
                            <div class="metric-card__data">
                                <span class="metric-card__value" id="statFamiliares">0</span>
                                <span class="metric-card__label">Familiares</span>
                            </div>
                        </article>

                        <article class="metric-card metric-card--red" id="statCardSanciones">
                            <div class="metric-card__icon"><i class="fa-solid fa-gavel" aria-hidden="true"></i></div>
                            <div class="metric-card__data">
                                <span class="metric-card__value" id="statSanciones">0</span>
                                <span class="metric-card__label">Sanciones</span>
                            </div>
                        </article>

                        <article class="metric-card metric-card--green" id="statCardRequisitos">
                            <div class="metric-card__icon"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></div>
                            <div class="metric-card__data">
                                <span class="metric-card__value" id="statRequisitos">0/0</span>
                                <span class="metric-card__label">Requisitos</span>
                            </div>
                        </article>
                    </section>

                    <div class="expediente-tabs" role="tablist" aria-label="Secciones del expediente">
                        <button type="button" class="expediente-tabs__button is-active" role="tab" aria-selected="true" aria-controls="panelDatos" data-tab-target="datos">
                            <i class="fa-solid fa-address-card" aria-hidden="true"></i>
                            <span>Datos generales</span>
                        </button>
                        <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelFormacion" data-tab-target="formacion">
                            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                            <span>Formación</span>
                        </button>
                        <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelLaboral" data-tab-target="laboral">
                            <i class="fa-solid fa-briefcase" aria-hidden="true"></i>
                            <span>Laboral</span>
                        </button>
                        <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelFamiliares" data-tab-target="familiares">
                            <i class="fa-solid fa-people-roof" aria-hidden="true"></i>
                            <span>Familiares</span>
                        </button>
                        <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelSanciones" data-tab-target="sanciones">
                            <i class="fa-solid fa-gavel" aria-hidden="true"></i>
                            <span>Sanciones</span>
                        </button>
                        <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelCambios" data-tab-target="cambios">
                            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                            <span>Cambios de datos</span>
                        </button>
                        <button type="button" class="expediente-tabs__button" role="tab" aria-selected="false" aria-controls="panelRequisitos" data-tab-target="requisitos">
                            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                            <span>Requisitos</span>
                        </button>
                    </div>

                    <section class="expediente-tab-panel" id="panelDatos" data-tab-panel="datos" role="tabpanel">
                        <div class="maintenance-detail-sections" id="gridDatosGenerales"></div>
                    </section>

                    <section class="expediente-tab-panel" id="panelFormacion" data-tab-panel="formacion" role="tabpanel" hidden>
                        <div class="maintenance-list-card">
                            <header class="maintenance-list-card__header">
                                <div>
                                    <h2><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Formación profesional</h2>
                                </div>
                            </header>
                            <div class="maintenance-table-wrapper">
                                <table class="maintenance-data-table maintenance-data-table--expediente-formacion">
                                    <thead>
                                        <tr>
                                            <th scope="col">Centro de estudios</th>
                                            <th scope="col">Facultad</th>
                                            <th scope="col">Especialidad</th>
                                            <th scope="col">Grado</th>
                                            <th scope="col">Fecha de título</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaFormacionBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="expediente-tab-panel" id="panelLaboral" data-tab-panel="laboral" role="tabpanel" hidden>
                        <div class="maintenance-list-card">
                            <header class="maintenance-list-card__header">
                                <div>
                                    <h2><i class="fa-solid fa-briefcase" aria-hidden="true"></i> Experiencia laboral</h2>
                                </div>
                            </header>
                            <div class="maintenance-table-wrapper">
                                <table class="maintenance-data-table maintenance-data-table--expediente-laboral">
                                    <thead>
                                        <tr>
                                            <th scope="col">Centro laboral</th>
                                            <th scope="col">Cargo</th>
                                            <th scope="col">Inicio</th>
                                            <th scope="col">Fin</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaLaboralBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="expediente-tab-panel" id="panelFamiliares" data-tab-panel="familiares" role="tabpanel" hidden>
                        <div class="maintenance-list-card">
                            <header class="maintenance-list-card__header">
                                <div>
                                    <h2><i class="fa-solid fa-people-roof" aria-hidden="true"></i> Familiares</h2>
                                </div>
                            </header>
                            <div class="maintenance-table-wrapper">
                                <table class="maintenance-data-table maintenance-data-table--expediente-familiares">
                                    <thead>
                                        <tr>
                                            <th scope="col">Nombre</th>
                                            <th scope="col">Vínculo</th>
                                            <th scope="col">Documento</th>
                                            <th scope="col">Contacto</th>
                                            <th scope="col" class="column-actions">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaFamiliaresBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="expediente-tab-panel" id="panelSanciones" data-tab-panel="sanciones" role="tabpanel" hidden>
                        <div class="maintenance-list-card">
                            <header class="maintenance-list-card__header">
                                <div>
                                    <h2><i class="fa-solid fa-gavel" aria-hidden="true"></i> Sanciones</h2>
                                </div>
                            </header>
                            <div class="maintenance-table-wrapper">
                                <table class="maintenance-data-table maintenance-data-table--expediente-sanciones">
                                    <thead>
                                        <tr>
                                            <th scope="col">Tipo</th>
                                            <th scope="col">Motivo</th>
                                            <th scope="col">Órgano</th>
                                            <th scope="col">Inicio</th>
                                            <th scope="col">Fin</th>
                                            <th scope="col" class="column-actions">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaSancionesBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="expediente-tab-panel" id="panelCambios" data-tab-panel="cambios" role="tabpanel" hidden>
                        <div class="maintenance-list-card">
                            <header class="maintenance-list-card__header">
                                <div>
                                    <h2><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Cambios de datos personales</h2>
                                    <p>Quién cambió el correo, el celular, la dirección u otros datos, y desde dónde (portal del colegiado, Pagos o Usuarios).</p>
                                </div>
                            </header>
                            <div class="maintenance-table-wrapper">
                                <table class="maintenance-data-table maintenance-data-table--expediente-cambios">
                                    <thead>
                                        <tr>
                                            <th scope="col">Fecha</th>
                                            <th scope="col">Dato</th>
                                            <th scope="col">Antes</th>
                                            <th scope="col">Después</th>
                                            <th scope="col">Hecho por</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaCambiosBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="expediente-tab-panel" id="panelRequisitos" data-tab-panel="requisitos" role="tabpanel" hidden>
                        <div class="maintenance-list-card">
                            <header class="maintenance-list-card__header">
                                <div>
                                    <h2><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Requisitos</h2>
                                    <p id="totalRequisitosExpediente">-</p>
                                </div>
                            </header>
                            <div class="maintenance-table-wrapper">
                                <table class="maintenance-data-table maintenance-data-table--expediente-requisitos">
                                    <thead>
                                        <tr>
                                            <th scope="col">Requisito</th>
                                            <th scope="col" class="column-actions">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaRequisitosBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/colegiatura/colegiatura/expedienteColegiado/expediente.js') ?>"></script>
</body>
</html>