<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';
$pdo = DB::connect();

$docId = filter_input(INPUT_GET, 'doc', FILTER_VALIDATE_INT);
$modo  = $_GET['modo'] ?? 'view';

if (!$docId) {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';

    if (preg_match('#/portal-public/institucional/transparencia/documento/([0-9]+)/(view|download)/?$#i', $requestPath, $matches)) {
        $docId = (int) $matches[1];
        $modo = strtolower($matches[2]);
    }
}

$modo = strtolower((string) $modo);
if (!in_array($modo, ['view', 'download'], true)) {
    $modo = 'view';
}

if (!$docId) {
    http_response_code(400);
    exit('Documento inválido.');
}

try {
    $sql = "
        SELECT
            di_id,
            di_nombre,
            di_descripcion,
            di_ruta_pdf,
            di_permitir_descarga,
            di_estado
        FROM documento_institucional
        WHERE di_id = :id
          AND di_estado = 'publicado'
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $docId]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doc) {
        throw new Exception('No se encontró el documento.');
    }

    $rutaPdf = trim((string)$doc['di_ruta_pdf']);

    if ($rutaPdf === '') {
        throw new Exception('El documento no tiene ruta PDF.');
    }

    $pdfUrl = $basePath . '/' . ltrim($rutaPdf, '/');

    if ($modo === 'download') {
        if ((int)($doc['di_permitir_descarga'] ?? 0) !== 1) {
            http_response_code(403);
            exit('Descarga no permitida.');
        }

        header('Location: ' . $pdfUrl);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    exit($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($doc['di_nombre'], ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f5f5f5; }
        .wrap { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .title { margin-bottom: 16px; }
        iframe { width: 100%; height: 85vh; border: 1px solid #ddd; border-radius: 10px; background: #fff; }
    </style>
</head>
<body>
    <div class="wrap">
        <h1 class="title">
            <?= htmlspecialchars(str_replace(['-', '_'], ' ', $doc['di_nombre']), ENT_QUOTES, 'UTF-8'); ?>
        </h1>
        <iframe src="<?= htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8'); ?>"></iframe>
    </div>
</body>
</html>
