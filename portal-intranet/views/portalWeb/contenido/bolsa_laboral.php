<?php
// ==============================================================================
// VISTA: Bolsa Laboral
// NOTA: Toda la lógica PHP fue movida a BolsaLaboralController
// ==============================================================================

// Solo presentación (clase CSS según el estado de la oferta): vive aquí y no
// en el controlador porque el controlador tiene namespace y la función
// quedaría como PortalIntranet\...\claseEstado, invisible para esta vista.
if (!function_exists('claseEstado')) {
    function claseEstado(string $estado): string
    {
        $mapa = ['Activa' => 'activa', 'Inactiva' => 'inactiva', 'Cerrada' => 'cerrada'];

        return $mapa[$estado] ?? 'activa';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page bolsa-page">

                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo e($basePath ?? ''); ?>/dashboard">Dashboard</a>
                    <span class="admin-breadcrumb__separator">></span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">></span>
                    <span>Contenido</span>
                    <span class="admin-breadcrumb__separator">></span>
                    <span class="admin-breadcrumb__current">Bolsa laboral</span>
                </nav>

                <div id="vistaListaOfertas">
                    <header class="page__header">
                        <div>
                            <h1><i class="fa-solid <?php echo e($moduleIcon ?? 'fa-briefcase'); ?>"></i> Bolsa laboral</h1>
                            <p class="p">Administra ofertas, requisitos, habilidades, estados y enlaces oficiales de postulación.</p>
                        </div>
                        <?php if ($canExportOferta || $canCreateOferta): ?>
                            <div class="bolsa-header-actions">
                                <?php if ($canExportOferta): ?>
                                    <?php renderBotonPrincipal([
                                        'tag' => 'a', 'href' => e($urlExportar),
                                        'icon' => ($basePath ?? '') . '/public/assets/img/arrow.forward.folder.svg',
                                        'slot' => 'Exportar', 'bgColor' => '#858585', 'textColor' => '#FFFFFF',
                                        'borderColor' => '#858585', 'hoverBgColor' => '#FFFFFF', 'hoverTextColor' => '#858585',
                                        'extraClass' => 'bolsa-btn-secondary--filter rounded-[8px]',
                                    ]); ?>
                                <?php endif; ?>
                                <?php if ($canCreateOferta): ?>
                                    <?php renderBotonPrincipal([
                                        'id' => 'abrirNuevaOferta', 'tag' => 'button', 'type' => 'button',
                                        'icon' => ($basePath ?? '') . '/public/assets/img/plus_app.svg',
                                        'slot' => 'Nueva oferta', 'bgColor' => '#C90000', 'textColor' => '#FFFFFF',
                                        'borderColor' => '#C90000', 'hoverBgColor' => '#FFFFFF', 'hoverTextColor' => '#C90000',
                                        'iconColor' => '#FFFFFF', 'iconHoverColor' => '#C90000', 'extraClass' => 'bolsa-btn-primary--filter rounded-[8px]',
                                    ]); ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </header>

                    <section class="bolsa-stats admin-metrics">
                        <article class="metric-card metric-card--gray bolsa-stat-card">
                            <i class="fa-solid fa-briefcase metric-card__icon"></i>
                            <div class="metric-card__data">
                                <strong class="metric-card__value"><?php echo $estadisticas['total']; ?></strong>
                                <span class="metric-card__label">Total ofertas</span>
                            </div>
                        </article>
                        <article class="metric-card metric-card--green bolsa-stat-card">
                            <i class="fa-solid fa-circle-check metric-card__icon"></i>
                            <div class="metric-card__data">
                                <strong class="metric-card__value"><?php echo $estadisticas['activas']; ?></strong>
                                <span class="metric-card__label">Activas</span>
                            </div>
                        </article>
                        <article class="metric-card metric-card--yellow bolsa-stat-card">
                            <i class="fa-solid fa-circle-pause metric-card__icon"></i>
                            <div class="metric-card__data">
                                <strong class="metric-card__value"><?php echo $estadisticas['inactivas']; ?></strong>
                                <span class="metric-card__label">Inactivas</span>
                            </div>
                        </article>
                        <article class="metric-card metric-card--red bolsa-stat-card">
                            <i class="fa-solid fa-circle-xmark metric-card__icon"></i>
                            <div class="metric-card__data">
                                <strong class="metric-card__value"><?php echo $estadisticas['cerradas']; ?></strong>
                                <span class="metric-card__label">Cerradas</span>
                            </div>
                        </article>
                    </section>

                    <form method="GET" class="bolsa-filters" id="formFiltros">
                        <div class="bolsa-search">
                            <input type="text" name="q" id="inputBusqueda" value="<?php echo htmlspecialchars($busqueda ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por nombre, descripción..." class="bolsa-input" autocomplete="off" />
                            <i class="fa-solid fa-magnifying-glass bolsa-search__icon"></i>
                            <button type="button" id="btnLimpiarBusqueda" class="bolsa-search__clear"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                        <div class="bolsa-select-wrap">
                            <select name="estado" id="selectEstado" class="bolsa-select" data-cs-select>
                                <option value="">Todos los estados</option>
                                <option value="Activa" <?php echo ($filtroEstado === 'Activa') ? 'selected' : ''; ?>>Activa</option>
                                <option value="Inactiva" <?php echo ($filtroEstado === 'Inactiva') ? 'selected' : ''; ?>>Inactiva</option>
                                <option value="Cerrada" <?php echo ($filtroEstado === 'Cerrada') ? 'selected' : ''; ?>>Cerrada</option>
                            </select>
                        </div>
                        <div class="bolsa-select-wrap">
                            <select name="tipo" id="selectTipo" class="bolsa-select" data-cs-select>
                                <option value="">Todos los tipos</option>
                                <option value="Tiempo Completo" <?php echo ($filtroTipo === 'Tiempo Completo') ? 'selected' : ''; ?>>Tiempo Completo</option>
                                <option value="Medio Tiempo" <?php echo ($filtroTipo === 'Medio Tiempo') ? 'selected' : ''; ?>>Medio Tiempo</option>
                                <option value="Prácticas" <?php echo ($filtroTipo === 'Prácticas') ? 'selected' : ''; ?>>Prácticas</option>
                                <option value="Freelance" <?php echo ($filtroTipo === 'Freelance') ? 'selected' : ''; ?>>Freelance</option>
                                <option value="Temporal" <?php echo ($filtroTipo === 'Temporal') ? 'selected' : ''; ?>>Temporal</option>
                            </select>
                        </div>
                        <button type="button" class="bolsa-btn-secondary bolsa-clear-btn" id="btnLimpiarFiltrosBolsa">
                            <i class="fa-solid fa-rotate-left"></i><span>Limpiar</span>
                        </button>
                    </form>

                    <?php if ($busqueda !== '' || $filtroEstado !== '' || $filtroTipo !== ''): ?>
                        <p class="bolsa-resultados-info"><i class="fa-solid fa-circle-info"></i> Se encontraron <strong><?php echo $totalFiltrado; ?></strong> resultado(s).</p>
                    <?php endif; ?>

                    <section class="bolsa-list">
                        <?php if (!empty($ofertas)): ?>
                            <?php foreach ($ofertas as $oferta): ?>
                                <?php
                                // La imagen/PDF se guardan en assets/uploads/oportunidad_laboral/ de la
                                // raíz COMPARTIDA (ver BolsaLaboralService), fuera del alcance del
                                // subdominio de portal-intranet/ -- por eso MAIN_SITE_URL, no $basePath.
                                $logoUrl = !empty($oferta['imagen']) ? MAIN_SITE_URL . '/' . ltrim($oferta['imagen'], '/') : '';
                                $archivoPdfUrl = !empty($oferta['archivo_pdf']) ? MAIN_SITE_URL . '/' . ltrim($oferta['archivo_pdf'], '/') : '';
                                $payload = $oferta;
                                $payload['logo_url'] = $logoUrl;
                                $payload['archivo_pdf_url'] = $archivoPdfUrl;
                                $jsonOferta = e(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                                ?>
                                <article class="oferta-card oferta-card--<?php echo e(claseEstado($oferta['estado'])); ?>">
                                    <div class="oferta-card__logo">
                                        <div class="oferta-card__logo-box">
                                            <?php if ($logoUrl): ?><img src="<?php echo e($logoUrl); ?>" alt="Imagen"><?php else: ?><i class="fa-regular fa-image"></i><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="oferta-card__body">
                                        <div class="oferta-card__top">
                                            <div class="oferta-card__main">
                                                <div class="oferta-card__title-row">
                                                    <h2><?php echo e($oferta['titulo']); ?></h2>
                                                    <span class="oferta-estado oferta-estado--<?php echo e(claseEstado($oferta['estado'])); ?>"><i class="fa-regular fa-circle"></i> <?php echo e($oferta['estado']); ?></span>
                                                </div>
                                                <div class="oferta-meta">
                                                    <?php if ($oferta['ubicacion'] !== ''): ?><span><i class="fa-solid fa-location-dot"></i> <?php echo e($oferta['ubicacion']); ?></span><?php endif; ?>
                                                    <?php if ($oferta['tipo'] !== ''): ?><span><i class="fa-regular fa-handshake"></i> <?php echo e($oferta['tipo']); ?></span><?php endif; ?>
                                                    <?php if (!empty($oferta['fecha_publicacion'])): ?><span><i class="fa-regular fa-calendar-plus"></i> Publicado: <?php echo e(date('d/m/Y', strtotime($oferta['fecha_publicacion']))); ?></span><?php endif; ?>
                                                    <?php if (!empty($oferta['fecha_finalizacion'])): ?><span><i class="fa-regular fa-calendar-xmark"></i> Finaliza: <?php echo e(date('d/m/Y', strtotime($oferta['fecha_finalizacion']))); ?></span><?php endif; ?>
                                                    <?php if ((int) ($oferta['destacado'] ?? 0) === 1): ?><span class="oferta-categoria"><i class="fa-solid fa-star"></i> Destacado</span><?php endif; ?>
                                                </div>
                                                <p class="oferta-descripcion"><?php echo e($oferta['descripcion']); ?></p>
                                                <?php if (!empty($oferta['url_oficial']) && $oferta['url_oficial'] !== '#'): ?>
                                                    <div class="oferta-url">
                                                        <i class="fa-solid fa-link"></i>
                                                        <a href="<?php echo e($oferta['url_oficial']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($oferta['url_oficial']); ?></a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="oferta-actions">
                                                <?php if ($canViewOferta): ?><button type="button" class="oferta-action-btn js-ver-oferta" data-oferta="<?php echo $jsonOferta; ?>"><i class="fa-regular fa-eye"></i></button><?php endif; ?>
                                                <?php if ($canEditOferta): ?><button type="button" class="oferta-action-btn js-editar-oferta" data-oferta="<?php echo $jsonOferta; ?>"><i class="fa-regular fa-pen-to-square"></i></button><?php endif; ?>
                                                <?php if ($canDeleteOferta): ?><button type="button" class="oferta-action-btn oferta-action-btn--danger js-eliminar-oferta" data-id="<?php echo $oferta['id']; ?>" data-titulo="<?php echo e($oferta['titulo']); ?>"><i class="fa-regular fa-trash-can"></i></button><?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="bolsa-empty-state"><i class="fa-regular fa-folder-open"></i><h3>No se encontraron oportunidades laborales</h3></div>
                        <?php endif; ?>
                    </section>

                    <?php if ($totalPaginas > 1): ?>
                        <div class="bolsa-pagination">
                            <?php
                            $queryPrev = $_GET;
                            $queryPrev['pagina'] = max(1, $paginaActual - 1);
                            unset($queryPrev['exportar']);

                            $queryNext = $_GET;
                            $queryNext['pagina'] = min($totalPaginas, $paginaActual + 1);
                            unset($queryNext['exportar']);
                            ?>

                            <a class="bolsa-pagination__btn <?php echo $paginaActual <= 1 ? 'is-disabled' : ''; ?>"
                                href="<?php echo $paginaActual <= 1 ? '#' : e('?' . http_build_query($queryPrev)); ?>">
                                <i class="fa-solid fa-chevron-left"></i>
                                <span>Anterior</span>
                            </a>

                            <div class="bolsa-pagination__pages">
                                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                    <?php
                                    $queryPage = $_GET;
                                    $queryPage['pagina'] = $i;
                                    unset($queryPage['exportar']);
                                    ?>

                                    <a class="bolsa-pagination__page <?php echo $i === $paginaActual ? 'is-active' : ''; ?>"
                                        href="<?php echo e('?' . http_build_query($queryPage)); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                            </div>

                            <a class="bolsa-pagination__btn <?php echo $paginaActual >= $totalPaginas ? 'is-disabled' : ''; ?>"
                                href="<?php echo $paginaActual >= $totalPaginas ? '#' : e('?' . http_build_query($queryNext)); ?>">
                                <span>Siguiente</span>
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                <!-- FIN VISTA 1 -->

                <!-- VISTA 2: FORMULARIO DE OFERTA A PANTALLA COMPLETA -->
                <div id="vistaFormularioOferta" hidden>

                    <header class="page__header">
                        <div>
                            <h1 id="tituloModalFormulario">Nueva Oferta Laboral</h1>
                            <p class="p">Completa la información para publicar una nueva oferta.</p>
                        </div>

                        <div class="bolsa-header-actions">
                            <button type="button" class="modal-back-button" id="btnVolverListaOferta">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </header>

                    <form id="formOferta" class="bolsa-form" method="POST"
                        action="<?php echo e($basePath ?? ''); ?>/api/portalweb/contenido/bolsa_laboral?action=guardar"
                        enctype="multipart/form-data" novalidate>

                        <input type="hidden" name="accion" id="accionOferta" value="crear_oferta">
                        <input type="hidden" name="ol_id" id="ofertaId" value="">
                        <input type="hidden" name="ol_imagen_actual" id="logoActual" value="">
                        <input type="hidden" name="ol_archivo_actual" id="archivoPdfActual" value="">
                        <input type="hidden" name="redirect_to" value="<?php echo e($_SERVER['REQUEST_URI']); ?>">

                        <!-- FILA 1: IMAGEN + NOMBRE + ENLACE -->
                        <div class="bolsa-form__section bolsa-form__section--logo">
                            <div class="bolsa-form__grid bolsa-form__grid--cabecera">

                                <div class="form-logo-upload form-logo-upload--drop" id="logoDropZone">
                                    <input type="file" name="ol_imagen" id="logoInput" accept=".jpg,.jpeg,.png,.webp" hidden>

                                    <div class="form-logo-preview form-logo-preview--drop logo-preview" id="logoPreview">
                                        <i class="fa-regular fa-image"></i>
                                        <p>
                                            <span>Selecciona</span> o arrastra tu imagen
                                        </p>
                                        <small>PNG, JPG o WEBP · máx. 2 MB</small>
                                    </div>
                                </div>
                                <div class="field-error" data-error-for="logoInput"></div>

                                <div class="form-group">
                                    <label for="ol_nombre">
                                        Nombre de la oferta <span class="field-required">*</span>
                                    </label>
                                    <?php renderInputPrincipal([
                                        'type' => 'text',
                                        'name' => 'ol_nombre',
                                        'id' => 'ol_nombre',
                                        'placeholder' => 'Ej: Ingeniero Civil Junior',
                                        'extraClass' => 'input-validar',
                                        'textColor' => '#374151',
                                    ]); ?>
                                    <div class="field-error" data-error-for="ol_nombre"></div>
                                </div>
                                <div class="form-group">
                                    <label for="ol_ubicacion">Ubicación</label>
                                    <?php renderInputPrincipal([
                                        'type' => 'text',
                                        'name' => 'ol_ubicacion',
                                        'id' => 'ol_ubicacion',
                                        'placeholder' => 'Ej: Chiclayo, Lambayeque',
                                        'textColor' => '#374151',
                                    ]); ?>
                                    <div class="field-error" data-error-for="ol_ubicacion"></div>
                                </div>

                                <div class="form-group form-group--url">
                                    <label for="ol_enlace">Enlace oficial</label>
                                    <?php renderInputPrincipal([
                                        'type' => 'url',
                                        'name' => 'ol_enlace',
                                        'id' => 'ol_enlace',
                                        'placeholder' => 'https://empresa.com/oferta',
                                        'textColor' => '#374151',
                                    ]); ?>
                                    <small class="field-help">Usa una sola URL oficial para mantener uniformidad.</small>
                                    <div class="field-error" data-error-for="ol_enlace"></div>
                                </div>
                            </div>
                        </div>

                        <!-- FILA 2: TIPO + FECHA DE FINALIZACIÓN -->
                        <div class="bolsa-form__grid bolsa-form__grid--dos">
                            <div class="form-group">
                                <label for="ol_tipo">
                                    Tipo <span class="field-required">*</span>
                                </label>
                                <?php renderSelectPrincipal([
                                    'name' => 'ol_tipo',
                                    'id' => 'ol_tipo',
                                    'selectedValue' => 'Tiempo Completo',
                                    'options' => [
                                        ['value' => 'Tiempo Completo', 'label' => 'Tiempo Completo'],
                                        ['value' => 'Medio Tiempo', 'label' => 'Medio Tiempo'],
                                        ['value' => 'Prácticas', 'label' => 'Prácticas'],
                                        ['value' => 'Freelance', 'label' => 'Freelance'],
                                        ['value' => 'Temporal', 'label' => 'Temporal'],
                                    ],
                                    'placeholder' => 'Seleccione el tipo',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                <div class="field-error" data-error-for="ol_tipo"></div>
                            </div>
                            <div class="form-group">
                                <label for="ol_fecha_finalizacion">Fecha de finalización</label>
                                <?php renderInputPrincipal([
                                    'type' => 'date',
                                    'name' => 'ol_fecha_finalizacion',
                                    'id' => 'ol_fecha_finalizacion',
                                    'textColor' => '#374151',
                                ]); ?>
                                <div class="field-error" data-error-for="ol_fecha_finalizacion"></div>
                            </div>
                        </div>

                        <!-- FILA: DESTACADO + ESTADO -->
                        <div class="bolsa-form__grid bolsa-form__grid--dos">
                            <div class="form-group bolsa-switch-field">
                                <input type="hidden" name="ol_destacado" value="0">
                                <div class="bolsa-switch-row">
                                    <div class="bolsa-switch-info">
                                        <p class="bolsa-switch-title">Destacado <i class="fa-solid fa-star"></i></p>
                                        <p class="bolsa-switch-text">Destacar oferta laboral</p>
                                    </div>
                                    <label class="bolsa-switch">
                                        <input type="checkbox" name="ol_destacado" id="ol_destacado" value="1">
                                        <span class="bolsa-switch__track"><span class="bolsa-switch__dot"></span></span>
                                    </label>
                                </div>
                            </div>

                            <div class="form-group bolsa-switch-field">
                                <input type="hidden" name="ol_estado" value="0">
                                <div class="bolsa-switch-row">
                                    <div class="bolsa-switch-info">
                                        <p class="bolsa-switch-title">Estado</p>
                                        <p class="bolsa-switch-text">Oferta laboral activa</p>
                                    </div>
                                    <label class="bolsa-switch">
                                        <input type="checkbox" name="ol_estado" id="ol_estado" value="1" checked>
                                        <span class="bolsa-switch__track"><span class="bolsa-switch__dot"></span></span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- FILA 3: DESCRIPCIÓN + PDF -->
                        <div class="bolsa-form__grid bolsa-form__grid--dos bolsa-form__grid--descripcion-pdf">
                            <div class="form-group">
                                <label for="ol_descripcion">
                                    Descripción <span class="field-required">*</span>
                                </label>
                                <?php renderInputPrincipal([
                                    'tag' => 'textarea',
                                    'name' => 'ol_descripcion',
                                    'id' => 'ol_descripcion',
                                    'placeholder' => 'Describe la oferta laboral, funciones y requisitos principales.',
                                    'extraClass' => 'input-validar bolsa-textarea-descripcion',
                                    'textColor' => '#374151',
                                    'attributes' => ['rows' => '7'],
                                ]); ?>
                                <div class="field-error" data-error-for="ol_descripcion"></div>
                            </div>

                            <div class="form-group">
                                <label for="ol_archivo">Archivo PDF de la oferta</label>
                                <div class="bolsa-upload-pdf" id="zone-ol-archivo">
                                    <input type="file" id="ol_archivo" name="ol_archivo" accept=".pdf" hidden>
                                    <div class="bolsa-upload-pdf__icon">
                                        <i class="fa-regular fa-file-pdf"></i>
                                    </div>
                                    <p class="bolsa-upload-pdf__title" id="bolsa-pdf-title">Selecciona o arrastra tu archivo</p>
                                    <p class="bolsa-upload-pdf__text" id="bolsa-pdf-text">PDF · máx. 10 MB</p>
                                </div>
                                <div class="field-error" data-error-for="ol_archivo"></div>
                            </div>
                        </div>

                        <!-- ACCIONES -->
                        <div class="form-actions">
                            <?php renderBotonSecundario([
                                'id' => 'btnCancelarOferta',
                                'tag' => 'button',
                                'type' => 'button',
                                'slot' => 'X Cancelar',
                                'bgColor' => '#858585',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#858585',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#858585',
                                'extraClass' => 'js-cancelar-oferta h-[42px] px-5 rounded-[8px] font-semibold justify-center',
                            ]); ?>

                            <?php renderBotonSecundario([
                                'id' => 'btnGuardarOferta',
                                'tag' => 'button',
                                'type' => 'submit',
                                'slot' => '✓ Guardar',
                                'bgColor' => '#C90000',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#C90000',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'extraClass' => 'js-guardar-oferta h-[40px] px-[18px] rounded-[8px] text-[14px] font-light justify-center',
                            ]); ?>
                        </div>
                    </form>
                </div>
                <!-- FIN VISTA 2 -->

            </main>

    <div class="modal-overlay" id="detalleOfertaModal">
        <div class="modal-card modal-card--detalle oferta-detalle-modal">

            <button type="button" class="modal-close oferta-detalle-close"
                data-close-modal="detalleOfertaModal" aria-label="Cerrar">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <article class="oferta-detalle-card oferta-detalle-card--activa">

                <div class="oferta-detalle-card__main">
                    <div class="oferta-detalle-card__header">
                        <div class="oferta-detalle-card__logo" id="detalleLogoWrapper">
                            <i class="fa-regular fa-image"></i>
                        </div>

                        <div class="oferta-detalle-card__title">
                            <div class="oferta-detalle-card__title-row">
                                <h3 id="modalTitulo"></h3>
                                <span class="oferta-detalle-status" id="modalCategoria"></span>
                            </div>
                            <p id="modalEmpresa"></p>
                        </div>
                    </div>

                    <p class="oferta-detalle-description" id="modalDescripcion"></p>

                    <div class="oferta-detalle-meta">
                        <span id="modalUbicacion"></span>
                        <span id="modalModalidad"></span>
                        <span id="modalJornada"></span>
                    </div>

                    <a href="#" target="_blank" class="oferta-detalle-link is-hidden" id="btnIrOferta">
                        <i class="fa-solid fa-link"></i>
                        <span>Enlace</span>
                    </a>
                </div>

                <div class="oferta-detalle-footer">
                    <?php renderBotonTerciario([
                        'id' => 'btnCerrarDetalleOferta',
                        'tag' => 'button',
                        'type' => 'button',
                        'slot' => 'Cerrar',
                        'attributes' => ['data-close-modal' => 'detalleOfertaModal'],
                        'bgColor' => '#858585',
                        'textColor' => '#FFFFFF',
                        'borderColor' => '#858585',
                        'hoverBgColor' => '#FFFFFF',
                        'hoverTextColor' => '#858585',
                        'extraClass' => 'rounded-[8px]',
                    ]); ?>

                    <?php if ($canEditOferta): ?>
                        <?php renderBotonTerciario([
                            'id' => 'btnEditarDesdeDetalle',
                            'tag' => 'button',
                            'type' => 'button',
                            'slot' => 'Editar',
                            'bgColor' => '#C90000',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#C90000',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#C90000',
                            'hoverBorderColor' => '#C90000',
                            'extraClass' => 'rounded-[8px]',
                        ]); ?>
                    <?php endif; ?>
                </div>

            </article>
        </div>
    </div>

    <div class="modal-overlay" id="modalEliminarOferta">
        <div class="modal-card modal-card--sm">
            <div class="delete-box">
                <i class="fa-regular fa-trash-can"></i>
                <div>
                    <h3>Eliminar oferta</h3>
                    <p id="textoEliminarOferta">¿Seguro que deseas eliminar esta oferta?</p>
                </div>
            </div>

            <form method="POST" action="<?php echo e($basePath ?? ''); ?>/api/portalweb/contenido/bolsa_laboral?action=eliminar" class="delete-actions">
                <input type="hidden" name="accion" value="eliminar_oferta">
                <input type="hidden" name="ol_id" id="ofertaIdEliminar" value="">
                <input type="hidden" name="redirect_to" value="<?php echo e($_SERVER['REQUEST_URI']); ?>">

                <button type="button" class="bolsa-btn-secondary" data-close-modal="modalEliminarOferta">
                    Cancelar
                </button>

                <button type="submit" class="bolsa-btn-danger">
                    Eliminar
                </button>
            </form>
        </div>
    </div>
        </section>
    </div>

    <?php if ($flash): ?>
        <div
            id="flashToast"
            data-type="<?php echo e($flash['tipo']); ?>"
            data-message="<?php echo e($flash['mensaje']); ?>">
        </div>
    <?php endif; ?>

    <!-- Scripts de Interfaz y Enrutamiento JavaScript -->
    <script>
        window.basePath = <?php echo json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/contenido/bolsa_laboral.js') ?>"></script>
</body>
</html>