<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect();

function obtenerUrlImagenComisionDetalle($ruta, $basePath) {
    $ruta = trim((string)$ruta);

    if ($ruta === '') {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $ruta)) {
        return $ruta;
    }

    $ruta = str_replace('\\', '/', $ruta);
    $ruta = preg_replace('#^https?://[^/]+#i', '', $ruta);
    $ruta = str_replace('/portal_cpl_1', '', $ruta);
    $ruta = '/' . ltrim($ruta, '/');

    $basePath = '/' . trim((string)$basePath, '/');

    if ($basePath === '/') {
        $basePath = '';
    }

    return rtrim($basePath, '/') . $ruta;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    http_response_code(404);
    exit('Comisión no encontrada.');
}

/* ============================================
   1) Buscar comisión + sus funciones
============================================ */
$sql = "
    SELECT 
        C.com_id,
        C.com_icono,
        C.com_titulo,
        C.com_responsable,
        C.com_descripcion,
        C.com_orden,
        CF.cf_texto,
        CF.cf_orden
    FROM COMISION C
    LEFT JOIN COMISION_FUNCION CF ON CF.com_id = C.com_id
    WHERE C.com_activo = 1
      AND C.com_id = :id
    ORDER BY CF.cf_orden ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'id' => $id
]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    http_response_code(404);
    exit('Comisión no encontrada.');
}

/* ============================================
   2) Armar estructura de la comisión
============================================ */
$comision = [
    'com_id'          => $rows[0]['com_id'],
    'com_icono'       => $rows[0]['com_icono'] ?? '',
    'com_titulo'      => $rows[0]['com_titulo'] ?? '',
    'com_responsable' => $rows[0]['com_responsable'] ?? '',
    'com_descripcion' => $rows[0]['com_descripcion'] ?? '',
    'funciones'       => [],
];

foreach ($rows as $row) {
    if (!empty(trim((string)($row['cf_texto'] ?? '')))) {
        $comision['funciones'][] = trim((string)$row['cf_texto']);
    }
}

/* ============================================
   Variables de página
============================================ */
$pageTitle       = $comision['com_titulo'];
$pageDescription = $comision['com_descripcion'];
$extraCss        = ['assets/css/comisiones.css?v=' . time()];

$key_cat  = 'institucional';
$key_sub  = 'comisiones';
$key_page = 'especialidades';

$icono = trim((string)($comision['com_icono'] ?? ''));
$iconoEsImagen = $icono !== ''
    && preg_match('/\.(png|jpg|jpeg|svg|webp|gif)(\?.*)?$/i', $icono);

$iconoComision = $iconoEsImagen
    ? obtenerUrlImagenComisionDetalle($icono, $basePath)
    : ($icono !== '' ? $icono : 'fa-solid fa-layer-group');
?>

<!DOCTYPE html>
<html lang="es">

<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>

<body>

<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12" id="mainContent">

    <nav class="cm-breadcrumb-subtle">
        <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>
    </nav>

    <section class="cm-detail">

        <a class="cm-back"
           href="<?= htmlspecialchars($basePath . '/portal-public/institucional/comisiones/ambiente.php', ENT_QUOTES, 'UTF-8'); ?>">
            <i class="fa-solid fa-arrow-left"></i>
            Volver a comisiones
        </a>

        <article class="cm-detail-card">

            <!-- CABECERA: ícono + título -->
            <div class="cm-card__header">
                <div class="cm-detail-card__icon">
                    <?php if ($iconoEsImagen): ?>
                        <img src="<?= htmlspecialchars($iconoComision, ENT_QUOTES, 'UTF-8'); ?>"
                             alt="<?= htmlspecialchars($comision['com_titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                             loading="lazy">
                    <?php else: ?>
                        <i class="<?= htmlspecialchars($iconoComision, ENT_QUOTES, 'UTF-8'); ?>"></i>
                    <?php endif; ?>
                </div>

                <h1 class="text-3xl font-bold ">
                    <?= htmlspecialchars($comision['com_titulo'], ENT_QUOTES, 'UTF-8'); ?>
                </h1>

            </div>

            <?php if (!empty($comision['com_responsable'])): ?>
                <div class="cm-leader">
                    <strong>Presidente:</strong>
                    <span><?= htmlspecialchars($comision['com_responsable'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($comision['com_descripcion'])): ?>
                <p class="cm-detail-card__text">
                    <?= htmlspecialchars($comision['com_descripcion'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($comision['funciones'])): ?>
                <div class="cm-functions">
                    <h2 class="cm-functions__title">Funciones principales</h2>

                    <ul class="cm-list">
                        <?php foreach ($comision['funciones'] as $f): ?>
                            <li><?= htmlspecialchars($f, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

        </article>

    </section>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

</body>
</html>
