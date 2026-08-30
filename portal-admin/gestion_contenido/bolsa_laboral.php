<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/api/auth.php';


require_once dirname(__DIR__, 2) . '/includes/public/components/render-components.php';
requireLogin('/login_admin.php');
$pageTitle = 'Bolsa Laboral';
$currentSection = 'bolsa_laboral';
$currentSubsection = '';

// Permisos
$canViewOferta = hasPermission('bolsa_laboral', 'view');
$canCreateOferta = hasPermission('bolsa_laboral', 'create');
$canEditOferta = hasPermission('bolsa_laboral', 'edit');
$canDeleteOferta = hasPermission('bolsa_laboral', 'delete');
$canExportOferta = hasPermission('bolsa_laboral', 'export');

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$conexion = getConnection();
$projectRoot = dirname(__DIR__, 2);

$tiposPermitidos = ['Tiempo Completo', 'Medio Tiempo', 'Prácticas', 'Freelance', 'Temporal'];
$estadosPermitidos = ['Activa', 'Inactiva', 'Cerrada'];

function redireccionarMismaPagina(): void
{
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

function setFlash(string $tipo, string $mensaje): void
{
    $_SESSION['flash_bolsa'] = [
        'tipo' => $tipo,
        'mensaje' => $mensaje,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash_bolsa'])) {
        return null;
    }

    $flash = $_SESSION['flash_bolsa'];
    unset($_SESSION['flash_bolsa']);

    return $flash;
}

function limpiarTexto(?string $texto): string
{
    return trim((string) $texto);
}

function normalizarListaJson(?string $json): array
{
    $lista = json_decode((string) $json, true);

    if (!is_array($lista)) {
        return [];
    }

    $resultado = [];
    $vistos = [];

    foreach ($lista as $item) {
        $valor = trim((string) $item);

        if ($valor === '') {
            continue;
        }

        $clave = mb_strtolower($valor, 'UTF-8');

        if (isset($vistos[$clave])) {
            continue;
        }

        $vistos[$clave] = true;
        $resultado[] = $valor;
    }

    return $resultado;
}

function subirLogo(string $inputName, string $projectRoot): ?string
{
    if (
        !isset($_FILES[$inputName]) ||
        !is_array($_FILES[$inputName]) ||
        $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    $archivo = $_FILES[$inputName];

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir el logo.');
    }

    if ($archivo['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('El logo supera el tamaño máximo de 2MB.');
    }

    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($extension, $extensionesPermitidas, true)) {
        throw new RuntimeException('Formato de logo no permitido. Usa JPG, PNG o WEBP.');
    }

    $directorio = $projectRoot . '/assets/uploads/bolsa_laboral';

    if (!is_dir($directorio)) {
        mkdir($directorio, 0777, true);
    }

    $nombre = 'oferta_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $rutaCompleta = $directorio . '/' . $nombre;

    if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
        throw new RuntimeException('No se pudo guardar el logo en el servidor.');
    }

    return 'assets/uploads/bolsa_laboral/' . $nombre;
}

function eliminarLogoSiExiste(?string $rutaRelativa, string $projectRoot): void
{
    if (!$rutaRelativa) {
        return;
    }

    $rutaRelativa = ltrim($rutaRelativa, '/');
    $rutaCompleta = $projectRoot . '/' . $rutaRelativa;

    if (is_file($rutaCompleta)) {
        @unlink($rutaCompleta);
    }
}

function claseEstado(string $estado): string
{
    $mapa = [
        'Activa' => 'activa',
        'Inactiva' => 'inactiva',
        'Cerrada' => 'cerrada',
    ];

    return $mapa[$estado] ?? 'activa';
}

function obtenerRelacionesPorOferta(mysqli $conexion, array $ids): array
{
    $resultado = [
        'requisitos' => [],
        'habilidades' => [],
    ];

    if (empty($ids)) {
        return $resultado;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $sqlReq = "SELECT oferta_id, requisito
               FROM oferta_requisitos
               WHERE oferta_id IN ($placeholders)
               ORDER BY id ASC";

    $stmtReq = $conexion->prepare($sqlReq);
    $stmtReq->bind_param($types, ...$ids);
    $stmtReq->execute();
    $resReq = $stmtReq->get_result();

    while ($row = $resReq->fetch_assoc()) {
        $ofertaId = (int) $row['oferta_id'];
        $resultado['requisitos'][$ofertaId][] = $row['requisito'];
    }

    $stmtReq->close();

    $sqlHab = "SELECT oferta_id, habilidad
               FROM oferta_habilidades
               WHERE oferta_id IN ($placeholders)
               ORDER BY id ASC";

    $stmtHab = $conexion->prepare($sqlHab);
    $stmtHab->bind_param($types, ...$ids);
    $stmtHab->execute();
    $resHab = $stmtHab->get_result();

    while ($row = $resHab->fetch_assoc()) {
        $ofertaId = (int) $row['oferta_id'];
        $resultado['habilidades'][$ofertaId][] = $row['habilidad'];
    }

    $stmtHab->close();

    return $resultado;
}

/* =========================
   POST: CREAR / EDITAR / ELIMINAR
========================= 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear_oferta' || $accion === 'editar_oferta') {
            $ofertaId = (int) ($_POST['oferta_id'] ?? 0);
            $empresa = limpiarTexto($_POST['empresa'] ?? '');
            $sector = limpiarTexto($_POST['sector'] ?? '');
            $titulo = limpiarTexto($_POST['titulo'] ?? '');
            $categoria = limpiarTexto($_POST['categoria'] ?? '');
            $ubicacion = limpiarTexto($_POST['ubicacion'] ?? '');
            $modalidad = limpiarTexto($_POST['modalidad'] ?? '');
            $jornada = limpiarTexto($_POST['jornada'] ?? '');
            $descripcion = limpiarTexto($_POST['descripcion'] ?? '');
            $urlOficial = limpiarTexto($_POST['url_oficial'] ?? '');
            $estado = limpiarTexto($_POST['estado'] ?? '');
            $logoActual = limpiarTexto($_POST['logo_actual'] ?? '');
            $requisitos = normalizarListaJson($_POST['requisitos_data'] ?? '[]');
            $habilidades = normalizarListaJson($_POST['habilidades_data'] ?? '[]');

            if ($empresa === '') {
                throw new RuntimeException('La empresa es obligatoria.');
            }

            if ($titulo === '') {
                throw new RuntimeException('El título del puesto es obligatorio.');
            }

            if ($descripcion === '') {
                throw new RuntimeException('La descripción es obligatoria.');
            }

            if (!in_array($modalidad, $modalidadesPermitidas, true)) {
                throw new RuntimeException('La modalidad seleccionada no es válida.');
            }

            if (!in_array($jornada, $jornadasPermitidas, true)) {
                throw new RuntimeException('El tipo de contrato seleccionado no es válido.');
            }

            if (!in_array($estado, $estadosPermitidos, true)) {
                throw new RuntimeException('El estado seleccionado no es válido.');
            }

            if ($urlOficial !== '' && !preg_match('/^https?:\/\//i', $urlOficial)) {
                $urlOficial = 'https://' . $urlOficial;
            }

            if ($urlOficial !== '' && !filter_var($urlOficial, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('La URL oficial no es válida.');
            }

            $nuevoLogo = subirLogo('logo', $projectRoot);
            $logoFinal = $nuevoLogo ?: $logoActual;
            $logoAnteriorAEliminar = null;

            $conexion->begin_transaction();

            if ($accion === 'crear_oferta') {
                $sql = "INSERT INTO ofertas_laborales
                        (empresa, sector, titulo, categoria, ubicacion, modalidad, jornada, descripcion, url_oficial, logo, estado)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param(
                    'sssssssssss',
                    $empresa,
                    $sector,
                    $titulo,
                    $categoria,
                    $ubicacion,
                    $modalidad,
                    $jornada,
                    $descripcion,
                    $urlOficial,
                    $logoFinal,
                    $estado
                );

                $stmt->execute();
                $ofertaId = $stmt->insert_id;
                $stmt->close();
            } else {
                if ($ofertaId <= 0) {
                    throw new RuntimeException('La oferta a editar no es válida.');
                }

                if ($nuevoLogo && $logoActual !== '') {
                    $logoAnteriorAEliminar = $logoActual;
                }

                $sql = "UPDATE ofertas_laborales
                        SET empresa = ?, sector = ?, titulo = ?, categoria = ?, ubicacion = ?, modalidad = ?, jornada = ?,
                            descripcion = ?, url_oficial = ?, logo = ?, estado = ?
                        WHERE id = ?";

                $stmt = $conexion->prepare($sql);
                $stmt->bind_param(
                    'sssssssssssi',
                    $empresa,
                    $sector,
                    $titulo,
                    $categoria,
                    $ubicacion,
                    $modalidad,
                    $jornada,
                    $descripcion,
                    $urlOficial,
                    $logoFinal,
                    $estado,
                    $ofertaId
                );

                $stmt->execute();
                $stmt->close();

                $stmtDelReq = $conexion->prepare("DELETE FROM oferta_requisitos WHERE oferta_id = ?");
                $stmtDelReq->bind_param('i', $ofertaId);
                $stmtDelReq->execute();
                $stmtDelReq->close();

                $stmtDelHab = $conexion->prepare("DELETE FROM oferta_habilidades WHERE oferta_id = ?");
                $stmtDelHab->bind_param('i', $ofertaId);
                $stmtDelHab->execute();
                $stmtDelHab->close();
            }

            if (!empty($requisitos)) {
                $stmtReq = $conexion->prepare("INSERT INTO oferta_requisitos (oferta_id, requisito) VALUES (?, ?)");

                foreach ($requisitos as $requisito) {
                    $stmtReq->bind_param('is', $ofertaId, $requisito);
                    $stmtReq->execute();
                }

                $stmtReq->close();
            }

            if (!empty($habilidades)) {
                $stmtHab = $conexion->prepare("INSERT INTO oferta_habilidades (oferta_id, habilidad) VALUES (?, ?)");

                foreach ($habilidades as $habilidad) {
                    $stmtHab->bind_param('is', $ofertaId, $habilidad);
                    $stmtHab->execute();
                }

                $stmtHab->close();
            }

            $conexion->commit();

            if ($logoAnteriorAEliminar) {
                eliminarLogoSiExiste($logoAnteriorAEliminar, $projectRoot);
            }

            setFlash(
                'success',
                $accion === 'crear_oferta'
                ? 'Oferta registrada correctamente.'
                : 'Oferta actualizada correctamente.'
            );

            redireccionarMismaPagina();
        }

        if ($accion === 'eliminar_oferta') {
            $ofertaId = (int) ($_POST['oferta_id'] ?? 0);

            if ($ofertaId <= 0) {
                throw new RuntimeException('La oferta a eliminar no es válida.');
            }

            $conexion->begin_transaction();

            $stmtLogo = $conexion->prepare("SELECT logo FROM ofertas_laborales WHERE id = ?");
            $stmtLogo->bind_param('i', $ofertaId);
            $stmtLogo->execute();
            $resLogo = $stmtLogo->get_result();
            $ofertaLogo = $resLogo->fetch_assoc();
            $stmtLogo->close();

            $stmtReq = $conexion->prepare("DELETE FROM oferta_requisitos WHERE oferta_id = ?");
            $stmtReq->bind_param('i', $ofertaId);
            $stmtReq->execute();
            $stmtReq->close();

            $stmtHab = $conexion->prepare("DELETE FROM oferta_habilidades WHERE oferta_id = ?");
            $stmtHab->bind_param('i', $ofertaId);
            $stmtHab->execute();
            $stmtHab->close();

            $stmtDelete = $conexion->prepare("DELETE FROM ofertas_laborales WHERE id = ?");
            $stmtDelete->bind_param('i', $ofertaId);
            $stmtDelete->execute();
            $stmtDelete->close();

            $conexion->commit();

            if ($ofertaLogo && !empty($ofertaLogo['logo'])) {
                eliminarLogoSiExiste($ofertaLogo['logo'], $projectRoot);
            }

            setFlash('success', 'Oferta eliminada correctamente.');
            redireccionarMismaPagina();
        }
    } catch (Throwable $e) {
        try {
            $conexion->rollback();
        } catch (Throwable $rollbackError) {
        }

        setFlash('error', $e->getMessage());
        redireccionarMismaPagina();
    }
} */

/* =========================
   FILTROS Y PAGINACIÓN - OPORTUNIDAD_LABORAL
========================= */
// Cierra automáticamente oportunidades vencidas.
$conexion->query("UPDATE OPORTUNIDAD_LABORAL
                 SET ol_estado = 0
                 WHERE ol_fecha_finalizacion IS NOT NULL
                   AND ol_fecha_finalizacion < CURDATE()
                   AND ol_estado = 1");

$busqueda = limpiarTexto($_GET['q'] ?? '');
$filtroEstado = limpiarTexto($_GET['estado'] ?? '');
$filtroTipo = limpiarTexto($_GET['tipo'] ?? '');
$paginaActual = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = 6;

if (!in_array($filtroEstado, $estadosPermitidos, true)) {
    $filtroEstado = '';
}

if (!in_array($filtroTipo, $tiposPermitidos, true)) {
    $filtroTipo = '';
}

$where = ['1 = 1'];
$types = '';
$params = [];

if ($busqueda !== '') {
    $like = '%' . $busqueda . '%';
    $where[] = "(o.ol_nombre LIKE ? OR o.ol_descripcion LIKE ? OR o.ol_ubicacion LIKE ? OR o.ol_tipo LIKE ?)";
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}

if ($filtroTipo !== '') {
    $where[] = "o.ol_tipo = ?";
    $types .= 's';
    $params[] = $filtroTipo;
}

if ($filtroEstado === 'Activa') {
    $where[] = "o.ol_estado = 1";
} elseif ($filtroEstado === 'Inactiva') {
    $where[] = "o.ol_estado = 0 AND (o.ol_fecha_finalizacion IS NULL OR o.ol_fecha_finalizacion >= CURDATE())";
} elseif ($filtroEstado === 'Cerrada') {
    $where[] = "o.ol_estado = 0 AND o.ol_fecha_finalizacion IS NOT NULL AND o.ol_fecha_finalizacion < CURDATE()";
}

$whereSql = implode(' AND ', $where);

/* =========================
   EXPORTAR CSV CON FILTROS - OPORTUNIDAD_LABORAL
========================= */
if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
    if (!$canExportOferta) {
        http_response_code(403);
        die('No tienes permiso para exportar.');
    }

    $sqlExport = "SELECT
                    o.ol_id AS id,
                    o.ol_nombre AS titulo,
                    o.ol_descripcion AS descripcion,
                    o.ol_ubicacion AS ubicacion,
                    o.ol_tipo AS tipo,
                    o.ol_imagen AS imagen,
                    o.ol_archivo AS archivo_pdf,
                    o.ol_enlace AS enlace,
                    o.ol_destacado AS destacado,
                    o.ol_fecha_publicacion AS fecha_publicacion,
                    o.ol_fecha_finalizacion AS fecha_finalizacion,
                    CASE
                        WHEN o.ol_estado = 1 THEN 'Activa'
                        WHEN o.ol_estado = 0
                             AND o.ol_fecha_finalizacion IS NOT NULL
                             AND o.ol_fecha_finalizacion < CURDATE()
                        THEN 'Cerrada'
                        ELSE 'Inactiva'
                    END AS estado
                  FROM OPORTUNIDAD_LABORAL o
                  WHERE $whereSql
                  ORDER BY o.ol_fecha_publicacion DESC, o.ol_id DESC";

    $stmtExport = $conexion->prepare($sqlExport);

    if ($types !== '') {
        $stmtExport->bind_param($types, ...$params);
    }

    $stmtExport->execute();
    $resExport = $stmtExport->get_result();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="oportunidad_laboral_' . date('Ymd_His') . '.csv"');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($out, [
        'ID',
        'Nombre',
        'Descripción',
        'Ubicación',
        'Tipo',
        'Imagen',
        'Archivo PDF',
        'Enlace',
        'Destacado',
        'Estado',
        'Fecha publicación',
        'Fecha finalización'
    ]);

    while ($fila = $resExport->fetch_assoc()) {
        fputcsv($out, [
            $fila['id'],
            $fila['titulo'],
            $fila['descripcion'],
            $fila['ubicacion'],
            $fila['tipo'],
            $fila['imagen'],
            $fila['archivo_pdf'],
            $fila['enlace'],
            (int) $fila['destacado'] === 1 ? 'Sí' : 'No',
            $fila['estado'],
            $fila['fecha_publicacion'],
            $fila['fecha_finalizacion'],
        ]);
    }

    fclose($out);
    $stmtExport->close();
    exit;
}

/* =========================
   ESTADÍSTICAS - OPORTUNIDAD_LABORAL
========================= */
$sqlStats = "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN ol_estado = 1 THEN 1 ELSE 0 END) AS activas,
                SUM(CASE WHEN ol_estado = 0 AND (ol_fecha_finalizacion IS NULL OR ol_fecha_finalizacion >= CURDATE()) THEN 1 ELSE 0 END) AS inactivas,
                SUM(CASE WHEN ol_estado = 0 AND ol_fecha_finalizacion IS NOT NULL AND ol_fecha_finalizacion < CURDATE() THEN 1 ELSE 0 END) AS cerradas
             FROM OPORTUNIDAD_LABORAL";

$resStats = $conexion->query($sqlStats);
$statsRaw = $resStats ? $resStats->fetch_assoc() : [];

$estadisticas = [
    'total' => (int) ($statsRaw['total'] ?? 0),
    'activas' => (int) ($statsRaw['activas'] ?? 0),
    'inactivas' => (int) ($statsRaw['inactivas'] ?? 0),
    'cerradas' => (int) ($statsRaw['cerradas'] ?? 0),
];

$sqlCount = "SELECT COUNT(*) AS total FROM OPORTUNIDAD_LABORAL o WHERE $whereSql";
$stmtCount = $conexion->prepare($sqlCount);

if ($types !== '') {
    $stmtCount->bind_param($types, ...$params);
}

$stmtCount->execute();
$resCount = $stmtCount->get_result();
$totalFiltrado = (int) ($resCount->fetch_assoc()['total'] ?? 0);
$stmtCount->close();

$totalPaginas = max(1, (int) ceil($totalFiltrado / $porPagina));
$paginaActual = min($paginaActual, $totalPaginas);
$offset = ($paginaActual - 1) * $porPagina;

$sqlListado = "SELECT
                    o.ol_id AS id,
                    o.ol_nombre AS titulo,
                    o.ol_descripcion AS descripcion,
                    o.ol_ubicacion AS ubicacion,
                    o.ol_tipo AS tipo,
                    o.ol_tipo AS modalidad,
                    o.ol_imagen AS logo,
                    o.ol_imagen AS imagen,
                    o.ol_archivo AS archivo_pdf,
                    o.ol_enlace AS url_oficial,
                    o.ol_destacado AS destacado,
                    o.ol_fecha_publicacion AS fecha_publicacion,
                    o.ol_fecha_finalizacion AS fecha_finalizacion,
                    o.ol_estado AS estado_num,
                    CASE
                        WHEN o.ol_estado = 1 THEN 'Activa'
                        WHEN o.ol_estado = 0
                             AND o.ol_fecha_finalizacion IS NOT NULL
                             AND o.ol_fecha_finalizacion < CURDATE()
                        THEN 'Cerrada'
                        ELSE 'Inactiva'
                    END AS estado
               FROM OPORTUNIDAD_LABORAL o
               WHERE $whereSql
               ORDER BY o.ol_fecha_publicacion DESC, o.ol_id DESC
               LIMIT ? OFFSET ?";

$stmtListado = $conexion->prepare($sqlListado);
$typesListado = $types . 'ii';
$paramsListado = $params;
$paramsListado[] = $porPagina;
$paramsListado[] = $offset;

$stmtListado->bind_param($typesListado, ...$paramsListado);
$stmtListado->execute();
$resListado = $stmtListado->get_result();

$ofertas = [];

while ($row = $resListado->fetch_assoc()) {
    $row['id'] = (int) $row['id'];
    $row['destacado'] = (int) $row['destacado'];
    $row['estado_num'] = (int) $row['estado_num'];
    $row['empresa'] = $row['tipo'];       // Alias para no romper JS antiguo
    $row['sector'] = '';
    $row['categoria'] = '';
    $row['jornada'] = $row['tipo'];       // Alias para no romper JS antiguo
    $row['requisitos'] = [];
    $row['habilidades'] = [];
    $ofertas[] = $row;
}

$stmtListado->close();

$flash = getFlash();

$queryExportar = $_GET;
$queryExportar['exportar'] = 'csv';
unset($queryExportar['pagina']);
$urlExportar = '?' . http_build_query($queryExportar);

$adminHead = dirname(__DIR__) . '/partials/admin_head.php';
$adminSidebar = dirname(__DIR__) . '/partials/admin_sidebar.php';
$adminTopbar = dirname(__DIR__) . '/partials/admin_topbar.php';

$bolsaCssHref = e($basePath) . '/assets/css/bolsa_laboral.css?v=' . time();

if (file_exists($adminHead)) {
    ob_start();
    require_once $adminHead;
    $adminHeadHtml = ob_get_clean();

    $bolsaCssTag = '    <link rel="stylesheet" href="' . $bolsaCssHref . '">' . PHP_EOL;

    if (stripos($adminHeadHtml, 'bolsa_laboral.css') === false) {
        if (stripos($adminHeadHtml, '</head>') !== false) {
            $adminHeadHtml = str_ireplace('</head>', $bolsaCssTag . '</head>', $adminHeadHtml);
        } else {
            $adminHeadHtml .= PHP_EOL . $bolsaCssTag;
        }
    }

    echo $adminHeadHtml;
} else {
    ?>
    <!DOCTYPE html>
    <html lang="es">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo e($pageTitle); ?></title>
        <link rel="stylesheet" href="<?php echo e($basePath); ?>/assets/css/admin.css?v=<?php echo time(); ?>">

        <link rel="stylesheet" href="<?php echo $bolsaCssHref; ?>">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    </head>

    <body>
        <?php
}
?>

    <?php
    if (file_exists($adminTopbar)) {
        require_once $adminTopbar;
    }
    ?>

    <div class="admin-layout" id="adminLayout">
        <?php
        if (file_exists($adminSidebar)) {
            require_once $adminSidebar;
        }
        ?>

        <section class="admin-content">
            <main class="admin-page bolsa-page">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Bolsa Laboral</span>
                </nav>

                <header class="page__header">
                    <div>
                        <h1>Gestión de bolsa laboral</h1>
                        <p class="p">Administra ofertas, requisitos, habilidades, estados y enlaces oficiales de
                            postulación.</p>
                    </div>
                </header>
                <section class="bolsa-stats">
                    <article class="bolsa-stat-card bolsa-stat-card--total">
                        <i class="fa-solid fa-briefcase bolsa-stat-card__icon"></i>

                        <div>
                            <strong class="bolsa-stat-card__value">
                                <?php echo $estadisticas['total']; ?>
                            </strong>
                            <span class="bolsa-stat-card__label">Total ofertas</span>
                        </div>
                    </article>

                    <article class="bolsa-stat-card bolsa-stat-card--activas">
                        <i class="fa-solid fa-circle-check bolsa-stat-card__icon"></i>

                        <div>
                            <strong class="bolsa-stat-card__value">
                                <?php echo $estadisticas['activas']; ?>
                            </strong>
                            <span class="bolsa-stat-card__label">Activas</span>
                        </div>
                    </article>

                    <article class="bolsa-stat-card bolsa-stat-card--inactivas">
                        <i class="fa-solid fa-circle-pause bolsa-stat-card__icon"></i>

                        <div>
                            <strong class="bolsa-stat-card__value">
                                <?php echo $estadisticas['inactivas']; ?>
                            </strong>
                            <span class="bolsa-stat-card__label">Inactivas</span>
                        </div>
                    </article>

                    <article class="bolsa-stat-card bolsa-stat-card--cerradas">
                        <i class="fa-solid fa-circle-xmark bolsa-stat-card__icon"></i>

                        <div>
                            <strong class="bolsa-stat-card__value">
                                <?php echo $estadisticas['cerradas']; ?>
                            </strong>
                            <span class="bolsa-stat-card__label">Cerradas</span>
                        </div>
                    </article>
                </section>

                <form method="GET" class="bolsa-filters" id="formFiltros">
                    <div class="bolsa-search">
                        <input
                            type="text"
                            name="q"
                            id="inputBusqueda"
                            value="<?php echo htmlspecialchars($busqueda ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Buscar por nombre, descripción, tipo o ubicación..."
                            class="bolsa-input"
                            autocomplete="off"
                        />

                        <i class="fa-solid fa-magnifying-glass bolsa-search__icon"></i>

                        <button type="button" id="btnLimpiarBusqueda" class="bolsa-search__clear" aria-label="Limpiar búsqueda">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="bolsa-select-wrap">
                        <select name="estado" id="selectEstado" class="bolsa-select">
                            <option value="">Todos los estados</option>
                            <option value="Activa" <?php echo ($filtroEstado ?? '') === 'Activa' ? 'selected' : ''; ?>>Activa</option>
                            <option value="Inactiva" <?php echo ($filtroEstado ?? '') === 'Inactiva' ? 'selected' : ''; ?>>Inactiva</option>
                            <option value="Cerrada" <?php echo ($filtroEstado ?? '') === 'Cerrada' ? 'selected' : ''; ?>>Cerrada</option>
                        </select>
                    </div>

                    <div class="bolsa-select-wrap">
                        <select name="tipo" id="selectTipo" class="bolsa-select">
                            <option value="">Todos los tipos</option>
                            <option value="Tiempo Completo" <?php echo ($filtroTipo ?? '') === 'Tiempo Completo' ? 'selected' : ''; ?>>Tiempo Completo</option>
                            <option value="Medio Tiempo" <?php echo ($filtroTipo ?? '') === 'Medio Tiempo' ? 'selected' : ''; ?>>Medio Tiempo</option>
                            <option value="Prácticas" <?php echo ($filtroTipo ?? '') === 'Prácticas' ? 'selected' : ''; ?>>Prácticas</option>
                            <option value="Freelance" <?php echo ($filtroTipo ?? '') === 'Freelance' ? 'selected' : ''; ?>>Freelance</option>
                            <option value="Temporal" <?php echo ($filtroTipo ?? '') === 'Temporal' ? 'selected' : ''; ?>>Temporal</option>
                        </select>
                    </div>

                    <div class="bolsa-filter-actions">
                       

                        <?php if ($canExportOferta): ?>
                            <?php renderBotonPrincipal([
                                'tag' => 'a',
                                'href' => e($urlExportar),
                                'icon' => $basePath . '/assets/img/arrow.forward.folder.svg',
                                'slot' => 'Exportar',
                                'bgColor' => '#858585',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#858585',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#858585',
                                'extraClass' => 'bolsa-btn-secondary--filter rounded-[8px]',
                            ]); ?>
                        <?php endif; ?>

                        <?php if ($canCreateOferta): ?>
                            <?php renderBotonPrincipal([
                                'id' => 'abrirNuevaOferta',
                                'tag' => 'button',
                                'type' => 'button',
                                'icon' => $basePath . '/assets/img/plus_app.svg',
                                'slot' => 'Nueva oferta',
                                'bgColor' => '#C90000',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#C90000',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'iconColor' => '#FFFFFF',
                                'iconHoverColor' => '#C90000',
                                'extraClass' => 'bolsa-btn-primary--filter rounded-[8px]',
                            ]); ?>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if ($busqueda !== '' || $filtroEstado !== '' || $filtroTipo !== ''): ?>
                    <p class="bolsa-resultados-info">
                        <i class="fa-solid fa-circle-info"></i>
                        Se encontraron <strong><?php echo $totalFiltrado; ?></strong> resultado(s)

                        <?php if ($busqueda !== ''): ?>
                            para "<em><?php echo e($busqueda); ?></em>"
                        <?php endif; ?>
                    </p>
                <?php endif; ?>

                <section class="bolsa-list">
                    <?php if (!empty($ofertas)): ?>
                        <?php foreach ($ofertas as $oferta): ?>
                            <?php
                            $id = (int) ($oferta['id'] ?? 0);
                            $titulo = $oferta['titulo'] ?? '';
                            $descripcion = $oferta['descripcion'] ?? '';
                            $ubicacion = $oferta['ubicacion'] ?? '';
                            $tipo = $oferta['tipo'] ?? $oferta['modalidad'] ?? '';
                            $imagen = $oferta['imagen'] ?? $oferta['logo'] ?? '';
                            $archivoPdf = $oferta['archivo_pdf'] ?? '';
                            $enlace = $oferta['url_oficial'] ?? '';
                            $destacado = (int) ($oferta['destacado'] ?? 0);
                            $fechaPublicacion = $oferta['fecha_publicacion'] ?? '';
                            $fechaFinalizacion = $oferta['fecha_finalizacion'] ?? '';
                            $estadoTexto = $oferta['estado'] ?? 'Inactiva';
                            $estadoNum = (int) ($oferta['estado_num'] ?? 0);

                            $logoUrl = !empty($imagen)
                                ? $basePath . '/' . ltrim($imagen, '/')
                                : '';

                            $archivoPdfUrl = !empty($archivoPdf)
                                ? $basePath . '/' . ltrim($archivoPdf, '/')
                                : '';

                            $payload = [
                                'id' => $id,
                                'ol_id' => $id,
                                'titulo' => $titulo,
                                'ol_nombre' => $titulo,
                                'descripcion' => $descripcion,
                                'ol_descripcion' => $descripcion,
                                'ubicacion' => $ubicacion,
                                'ol_ubicacion' => $ubicacion,
                                'tipo' => $tipo,
                                'modalidad' => $tipo,
                                'ol_tipo' => $tipo,
                                'empresa' => $tipo,
                                'sector' => '',
                                'categoria' => '',
                                'jornada' => $tipo,
                                'url_oficial' => $enlace,
                                'ol_enlace' => $enlace,
                                'estado' => $estadoTexto,
                                'estado_num' => $estadoNum,
                                'ol_estado' => $estadoNum,
                                'logo' => $imagen,
                                'imagen' => $imagen,
                                'ol_imagen' => $imagen,
                                'logo_url' => $logoUrl,
                                'archivo_pdf' => $archivoPdf,
                                'ol_archivo' => $archivoPdf,
                                'archivo_pdf_url' => $archivoPdfUrl,
                                'destacado' => $destacado,
                                'ol_destacado' => $destacado,
                                'fecha_publicacion' => $fechaPublicacion,
                                'ol_fecha_publicacion' => $fechaPublicacion,
                                'fecha_finalizacion' => $fechaFinalizacion,
                                'ol_fecha_finalizacion' => $fechaFinalizacion,
                                'requisitos' => [],
                                'habilidades' => [],
                            ];

                            $jsonOferta = e(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                            ?>

                            <article class="oferta-card oferta-card--<?php echo e(claseEstado($estadoTexto)); ?>">
                                <div class="oferta-card__logo">
                                    <div class="oferta-card__logo-box">
                                        <?php if ($logoUrl): ?>
                                            <img src="<?php echo e($logoUrl); ?>" alt="Imagen de <?php echo e($titulo); ?>">
                                        <?php else: ?>
                                            <i class="fa-regular fa-image"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="oferta-card__body">
                                    <div class="oferta-card__top">
                                        <div class="oferta-card__main">
                                            <div class="oferta-card__title-row">
                                                <h2><?php echo e($titulo); ?></h2>

                                                <span class="oferta-estado oferta-estado--<?php echo e(claseEstado($estadoTexto)); ?>">
                                                    <i class="fa-regular fa-circle"></i>
                                                    <?php echo e($estadoTexto); ?>
                                                </span>
                                            </div>

                                            <div class="oferta-meta">
                                                <?php if ($ubicacion !== ''): ?>
                                                    <span>
                                                        <i class="fa-solid fa-location-dot"></i>
                                                        <?php echo e($ubicacion); ?>
                                                    </span>
                                                <?php endif; ?>

                                                <?php if ($tipo !== ''): ?>
                                                    <span>
                                                        <i class="fa-regular fa-handshake"></i>
                                                        <?php echo e($tipo); ?>
                                                    </span>
                                                <?php endif; ?>

                                                <?php if ($fechaPublicacion !== ''): ?>
                                                    <span>
                                                        <i class="fa-regular fa-calendar-plus"></i>
                                                        Publicado: <?php echo e(date('d/m/Y', strtotime($fechaPublicacion))); ?>
                                                    </span>
                                                <?php endif; ?>

                                                <?php if ($fechaFinalizacion !== ''): ?>
                                                    <span>
                                                        <i class="fa-regular fa-calendar-xmark"></i>
                                                        Finaliza: <?php echo e(date('d/m/Y', strtotime($fechaFinalizacion))); ?>
                                                    </span>
                                                <?php endif; ?>

                                                <?php if ($destacado === 1): ?>
                                                    <span class="oferta-categoria">
                                                        <i class="fa-solid fa-star"></i>
                                                        Destacado
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <p class="oferta-descripcion">
                                                <?php echo e($descripcion); ?>
                                            </p>

                                            <?php if (!empty($enlace) && $enlace !== '#'): ?>
                                                <div class="oferta-url">
                                                    <i class="fa-solid fa-link"></i>
                                                    <a href="<?php echo e($enlace); ?>" target="_blank" rel="noopener noreferrer">
                                                        <?php echo e($enlace); ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($archivoPdfUrl)): ?>
                                                <div class="oferta-url">
                                                    <i class="fa-regular fa-file-pdf"></i>
                                                    <a href="<?php echo e($archivoPdfUrl); ?>" target="_blank" rel="noopener noreferrer">
                                                        Ver archivo PDF
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="oferta-actions">
                                            <?php if ($canViewOferta): ?>
                                                <button type="button" class="oferta-action-btn js-ver-oferta"
                                                    data-oferta="<?php echo $jsonOferta; ?>" title="Ver detalle">
                                                    <i class="fa-regular fa-eye"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($canEditOferta): ?>
                                                <button type="button" class="oferta-action-btn js-editar-oferta"
                                                    data-oferta="<?php echo $jsonOferta; ?>" title="Editar">
                                                    <i class="fa-regular fa-pen-to-square"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($canDeleteOferta): ?>
                                                <button type="button"
                                                    class="oferta-action-btn oferta-action-btn--danger js-eliminar-oferta"
                                                    data-id="<?php echo $id; ?>"
                                                    data-titulo="<?php echo e($titulo); ?>" title="Eliminar">
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="bolsa-empty-state">
                            <i class="fa-regular fa-folder-open"></i>
                            <h3>No se encontraron oportunidades laborales</h3>
                            <p>No hay resultados con los filtros seleccionados.</p>
                        </div>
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

            </main>
        </section>
    </div>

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

                <a href="#" target="_blank" class="oferta-detalle-link" id="btnIrOferta" style="display:none;">
                    <i class="fa-solid fa-link"></i>
                    <span>Enlace</span>
                </a>

               <!-- <div class="oferta-detalle-section">
                    <h4>Requisitos</h4>
                    <ul id="modalRequisitos"></ul>
                </div>

                <div class="oferta-detalle-section">
                    <h4>Habilidades</h4>
                    <div class="modal-habilidades oferta-detalle-tags" id="modalHabilidades"></div>
                </div> -->
            </div>

            <div class="oferta-detalle-footer">
                <?php renderBotonTerciario([
                    'id' => 'btnCerrarDetalleOferta',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Cerrar',
                    'attributes' => [
                        'data-close-modal' => 'detalleOfertaModal',
                    ],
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

    <div class="modal-overlay" id="modalNuevaOferta">
        <div class="modal-card modal-card--form">
            <div class="modal-form__header">
                <div>
                    <h3 id="tituloModalFormulario">Nueva Oferta Laboral</h3>
                    <p class="modal-form__subtitle">Completa la información para publicar una nueva oferta.</p>
                </div>

                <button type="button" class="modal-close" data-close-modal="modalNuevaOferta" aria-label="Cerrar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formOferta" class="bolsa-form" method="POST"
                action="<?php echo e($basePath); ?>/api/bolsa_laboral_api.php?action=guardar"
                enctype="multipart/form-data" novalidate>

                <input type="hidden" name="accion" id="accionOferta" value="crear_oferta">
                <input type="hidden" name="ol_id" id="ofertaId" value="">
                <input type="hidden" name="ol_imagen_actual" id="logoActual" value="">
                <input type="hidden" name="ol_archivo_actual" id="archivoPdfActual" value="">
                <input type="hidden" name="redirect_to" value="<?php echo e($_SERVER['REQUEST_URI']); ?>">

                <!-- FILA 1: IMAGEN + NOMBRE + TIPO + ENLACE -->
                <div class="bolsa-form__section bolsa-form__section--logo">
                    <div class="bolsa-form__grid bolsa-form__grid--cabecera">

                        <!-- Imagen -->
                        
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

                        <!-- Nombre / título -->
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

                        <!-- Enlace -->
                        <div class="form-group form-group--url">
                            <label for="ol_enlace">
                                Enlace oficial
                            </label>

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

                <!-- FILA 2: UBICACIÓN + ESTADO + DESTACADO + FECHA -->
                <div class="bolsa-form__grid bolsa-form__grid--dos">

                    <!-- Tipo -->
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
                        <label for="ol_fecha_finalizacion">
                            Fecha de finalización
                        </label>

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

                    <!-- Destacado -->
                    <div class="form-group bolsa-switch-field">
                        <input type="hidden" name="ol_destacado" value="0">

                        <div class="bolsa-switch-row">
                            <div class="bolsa-switch-info">
                                <p class="bolsa-switch-title">

                                    Destacado
                                    <i class="fa-solid fa-star"></i>
                                </p>
                                <p class="bolsa-switch-text">
                                    Destacar oferta laboral
                                </p>
                            </div>

                            <label class="bolsa-switch">
                                <input type="checkbox" name="ol_destacado" id="ol_destacado" value="1">
                                <span class="bolsa-switch__track">
                                    <span class="bolsa-switch__dot"></span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Estado -->
                    <div class="form-group bolsa-switch-field">
                        <input type="hidden" name="ol_estado" value="0">

                        <div class="bolsa-switch-row">
                            <div class="bolsa-switch-info">
                                <p class="bolsa-switch-title">

                                    Estado
                                </p>
                                <p class="bolsa-switch-text">
                                    Oferta laboral activa
                                </p>
                            </div>

                            <label class="bolsa-switch">
                                <input type="checkbox" name="ol_estado" id="ol_estado" value="1" checked>
                                <span class="bolsa-switch__track">
                                    <span class="bolsa-switch__dot"></span>
                                </span>
                            </label>
                        </div>
                    </div>


                </div>

                <!-- FILA 3: DESCRIPCIÓN + PDF -->
                <div class="bolsa-form__grid bolsa-form__grid--dos bolsa-form__grid--descripcion-pdf">

                    <!-- Descripción -->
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
                            'attributes' => [
                                'rows' => '7',
                            ],
                        ]); ?>

                        <div class="field-error" data-error-for="ol_descripcion"></div>
                    </div>

                    <!-- Archivo PDF -->
                    <div class="form-group">
                        <label for="ol_archivo">
                            Archivo PDF de la oferta
                        </label>

                        <div class="bolsa-upload-pdf" onclick="document.getElementById('ol_archivo').click()">
                            <input type="file" id="ol_archivo" name="ol_archivo" accept=".pdf" hidden
                                onchange="previewBolsaPdf(this)">

                            <div class="bolsa-upload-pdf__icon">
                                <i class="fa-regular fa-file-pdf"></i>
                            </div>

                            <p class="bolsa-upload-pdf__title" id="bolsa-pdf-title">
                                Selecciona o arrastra tu archivo
                            </p>

                            <p class="bolsa-upload-pdf__text" id="bolsa-pdf-text">
                                PDF · máx. 10 MB
                            </p>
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

            <form method="POST" action="<?php echo e($basePath); ?>/api/bolsa_laboral_api.php?action=eliminar" class="delete-actions">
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

    <?php if ($flash): ?>
        <div
            id="flashToast"
            data-type="<?php echo e($flash['tipo']); ?>"
            data-message="<?php echo e($flash['mensaje']); ?>">
        </div>
    <?php endif; ?>

    <script>
        window.basePath = <?php echo json_encode($basePath, JSON_UNESCAPED_SLASHES); ?>;
    </script>

    <script src="<?php echo e($basePath); ?>/assets/js/admin-menu.js?v=<?php echo time(); ?>"></script>
    <script src="<?php echo e($basePath); ?>/assets/js/bolsa_laboral.js?v=<?php echo time(); ?>"></script>

    <?php
    if (!file_exists($adminHead)) {
        ?>
    </body>

    </html>
    <?php
    }
    ?>
