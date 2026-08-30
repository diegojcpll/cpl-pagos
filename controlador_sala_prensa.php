<?php
/**
 * controlador_sala_prensa.php
 * Controlador centralizado para las páginas de Sala de Prensa y Multimedia.
 * Actualmente está siendo llamado en notas.php y opinion_colegiado.php, pero se puede extender a otras páginas de esta sección.
 * Contiene funciones de acceso a datos (queries a la BD) que consumen
 * las páginas del portal público.
 *
 * IDs de tipo_contenido:
 *   1  = Noticias (Notas de Prensa)
 *   2  = Comunicados Oficiales
 *   3  = Eventos (Galería de Fotos)
 *   4  = Boletines
 *   13 = Pronunciamientos Oficiales
 *   14 = Videos Institucionales
 *   20 = Opinión del colegiado
 */

require_once __DIR__ . '/core/db.php';

// =====================================================================
//  CONSTANTES DE TIPO DE CONTENIDO
// =====================================================================
define('TC_NOTICIAS',          1);
define('TC_COMUNICADOS',       2);
define('TC_EVENTOS',           3);
define('TC_BOLETINES',         4);
define('TC_PRONUNCIAMIENTOS', 13);
define('TC_VIDEOS',           14);
define('TC_OPINION_COLEGIADO', 20);
// =====================================================================
//  HELPERS
// =====================================================================

/**
 * Genera URL de paginación manteniendo los filtros actuales.
 */
function buildPageUrl($pagina, $anio, $filtro)
{
    $params = ['pagina' => $pagina, 'anio' => $anio];
    if (!empty($filtro)) {
        $params['filtro'] = $filtro;
    }
    return '?' . http_build_query($params);
}

/**
 * Convierte DATETIME de MySQL (2026-04-16 00:00:00) a "16 abr 2026".
 */
function formatearFecha($fecha)
{
    if (empty($fecha)) return '';
    $meses = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    $ts = strtotime($fecha);
    if ($ts === false) return $fecha;
    return date('d', $ts) . ' ' . $meses[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

// =====================================================================
//  FUNCIONES DE CONSULTA
// =====================================================================

/**
 * Obtener publicaciones paginadas por tipo de contenido con filtros.
 *
 * @param int    $tcId         ID de tipo_contenido
 * @param int    $anio         Año de publicación (0 = todos los años)
 * @param int    $etiquetaId   ID de etiqueta para filtrar (0 = todas)
 * @param int    $pagina       Página actual
 * @param int    $porPagina    Items por página
 * @param string $defaultThumb Ruta de imagen por defecto si no tiene multimedia
 * @return array ['items'=>[...], 'total'=>int, 'totalPaginas'=>int, 'paginaActual'=>int]
 */
function obtenerPublicaciones($tcId, $anio, $etiquetaId, $pagina, $porPagina, $defaultThumb = '')
{
    global $pdo;

    // ---- WHERE dinámico ----
    $where  = "p.pub_tc_id = :tcId AND p.pub_estado = 'publicado'";
    $params = ['tcId' => $tcId];

    if ($anio > 0) {
        $where .= " AND YEAR(COALESCE(p.pub_fecha_pub, p.pub_created_at)) = :anio";
        $params['anio'] = $anio;
    }

    if ($etiquetaId > 0) {
        $where .= " AND EXISTS (SELECT 1 FROM publicacion_etiqueta pe
                                 WHERE pe.pe_pub_id = p.pub_id AND pe.pe_eti_id = :etiId)";
        $params['etiId'] = $etiquetaId;
    }

    // ---- Conteo ----
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM publicacion p WHERE $where");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina       = min(max(1, $pagina), $totalPaginas);
    $offset       = ($pagina - 1) * $porPagina;

    // ---- Query principal ----
    $sql = "SELECT p.pub_id, p.pub_titulo, p.pub_extracto, p.pub_contenido,
                   p.pub_fecha_pub, p.pub_created_at,
                   (SELECT med_ruta FROM multimedia
                     WHERE med_id IN (SELECT pm_med_id FROM publicacion_multimedia WHERE pm_pub_id = p.pub_id)
                     AND med_tipo = 'img'
                     ORDER BY med_id LIMIT 1) AS thumbnail_ruta,
                   (SELECT med_ruta FROM multimedia
                     WHERE med_id IN (SELECT pm_med_id FROM publicacion_multimedia WHERE pm_pub_id = p.pub_id)
                     AND med_tipo = 'doc'
                     ORDER BY med_id LIMIT 1) AS doc_ruta,
                   (SELECT med_ruta FROM multimedia
                     WHERE med_id IN (SELECT pm_med_id FROM publicacion_multimedia WHERE pm_pub_id = p.pub_id)
                     AND med_tipo = 'vid'
                     ORDER BY med_id LIMIT 1) AS video_ruta,
                   (SELECT pcv.pcv_valor FROM publicacion_campo_valor pcv 
                     INNER JOIN tipo_campo tc ON tc.tcam_id = pcv.pcv_tcam_id 
                     WHERE pcv.pcv_pub_id = p.pub_id AND LOWER(tc.tcam_nombre) LIKE '%url del video%' 
                     LIMIT 1) AS video_url_campo
            FROM publicacion p
            WHERE $where
            ORDER BY COALESCE(p.pub_fecha_pub, p.pub_created_at) DESC
            LIMIT $offset, $porPagina";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // ---- Formatear resultados ----
    $items = [];
    foreach ($rows as $row) {
        $fecha = $row['pub_fecha_pub'] ?? $row['pub_created_at'];
        $thumb = !empty($row['thumbnail_ruta']) ? $row['thumbnail_ruta'] : $defaultThumb;
        $videoRuta = !empty($row['video_ruta']) ? $row['video_ruta'] : ($row['video_url_campo'] ?? '');

        $items[] = [
            'id'           => (int) $row['pub_id'],
            'titulo'       => $row['pub_titulo'],
            'descripcion'  => $row['pub_extracto'] ?? '',
            'fecha'        => formatearFecha($fecha),
            'thumbnail'    => $thumb,
            'pdf_url'      => $row['doc_ruta'] ?? '',
            //'download_url' => $row['doc_ruta'] ?? '',
            'download_url' => !empty($videoRuta) ? $videoRuta : (!empty($row['doc_ruta']) ? $row['doc_ruta'] : $thumb),
            'video_url'    => $videoRuta,
        ];
    }

    return [
        'items'        => $items,
        'total'        => $total,
        'totalPaginas' => $totalPaginas,
        'paginaActual' => $pagina,
    ];
}

/**
 * Obtener los años que tienen publicaciones para un tipo de contenido.
 * Devuelve array de enteros en orden descendente.
 */
function obtenerAniosDisponibles($tcId)
{
    global $pdo;

    $sql = "SELECT DISTINCT YEAR(COALESCE(pub_fecha_pub, pub_created_at)) AS anio
            FROM publicacion
            WHERE pub_tc_id = :tcId AND pub_estado = 'publicado'
            ORDER BY anio DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['tcId' => $tcId]);
    $anios = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($anios)) {
        return [(int) date('Y')];
    }

    return array_map('intval', $anios);
}

/**
 * Obtener etiquetas usadas en publicaciones de un tipo dado.
 * Devuelve array asociativo: ['' => 'Todos', '3' => 'CPL', ...]
 * Las claves son eti_id (string) para usar como valor en <select>.
 */
function obtenerEtiquetasPorTipo($tcId)
{
    global $pdo;

    $sql = "SELECT DISTINCT e.eti_id, e.eti_nombre
            FROM etiqueta e
            INNER JOIN publicacion_etiqueta pe ON pe.pe_eti_id = e.eti_id
            INNER JOIN publicacion p ON p.pub_id = pe.pe_pub_id
            WHERE p.pub_tc_id = :tcId AND p.pub_estado = 'publicado'
            ORDER BY e.eti_nombre";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['tcId' => $tcId]);
    $rows = $stmt->fetchAll();

    $categorias = ['' => 'Todos'];
    foreach ($rows as $row) {
        $categorias[(string) $row['eti_id']] = $row['eti_nombre'];
    }

    return $categorias;
}

/**
 * Obtener toda la multimedia asociada a una publicación.
 */
function obtenerMultimedia($pubId)
{
    global $pdo;

    $sql = "SELECT m.med_id, m.med_nombre, m.med_tipo, m.med_mime, m.med_ruta
            FROM multimedia m
            INNER JOIN publicacion_multimedia pm ON pm.pm_med_id = m.med_id
            WHERE pm.pm_pub_id = :pubId
            ORDER BY m.med_tipo, m.med_id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['pubId' => $pubId]);
    return $stmt->fetchAll();
}

/**
 * Obtener publicaciones CON toda su galería multimedia (para galeria_fotos).
 * Añade 'galeria_fotos' y 'galeria_videos' a cada item.
 */
function obtenerPublicacionesConGaleria($tcId, $anio, $etiquetaId, $pagina, $porPagina, $defaultThumb = '')
{
    $resultado = obtenerPublicaciones($tcId, $anio, $etiquetaId, $pagina, $porPagina, $defaultThumb);

    foreach ($resultado['items'] as &$item) {
        $multimedia = obtenerMultimedia($item['id']);

        $item['galeria_fotos']  = [];
        $item['galeria_videos'] = [];

        foreach ($multimedia as $med) {
            if ($med['med_tipo'] === 'img') {
                $item['galeria_fotos'][] = $med['med_ruta'];
            } elseif ($med['med_tipo'] === 'vid') {
                $item['galeria_videos'][] = [
                    'src'    => $med['med_ruta'],
                    'poster' => $item['thumbnail'],
                ];
            }
        }

        // Si no hay imágenes, usar thumbnail como galería
        if (empty($item['galeria_fotos']) && !empty($item['thumbnail'])) {
            $item['galeria_fotos'][] = $item['thumbnail'];
        }
    }
    unset($item);

    return $resultado;
}

/**
 * Obtener publicaciones de boletines CON todos sus archivos multimedia
 * (imágenes + documentos PDF) para permitir descarga en ZIP.
 * Añade 'archivos_img' y 'archivos_doc' a cada item.
 */
function obtenerPublicacionesConMultimediaBoletin($tcId, $anio, $etiquetaId, $pagina, $porPagina, $defaultThumb = '')
{
    $resultado = obtenerPublicaciones($tcId, $anio, $etiquetaId, $pagina, $porPagina, $defaultThumb);

    foreach ($resultado['items'] as &$item) {
        $multimedia = obtenerMultimedia($item['id']);

        $item['archivos_img'] = [];
        $item['archivos_doc'] = [];

        foreach ($multimedia as $med) {
            if ($med['med_tipo'] === 'img') {
                $item['archivos_img'][] = [
                    'ruta'   => $med['med_ruta'],
                    'nombre' => $med['med_nombre'],
                ];
            } elseif ($med['med_tipo'] === 'doc') {
                $item['archivos_doc'][] = [
                    'ruta'   => $med['med_ruta'],
                    'nombre' => $med['med_nombre'],
                ];
            }
        }

        // Si no hay imágenes, usar thumbnail como referencia visual
        if (empty($item['archivos_img']) && !empty($item['thumbnail'])) {
            $item['archivos_img'][] = [
                'ruta'   => $item['thumbnail'],
                'nombre' => 'thumbnail',
            ];
        }
    }
    unset($item);

    return $resultado;
}
