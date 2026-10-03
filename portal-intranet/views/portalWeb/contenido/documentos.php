<?php
// ==============================================================================
// VISTA: Documentos Institucionales
// NOTA: Configuración y validación de permisos manejados por DocumentoInstitucionalController.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Documentos institucionales</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-folder'); ?>" aria-hidden="true"></i> Documentos institucionales</h1>
                        <p>Administra los documentos oficiales del portal: estatutos, reglamentos, actas y formatos descargables.</p>
                    </div>

                    <?php if ($canCreateDocumento): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoDocumento">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo documento</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Filtros por categoría (mismos chips que portal-admin/gestion_contenido/documentos.php) -->
                <section class="maintenance-filter-bar doc-cat-filter-bar" aria-label="Filtrar documentos por categoría">
                    <div class="doc-cat-filter-bar__chips">
                        <button type="button" class="cat-chip active" data-cat-filter="" aria-pressed="true">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16m-7 6h7"/></svg>
                            Todas
                        </button>
                        <button type="button" class="cat-chip" data-cat-filter="Normativa" aria-pressed="false">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            Normativa
                        </button>
                        <button type="button" class="cat-chip" data-cat-filter="Actas" aria-pressed="false">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            Actas
                        </button>
                        <button type="button" class="cat-chip" data-cat-filter="Formatos" aria-pressed="false">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
                            Formatos
                        </button>
                        <button type="button" class="cat-chip" data-cat-filter="Memorias" aria-pressed="false">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            Memorias
                        </button>
                        <button type="button" class="cat-chip" data-cat-filter="Convenios" aria-pressed="false">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Convenios
                        </button>
                        <button type="button" class="cat-chip" data-cat-filter="Estatutos" aria-pressed="false">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6l9-3 9 3M3 6v12l9 3m-9-15l9 3m9-3v12l-9 3m9-15l-9 3M12 9v12"/></svg>
                            Estatutos
                        </button>
                        <button type="button" class="cat-chip" data-cat-filter="Sesion" aria-pressed="false">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Sesión
                        </button>
                        <button type="button" class="cat-chip" data-cat-filter="Tribunal" aria-pressed="false">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-5 0h5"/></svg>
                            Tribunal
                        </button>
                    </div>
                </section>

                <!-- Listado -->
                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-folder'); ?>" aria-hidden="true"></i> Documentos registrados</h2>
                            <p id="totalDocumentos">Consultando documentos...</p>
                        </div>
                        <div class="maintenance-list-controls">
                            <div class="maintenance-search doc-header-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarDocumento" placeholder="Buscar documento..." autocomplete="off" aria-label="Buscar documentos">
                            </div>
                            <div class="maintenance-pagination" id="paginacionDocumentosSuperior" aria-label="Paginación superior de documentos"></div>
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaDocumentos">Mostrar</label>
                                <select id="registrosPorPaginaDocumentos" name="registrosPorPaginaDocumentos" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--documentos">
                            <thead>
                                <tr>
                                    <th scope="col">Documento</th>
                                    <th scope="col">Categoría</th>
                                    <th scope="col">Páginas</th>
                                    <th scope="col">Descargas</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaDocumentosBody">
                                <tr>
                                    <td colspan="6" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando documentos...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenDocumentos" class="maintenance-list-summary">Cargando registros...</span>
                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaDocumentosInferior">Mostrar</label>
                                <select id="registrosPorPaginaDocumentosInferior" name="registrosPorPaginaDocumentosInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                            <div class="maintenance-pagination" id="paginacionDocumentosInferior" aria-label="Paginación inferior de documentos"></div>
                        </div>
                    </footer>
                </section>

            </main>
        </section>
    </div>

    <!-- Modal Crear / Editar -->
    <div class="maintenance-modal" id="modalDocumento" role="dialog" aria-modal="true" aria-labelledby="tituloModalDocumento" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="documento"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalDocumento">Nuevo documento</h2>
                    <p id="descripcionModalDocumento">Agrega un nuevo documento al repositorio institucional.</p>
                </div>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalDocumento" aria-label="Cerrar formulario" title="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <form id="formDocumento" class="maintenance-form" novalidate>
                <input type="hidden" id="modoFormularioDocumento" value="crear">
                <input type="hidden" id="documentoId" value="">

                <div class="maintenance-modal__body">
                    <div id="mensajeFormularioDocumento" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                    <div class="maintenance-form__group">
                        <label for="documentoNombre">Nombre del documento <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="documentoNombre" name="di_nombre" maxlength="255" placeholder="Ej: Estatuto del CPL" autocomplete="off" required>
                        <small class="maintenance-form__error" id="errorDocumentoNombre" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__grid">
                        <div class="maintenance-form__group">
                            <label for="documentoCategoria">Categoría <span class="maintenance-form__required">*</span></label>
                            <select id="documentoCategoria" name="di_categoria" required data-cs-select>
                                <option value="Normativa">Normativa</option>
                                <option value="Actas">Actas</option>
                                <option value="Formatos">Formatos</option>
                                <option value="Memorias">Memorias</option>
                                <option value="Convenios">Convenios</option>
                                <option value="Estatutos">Estatutos</option>
                                <option value="Sesion">Sesión</option>
                                <option value="Tribunal">Tribunal</option>
                                <option value="Otros">Otros</option>
                            </select>
                        </div>

                        <div class="maintenance-form__group">
                            <label>Visibilidad</label>
                            <div class="maintenance-form__checkbox">
                                <input type="checkbox" id="documentoPublicar" checked>
                                <label for="documentoPublicar">Publicar documento (visible en el portal público)</label>
                            </div>
                            <div class="maintenance-form__checkbox">
                                <input type="checkbox" id="documentoPermitirDescarga" checked>
                                <label for="documentoPermitirDescarga">Permitir descarga del archivo</label>
                            </div>
                        </div>
                    </div>

                    <div class="maintenance-form__grid">
                        <div class="maintenance-form__group">
                            <label for="documentoDescripcion">Descripción</label>
                            <textarea id="documentoDescripcion" name="di_descripcion" rows="4" maxlength="500" placeholder="Breve descripción del documento"></textarea>
                        </div>

                        <div class="maintenance-form__group" id="grupoArchivoDocumento">
                            <label for="documentoArchivo">Archivo PDF <span class="maintenance-form__required">*</span></label>
                            <div class="doc-upload-zone" id="documentoDropZone">
                                <input type="file" id="documentoArchivo" name="pdf" accept=".pdf" hidden>
                                <div class="doc-upload-zone__preview" id="documentoArchivoPreview">
                                    <i class="fa-regular fa-file-pdf" aria-hidden="true"></i>
                                    <p><span>Selecciona</span> o arrastra tu archivo PDF</p>
                                    <small>PDF · máx. 50 MB</small>
                                </div>
                            </div>
                            <small class="maintenance-form__error" id="errorDocumentoArchivo" aria-live="polite"></small>
                        </div>
                    </div>
                </div>

                <footer class="maintenance-modal__footer">
                    <button type="button" class="maintenance-secondary-button" id="btnCancelarDocumento" title="Cancelar">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="maintenance-primary-button" id="btnGuardarDocumento" title="Aceptar">
                        <i class="fa-solid fa-check" id="iconoBtnGuardarDocumento" aria-hidden="true"></i>
                        <span id="textoBtnGuardarDocumento">Aceptar</span>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Modal Cambiar Estado -->
    <div class="maintenance-modal" id="modalEstadoDocumento" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoDocumento" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="estado-documento"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEstadoDocumento">Cambiar estado</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoDocumento" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon" id="iconoModalEstadoDocumento">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEstadoDocumento">
                        ¿Deseas cambiar el estado de este documento?
                    </p>
                </div>
                <input type="hidden" id="documentoEstadoId" value="">
                <div class="maintenance-form-message" id="mensajeEstadoDocumento" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoDocumento" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoDocumento">
                    <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEstadoDocumento">Confirmar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="maintenance-modal" id="modalEliminarDocumento" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarDocumento" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="eliminar-documento"></div>
        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <h2 id="tituloModalEliminarDocumento">Eliminar documento</h2>
                <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarDocumento" aria-label="Cerrar confirmación">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="maintenance-modal__body">
                <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </div>
                <div class="maintenance-confirmation-content">
                    <p class="maintenance-confirmation-message" id="descripcionModalEliminarDocumento">¿Deseas eliminar este documento?</p>
                    <p class="maintenance-confirmation-help">Esta acción eliminará también el archivo PDF y no se puede deshacer.</p>
                </div>
                <input type="hidden" id="documentoEliminarId" value="">
                <div class="maintenance-form-message" id="mensajeEliminarDocumento" role="alert" aria-live="assertive" hidden></div>
            </div>
            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarDocumento" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarDocumento">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    <span id="textoBtnConfirmarEliminarDocumento">Eliminar</span>
                </button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.__PERMISOS_DOCUMENTOS = {
            view: <?= json_encode($canViewDocumento ?? false); ?>,
            create: <?= json_encode($canCreateDocumento ?? false); ?>,
            edit: <?= json_encode($canEditDocumento ?? false); ?>,
            delete: <?= json_encode($canDeleteDocumento ?? false); ?>,
            download: <?= json_encode($canDownloadDocumento ?? false); ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/contenido/documentos.js') ?>"></script>
</body>
</html>