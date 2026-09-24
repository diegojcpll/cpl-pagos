<?php

// /portal-public/institucional/comisiones/ambiente.php

require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect(); 

/**
 * Corrige la ruta de imagen guardada en BD.
 *
 * Acepta rutas como:
 * - /portal_cpl_1/uploads/comisiones/imagen.png
 * - /uploads/comisiones/imagen.png
 * - uploads/comisiones/imagen.png
 * - http://dominio.com/uploads/comisiones/imagen.png
 */
function obtenerUrlImagenComision($ruta, $basePath) {
    $ruta = trim((string)$ruta);

    if ($ruta === '') {
        return '';
    }

    // Si ya es URL completa externa, devolver tal cual
    if (preg_match('/^https?:\/\//i', $ruta)) {
        return $ruta;
    }

    // Normalizar barras
    $ruta = str_replace('\\', '/', $ruta);

    // Quitar dominio si accidentalmente viniera con dominio
    $ruta = preg_replace('#^https?://[^/]+#i', '', $ruta);

    // Quitar /portal_cpl_1 si viene guardado en la BD
    // porque luego lo agregamos desde $basePath
    $ruta = str_replace('/portal_cpl_1', '', $ruta);

    // Asegurar slash inicial
    $ruta = '/' . ltrim($ruta, '/');

    // Normalizar basePath
    $basePath = '/' . trim((string)$basePath, '/');

    if ($basePath === '/') {
        $basePath = '';
    }

    // Resultado final
    return rtrim($basePath, '/') . $ruta;
}

$pageTitle = 'Comisiones';
$pageDescription = 'Comisiones institucionales del Colegio de Periodistas del Perú - Consejo Lambayeque';
$extraCss = ['assets/css/comisiones.css?v=' . time()];

$key_cat  = 'institucional';
$key_sub  = 'comisiones';
$key_page = 'especialidades';

/* =====================================================
   CONSULTA DE COMISIONES
===================================================== */
$sql = "
    SELECT 
        C.com_id,
        C.com_icono,
        C.com_titulo,
        C.com_responsable,
        C.com_descripcion,
        C.com_orden,
        C.com_activo,
        CF.cf_texto,
        CF.cf_orden
    FROM COMISION C
    LEFT JOIN COMISION_FUNCION CF ON CF.com_id = C.com_id
    WHERE C.com_activo = 1
    ORDER BY C.com_orden ASC, CF.cf_orden ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =====================================================
   AGRUPAR POR COMISIÓN
===================================================== */
$comisiones = [];

foreach ($rows as $row) {
    $id = $row['com_id'];

    if (!isset($comisiones[$id])) {
        $comisiones[$id] = [
            'com_id'          => $row['com_id'],
            'com_icono'       => $row['com_icono'] ?? '',
            'com_titulo'      => $row['com_titulo'] ?? '',
            'com_responsable' => $row['com_responsable'] ?? '',
            'com_descripcion' => $row['com_descripcion'] ?? '',
            'com_orden'       => $row['com_orden'] ?? 0,
            'funciones'       => [],
        ];
    }

    if (!empty($row['cf_texto'])) {
        $comisiones[$id]['funciones'][] = $row['cf_texto'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>

<body>

<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

    <nav class="cm-breadcrumb-subtle">
        <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>
    </nav>

    <section class="cm-section">
        <div class="cm-grid py-[24px]">

            <?php if (!empty($comisiones)): ?>

                <?php foreach ($comisiones as $c): ?>
                    <?php
                    $linkCardClass        = 'cm-card';
                    $linkCardModifier     = 'cm-card--commission';
                    $linkCardTitle        = $c['com_titulo'] ?? '';
                    $linkCardResponsable  = $c['com_responsable'] ?? '';
                    $linkCardText         = $c['com_descripcion'] ?? '';
                    $linkCardHref         = $basePath . '/portal-public/institucional/comisiones/detalle.php';
                    $linkCardPostData     = ['id' => (int) $c['com_id']];
                    $linkCardButtonText   = 'Ver más';
                    $linkCardButtonClass  = 'cm-btn cm-btn--primary';
                    $linkCardHeaderLayout = true;

                    $linkCardIconClass = 'cm-card__icon w-20 h-20 flex-shrink-0 bg-[#B80201] text-white flex items-center justify-center rounded-[16px] shadow-sm p-3 [&>img]:w-full [&>img]:h-full [&>img]:object-contain [&>i]:text-4xl';

                    /*
                     * El componente card-enlace-publico.php recibirá $linkCardIcon.
                     * Puede ser:
                     * - Ruta de imagen
                     * - Clase FontAwesome
                     */
                    $icono = trim((string)($c['com_icono'] ?? ''));

                    $iconoEsImagen = $icono !== ''
                        && preg_match('/\.(png|jpg|jpeg|svg|webp|gif)(\?.*)?$/i', $icono);

                    if ($iconoEsImagen) {
                        $linkCardIcon = obtenerUrlImagenComision($icono, $basePath);
                    } else {
                        $linkCardIcon = $icono !== '' ? $icono : 'fa-solid fa-layer-group';
                    }

                    include dirname(__DIR__, 3) . '/includes/public/components/card-enlace-publico.php';
                    ?>
                <?php endforeach; ?>

            <?php else: ?>
                <p style="padding:20px;">No hay comisiones disponibles</p>
            <?php endif; ?>

        </div>
    </section>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

</body>
</html>
