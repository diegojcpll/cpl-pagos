<?php
/**
 * buscar.php - Portal Público CPL
 * Muestra los resultados de búsqueda de páginas (páginas del sitemap y publicaciones).
 */

require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../config/routes.php';

$pdo = DB::connect();

$buscar = isset($_GET['buscar']) ? trim((string)$_GET['buscar']) : '';
$pageTitle = 'Resultados para "' . $buscar . '"';
$pageDescription = 'Resultados de búsqueda en el Colegio de Periodistas del Perú - Lambayeque';

// Formateador de fecha en español (ej. mayo 22, 2026)
function formatearFechaCastellano(?string $fecha): string {
    if (empty($fecha)) {
        return '';
    }
    $time = strtotime($fecha);
    if ($time === false) {
        return $fecha;
    }
    
    $meses = [
        1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
    ];
    
    $dia = date('j', $time);
    $mes = $meses[(int)date('n', $time)];
    $anio = date('Y', $time);
    
    return "$mes $dia, $anio";
}

// Resolver la URL pública de la publicación según su tipo de contenido
function resolverEnlacePublicacion($pub_id, $pub_tc_id, $basePath): array {
    switch ((int)$pub_tc_id) {
        case 1: // Noticias / Notas de Prensa
            return [
                'url' => $basePath . '/portal-public/prensa_multimedia/nota_detalle.php',
                'post' => ['id' => (int) $pub_id, 'tipo' => 'notas'],
            ];
        case 20: // Opinión del colegiado
            return [
                'url' => $basePath . '/portal-public/prensa_multimedia/nota_detalle.php',
                'post' => ['id' => (int) $pub_id, 'tipo' => 'opinion'],
            ];
        case 7: // Reconocimientos
            return [
                'url' => $basePath . '/portal-public/home/nota_reconocimiento.php',
                'post' => ['id' => (int) $pub_id],
            ];
        case 2: // Comunicados
            return ['url' => $basePath . '/portal-public/prensa_multimedia/comunicados.php', 'post' => []];
        case 3: // Eventos
            return ['url' => $basePath . '/portal-public/prensa_multimedia/galeria_fotos.php', 'post' => []];
        case 4: // Boletines
            return ['url' => $basePath . '/portal-public/prensa_multimedia/boletines.php', 'post' => []];
        case 5: // Convenios
            return ['url' => $basePath . '/portal-public/comunidad_formacion/OportunidadesBeneficios/conveniosInstitucionales.php', 'post' => []];
        case 6: // Cursos
            return ['url' => $basePath . '/portal-public/comunidad_formacion/AgendaEventos/cursos.php', 'post' => []];
        case 8: // Historia
            return ['url' => $basePath . '/portal-public/institucional/historia/ambiente.php', 'post' => []];
        case 9: // Misión, Visión, Valores
            return ['url' => $basePath . '/portal-public/institucional/mision/ambiente.php', 'post' => []];
        case 10: // Junta Directiva
            return ['url' => $basePath . '/portal-public/institucional/directiva/ambiente.php', 'post' => []];
        case 11: // Galería de Decanos
            return ['url' => $basePath . '/portal-public/institucional/decanos/ambiente.php', 'post' => []];
        case 12: // Organigrama
            return ['url' => $basePath . '/portal-public/institucional/organigrama/ambiente.php', 'post' => []];
        case 13: // Pronunciamientos
            return ['url' => $basePath . '/portal-public/prensa_multimedia/Pronunciamientos.php', 'post' => []];
        case 14: // Videos
            return ['url' => $basePath . '/portal-public/prensa_multimedia/videos_institucionales.php', 'post' => []];
        case 21: // Simbología
            return ['url' => $basePath . '/portal-public/institucional/simbologia/ambiente.php', 'post' => []];
        default:
            return ['url' => $basePath . '/', 'post' => []];
    }
}

// Resolver archivos de multimedia (imagen/documento)
function resolverUrlMultimedia($basePath, $ruta): string {
    $ruta = trim((string)$ruta);
    if ($ruta === '') {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $ruta)) {
        return $ruta;
    }
    $ruta = str_replace('\\', '/', $ruta);
    if (strpos($ruta, 'uploads/') === 0 || strpos($ruta, 'assets/') === 0 || strpos($ruta, 'portal-public/') === 0) {
        return rtrim($basePath, '/') . '/' . ltrim($ruta, '/');
    }
    return rtrim($basePath, '/') . '/uploads/multimedia/' . ltrim($ruta, '/');
}

// Función para eliminar acentos de un string (normalización para búsqueda)
function quitarAcentos(string $str): string {
    $str = mb_strtolower($str, 'UTF-8');
    $dict = [
        'á'=>'a', 'é'=>'e', 'í'=>'i', 'ó'=>'o', 'ú'=>'u', 'ü'=>'u',
        'à'=>'a', 'è'=>'e', 'ì'=>'i', 'ò'=>'o', 'ù'=>'u',
        'â'=>'a', 'ê'=>'e', 'î'=>'i', 'ô'=>'o', 'û'=>'u',
        'ã'=>'a', 'õ'=>'o', 'ä'=>'a', 'ë'=>'e', 'ï'=>'i',
        'ö'=>'o', 'ÿ'=>'y', 'ñ'=>'n', 'Ñ'=>'n'
    ];
    return strtr($str, $dict);
}

// Lógica de búsqueda
$allResults = [];

if ($buscar !== '') {
    // Dividir los términos de búsqueda en palabras clave
    $keywords = array_filter(explode(' ', preg_replace('/\s+/', ' ', $buscar)));
    $filtered_keywords = [];
    foreach ($keywords as $kw) {
        if (mb_strlen($kw, 'UTF-8') > 2) {
            $filtered_keywords[] = $kw;
        }
    }
    if (empty($filtered_keywords)) {
        $filtered_keywords = $keywords;
    }

    // Helper para verificar si un string contiene todas las palabras clave (búsqueda por similitud)
    $matchesKeywords = function($text) use ($filtered_keywords) {
        $textNormalized = quitarAcentos($text);
        foreach ($filtered_keywords as $kw) {
            $kwNormalized = quitarAcentos($kw);
            if (mb_strpos($textNormalized, $kwNormalized) === false) {
                return false;
            }
        }
        return true;
    };

    // 1. Buscar en el Sitemap (Páginas Estáticas/Estructura del Menú)
    foreach ($SITEMAP as $key => $item) {
        if (isset($item['label']) && isset($item['url']) && $item['url'] !== '#') {
            if ($matchesKeywords($item['label'])) {
                $allResults[] = [
                    'titulo' => $item['label'],
                    'url' => $item['url'],
                    'post' => [],
                    'fecha' => null,
                    'autor' => 'CPL Lambayeque',
                    'tipo' => 'Página Institucional'
                ];
            }
        }
        
        if (isset($item['sub'])) {
            foreach ($item['sub'] as $subKey => $subItem) {
                if (isset($subItem['pages'])) {
                    foreach ($subItem['pages'] as $pageKey => $pageItem) {
                        if (isset($pageItem['label']) && isset($pageItem['url'])) {
                            if ($matchesKeywords($pageItem['label'])) {
                                $allResults[] = [
                                    'titulo' => $pageItem['label'],
                                    'url' => $pageItem['url'],
                                    'post' => [],
                                    'fecha' => null,
                                    'autor' => 'CPL Lambayeque',
                                    'tipo' => 'Página Institucional'
                                ];
                            }
                        }
                    }
                }
                
                if (isset($subItem['label']) && isset($subItem['url']) && $subItem['url'] !== '#') {
                    if ($matchesKeywords($subItem['label'])) {
                        $alreadyAdded = false;
                        foreach ($allResults as $res) {
                            if ($res['url'] === $subItem['url']) {
                                $alreadyAdded = true;
                                break;
                            }
                        }
                        if (!$alreadyAdded) {
                            $allResults[] = [
                                'titulo' => $subItem['label'],
                                'url' => $subItem['url'],
                                'post' => [],
                                'fecha' => null,
                                'autor' => 'CPL Lambayeque',
                                'tipo' => 'Página Institucional'
                            ];
                        }
                    }
                }
            }
        }
    }
    
    // 2. Buscar en la Base de Datos (Publicaciones de Contenido de Páginas)
    try {
        $dbWhere = "p.pub_estado = 'publicado' AND p.pub_publico = 1";
        $dbParams = [];
        
        if (!empty($filtered_keywords)) {
            $kwClauses = [];
            $i = 0;
            foreach ($filtered_keywords as $kw) {
                $paramTitle = "buscar_titulo_" . $i;
                $paramContent = "buscar_contenido_" . $i;
                $paramExtract = "buscar_extracto_" . $i;
                
                $kwClauses[] = "(p.pub_titulo LIKE :$paramTitle OR p.pub_contenido LIKE :$paramContent OR p.pub_extracto LIKE :$paramExtract)";
                
                $dbParams[$paramTitle] = '%' . $kw . '%';
                $dbParams[$paramContent] = '%' . $kw . '%';
                $dbParams[$paramExtract] = '%' . $kw . '%';
                $i++;
            }
            $dbWhere .= " AND (" . implode(" AND ", $kwClauses) . ")";
        }

        $sql = "SELECT 
                    p.pub_id,
                    p.pub_tc_id,
                    p.pub_titulo,
                    p.pub_extracto,
                    p.pub_fecha_pub,
                    p.pub_created_at,
                    tc.tc_nombre AS tipo_contenido_nombre,
                    CONCAT(COALESCE(per.per_nombres, ''), ' ', COALESCE(per.per_ape_paterno, ''), ' ', COALESCE(per.per_ape_materno, '')) AS autor_nombre,
                    (SELECT m.med_ruta FROM publicacion_multimedia pm
                     INNER JOIN multimedia m ON m.med_id = pm.pm_med_id
                     WHERE pm.pm_pub_id = p.pub_id AND (m.med_tipo = 'doc' OR m.med_tipo = 'img')
                     ORDER BY m.med_tipo = 'doc' DESC, m.med_id ASC LIMIT 1) AS archivo_adjunto
                FROM publicacion p
                INNER JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
                LEFT JOIN usuario u ON u.usu_id = p.pub_autor_id
                LEFT JOIN PERSONA per ON per.per_id = u.per_id
                WHERE $dbWhere
                ORDER BY COALESCE(p.pub_fecha_pub, p.pub_created_at) DESC";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute($dbParams);
        $dbRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($dbRows as $row) {
            $fecha = $row['pub_fecha_pub'] ?? $row['pub_created_at'];
            $enlace = resolverEnlacePublicacion($row['pub_id'], $row['pub_tc_id'], $basePath);
            $url = $enlace['url'];
            $postData = $enlace['post'];
            
            // Si es Comunicado, Boletín o Pronunciamiento y posee archivo PDF/adjunto, abrirlo directamente
            if (!empty($row['archivo_adjunto']) && in_array((int)$row['pub_tc_id'], [2, 4, 13])) {
                $url = resolverUrlMultimedia($basePath, $row['archivo_adjunto']);
                $postData = [];
            }
            
            // Evitar duplicados de títulos idénticos que ya están en el sitemap
            $alreadyAdded = false;
            foreach ($allResults as $res) {
                if ($res['url'] === $url && json_encode($res['post'] ?? []) === json_encode($postData)) {
                    $alreadyAdded = true;
                    break;
                }
            }
            
            if (!$alreadyAdded) {
                $allResults[] = [
                    'titulo' => $row['pub_titulo'],
                    'url' => $url,
                    'post' => $postData,
                    'fecha' => $fecha,
                    'autor' => trim($row['autor_nombre']) !== '' ? trim($row['autor_nombre']) : 'Nectario Vega Salinas',
                    'tipo' => $row['tipo_contenido_nombre']
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Error en búsqueda: " . $e->getMessage());
    }
}

// Paginación
$itemsPorPagina = 9;
$totalResults = count($allResults);
$totalPaginas = max(1, (int)ceil($totalResults / $itemsPorPagina));
$paginaActual = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$paginaActual = min($paginaActual, $totalPaginas);
$offset = ($paginaActual - 1) * $itemsPorPagina;
$resultsPage = array_slice($allResults, $offset, $itemsPorPagina);

?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../includes/public/head.php'; ?>
<style>
    .search-card {
        background-color: #FFFFFF;
        padding: 40px 30px;
        border-radius: 4px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        border: 1px solid #F0F0F0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 180px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .search-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 24px rgba(0, 0, 0, 0.08);
    }
    .search-card__title {
        font-size: 18px;
        font-weight: 800;
        color: #B80201;
        line-height: 1.4;
        text-transform: uppercase;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .search-card__title a:hover {
        color: #B80201;
    }
    .search-card__title form {
        margin: 0;
    }
    .search-card__title button {
        appearance: none;
        background: none;
        border: 0;
        padding: 0;
        margin: 0;
        color: inherit;
        font: inherit;
        text-align: left;
        text-transform: inherit;
        cursor: pointer;
    }
    .search-card__title button:hover {
        color: #B80201;
    }
    .search-card__meta {
        font-size: 12px;
        color: #8E8E8E;
        font-weight: 500;
        margin-top: 15px;
    }
</style>
<body>

    <!-- ==================== HEADER ==================== -->
    <?php include __DIR__ . '/../includes/public/header.php'; ?>

    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="container mx-auto py-8 px-4 md:px-12 min-h-screen" id="mainContent">

        <!-- TÍTULO DE RESULTADOS Y BREADCRUMBS -->
        <div class="text-center py-8 mb-6">
            <h1 class="text-3xl md:text-4xl font-extrabold text-[#B80201] mb-2">
                Resultados para "<?php echo htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8'); ?>"
            </h1>
            <nav class="flex justify-center items-center text-[13px] text-gray-500 gap-1.5" aria-label="Breadcrumb">
                <a href="<?php echo BASE_PATH; ?>/" class="hover:text-[#B80201] transition-colors">Inicio</a>
                <span class="text-gray-300">/</span>
                <span class="text-gray-400">Resultados para "<?php echo htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8'); ?>"</span>
            </nav>
        </div>

        <hr class="border-gray-200 mb-10">

        <!-- REJILLA DE RESULTADOS -->
        <?php if (empty($resultsPage)): ?>
            <div class="text-center py-16 bg-gray-50 rounded-xl border border-dashed border-gray-200">
                <i class="fa-regular fa-folder-open text-4xl text-gray-300 mb-4 block"></i>
                <p class="text-gray-500 text-lg">No se encontraron resultados para la búsqueda.</p>
                <p class="text-gray-400 text-sm mt-1">Prueba con palabras clave diferentes o verifica la ortografía.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-12">
                <?php foreach ($resultsPage as $item): ?>
                    <?php
                    $meta = [];
                    /*if (!empty($item['autor'])) {
                        $meta[] = "Por " . $item['autor'];
                    }*/
                    if (!empty($item['fecha'])) {
                        $meta[] = formatearFechaCastellano($item['fecha']);
                    }
                    $metaStr = implode(' • ', $meta);
                    ?>
                    <div class="search-card">
                        <h2 class="search-card__title">
                            <?php if (!empty($item['post']) && is_array($item['post'])): ?>
                                <form method="post" action="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php foreach ($item['post'] as $postName => $postValue): ?>
                                        <input type="hidden" name="<?php echo htmlspecialchars((string) $postName, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars((string) $postValue, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php endforeach; ?>
                                    <button type="submit">
                                        <?php echo htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8'); ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            <?php endif; ?>
                        </h2>
                        <div class="search-card__meta">
                            <?php echo htmlspecialchars($metaStr, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- PAGINACIÓN -->
            <?php if ($totalPaginas > 1): ?>
                <div class="flex justify-center items-center gap-2 mt-8">
                    <?php if ($paginaActual > 1): ?>
                        <a href="?buscar=<?php echo urlencode($buscar); ?>&pagina=<?php echo $paginaActual - 1; ?>" class="px-4 py-2 bg-white border border-gray-200 rounded-lg text-sm hover:border-[#B80201] transition-colors">
                            Anterior
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                        <a href="?buscar=<?php echo urlencode($buscar); ?>&pagina=<?php echo $i; ?>" class="px-4 py-2 border rounded-lg text-sm transition-colors <?php echo $i === $paginaActual ? 'bg-[#B80201] text-white border-[#B80201]' : 'bg-white text-gray-700 border-gray-200 hover:border-[#B80201]'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($paginaActual < $totalPaginas): ?>
                        <a href="?buscar=<?php echo urlencode($buscar); ?>&pagina=<?php echo $paginaActual + 1; ?>" class="px-4 py-2 bg-white border border-gray-200 rounded-lg text-sm hover:border-[#B80201] transition-colors">
                            Siguiente
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include __DIR__ . '/../includes/public/footer.php'; ?>

</body>
</html>
