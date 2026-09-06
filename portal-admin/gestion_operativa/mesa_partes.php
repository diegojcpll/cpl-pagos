<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
require_once __DIR__ . '/../../api/auth.php';

requireLogin('/login_admin.php');
requirePermission('mesa_partes', 'view');

date_default_timezone_set('America/Lima');

$pageTitle = 'Mesa de Partes';
$currentSection = 'gestion_operativa';
$currentSubsection = 'mesa_partes';

$canAcceptMesaPartes = hasPermission('mesa_partes', 'accept');
$canObserveMesaPartes = hasPermission('mesa_partes', 'observe');
$canRejectMesaPartes = hasPermission('mesa_partes', 'reject');
$canDeriveMesaPartes = hasPermission('mesa_partes', 'derive');
$canDeleteMesaPartes = hasPermission('mesa_partes', 'delete');
$hasAnyMesaPartesAction = $canAcceptMesaPartes || $canObserveMesaPartes || $canRejectMesaPartes || $canDeriveMesaPartes || $canDeleteMesaPartes;

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function db(): mysqli
{
    if (!function_exists('getConnection')) {
        throw new RuntimeException('No se encontró la función getConnection().');
    }

    return getConnection();
}

function obtenerSolicitante(array $row): string
{
    if (!empty($row['per_razon_social'])) {
        return trim((string) $row['per_razon_social']);
    }

    return trim(
        (string) ($row['per_ape_paterno'] ?? '') . ' ' .
        (string) ($row['per_ape_materno'] ?? '') . ' ' .
        (string) ($row['per_nombres'] ?? '')
    );
}

function formatearTipoPersona(?string $tipo): string
{
    $tipo = trim((string) $tipo);

    if ($tipo === '') {
        return '';
    }

    $tipoLower = mb_strtolower($tipo, 'UTF-8');

    return match ($tipoLower) {
        'natural' => 'Natural',
        'juridica', 'jurídica' => 'Juridica',
        default => mb_convert_case($tipoLower, MB_CASE_TITLE, 'UTF-8'),
    };
}

function sumarDiasHabiles(string $fecha, int $dias = 10): string
{
    $date = new DateTime($fecha);
    $sumados = 0;

    while ($sumados < $dias) {
        $date->modify('+1 day');
        $diaSemana = (int) $date->format('N');

        if ($diaSemana <= 5) {
            $sumados++;
        }
    }

    return $date->format('Y-m-d');
}
function normalizarRutasPdf(?string $rutas, string $basePath): array
{
    $rutas = trim((string) $rutas);

    if ($rutas === '') {
        return [];
    }

    $json = json_decode($rutas, true);
    $partes = json_last_error() === JSON_ERROR_NONE && is_array($json)
        ? $json
        : explode(',', $rutas);

    $pdfs = [];

    foreach ($partes as $ruta) {
        $ruta = trim((string) $ruta);

        if ($ruta === '') {
            continue;
        }

        $esUrlCompleta = preg_match('/^https?:\/\//i', $ruta);
        $url = $esUrlCompleta
            ? $ruta
            : rtrim($basePath, '/') . '/' . ltrim($ruta, '/');

        $pdfs[] = [
            'ruta' => $ruta,
            'url' => $url,
            'nombre' => basename($ruta),
        ];
    }

    return $pdfs;
}

function estadoClassMesa(string $estado): string
{
    return match ($estado) {
        'Aceptado' => 'tramite-chip--aprobado',
        'Observado' => 'tramite-chip--observado',
        'Rechazado', 'Cerrado' => 'tramite-chip--rechazado',
        'Derivado' => 'tramite-chip--aprobado',
        default => 'tramite-chip--pendiente',
    };
}

$db = db();

$pendientesFecha = $db->query("
    SELECT mesa_parte_id, fecha_registro
    FROM MESA_PARTES
    WHERE fecha_limite IS NULL
");

if ($pendientesFecha) {
    $stmtFecha = $db->prepare("
        UPDATE MESA_PARTES
        SET fecha_limite = ?
        WHERE mesa_parte_id = ?
    ");

    while ($row = $pendientesFecha->fetch_assoc()) {
        $fechaBase = $row['fecha_registro'] ?: date('Y-m-d H:i:s');
        $fechaLimite = sumarDiasHabiles((string) $fechaBase, 10);
        $mesaParteId = (int) $row['mesa_parte_id'];

        $stmtFecha->bind_param('si', $fechaLimite, $mesaParteId);
        $stmtFecha->execute();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['mesa_parte_id'] ?? 0);
    $observacion = trim((string) ($_POST['observacion'] ?? ''));

    if ($id > 0) {
        if ($accion === 'eliminar') {
            if (!$canDeleteMesaPartes) {
                http_response_code(403);
                die('No tienes permiso para eliminar solicitudes de mesa de partes.');
            }

            // 1. Eliminar archivos físicamente del servidor
            $stmtSel = $db->prepare("SELECT rutas_pdf FROM MESA_PARTES WHERE mesa_parte_id = ?");
            $stmtSel->bind_param('i', $id);
            $stmtSel->execute();
            $resSel = $stmtSel->get_result();

            if ($rowSel = $resSel->fetch_assoc()) {
                $rutas = trim((string) ($rowSel['rutas_pdf'] ?? ''));
                if ($rutas !== '') {
                    $projectRoot = dirname(__DIR__, 2);
                    $jsonFiles = json_decode($rutas, true);
                    $filesToDelete = is_array($jsonFiles) ? $jsonFiles : array_map('trim', explode(',', $rutas));

                    foreach ($filesToDelete as $f) {
                        $f = trim((string) $f);
                        if ($f === '' || preg_match('/^https?:\/\//i', $f)) continue;

                        $fullPath = $projectRoot . '/' . ltrim($f, '/');
                        if (file_exists($fullPath) && is_file($fullPath)) {
                            @unlink($fullPath);
                        }
                    }
                }
            }
            $stmtSel->close();

            // 2. Eliminar registro de BD
            $stmtDel = $db->prepare("DELETE FROM MESA_PARTES WHERE mesa_parte_id = ?");
            $stmtDel->bind_param('i', $id);
            $stmtDel->execute();
            $stmtDel->close();
        }

        if ($accion === 'aceptar') {
            if (!$canAcceptMesaPartes) {
                http_response_code(403);
                die('No tienes permiso para aceptar solicitudes de mesa de partes.');
            }

            $obs = $observacion !== '' ? $observacion : 'Solicitud aceptada.';
            $stmt = $db->prepare("
                UPDATE MESA_PARTES
                SET estado = 'Aceptado',
                    observacion = ?
                WHERE mesa_parte_id = ?
            ");
            $stmt->bind_param('si', $obs, $id);
            $stmt->execute();
        }

        if ($accion === 'observar') {
            if (!$canObserveMesaPartes) {
                http_response_code(403);
                die('No tienes permiso para observar solicitudes de mesa de partes.');
            }

            $obs = $observacion !== '' ? $observacion : 'Solicitud observada.';
            $stmt = $db->prepare("
                UPDATE MESA_PARTES
                SET estado = 'Observado',
                    observacion = ?
                WHERE mesa_parte_id = ?
            ");
            $stmt->bind_param('si', $obs, $id);
            $stmt->execute();
        }

        if ($accion === 'rechazar') {
            if (!$canRejectMesaPartes) {
                http_response_code(403);
                die('No tienes permiso para rechazar solicitudes de mesa de partes.');
            }

            $obs = $observacion !== '' ? $observacion : 'Solicitud rechazada.';
            $stmt = $db->prepare("
                UPDATE MESA_PARTES
                SET estado = 'Rechazado',
                    observacion = ?
                WHERE mesa_parte_id = ?
            ");
            $stmt->bind_param('si', $obs, $id);
            $stmt->execute();
        }

        if ($accion === 'derivar') {
            if (!$canDeriveMesaPartes) {
                http_response_code(403);
                die('No tienes permiso para derivar solicitudes de mesa de partes.');
            }

            $areaDestino = trim((string) ($_POST['area_destino'] ?? ''));

            if ($areaDestino === '') {
                $areaDestino = 'Área no especificada';
            }

            $obs = $observacion !== ''
                ? $observacion
                : 'Solicitud derivada al área de ' . $areaDestino . '.';

            $stmt = $db->prepare("
        UPDATE MESA_PARTES
        SET estado = 'Derivado',
            observacion = ?
        WHERE mesa_parte_id = ?
    ");

            $stmt->bind_param('si', $obs, $id);
            $stmt->execute();
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$db->query("
    UPDATE MESA_PARTES
    SET estado = 'Cerrado',
        observacion = 'Solicitud cerrada automáticamente por superar los 10 días hábiles establecidos.'
    WHERE estado IN ('Registrado', 'Observado', 'Derivado')
      AND fecha_limite < CURDATE()
");

/* =========================
   ESTADÍSTICAS GENERALES
========================= */

$resStats = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE 
            WHEN LOWER(per_tipo_persona) = 'natural' 
            THEN 1 ELSE 0 
        END) AS naturales,
        SUM(CASE 
            WHEN LOWER(per_tipo_persona) IN ('juridica', 'jurídica') 
            THEN 1 ELSE 0 
        END) AS juridicas
    FROM MESA_PARTES
");

$stats = $resStats ? $resStats->fetch_assoc() : [];

$totalRegistros = (int) ($stats['total'] ?? 0);
$totalNaturales = (int) ($stats['naturales'] ?? 0);
$totalJuridicas = (int) ($stats['juridicas'] ?? 0);

/* =========================
   PAGINACIÓN
========================= */

$porPagina = 20;
$paginaActual = max(1, (int) ($_GET['pagina'] ?? 1));
$totalPaginas = max(1, (int) ceil($totalRegistros / $porPagina));

if ($paginaActual > $totalPaginas) {
    $paginaActual = $totalPaginas;
}

$offset = ($paginaActual - 1) * $porPagina;

/* =========================
   LISTADO PAGINADO
========================= */

$stmtListado = $db->prepare("
    SELECT
        mp.mesa_parte_id,
        mp.per_tipo_persona,
        mp.tipo_dociden_abreviatura,
        tdi.tipo_dociden_nombre,
        mp.per_nro_dociden,
        mp.per_ape_paterno,
        mp.per_ape_materno,
        mp.per_nombres,
        mp.per_razon_social,
        mp.per_genero,
        mp.per_direccion,
        mp.ubigeo_id,
        mp.per_telefono,
        mp.per_email,
        mp.asunto,
        mp.mensaje,
        mp.rutas_pdf,
        mp.fecha_registro,
        mp.fecha_limite,
        mp.estado,
        mp.observacion
    FROM MESA_PARTES mp
    LEFT JOIN TIPO_DOC_IDENTIDAD tdi
        ON tdi.tipo_dociden_abreviatura = mp.tipo_dociden_abreviatura
    ORDER BY mp.mesa_parte_id DESC
    LIMIT ? OFFSET ?
");

$stmtListado->bind_param('ii', $porPagina, $offset);
$stmtListado->execute();

$resultado = $stmtListado->get_result();
$mesaPartes = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

$stmtListado->close();
?>

<!DOCTYPE html>
<html lang="es">

<?php require_once __DIR__ . '/../partials/admin_head.php'; ?>

<body>

    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">

        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page mesa-partes-page">

                <nav class="admin-breadcrumb">
                    <a href="<?= e($basePath) ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">></span>
                    <span>Gestión Operativa</span>
                    <span class="admin-breadcrumb__separator">></span>
                    <span class="admin-breadcrumb__current">Mesa de Partes</span>
                </nav>

                <header class="page__header">
                    <div>
                        <h1>
                            <i class="fa-solid <?= e($moduleIcon) ?>" aria-hidden="true"></i>
                            Administración de Mesa de Partes
                        </h1>
                        <p>Gestiona las solicitudes recibidas desde el portal público.</p>
                    </div>
                </header>

                <section class="tramites-stats">
                    <button type="button" class="tramite-stat-card is-active" data-tipo="Todos">
                        <div class="tramite-stat-card__icon tramite-stat-card__icon--pendiente">
                            <i class="fa-solid fa-inbox"></i>
                        </div>
                        <div class="tramite-stat-card__content">
                            <strong><?= $totalRegistros ?></strong>
                            <span>Total solicitudes</span>
                        </div>
                    </button>

                    <button type="button" class="tramite-stat-card" data-tipo="Natural">
                        <div class="tramite-stat-card__icon tramite-stat-card__icon--aprobado">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div class="tramite-stat-card__content">
                            <strong><?= $totalNaturales ?></strong>
                            <span>Persona natural</span>
                        </div>
                    </button>

                    <button type="button" class="tramite-stat-card" data-tipo="Juridica">
                        <div class="tramite-stat-card__icon tramite-stat-card__icon--observado">
                            <i class="fa-solid fa-building"></i>
                        </div>
                        <div class="tramite-stat-card__content">
                            <strong><?= $totalJuridicas ?></strong>
                            <span>Persona jurídica</span>
                        </div>
                    </button>
                </section>

                <section class="admin-panel tramites-filters-panel">
                    <div class="tramites-filters">
                        <div class="tramites-search">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="mesaPartesSearchInput"
                                placeholder="Buscar por ID, solicitante, tipo persona, asunto o estado..."
                                autocomplete="off">
                        </div>

                        <select id="tipoPersonaFilter">
                            <option value="Todos">Todos los tipos</option>
                            <option value="Natural">Natural</option>
                            <option value="Juridica">Jurídica</option>
                        </select>

                        <button type="button" class="btn btn-secondary-outline tramites-clear-btn"
                            id="limpiarFiltrosBtn">
                            <i class="fa-solid fa-rotate-left"></i>
                            <span>Limpiar</span>
                        </button>
                    </div>
                </section>

                <section class="admin-panel">
                    <div class="admin-panel__header">
                        <div>
                            <h2>Lista de Mesa de Partes</h2>
                            <p><span id="mesaPartesCount"><?= $totalRegistros ?></span> solicitud(es) encontrada(s)</p>
                        </div>
                    </div>

                    <div class="tramites-table-wrapper">
                        <table class="tramites-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Solicitante</th>
                                    <th>Tipo</th>
                                    <th>Tipo persona</th>
                                    <th>Asunto</th>
                                    <th>Estado</th>
                                    <th>Fecha límite</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>

                            <tbody id="mesaPartesTableBody">
                                <?php foreach ($mesaPartes as $item): ?>
                                    <?php
                                    $id = (int) $item['mesa_parte_id'];
                                    $solicitante = obtenerSolicitante($item);
                                    $tipo = 'Mesa de Partes';
                                    $tipoPersona = formatearTipoPersona($item['per_tipo_persona'] ?? '');
                                    $correo = (string) ($item['per_email'] ?? '');
                                    $asunto = (string) ($item['asunto'] ?? '');
                                    $mensaje = (string) ($item['mensaje'] ?? '');
                                    $estado = (string) ($item['estado'] ?? 'Registrado');
                                    $fechaLimite = (string) ($item['fecha_limite'] ?? '');

                                    $searchText = mb_strtolower(
                                        $id . ' ' .
                                        $solicitante . ' ' .
                                        $tipo . ' ' .
                                        $tipoPersona . ' ' .
                                        $correo . ' ' .
                                        $asunto . ' ' .
                                        $mensaje . ' ' .
                                        $estado
                                    );
                                    ?>

                                    <tr class="mesa-parte-row" data-id="<?= $id ?>" data-tipo="<?= e($tipoPersona) ?>"
                                        data-search="<?= e($searchText) ?>">
                                        <td><?= $id ?></td>

                                        <td>
                                            <div class="tramite-user">
                                                <strong><?= e($solicitante ?: 'Sin nombre') ?></strong>
                                                <span><?= e($correo ?: 'Sin correo') ?></span>
                                            </div>
                                        </td>

                                        <td>
                                            <span class="tramite-chip tramite-chip--aprobado">
                                                <?= e($tipo) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="tramite-chip tramite-chip--pendiente">
                                                <?= e($tipoPersona ?: 'No definido') ?>
                                            </span>
                                        </td>

                                        <td class="tramite-asunto"><?= e($asunto ?: '-') ?></td>

                                        <td>
                                            <span class="tramite-chip <?= e(estadoClassMesa($estado)) ?>">
                                                <?= e($estado) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="tramite-fecha-limite">
                                                <strong>
                                                    <?= $fechaLimite !== '' ? e(date('d/m/Y', strtotime($fechaLimite))) : '-' ?>
                                                </strong>
                                                <span>10 días hábiles</span>
                                            </div>
                                        </td>

                                        <td>
                                            <div class="tramites-actions">
                                                <button type="button" class="table-action" title="Ver detalle"
                                                    onclick="abrirModalDetalle(<?= $id ?>)">
                                                    <i class="fa-regular fa-eye"></i>
                                                </button>

                                                <?php if ($hasAnyMesaPartesAction): ?>
                                                <div class="actions-menu">
                                                    <button type="button" class="table-action actions-menu__btn"
                                                        title="Más acciones" onclick="toggleMesaMenu(event, <?= $id ?>)">
                                                        <i class="fa-solid fa-ellipsis"></i>
                                                    </button>

                                                    <div class="actions-menu__dropdown" id="mesaMenu<?= $id ?>">
                                                        <?php if ($canAcceptMesaPartes): ?>
                                                        <button type="button"
                                                            onclick="abrirModalAccion('aceptar', <?= $id ?>)">
                                                            <i class="fa-solid fa-check"></i>
                                                            Aceptar
                                                        </button>
                                                        <?php endif; ?>

                                                        <?php if ($canObserveMesaPartes): ?>
                                                        <button type="button"
                                                            onclick="abrirModalAccion('observar', <?= $id ?>)">
                                                            <i class="fa-solid fa-comment-dots"></i>
                                                            Observar
                                                        </button>
                                                        <?php endif; ?>

                                                        <?php if ($canRejectMesaPartes): ?>
                                                        <button type="button"
                                                            onclick="abrirModalAccion('rechazar', <?= $id ?>)">
                                                            <i class="fa-solid fa-ban"></i>
                                                            Rechazar
                                                        </button>
                                                        <?php endif; ?>

                                                        <?php if ($canDeriveMesaPartes): ?>
                                                        <button type="button"
                                                            onclick="abrirModalAccion('derivar', <?= $id ?>)">
                                                            <i class="fa-solid fa-share"></i>
                                                            Derivar
                                                        </button>
                                                        <?php endif; ?>

                                                        <?php if ($canDeleteMesaPartes): ?>
                                                        <button type="button" class="text-danger-mp"
                                                            data-id="<?= $id ?>"
                                                            data-asunto="<?= e($asunto) ?>"
                                                            onclick="confirmarEliminarMesaBtn(this)">
                                                            <i class="fa-solid fa-trash-can text-danger-mp"></i>
                                                            Eliminar
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($mesaPartes)): ?>
                                    <tr>
                                        <td colspan="8" class="tramites-empty">
                                            No hay solicitudes registradas en Mesa de Partes.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php
                    $inicio = $totalRegistros === 0 ? 0 : $offset + 1;
                    $fin = min($offset + count($mesaPartes), $totalRegistros);

                    $queryPrev = $_GET;
                    $queryPrev['pagina'] = max(1, $paginaActual - 1);

                    $queryNext = $_GET;
                    $queryNext['pagina'] = min($totalPaginas, $paginaActual + 1);
                    ?>

                    <div class="mesa-pagination">
                        <p class="mesa-pagination__info">
                            Mostrando <?= $inicio ?>-<?= $fin ?> de <?= $totalRegistros ?> solicitudes
                        </p>

                        <div class="mesa-pagination__actions">
                            <a class="mesa-pagination__btn <?= $paginaActual <= 1 ? 'is-disabled' : '' ?>"
                                href="<?= $paginaActual <= 1 ? '#' : e('?' . http_build_query($queryPrev)) ?>">
                                Anterior
                            </a>

                            <div class="mesa-pagination__pages">
                                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                    <?php
                                    $queryPage = $_GET;
                                    $queryPage['pagina'] = $i;
                                    ?>

                                    <a class="mesa-pagination__page <?= $i === $paginaActual ? 'is-active' : '' ?>"
                                        href="<?= e('?' . http_build_query($queryPage)) ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>
                            </div>

                            <a class="mesa-pagination__btn <?= $paginaActual >= $totalPaginas ? 'is-disabled' : '' ?>"
                                href="<?= $paginaActual >= $totalPaginas ? '#' : e('?' . http_build_query($queryNext)) ?>">
                                Siguiente
                            </a>
                        </div>
                    </div>
                </section>

            </main>
        </section>
    </div>

    <div class="modal-backdrop" id="detalleMesaModal" hidden>
        <div class="modal modal--compact">
            <div class="modal__header">
                <div>
                    <h2>Detalle de Mesa de Partes</h2>
                    <p>Información completa de la solicitud recibida.</p>
                </div>

                <button type="button" class="modal__close" onclick="cerrarModalDetalle()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal__body">
                <div class="tramite-resumen-card">
                    <div class="tramite-resumen-card__header">
                        <h3>Datos del solicitante</h3>
                        <p>Información registrada en el formulario público.</p>
                    </div>

                    <div class="tramite-detail-grid tramite-detail-grid--principal">
                        <div><span>ID</span><strong id="detalleId">-</strong></div>
                        <div><span>Tipo</span><strong id="detalleTipo">Mesa de Partes</strong></div>
                        <div><span>Tipo persona</span><strong id="detalleTipoPersona">-</strong></div>
                        <div><span>Solicitante</span><strong id="detalleSolicitante">-</strong></div>
                        <div><span>Doc. Identidad</span><strong id="detalleDocumento">-</strong></div>
                        <div><span>Correo</span><strong id="detalleCorreo">-</strong></div>
                        <div><span>Teléfono</span><strong id="detalleTelefono">-</strong></div>
                        <div><span>Dirección</span><strong id="detalleDireccion">-</strong></div>
                        <div><span>Asunto</span><strong id="detalleAsunto">-</strong></div>
                        <div><span>Estado</span><strong id="detalleEstado">-</strong></div>
                        <div><span>Fecha límite</span><strong id="detalleFechaLimite">-</strong></div>
                        <div><span>Observación</span><strong id="detalleObservacion">-</strong></div>
                    </div>
                </div>

                <div class="tramite-detail-section">
                    <h3>Mensaje</h3>
                    <p id="detalleMensaje">Sin mensaje.</p>
                </div>

                <div class="tramite-detail-section" id="detallePdfSection">
                    <h3>Archivos adjuntos PDF</h3>

                    <div id="detallePdfContent" class="mesa-pdf-box">
                        <p>No hay archivo PDF adjunto.</p>
                    </div>
                </div>
            </div>

            <div class="modal__footer">
                <button type="button" class="btn btn-secondary-outline" onclick="cerrarModalDetalle()">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="accionMesaModal" hidden>
        <div class="modal modal--compact">
            <form method="POST">
                <input type="hidden" name="mesa_parte_id" id="accionMesaId">
                <input type="hidden" name="accion" id="accionMesaTipo">

                <div class="modal__header">
                    <div>
                        <h2 id="accionMesaTitulo">Gestionar solicitud</h2>
                        <p id="accionMesaSubtitulo">Confirma la acción seleccionada.</p>
                    </div>

                    <button type="button" class="modal__close" onclick="cerrarModalAccion()">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="modal__body">
                    <div class="form-field field-hidden" id="campoAreaDestino">
                        <label for="areaDestino">Área destino</label>
                        <select name="area_destino" id="areaDestino">
                            <option value="">Seleccione un área</option>
                            <option value="Decanato">Decanato</option>
                            <option value="Secretaría">Secretaría</option>
                            <option value="Administración">Administración</option>
                            <option value="Tesorería">Tesorería</option>
                            <option value="Asesoría Legal">Asesoría Legal</option>
                            <option value="Mesa de Partes">Mesa de Partes</option>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="accionObservacion">Observación / comentario</label>
                        <textarea name="observacion" id="accionObservacion" rows="4"
                            placeholder="Escriba una observación o comentario..."></textarea>
                    </div>
                </div>

                <div class="modal__footer">
                    <button type="button" class="btn btn-secondary-outline" onclick="cerrarModalAccion()">
                        Cancelar
                    </button>

                    <button type="submit" class="btn btn-primary" id="accionMesaSubmit">
                        Confirmar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-backdrop" id="eliminarMesaModal" hidden>
        <div class="modal modal--compact">
            <form method="POST" id="eliminarMesaForm">
                <input type="hidden" name="mesa_parte_id" id="eliminarMesaId">
                <input type="hidden" name="accion" value="eliminar">

                <div class="modal__header">
                    <div>
                        <h2 class="text-danger-mp">Eliminar Solicitud</h2>
                        <p>Confirma la eliminación permanente de este registro.</p>
                    </div>
                    <button type="button" class="modal__close" onclick="cerrarModalEliminarMesa()">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="modal__body">
                    <div class="alert-box-danger">
                        <i class="fa-solid fa-triangle-exclamation alert-box-danger__icon"></i>
                        <div class="alert-box-danger__text">
                            ¿Estás seguro de que deseas eliminar la solicitud <strong id="eliminarAsuntoMesa"></strong>?
                            <br><br>
                            <span class="alert-box-danger__emphasis">Esta acción eliminará permanentemente el registro y todos sus documentos adjuntos subidos al servidor.</span>
                        </div>
                    </div>
                </div>

                <div class="modal__footer">
                    <button type="button" class="btn btn-secondary-outline" onclick="cerrarModalEliminarMesa()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger btn-danger-solid">
                        <i class="fa-solid fa-trash-can"></i> Sí, eliminar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        window.mesaPartesData = <?= json_encode(
            array_map(function (array $item) use ($basePath): array {
            return [
                'id' => (int) $item['mesa_parte_id'],
                'tipo' => 'Mesa de Partes',
                'tipo_persona' => formatearTipoPersona($item['per_tipo_persona'] ?? ''),
                'tipo_documento' => $item['tipo_dociden_abreviatura'] ?? '',
                'numero_documento' => $item['per_nro_dociden'] ?? '',
                'solicitante' => obtenerSolicitante($item),
                'telefono' => $item['per_telefono'] ?? '',
                'correo' => $item['per_email'] ?? '',
                'direccion' => $item['per_direccion'] ?? '',
                'asunto' => $item['asunto'] ?? '',
                'mensaje' => $item['mensaje'] ?? '',
                'estado' => $item['estado'] ?? 'Registrado',
                'fecha_limite' => !empty($item['fecha_limite'])
                    ? date('d/m/Y', strtotime((string) $item['fecha_limite']))
                    : '',
                'observacion' => $item['observacion'] ?? '',
                'pdfs' => normalizarRutasPdf($item['rutas_pdf'] ?? '', $basePath),
            ];
        }, $mesaPartes),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ) ?>;

        function toggleMesaMenu(event, id) {
            event.stopPropagation();

            document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
                if (menu.id !== 'mesaMenu' + id) {
                    menu.classList.remove('is-open');
                }
            });

            const menu = document.getElementById('mesaMenu' + id);
            if (menu) menu.classList.toggle('is-open');
        }

        function cerrarMenus() {
            document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
                menu.classList.remove('is-open');
            });
        }

        function abrirModalDetalle(id) {
            const item = window.mesaPartesData.find(row => Number(row.id) === Number(id));
            if (!item) return;

            document.getElementById('detalleId').textContent = item.id || '-';
            document.getElementById('detalleTipo').textContent = item.tipo || 'Mesa de Partes';
            document.getElementById('detalleTipoPersona').textContent = item.tipo_persona || '-';
            document.getElementById('detalleSolicitante').textContent = item.solicitante || '-';
            const documentoPartes = [item.tipo_documento, item.numero_documento].filter(Boolean);
            const documento = documentoPartes.length === 2 ? documentoPartes.join(' - ') : documentoPartes.join('');
            document.getElementById('detalleDocumento').textContent = documento || '-';
            document.getElementById('detalleCorreo').textContent = item.correo || '-';
            document.getElementById('detalleTelefono').textContent = item.telefono || '-';
            document.getElementById('detalleDireccion').textContent = item.direccion || '-';
            document.getElementById('detalleAsunto').textContent = item.asunto || '-';
            document.getElementById('detalleEstado').textContent = item.estado || '-';
            document.getElementById('detalleFechaLimite').textContent = item.fecha_limite || '-';
            document.getElementById('detalleObservacion').textContent = item.observacion || '-';
            document.getElementById('detalleMensaje').textContent = item.mensaje || 'Sin mensaje.';
            const pdfContent = document.getElementById('detallePdfContent');
            const pdfs = Array.isArray(item.pdfs) ? item.pdfs : [];

            if (pdfContent) {
                if (pdfs.length > 0) {
                    pdfContent.innerHTML = pdfs.map((pdf, index) => `
                        <div class="mesa-pdf-card">
                            <div class="mesa-pdf-card__info">
                                <div class="mesa-pdf-card__icon">
                                    <i class="fa-regular fa-file-pdf"></i>
                                </div>

                                <div>
                                    <strong>${pdf.nombre || `Documento PDF ${index + 1}`}</strong>
                                    <span>${pdf.ruta || 'Archivo adjunto'}</span>
                                </div>
                            </div>

                            <div class="mesa-pdf-card__actions">
                                <a href="${pdf.url}" target="_blank" rel="noopener" class="btn btn-primary">
                                    <i class="fa-regular fa-eye"></i>
                                    Ver PDF
                                </a>

                                <a href="${pdf.url}" download class="btn btn-secondary-outline">
                                    <i class="fa-solid fa-download"></i>
                                    Descargar
                                </a>
                            </div>
                        </div>

                        <iframe class="mesa-pdf-preview" src="${pdf.url}"></iframe>
                    `).join('');
                } else {
                    pdfContent.innerHTML = `
            <p>No hay archivo PDF adjunto.</p>
        `;
                }
            }

            document.getElementById('detalleMesaModal').hidden = false;
        }

        function cerrarModalDetalle() {
            document.getElementById('detalleMesaModal').hidden = true;
        }

        function abrirModalAccion(accion, id) {
            cerrarMenus();

            const modal = document.getElementById('accionMesaModal');
            const inputId = document.getElementById('accionMesaId');
            const inputAccion = document.getElementById('accionMesaTipo');
            const titulo = document.getElementById('accionMesaTitulo');
            const subtitulo = document.getElementById('accionMesaSubtitulo');
            const submit = document.getElementById('accionMesaSubmit');
            const observacion = document.getElementById('accionObservacion');

            inputId.value = id;
            inputAccion.value = accion;
            observacion.value = '';

            const textos = {
                aceptar: ['Aceptar solicitud', 'La solicitud pasará al estado Aceptado.', 'Aceptar'],
                observar: ['Observar solicitud', 'La solicitud pasará al estado Observado.', 'Guardar observación'],
                rechazar: ['Rechazar solicitud', 'La solicitud pasará al estado Rechazado.', 'Rechazar'],
                derivar: ['Derivar solicitud', 'La solicitud pasará al estado Derivado.', 'Derivar']
            };

            const data = textos[accion] || ['Gestionar solicitud', 'Confirma la acción seleccionada.', 'Confirmar'];

            titulo.textContent = data[0];
            subtitulo.textContent = data[1];
            submit.textContent = data[2];

            modal.hidden = false;
        }

        function cerrarModalAccion() {
            document.getElementById('accionMesaModal').hidden = true;
        }

        function confirmarEliminarMesaBtn(btn) {
            if (!btn) return;
            const id = btn.dataset.id;
            const asunto = btn.dataset.asunto || 'Solicitud';
            confirmarEliminarMesa(id, asunto);
        }

        function confirmarEliminarMesa(id, asunto) {
            cerrarMenus();
            const modal = document.getElementById('eliminarMesaModal');
            const inputId = document.getElementById('eliminarMesaId');
            const asuntoEl = document.getElementById('eliminarAsuntoMesa');

            if (!modal || !inputId || !asuntoEl) return;

            inputId.value = id;
            asuntoEl.textContent = '"' + asunto + '" (ID: ' + id + ')';
            modal.hidden = false;
        }

        function cerrarModalEliminarMesa() {
            const modal = document.getElementById('eliminarMesaModal');
            if (modal) modal.hidden = true;
        }

        function filtrarMesaPartes() {
            const searchInput = document.getElementById('mesaPartesSearchInput');
            const tipoFilter = document.getElementById('tipoPersonaFilter');
            const count = document.getElementById('mesaPartesCount');

            const search = String(searchInput?.value || '').toLowerCase().trim();
            const tipo = String(tipoFilter?.value || 'Todos').toLowerCase();

            let visibles = 0;

            document.querySelectorAll('.mesa-parte-row').forEach(row => {
                const rowSearch = String(row.dataset.search || '').toLowerCase();
                const rowTipo = String(row.dataset.tipo || '').toLowerCase();

                const coincideBusqueda = search === '' || rowSearch.includes(search);
                const coincideTipo = tipo === 'todos' || rowTipo.includes(tipo);

                const mostrar = coincideBusqueda && coincideTipo;
                row.style.display = mostrar ? '' : 'none';

                if (mostrar) visibles++;
            });

            if (count) count.textContent = visibles;
        }

        document.getElementById('mesaPartesSearchInput')?.addEventListener('input', filtrarMesaPartes);
        document.getElementById('tipoPersonaFilter')?.addEventListener('change', filtrarMesaPartes);

        document.getElementById('limpiarFiltrosBtn')?.addEventListener('click', () => {
            document.getElementById('mesaPartesSearchInput').value = '';
            document.getElementById('tipoPersonaFilter').value = 'Todos';
            filtrarMesaPartes();
        });

        document.addEventListener('click', cerrarMenus);

        document.querySelectorAll('.modal-backdrop').forEach(modal => {
            modal.addEventListener('click', event => {
                if (event.target === modal) {
                    modal.hidden = true;
                }
            });
        });
    </script>

    <script src="<?= e($basePath) ?>/assets/js/admin-menu.js"></script>

</body>

</html>
