<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/basePath.php';
require_once dirname(__DIR__) . '/includes/public/components/render-components.php';
// Autenticación: iniciar sesión y verificar permisos antes de emitir cualquier salida
require_once __DIR__ . '/../api/auth.php';
requireLogin('/login_admin.php');
requirePermission('tramites', 'view');

date_default_timezone_set('America/Lima');

$canViewTramites = hasPermission('tramites', 'view');
$canReviewTramites = hasPermission('tramites', 'review');
$canApproveTramites = hasPermission('tramites', 'approve');
$canRejectTramites = hasPermission('tramites', 'reject');
$canObserveTramites = hasPermission('tramites', 'observe');
$canDeleteTramites = hasPermission('tramites', 'delete');
$hasAnyTramiteAction = $canReviewTramites || $canApproveTramites || $canRejectTramites || $canObserveTramites || $canDeleteTramites;

$pageTitle = 'Administración de Trámites';
$currentSection = 'gestion_operativa';
$currentSubsection = 'tramites';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function db(): mysqli
{
    if (!function_exists('getConnection')) {
        throw new RuntimeException('No se encontró la función getConnection().');
    }

    return getConnection();
}

function formatearFecha(?string $fecha): string
{
    return $fecha ? date('d/m/Y H:i', strtotime($fecha)) : '-';
}

function estadoChipClass(string $estado): string
{
    return match ($estado) {
        'Aprobados', 'Aprobado' => 'tramite-chip--aprobado',
        'Rechazados', 'Rechazado' => 'tramite-chip--rechazado',
        'Observados', 'Observado' => 'tramite-chip--observado',
        'En revisión', 'En revision' => 'tramite-chip--revision',
        'Pendiente', 'Pendientes' => 'tramite-chip--pendiente',
        default => 'tramite-chip--pendiente',
    };
}

$db = db();

// ============================================================
// AJAX ENDPOINT: Obtener detalle único y específico de un trámite por ID
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'obtener_detalle') {
    header('Content-Type: application/json; charset=utf-8');
    $traId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($traId <= 0) {
        echo json_encode(['success' => false, 'error' => 'ID de trámite inválido']);
        exit;
    }
    
    // 1. Obtener la cabecera general del trámite
    $stmtT = $db->prepare("
        SELECT 
            t.tra_id,
            t.tra_usuario_id,
            t.tra_tipo_tramite_id,
            t.tra_titulo,
            t.tra_descripcion AS asunto,
            t.tra_estado,
            t.tra_costo,
            t.tra_archivo_path,
            t.tra_comentarios,
            t.tra_fecha_creacion,
            t.tra_fecha_actualizacion,
            DATE_ADD(t.tra_fecha_creacion, INTERVAL 7 DAY) AS fecha_limite,
            COALESCE(tt.tit_nombre, CONCAT('Tipo #', t.tra_tipo_tramite_id)) AS tipo_tramite,
            tt.tit_grupo,
            tt.tit_monto
        FROM tramite t
        LEFT JOIN tipo_tramite tt ON tt.tit_id = t.tra_tipo_tramite_id
        WHERE t.tra_id = ?
        LIMIT 1
    ");
    $stmtT->bind_param('i', $traId);
    $stmtT->execute();
    $resT = $stmtT->get_result();
    $tramite = $resT ? $resT->fetch_assoc() : null;
    
    if (!$tramite) {
        echo json_encode(['success' => false, 'error' => 'Trámite no encontrado']);
        exit;
    }
    
    $usuarioId = (int)($tramite['tra_usuario_id'] ?? 0);
    $archivoPathGeneral = $tramite['tra_archivo_path'] ?? '';
    
    // 2. Buscar si tiene detalle en TRAMITE_COLEGIATURA (Coincidencia específica por tra_id o por rutas_pdf)
    $stmtCol = $db->prepare("
        SELECT 
            tc.tc_id,
            tc.tipo_dociden_id,
            tc.per_nro_dociden,
            tc.per_nombres,
            tc.per_ape_paterno,
            tc.per_ape_materno,
            tc.per_email,
            tc.per_telefono,
            tc.per_celular,
            tc.per_direccion,
            tc.per_genero,
            tc.per_estciv,
            tc.per_num_hijos,
            tc.per_fecnac,
            tc.nac_nombre,
            tc.rutas_pdf,
            COALESCE(ga.ga_nombre, tc.ga_id) AS grado_academico,
            COALESCE(aseg.aseg_nombre, tc.aseg_id) AS aseguradora,
            COALESCE(sl.sl_nombre, tc.sl_id) AS situacion_laboral,
            NULLIF(TRIM(CONCAT(COALESCE(u.ubigeo_dep,''), ' - ', COALESCE(u.ubigeo_prov,''), ' - ', COALESCE(u.ubigeo_dis,''))), ' -  - ') AS ubicacion
        FROM TRAMITE_COLEGIATURA tc
        LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = tc.ga_id
        LEFT JOIN ASEGURADORA aseg ON aseg.aseg_id = tc.aseg_id
        LEFT JOIN SITUACION_LABORAL sl ON sl.sl_id = tc.sl_id
        LEFT JOIN UBIGEO u ON u.ubigeo_id = tc.per_ubigeo
        WHERE tc.tra_id = ? OR (tc.rutas_pdf IS NOT NULL AND tc.rutas_pdf != '' AND tc.rutas_pdf = ?)
        ORDER BY tc.tc_id DESC
        LIMIT 1
    ");
    $stmtCol->bind_param('is', $traId, $archivoPathGeneral);
    $stmtCol->execute();
    $resCol = $stmtCol->get_result();
    $colegiatura = $resCol ? $resCol->fetch_assoc() : null;
    $esColegiatura = ($colegiatura !== null);
    
    // 3. Buscar datos del Colegiado/Cliente registrado solo si NO es un trámite de colegiatura y tiene usuarioId > 0
    $colegiado = null;
    if (!$esColegiatura && $usuarioId > 0) {
        $stmtUsr = $db->prepare("
            SELECT 
                u.usu_id,
                p.per_nro_dociden,
                CONCAT(COALESCE(p.per_nombres,''), ' ', COALESCE(p.per_ape_paterno,''), ' ', COALESCE(p.per_ape_materno,'')) AS solicitante,
                p.per_email,
                p.per_celular,
                p.per_telefono,
                p.per_direccion,
                NULLIF(TRIM(CONCAT(COALESCE(ub.ubigeo_dep,''), ' - ', COALESCE(ub.ubigeo_prov,''), ' - ', COALESCE(ub.ubigeo_dis,''))), ' -  - ') AS ubicacion
            FROM usuario u
            INNER JOIN PERSONA p ON p.per_id = u.per_id
            LEFT JOIN UBIGEO ub ON ub.ubigeo_id = p.ubigeo_id
            WHERE u.usu_id = ?
            LIMIT 1
        ");
        $stmtUsr->bind_param('i', $usuarioId);
        $stmtUsr->execute();
        $resUsr = $stmtUsr->get_result();
        $colegiado = $resUsr ? $resUsr->fetch_assoc() : null;
        
        if (!$colegiado) {
            $stmtCli = $db->prepare("
                SELECT 
                    c.cli_id,
                    c.cli_nro_dociden,
                    c.cli_razon_social AS solicitante,
                    c.cli_direccion,
                    NULLIF(TRIM(CONCAT(COALESCE(ub.ubigeo_dep,''), ' - ', COALESCE(ub.ubigeo_prov,''), ' - ', COALESCE(ub.ubigeo_dis,''))), ' -  - ') AS ubicacion
                FROM CLIENTE c
                LEFT JOIN UBIGEO ub ON ub.ubigeo_id = c.ubigeo_id
                WHERE c.cli_id = ?
                LIMIT 1
            ");
            $stmtCli->bind_param('i', $usuarioId);
            $stmtCli->execute();
            $resCli = $stmtCli->get_result();
            $colegiado = $resCli ? $resCli->fetch_assoc() : null;
        }
    }

    $esColegiatura = ($colegiatura !== null);
    
    $solicitanteNombre = 'Postulante Público';
    $docIdentidad = '-';
    $direccionGen = '-';
    
    if ($esColegiatura) {
        $nombreComp = trim(($colegiatura['per_nombres'] ?? '') . ' ' . ($colegiatura['per_ape_paterno'] ?? '') . ' ' . ($colegiatura['per_ape_materno'] ?? ''));
        if (!empty($nombreComp)) $solicitanteNombre = $nombreComp;
        $docIdentidad = $colegiatura['per_nro_dociden'] ?? '-';
        $direccionGen = $colegiatura['per_direccion'] ?? '-';
    } elseif ($colegiado) {
        $solicitanteNombre = !empty(trim($colegiado['solicitante'] ?? '')) ? $colegiado['solicitante'] : 'Cliente #' . $usuarioId;
        $docIdentidad = $colegiado['per_nro_dociden'] ?? $colegiado['cli_nro_dociden'] ?? '-';
        $direccionGen = $colegiado['per_direccion'] ?? $colegiado['cli_direccion'] ?? '-';
    }

    $costoFmt = !empty($tramite['tra_costo']) && (float)$tramite['tra_costo'] > 0
        ? number_format((float)$tramite['tra_costo'], 2, '.', '')
        : ($esColegiatura || str_contains(strtolower($tramite['tipo_tramite'] ?? ''), 'colegiatura') ? '1000.00' : number_format((float)($tramite['tit_monto'] ?? 0), 2, '.', ''));

    echo json_encode([
        'success' => true,
        'data' => [
            'id' => (int)$tramite['tra_id'],
            'solicitante' => $solicitanteNombre,
            'documento_identidad' => $docIdentidad,
            'direccion' => $direccionGen,
            'titulo' => $tramite['tra_titulo'] ?? '',
            'tipo_tramite' => $tramite['tipo_tramite'] ?? '',
            'asunto' => $tramite['asunto'] ?? '',
            'grupo' => $tramite['tit_grupo'] ?? '',
            'estado' => $tramite['tra_estado'] ?? 'Pendiente',
            'costo' => $costoFmt,
            'fecha_creacion_fmt' => !empty($tramite['tra_fecha_creacion']) ? date('d/m/Y H:i', strtotime($tramite['tra_fecha_creacion'])) : '',
            'fecha_actualizacion_fmt' => !empty($tramite['tra_fecha_actualizacion']) ? date('d/m/Y H:i', strtotime($tramite['tra_fecha_actualizacion'])) : '',
            'fecha_limite_fmt' => !empty($tramite['fecha_limite']) ? date('d/m/Y H:i', strtotime($tramite['fecha_limite'])) : '',
            'comentarios' => $tramite['tra_comentarios'] ?? '',
            'archivo_path' => $tramite['tra_archivo_path'] ?? '',
            'es_colegiatura' => $esColegiatura,
            'colegiatura_detalle' => $esColegiatura ? [
                'email' => !empty($colegiatura['per_email']) ? $colegiatura['per_email'] : '-',
                'celular' => !empty($colegiatura['per_celular']) ? $colegiatura['per_celular'] : '-',
                'telefono' => !empty($colegiatura['per_telefono']) ? $colegiatura['per_telefono'] : '-',
                'direccion' => !empty($colegiatura['per_direccion']) ? $colegiatura['per_direccion'] : '-',
                'ubicacion' => !empty($colegiatura['ubicacion']) ? $colegiatura['ubicacion'] : '-',
                'genero' => ($colegiatura['per_genero'] ?? '') === 'M' ? 'Masculino' : (($colegiatura['per_genero'] ?? '') === 'F' ? 'Femenino' : (!empty($colegiatura['per_genero']) ? $colegiatura['per_genero'] : '-')),
                'estado_civil' => match($colegiatura['per_estciv'] ?? '') {
                    'S' => 'Soltero(a)',
                    'C' => 'Casado(a)',
                    'D' => 'Divorciado(a)',
                    'V' => 'Viudo(a)',
                    default => (!empty($colegiatura['per_estciv']) ? $colegiatura['per_estciv'] : '-'),
                },
                'num_hijos' => (isset($colegiatura['per_num_hijos']) && $colegiatura['per_num_hijos'] !== '') ? $colegiatura['per_num_hijos'] : '-',
                'fecha_nacimiento' => (!empty($colegiatura['per_fecnac']) && $colegiatura['per_fecnac'] !== '0000-00-00') ? date('d/m/Y', strtotime($colegiatura['per_fecnac'])) : '-',
                'nacionalidad' => !empty($colegiatura['nac_nombre']) ? $colegiatura['nac_nombre'] : '-',
                'grado_academico' => !empty($colegiatura['grado_academico']) ? $colegiatura['grado_academico'] : '-',
                'aseguradora' => !empty($colegiatura['aseguradora']) ? $colegiatura['aseguradora'] : '-',
                'situacion_laboral' => !empty($colegiatura['situacion_laboral']) ? $colegiatura['situacion_laboral'] : '-',
                'rutas_pdf' => $colegiatura['rutas_pdf'] ?? '',
            ] : null,
            'colegiado_datos' => ($colegiado && !$esColegiatura) ? [
                'solicitante' => $colegiado['solicitante'] ?? '-',
                'documento' => $colegiado['per_nro_dociden'] ?? $colegiado['cli_nro_dociden'] ?? '-',
                'email' => !empty($colegiado['per_email']) ? $colegiado['per_email'] : '-',
                'celular' => !empty($colegiado['per_celular']) ? $colegiado['per_celular'] : '-',
                'telefono' => !empty($colegiado['per_telefono']) ? $colegiado['per_telefono'] : '-',
                'ubicacion' => !empty($colegiado['ubicacion']) ? $colegiado['ubicacion'] : '-',
                'direccion' => !empty($colegiado['per_direccion']) ? $colegiado['per_direccion'] : (!empty($colegiado['cli_direccion']) ? $colegiado['cli_direccion'] : '-'),
            ] : null,
        ]
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $traId = (int) ($_POST['tra_id'] ?? 0);
    $comentario = trim((string) ($_POST['comentario'] ?? ''));

    if ($traId > 0) {
        if ($accion === 'eliminar') {
            if (!$canDeleteTramites) {
                http_response_code(403);
                die('No tienes permiso para eliminar trámites.');
            }

            // 1. Buscar si hay archivos vinculados en TRAMITE_COLEGIATURA
            $rutasColegiatura = [];
            $stmtColSel = $db->prepare("SELECT rutas_pdf FROM TRAMITE_COLEGIATURA WHERE tra_id = ?");
            if ($stmtColSel) {
                $stmtColSel->bind_param('i', $traId);
                $stmtColSel->execute();
                $resColSel = $stmtColSel->get_result();
                while ($rowColSel = $resColSel->fetch_assoc()) {
                    $rutasStr = trim((string)($rowColSel['rutas_pdf'] ?? ''));
                    if ($rutasStr !== '') {
                        $rutasColegiatura = array_merge($rutasColegiatura, array_map('trim', explode(',', $rutasStr)));
                    }
                }
                $stmtColSel->close();
            }

            // 2. Obtener la ruta del archivo adjunto general en tramite
            $filesToDelete = [];
            $stmtSel = $db->prepare("SELECT tra_archivo_path FROM tramite WHERE tra_id = ?");
            $stmtSel->bind_param('i', $traId);
            $stmtSel->execute();
            $resSel = $stmtSel->get_result();

            if ($rowSel = $resSel->fetch_assoc()) {
                $filePath = trim((string) ($rowSel['tra_archivo_path'] ?? ''));
                if ($filePath !== '') {
                    $jsonFiles = json_decode($filePath, true);
                    $filesToDelete = is_array($jsonFiles) ? $jsonFiles : array_map('trim', explode(',', $filePath));
                }
            }
            $stmtSel->close();

            // Combinar y eliminar todos los archivos físicos del servidor
            $allFiles = array_unique(array_merge($filesToDelete, $rutasColegiatura));
            $projectRoot = dirname(__DIR__);
            foreach ($allFiles as $f) {
                $f = trim((string) $f);
                if ($f === '' || preg_match('/^https?:\/\//i', $f)) continue;

                $fullPath = $projectRoot . '/' . ltrim($f, '/');
                if (file_exists($fullPath) && is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }

            // 3. Eliminar registro hijo de TRAMITE_COLEGIATURA si existe
            $stmtDelCol = $db->prepare("DELETE FROM TRAMITE_COLEGIATURA WHERE tra_id = ?");
            if ($stmtDelCol) {
                $stmtDelCol->bind_param('i', $traId);
                $stmtDelCol->execute();
                $stmtDelCol->close();
            }

            // 4. Eliminar el registro padre de tramite
            $stmtDel = $db->prepare("DELETE FROM tramite WHERE tra_id = ?");
            $stmtDel->bind_param('i', $traId);
            $stmtDel->execute();
            $stmtDel->close();
        }

        if ($accion === 'en_revision') {
            if (!$canReviewTramites) {
                http_response_code(403);
                die('No tienes permiso para poner trámites en revisión.');
            }
            $estadoFinal = 'En revisión';
            $comentarioFinal = $comentario !== '' ? $comentario : 'Trámite puesto en revisión.';

            $stmt = $db->prepare("
                UPDATE tramite
                SET tra_estado = ?,
                    tra_comentarios = ?,
                    tra_fecha_actualizacion = NOW()
                WHERE tra_id = ?
            ");
            $stmt->bind_param('ssi', $estadoFinal, $comentarioFinal, $traId);
            $stmt->execute();
            $stmt->close();
        }

        if ($accion === 'aceptar') {
            $estadoFinal = 'Aprobados';
            $comentarioFinal = $comentario !== '' ? $comentario : 'Trámite aceptado.';

            $stmt = $db->prepare("
                UPDATE tramite
                SET tra_estado = ?,
                    tra_comentarios = ?,
                    tra_fecha_actualizacion = NOW()
                WHERE tra_id = ?
            ");
            $stmt->bind_param('ssi', $estadoFinal, $comentarioFinal, $traId);
            $stmt->execute();
            $stmt->close();
        }

        if ($accion === 'rechazar') {
            if (!$canRejectTramites) {
                http_response_code(403);
                die('No tienes permiso para rechazar trámites.');
            }
            $estadoFinal = 'Rechazados';
            $comentarioFinal = $comentario !== '' ? $comentario : 'Trámite rechazado.';

            $stmt = $db->prepare("
                UPDATE tramite
                SET tra_estado = ?,
                    tra_comentarios = ?,
                    tra_fecha_actualizacion = NOW()
                WHERE tra_id = ?
            ");
            $stmt->bind_param('ssi', $estadoFinal, $comentarioFinal, $traId);
            $stmt->execute();
            $stmt->close();
        }

        if ($accion === 'observar') {
            $estadoFinal = 'Observados';
            $comentarioFinal = $comentario !== '' ? $comentario : 'Trámite observado.';

            $stmt = $db->prepare("
                UPDATE tramite
                SET tra_estado = ?,
                    tra_comentarios = ?,
                    tra_fecha_actualizacion = NOW()
                WHERE tra_id = ?
            ");
            $stmt->bind_param('ssi', $estadoFinal, $comentarioFinal, $traId);
            $stmt->execute();
            $stmt->close();
        }
    }

    header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'tramites.php'));
    exit;
}

$db->query("
    UPDATE tramite
    SET tra_estado = 'Observados',
        tra_comentarios = 'Trámite observado automáticamente por superar el plazo máximo de 10 días.',
        tra_fecha_actualizacion = NOW()
    WHERE tra_estado IN ('Pendiente', 'En revisión')
      AND tra_fecha_creacion < DATE_SUB(NOW(), INTERVAL 10 DAY)
");

$resultado = $db->query("
    SELECT
        t.tra_id,
        t.tra_usuario_id,
        t.tra_tipo_tramite_id,
        t.tra_titulo,
        t.tra_descripcion AS asunto,
        t.tra_estado,
        t.tra_costo,
        t.tra_archivo_path,
        t.tra_comentarios,
        t.tra_fecha_creacion,
        t.tra_fecha_actualizacion,
        DATE_ADD(t.tra_fecha_creacion, INTERVAL 7 DAY) AS fecha_limite,
        COALESCE(
            NULLIF(TRIM(CONCAT(COALESCE(tc.per_nombres,''), ' ', COALESCE(tc.per_ape_paterno,''), ' ', COALESCE(tc.per_ape_materno,''))), ''),
            NULLIF(TRIM(CONCAT(COALESCE(p.per_nombres,''), ' ', COALESCE(p.per_ape_paterno,''), ' ', COALESCE(p.per_ape_materno,''))), ''),
            c.cli_razon_social,
            IF(t.tra_usuario_id IS NOT NULL AND t.tra_usuario_id > 0, CONCAT('Cliente #', t.tra_usuario_id), 'Postulante Público')
        ) AS solicitante,
        COALESCE(tc.per_nro_dociden, p.per_nro_dociden, c.cli_nro_dociden, '-') AS cli_nro_dociden,
        COALESCE(tc.per_direccion, p.per_direccion, c.cli_direccion, '-') AS cli_direccion,
        COALESCE(tt.tit_nombre, CONCAT('Tipo #', t.tra_tipo_tramite_id)) AS tipo_tramite,
        tt.tit_grupo,
        tt.tit_monto
    FROM tramite t
    LEFT JOIN usuario u ON u.usu_id = t.tra_usuario_id
    LEFT JOIN PERSONA p ON p.per_id = u.per_id
    LEFT JOIN CLIENTE c ON c.cli_id = t.tra_usuario_id
    LEFT JOIN TRAMITE_COLEGIATURA tc ON tc.tra_id = t.tra_id
    LEFT JOIN tipo_tramite tt ON tt.tit_id = t.tra_tipo_tramite_id
    ORDER BY t.tra_fecha_creacion DESC
");

$tramites = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

$estadisticas = [
    'Pendiente' => 0,
    'En revisión' => 0,
    'Observados' => 0,
    'Rechazados' => 0,
    'Aprobados' => 0,
];

foreach ($tramites as $tramite) {
    $estado = $tramite['tra_estado'] ?? 'Pendiente';

    if (isset($estadisticas[$estado])) {
        $estadisticas[$estado]++;
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<?php include __DIR__ . '/partials/admin_head.php'; ?>

<body>

<?php include __DIR__ . '/partials/admin_topbar.php'; ?>

<div class="admin-layout" id="adminLayout">

    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <section class="admin-content">
        <main class="admin-page tramites-page">

            <nav class="admin-breadcrumb">
                <a href="<?= e($basePath) ?>/portal-admin/dashboard.php">Dashboard</a>
                <span class="admin-breadcrumb__separator">></span>
                <span>Gestión Operativa</span>
                <span class="admin-breadcrumb__separator">></span>
                <span class="admin-breadcrumb__current">Trámites</span>
            </nav>

            <header class="page__header">
                <div>
                    <h1>Administración de Trámites</h1>
                    <p>Gestiona los trámites registrados en el sistema.</p>
                </div>
            </header>

            <section class="tramites-stats">
                <button type="button" class="tramite-stat-card is-active" data-estado="Pendiente">
                    <div class="tramite-stat-card__icon tramite-stat-card__icon--pendiente">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div class="tramite-stat-card__content">
                        <strong><?= (int) ($estadisticas['Pendiente'] ?? 0) ?></strong>
                        <span>Pendientes</span>
                    </div>
                </button>

                <button type="button" class="tramite-stat-card" data-estado="En revisión">
                    <div class="tramite-stat-card__icon tramite-stat-card__icon--pendiente">
                        <i class="fa-solid fa-spinner"></i>
                    </div>
                    <div class="tramite-stat-card__content">
                        <strong><?= (int) ($estadisticas['En revisión'] ?? 0) ?></strong>
                        <span>En revisión</span>
                    </div>
                </button>

                <button type="button" class="tramite-stat-card" data-estado="Observados">
                    <div class="tramite-stat-card__icon tramite-stat-card__icon--observado">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>
                    <div class="tramite-stat-card__content">
                        <strong><?= (int) ($estadisticas['Observados'] ?? 0) ?></strong>
                        <span>Observados</span>
                    </div>
                </button>

                <button type="button" class="tramite-stat-card" data-estado="Rechazados">
                    <div class="tramite-stat-card__icon tramite-stat-card__icon--rechazado">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>
                    <div class="tramite-stat-card__content">
                        <strong><?= (int) ($estadisticas['Rechazados'] ?? 0) ?></strong>
                        <span>Rechazados</span>
                    </div>
                </button>

                <button type="button" class="tramite-stat-card" data-estado="Aprobados">
                    <div class="tramite-stat-card__icon tramite-stat-card__icon--aprobado">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div class="tramite-stat-card__content">
                        <strong><?= (int) ($estadisticas['Aprobados'] ?? 0) ?></strong>
                        <span>Aprobados</span>
                    </div>
                </button>
            </section>

            <section class="admin-panel tramites-filters-panel">
                <div class="tramites-filters">
                    <div class="tramites-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            type="text"
                            id="tramitesSearchInput"
                            placeholder="Buscar por ID, solicitante, tipo, título o asunto..."
                            autocomplete="off"
                        >
                    </div>

                    <select id="estadoFilter">
                        <option value="Todos">Todos los estados</option>
                        <option value="Pendiente">Pendiente</option>
                        <option value="En revisión">En revisión</option>
                        <option value="Observados">Observados</option>
                        <option value="Rechazados">Rechazados</option>
                        <option value="Aprobados">Aprobados</option>
                    </select>

                    <button type="button" class="btn btn-secondary-outline tramites-clear-btn" id="limpiarFiltrosBtn">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </section>

            <section class="admin-panel">
                <div class="admin-panel__header">
                    <div>
                        <h2>Lista de Trámites</h2>
                        <p><span id="tramitesCount"><?= count($tramites) ?></span> trámite(s) encontrado(s)</p>
                    </div>
                </div>

                <div class="tramites-table-wrapper">
                    <table class="tramites-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Solicitante</th>
                                <th>Tipo de Trámite</th>
                                <th>Título</th>
                                <th>Asunto</th>
                                <th>Estado</th>
                                <th>Fecha límite</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>

                        <tbody id="tramitesTableBody">
                            <?php foreach ($tramites as $t): ?>
                                <?php
                                $id = (int) $t['tra_id'];
                                $usuarioId = (int) $t['tra_usuario_id'];
                                $solicitante = trim((string) ($t['solicitante'] ?? ''));
                                $tipoTramite = trim((string) ($t['tipo_tramite'] ?? ''));
                                $titulo = (string) ($t['tra_titulo'] ?? '');
                                $asunto = (string) ($t['asunto'] ?? '');
                                $estado = (string) ($t['tra_estado'] ?? 'Pendiente');
                                $fechaLimite = (string) ($t['fecha_limite'] ?? '');
                                $archivoPath = (string) ($t['tra_archivo_path'] ?? '');

                                $searchText = mb_strtolower(
                                    $id . ' ' .
                                    $solicitante . ' ' .
                                    $tipoTramite . ' ' .
                                    $titulo . ' ' .
                                    $asunto . ' ' .
                                    $estado
                                );
                                ?>

                                <tr
                                    class="tramite-row"
                                    data-id="<?= $id ?>"
                                    data-estado="<?= e($estado) ?>"
                                    data-search="<?= e($searchText) ?>"
                                >
                                    <td><?= $id ?></td>

                                    <td>
                                        <div class="tramite-user">
                                            <strong><?= e($solicitante) ?></strong>
                                            <?php if ($usuarioId > 0): ?>
                                                <span>ID Cliente: <?= $usuarioId ?></span>
                                            <?php elseif (!empty($t['tc_id'])): ?>
                                                <span style="color: #64748b; font-size: 12px;">Anónimo (Postulante)</span>
                                            <?php else: ?>
                                                <span style="color: #64748b; font-size: 12px;">Anónimo</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <td><?= e($tipoTramite) ?></td>
                                    <td><?= e($titulo) ?></td>
                                    <td class="tramite-asunto"><?= e($asunto) ?></td>

                                    <td style="text-align: center;">
                                        <span class="tramite-chip <?= e(estadoChipClass($estado)) ?>">
                                            <?= e($estado) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="tramite-fecha-limite">
                                            <strong><?= e(formatearFecha($fechaLimite)) ?></strong>
                                            <span><?= in_array($estado, ['Observados', 'Aprobados'], true) ? 'Finalizado' : 'Máximo 10 días' ?></span>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="tramites-actions">
                                            <?php if ($canViewTramites): ?>
                                            <button
                                                type="button"
                                                class="table-action"
                                                title="Ver detalle"
                                                onclick="abrirModalDetalle(<?= $id ?>)"
                                            >
                                                <i class="fa-regular fa-eye"></i>
                                            </button>
                                            <?php endif; ?>

                                            <?php if ($hasAnyTramiteAction): ?>
                                            <div class="actions-menu">
                                                <button
                                                    type="button"
                                                    class="table-action actions-menu__btn"
                                                    title="Más acciones"
                                                    onclick="toggleTramiteMenu(event, <?= $id ?>)"
                                                >
                                                    <i class="fa-solid fa-ellipsis"></i>
                                                </button>

                                                <div class="actions-menu__dropdown" id="tramiteMenu<?= $id ?>">
                                                     <?php if ($canReviewTramites): ?>
                                                     <button type="button" onclick='abrirModalAccion("en_revision", <?= $id ?>, <?= json_encode($titulo, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                         <i class="fa-solid fa-spinner"></i>
                                                         Poner en revisión
                                                     </button>
                                                     <?php endif; ?>

                                                     <?php if ($canApproveTramites): ?>
                                                     <button type="button" onclick='abrirModalAccion("aceptar", <?= $id ?>, <?= json_encode($titulo, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                         <i class="fa-solid fa-check"></i>
                                                         Aceptar
                                                     </button>
                                                     <?php endif; ?>

                                                    <?php if ($canObserveTramites): ?>
                                                    <button type="button" onclick='abrirModalAccion("observar", <?= $id ?>, <?= json_encode($titulo, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                        <i class="fa-solid fa-comment-dots"></i>
                                                        Enviar observación
                                                    </button>
                                                    <?php endif; ?>

                                                    <?php if ($canRejectTramites): ?>
                                                    <button type="button" onclick='abrirModalAccion("rechazar", <?= $id ?>, <?= json_encode($titulo, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                        <i class="fa-solid fa-xmark"></i>
                                                        Rechazar
                                                    </button>
                                                    <?php endif; ?>

                                                    <?php 
                                                     $rutasArray = [];
                                                     $rawPaths = !empty($t['rutas_pdf']) ? $t['rutas_pdf'] : $archivoPath;
                                                     if (!empty($rawPaths)) {
                                                         $jsonDec = json_decode($rawPaths, true);
                                                         $rutasArray = is_array($jsonDec) ? $jsonDec : array_map('trim', explode(',', $rawPaths));
                                                     }
                                                     $rutasArray = array_values(array_filter($rutasArray));
                                                     ?>
                                                     <?php foreach ($rutasArray as $idx => $rPath): ?>
                                                         <?php if ($rPath !== ''): ?>
                                                             <a href="<?= e($basePath . '/' . ltrim($rPath, '/')) ?>" target="_blank">
                                                                 <i class="fa-regular fa-file-pdf" style="color: #dc2626;"></i>
                                                                 <?= count($rutasArray) > 1 ? ('Ver archivo #' . ($idx + 1)) : 'Ver archivo' ?>
                                                             </a>
                                                         <?php endif; ?>
                                                     <?php endforeach; ?>

                                                    <?php if ($canDeleteTramites): ?>
                                                    <button type="button" style="color: #dc2626;"
                                                        data-id="<?= $id ?>"
                                                        data-titulo="<?= e($titulo) ?>"
                                                        onclick="confirmarEliminarTramiteBtn(this)">
                                                        <i class="fa-solid fa-trash-can" style="color: #dc2626;"></i>
                                                        Eliminar trámite
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($tramites)): ?>
                                <tr>
                                    <td colspan="8" class="tramites-empty">
                                        No hay trámites registrados.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </section>
</div>

<div class="modal-backdrop" id="detalleTramiteModal" hidden>
    <div class="modal modal--compact">
        <div class="modal__header">
            <div>
                <h2>Detalle del trámite</h2>
                <p>Resumen completo del trámite seleccionado.</p>
            </div>

            <button type="button" class="modal__close" onclick="cerrarModalDetalle()">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="modal__body">
            <!-- Spinner / Loader aislado de pantalla entera del modal -->
            <div id="detalleModalLoader" style="display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0; margin: 10px 0;">
                <!-- <i class="fa-solid fa-circle-notch fa-spin" style="font-size: 38px; color: #2563eb; margin-bottom: 16px;"></i> -->
                <span style="font-size: 15px; font-weight: 600; color: #1e293b;">Cargando información del trámite...</span>
                <!-- <span style="font-size: 13px; color: #64748b; margin-top: 6px;">Consultando base de datos Aiven Cloud. Por favor espere.</span> -->
            </div>

            <!-- Contenido real que permanece 100% oculto mientras se procesa el AJAX -->
            <div id="detalleModalContent" style="display: none;">
                <div class="tramite-resumen-card">
                    <div class="tramite-resumen-card__header">
                        <h3>Resumen del trámite</h3>
                        <p>Información general registrada para este trámite.</p>
                    </div>

                    <div class="tramite-detail-grid tramite-detail-grid--principal">
                        <div><span>ID</span><strong id="detalleId">-</strong></div>
                        <div><span>Solicitante</span><strong id="detalleSolicitante">-</strong></div>
                        <div><span>Documento</span><strong id="detalleDocumentoIdentidad">-</strong></div>
                        <div><span>Dirección</span><strong id="detalleDireccion">-</strong></div>
                        <div><span>Título</span><strong id="detalleTitulo">-</strong></div>
                        <div><span>Tipo de trámite</span><strong id="detalleTipo">-</strong></div>
                        <div><span>Asunto</span><strong id="detalleAsunto">-</strong></div>
                        <div><span>Grupo</span><strong id="detalleGrupo">-</strong></div>
                        <div><span>Estado</span><strong id="detalleEstado">-</strong></div>
                        <div><span>Costo</span><strong id="detalleCosto">-</strong></div>
                        <div><span>Fecha ingreso</span><strong id="detalleFechaCreacion">-</strong></div>
                        <div><span>Fecha límite</span><strong id="detalleFechaLimite">-</strong></div>
                        <div><span>Última actualización</span><strong id="detalleFechaActualizacion">-</strong></div>
                    </div>
                </div>

                <div class="tramite-resumen-card" id="colegiaturaDetalleCard" style="display: none; margin-top: 16px; border-left: 4px solid #C90000;">
                    <div class="tramite-resumen-card__header">
                        <h3 style="color: #C90000;"><i class="fa-solid fa-graduation-cap"></i> Detalles de Colegiatura (Postulante)</h3>
                        <p>Información específica registrada por el postulante en el formulario de colegiatura.</p>
                    </div>

                    <div class="tramite-detail-grid tramite-detail-grid--principal">
                        <div><span>Email</span><strong id="colEmail">-</strong></div>
                        <div><span>Teléfono / Celular</span><strong id="colContacto">-</strong></div>
                        <div><span>Ubicación (Dep-Prov-Dis)</span><strong id="colUbicacion">-</strong></div>
                        <div><span>Dirección</span><strong id="colDireccion">-</strong></div>
                        <div><span>Grado Académico</span><strong id="colGrado">-</strong></div>
                        <div><span>Situación Laboral</span><strong id="colSituacionLaboral">-</strong></div>
                        <div><span>Aseguradora</span><strong id="colAseguradora">-</strong></div>
                        <div><span>Nacionalidad</span><strong id="colNacionalidad">-</strong></div>
                        <div><span>Género</span><strong id="colGenero">-</strong></div>
                        <div><span>Estado Civil</span><strong id="colEstadoCivil">-</strong></div>
                        <div><span>N° Hijos</span><strong id="colHijos">-</strong></div>
                        <div><span>Fecha Nacimiento</span><strong id="colFecnac">-</strong></div>
                    </div>
                </div>

                <div class="tramite-resumen-card" id="colegiadoDatosCard" style="display: none; margin-top: 16px; border-left: 4px solid #1E40AF;">
                    <div class="tramite-resumen-card__header">
                        <h3 style="color: #1E40AF;"><i class="fa-solid fa-id-card"></i> Datos del Colegiado</h3>
                        <p>Información del colegiado registrada en la base de datos del sistema.</p>
                    </div>

                    <div class="tramite-detail-grid tramite-detail-grid--principal">
                        <div><span>Solicitante</span><strong id="colgNombre">-</strong></div>
                        <div><span>N° Documento</span><strong id="colgDocumento">-</strong></div>
                        <div><span>Email</span><strong id="colgEmail">-</strong></div>
                        <div><span>Teléfono / Celular</span><strong id="colgContacto">-</strong></div>
                        <div><span>Ubicación (Dep-Prov-Dis)</span><strong id="colgUbicacion">-</strong></div>
                        <div><span>Dirección</span><strong id="colgDireccion">-</strong></div>
                    </div>
                </div>

                <div class="tramite-resumen-card" style="margin-top: 16px;">
                    <div class="tramite-resumen-card__header">
                        <h3><i class="fa-solid fa-comment-dots" style="color: #64748b; font-size: 16px; margin-right: 6px;"></i> Comentario / Observación</h3>
                    </div>
                    <div style="padding: 16px 20px;">
                        <p id="detalleComentarios" style="margin: 0; color: #334155; font-size: 14px; line-height: 1.6;">Sin comentarios.</p>
                    </div>
                </div>

                <div class="tramite-resumen-card" style="margin-top: 16px;">
                    <div class="tramite-resumen-card__header">
                        <h3><i class="fa-solid fa-folder-open" style="color: #64748b; font-size: 16px; margin-right: 6px;"></i> Documentos / Archivos Adjuntos</h3>
                    </div>
                    <div style="padding: 16px 20px;">
                        <div id="detalleDocumento" class="tramite-document-box" style="display: flex; flex-wrap: wrap; gap: 12px;">
                            Sin documento adjunto.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal__footer modal__footer--space-between">
            <div class="detalle-actions">
                <?php if ($canReviewTramites): ?>
                <button type="button" class="detalle-action-btn" style="background-color: #fef3c7; color: #b45309; border-color: #fde68a;" onclick="accionDesdeDetalle('en_revision')">
                    <i class="fa-solid fa-spinner"></i> En revisión
                </button>
                <?php endif; ?>

                <?php if ($canApproveTramites): ?>
                <button type="button" class="detalle-action-btn detalle-action-btn--aprobar" onclick="accionDesdeDetalle('aceptar')">
                    <i class="fa-solid fa-check"></i> Aprobar
                </button>
                <?php endif; ?>

                <?php if ($canObserveTramites): ?>
                <button type="button" class="detalle-action-btn detalle-action-btn--observar" onclick="accionDesdeDetalle('observar')">
                    <i class="fa-solid fa-comment-dots"></i> Observar
                </button>
                <?php endif; ?>

                <?php if ($canRejectTramites): ?>
                <button type="button" class="detalle-action-btn detalle-action-btn--rechazar" onclick="accionDesdeDetalle('rechazar')">
                    <i class="fa-solid fa-xmark"></i> Rechazar
                </button>
                <?php endif; ?>

                <?php if ($canDeleteTramites): ?>
                <button type="button" class="detalle-action-btn" style="background-color: #fee2e2; color: #dc2626; border-color: #fca5a5;" onclick="eliminarDesdeDetalle()">
                    <i class="fa-solid fa-trash-can"></i> Eliminar
                </button>
                <?php endif; ?>

                <button type="button" class="detalle-cancel-btn" onclick="cerrarModalDetalle()">
                    Cancelar
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="accionTramiteModal" hidden>
    <div class="modal modal--compact">
        <form method="POST" id="accionTramiteForm">
            <input type="hidden" name="tra_id" id="accionTraId">
            <input type="hidden" name="accion" id="accionTipo">

            <div class="modal__header">
                <div>
                    <h2 id="accionTitulo">Gestionar trámite</h2>
                    <p id="accionSubtitulo"></p>
                </div>

                <button type="button" class="modal__close" onclick="cerrarModalAccion()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal__body" style="padding: 20px;">
                <div style="display: flex; flex-direction: column; gap: 8px; align-items: stretch; width: 100%;">
                    <label for="accionComentario" style="font-weight: 600; font-size: 14px; color: #1e293b; display: block; text-align: left; margin: 0;">
                        Comentario / Observación
                    </label>
                    <textarea
                        name="comentario"
                        id="accionComentario"
                        rows="4"
                        placeholder="Escribe un comentario para el trámite..."
                        style="width: 100%; min-height: 110px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; font-family: inherit; resize: vertical; box-sizing: border-box; display: block; background: #ffffff; color: #0f172a;"
                    ></textarea>
                </div>
            </div>

            <div class="modal__footer">
                <button type="button" class="btn btn-secondary-outline" onclick="cerrarModalAccion()">
                    Cancelar
                </button>

                <button type="submit" class="btn btn-primary" id="accionSubmitBtn">
                    Confirmar
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="eliminarTramiteModal" hidden>
    <div class="modal modal--compact">
        <form method="POST" id="eliminarTramiteForm">
            <input type="hidden" name="tra_id" id="eliminarTraId">
            <input type="hidden" name="accion" value="eliminar">

            <div class="modal__header">
                <div>
                    <h2 style="color: #dc2626;">Eliminar Trámite</h2>
                    <p>Confirma la eliminación permanente de este registro.</p>
                </div>

                <button type="button" class="modal__close" onclick="cerrarModalEliminar()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal__body">
                <div style="background-color: #fef2f2; border: 1px solid #fca5a5; border-radius: 12px; padding: 16px; display: flex; gap: 12px; align-items: flex-start;">
                    <i class="fa-solid fa-triangle-exclamation" style="color: #dc2626; font-size: 20px; margin-top: 2px;"></i>
                    <div style="font-size: 14px; color: #374151; line-height: 1.5;">
                        ¿Estás seguro de que deseas eliminar el trámite <strong id="eliminarTituloTramite"></strong>?
                        <br><br>
                        <span style="color: #dc2626; font-weight: 600; font-size: 13px;">Esta acción eliminará permanentemente el trámite y todos sus archivos adjuntos asociados en el servidor.</span>
                    </div>
                </div>
            </div>

            <div class="modal__footer">
                <button type="button" class="btn btn-secondary-outline" onclick="cerrarModalEliminar()">
                    Cancelar
                </button>

                <button type="submit" class="btn btn-danger">
                    Sí, eliminar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES) ?>;

window.tramitesData = <?= json_encode(
    array_map(function (array $t): array {
        return [
            'id' => (int) $t['tra_id'],
            'usuario_id' => (int) $t['tra_usuario_id'],
            'tipo_tramite_id' => (int) $t['tra_tipo_tramite_id'],
            'solicitante' => $t['solicitante'] ?? '',
            'documento_identidad' => $t['cli_nro_dociden'] ?? '',
            'direccion' => $t['cli_direccion'] ?? '',
            'tipo_tramite' => $t['tipo_tramite'] ?? '',
            'grupo' => $t['tit_grupo'] ?? '',
            'titulo' => $t['tra_titulo'] ?? '',
            'asunto' => $t['asunto'] ?? '',
            'estado' => $t['tra_estado'] ?? 'Pendiente',
            'costo' => !empty($t['tra_costo']) && (float)$t['tra_costo'] > 0 
                ? number_format((float)$t['tra_costo'], 2, '.', '') 
                : (str_contains(strtolower($t['tipo_tramite'] ?? ''), 'colegiatura') ? '1000.00' : number_format((float)($t['tit_monto'] ?? 0), 2, '.', '')),
            'archivo_path' => $t['tra_archivo_path'] ?? '',
            'comentarios' => $t['tra_comentarios'] ?? '',
            'fecha_creacion_fmt' => !empty($t['tra_fecha_creacion']) ? date('d/m/Y H:i', strtotime($t['tra_fecha_creacion'])) : '',
            'fecha_actualizacion_fmt' => !empty($t['tra_fecha_actualizacion']) ? date('d/m/Y H:i', strtotime($t['tra_fecha_actualizacion'])) : '',
            'fecha_limite_fmt' => !empty($t['fecha_limite']) ? date('d/m/Y H:i', strtotime($t['fecha_limite'])) : '',
        ];
    }, $tramites),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
) ?>;

let tramiteDetalleSeleccionado = null;

function normalizeText(text) {
    return String(text || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();
}

function aplicarFiltros() {
    const searchInput = document.getElementById('tramitesSearchInput');
    const estadoFilter = document.getElementById('estadoFilter');
    const countEl = document.getElementById('tramitesCount');

    const search = normalizeText(searchInput ? searchInput.value : '');
    const estado = estadoFilter ? estadoFilter.value : 'Todos';

    let visibles = 0;

    document.querySelectorAll('.tramite-row').forEach(row => {
        const rowSearch = normalizeText(row.dataset.search || '');
        const rowEstado = row.dataset.estado || '';

        const visible = (search === '' || rowSearch.includes(search)) &&
            (estado === 'Todos' || rowEstado === estado);

        row.style.display = visible ? '' : 'none';

        if (visible) {
            visibles++;
        }
    });

    if (countEl) {
        countEl.textContent = `${visibles} trámite(s) encontrado(s)`;
    }

    document.querySelectorAll('.tramite-stat-card').forEach(card => {
        card.classList.toggle('is-active', card.dataset.estado === estado);
    });
}

function limpiarFiltros() {
    const searchInput = document.getElementById('tramitesSearchInput');
    const estadoFilter = document.getElementById('estadoFilter');

    if (searchInput) searchInput.value = '';
    if (estadoFilter) estadoFilter.value = 'Todos';

    aplicarFiltros();
}

function toggleTramiteMenu(event, id) {
    event.stopPropagation();

    document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
        if (menu.id !== 'tramiteMenu' + id) {
            menu.classList.remove('is-open');
        }
    });

    const menu = document.getElementById('tramiteMenu' + id);

    if (menu) {
        menu.classList.toggle('is-open');
    }
}

window.abrirModalDetalle = function(id) {
    const loader = document.getElementById('detalleModalLoader');
    const content = document.getElementById('detalleModalContent');
    const colCard = document.getElementById('colegiaturaDetalleCard');
    const colgCard = document.getElementById('colegiadoDatosCard');
    const documentoBox = document.getElementById('detalleDocumento');

    // 1. Mostrar spinner limpio de pantalla entera del modal y ocultar TODO el contenido
    if (loader) loader.style.setProperty('display', 'flex', 'important');
    if (content) content.style.setProperty('display', 'none', 'important');
    if (colCard) colCard.style.setProperty('display', 'none', 'important');
    if (colgCard) colgCard.style.setProperty('display', 'none', 'important');

    const modal = document.getElementById('detalleTramiteModal');
    if (modal) modal.hidden = false;

    const basePath = window.basePath || '';
    fetch(`${basePath}/portal-admin/tramites.php?action=obtener_detalle&id=${id}`)
        .then(res => res.json())
        .then(response => {
            if (!response.success || !response.data) {
                if (loader) loader.style.setProperty('display', 'none', 'important');
                if (content) content.style.setProperty('display', 'block', 'important');
                if (documentoBox) documentoBox.textContent = 'Error al cargar los detalles del trámite.';
                return;
            }

            const tramite = response.data;
            tramiteDetalleSeleccionado = tramite;

            document.getElementById('detalleId').textContent = tramite.id || '-';
            document.getElementById('detalleSolicitante').textContent = tramite.solicitante || '-';
            document.getElementById('detalleDocumentoIdentidad').textContent = tramite.documento_identidad || '-';
            document.getElementById('detalleDireccion').textContent = tramite.direccion || '-';
            document.getElementById('detalleTitulo').textContent = tramite.titulo || '-';
            document.getElementById('detalleTipo').textContent = tramite.tipo_tramite || '-';
            document.getElementById('detalleAsunto').textContent = tramite.asunto || '-';
            document.getElementById('detalleGrupo').textContent = tramite.grupo || '-';
            document.getElementById('detalleEstado').textContent = tramite.estado || '-';
            document.getElementById('detalleCosto').textContent = tramite.costo ? 'S/ ' + tramite.costo : '-';
            document.getElementById('detalleFechaCreacion').textContent = tramite.fecha_creacion_fmt || '-';
            document.getElementById('detalleFechaLimite').textContent = tramite.fecha_limite_fmt || '-';
            document.getElementById('detalleFechaActualizacion').textContent = tramite.fecha_actualizacion_fmt || '-';
            document.getElementById('detalleComentarios').textContent = tramite.comentarios || 'Sin comentarios.';

            // SEGMENTACIÓN EXCLUSIVA DE TARJETAS:
            // CASO A: Postulante (Colegiatura) -> Mostrar SOLO Detalles de Colegiatura, Ocultar Datos del Colegiado
            if (tramite.es_colegiatura && tramite.colegiatura_detalle && colCard) {
                const cd = tramite.colegiatura_detalle;
                document.getElementById('colEmail').textContent = cd.email || '-';
                document.getElementById('colContacto').textContent = `${cd.celular || '-'} / ${cd.telefono || '-'}`;
                document.getElementById('colUbicacion').textContent = cd.ubicacion || '-';
                document.getElementById('colDireccion').textContent = cd.direccion || '-';
                document.getElementById('colGrado').textContent = cd.grado_academico || '-';
                document.getElementById('colSituacionLaboral').textContent = cd.situacion_laboral || '-';
                document.getElementById('colAseguradora').textContent = cd.aseguradora || '-';
                document.getElementById('colNacionalidad').textContent = cd.nacionalidad || '-';
                document.getElementById('colGenero').textContent = cd.genero || '-';
                document.getElementById('colEstadoCivil').textContent = cd.estado_civil || '-';
                document.getElementById('colHijos').textContent = cd.num_hijos ?? '-';
                document.getElementById('colFecnac').textContent = cd.fecha_nacimiento || '-';
                colCard.style.setProperty('display', 'block', 'important');
                if (colgCard) colgCard.style.setProperty('display', 'none', 'important');
            } 
            // CASO B: Colegiado Registrado -> Mostrar SOLO Datos del Colegiado, Ocultar Detalles de Colegiatura
            else if (tramite.colegiado_datos && colgCard) {
                const cg = tramite.colegiado_datos;
                document.getElementById('colgNombre').textContent = cg.solicitante || tramite.solicitante || '-';
                document.getElementById('colgDocumento').textContent = cg.documento || tramite.documento_identidad || '-';
                document.getElementById('colgEmail').textContent = cg.email || '-';
                document.getElementById('colgContacto').textContent = `${cg.celular || '-'} / ${cg.telefono || '-'}`;
                document.getElementById('colgUbicacion').textContent = cg.ubicacion || '-';
                document.getElementById('colgDireccion').textContent = cg.direccion || tramite.direccion || '-';
                colgCard.style.setProperty('display', 'block', 'important');
                if (colCard) colCard.style.setProperty('display', 'none', 'important');
            } 
            else {
                if (colCard) colCard.style.setProperty('display', 'none', 'important');
                if (colgCard) colgCard.style.setProperty('display', 'none', 'important');
            }

            // MULTI-FILE ATTACHMENTS RENDERING
            const setRutas = new Set();

            if (tramite.colegiatura_detalle && tramite.colegiatura_detalle.rutas_pdf) {
                String(tramite.colegiatura_detalle.rutas_pdf).split(',').forEach(r => {
                    if (r.trim()) setRutas.add(r.trim());
                });
            }

            if (tramite.archivo_path) {
                let jsonFiles = null;
                try { jsonFiles = JSON.parse(tramite.archivo_path); } catch (e) { jsonFiles = null; }
                const list = Array.isArray(jsonFiles) ? jsonFiles : String(tramite.archivo_path).split(',');
                list.forEach(r => {
                    if (String(r).trim()) setRutas.add(String(r).trim());
                });
            }

            const archivos = Array.from(setRutas);

            if (archivos.length > 0) {
                let htmlArchivos = '';
                archivos.forEach((path, idx) => {
                    const url = `${window.basePath}/${String(path).replace(/^\/+/, '')}`;
                    const filename = path.split('/').pop();
                    htmlArchivos += `
                        <a href="${url}" target="_blank" class="tramite-document-link" style="display: inline-flex; align-items: center; gap: 8px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px 16px; border-radius: 8px; text-decoration: none; color: #0f172a; font-weight: 600; font-size: 13px;">
                            <i class="fa-regular fa-file-pdf" style="color: #dc2626; font-size: 20px;"></i>
                            <span>Ver documento #${idx + 1} (${filename})</span>
                        </a>
                    `;
                });
                if (documentoBox) documentoBox.innerHTML = htmlArchivos;
            } else {
                if (documentoBox) documentoBox.textContent = 'Sin documento adjunto.';
            }

            // 2. Ocultar loader y revelar el contenido limpio ya poblado
            if (loader) loader.style.setProperty('display', 'none', 'important');
            if (content) content.style.setProperty('display', 'block', 'important');
        })
        .catch(err => {
            console.error(err);
            if (loader) loader.style.setProperty('display', 'none', 'important');
            if (content) content.style.setProperty('display', 'block', 'important');
            if (documentoBox) documentoBox.textContent = 'Error al cargar información del servidor.';
        });
};

function cerrarModalDetalle() {
    const modal = document.getElementById('detalleTramiteModal');
    if (modal) modal.hidden = true;
}

function abrirModalAccion(accion, id, titulo) {
    document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
        menu.classList.remove('is-open');
    });

    const modal = document.getElementById('accionTramiteModal');
    const accionInput = document.getElementById('accionTipo');
    const idInput = document.getElementById('accionTraId');
    const title = document.getElementById('accionTitulo');
    const subtitle = document.getElementById('accionSubtitulo');
    const submitBtn = document.getElementById('accionSubmitBtn');
    const comentario = document.getElementById('accionComentario');

    if (!modal || !accionInput || !idInput || !title || !subtitle || !submitBtn || !comentario) {
        return;
    }

    accionInput.value = accion;
    idInput.value = id;
    comentario.value = '';

    if (accion === 'en_revision') {
        title.textContent = 'Poner en revisión';
        subtitle.textContent = 'El trámite cambiará a estado "En revisión": ' + titulo;
        submitBtn.textContent = 'Poner en revisión';
    }

    if (accion === 'aceptar') {
        title.textContent = 'Aceptar trámite';
        subtitle.textContent = 'Se aprobará el trámite: ' + titulo;
        submitBtn.textContent = 'Aceptar';
    }

    if (accion === 'rechazar') {
        title.textContent = 'Rechazar trámite';
        subtitle.textContent = 'Se rechazará el trámite: ' + titulo;
        submitBtn.textContent = 'Rechazar';
    }

    if (accion === 'observar') {
        title.textContent = 'Enviar observación';
        subtitle.textContent = 'Se registrará una observación para: ' + titulo;
        submitBtn.textContent = 'Enviar observación';
    }

    modal.hidden = false;
}

function cerrarModalAccion() {
    const modal = document.getElementById('accionTramiteModal');
    if (modal) modal.hidden = true;
}

function accionDesdeDetalle(accion) {
    const id = document.getElementById('detalleId')?.textContent?.trim();
    const titulo = document.getElementById('detalleTitulo')?.textContent?.trim();

    if (!id || id === '-') {
        return;
    }

    cerrarModalDetalle();
    abrirModalAccion(accion, id, titulo || 'Trámite');
}

function eliminarDesdeDetalle() {
    const id = document.getElementById('detalleId')?.textContent?.trim();
    const titulo = document.getElementById('detalleTitulo')?.textContent?.trim();

    if (!id || id === '-') {
        return;
    }

    cerrarModalDetalle();
    confirmarEliminarTramite(id, titulo || 'Trámite');
}

function confirmarEliminarTramiteBtn(btn) {
    if (!btn) return;
    const id = btn.dataset.id;
    const titulo = btn.dataset.titulo || 'Trámite';
    confirmarEliminarTramite(id, titulo);
}

function confirmarEliminarTramite(id, titulo) {
    document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
        menu.classList.remove('is-open');
    });

    const modal = document.getElementById('eliminarTramiteModal');
    const idInput = document.getElementById('eliminarTraId');
    const titleEl = document.getElementById('eliminarTituloTramite');

    if (!modal || !idInput || !titleEl) return;

    idInput.value = id;
    titleEl.textContent = '"' + titulo + '" (ID: ' + id + ')';
    modal.hidden = false;
}

function cerrarModalEliminar() {
    const modal = document.getElementById('eliminarTramiteModal');
    if (modal) modal.hidden = true;
}

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('tramitesSearchInput')?.addEventListener('input', aplicarFiltros);
    document.getElementById('estadoFilter')?.addEventListener('change', aplicarFiltros);
    document.getElementById('limpiarFiltrosBtn')?.addEventListener('click', limpiarFiltros);

    document.querySelectorAll('.tramite-stat-card').forEach(card => {
        card.addEventListener('click', function () {
            const estadoFilter = document.getElementById('estadoFilter');

            if (estadoFilter) {
                estadoFilter.value = this.dataset.estado || 'Todos';
            }

            aplicarFiltros();
        });
    });

    document.addEventListener('click', function () {
        document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
            menu.classList.remove('is-open');
        });
    });

    document.getElementById('detalleTramiteModal')?.addEventListener('click', function (event) {
        if (event.target.id === 'detalleTramiteModal') {
            cerrarModalDetalle();
        }
    });

    document.getElementById('accionTramiteModal')?.addEventListener('click', function (event) {
        if (event.target.id === 'accionTramiteModal') {
            cerrarModalAccion();
        }
    });

    document.getElementById('eliminarTramiteModal')?.addEventListener('click', function (event) {
        if (event.target.id === 'eliminarTramiteModal') {
            cerrarModalEliminar();
        }
    });

    document.getElementById('accionTramiteForm')?.addEventListener('submit', function () {
        const btn = document.getElementById('accionSubmitBtn');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Procesando...';
        }
    });

    document.getElementById('eliminarTramiteForm')?.addEventListener('submit', function (e) {
        const btn = e.target.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Eliminando...';
        }
    });

    aplicarFiltros();
});
</script>

<script src="<?= e($basePath) ?>/assets/js/admin-menu.js"></script>

</body>
</html>