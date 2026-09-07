<?php
// portal-admin/api/documentos.php
// Acciones: listar | obtener | crear | editar | cambiar_estado | descarga | eliminar

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php';

// Única fuente de verdad de categorías válidas — el <select> del
// formulario ya restringe esto en el cliente, pero nada impedía antes
// que una petición directa a la API guardara cualquier texto arbitrario
// en di_categoria.
const CATEGORIAS_VALIDAS = [
    'Normativa', 'Actas', 'Formatos', 'Memorias',
    'Convenios', 'Estatutos', 'Sesion', 'Tribunal', 'Otros',
];

header('Content-Type: application/json; charset=utf-8');

/*
 * Este endpoint no tenía absolutamente ninguna verificación de sesión
 * ni de permisos — cualquiera que conociera la URL, con o sin sesión,
 * podía crear/editar/eliminar documentos y subir archivos PDF
 * directamente por fetch(). Mismo patrón crítico ya corregido antes en
 * api/comisiones.php, api/banners_accesos.php, api/etiquetas.php.
 */
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
    exit;
}

$action = $_REQUEST['action'] ?? '';

if (in_array($action, ['listar', 'obtener'], true) && !hasPermission('documentos', 'view')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para ver documentos.']);
    exit;
}

if ($action === 'crear' && !hasPermission('documentos', 'create')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para crear documentos.']);
    exit;
}

if (in_array($action, ['editar', 'cambiar_estado'], true) && !hasPermission('documentos', 'edit')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para editar documentos.']);
    exit;
}

if ($action === 'descarga' && !hasPermission('documentos', 'download')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para descargar documentos.']);
    exit;
}

if ($action === 'eliminar' && !hasPermission('documentos', 'delete')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para eliminar documentos.']);
    exit;
}

// Crear carpeta si no existe
if (!is_dir(DOCS_UPLOAD_DIR)) {
    mkdir(DOCS_UPLOAD_DIR, 0755, true);
}

try {
    $pdo = DB::connect();

    switch ($action) {
        
        // ── GET: listar documentos ──────────────────────────────────────────
        case 'listar':
            $where  = ['1=1'];
            $params = [];
            $hasFulltext = false;

            if (!empty($_GET['categoria'])) {
                $where[]  = 'di_categoria = ?';
                $params[] = $_GET['categoria'];
            }
            if (!empty($_GET['estado'])) {
                $where[]  = 'di_estado = ?';
                $params[] = $_GET['estado'];
            }
            
            // Usar FULLTEXT search si está disponible (más rápido para textos largos)
            $searchTerm = '';
            if (!empty($_GET['q'])) {
                $searchTerm = trim($_GET['q']);
                // Usar MATCH AGAINST para búsqueda fulltext (más rápido que LIKE)
                $where[] = "MATCH(di_nombre, di_descripcion) AGAINST(? IN BOOLEAN MODE)";
                $params[] = $searchTerm;
                $hasFulltext = true;
            }

            $orden = match ($_GET['orden'] ?? 'nombre-asc') {
                'nombre-desc'    => 'di_nombre DESC',
                'descargas-desc' => 'di_descargas DESC',
                'fecha-desc'     => 'di_created_at DESC',
                default          => 'di_nombre ASC',
            };

            // Paginación para mejorar rendimiento
            $page  = (int)($_GET['page'] ?? 1);
            $limit = 50;  // Cargar máximo 50 documentos por página
            $offset = ($page - 1) * $limit;

            // Contar total de documentos
            $countSql = 'SELECT COUNT(*) as total FROM documento_institucional WHERE ' . implode(' AND ', $where);
            try {
                $countStmt = $pdo->prepare($countSql);
                $countStmt->execute($params);
                $countResult = $countStmt->fetch(PDO::FETCH_ASSOC);
                $total = $countResult['total'] ?? 0;
            } catch (Exception $e) {
                // Si falla FULLTEXT (ej. índice no existe), usar LIKE como fallback
                if ($hasFulltext) {
                    $where[count($where) - 1] = "di_nombre LIKE ? OR di_descripcion LIKE ?";
                    $lastParam = array_pop($params);
                    $params[] = '%' . $lastParam . '%';
                    $params[] = '%' . $lastParam . '%';
                    
                    $countSql = 'SELECT COUNT(*) as total FROM documento_institucional WHERE ' . implode(' AND ', $where);
                    $countStmt = $pdo->prepare($countSql);
                    $countStmt->execute($params);
                    $countResult = $countStmt->fetch(PDO::FETCH_ASSOC);
                    $total = $countResult['total'] ?? 0;
                } else {
                    $total = 0;
                }
            }

            $sql  = 'SELECT di_id, di_nombre, di_descripcion, di_categoria, di_orden, di_ruta_pdf, di_tamanio, di_paginas, di_descargas, di_estado FROM documento_institucional WHERE ' . implode(' AND ', $where) . " ORDER BY di_orden ASC, $orden LIMIT $limit OFFSET $offset";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode([
                'ok' => true,
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ]);
            break;

        // ── GET: obtener uno ───────────────────────────────────────────────
        case 'obtener':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $stmt = $pdo->prepare('SELECT * FROM documento_institucional WHERE di_id = ?');
            $stmt->execute([$id]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$doc) { echo json_encode(['ok' => false, 'msg' => 'No encontrado']); break; }

            echo json_encode(['ok' => true, 'data' => $doc]);
            break;

        // ── POST: crear documento (con subida de PDF) ──────────────────────
        case 'crear':
            $nombre    = trim($_POST['di_nombre']      ?? '');
            $desc      = trim($_POST['di_descripcion'] ?? '');
            $categoria = trim($_POST['di_categoria']   ?? 'Otros');
            $orden     = (int)($_POST['di_orden'] ?? 1);
            $estado    = !empty($_POST['di_publicar']) && $_POST['di_publicar'] !== '0' ? 'publicado' : 'borrador';
            $descarga  = !empty($_POST['di_permitir_descarga']) && $_POST['di_permitir_descarga'] !== '0' ? 1 : 0;

            if (!$nombre) {
                echo json_encode(['ok' => false, 'msg' => 'Nombre requerido']);
                break;
            }

            if (!in_array($categoria, CATEGORIAS_VALIDAS, true)) {
                echo json_encode(['ok' => false, 'msg' => 'Categoría no válida.']);
                break;
            }

            // Verificar que se subió un PDF
            if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] === UPLOAD_ERR_NO_FILE) {
                echo json_encode(['ok' => false, 'msg' => 'Debe adjuntar un archivo PDF']);
                break;
            }

            $file = $_FILES['pdf'];

            // Verificar errores de subida
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errores = [
                    UPLOAD_ERR_INI_SIZE   => 'El archivo supera upload_max_filesize en php.ini',
                    UPLOAD_ERR_FORM_SIZE  => 'El archivo supera el tamaño permitido por el formulario',
                    UPLOAD_ERR_PARTIAL    => 'El archivo se subió de forma incompleta',
                    UPLOAD_ERR_NO_TMP_DIR => 'No existe la carpeta temporal del servidor',
                    UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en disco',
                    UPLOAD_ERR_EXTENSION  => 'Subida bloqueada por una extensión de PHP',
                ];
                echo json_encode(['ok' => false, 'msg' => $errores[$file['error']] ?? 'Error desconocido al subir el PDF (código ' . $file['error'] . ')']);
                break;
            }

            // Validar extensión y MIME
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $mime = mime_content_type($file['tmp_name']);

            if ($ext !== 'pdf' || $mime !== 'application/pdf') {
                echo json_encode(['ok' => false, 'msg' => 'Solo se aceptan archivos PDF válidos']);
                break;
            }

            // Validar tamaño (50 MB máx.)
            $maxBytes = 50 * 1024 * 1024;
            if ($file['size'] > $maxBytes) {
                echo json_encode(['ok' => false, 'msg' => 'El archivo supera el límite de 50 MB']);
                break;
            }

            // Generar nombre único
            $baseName       = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
            $nombreArchivo  = date('Ymd_His') . '_' . $baseName . '.pdf';
            $rutaFisica     = DOCS_UPLOAD_DIR . $nombreArchivo;

            if (!move_uploaded_file($file['tmp_name'], $rutaFisica)) {
                echo json_encode(['ok' => false, 'msg' => 'No se pudo guardar el PDF en el servidor. Verifica permisos de la carpeta uploads/documentos/']);
                break;
            }

            $rutaPdf = DOCS_UPLOAD_URL . $nombreArchivo;
            $tamanio = $file['size'];

            // Intentar contar páginas con pdfinfo (si está disponible en el servidor)
            $paginas = 0;
            if (function_exists('exec')) {
                $output = [];
                @exec('pdfinfo ' . escapeshellarg($rutaFisica) . ' 2>/dev/null', $output);
                foreach ($output as $line) {
                    if (preg_match('/^Pages:\s+(\d+)/i', $line, $m)) {
                        $paginas = (int)$m[1];
                        break;
                    }
                }
            }

            $pdo->prepare('
                INSERT INTO documento_institucional
                    (di_nombre, di_descripcion, di_categoria, di_orden,
                     di_ruta_pdf, di_tamanio, di_paginas, di_estado, di_permitir_descarga)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([
                $nombre, $desc, $categoria, $orden,
                $rutaPdf, $tamanio, $paginas,
                $estado, $descarga
            ]);

            echo json_encode([
                'ok'  => true,
                'id'  => (int)$pdo->lastInsertId(),
                'msg' => 'Documento creado correctamente',
            ]);
            break;

        // ── POST: editar documento (sin cambiar el PDF) ────────────────────
        case 'editar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

            $id        = (int)($input['di_id']           ?? 0);
            $nombre    = trim($input['di_nombre']         ?? '');
            $desc      = trim($input['di_descripcion']    ?? '');
            $categoria = trim($input['di_categoria']      ?? 'Otros');
            $estado    = !empty($input['di_publicar']) ? 'publicado' : 'borrador';
            $descarga  = !empty($input['di_permitir_descarga']) ? 1 : 0;

            if (!$id || !$nombre) {
                echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
                break;
            }

            if (!in_array($categoria, CATEGORIAS_VALIDAS, true)) {
                echo json_encode(['ok' => false, 'msg' => 'Categoría no válida.']);
                break;
            }

            // Confirmar que el documento exista antes de actualizar — si ya
            // fue borrado por otra persona, el UPDATE no debe reportar éxito.
            $stmtExiste = $pdo->prepare('SELECT di_id FROM documento_institucional WHERE di_id = ? LIMIT 1');
            $stmtExiste->execute([$id]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El documento no fue encontrado.']);
                break;
            }

            // di_orden no se toca aquí a propósito: el formulario ya no lo
            // pide (se simplificó siguiendo la plantilla de categorias.php),
            // así que reescribirlo con un valor por defecto en cada edición
            // habría descolocado el orden manual ya guardado.
            $pdo->prepare('
                UPDATE documento_institucional
                SET di_nombre = ?, di_descripcion = ?, di_categoria = ?,
                    di_estado = ?, di_permitir_descarga = ?
                WHERE di_id = ?
            ')->execute([$nombre, $desc, $categoria, $estado, $descarga, $id]);

            echo json_encode(['ok' => true, 'msg' => 'Documento actualizado']);
            break;

        // ── POST: cambiar estado publicado ↔ borrador ─────────────────────
        case 'cambiar_estado':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id    = (int)($input['di_id'] ?? 0);

            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $stmt = $pdo->prepare('SELECT di_estado FROM documento_institucional WHERE di_id = ?');
            $stmt->execute([$id]);
            $actual = $stmt->fetchColumn();

            if ($actual === false) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El documento no fue encontrado.']);
                break;
            }

            $nuevo = $actual === 'publicado' ? 'borrador' : 'publicado';

            $pdo->prepare('UPDATE documento_institucional SET di_estado = ? WHERE di_id = ?')->execute([$nuevo, $id]);
            echo json_encode(['ok' => true, 'estado' => $nuevo]);
            break;

        // ── POST: registrar descarga ───────────────────────────────────────
        case 'descarga':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id    = (int)($input['di_id'] ?? 0);

            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $pdo->prepare('UPDATE documento_institucional SET di_descargas = di_descargas + 1 WHERE di_id = ?')->execute([$id]);
            echo json_encode(['ok' => true]);
            break;

        // ── POST: eliminar documento ───────────────────────────────────────
        case 'eliminar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $id    = (int)($input['di_id'] ?? 0);

            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            // Recuperar ruta del archivo antes de borrar el registro
            $stmt = $pdo->prepare('SELECT di_ruta_pdf FROM documento_institucional WHERE di_id = ?');
            $stmt->execute([$id]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El documento no fue encontrado.']);
                break;
            }

            $ruta = $fila['di_ruta_pdf'];

            $stmtEliminar = $pdo->prepare('DELETE FROM documento_institucional WHERE di_id = ?');
            $stmtEliminar->execute([$id]);

            if ($stmtEliminar->rowCount() !== 1) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'El documento ya no existe; puede que haya sido eliminado por otra persona.']);
                break;
            }

            if ($ruta) {
                $rutaFisica = str_replace(DOCS_UPLOAD_URL, DOCS_UPLOAD_DIR, $ruta);
                if (file_exists($rutaFisica)) {
                    @unlink($rutaFisica);
                }
            }

            echo json_encode(['ok' => true, 'msg' => 'Documento eliminado']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida: ' . htmlspecialchars($action)]);
    }

} catch (PDOException $e) {
    error_log('Error de base de datos en documentos.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar el documento. Intenta nuevamente.']);
} catch (Throwable $e) {
    error_log('Error inesperado en documentos.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado. Intenta nuevamente.']);
}
