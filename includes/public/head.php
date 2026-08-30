<?php
// Incluir configuración centralizada de rutas base
require_once __DIR__ . '/../../config/basePath.php';

// Valores por defecto si no se envían variables
$pageTitle = $pageTitle ?? 'Colegio de Periodistas del Perú - Lambayeque';
$pageDescription = $pageDescription ?? 'Portal oficial del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque';

require_once __DIR__ . '/../../config/portal_config.php';
$portalConfig = getPortalConfig();
$contacto = $portalConfig['contacto'] ?? [];
$faviconPath = '';
if (!empty($contacto['cdl_favicon'])) {
    $faviconPath = $basePath . '/' . ltrim($contacto['cdl_favicon'], '/');
}

if (!function_exists('public_asset_href')) {
    function public_asset_href(string $basePath, string $assetPath): string
    {
        if (preg_match('/^https?:\/\//i', $assetPath)) {
            return $assetPath;
        }

        $relativePath = ltrim($assetPath, '/');
        $absolutePath = dirname(__DIR__, 2) . '/' . $relativePath;
        $href = rtrim($basePath, '/') . '/' . $relativePath;

        if (is_file($absolutePath)) {
            $separator = strpos($href, '?') === false ? '?' : '&';
            $href .= $separator . 'v=' . filemtime($absolutePath);
        }

        return $href;
    }
}

?>

<head>
    <!-- Script Anti-Parpadeo Accesibilidad -->
    <script>
        (function() {
            try {
                var s = JSON.parse(localStorage.getItem('cpl_a11y_settings'));
                if (s) {
                    if (s.cursorSize && parseInt(s.cursorSize, 10) > 1) {
                        document.documentElement.setAttribute('data-a11y-cursor', s.cursorSize);
                    }
                    var f = [];
                    if (s.contrast === 'high') f.push('contrast(175%) brightness(105%)');
                    else if (s.contrast === 'dark') {
                        f.push('invert(92%) hue-rotate(180deg)');
                        document.documentElement.setAttribute('data-a11y-invert', 'true');
                    }
                    if (s.saturation && parseInt(s.saturation, 10) !== 100) f.push('saturate(' + s.saturation + '%)');
                    if (s.grayscale) f.push('grayscale(100%)');
                    if (f.length > 0) document.documentElement.style.filter = f.join(' ');
                }
            } catch(e) {}
        })();
    </script>
    
    <!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-KP46R9X7');</script>
<!-- End Google Tag Manager -->

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Colegio Departamental de Periodistas de Lambayeque</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <!-- <script src="/assets/tw.js"></script> -->

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- <script src="https://kit.fontawesome.com/7d350086ec.js" crossorigin="anonymous"></script> -->
    <!-- <link rel="stylesheet" href="/assets/all.min.css"> -->

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Project CSS -->
    <link rel="stylesheet" href="<?php echo public_asset_href($basePath, 'assets/css/global.css'); ?>">
    <link rel="stylesheet" href="<?php echo public_asset_href($basePath, 'assets/css/components.css'); ?>">

    <?php if (!empty($extraCss) && is_array($extraCss)): ?>
        <?php foreach ($extraCss as $cssFile): ?>
            <link rel="stylesheet" href="<?= public_asset_href($basePath, $cssFile); ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($faviconPath)): ?>
        <link rel="icon" href="<?php echo htmlspecialchars($faviconPath); ?>" type="image/png">
    <?php endif; ?>

    <style>
        body { font-family: 'Inter', sans-serif; }
        .bg-brand-red { background-color: #B80201; }
        /* .bg-brand-dark { background-color: #201E1F; } */
        .bg-brand-dark { background-color: #4C4C4C; }
        .text-brand-yellow { color: #FFBE00; }
        .border-brand-yellow { border-color: #FFBE00; }
    </style>
</head>
