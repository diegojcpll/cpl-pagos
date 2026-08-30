<?php
// Incluir configuración centralizada de rutas base
require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();
require_once dirname(__DIR__, 2) . '/core/consulta_bd_colegiados.php';
$key_cat = 'servicios';             // Nivel 1
$key_sub  = 'consulta';      // Nivel 2
$key_page = 'consulta';            // Nivel 3 

if (!function_exists('renderBotonPrincipal')) {
    function renderBotonPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
    }
}

// Detectar si la petición proviene de AJAX fetch (para el reset en F5)
$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (!$is_ajax) {
    // Reset total en cargas directas o recargas F5
    $termino = '';
    $estado = '';
    $page = 1;
    $is_search_performed = false;
} else {
    // Filtros estándar vía AJAX
    $termino = isset($_GET['q']) ? trim($_GET['q']) : '';
    $estado = isset($_GET['estado']) ? trim($_GET['estado']) : '';
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $is_search_performed = isset($_GET['q']) || isset($_GET['estado']);
}

$limit = 8;
$offset = ($page - 1) * $limit;

if ($is_search_performed) {
    // Consulta a la BD
    $datos_consulta = buscar_colegiados($pdo, $termino, $estado, $limit, $offset);
    $resultados = $datos_consulta['resultados'];
    $total = $datos_consulta['total'];
    $totalPages = ceil($total / $limit);
} else {
    $resultados = [];
    $total = 0;
    $totalPages = 0;
}

// Helper function for status styling
function getStatusStyle($status) {
    switch($status) {
        case 'Habilitado': return 'bg-[#34C759]/30 text-[#248A3D]';
        case 'Inhabilitado': return 'bg-black/30 text-black';
        case 'Licencia': return 'bg-[#0088FF]/30 text-[#0056B3]';
        case 'Suspendido': return 'bg-[#FF8D28]/30 text-[#CC7000]';
        case 'Expulsado': return 'bg-[#FF383C]/30 text-[#CC2A2E]';
        default: return 'bg-gray-200 text-gray-700';
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<?php 
// Variables para el head
$pageTitle = 'Consulta Pública de Colegiados';
$pageDescription = 'Buscador público para consultar información de colegiados del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque.';

include dirname(__DIR__, 2) . '/includes/public/head.php'; 
?>
<style>
    .consulta-pagination.pagination {
        gap: 30px;
        padding: 8px 0;
    }

    .consulta-pagination .pagination__btn--arrow {
        background-color: #A6A6A6;
        border-color: #A6A6A6;
        color: #585858;
        opacity: 0.5;
    }

    .consulta-pagination .pagination__btn--arrow:hover {
        background-color: #FFFFFF;
        border-color: #A6A6A6;
        color: #585858;
    }

    .consulta-pagination .pagination__btn:not(.pagination__btn--arrow) {
        background-color: transparent;
        border-color: transparent;
        color: #000000;
    }

    .consulta-pagination .pagination__btn:not(.pagination__btn--arrow):hover {
        background-color: transparent;
        border-color: transparent;
        color: var(--color-primary);
    }

    .consulta-pagination .pagination__btn.pagination__btn--active {
        background-color: #B80201;
        border-color: #B80201;
        color: #FFFFFF;
    }

    .consulta-pagination .pagination__btn.pagination__btn--active:hover {
        background-color: #FFFFFF;
        border-color: #B80201;
        color: #B80201;
    }

    .consulta-pagination .pagination__ellipsis {
        color: #000000;
        font-weight: 700;
    }

    #estado_select {
        height: 46px;
    }

    #export_format {
        height: 38px;
    }

    .consulta-filter-button {
        height: 46px !important;
        min-height: 46px;
        gap: 8px !important;
        padding-left: 24px !important;
        padding-right: 24px !important;
    }

    .consulta-filter-button .btn-terciario__icon {
        width: 20px;
        height: 20px;
        flex-basis: 20px;
    }
</style>

<body>

    <!-- ==================== HEADER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>
    
    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="container mx-auto py-4 px-4 md:px-12 min-h-screen">
        <!-- ==================== BREADCRUMB ==================== -->
        <?php 
            # Estas variables deben estar acorde a lo puesto en el config/routes.php
            # según el menú y el submenú al que corresponde la página
            

            include dirname(__DIR__, 2) . '/includes/public/breadcrumbs.php';
        ?> 

        <!-- ==================== CONTENIDO ==================== -->

        <section class="flex flex-col gap-6">
            <h1 class="text-3xl font-bold mb-4">Consulta de colegiados</h1>

            <!-- 1. Caja de Filtros -->
            <form id="consulta_form" method="GET" action="consulta.php" class="border border-gray-300 rounded-[20px] p-6 bg-white shadow-sm flex flex-col gap-4 md:flex-row md:items-end">
                <div class="w-full md:w-3/4 flex flex-col">
                    <label class="flex items-center text-sm font-bold text-black mb-2">
                        <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        Buscar por:
                    </label>
                    <input type="text" name="q" value="<?= htmlspecialchars($termino) ?>" placeholder="Apellidos y Nombres/Colegiatura" class="w-full border border-gray-300 rounded-[10px] px-4 py-2.5 bg-white text-gray-700 outline-none transition-colors duration-200 focus:border-[var(--color-primary)] placeholder-gray-400">
                </div>

                <div class="w-full md:w-1/4 flex flex-col">
                    <label class="flex items-center text-sm font-bold text-black mb-2">
                        <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
                        Estado
                    </label>
                    <?php
                    $name = 'estado';
                    $id = 'estado_select';
                    $selectedValue = $estado;
                    $placeholder = 'Seleccionar';
                    $showPlaceholder = true;
                    $wrapperClass = 'w-full';
                    $borderColor = '#D1D5DB';
                    $focusBorderColor = '#C90000';
                    $iconFocusColor = '#C90000';
                    $options = [
                        ['value' => 'Habilitado', 'label' => 'Habilitado'],
                        ['value' => 'Inhabilitado', 'label' => 'Inhabilitado'],
                        ['value' => 'Licencia', 'label' => 'Licencia'],
                        ['value' => 'Suspendido', 'label' => 'Suspendido'],
                        ['value' => 'Expulsado', 'label' => 'Expulsado'],
                    ];
                    include dirname(__DIR__, 2) . '/includes/public/components/select-principal2.php';
                    ?>
                </div>

                <div class="w-full md:w-auto flex mt-4 md:mt-0">
                    <?php
                    $icon = BASE_PATH . '/assets/img/magnifyingglass.svg';
                    $slot = 'Consultar';
                    $tag = 'button';
                    $type = 'submit';
                    $id = null;
                    $extraClass = 'consulta-filter-button w-full md:w-auto';
                    $bgColor = '#D60000';
                    $textColor = '#FFFFFF';
                    $borderColor = '#D60000';
                    $hoverBgColor = '#FFFFFF';
                    $hoverTextColor = '#D60000';
                    $iconColor = '#FFFFFF';
                    $iconHoverColor = '#D60000';
                    include dirname(__DIR__, 2) . '/includes/public/components/boton-terciario.php';
                    ?>
                </div>
            </form>

            <!-- 2. Caja de Resultados Header -->
            <div class="flex flex-col items-start mt-1 mb-1 gap-4 px-2 md:flex-row md:justify-between md:items-center">
                <h2 class="text-xl font-bold flex items-center text-gray-800">
                    <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Resultados de búsqueda:
                </h2>
                <!--
                <div class="flex flex-col items-center gap-3 sm:flex-row">
                    <span class="text-base font-bold text-gray-800">Descargar relación de colegiados</span>
                    <?php
                    $name = '';
                    $id = 'export_format';
                    $selectedValue = '';
                    $placeholder = 'Selecciona un formato';
                    $showPlaceholder = true;
                    $wrapperClass = '';
                    $extraClass = '';
                    $bgColor = '#FFFFFF';
                    $borderColor = '#D1D5DB';
                    $focusBorderColor = '#C90000';
                    $iconColor = '#6B7280';
                    $iconFocusColor = '#C90000';
                    $textColor = '#6B7280';
                    $options = [
                        ['value' => 'pdf', 'label' => 'PDF'],
                        ['value' => 'excel', 'label' => 'Excel'],
                    ];
                    include dirname(__DIR__, 2) . '/includes/public/components/select-principal2.php';
                    ?>
                </div>
                -->
            </div>

            <!-- 3. Caja de Tabla -->
            <div class="border border-gray-300 rounded-[20px] bg-white shadow-sm overflow-hidden px-4 pb-2 flex flex-col justify-between" style="height: 450px;">
                <div class="w-full overflow-y-auto">
                    <table class="w-full text-left min-w-[800px] border-collapse table-fixed">
                        <thead>
                            <tr>
                                <th class="w-[55%] px-6 pt-3 pb-2 text-base font-bold text-black sticky top-0 bg-white z-10">Apellidos y Nombres</th>
                                <th class="w-[15%] px-6 pt-3 pb-2 text-base font-bold text-black text-center sticky top-0 bg-white z-10">Colegiatura</th>
                                <th class="w-[15%] px-6 pt-3 pb-2 text-base font-bold text-black text-center sticky top-0 bg-white z-10">Estado</th>
                                <th class="w-[15%] px-6 pt-3 pb-2 text-base font-bold text-black text-center sticky top-0 bg-white z-10">Vigencia</th>
                            </tr>
                            <tr class="bg-white">
                                <th colspan="5" class="p-0 border-0 sticky top-[44px] z-20">
                                    <div class="w-full border-t-2 border-dotted border-[#B80201]/50"></div>
                                </th>
                            </tr>
                        </thead>
                        <tbody id="tabla_resultados_body">
                            <?php if (!$is_search_performed): ?>
                                <!-- Estado inicial vacío -->
                            <?php else: ?>
                                <?php if (count($resultados) > 0): ?>
                                <?php foreach ($resultados as $row): ?>
                                <?php
                                    $fecha_timestamp = !empty($row['fecha_vigencia']) ? strtotime($row['fecha_vigencia']) : false;
                                    $es_vigente = $fecha_timestamp && $fecha_timestamp >= strtotime('today');
                                ?>
                                <tr class="border-b border-gray-100 last:border-b-0 text-sm font-medium text-black transition-colors duration-200 hover:bg-gray-50 h-[48px]">
                                    <td class="py-2 px-6"><?= htmlspecialchars($row['apellidos_nombres']) ?></td>
                                    <td class="py-2 px-6 text-center"><?= htmlspecialchars($row['colegiatura']) ?></td>
                                    <td class="py-2 px-6 text-center"><span class="inline-flex justify-center items-center py-1.5 px-4 rounded-full text-sm whitespace-nowrap w-[130px] <?= getStatusStyle($row['estado']) ?> font-bold"><?= htmlspecialchars($row['estado']) ?></span></td>
                                    <td class="py-2 px-6 text-center <?= $es_vigente ? 'text-black' : 'text-gray-400' ?>"><?= $es_vigente ? htmlspecialchars(date('d/m/y', $fecha_timestamp)) : '-' ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr class="border-b border-gray-100">
                                    <td colspan="4" class="py-8 px-6 text-center text-gray-500">No se encontraron resultados para la búsqueda.</td>
                                </tr>
                                <?php endif; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. Caja de Paginación -->
            <div id="paginacion_container" class="pagination consulta-pagination mt-1 min-h-[30px]">
            <?php if ($totalPages > 0): ?>
                <?php
                $terminoEnc = urlencode($termino);
                $estadoEnc = urlencode($estado);
                
                $getPageLink = function($pageNum, $terminoEnc, $estadoEnc, $page) {
                    $isActive = ((int)$pageNum === (int)$page);
                    $activeClass = $isActive ? ' pagination__btn--active' : '';
                    return '<a href="?q=' . $terminoEnc . '&estado=' . $estadoEnc . '&page=' . $pageNum . '" class="pagination__btn' . $activeClass . '">' . $pageNum . '</a>';
                };
                
                $ellipsis = '<span class="pagination__ellipsis">...</span>';
                ?>
                
                <!-- BOTON ANTERIOR -->
                <?php if ($totalPages > 1): ?>
                    <?php if ($page > 1): ?>
                    <a href="?q=<?=$terminoEnc?>&estado=<?=$estadoEnc?>&page=<?=$page-1?>" class="pagination__btn pagination__btn--arrow">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </a>
                    <?php else: ?>
                    <span class="pagination__btn pagination__btn--arrow pagination__btn--disabled">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    </span>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- NUMEROS DE PAGINA -->
                <?php 
                if ($totalPages <= 5) {
                    for ($i = 1; $i <= $totalPages; $i++) {
                        echo $getPageLink($i, $terminoEnc, $estadoEnc, $page);
                    }
                } else {
                    $item1 = 1;
                    $item5 = $totalPages;
                    
                    if ($page <= 3) {
                        $item2 = 2;
                        $item3 = 3;
                        $item4 = '...';
                    } elseif ($page >= $totalPages - 2) {
                        $item2 = '...';
                        $item3 = $totalPages - 2;
                        $item4 = $totalPages - 1;
                    } else {
                        $item2 = '...';
                        $item3 = $page;
                        $item4 = '...';
                    }
                    
                    echo $getPageLink($item1, $terminoEnc, $estadoEnc, $page);
                    if ($item2 === '...') echo $ellipsis; else echo $getPageLink($item2, $terminoEnc, $estadoEnc, $page);
                    if ($item3 === '...') echo $ellipsis; else echo $getPageLink($item3, $terminoEnc, $estadoEnc, $page);
                    if ($item4 === '...') echo $ellipsis; else echo $getPageLink($item4, $terminoEnc, $estadoEnc, $page);
                    echo $getPageLink($item5, $terminoEnc, $estadoEnc, $page);
                }
                ?>

                <!-- BOTON SIGUIENTE -->
                <?php if ($totalPages > 1): ?>
                    <?php if ($page < $totalPages): ?>
                    <a href="?q=<?=$terminoEnc?>&estado=<?=$estadoEnc?>&page=<?=$page+1?>" class="pagination__btn pagination__btn--arrow">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                    <?php else: ?>
                    <span class="pagination__btn pagination__btn--arrow pagination__btn--disabled">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </span>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- ==================== POPUPS DE DESCARGA ==================== -->
    <div id="download-success-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-black bg-opacity-50 transition-opacity duration-300 opacity-0">
        <div class="bg-[#E6F3FF] p-6 rounded-[20px] shadow-lg max-w-sm w-full mx-4 text-center border border-[#0088FF] transition-all duration-300 scale-95 opacity-0" id="download-success-popup">

            <div class="mb-4 flex justify-center">
                <div class="w-14 h-14" 
                     style="background-color: #0088FF; 
                            mask: url('<?php echo BASE_PATH; ?>/assets/img/arrow.down.document.svg') no-repeat center; 
                            -webkit-mask: url('<?php echo BASE_PATH; ?>/assets/img/arrow.down.document.svg') no-repeat center; 
                            mask-size: contain; 
                            -webkit-mask-size: contain;">
                </div>
            </div>

            <h2 class="text-[#0088FF] font-bold text-xl mb-2">Descarga</h2>

            <p id="download-success-message" class="text-[#0088FF] text-[14px] mb-6"></p>

            <div class="flex justify-center gap-3">
                <?php renderBotonPrincipal([
                    'id' => 'btn-cancel-download',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Cancelar',
                    'icon' => BASE_PATH . '/assets/img/xmark.svg',
                    'bgColor' => '#8E8E93',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#8E8E93',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#6B6B70',
                    'extraClass' => 'justify-center font-semibold px-6',
                ]); ?>
                <?php renderBotonPrincipal([
                    'id' => 'btn-accept-download',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Aceptar',
                    'icon' => BASE_PATH . '/assets/img/checkmark.svg',
                    'bgColor' => '#0088FF',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#0088FF',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#0070D2',
                    'extraClass' => 'justify-center font-semibold px-6',
                ]); ?>
            </div>

        </div>
    </div>

    <div id="download-warning-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-black bg-opacity-50 transition-opacity duration-300 opacity-0">
        <div class="bg-[#FFF4E6] p-6 rounded-[20px] shadow-lg max-w-sm w-full mx-4 text-center border border-[#FF8D28] transition-all duration-300 scale-95 opacity-0" id="download-warning-popup">

            <div class="mb-4 flex justify-center">
                <div class="w-16 h-16" 
                     style="background-color: #FF8D28; 
                            mask: url('<?php echo BASE_PATH; ?>/assets/img/exclamationmark.triangle.svg') no-repeat center; 
                            -webkit-mask: url('<?php echo BASE_PATH; ?>/assets/img/exclamationmark.triangle.svg') no-repeat center; 
                            mask-size: contain; 
                            -webkit-mask-size: contain;">
                </div>
            </div>

            <h2 class="text-[#FF8D28] font-bold text-xl mb-2">Advertencia</h2>

            <p id="download-warning-message" class="text-[#FF8D28] text-[14px] mb-6"></p>

            <div class="flex justify-center">
                <?php renderBotonPrincipal([
                    'id' => 'btn-accept-warning',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Aceptar',
                    'icon' => BASE_PATH . '/assets/img/checkmark.svg',
                    'bgColor' => '#FF8D28',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#FF8D28',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#CC7020',
                    'extraClass' => 'justify-center font-semibold px-6',
                ]); ?>
            </div>

        </div>
    </div>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

    <script src="<?php echo BASE_PATH; ?>/assets/js/consulta.js"></script>
</body>
</html>
