<?php
$pageTitle = $pageTitle ?? 'Panel Admin';
$basePath = $basePath ?? '/portal_cpl_1';
$currentSection = $currentSection ?? '';
$currentSubsection = $currentSubsection ?? '';

$projectRoot = dirname(__DIR__, 2);

function assetVersion(string $absolutePath): int
{
    return is_file($absolutePath) ? filemtime($absolutePath) : time();
}

$cssBase = [
    '/assets/css/global.css',
    '/assets/css/components.css',
    '/assets/css/admin.css',
];

$cssSectionMap = [
    'dashboard'      => '/assets/css/dashboard.css',
    'agenda'         => '/assets/css/agenda.css',
    'bolsa_laboral'  => '/assets/css/bolsa_laboral.css',
    'tramites'       => '/assets/css/tramites.css',
    'importante'     => '/assets/css/importante.css',
    'tipo_tramites'  => '/assets/css/tramites.css',
];

$cssFiles = $cssBase;

/* usa primero subsection si existe, si no section */
$cssKey = $currentSubsection !== '' ? $currentSubsection : $currentSection;

if (isset($cssSectionMap[$cssKey])) {
    $cssFiles[] = $cssSectionMap[$cssKey];
}

$faviconPath = '';
$dbFile = dirname(__DIR__, 2) . '/core/db.php';
if (!class_exists('DB') && file_exists($dbFile)) {
    require_once $dbFile;
}
if (class_exists('DB')) {
    try {
        $pdo = DB::connect();
        $stmtFavicon = $pdo->query("SELECT cdl_favicon FROM CDL_DATOS_GENERALES LIMIT 1");
        $faviconData = $stmtFavicon->fetch(PDO::FETCH_ASSOC);
        if (!empty($faviconData['cdl_favicon'])) {
            $faviconPath = rtrim($basePath, '/') . '/' . ltrim($faviconData['cdl_favicon'], '/');
        }
    } catch (Throwable $e) {
        // Ignorar fallos de favicon
    }
}
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script src="https://cdn.tailwindcss.com"></script>
    <!-- <script src="/assets/tw.js"></script> -->

    <?php foreach ($cssFiles as $css): ?>
        <?php $absoluteCssPath = $projectRoot . $css; ?>
        <link rel="stylesheet" href="<?php echo $basePath . $css; ?>?v=<?php echo assetVersion($absoluteCssPath); ?>">
    <?php endforeach; ?>

    <?php if (!empty($faviconPath)): ?>
        <link rel="icon" href="<?php echo htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>

    <script>
        // Hacer basePath disponible para scripts globales
        window.basePath = '<?php echo $basePath; ?>';
        window.__BASE_PATH = <?php echo json_encode($basePath, JSON_UNESCAPED_SLASHES); ?>;
        window.__ADMIN_USER_ID = <?php echo json_encode($_SESSION['user']['id'] ?? null); ?>;
    </script>

    <!-- Script de monitoreo de permisos -->
    <script src="<?php echo $basePath; ?>/assets/js/permissions-monitor.js?v=<?php echo assetVersion($projectRoot . '/assets/js/permissions-monitor.js'); ?>"></script>
    <script src="<?php echo $basePath; ?>/assets/js/admin-session-tabs.js?v=<?php echo assetVersion($projectRoot . '/assets/js/admin-session-tabs.js'); ?>"></script>
</head>
