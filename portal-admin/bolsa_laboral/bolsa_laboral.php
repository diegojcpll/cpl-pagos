<?php
$basePath = '/portal_cpl_1';
$pageTitle = 'Bolsa Laboral';
$currentSection = 'bolsa_laboral';

$estadisticas = [
    'total' => 5,
    'activas' => 3,
    'inactivas' => 1,
    'cerradas' => 1,
];

$ofertas = [
    [
        'id' => 1,
        'titulo' => 'Periodista Digital',
        'empresa' => 'RPP',
        'ubicacion' => 'Chiclayo, Lambayeque',
        'modalidad' => 'Presencial',
        'jornada' => 'Tiempo Completo',
        'categoria' => 'Medios de Comunicación',
        'descripcion' => 'Buscamos periodistas con experiencia en redacción web para cubrir noticias locales y nacionales.',
        'estado' => 'Activa',
        'requisitos' => [
            '2 años de experiencia',
            'Conocimiento SEO'
        ],
        'habilidades' => ['Manejo de redes', 'Redacción web']
    ],
    [
        'id' => 2,
        'titulo' => 'Analista de Sistemas',
        'empresa' => 'Banco BCP',
        'ubicacion' => 'Lima, Lima',
        'modalidad' => 'Híbrido',
        'jornada' => 'Tiempo Completo',
        'categoria' => 'Finanzas',
        'descripcion' => 'Requerimos analista con experiencia en desarrollo de software financiero y gestión de bases de datos.',
        'estado' => 'Activa',
        'requisitos' => [
            '3 años de experiencia',
            'SQL avanzado'
        ],
        'habilidades' => ['SQL', 'Python', 'Java']
    ],
    [
        'id' => 3,
        'titulo' => 'Diseñador UX/UI',
        'empresa' => 'Creativa Studio',
        'ubicacion' => 'Trujillo, La Libertad',
        'modalidad' => 'Remoto',
        'jornada' => 'Medio Tiempo',
        'categoria' => 'Diseño',
        'descripcion' => 'Se busca diseñador para interfaces web y móviles con experiencia en sistemas de diseño.',
        'estado' => 'Activa',
        'requisitos' => [
            'Experiencia en Figma',
            'Portafolio actualizado'
        ],
        'habilidades' => ['Figma', 'Prototipado', 'Design System']
    ],
    [
        'id' => 4,
        'titulo' => 'Asistente Administrativo',
        'empresa' => 'Corporación Norte',
        'ubicacion' => 'Chiclayo, Lambayeque',
        'modalidad' => 'Presencial',
        'jornada' => 'Tiempo Completo',
        'categoria' => 'Administración',
        'descripcion' => 'Apoyo en registro documental, seguimiento de procesos y coordinación interna.',
        'estado' => 'Inactiva',
        'requisitos' => [
            'Manejo de Office',
            'Organización documental'
        ],
        'habilidades' => ['Excel', 'Archivo', 'Redacción']
    ],
    [
        'id' => 5,
        'titulo' => 'Coordinador de Marketing',
        'empresa' => 'Marca Perú',
        'ubicacion' => 'Piura, Piura',
        'modalidad' => 'Presencial',
        'jornada' => 'Tiempo Completo',
        'categoria' => 'Marketing',
        'descripcion' => 'Planificación y ejecución de campañas para medios digitales y eventos institucionales.',
        'estado' => 'Cerrada',
        'requisitos' => [
            'Experiencia liderando campañas',
            'Análisis de resultados'
        ],
        'habilidades' => ['Meta Ads', 'Branding', 'Contenido']
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<body>
    <?php include __DIR__ . '/../partials/admin_topbar.php'; ?>
    
    <div class="admin-layout">
        <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">
            
            <main class="admin-page">

                <section class="bolsa-stats gap-4 ">
                    <article class="bolsa-stat-card">
                        <span class="bolsa-stat-card__label">Total Ofertas</span>
                        <strong
                            class="bolsa-stat-card__value bolsa-stat-card__value--blue"><?php echo $estadisticas['total']; ?></strong>
                    </article>

                    <article class="bolsa-stat-card">
                        <span class="bolsa-stat-card__label">Activas</span>
                        <strong
                            class="bolsa-stat-card__value bolsa-stat-card__value--green"><?php echo $estadisticas['activas']; ?></strong>
                    </article>

                    <article class="bolsa-stat-card">
                        <span class="bolsa-stat-card__label">Inactivas</span>
                        <strong
                            class="bolsa-stat-card__value bolsa-stat-card__value--orange"><?php echo $estadisticas['inactivas']; ?></strong>
                    </article>

                    <article class="bolsa-stat-card">
                        <span class="bolsa-stat-card__label">Cerradas</span>
                        <strong
                            class="bolsa-stat-card__value bolsa-stat-card__value--red"><?php echo $estadisticas['cerradas']; ?></strong>
                    </article>
                </section>

                <section class="bolsa-filters">
                    <div class="bolsa-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" placeholder="Buscar por puesto, empresa o ubicación...">
                    </div>

                    <select>
                        <option>Todos los estados</option>
                        <option>Activa</option>
                        <option>Inactiva</option>
                        <option>Cerrada</option>
                    </select>

                    <select>
                        <option>Todas las modalidades</option>
                        <option>Presencial</option>
                        <option>Híbrido</option>
                        <option>Remoto</option>
                    </select>
                    <div>
                        <a href="#" class="bolsa-btn-primary bolsa-btn-primary--filter" id="abrirNuevaOferta">
                            <i class="fa-solid fa-plus"></i>
                            <span>Nueva Oferta</span>
                        </a>
                    </div>

                </section>


                <section class="bolsa-list">
                    <?php foreach ($ofertas as $oferta): ?>
                        <?php
                        $estadoClase = strtolower(str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $oferta['estado']));
                        $jsonOferta = htmlspecialchars(json_encode($oferta, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        ?>
                        <article class="oferta-card ">
                            <div class="oferta-card__logo ">
                                <div class="oferta-card__logo-box">
                                    <i class="fa-regular fa-image"></i>
                                </div>
                                <span
                                    class="oferta-card__empresa"><?php echo htmlspecialchars($oferta['empresa']); ?></span>
                            </div>

                            <div class="oferta-card__body">
                                <div class="oferta-card__top">
                                    <div class="oferta-card__main">
                                        <div class="oferta-card__title-row">
                                            <h2><?php echo htmlspecialchars($oferta['titulo']); ?></h2>
                                            <span class="oferta-estado oferta-estado--<?php echo $estadoClase; ?>">
                                                <i class="fa-regular fa-circle"></i>
                                                <?php echo htmlspecialchars($oferta['estado']); ?>
                                            </span>
                                        </div>

                                        <div class="oferta-meta">
                                            <span><i class="fa-solid fa-location-dot"></i>
                                                <?php echo htmlspecialchars($oferta['ubicacion']); ?></span>
                                            <span><i class="fa-regular fa-building"></i>
                                                <?php echo htmlspecialchars($oferta['modalidad']); ?></span>
                                            <span><?php echo htmlspecialchars($oferta['jornada']); ?></span>
                                            <span
                                                class="oferta-categoria"><?php echo htmlspecialchars($oferta['categoria']); ?></span>
                                        </div>

                                        <p class="oferta-descripcion">
                                            <?php echo htmlspecialchars($oferta['descripcion']); ?>
                                        </p>

                                        <ul class="oferta-requisitos-inline">
                                            <?php foreach ($oferta['requisitos'] as $req): ?>
                                                <li><?php echo htmlspecialchars($req); ?></li>
                                            <?php endforeach; ?>
                                        </ul>

                                        <div class="oferta-tags">
                                            <?php foreach ($oferta['habilidades'] as $habilidad): ?>
                                                <span class="oferta-tag"><?php echo htmlspecialchars($habilidad); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="oferta-actions">
                                        <button type="button" class="oferta-action-btn js-ver-oferta"
                                            data-oferta="<?php echo $jsonOferta; ?>" title="Ver detalle">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>

                                        <button type="button" class="oferta-action-btn" title="Editar">
                                            <i class="fa-regular fa-pen-to-square"></i>
                                        </button>

                                        <button type="button" class="oferta-action-btn oferta-action-btn--danger"
                                            title="Eliminar">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <div class="bolsa-pagination">
                    <button type="button" class="bolsa-pagination__btn bolsa-pagination__btn--ghost">
                        <i class="fa-solid fa-chevron-left"></i>
                        <span>Anterior</span>
                    </button>

                    <div class="bolsa-pagination__pages">
                        <button type="button" class="bolsa-pagination__page is-active">1</button>
                        <button type="button" class="bolsa-pagination__page">2</button>
                        <button type="button" class="bolsa-pagination__page">3</button>
                    </div>

                    <button type="button" class="bolsa-pagination__btn bolsa-pagination__btn--ghost">
                        <span>Siguiente</span>
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            </main>
        </section>
    </div>

    <div class="modal-overlay" id="detalleOfertaModal">
        <div class="modal-detalle-oferta">
            <button type="button" class="modal-close" id="cerrarModalOferta" aria-label="Cerrar">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <h3>Detalle de Oferta</h3>

            <div class="modal-oferta__header">
                <div class="modal-oferta__logo">
                    <i class="fa-regular fa-image"></i>
                </div>

                <div class="modal-oferta__info">
                    <h2 id="modalTitulo">Periodista Digital</h2>
                    <p id="modalEmpresa">RPP</p>
                    <span class="modal-categoria" id="modalCategoria">Medios de Comunicación</span>
                </div>
            </div>

            <div class="modal-oferta__meta">
                <span id="modalUbicacion"><i class="fa-solid fa-location-dot"></i> Chiclayo, Lambayeque</span>
                <span id="modalModalidad"><i class="fa-regular fa-building"></i> Presencial</span>
                <span id="modalJornada">Tiempo Completo</span>
            </div>

            <p class="modal-oferta__descripcion" id="modalDescripcion"></p>

            <div class="modal-oferta__section">
                <h4>Requisitos</h4>
                <ul id="modalRequisitos"></ul>
            </div>

            <div class="modal-oferta__section">
                <h4>Habilidades</h4>
                <div class="modal-habilidades" id="modalHabilidades"></div>
            </div>

            <div class="modal-oferta__footer">
                <button type="button" class="bolsa-btn-secondary" id="btnCerrarModal">Cerrar</button>
                <button type="button" class="bolsa-btn-primary">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <span>Editar</span>
                </button>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalNuevaOferta">
        <div class="modal-form">
            <div class="modal-form__header">
                <div>
                    <h3>Nueva Oferta Laboral</h3>
                    <p class="modal-form__subtitle">Completa la información para publicar una nueva oferta</p>
                </div>

                <button type="button" class="modal-close" id="cerrarNuevaOferta" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form class="form-grid">
                <div class="form-logo-upload">
                    <div class="form-logo-preview">
                        <i class="fa-regular fa-image"></i>
                        <span>Logo empresa</span>
                    </div>

                    <div class="form-logo-actions">
                        <button type="button" class="btn-upload-logo">Subir logo</button>
                        <small>PNG, JPG hasta 2MB</small>
                    </div>
                </div>

                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label for="empresa">Empresa *</label>
                        <input type="text" id="empresa" placeholder="Nombre de la empresa">
                    </div>

                    <div class="form-group">
                        <label for="sector">Sector</label>
                        <input type="text" id="sector" placeholder="Ej: Tecnología, Salud...">
                    </div>
                </div>

                <div class="form-group">
                    <label for="puesto">Título del Puesto *</label>
                    <input type="text" id="puesto" placeholder="Ej: Desarrollador Frontend Senior">
                </div>

                <div class="form-row form-row--3">
                    <div class="form-group">
                        <label for="ubicacion">Ubicación</label>
                        <input type="text" id="ubicacion" placeholder="Ciudad, Región">
                    </div>

                    <div class="form-group">
                        <label for="modalidad">Modalidad</label>
                        <select id="modalidad">
                            <option>Presencial</option>
                            <option>Remoto</option>
                            <option>Híbrido</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="contrato">Tipo de Contrato</label>
                        <select id="contrato">
                            <option>Tiempo Completo</option>
                            <option>Medio Tiempo</option>
                            <option>Prácticas</option>
                            <option>Freelance</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="descripcionOferta">Descripción</label>
                    <textarea id="descripcionOferta"
                        placeholder="Describe el puesto y las responsabilidades..."></textarea>
                </div>

                <div class="form-group">
                    <label for="requisito">Requisitos</label>
                    <div class="input-plus">
                        <input type="text" id="requisito" placeholder="Ej: 2 años de experiencia">
                        <button type="button" class="input-plus__btn">+</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="habilidad">Habilidades / Etiquetas</label>
                    <div class="input-plus">
                        <input type="text" id="habilidad" placeholder="Ej: React, Figma, SEO...">
                        <button type="button" class="input-plus__btn">+</button>
                    </div>
                </div>

                <div class="form-group form-group--small">
                    <label for="estadoOferta">Estado de la Oferta</label>
                    <select id="estadoOferta">
                        <option>Activa</option>
                        <option>Inactiva</option>
                        <option>Cerrada</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" id="cancelarNuevaOferta">Cancelar</button>
                    <button type="submit" class="btn-submit">Publicar Oferta</button>
                </div>
            </form>
        </div>
    </div>
 
    <script src="<?php echo $basePath; ?>/assets/js/admin-menu.js"></script>
    <script src="<?php echo $basePath; ?>/assets/js/bolsa_laboral.js"></script>
</body>

</html>