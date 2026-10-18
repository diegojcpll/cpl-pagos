<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect();

$datos_colegio = [
    'razon_social' => '',
    'telefono' => '',
    'celular' => '',
    'email' => '',
    'direccion' => ''
];

try {
    $stmtCDL = $pdo->query("SELECT cdl_razon_social_sunat, cdl_telefono, cdl_celular, cdl_email, cdl_direccion_fiscal FROM CDL_DATOS_GENERALES LIMIT 1");
    $resCDL = $stmtCDL->fetch(PDO::FETCH_ASSOC);
    if ($resCDL) {
        $datos_colegio = [
            'razon_social' => $resCDL['cdl_razon_social_sunat'] ?? '',
            'telefono' => $resCDL['cdl_telefono'] ?? '',
            'celular' => $resCDL['cdl_celular'] ?? '',
            'email' => $resCDL['cdl_email'] ?? '',
            'direccion' => $resCDL['cdl_direccion_fiscal'] ?? ''
        ];
    }
} catch (Exception $e) {
    // Si falla la consulta
}

$key_cat  = 'comunidad';
$key_sub  = 'oportunidades';
$key_page = 'laborales';

function renderOfertaCard(array $oferta, string $basePath): void
{
    $component = 'card-principal';

    $title = $oferta['titulo'] ?? '';
    $subtitle = $oferta['descripcion'] ?? '';

    $ubicacion = trim($oferta['ubicacion'] ?? '');
    $tipo = trim($oferta['tipo'] ?? '');

    $etiqueta = $ubicacion && $tipo
        ? $ubicacion . ' • ' . $tipo
        : ($ubicacion ?: $tipo);

    $etiquetaIcon = '<i class="fas fa-map-marker-alt" aria-hidden="true"></i>';

    $image = $oferta['imagen'] ?? '';
    $fallbackImage = $basePath . '/assets/img/default/evento-1.jpg';

    $downloadHref = !empty($oferta['archivo']) ? $oferta['archivo'] : '';
    $viewHref = !empty($oferta['enlace'])
        ? $oferta['enlace']
        : (!empty($oferta['archivo']) ? $oferta['archivo'] : '');

    $showDownload = true;
    $showView = true;

    if (empty($downloadHref)) $downloadHref = 'javascript:void(0)';
    if (empty($viewHref)) $viewHref = 'javascript:void(0)';

    $showSubtitle = false;
    $extraClass = 'opl-card-js oportunidad-grid-card';
    $cardBorderColor = '#7A7A7A';
    $cardBgColor = '#ffffff';
    $etiquetaColor = '#C80B2F';
    $titleColor = '#242424';
    $downloadBgColor = '#909090';
    $viewBgColor = '#D60000';
    $cardWidth = '100%';
    $cardHeight = 'auto';
    $imageHeight = '178px';
    $contentPadding = '16px 16px 18px';
    $contentGap = '8px';
    $imageFit = 'cover';
    $dataTitulo = $oferta['titulo'] ?? '';
    $dataDescripcion = $oferta['descripcion'] ?? '';
    $dataUbicacion = $oferta['ubicacion'] ?? '';
    $dataTipo = $oferta['tipo'] ?? '';
    include dirname(__DIR__, 3) . '/includes/public/components/card-principal.php';
}

/* ============================= */
/* CONSULTA DE OFERTAS */
/* ============================= */
$sqlOfertas = "
    SELECT
        ol_id,
        ol_nombre,
        ol_descripcion,
        ol_ubicacion,
        ol_tipo,
        ol_imagen,
        ol_archivo,
        ol_enlace,
        ol_destacado,
        ol_fecha_publicacion,
        ol_estado
    FROM OPORTUNIDAD_LABORAL
    WHERE ol_estado = 1
    ORDER BY ol_destacado DESC, ol_fecha_publicacion DESC, ol_id DESC
";

$stmtOfertas = $pdo->prepare($sqlOfertas);
$stmtOfertas->execute();
$ofertas = $stmtOfertas->fetchAll(PDO::FETCH_ASSOC);

/* ============================= */
/* NORMALIZAR DATA */
/* ============================= */
$ofertasData = [];

foreach ($ofertas as $row) {
    $imagen = !empty($row['ol_imagen'])
        ? $basePath . '/' . ltrim($row['ol_imagen'], '/')
        : $basePath . '/assets/img/default/evento-1.jpg';

    $archivo = !empty($row['ol_archivo'])
        ? $basePath . '/' . ltrim($row['ol_archivo'], '/')
        : '';

    $enlace = !empty($row['ol_enlace']) ? $row['ol_enlace'] : '';

    $ofertasData[] = [
        'id' => (int)$row['ol_id'],
        'titulo' => $row['ol_nombre'] ?? '',
        'descripcion' => $row['ol_descripcion'] ?? '',
        'ubicacion' => trim($row['ol_ubicacion'] ?? ''),
        'tipo' => trim($row['ol_tipo'] ?? ''),
        'imagen' => $imagen,
        'archivo' => $archivo,
        'enlace' => $enlace,
        'destacado' => (int)($row['ol_destacado'] ?? 0),
        'fecha' => $row['ol_fecha_publicacion'] ?? ''
    ];
}

$paginaActual = isset($_GET['pagina'])
    ? max(1, (int) $_GET['pagina'])
    : 1;

$ofertasPorPagina = 8;
$totalOfertas = count($ofertasData);
$totalPaginas = max(1, (int) ceil($totalOfertas / $ofertasPorPagina));
$paginaActual = min($paginaActual, $totalPaginas);
$offsetOfertas = ($paginaActual - 1) * $ofertasPorPagina;
$ofertasPaginadas = array_slice($ofertasData, $offsetOfertas, $ofertasPorPagina);
$anioSeleccionado = date('Y');
$filtroSeleccionado = '';

function buildPageUrl($page, $anioSeleccionado = null, $filtroSeleccionado = null): string
{
    $query = $_GET;
    $query['pagina'] = max(1, (int) $page);

    return '?' . http_build_query($query) . '#todas-ofertas';
}

/* ============================= */
/* LISTAS PARA FILTROS */
/* ============================= */
$ubicaciones = [];
$tipos = [];

foreach ($ofertasData as $item) {
    if (!empty($item['ubicacion'])) $ubicaciones[] = $item['ubicacion'];
    if (!empty($item['tipo'])) $tipos[] = $item['tipo'];
}

$ubicaciones = array_values(array_unique($ubicaciones));
$tipos = array_values(array_unique($tipos));

sort($ubicaciones);
sort($tipos);

$ubicacionOptions = [];
foreach ($ubicaciones as $ubicacion) {
    $ubicacionOptions[] = [
        'value' => $ubicacion,
        'label' => $ubicacion,
    ];
}

$tipoOptions = [];
foreach ($tipos as $tipo) {
    $tipoOptions[] = [
        'value' => $tipo,
        'label' => $tipo,
    ];
}

if (!function_exists('renderBarraBusqueda')) {
    function renderBarraBusqueda(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/barra-busqueda.php';
    }
}

if (!function_exists('renderSelectPrincipal')) {
    function renderSelectPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/select-principal2.php';
    }
}

if (!function_exists('renderBotonSecundario')) {
    function renderBotonSecundario(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 3) . '/includes/public/components/boton-secundario.php';
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<?php
$pageTitle = 'Oportunidades Laborales';
$pageDescription = 'Conexiones con empresas y ofertas activas';

include dirname(__DIR__, 3) . '/includes/public/head.php';
?>

<link rel="stylesheet" href="<?= $basePath ?>/assets/css/prensa-multimedia-shared.css">
<link rel="stylesheet" href="<?= $basePath ?>/portal-public/comunidad_formacion/OportunidadesBeneficios/css/oportunidades-laborales.css">

<body>
    <?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

    <main class="container mx-auto py-4 px-4 md:px-12 min-h-screen opl-page">
        <div class="opl-container">
            <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

            <section>
                <h1 class="opl-title">Oportunidades laborales</h1>

                <div class="opl-toolbar">
                    <div class="opl-search">
                        <?php renderBarraBusqueda([
                            'variant' => 'secundario',
                            'useForm' => false,
                            'name' => 'buscar_ofertas',
                            'id' => 'searchInput',
                            'placeholder' => 'Buscar ofertas...',
                            'buttonLabel' => 'Buscar ofertas',
                            'icon' => $basePath . '/assets/img/magnifyingglass.svg',
                            'borderColor' => '#E5E7EB',
                            'focusBorderColor' => '#D90404',
                            'iconFocusColor' => '#D90404',
                            'iconFilledColor' => '#D90404',
                            'onSearchClickJs' => 'applyFilters()',
                        ]); ?>
                    </div>

                    <div class="opl-filters">


                        <?php renderSelectPrincipal([
                            'name' => 'ubicacion',
                            'id' => 'ubicacionFilter',
                            'placeholder' => 'Ubicación',
                            'selectedValue' => '',
                            'options' => $ubicacionOptions,
                            'bgColor' => '#FFFFFF',
                            'borderColor' => '#E5E7EB',
                            'focusBorderColor' => '#D90404',
                            'iconFocusColor' => '#D90404',
                            'dropdownIcon' => $basePath . '/assets/img/chevron.down.svg',
                            'extraClass' => 'opl-filter-select text-gray-700 cursor-pointer',
                        ]); ?>

                        <?php renderSelectPrincipal([
                            'name' => 'tipo',
                            'id' => 'tipoFilter',
                            'placeholder' => 'Tipo',
                            'selectedValue' => '',
                            'options' => $tipoOptions,
                            'bgColor' => '#FFFFFF',
                            'borderColor' => '#E5E7EB',
                            'focusBorderColor' => '#D90404',
                            'iconFocusColor' => '#D90404',
                            'dropdownIcon' => $basePath . '/assets/img/chevron.down.svg',
                            'extraClass' => 'opl-filter-select text-gray-700 cursor-pointer',
                        ]); ?>

                        <?php renderBotonSecundario([
                            'tag' => 'button',
                            'type' => 'button',
                            'slot' => 'Publicar empleo',
                            'icon' => $basePath . '/assets/img/plus.app.svg',
                            'bgColor' => '#858585',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#858585',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#858585',
                            'extraClass' => 'opl-filter-action',
                            'id' => 'btnAbrirContactoTop',
                        ]); ?>
                    </div>
                </div>

                <h2 class="opl-section-label">Ofertas destacadas</h2>
                <div class="opl-list" id="allContainer">
                    <?php
                    $ofertasDestacadasMostradas = 0;
                    foreach ($ofertasData as $oferta):
                    ?>
                        <?php if ($oferta['destacado'] == 1 && $ofertasDestacadasMostradas < 4): ?>
                            <?php
                            renderOfertaCard($oferta, $basePath);
                            $ofertasDestacadasMostradas++;
                            ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <h2 class="opl-section-label" id="todas-ofertas">Todas las ofertas</h2>
                <?php if ($totalOfertas === 0): ?>
                    <p class="opl-empty">Por el momento no hay ofertas laborales.</p>
                <?php endif; ?>
                <?php if ($totalPaginas > 1): ?>
                    <?php include dirname(__DIR__, 3) . '/includes/public/pagination.php'; ?>
                <?php endif; ?>

                <div class="opl-list">
                    <?php foreach ($ofertasPaginadas as $oferta): ?>
                        <?php renderOfertaCard($oferta, $basePath); ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <?php include dirname(__DIR__, 3) . '/includes/public/pagination.php'; ?>
                <?php endif; ?>

                <div class="opl-cta">
                    <p class="opl-cta-text">¿Eres empresa y deseas publicar empleo?</p>

                    <?php renderBotonSecundario([
                        'tag' => 'button',
                        'type' => 'button',
                        'slot' => 'Contáctanos',
                        'bgColor' => '#D60000',
                        'textColor' => '#FFFFFF',
                        'borderColor' => '#D60000',
                        'hoverBgColor' => '#FFFFFF',
                        'hoverTextColor' => '#D60000',
                        'extraClass' => 'opl-cta-button',
                        'id' => 'btnAbrirContactoCta',
                    ]); ?>
                </div>
            </section>
        </div>
    </main>

    <!-- ==================== MODAL DE CONTACTO ==================== -->
    <div id="modalContactoColegio" class="opl-modal-backdrop" aria-hidden="true" role="dialog">
        <div class="opl-modal-dialog">
            <button type="button" class="opl-modal-close" id="btnCerrarContacto" aria-label="Cerrar modal">
                <i class="fas fa-times"></i>
            </button>

            <div class="opl-modal-header">
                <div class="opl-modal-icon-badge">
                    <i class="fas fa-building text-2xl text-[#ED1925]"></i>
                </div>
                <div>
                    <h3 class="opl-modal-title">Publicación de Ofertas Laborales</h3>
                    <p class="opl-modal-subtitle">Ponte en contacto con el colegio para publicar tus vacantes empleos</p>
                </div>
            </div>

            <div class="opl-modal-body">
                <!-- DATOS DE CONTACTO -->
                <div class="opl-contact-section">
                    <div class="opl-section-divider">
                        <div class="opl-divider-line"></div>
                        <span class="opl-divider-text">Datos de contacto</span>
                        <div class="opl-divider-line"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 my-4">
                        <?php if (!empty($datos_colegio['razon_social'])): ?>
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 border border-gray-100">
                            <i class="fas fa-headset text-2xl text-[#201E1F]"></i>
                            <div>
                                <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Secretaría</p>
                                <p class="text-sm font-bold text-[#201E1F]"><?php echo htmlspecialchars($datos_colegio['razon_social']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($datos_colegio['telefono'])): ?>
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 border border-gray-100">
                            <i class="fas fa-phone-alt text-2xl text-[#201E1F]"></i>
                            <div>
                                <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Teléfono</p>
                                <p class="text-sm font-bold text-[#201E1F]"><?php echo htmlspecialchars($datos_colegio['telefono']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($datos_colegio['email'])): ?>
                        <a href="mailto:<?php echo htmlspecialchars($datos_colegio['email']); ?>" class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 border border-gray-100 hover:border-[#ED1925] transition group">
                            <i class="fas fa-envelope text-2xl text-[#201E1F] group-hover:text-[#ED1925] transition-colors"></i>
                            <div class="min-w-0">
                                <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Correo Electrónico</p>
                                <p class="text-sm font-bold text-[#201E1F] group-hover:text-[#ED1925] break-all transition-colors"><?php echo htmlspecialchars($datos_colegio['email']); ?></p>
                            </div>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($datos_colegio['celular'])): 
                            $celular_limpio = preg_replace('/[^0-9]/', '', $datos_colegio['celular']);
                            $url_whatsapp = "https://wa.me/{$celular_limpio}?text=Hola,%20somos%20una%20empresa%20y%20deseamos%20publicar%20una%20oferta%20laboral.";
                        ?>
                        <a href="<?php echo htmlspecialchars($url_whatsapp); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 p-3 rounded-xl bg-green-50 border border-green-200 hover:bg-green-100 transition group">
                            <i class="fab fa-whatsapp text-3xl text-[#25D366] group-hover:scale-110 transition-transform"></i>
                            <div>
                                <p class="text-xs text-green-700 font-semibold uppercase tracking-wider">WhatsApp</p>
                                <p class="text-sm font-bold text-[#201E1F] group-hover:text-[#25D366] transition-colors">+51 <?php echo htmlspecialchars($datos_colegio['celular']); ?></p>
                            </div>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- UBÍCANOS -->
                <div class="opl-contact-section mt-6">
                    <div class="opl-section-divider">
                        <div class="opl-divider-line"></div>
                        <span class="opl-divider-text">Ubícanos</span>
                        <div class="opl-divider-line"></div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center my-4">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-map-marker-alt text-xl text-[#ED1925] flex-shrink-0 mt-1"></i>
                            <div>
                                <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider">Dirección</p>
                                <p class="text-sm text-gray-800 font-medium mt-1">
                                    <?php echo htmlspecialchars($datos_colegio['direccion']); ?>
                                </p>
                            </div>
                        </div>

                        <div class="rounded-xl overflow-hidden border border-gray-200 shadow-sm h-40 relative">
                            <iframe 
                                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.9766619887464!2d-79.83944609999999!3d-6.772694599999999!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x904cef28402981a7%3A0xe1e78d679b4d5d64!2sColegio%20de%20Periodistas%20de%20Lambayeque!5e0!3m2!1ses!2spe!4v1776038032859!5m2!1ses!2spe" 
                                class="w-full h-full" 
                                style="border:0;" 
                                allowfullscreen="" 
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade">
                            </iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

    <script src="<?= $basePath ?>/portal-public/comunidad_formacion/OportunidadesBeneficios/js/oportunidad_laboral.js?v=<?= time(); ?>"></script>
</body>

</html>
