<?php
// ==============================================================================
// VISTA: Asistencias de cursos y eventos (marcar asistencia y emitir certificados)
// NOTA: Permisos ($canMarcar, $canCertificar), $preCeId y $asistenciaRutas los arma
//       AsistenciasEventoController::index(). Sin lógica de negocio aquí.
// ==============================================================================
?>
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
                    <span>Eventos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Asistencias eventos</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-clipboard-user'); ?>" aria-hidden="true"></i> Asistencias eventos</h1>
                        <p>Control de asistencia de los inscritos a cursos y eventos. El certificado se emite cuando la persona asistió, el curso terminó y la inscripción está pagada (Estatuto Art. 43.b).</p>
                    </div>

                    <div class="maintenance-header__actions">
                        <?php if ($canCertificar): ?>
                            <button type="button" class="maintenance-primary-button" id="btnEmitirTodos" disabled>
                                <i class="fa-solid fa-award" aria-hidden="true"></i>
                                <span>Emitir certificados</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="maintenance-form-message asistencia-aviso" id="avisoAsistencia" role="status" aria-live="polite" hidden></div>

                <section class="admin-metrics asistencia-resumen" aria-label="Resumen de la asistencia">
                    <article class="metric-card metric-card--gray">
                        <div class="metric-card__icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
                        <div class="metric-card__data">
                            <span class="metric-card__value" id="resumenInscritos">0</span>
                            <span class="metric-card__label">Inscritos</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--green">
                        <div class="metric-card__icon"><i class="fa-solid fa-user-check" aria-hidden="true"></i></div>
                        <div class="metric-card__data">
                            <span class="metric-card__value" id="resumenAsistieron">0</span>
                            <span class="metric-card__label">Asistieron</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--cyan">
                        <div class="metric-card__icon"><i class="fa-solid fa-award" aria-hidden="true"></i></div>
                        <div class="metric-card__data">
                            <span class="metric-card__value" id="resumenCertificados">0</span>
                            <span class="metric-card__label">Certificados emitidos</span>
                        </div>
                    </article>
                </section>

                <section class="maintenance-filter-bar" aria-label="Curso o evento">
                    <div class="maintenance-filter asistencia-selector">
                        <label for="selectCursoAsistencia">Curso / Evento</label>
                        <select id="selectCursoAsistencia" name="selectCursoAsistencia" data-cs-select>
                            <option value="">Cargando cursos y eventos...</option>
                        </select>
                    </div>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header asistencia-encabezado">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-clipboard-user'); ?>" aria-hidden="true"></i> <span id="tituloTablaAsistencia">Asistencia del curso o evento</span></h2>
                            <p id="totalAsistencia">Selecciona un curso o evento...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <?php if ($canMarcar): ?>
                                <button type="button" class="maintenance-primary-button" id="btnMarcarTodos" title="Marcar que asistieron todos los inscritos" disabled>
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    <span>Marcar a todos</span>
                                </button>

                                <button type="button" class="maintenance-secondary-button" id="btnQuitarTodos" title="Quitar la asistencia a todos los inscritos sin certificado" disabled>
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                    <span>Quitar a todos</span>
                                </button>
                            <?php endif; ?>

                            <div class="maintenance-pagination" id="paginacionAsistenciaSuperior" aria-label="Paginación superior de los inscritos"></div>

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
                        <table class="maintenance-data-table maintenance-data-table--asistencia-evento">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Persona</th>
                                    <th scope="col">Documento</th>
                                    <th scope="col" class="column-money">Costo</th>
                                    <th scope="col">Pago</th>
                                    <th scope="col">Asistió</th>
                                    <th scope="col">Certificado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaAsistenciaBody">
                                <tr>
                                    <td colspan="8" class="maintenance-table-empty">
                                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                        <span>Selecciona un curso o evento para ver a sus inscritos.</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenAsistencia" class="maintenance-list-summary">Selecciona un curso o evento...</span>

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

                            <div class="maintenance-pagination" id="paginacionAsistenciaInferior" aria-label="Paginación inferior de los inscritos"></div>
                        </div>
                    </footer>
                </section>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.asistenciaEventoPermissions = {
            canMark: <?= json_encode($canMarcar ?? false); ?>,
            canCertify: <?= json_encode($canCertificar ?? false); ?>
        };
        window.asistenciaEventoPreset = <?= json_encode($preCeId ?? 0); ?>;
        window.asistenciaRutas = <?= json_encode($asistenciaRutas ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/shared/maintenance-pagination.js') ?>"></script>
    <script src="<?= asset('/assets/js/eventos/eventos/asistencias_evento.js') ?>"></script>
</body>
</html>
