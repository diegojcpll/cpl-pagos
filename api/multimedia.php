<?php
// portal-admin/api/multimedia.php
// Acciones: listar | subir | vincular | desvincular | eliminar | eliminar_multiple

// Aumentar límites de PHP para subida de archivos grandes (videos)
@ini_set('upload_max_filesize', '5120M');
@ini_set('post_max_size', '5120M');
@ini_set('max_execution_time', '2700');
@ini_set('max_input_time', '2700');
@ini_set('memory_limit', '512M');

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/db.php';
header('Content-Type: application/json; charset=utf-8');

// requireLogin() redirige (Location: ...) a quien no tiene sesión — para un
// endpoint AJAX eso solo rompe el fetch() del cliente con un JSON inválido
// (recibe la página de login en HTML en vez de un error legible). Se usa
// isLoggedIn() en su lugar para devolver un 401 limpio, mismo patrón ya
// usado en api/comisiones.php y api/documentos.php.
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
    exit;
}

define('MAX_SIZE', 1024 * 1024 * 1024); // Límite de 1024 MB (1 GB) para multimedia

$action = $_REQUEST['action'] ?? '';
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

try {
    $pdo = DB::connect();

    if ($action === 'listar' && !hasPermission('multimedia', 'view')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para ver multimedia']);
        exit;
    }

    if (in_array($action, ['eliminar', 'eliminar_multiple'], true) && !hasPermission('multimedia', 'delete')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para eliminar archivos']);
        exit;
    }

    if ($action === 'subir' && !hasPermission('multimedia', 'create')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para subir archivos multimedia']);
        exit;
    }

    if (in_array($action, ['vincular', 'desvincular'], true) && !hasPermission('multimedia', 'edit')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para editar multimedia']);
        exit;
    }

    switch ($action) {

        // ── listar ────────────────────────────────────────
        case 'listar':
            $where  = ['1=1'];
            $params = [];
            if (!empty($_GET['tipo'])) { $where[] = 'm.med_tipo = ?'; $params[] = $_GET['tipo']; }
            if (!empty($_GET['q']))    { $where[] = 'm.med_nombre LIKE ?'; $params[] = '%'.$_GET['q'].'%'; }

            if (!empty($_GET['etiqueta'])) {
                $where[] = 'm.med_id IN (
                    SELECT pm.pm_med_id FROM publicacion_multimedia pm
                    JOIN publicacion_etiqueta pe ON pe.pe_pub_id = pm.pm_pub_id
                    JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
                    WHERE e.eti_nombre = ?
                )';
                $params[] = $_GET['etiqueta'];
            }

            $stmt = $pdo->prepare("
                SELECT
                    m.*,
                    COUNT(DISTINCT pm.pm_pub_id) AS usado_en
                FROM multimedia m
                LEFT JOIN publicacion_multimedia pm ON pm.pm_med_id = m.med_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY m.med_id
                ORDER BY m.med_created_at DESC
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($rows)) {
                $ids = array_column($rows, 'med_id');
                $placeholders = implode(',', array_fill(0, count($ids), '?'));

                $tagsStmt = $pdo->prepare("\n                    SELECT DISTINCT pm.pm_med_id, e.eti_id, e.eti_nombre\n                    FROM publicacion_multimedia pm\n                    JOIN publicacion_etiqueta pe ON pe.pe_pub_id = pm.pm_pub_id\n                    JOIN etiqueta e ON e.eti_id = pe.pe_eti_id\n                    WHERE pm.pm_med_id IN ($placeholders)\n                    ORDER BY pm.pm_med_id, e.eti_nombre\n                ");
                $tagsStmt->execute($ids);
                $tags = $tagsStmt->fetchAll(PDO::FETCH_ASSOC);

                $pubsStmt = $pdo->prepare("\n                    SELECT pm.pm_med_id, p.pub_id, p.pub_titulo\n                    FROM publicacion_multimedia pm\n                    JOIN publicacion p ON p.pub_id = pm.pm_pub_id\n                    WHERE pm.pm_med_id IN ($placeholders)\n                    ORDER BY pm.pm_med_id, p.pub_titulo\n                ");
                $pubsStmt->execute($ids);
                $publicaciones = $pubsStmt->fetchAll(PDO::FETCH_ASSOC);

                $tagsByMedia = [];
                foreach ($tags as $tag) {
                    $tagsByMedia[$tag['pm_med_id']][] = [
                        'eti_id' => $tag['eti_id'],
                        'eti_nombre' => $tag['eti_nombre'],
                    ];
                }

                $pubsByMedia = [];
                foreach ($publicaciones as $pub) {
                    $pubsByMedia[$pub['pm_med_id']][] = [
                        'pub_id' => $pub['pub_id'],
                        'pub_titulo' => $pub['pub_titulo'],
                    ];
                }

                foreach ($rows as &$row) {
                    $row['etiquetas'] = $tagsByMedia[$row['med_id']] ?? [];
                    $row['publicaciones'] = $pubsByMedia[$row['med_id']] ?? [];
                }
                unset($row);
            }

            echo json_encode(['ok' => true, 'data' => $rows]);
            break;

        // ── subir ─────────────────────────────────────────
        case 'subir':
            // Si la petición enviada superó el post_max_size del servidor cPanel, PHP vacía $_POST y $_FILES automáticamente
            if (empty($_FILES) && empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
                $maxUpload = ini_get('upload_max_filesize');
                $maxPost = ini_get('post_max_size');
                echo json_encode([
                    'ok' => false,
                    'msg' => "El vídeo supera el límite de peso configurado en el servidor cPanel (Límite actual: {$maxUpload}). Por favor suba el archivo .user.ini a la carpeta api/ o configure MultiPHP INI Editor en cPanel."
                ]);
                break;
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_FILES) && empty($_POST) && isset($_SERVER['CONTENT_LENGTH'])) {
                $maxPost = ini_get('post_max_size');
                $maxUpload = ini_get('upload_max_filesize');
                echo json_encode([
                    'ok' => false,
                    'msg' => "El archivo supera el límite de peso del php.ini local (upload_max_filesize={$maxUpload}, post_max_size={$maxPost})."
                ]);
                break;
            }

            if (empty($_FILES['archivo'])) {
                echo json_encode(['ok' => false, 'msg' => 'No se recibió archivo']); break;
            }
            $file   = $_FILES['archivo'];
            $pub_id = !empty($_POST['pub_id']) ? (int)$_POST['pub_id'] : null;

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $uploadErrors = [
                    UPLOAD_ERR_INI_SIZE   => 'El vídeo supera el límite de peso permitido por el servidor (upload_max_filesize: ' . ini_get('upload_max_filesize') . '). Suba el archivo .user.ini a la carpeta api/.',
                    UPLOAD_ERR_FORM_SIZE  => 'El archivo supera el límite permitido en la petición.',
                    UPLOAD_ERR_PARTIAL    => 'La subida se interrumpió y solo se transfirió una parte.',
                    UPLOAD_ERR_NO_FILE     => 'No se seleccionó ningún archivo.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal en el servidor.',
                    UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en el disco.',
                    UPLOAD_ERR_EXTENSION  => 'Una extensión de PHP detuvo la subida.',
                ];
                $msgError = $uploadErrors[$file['error']] ?? ('Error al subir: código ' . $file['error']);
                echo json_encode(['ok' => false, 'msg' => $msgError]);
                break;
            }
            if ($file['size'] > MAX_SIZE) {
                $limitMB = round(MAX_SIZE / (1024 * 1024));
                echo json_encode(['ok' => false, 'msg' => "El archivo supera el límite de {$limitMB} MB"]); break;
            }

            $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime    = mime_content_type($file['tmp_name']);
            $tipoMap = [
                'jpg'=>'img','jpeg'=>'img','png'=>'img','gif'=>'img','webp'=>'img',
                'mp4'=>'vid','mov'=>'vid','avi'=>'vid','webm'=>'vid',
                'pdf'=>'doc','doc'=>'doc','docx'=>'doc','xls'=>'doc','xlsx'=>'doc',
                'mp3'=>'aud','wav'=>'aud','ogg'=>'aud',
            ];

            // Solo se acepta subir extensiones ya reconocidas (imagen, video,
            // documento o audio). Antes, cualquier extensión no listada caía
            // en el tipo "other" y el archivo se guardaba igual, sin ninguna
            // restricción: cualquiera con sesión activa podía subir un .php,
            // .phtml, .exe, .htaccess, etc. directamente a uploads/multimedia/
            // — un archivo ejecutable ahí es una vía directa de RCE. Ahora se
            // rechaza cualquier extensión fuera de la lista blanca.
            if (!isset($tipoMap[$ext])) {
                echo json_encode(['ok' => false, 'msg' => 'Tipo de archivo no permitido. Solo se aceptan imágenes, videos, documentos (PDF/Word/Excel) o audio.']);
                break;
            }
            $tipo = $tipoMap[$ext];

            // Defensa adicional: el MIME real del archivo (detectado por el
            // servidor, no por el nombre) debe corresponder a la categoría
            // de la extensión — evita que un archivo renombrado con doble
            // extensión (ej. "foto.jpg" que en realidad es un script) pase
            // la validación solo por el nombre.
            $mimePrefijosPermitidos = [
                'img' => ['image/'],
                'vid' => ['video/'],
                'aud' => ['audio/'],
                'doc' => ['application/pdf', 'application/msword', 'application/vnd.', 'text/plain'],
            ];
            $mimeValido = false;
            foreach ($mimePrefijosPermitidos[$tipo] as $prefijo) {
                if (str_starts_with((string) $mime, $prefijo)) {
                    $mimeValido = true;
                    break;
                }
            }
            if (!$mimeValido) {
                echo json_encode(['ok' => false, 'msg' => 'El contenido del archivo no coincide con su extensión.']);
                break;
            }

            $nombreLimpio  = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
            $nombreArchivo = date('Ymd_His') . '_' . $nombreLimpio . '.' . $ext;

            // Los videos van a su propia subcarpeta dentro de uploads/multimedia/
            $subcarpeta = ($tipo === 'vid') ? 'videos_multimedia/' : '';
            if ($subcarpeta && !is_dir(UPLOAD_DIR . $subcarpeta)) {
                mkdir(UPLOAD_DIR . $subcarpeta, 0755, true);
            }

            $rutaFisica = UPLOAD_DIR . $subcarpeta . $nombreArchivo;

            if (!move_uploaded_file($file['tmp_name'], $rutaFisica)) {
                echo json_encode(['ok' => false, 'msg' => 'No se pudo guardar el archivo']); break;
            }

            $pdo->beginTransaction();
            $pdo->prepare("
                INSERT INTO multimedia (med_nombre, med_tipo, med_mime, med_tamanio, med_ruta)
                VALUES (?, ?, ?, ?, ?)
            ")->execute([$file['name'], $tipo, $mime, $file['size'], UPLOAD_URL . $subcarpeta . $nombreArchivo]);

            $med_id = (int)$pdo->lastInsertId();

            if ($pub_id) {
                $pdo->prepare("
                    INSERT IGNORE INTO publicacion_multimedia (pm_pub_id, pm_med_id) VALUES (?, ?)
                ")->execute([$pub_id, $med_id]);
            }
            $pdo->commit();

            echo json_encode([
                'ok'      => true,
                'id'      => $med_id,
                'ruta'    => UPLOAD_URL . $subcarpeta . $nombreArchivo,
                'nombre'  => $file['name'],
                'tipo'    => $tipo,
                'tamanio' => $file['size'],
                'msg'     => 'Archivo subido correctamente'
            ]);
            break;

        // ── vincular ──────────────────────────────────────
        case 'vincular':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $med_id = (int)($input['med_id'] ?? 0);
            $pub_id = (int)($input['pub_id'] ?? 0);
            if (!$med_id || !$pub_id) { echo json_encode(['ok' => false, 'msg' => 'IDs requeridos']); break; }
            $pdo->prepare("INSERT IGNORE INTO publicacion_multimedia (pm_pub_id, pm_med_id) VALUES (?, ?)")
                ->execute([$pub_id, $med_id]);
            echo json_encode(['ok' => true, 'msg' => 'Vinculado correctamente']);
            break;

        // ── desvincular ───────────────────────────────────
        case 'desvincular':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $med_id = (int)($input['med_id'] ?? 0);
            $pub_id = (int)($input['pub_id'] ?? 0);
            if (!$med_id || !$pub_id) { echo json_encode(['ok' => false, 'msg' => 'IDs requeridos']); break; }
            $pdo->prepare("DELETE FROM publicacion_multimedia WHERE pm_pub_id = ? AND pm_med_id = ?")
                ->execute([$pub_id, $med_id]);
            echo json_encode(['ok' => true, 'msg' => 'Desvinculado']);
            break;

        // ── eliminar uno ──────────────────────────────────
        case 'eliminar':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $med_id = (int)($input['med_id'] ?? 0);
            if (!$med_id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            // Verificar si está vinculado a alguna publicación
            $check = $pdo->prepare("SELECT COUNT(*) FROM publicacion_multimedia WHERE pm_med_id = ?");
            $check->execute([$med_id]);
            if ((int)$check->fetchColumn() > 0) {
                echo json_encode([
                    'ok'  => false,
                    'msg' => 'No se puede eliminar: este archivo está vinculado a una o más publicaciones. Elimina primero las publicaciones asociadas.'
                ]);
                break;
            }

            $info = $pdo->prepare("SELECT med_ruta FROM multimedia WHERE med_id = ?");
            $info->execute([$med_id]);
            $ruta = $info->fetchColumn();
            if ($ruta) {
                $rf = str_replace(UPLOAD_URL, UPLOAD_DIR, $ruta);
                if (file_exists($rf)) @unlink($rf);
            }
            $pdo->prepare("DELETE FROM multimedia WHERE med_id = ?")->execute([$med_id]);
            echo json_encode(['ok' => true, 'msg' => 'Archivo eliminado']);
            break;

        // ── eliminar múltiples ────────────────────────────
        case 'eliminar_multiple':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $ids   = array_filter(array_map('intval', $input['ids'] ?? []), fn($v) => $v > 0);
            if (empty($ids)) { echo json_encode(['ok' => false, 'msg' => 'Sin IDs']); break; }

            // Filtrar los que están vinculados a publicaciones
            $ph     = implode(',', array_fill(0, count($ids), '?'));
            $usados = $pdo->prepare("SELECT DISTINCT pm_med_id FROM publicacion_multimedia WHERE pm_med_id IN ($ph)");
            $usados->execute(array_values($ids));
            $idsVinculados = $usados->fetchAll(PDO::FETCH_COLUMN);

            $idsBorrables = array_values(array_diff($ids, $idsVinculados));

            if (empty($idsBorrables)) {
                echo json_encode([
                    'ok'  => false,
                    'msg' => 'Todos los archivos seleccionados están vinculados a publicaciones. No se eliminó ninguno.'
                ]);
                break;
            }

            $ph2   = implode(',', array_fill(0, count($idsBorrables), '?'));
            $infos = $pdo->prepare("SELECT med_ruta FROM multimedia WHERE med_id IN ($ph2)");
            $infos->execute($idsBorrables);
            foreach ($infos->fetchAll(PDO::FETCH_COLUMN) as $ruta) {
                $rf = str_replace(UPLOAD_URL, UPLOAD_DIR, $ruta);
                if ($rf && file_exists($rf)) @unlink($rf);
            }
            $pdo->prepare("DELETE FROM multimedia WHERE med_id IN ($ph2)")->execute($idsBorrables);

            $msg = count($idsBorrables) . ' archivo(s) eliminado(s)';
            if (!empty($idsVinculados)) {
                $msg .= '. ' . count($idsVinculados) . ' omitido(s) por estar vinculados a publicaciones.';
            }
            echo json_encode(['ok' => true, 'msg' => $msg]);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            break;
    }

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    error_log('api/multimedia.php: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud.']);
}