<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once __DIR__ . '/../../../core/db.php';
$pdo = DB::connect();

// 1. Configuración de Paginación y Filtros
$limite = 12;

$paginaActual = isset($_GET['p'])
    ? max(1, (int) $_GET['p'])
    : 1;

$anioSeleccionado = isset($_GET['anio'])
    ? $_GET['anio']
    : 'todos';

$filtroSeleccionado = isset($_GET['tipo'])
    ? $_GET['tipo']
    : 'todo';

$offset = ($paginaActual - 1) * $limite;

// 2. Función paginación
function buildPageUrl($page, $anio, $filtro)
{
    return "?p=" . $page .
        "&anio=" . urlencode($anio) .
        "&tipo=" . urlencode($filtro);
}

// 3. SQL dinámico
$whereSql = "WHERE ce.ce_estado = 1 AND tce.tce_id NOT IN (5, 11, 12, 13)";

$params = [];

if ($anioSeleccionado !== 'todos') {

    $whereSql .= " AND YEAR(ce.ce_fecha_inicio) = :anio";

    $params[':anio'] = $anioSeleccionado;
}

if ($filtroSeleccionado !== 'todo') {

    $whereSql .= " AND LOWER(tce.tce_nombre) LIKE :tipo";

    $params[':tipo'] =
        '%' . strtolower($filtroSeleccionado) . '%';
}

// 4. Total registros
$sqlCount = "
SELECT COUNT(*)
FROM CURSO_EVENTO ce
JOIN TIPO_CURSO_EVENTO tce
ON ce.tce_id = tce.tce_id
$whereSql
";

$stmtCount = $pdo->prepare($sqlCount);

$stmtCount->execute($params);

$totalRegistros = $stmtCount->fetchColumn();

$totalPaginas = ceil($totalRegistros / $limite);

// 5. Obtener registros
$sqlData = "
SELECT
    ce.ce_id,
    ce.ce_nombre,
    ce.ce_descripcion,
    ce.ce_fecha_inicio,
    ce.ce_archivo,      
    ce.ce_enlace,       
    tce.tce_nombre
FROM CURSO_EVENTO ce
JOIN TIPO_CURSO_EVENTO tce
ON ce.tce_id = tce.tce_id
$whereSql
ORDER BY ce.ce_fecha_inicio DESC
LIMIT $limite OFFSET $offset
";

$stmtData = $pdo->prepare($sqlData);

foreach ($params as $key => &$val) {

    $stmtData->bindParam($key, $val);
}

$stmtData->execute();

$eventos = $stmtData->fetchAll();

// Años
$sqlAnios = "
SELECT DISTINCT YEAR(ce_fecha_inicio) as anio
FROM CURSO_EVENTO
WHERE ce_estado = 1
ORDER BY anio DESC
";

$stmtAnios = $pdo->query($sqlAnios);

$anios =
$stmtAnios->fetchAll(PDO::FETCH_COLUMN);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<?php
include dirname(__DIR__, 3)
. '/includes/public/head.php';
?>

<link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/prensa-multimedia-shared.css">

 <style>
        :root{--color-primary:#B80201;--color-primary-dark:#B92A2D;--color-primary-deep:#B80201;--color-bg-light:#f9f9f9;--color-bg-gray:#e5e7eb;--color-border:#e0e0e0;--color-text-main:#333;--color-text-muted:#555;--color-white:#ffffff;--shadow-sm:0 3px 8px rgba(0, 0, 0, 0.08);--transition-fast:0.2s ease}
        #pageHeader{padding-top:0;padding-bottom:0}
        .content-area{width:100%;max-width:none;margin:0}
        .action-controls{display:flex;align-items:center;gap:var(--spacing-md);flex-wrap:wrap}
        .action-controls .page-header__filter-group{display:flex;align-items:center;gap:var(--spacing-sm);font-size:var(--font-size-sm);color:var(--color-gray-600)}
        .action-controls .page-header__filter-group label{white-space:nowrap;font-weight:500}
        .action-controls .select-principal__field{border:2px solid #D1D5DB;border-radius:8px;background:var(--color-white);font-size:14px;cursor:pointer;height:40px}
        .action-controls #toggleView{display:flex!important;align-items:center!important;justify-content:center!important;width:40px!important;min-width:40px!important;height:40px!important;min-height:40px!important;padding:0!important;border:1px solid var(--color-gray-300)!important;border-radius:8px!important;background-color:var(--color-white)!important;color:var(--color-gray-600)!important;font-size:var(--font-size-md)!important;cursor:pointer!important;transition:all var(--transition-fast)!important}
        .action-controls #toggleView:hover{border-color:var(--color-primary)!important;color:var(--color-primary)!important;background-color:var(--color-gray-50)!important}
        .tabs{display:flex;justify-content:center;gap:10px;padding-top:15px}
        .tabs button{padding:8px 20px;border:1px solid var(--color-bg-gray);border-radius:20px;background:var(--color-bg-gray);font-size:14px;font-weight:600;color:var(--color-text-muted);cursor:pointer;transition:all var(--transition-fast)}
        .tabs button.active{background:var(--color-primary);border-color:var(--color-primary);color:var(--color-white)}
        .grid-cards{display:grid;grid-template-columns:repeat(4,1fr);gap:36px}
        .grid-cards .curso-card{width:100%}
        .curso-card-list{display:none}
        .card{background:var(--color-white);border-radius:12px;overflow:hidden;box-shadow:var(--shadow-sm);transition:transform var(--transition-fast);display:flex;flex-direction:column;border:1px solid #7a7a7a}
        .card:hover{transform:translateY(-4px)}
        .card img{width:100%;height:170px;object-fit:cover}
        .card-body{padding:16px;flex-grow:1;display:flex;flex-direction:column}
        .card-date{color:var(--color-primary-deep);font-size:12px;font-weight:700;margin-bottom:8px}
        .card-title{font-size:16px;font-weight:700;margin-bottom:8px;line-height:1.4}
        .btn-card{background:var(--color-primary);color:var(--color-white);border:none;border-radius:8px;font-weight:600;cursor:pointer;margin-top:auto;gap:6px;display:inline-flex;align-items:center;justify-content:center;height:30px;padding:0 12px;font-size:13px}
        .card-actions{display:flex;gap:10px;margin-top:auto}
        .card-actions .btn-card{flex:1;justify-content:center}
        .btn-outline{background:#858585;color:var(--color-white);border:1px solid #858585}
        .btn-outline:hover{background:var(--color-primary);color:var(--color-white)}
        .grid-cards.horizontal{display:flex;flex-direction:column;gap:var(--spacing-md)}
        .grid-cards.horizontal .curso-card-grid{display:none}
        .grid-cards.horizontal .curso-card-list{display:block}
        .grid-cards.horizontal .curso-card{width:100%}
        .grid-cards.horizontal .curso-card .cpl-card-lista__content{padding:20px 24px 18px!important}
        .grid-cards.horizontal .curso-card .cpl-card-lista__etiqueta{height:20px;min-height:20px;margin-bottom:8px;gap:8px;font-weight:500}
        .grid-cards.horizontal .curso-card .cpl-card-lista__title{height:24px!important;min-height:24px!important;margin:0 0 8px!important;font-size:20px!important;font-weight:700!important;color:#111827!important;line-height:1.2!important;display:-webkit-box!important;-webkit-line-clamp:1!important;line-clamp:1!important;-webkit-box-orient:vertical!important;overflow:hidden!important;text-overflow:ellipsis!important}
        .grid-cards.horizontal .curso-card .cpl-card-lista__description{margin:0!important;font-size:14px!important;font-weight:400!important;color:#6B7280!important;line-height:1.6!important;display:-webkit-box!important;-webkit-line-clamp:3!important;line-clamp:3!important;-webkit-box-orient:vertical!important;overflow:hidden!important;text-overflow:ellipsis!important}
        .grid-cards.horizontal .curso-card .cpl-card-lista__actions{gap:10px;margin-top:14px!important;padding:0!important}
        .curso-list-card .cpl-card-lista__etiqueta{height:20px;min-height:20px;margin-bottom:8px;gap:8px;font-weight:500}
        .curso-list-card .cpl-card-lista__content{padding:20px 24px 18px!important}
        .curso-list-card .cpl-card-lista__title{height:24px!important;min-height:24px!important;margin:0 0 8px!important;font-size:20px!important;font-weight:700!important;color:#111827!important;line-height:1.2!important;display:-webkit-box!important;-webkit-line-clamp:1!important;line-clamp:1!important;-webkit-box-orient:vertical!important;overflow:hidden!important;text-overflow:ellipsis!important}
        .curso-list-card .cpl-card-lista__description{margin:0!important;font-size:14px!important;font-weight:400!important;color:#6B7280!important;line-height:1.6!important;display:-webkit-box!important;-webkit-line-clamp:3!important;line-clamp:3!important;-webkit-box-orient:vertical!important;overflow:hidden!important;text-overflow:ellipsis!important}
        .curso-list-card .cpl-card-lista__actions{gap:10px;margin-top:14px!important;padding:0!important}
        .grid-cards.horizontal .card{flex-direction:row;height:180px}
        .grid-cards.horizontal .card img{width:250px;height:100%}
        .grid-cards.horizontal .btn-card{width:fit-content;padding:10px 30px;align-self:flex-end}
        .grid-cards.horizontal .card-desc{display:-webkit-box}
        .grid-cards.horizontal .card-title,.grid-cards.horizontal .cpl-card-principal__title{text-align:left!important;margin-left:0!important;margin-right:auto!important;width:100%!important;display:-webkit-box!important;-webkit-line-clamp:2!important;line-clamp:2!important;-webkit-box-orient:vertical!important;overflow:hidden!important;text-overflow:ellipsis!important;height:44px!important;min-height:44px!important;font-size:16px!important;font-weight:700!important;line-height:1.35!important;color:#242424!important}
        .card-desc{display:none}
        .grid-cards.horizontal .card-actions{justify-content:flex-end}
        .grid-cards.horizontal .card-actions{justify-content:flex-end}
        .curso-card-grid .cpl-card-principal__subtitle{display:none!important}
        .grid-cards.horizontal .cpl-card-principal__subtitle{display:-webkit-box!important;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
        .btn-card:hover{background:#b0121a}
        .btn-outline:hover{background:#5c5c5c;border-color:#5c5c5c}
        .grid-cards.horizontal .card-actions .btn-card{flex:none;width:auto}
        .grid-cards:not(.horizontal) .curso-card{height:auto!important}
        .curso-card-grid .cpl-card-principal__etiqueta{height:20px;min-height:20px}
        .curso-card-grid .cpl-card-principal__content{padding-top:14px!important}
        .curso-card-grid .cpl-card-principal__title{height:44px;min-height:44px;margin:0}
        @media(max-width:1366px){ 
            .content-area{max-width:none;margin:0}
            .grid-cards{gap:36px}
        }
        @media screen and (max-width: 1200px) {.grid-cards{grid-template-columns:repeat(3,1fr)}}
        @media(max-width:992px){.grid-cards{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:768px){.grid-cards{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:576px){.grid-cards{grid-template-columns:1fr}}
        body,main{background-color:var(--color-white)}
   </style>


</head>

<body
class="bg-gray-100 text-gray-800"
style="background-color:white"
>

<?php
$key_cat = 'comunidad';
$key_sub = 'agenda';
$key_page = 'cursos';
?>

<?php
include dirname(__DIR__, 3)
. '/includes/public/header.php';
?>

<main class="container mx-auto py-4 px-4 md:px-12 min-h-screen" id="mainContent">

<?php
include dirname(__DIR__, 3)
. '/includes/public/breadcrumbs.php';
?>

<div class="content-area">

<section class="page-header" id="pageHeader">

<div class="page-header__top">

<h1 class="page-header__title" id="pageTitle">
Cursos, talleres y seminarios
</h1>

<div class="page-header__filters action-controls" id="pageFilters">

<div class="page-header__filter-group">

<?php

$name = 'anio';

$id = 'filtroAnio';

$label = 'Año de publicación:';

$selectedValue = $anioSeleccionado;

$showPlaceholder = false;

$extraClass = '';

$wrapperClass = '';

$borderColor = '#D1D5DB';

$focusBorderColor = '#C90000';

$iconFocusColor = '#C90000';

$onChangeJs =
'window.location.href = buildUrl(
1,
this.value,
' . json_encode((string)$filtroSeleccionado) . '
)';

$options = array_merge(

    [[
        'value' => 'todos',
        'label' => 'Todos los años'
    ]],

    array_map(
        static fn($anio): array => [

            'value' => (string)$anio,
            'label' => (string)$anio,

        ],
        $anios
    )
);

include dirname(__DIR__, 3)
. '/includes/public/components/select-principal2.php';

?>

</div>

<div class="page-header__filter-group">

<?php

$name = 'tipo';

$id = 'filtroTipo';

$label = 'Filtrar por:';

$selectedValue = $filtroSeleccionado;

$showPlaceholder = false;

$extraClass = '';

$wrapperClass = '';

$borderColor = '#D1D5DB';

$focusBorderColor = '#C90000';

$iconFocusColor = '#C90000';

$onChangeJs =
'window.location.href = buildUrl(
1,
' . json_encode((string)$anioSeleccionado) . ',
this.value
)';

$options = [

['value' => 'todo', 'label' => 'Todo'],
['value' => 'curso', 'label' => 'Cursos'],
['value' => 'taller', 'label' => 'Talleres'],
['value' => 'seminario', 'label' => 'Seminarios'],

];

include dirname(__DIR__, 3)
. '/includes/public/components/select-principal2.php';

?>

</div>

<?php

$icon = null;

$slot = '<span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url(\'' . $basePath . '/assets/img/rectangle.grid.2x2.svg\') no-repeat center; -webkit-mask-size: contain; mask: url(\'' . $basePath . '/assets/img/rectangle.grid.2x2.svg\') no-repeat center; mask-size: contain; vertical-align: middle;"></span>';

$slotIsHtml = true;

$tag = 'button';

$type = 'button';

$id = 'toggleView';

$attributes = [];

$extraClass = '';

$bgColor = '#FFFFFF';

$textColor = '#333333';

$borderColor = '#E0E0E0';

$hoverBgColor = '#F5F5F5';

$hoverTextColor = '#333333';

include dirname(__DIR__, 3)
. '/includes/public/components/boton-principal.php';

?>

</div>

</div>

<?php
if ($totalPaginas > 1) {

include dirname(__DIR__, 3)
. '/includes/public/pagination.php';

}
?>

</section>

<section class="multimedia-section" id="cursosSection">

<div class="multimedia-container" id="cursosContainer">

<div class="grid-cards horizontal" id="cards">

<?php if (count($eventos) > 0): ?>

<?php foreach ($eventos as $item): ?>

<?php

// ======================================================
// TEXTO
// ======================================================

$component = 'card-principal3';

$title =
$item['ce_nombre'] ?? '';

$subtitle =
$item['ce_descripcion'] ?? '';

$cardTitle = $title;
$cardSubtitle = $subtitle;

$etiqueta = date(
"d/m/Y",
strtotime($item['ce_fecha_inicio'])
);

$etiquetaIcon =
$basePath . '/assets/img/calendar.svg';

// ======================================================
// IMAGEN
// ======================================================

// Imagen random fallback
//$image =
//'https://picsum.photos/600/400?random='
//. rand(1, 9999);

$image = 'https://cpplambayeque.pe/assets/img/logo-cpl.png';

// Si existe imagen
if (!empty($item['ce_imagen'])) {

    $nombreImagen =
    trim($item['ce_imagen']);

    // limpiar rutas duplicadas
    $nombreImagen = str_replace(
        'uploads/eventos/uploads/eventos/',
        'uploads/eventos/',
        $nombreImagen
    );

    // extensión
    $extension = strtolower(
        pathinfo(
            $nombreImagen,
            PATHINFO_EXTENSION
        )
    );

    // formatos válidos
    $formatosPermitidos = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];

    // validar
    if (
        in_array(
            $extension,
            $formatosPermitidos
        )
    ) {

        // si ya tiene uploads/
        if (
            strpos($nombreImagen, 'uploads/') !== false
            || strpos($nombreImagen, 'assets/') !== false
        ) {

            $image =
            $basePath . '/'
            . ltrim($nombreImagen, '/');

        }

        // si solo es nombre
        else {

            $image =
            $basePath
            . '/uploads/eventos/'
            . $nombreImagen;
        }
    }
}

$imageAlt =
$item['ce_nombre'] ?? '';

// ======================================================
// BOTONES
// ======================================================

// ======================================================
// BOTONES
// ======================================================

// 1. Definimos tus variables "quemadas" de respaldo
$temp_pdf = "nohayarchivoregistrado.pdf"; 
$temp_form = "https://docs.google.com/forms/tu-link";

// 2. Limpiamos los datos que vienen de la base de datos
$archivoBD = trim($item['ce_archivo'] ?? '');
$enlaceBD  = trim($item['ce_enlace'] ?? '');

// 3. Lógica para Visualizar (Archivo)
// Si hay archivo en BD, lo usa. Si no, usa el temp_pdf.
$archivoFinal = (!empty($archivoBD) && $archivoBD !== 'null') ? $archivoBD : $temp_pdf;

$showDownload = !empty($archivoFinal);
$downloadHref = $showDownload 
    ? $basePath . '/uploads/eventos/documentos/' . $archivoFinal 
    : '#';

// 4. Lógica para Inscribir (Enlace)
// Si hay enlace en BD, lo usa. Si no, usa el temp_form.
$enlaceFinal = (!empty($enlaceBD) && $enlaceBD !== 'null') ? $enlaceBD : $temp_form;

$showView = !empty($enlaceFinal);
$viewHref = $showView ? $enlaceFinal : '#';

// Configuración visual
$downloadLabel = 'Visualizar';
$viewLabel     = 'Inscribir';
$downloadIcon  = $basePath . '/assets/img/eye.svg';
$viewIcon      = $basePath . '/assets/img/flecha.svg';

// Config card
$description = $subtitle;
$showDownload = true;
$showView = true;
$showEtiqueta = true;
$showSubtitle = false;
$cardBorderColor = '#7A7A7A';
$cardBgColor = '#ffffff';
$etiquetaColor = '#C80B2F';
$titleColor = '#242424';
$subtitleColor = '#8E8E8E';
$descriptionColor = '#6B7280';
$downloadBgColor = '#909090';
$viewBgColor = '#D60000';
$cardWidth = '100%';
$cardHeight = 'auto';
$imageHeight = '178px';
$titleMinHeight = '44px';
$contentPadding = '16px 16px 18px';
$contentGap = '8px';
$imageFit = 'cover';
$fallbackImage = $basePath . '/assets/img/evento-thumbnail.jpg';

?>

<div class="curso-card">
    <div class="curso-card-grid">
        <?php
        $component = 'card-principal3';
        $extraClass = 'curso-grid-card';
        include dirname(__DIR__, 3)
        . '/includes/public/components/card-principal3.php';
        ?>
    </div>

    <div class="curso-card-list">
        <?php
        $title = $cardTitle;
        $subtitle = $cardSubtitle;
        $description = $cardSubtitle;
        $extraClass = 'curso-list-card';
        $showSubtitle = true;
        $thumbnailWidth = '240px';
        $cardBorderColor = '#C90000';
        $cardRadius = '15px';
        $contentPadding = '20px 24px 18px';
        include dirname(__DIR__, 3)
        . '/includes/public/components/card-lista.php';
        ?>
    </div>
</div>

<?php endforeach; ?>

<?php else: ?>

<p style="
text-align:center;
grid-column:1 / -1;
padding:40px;
color:var(--color-text-muted);
">

No se encontraron resultados
para los filtros seleccionados.

</p>

<?php endif; ?>

</div>

</div>

<?php
if ($totalPaginas > 1) {

include dirname(__DIR__, 3)
. '/includes/public/pagination.php';

}
?>

</section>

</div>

</main>

<?php
include dirname(__DIR__, 3)
. '/includes/public/footer.php';
?>

<script>

// construir url
function buildUrl(page, anio, tipo) {

return `?p=${page}&anio=${encodeURIComponent(anio)}&tipo=${encodeURIComponent(tipo)}`;

}

// toggle grid/lista
const toggleViewBtn =
document.getElementById('toggleView');

const gridCards =
document.getElementById('cards');

if (toggleViewBtn && gridCards) {

toggleViewBtn.addEventListener('click', () => {

    gridCards.classList.toggle('horizontal');

    const icon =
    toggleViewBtn.querySelector('i');

    if (!icon) {
        return;
    }

    if (
        gridCards.classList.contains('horizontal')
    ) {

        icon.classList.remove('fa-list-ul');

        icon.classList.add('fa-border-all');

    }

    else {

        icon.classList.remove('fa-border-all');

        icon.classList.add('fa-list-ul');
    }

});

}

</script>

</body>
</html>
