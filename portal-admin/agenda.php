<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/basePath.php';
require_once dirname(__DIR__) . '/includes/public/components/render-components.php';
require_once dirname(__DIR__) . '/api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');

$pageTitle = 'Agenda';
$currentSection = 'contenido';
$currentSubsection = 'agenda';

$canViewAgenda = hasPermission('agenda', 'view');
$canCreateAgenda = hasPermission('agenda', 'create');
$canEditAgenda = hasPermission('agenda', 'edit');
$canDeleteAgenda = hasPermission('agenda', 'delete');

if (!$canViewAgenda) {
    $canCreateAgenda = false;
    $canEditAgenda = false;
    $canDeleteAgenda = false;
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('estadoTexto')) {
    function estadoTexto($estado): string
    {
        return ((int) $estado === 1) ? 'Activo' : 'Inactivo';
    }
}

if (!function_exists('tipoVista')) {
    function tipoVista(string $codigo, string $nombre): string
    {
        $codigo = strtoupper(trim($codigo));
        $nombreNormalizado = mb_strtolower(trim($nombre), 'UTF-8');

        if ($codigo === 'C' || $nombreNormalizado === 'curso') {
            return 'Curso';
        }

        if ($codigo === 'E' || $nombreNormalizado === 'evento') {
            return 'Evento';
        }

        return $nombre;
    }
}

if (!function_exists('tipoMediaAgenda')) {
    function tipoMediaAgenda(string $nombreArchivo, string $mime = ''): string
    {
        $extension = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
        $mime = strtolower(trim($mime));

        if (str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return 'img';
        }

        if (str_starts_with($mime, 'video/') || in_array($extension, ['mp4', 'webm', 'mov'], true)) {
            return 'vid';
        }

        if ($extension === 'pdf' || $mime === 'application/pdf') {
            return 'pdf';
        }

        return 'doc';
    }
}

$eventos = [];
$tiposAgenda = [];
$errorAgenda = '';
$ambientesAgenda = [];
$multimediaAgenda = [];

try {
    $conn = getConnection();

    $sqlTipos = "SELECT
                    tce_id,
                    tce_tipo,
                    tce_nombre,
                    tce_estado
                FROM TIPO_CURSO_EVENTO
                WHERE tce_estado = 1
                ORDER BY tce_nombre ASC";

    $resultadoTipos = $conn->query($sqlTipos);

    if ($resultadoTipos) {
        while ($row = $resultadoTipos->fetch_assoc()) {
            $tiposAgenda[] = [
                'id' => (int) $row['tce_id'],
                'codigo' => $row['tce_tipo'],
                'nombre' => $row['tce_nombre'],
                'estado' => (int) $row['tce_estado'],
                'tipo_vista' => tipoVista($row['tce_tipo'], $row['tce_nombre'])
            ];
        }
    }
    $sqlMultimedia = "SELECT
                    med_id,
                    med_nombre,
                    med_tipo,
                    med_mime,
                    med_tamanio,
                    med_ruta,
                    med_created_at
                FROM multimedia
                ORDER BY med_id DESC";
    $resultadoMultimedia = $conn->query($sqlMultimedia);

    if ($resultadoMultimedia) {
        while ($row = $resultadoMultimedia->fetch_assoc()) {
            $nombreArchivo = $row['med_nombre'] ?? basename($row['med_ruta'] ?? '');
            $rutaArchivo = $row['med_ruta'] ?? '';
            $mimeArchivo = $row['med_mime'] ?? '';
            $sizeArchivo = (int) ($row['med_tamanio'] ?? 0);

            $tipoArchivo = strtolower(trim($row['med_tipo'] ?? ''));

            if (!in_array($tipoArchivo, ['img', 'vid', 'doc', 'pdf'], true)) {
                $tipoArchivo = tipoMediaAgenda($nombreArchivo, $mimeArchivo);
            }

            $multimediaAgenda[] = [
                'id' => (int) $row['med_id'],
                'nombre' => $nombreArchivo,
                'ruta' => $rutaArchivo,
                'tipo' => $tipoArchivo,
                'size' => $sizeArchivo,
                'size_label' => $sizeArchivo > 0
                    ? (($sizeArchivo >= 1048576)
                        ? number_format($sizeArchivo / 1048576, 1) . ' MB'
                        : max(1, round($sizeArchivo / 1024)) . ' KB')
                    : '—'
            ];
        }
    }

    $sqlAmbientes = "SELECT
                    id,
                    nombre,
                    capacidad,
                    precio_base,
                    ruta_imagen,
                    estado
                FROM ambiente
                WHERE estado = 1
                ORDER BY nombre ASC";

    $resultadoAmbientes = $conn->query($sqlAmbientes);

    if ($resultadoAmbientes) {
        while ($row = $resultadoAmbientes->fetch_assoc()) {
            $nombreAmbiente = trim((string) ($row['nombre'] ?? 'Ambiente'));
            $capacidad = (int) ($row['capacidad'] ?? 0);
            $precioBase = (float) ($row['precio_base'] ?? 0);
            $rutaImagen = trim((string) ($row['ruta_imagen'] ?? ''));

            $caracteristicas = [];

            if ($capacidad > 0) {
                $caracteristicas[] = 'Aforo ' . $capacidad . ' personas';
            }

            if (stripos($nombreAmbiente, 'auditorio') !== false) {
                $caracteristicas[] = 'Escenario';
                $caracteristicas[] = 'Iluminación profesional';
                $caracteristicas[] = 'Sistema de sonido avanzado';
            } elseif (stripos($nombreAmbiente, 'jardín') !== false || stripos($nombreAmbiente, 'jardin') !== false) {
                $caracteristicas[] = 'Espacio exterior';
            } elseif (stripos($nombreAmbiente, 'sala') !== false) {
                $caracteristicas[] = 'Espacio de reuniones';
            }

            $ambientesAgenda[] = [
                'id' => (int) $row['id'],
                'nombre' => $nombreAmbiente,
                'capacidad' => $capacidad,
                'precio_base' => $precioBase,
                'ruta_imagen' => $rutaImagen,
                'estado' => (int) $row['estado'],
                'estado_texto' => ((int) $row['estado'] === 1) ? 'disponible' : 'inactivo',
                'descripcion' => 'Ambiente disponible para cursos y eventos.',
                'caracteristicas' => $caracteristicas,
                'mapa_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($nombreAmbiente . ' colegio de periodistas lambayeque')
            ];
        }
    }
    $adjuntosPorEvento = [];

    $sqlAdjuntos = "SELECT
                    cea_id,
                    ce_id,
                    cea_nombre_original,
                    cea_ruta,
                    cea_tipo,
                    cea_mime,
                    cea_size,
                    cea_estado
                FROM CURSO_EVENTO_ARCHIVO
                WHERE cea_estado = 1
                ORDER BY cea_id ASC";

    $resultadoAdjuntos = $conn->query($sqlAdjuntos);

    if ($resultadoAdjuntos) {
        while ($row = $resultadoAdjuntos->fetch_assoc()) {
            $ceIdAdjunto = (int) $row['ce_id'];

            if (!isset($adjuntosPorEvento[$ceIdAdjunto])) {
                $adjuntosPorEvento[$ceIdAdjunto] = [];
            }

            $adjuntosPorEvento[$ceIdAdjunto][] = [
                'id' => (int) $row['cea_id'],
                'cea_id' => (int) $row['cea_id'],
                'ce_id' => $ceIdAdjunto,
                'nombre' => $row['cea_nombre_original'],
                'ruta' => $row['cea_ruta'],
                'tipo' => $row['cea_tipo'],
                'mime' => $row['cea_mime'],
                'size' => (int) $row['cea_size'],
                'size_label' => ((int) $row['cea_size'] > 0)
                    ? (((int) $row['cea_size'] >= 1048576)
                        ? number_format(((int) $row['cea_size']) / 1048576, 1) . ' MB'
                        : max(1, round(((int) $row['cea_size']) / 1024)) . ' KB')
                    : '—'
            ];
        }
    }
    $sqlEventos = "SELECT
                ce.ce_id,
                ce.tce_id,
                ce.ambiente_id,
                ce.ce_conc_id,
                ce.ce_nombre,
                ce.ce_descripcion,
                ce.ce_fecha_inicio,
                ce.ce_fecha_fin,
                ce.ce_costo_colegiado,
                ce.ce_costo_externo,
                ce.ce_horas,
                ce.ce_creditos,
                ce.ce_archivo,
                ce.ce_enlace,
                ce.ce_estado,
                tce.tce_tipo,
                tce.tce_nombre
            FROM CURSO_EVENTO ce
            INNER JOIN TIPO_CURSO_EVENTO tce
                ON ce.tce_id = tce.tce_id
            ORDER BY ce.ce_fecha_inicio ASC";

    $resultadoEventos = $conn->query($sqlEventos);

    if ($resultadoEventos) {
        while ($row = $resultadoEventos->fetch_assoc()) {
            $fechaInicio = !empty($row['ce_fecha_inicio'])
                ? date('Y-m-d', strtotime($row['ce_fecha_inicio']))
                : '';

            $fechaFin = !empty($row['ce_fecha_fin'])
                ? date('Y-m-d', strtotime($row['ce_fecha_fin']))
                : '';

            $horaInicio = !empty($row['ce_fecha_inicio'])
                ? date('H:i', strtotime($row['ce_fecha_inicio']))
                : '';

            $horaFin = !empty($row['ce_fecha_fin'])
                ? date('H:i', strtotime($row['ce_fecha_fin']))
                : '';

            $eventos[] = [
                'id' => (int) $row['ce_id'],
                'ce_id' => (int) $row['ce_id'],
                'tce_id' => (int) $row['tce_id'],
                'ambiente_id' => (int) ($row['ambiente_id'] ?? 0),

                'tipo' => tipoVista($row['tce_tipo'], $row['tce_nombre']),
                'tipo_nombre' => $row['tce_nombre'],
                'tipo_codigo' => $row['tce_tipo'],

                'titulo' => $row['ce_nombre'],
                'descripcion' => $row['ce_descripcion'],

                'fecha' => $fechaInicio,
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'hora_inicio' => $horaInicio,
                'hora_fin' => $horaFin,

                'costo_colegiado' => (float) $row['ce_costo_colegiado'],
                'costo_externo' => (float) $row['ce_costo_externo'],
                'horas' => (int) $row['ce_horas'],
                'creditos' => (int) $row['ce_creditos'],

                'archivo' => $row['ce_archivo'] ?? '',
                'enlace' => $row['ce_enlace'] ?? '',

                'ce_archivo' => $row['ce_archivo'] ?? '',
                'ce_enlace' => $row['ce_enlace'] ?? '',

                'adjuntos' => $adjuntosPorEvento[(int) $row['ce_id']] ?? [],

                'estado' => estadoTexto($row['ce_estado']),
                'estado_id' => (int) $row['ce_estado']
            ];
        }
    }
} catch (Throwable $e) {
    $errorAgenda = 'No se pudo cargar la agenda: ' . $e->getMessage();
}

$hoy = (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d');
$totalActividades = count($eventos);
$totalCursos = 0;
$totalEventos = 0;
$totalInactivos = 0;

foreach ($eventos as $evento) {
    if (mb_strtolower($evento['tipo'], 'UTF-8') === 'curso') {
        $totalCursos++;
    }

    if (mb_strtolower($evento['tipo'], 'UTF-8') === 'evento') {
        $totalEventos++;
    }

    if ((int) $evento['estado_id'] === 0) {
        $totalInactivos++;
    }
}

$adminHead = __DIR__ . '/partials/admin_head.php';
$adminTopbar = __DIR__ . '/partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/partials/admin_sidebar.php';

?>

<!DOCTYPE html>
<html lang="es">

<?php require_once $adminHead; ?>

<body>

    <?php require_once $adminTopbar; ?>

    <div class="admin-layout" id="adminLayout">

        <?php require_once $adminSidebar; ?>

        <section class="admin-content">
            <main class="admin-page page">

                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo e($basePath); ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Contenido</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current">Agenda</span>

                </nav>

                <!-- VISTA 1: LISTADO DE AGENDA -->
                <div id="vistaListaAgenda">

                <!-- Encabezado del mantenimiento: mismas clases que
                     Categorías (mantenimientos.css) para que el título y
                     el breadcrumb se vean idénticos en todo el panel. -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1>
                            <i class="fa-solid <?php echo e($moduleIcon); ?>" aria-hidden="true"></i>
                            Agenda
                        </h1>
                        <p>Administra cursos y eventos del colegio.</p>
                    </div>

                    <?php if ($canCreateAgenda): ?>
                        <?php renderBotonPrincipal([
                            'id' => 'openNuevoModal',
                            'tag' => 'button',
                            'type' => 'button',
                            'icon' => $basePath . '/assets/img/plus_app.svg',
                            'slot' => 'Nuevo Curso / Evento',
                            'bgColor' => '#C90000',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#C90000',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#C90000',
                            'iconColor' => '#FFFFFF',
                            'iconHoverColor' => '#C90000',
                            'extraClass' => 'agenda-btn-primary--filter rounded-[8px]',
                        ]); ?>
                    <?php endif; ?>
                </div>

                <!-- Estilo visual desde el componente compartido admin.css
                     (.admin-metrics/.metric-card). Las clases agenda-stat-card*
                     se conservan porque assets/js/agenda.js las usa para saber
                     en qué tarjeta se hizo clic y filtrar la tabla. -->
                <section class="agenda-stats admin-metrics">
                    <article class="metric-card metric-card--gray metric-card--clickable agenda-stat-card agenda-stat-card--total">
                        <div class="metric-card__icon">
                            <i class="fa-solid fa-calendar-days"></i>
                        </div>
                        <div class="metric-card__data">
                            <span class="metric-card__value"><?php echo $totalActividades; ?></span>
                            <span class="metric-card__label">Total actividades</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--green metric-card--clickable agenda-stat-card agenda-stat-card--cursos">
                        <div class="metric-card__icon">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <div class="metric-card__data">
                            <span class="metric-card__value"><?php echo $totalCursos; ?></span>
                            <span class="metric-card__label">Cursos</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--yellow metric-card--clickable agenda-stat-card agenda-stat-card--eventos">
                        <div class="metric-card__icon">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <div class="metric-card__data">
                            <span class="metric-card__value"><?php echo $totalEventos; ?></span>
                            <span class="metric-card__label">Eventos</span>
                        </div>
                    </article>

                    <article class="metric-card metric-card--red metric-card--clickable agenda-stat-card agenda-stat-card--cerrados">
                        <div class="metric-card__icon">
                            <i class="fa-solid fa-ban"></i>
                        </div>
                        <div class="metric-card__data">
                            <span class="metric-card__value"><?php echo $totalInactivos; ?></span>
                            <span class="metric-card__label">Inactivos</span>
                        </div>
                    </article>
                </section>

                <?php if (!empty($errorAgenda)): ?>
                    <div class="agenda-alert agenda-alert--error">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span><?php echo e($errorAgenda); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!$canViewAgenda): ?>
                    <div class="agenda-alert agenda-alert--warning">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>No tienes permisos para ver o modificar la agenda.</span>
                    </div>
                <?php endif; ?>

                <section class="agenda-toolbar panel">
                    <div class="agenda-toolbar__main">
                        <div class="filters filters--agenda">

                            <div class="agenda-toolbar__secondary">
                                <div class="view-switch">
                                    <button type="button" class="view-switch__item is-active" data-view="calendario">
                                        <i class="fa-regular fa-calendar-days"></i>
                                        <span>Calendario</span>
                                    </button>

                                    <button type="button" class="view-switch__item" data-view="lista">
                                        <i class="fa-solid fa-list"></i>
                                        <span>Lista</span>
                                    </button>
                                </div>
                            </div>

                            <div class="filter-field filter-field--search">
                                <div class="searchbar">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    <input type="search" id="agendaSearchInput"
                                        placeholder="Buscar por nombre o descripción" autocomplete="off">
                                </div>
                            </div>

                            <div class="filter-field">
                                <div class="custom-select" id="agendaTypeSelect">
                                    <input type="hidden" id="agendaTypeFilter" value="">

                                    <button type="button" class="custom-select__trigger" id="agendaTypeFilterTrigger"
                                        aria-expanded="false">
                                        <span id="agendaTypeFilterLabel">Todas las actividades</span>
                                        <i class="fa-solid fa-chevron-down"></i>
                                    </button>

                                    <div class="custom-select__menu" id="agendaTypeFilterMenu">
                                        <button type="button" class="custom-select__option is-active" data-value="">
                                            Todas las actividades
                                        </button>

                                        <?php foreach ($tiposAgenda as $tipo): ?>
                                            <button type="button" class="custom-select__option"
                                                data-value="<?php echo e($tipo['nombre']); ?>">
                                                <?php echo e($tipo['nombre']); ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="agenda-clear-btn" id="agendaClearFiltersBtn">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                                <span>Limpiar</span>
                            </button>

                        </div>
                    </div>
                </section>

                <section class="agenda-panel" id="agendaCalendarPanel">
                    <div class="calendar-panel">

                        <div class="calendar-panel__header">
                            <div class="calendar-panel__title-block">
                                <h2 id="calendarMonthTitle">Agenda</h2>

                                <div class="calendar-panel__legend-inline">
                                    <span class="agenda-legend__item">
                                        <span class="agenda-legend__dot agenda-legend__dot--curso"></span>
                                        Cursos
                                    </span>

                                    <span class="agenda-legend__item">
                                        <span class="agenda-legend__dot agenda-legend__dot--evento"></span>
                                        Eventos
                                    </span>
                                </div>
                            </div>

                            <div class="calendar-panel__actions">
                                <button type="button" class="calendar-nav-btn" id="calNavPrev">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </button>

                                <button type="button" class="calendar-today-btn" id="calNavToday">
                                    Hoy
                                </button>

                                <button type="button" class="calendar-nav-btn" id="calNavNext">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="agenda-calendar-card">
                            <div class="calendar__weekdays">
                                <span>Domingo</span>
                                <span>Lunes</span>
                                <span>Martes</span>
                                <span>Miércoles</span>
                                <span>Jueves</span>
                                <span>Viernes</span>
                                <span>Sábado</span>
                            </div>

                            <div class="calendar__grid" id="agendaCalendarGrid"></div>
                        </div>

                    </div>
                </section>

                <section class="agenda-panel is-hidden" id="agendaListPanel">
                    <div class="panel">
                        <div class="panel__header">
                            <div>
                                <h2>Listado de actividades</h2>
                                <p>Vista general de cursos y eventos registrados.</p>
                            </div>
                        </div>

                        <div class="list-table" id="agendaListTable"></div>
                        <div class="agenda-pagination is-hidden" id="agendaPagination">
                            <button type="button" class="agenda-pagination__btn" id="agendaPrevPage">
                                <i class="fa-solid fa-chevron-left"></i>
                                <span>Anterior</span>
                            </button>

                            <div class="agenda-pagination__pages" id="agendaPaginationPages"></div>

                            <button type="button" class="agenda-pagination__btn" id="agendaNextPage">
                                <span>Siguiente</span>
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </section>

                </div>
                <!-- FIN VISTA 1 -->

                <?php if ($canCreateAgenda): ?>
                    <!-- VISTA 2: FORMULARIO NUEVO CURSO/EVENTO A PANTALLA
                         COMPLETA (antes modal; el formulario tiene imagen,
                         adjuntos, fechas, costos y ambiente con mapa, no cabía
                         sin scroll interno ni apretando espacios, así que pasa
                         a su propia pantalla, mismo mecanismo de vistas usado
                         en Datos del colegiado/Información laboral/
                         Convocatoria/Curso-Evento/Sanciones/Comisiones/Bolsa
                         laboral). -->
                    <div id="modalNuevo" hidden>
                        <div class="modal modal--lg modal--compact">
                            <div class="modal__header">
                                <div class="modal__header-copy">
                                    <h2>Crear Curso o Evento</h2>
                                    <p>Completa la información del curso o evento.</p>
                                </div>

                                <div class="modal__header-actions">
                                    <button type="button" class="modal__back-button" data-close-modal="modalNuevo">
                                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                        <span>Volver al listado</span>
                                    </button>
                                </div>
                            </div>

                            <div class="modal__body">
                                <div class="modal-section">
                                    <div class="modal-section__title">
                                        <h3>Información principal</h3>
                                        <p>Los campos marcados con asterisco son obligatorios.</p>
                                    </div>
                                    <div class="agenda-create-form">

                                        <!-- BLOQUE SUPERIOR -->
                                        <div class="agenda-top-layout">
                                            <!-- COLUMNA DERECHA -->
                                            <div class="agenda-top-layout__content">

                                                <div class="agenda-row agenda-row--3">
                                                    <div class="form-field">
                                                        <label for="nuevoCategoriaAgenda">Tipo <span
                                                                class="field-required">*</span></label>
                                                        <select id="nuevoCategoriaAgenda" data-cs-select>
                                                            <option value="E">Evento</option>
                                                            <option value="C">Curso</option>
                                                        </select>
                                                        <div class="field-error" id="nuevoCategoriaAgendaError"></div>

                                                    </div>

                                                    <div class="form-field">
                                                        <label for="nuevoTipo">Categoría <span class="field-required">*</span></label>
                                                        <select id="nuevoTipo" data-cs-select>
                                                            <option value="">Seleccionar categoría</option>
                                                        </select>
                                                        <div class="field-error" id="nuevoTipoError"></div>
                                                    </div>
                                                    <div class="form-field">
                                                        <label for="nuevoTitulo">Nombre <span class="field-required">*</span></label>
                                                        <input type="text" id="nuevoTitulo" maxlength="150"
                                                            placeholder="Nombre de la actividad">
                                                        <div class="field-error" id="nuevoTituloError"></div>
                                                    </div>
                                                </div>

                                                <div class="form-field">
                                                    <label for="nuevoDescripcion">Descripción</label>
                                                    <textarea id="nuevoDescripcion" maxlength="255"
                                                        placeholder="Descripción de la actividad"></textarea>
                                                    <div class="field-error" id="nuevoDescripcionError"></div>

                                                </div>

                                            </div>
                                        </div>
                                        <div class="agenda-attachments-section">
                                            <div class="agenda-attachments-header">
                                                <div>
                                                    <h3>Archivos adjuntos</h3>
                                                    <p>Agrega imágenes, videos, PDF o documentos relacionados.</p>
                                                </div>

                                                <button type="button" class="agenda-attachments-add" id="btnAbrirModalAdjuntosAgenda">
                                                    <i class="fa-solid fa-plus"></i>
                                                    Agregar archivos
                                                </button>
                                            </div>

                                            <div class="agenda-attachments-grid" id="agendaAdjuntosPreview">
                                                <div class="agenda-attachments-empty" id="agendaAdjuntosEmpty">
                                                    <i class="fa-regular fa-folder-open"></i>
                                                    <span>Aún no hay archivos adjuntos.</span>
                                                </div>
                                            </div>
                                            <input type="file" id="nuevoArchivosAdjuntos" name="archivos_adjuntos[]"
                                                accept="image/png,image/jpeg,image/webp,video/mp4,application/pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                                                multiple hidden>
                                        </div>

                                        <!-- FECHAS -->
                                        <div class="agenda-row agenda-row--4">
                                            <div class="form-field">
                                                <label for="nuevoFechaInicio">Fecha de inicio <span
                                                        class="field-required">*</span></label>
                                                <input type="date" id="nuevoFechaInicio">
                                                <div class="field-error" id="nuevoFechaInicioError"></div>

                                            </div>

                                            <div class="form-field">
                                                <label for="nuevoHoraInicio">Hora de inicio <span
                                                        class="field-required">*</span></label>
                                                <input type="time" id="nuevoHoraInicio">
                                                <div class="field-error" id="nuevoHoraInicioError"></div>

                                            </div>

                                            <div class="form-field">
                                                <label for="nuevoFechaFin">Fecha de fin <span class="field-required">*</span></label>
                                                <input type="date" id="nuevoFechaFin">
                                                <div class="field-error" id="nuevoFechaFinError"></div>
                                            </div>

                                            <div class="form-field">
                                                <label for="nuevoHoraFin">Hora de fin <span class="field-required">*</span></label>
                                                <input type="time" id="nuevoHoraFin">
                                                <div class="field-error" id="nuevoHoraFinError"></div>
                                            </div>
                                        </div>



                                        <!-- COSTOS -->
                                        <div class="agenda-row agenda-row--4">
                                            <div class="form-field">
                                                <label for="nuevoCostoColegiado">Costo colegiado</label>
                                                <input type="number" id="nuevoCostoColegiado" min="0" step="0.01" placeholder="0.00">
                                                <div class="field-error" id="nuevoCostoColegiadoError"></div>

                                            </div>

                                            <div class="form-field">
                                                <label for="nuevoCostoExterno">Costo externo</label>
                                                <input type="number" id="nuevoCostoExterno" min="0" step="0.01" placeholder="0.00">
                                                <div class="field-error" id="nuevoCostoExternoError"></div>

                                            </div>
                                            <div class="form-field">
                                                <label for="nuevoHoras">Horas</label>
                                                <input type="number" id="nuevoHoras" min="0" step="1">
                                                <div class="field-error" id="nuevoHorasError"></div>

                                            </div>

                                            <div class="form-field">
                                                <label for="nuevoCreditos">Créditos</label>
                                                <input type="number" id="nuevoCreditos" min="0" step="1">
                                                <div class="field-error" id="nuevoCreditosError"></div>

                                            </div>
                                        </div>

                                        <div class="agenda-row agenda-row--2">

                                            <div class="form-field">
                                                <label for="nuevoEnlace">Enlace</label>
                                                <input type="url" id="nuevoEnlace" maxlength="255" placeholder="https://ejemplo.com">
                                                <div class="field-error" id="nuevoEnlaceError"></div>

                                            </div>

                                            <div class="form-field">
                                                <label for="nuevoEstado">Estado</label>
                                                <select id="nuevoEstado" data-cs-select>
                                                    <option value="1">Activo</option>
                                                    <option value="0">Inactivo</option>
                                                </select>
                                                <div class="field-error" id="nuevoEstadoError"></div>

                                            </div>
                                        </div>



                                        <!-- AMBIENTE -->
                                        <div class="agenda-ambiente-card">
                                            <div class="agenda-ambiente-card__title">
                                                <i class="fa-solid fa-location-dot"></i>
                                                <span>Seleccionar Ambiente</span>
                                            </div>

                                            <select id="nuevoAmbiente" data-cs-select>
                                                <option value="">Selecciona un ambiente</option>
                                                <?php foreach ($ambientesAgenda as $ambiente): ?>
                                                    <option value="<?php echo (int) $ambiente['id']; ?>">
                                                        <?php echo e($ambiente['nombre']); ?>
                                                        <?php if ((int) $ambiente['capacidad'] > 0): ?>
                                                            - <?php echo (int) $ambiente['capacidad']; ?> personas
                                                        <?php endif; ?>
                                                        <?php if ((float) $ambiente['precio_base'] > 0): ?>
                                                            - S/<?php echo number_format((float) $ambiente['precio_base'], 2); ?>
                                                        <?php endif; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <div id="agendaAmbientePreview"
                                                class="agenda-ambiente-preview agenda-ambiente-preview--empty">
                                                <div class="agenda-ambiente-preview__empty">
                                                    <i class="fa-regular fa-building"></i>
                                                    <span>Selecciona un ambiente para ver su detalle.</span>
                                                </div>
                                            </div>

                                            <button type="button" class="agenda-map-btn" id="btnVerMapaAmbiente">
                                                <i class="fa-solid fa-location-dot"></i>
                                                Ver ambientes en mapa
                                            </button>

                                            <div class="field-error" id="nuevoAmbienteError"></div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <div class="modal__footer">
                                <button type="button" class="btn btn-secondary" data-close-modal="modalNuevo">
                                    Cancelar
                                </button>

                                <button type="button" class="btn btn-primary" id="btnGuardarNuevo">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span>Guardar</span>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($canEditAgenda): ?>
                    <!-- VISTA 2: FORMULARIO EDITAR CURSO/EVENTO A PANTALLA
                         COMPLETA (mismo motivo/mecanismo que el de arriba). -->
                    <div id="modalEditar" hidden>
                        <div class="modal modal--lg modal--compact">
                            <div class="modal__header">
                                <div class="modal__header-copy">
                                    <h2>Editar Curso o Evento</h2>
                                    <p>Actualiza la información del curso o evento.</p>
                                </div>

                                <div class="modal__header-actions">
                                    <button type="button" class="modal__back-button" data-close-modal="modalEditar">
                                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                        <span>Volver al listado</span>
                                    </button>
                                </div>
                            </div>

                            <div class="modal__body">
                                <input type="hidden" id="editId">
                                <input type="hidden" id="editArchivoActual">

                                <div class="modal-section">
                                    <div class="modal-section__title">
                                        <h3>Información principal</h3>
                                        <p>Los campos marcados con asterisco son obligatorios.</p>
                                    </div>

                                    <div class="agenda-create-form">

                                        <!-- BLOQUE SUPERIOR -->
                                        <div class="agenda-top-layout">
                                            <div class="agenda-top-layout__content">

                                                <div class="agenda-row agenda-row--3">
                                                    <div class="form-field">
                                                        <label for="editTipo">Categoría <span class="field-required">*</span></label>
                                                        <select id="editTipo" data-cs-select>
                                                            <option value="">Seleccionar categoría</option>
                                                            <?php foreach ($tiposAgenda as $tipo): ?>
                                                                <option value="<?php echo (int) $tipo['id']; ?>">
                                                                    <?php echo e($tipo['nombre']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <div class="field-error" id="editTipoError"></div>
                                                    </div>

                                                    <div class="form-field">
                                                        <label for="editTitulo">Nombre <span class="field-required">*</span></label>
                                                        <input type="text" id="editTitulo" maxlength="150"
                                                            placeholder="Nombre de la actividad">
                                                        <div class="field-error" id="editTituloError"></div>
                                                    </div>


                                                </div>

                                                <div class="form-field">
                                                    <label for="editDescripcion">Descripción</label>
                                                    <textarea id="editDescripcion" maxlength="255"
                                                        placeholder="Descripción de la actividad"></textarea>
                                                    <div class="field-error" id="editDescripcionError"></div>
                                                </div>

                                            </div>
                                        </div>

                                        <!-- ARCHIVOS ADJUNTOS -->
                                        <div class="agenda-attachments-section">
                                            <div class="agenda-attachments-header">
                                                <div>
                                                    <h3>Archivos adjuntos</h3>
                                                    <p>Agrega imágenes, videos, PDF o documentos relacionados.</p>
                                                </div>

                                                <button type="button" class="agenda-attachments-add"
                                                    id="btnAbrirModalAdjuntosEditarAgenda">
                                                    <i class="fa-solid fa-plus"></i>
                                                    Agregar archivos
                                                </button>
                                            </div>

                                            <div class="agenda-attachments-grid" id="editAgendaAdjuntosPreview">
                                                <div class="agenda-attachments-empty">
                                                    <i class="fa-regular fa-folder-open"></i>
                                                    <span>Aún no hay archivos adjuntos.</span>
                                                </div>
                                            </div>

                                            <input type="file" id="editArchivosAdjuntos" name="archivos_adjuntos[]"
                                                accept="image/png,image/jpeg,image/webp,video/mp4,application/pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                                                multiple hidden>
                                        </div>

                                        <!-- FECHAS -->
                                        <div class="agenda-row agenda-row--4">
                                            <div class="form-field">
                                                <label for="editFecha">Fecha de inicio <span class="field-required">*</span></label>
                                                <input type="date" id="editFecha">
                                                <div class="field-error" id="editFechaInicioError"></div>
                                            </div>

                                            <div class="form-field">
                                                <label for="editHoraInicio">Hora de inicio <span class="field-required">*</span></label>
                                                <input type="time" id="editHoraInicio">
                                                <div class="field-error" id="editHoraInicioError"></div>
                                            </div>

                                            <div class="form-field">
                                                <label for="editFechaFin">Fecha de fin <span class="field-required">*</span></label>
                                                <input type="date" id="editFechaFin">
                                                <div class="field-error" id="editFechaFinError"></div>
                                            </div>

                                            <div class="form-field">
                                                <label for="editHoraFin">Hora de fin <span class="field-required">*</span></label>
                                                <input type="time" id="editHoraFin">
                                                <div class="field-error" id="editHoraFinError"></div>
                                            </div>
                                        </div>

                                        <!-- COSTOS -->
                                        <div class="agenda-row agenda-row--4">
                                            <div class="form-field">
                                                <label for="editCostoColegiado">Costo colegiado</label>
                                                <input type="number" id="editCostoColegiado" min="0" step="0.01" placeholder="0.00">
                                                <div class="field-error" id="editCostoColegiadoError"></div>
                                            </div>

                                            <div class="form-field">
                                                <label for="editCostoExterno">Costo externo</label>
                                                <input type="number" id="editCostoExterno" min="0" step="0.01" placeholder="0.00">
                                                <div class="field-error" id="editCostoExternoError"></div>
                                            </div>

                                            <div class="form-field">
                                                <label for="editHoras">Horas</label>
                                                <input type="number" id="editHoras" min="0" step="1">
                                                <div class="field-error" id="editHorasError"></div>
                                            </div>

                                            <div class="form-field">
                                                <label for="editCreditos">Créditos</label>
                                                <input type="number" id="editCreditos" min="0" step="1">
                                                <div class="field-error" id="editCreditosError"></div>
                                            </div>
                                        </div>

                                        <div class="agenda-row agenda-row--2">
                                            <div class="form-field">
                                                <label for="editEnlace">Enlace</label>
                                                <input type="url" id="editEnlace" maxlength="255" placeholder="https://ejemplo.com">
                                                <div class="field-error" id="editEnlaceError"></div>
                                            </div>
                                            <div class="form-field">
                                                <label for="editEstado">Estado</label>
                                                <select id="editEstado" data-cs-select>
                                                    <option value="1">Activo</option>
                                                    <option value="0">Inactivo</option>
                                                </select>
                                                <div class="field-error" id="editEstadoError"></div>
                                            </div>

                                        </div>

                                        <!-- AMBIENTE -->
                                        <div class="agenda-ambiente-card">
                                            <div class="agenda-ambiente-card__title">
                                                <i class="fa-solid fa-location-dot"></i>
                                                <span>Seleccionar Ambiente</span>
                                            </div>

                                            <select id="editAmbiente" data-cs-select>
                                                <option value="">Selecciona un ambiente</option>
                                                <?php foreach ($ambientesAgenda as $ambiente): ?>
                                                    <option value="<?php echo (int) $ambiente['id']; ?>">
                                                        <?php echo e($ambiente['nombre']); ?>
                                                        <?php if ((int) $ambiente['capacidad'] > 0): ?>
                                                            - <?php echo (int) $ambiente['capacidad']; ?> personas
                                                        <?php endif; ?>
                                                        <?php if ((float) $ambiente['precio_base'] > 0): ?>
                                                            - S/<?php echo number_format((float) $ambiente['precio_base'], 2); ?>
                                                        <?php endif; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <div id="editAmbientePreview"
                                                class="agenda-ambiente-preview agenda-ambiente-preview--empty">
                                                <div class="agenda-ambiente-preview__empty">
                                                    <i class="fa-regular fa-building"></i>
                                                    <span>Selecciona un ambiente para ver su detalle.</span>
                                                </div>
                                            </div>

                                            <button type="button" class="agenda-map-btn" id="btnVerMapaEditAmbiente">
                                                <i class="fa-solid fa-location-dot"></i>
                                                Ver ambientes en mapa
                                            </button>

                                            <div class="field-error" id="editAmbienteError"></div>
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <div class="modal__footer">
                                <button type="button" class="btn btn-secondary" data-close-modal="modalEditar">
                                    Cancelar
                                </button>

                                <button type="button" class="btn btn-primary" id="btnGuardarEditar">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span>Actualizar</span>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <!-- FIN VISTA 2 -->

            </main>
        </section>
    </div>

    <div class="modal-backdrop" id="modalFecha">
        <div class="modal modal--lg">
            <div class="modal__header">
                <div class="modal__header-copy">
                    <h2 id="modalFechaTitle">Detalle del día</h2>
                    <p id="modalFechaCount">0 actividad(es) programada(s)</p>
                </div>

                <button type="button" class="modal__close" data-close-modal="modalFecha">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal__body modal__body--detail">
                <div class="detail-list detail-list--spaced" id="modalFechaList"></div>
            </div>


        </div>
    </div>


    <?php if ($canDeleteAgenda): ?>
        <div class="modal-backdrop" id="modalEliminar">
            <div class="modal modal--sm">
                <div class="modal__header">
                    <div class="modal__header-copy">
                        <h2>Eliminar actividad</h2>
                        <p>Esta acción no se puede deshacer.</p>
                    </div>

                    <button type="button" class="modal__close" data-close-modal="modalEliminar">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="modal__body">
                    <input type="hidden" id="deleteId">

                    <div class="delete-box">
                        <i class="fa-regular fa-trash-can"></i>
                        <p id="deleteText">Se eliminará la actividad seleccionada.</p>
                    </div>
                </div>

                <div class="modal__footer">
                    <button type="button" class="btn btn-secondary" data-close-modal="modalEliminar">
                        Cancelar
                    </button>

                    <button type="button" class="btn btn-danger" id="btnConfirmDelete">
                        <i class="fa-regular fa-trash-can"></i>
                        <span>Eliminar</span>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div id="modalImagenAgenda" class="agenda-upload-overlay">
        <div class="agenda-upload-modal">

            <div class="agenda-upload-modal__header">
                <h3>Subir imagen</h3>

                <button type="button" class="agenda-upload-close" id="btnCerrarModalImagenAgenda">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="agenda-upload-tabs">
                <button type="button" class="agenda-upload-tab is-active" data-tab="computadora">
                    <i class="fa-solid fa-display"></i>
                    Mi computadora
                </button>

                <button type="button" class="agenda-upload-tab" data-tab="multimedia">
                    <i class="fa-regular fa-image"></i>
                    Mi multimedia
                </button>
            </div>

            <div class="agenda-upload-body">

                <div class="agenda-upload-content is-active" id="agendaTabComputadora">
                    <div class="agenda-drop-area" id="agendaDropArea">
                        <div class="agenda-drop-state" id="agendaDropDefault">
                            <i class="fa-regular fa-file-image"></i>
                            <strong>Selecciona o arrastra tu imagen</strong>
                            <small>PNG, JPG o WEBP · máx. 2 MB</small>
                        </div>

                        <div class="agenda-drop-state is-hidden" id="agendaDropSuccess">
                            <span class="agenda-drop-success-icon">
                                <i class="fa-solid fa-check"></i>
                            </span>
                            <strong id="agendaDropFilename">imagen.jpg</strong>
                            <small>Imagen cargada correctamente</small>
                        </div>

                        <div class="agenda-drop-state is-hidden" id="agendaDropError">
                            <span class="agenda-drop-error-icon">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </span>
                            <strong>Error al cargar imagen</strong>
                            <small id="agendaDropErrorText">Formato no permitido</small>
                        </div>
                    </div>
                </div>

                <div class="agenda-upload-content" id="agendaTabMultimedia">
                    <div class="agenda-media-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="agendaMediaSearch" placeholder="Buscar en multimedia...">
                    </div>

                    <div class="agenda-media-filters">
                        <button type="button" class="agenda-media-chip is-active" data-filter="">Todos</button>
                        <button type="button" class="agenda-media-chip" data-filter="img">Imágenes</button>
                        <button type="button" class="agenda-media-chip" data-filter="vid">Videos</button>
                        <button type="button" class="agenda-media-chip" data-filter="doc">Documentos</button>
                    </div>
                    <div class="agenda-media-grid" id="agendaMediaGrid">
                        <?php if (empty($multimediaAgenda)): ?>
                            <div class="agenda-media-empty">
                                <i class="fa-regular fa-folder-open"></i>
                                <span>No hay archivos en multimedia.</span>
                            </div>
                        <?php else: ?>
                            <?php foreach ($multimediaAgenda as $media): ?>
                                <button type="button" class="agenda-media-card" data-med-id="<?php echo (int) $media['id']; ?>"
                                    data-url="<?php echo e($media['ruta']); ?>" data-name="<?php echo e($media['nombre']); ?>"
                                    data-type="<?php echo e($media['tipo']); ?>"
                                    data-size="<?php echo e($media['size_label']); ?>">

                                    <div
                                        class="agenda-media-card__thumb agenda-media-card__thumb--<?php echo e($media['tipo']); ?>">
                                        <?php if ($media['tipo'] === 'img'): ?>
                                            <i class="fa-regular fa-image"></i>
                                        <?php elseif ($media['tipo'] === 'vid'): ?>
                                            <i class="fa-regular fa-file-video"></i>
                                        <?php elseif ($media['tipo'] === 'pdf'): ?>
                                            <i class="fa-regular fa-file-pdf"></i>
                                        <?php else: ?>
                                            <i class="fa-regular fa-file-lines"></i>
                                        <?php endif; ?>

                                        <span class="agenda-media-card__check">
                                            <i class="fa-solid fa-check"></i>
                                        </span>
                                    </div>

                                    <div class="agenda-media-card__info">
                                        <strong>
                                            <?php echo e($media['nombre']); ?>
                                        </strong>
                                        <small>
                                            <?php echo e($media['size_label']); ?>
                                        </small>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <p class="agenda-media-count" id="agendaMediaCount">0 archivos seleccionados</p>
                </div>

            </div>

            <div class="agenda-upload-footer">
                <button type="button" class="btn btn-secondary" id="btnCancelarImagenAgenda">
                    Cancelar
                </button>

                <button type="button" class="btn btn-primary" id="btnAgregarImagenAgenda">
                    Agregar
                </button>
            </div>

        </div>
    </div>

    <script>
        window.basePath = <?php echo json_encode($basePath, JSON_UNESCAPED_SLASHES); ?>;
        window.agendaHoy = <?php echo json_encode($hoy, JSON_UNESCAPED_UNICODE); ?>;
        window.agendaTipos = <?php echo json_encode($tiposAgenda, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        window.agendaEventos = <?php echo json_encode($eventos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        window.agendaAmbientes = <?php echo json_encode($ambientesAgenda, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

        window.agendaRoutes = {
            guardar: <?php echo json_encode($basePath . '/portal-admin/actions/agenda/guardar_agenda.php', JSON_UNESCAPED_SLASHES); ?>,
            actualizar: <?php echo json_encode($basePath . '/portal-admin/actions/agenda/actualizar_agenda.php', JSON_UNESCAPED_SLASHES); ?>,
            eliminar: <?php echo json_encode($basePath . '/portal-admin/actions/agenda/eliminar_agenda.php', JSON_UNESCAPED_SLASHES); ?>
        };

        window.agendaPermisos = {
            canCreate: <?php echo json_encode($canCreateAgenda); ?>,
            canEdit: <?php echo json_encode($canEditAgenda); ?>,
            canDelete: <?php echo json_encode($canDeleteAgenda); ?>
        };
    </script>

    <script src="<?php echo e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
    <script src="<?php echo e($basePath); ?>/assets/js/administracion/agenda.js?v=<?php echo assetVersion($projectRoot . '/assets/js/administracion/agenda.js'); ?>"></script>

</body>

</html>