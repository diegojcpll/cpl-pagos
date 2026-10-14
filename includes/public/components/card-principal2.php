<?php
$component = $component ?? $variant ?? 'button';

if (!function_exists('cpl_card_escape')) {
    function cpl_card_escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (in_array($component, ['card-principal2', 'card-secundaria', 'card-terciaria'], true)) {
    $title = $title ?? '';
    $subtitle = $subtitle ?? $summary ?? '';
    $etiqueta = $etiqueta ?? '';
    $etiquetaIcon = $etiquetaIcon ?? '';
    $image = $image ?? '';
    $imageAlt = $imageAlt ?? $title;
    $fallbackImage = $fallbackImage ?? '';
    $downloadHref = $downloadHref ?? '';
    $viewHref = $viewHref ?? '';
    $viewPostData = (isset($viewPostData) && is_array($viewPostData)) ? $viewPostData : [];
    $downloadLabel = $downloadLabel ?? 'Descargar';
    $viewLabel = $viewLabel ?? 'Visualizar';
    $showDownload = $showDownload ?? true;
    $showView = $showView ?? true;
    $cardExtraClass = $extraClass ?? '';
    $assetsBasePath = $basePath ?? '';
    $cardVariant = $component;

    $cardBorderColor = $cardBorderColor ?? '#858585';
    $cardBgColor = $cardBgColor ?? '#ffffff';
    $imageFit = $imageFit ?? 'cover';
    // Opcional: con $imageBlur = true, la imagen se muestra completa (contain) sobre su propio fondo
    // difuminado, así una imagen que no llena la caja no deja franjas grises.
    $imageBlur = !empty($imageBlur);
    $etiquetaColor = $etiquetaColor ?? $dateColor ?? '#D6001C';
    $titleColor = $titleColor ?? '#242424';
    $subtitleColor = $subtitleColor ?? '#8E8E8E';
    $downloadIcon = $downloadIcon ?? $assetsBasePath . '/assets/img/arrow.down.document.svg';
    $viewIcon = $viewIcon ?? $assetsBasePath . '/assets/img/eye.svg';
    $downloadBgColor = $downloadBgColor ?? '#909090';
    $viewBgColor = $viewBgColor ?? '#D60000';
    $showEtiqueta = $showEtiqueta ?? $cardVariant !== 'card-terciaria';
    $showSubtitle = $showSubtitle ?? $cardVariant === 'card-principal';
    $cardWidth = $cardWidth ?? '300px';
    // El alto solo viaja a la tarjeta si quien llama lo indicó; si no, vale el de la hoja de estilos.
    $cardHeightPasada = isset($cardHeight) ? (string) $cardHeight : null;
    $imageHeight = $imageHeight ?? match ($cardVariant) {
        'card-principal' => '200px',
        'card-secundaria' => '178px',
        'card-terciaria' => '168px',
        default => '300px',
    };
    $cardHeight = $cardHeight ?? match ($cardVariant) {
        'card-principal' => '450px',
        'card-secundaria' => '345px',
        'card-terciaria' => '292px',
        default => '480px',
    };
    $titleMinHeight = $titleMinHeight ?? match ($cardVariant) {
        'card-principal' => '48px',
        'card-secundaria' => '52px',
        'card-terciaria' => '48px',
        default => '48px',
    };
    $contentPadding = $contentPadding ?? match ($cardVariant) {
        'card-principal' => '20px 10px 10px',
        'card-terciaria' => '12px 10px 10px',
        default => '20px 14px 14px',
    };
    $contentGap = $contentGap ?? match ($cardVariant) {
        'card-principal' => '4px',
        'card-secundaria' => '10px',
        'card-terciaria' => '12px',
        default => '10px',
    };
    $cardGap = $cardGap ?? match ($cardVariant) {
        'card-principal' => '4px',
        default => '0px',
    };
    ?>

<?php
// Hoja compartida de la tarjeta: se enlaza una sola vez por página (ver assets/css/card-principal.css).
if (empty($GLOBALS['__cpl_card_principal2_css'])) {
    $GLOBALS['__cpl_card_principal2_css'] = true;
    $cardCssBase = defined('BASE_PATH') ? BASE_PATH : $assetsBasePath;
    $cardCssFile = dirname(__DIR__, 3) . '/assets/css/card-principal.css';
    echo '<link rel="stylesheet" href="' . cpl_card_escape($cardCssBase . '/assets/css/card-principal.css?v=' . (int) @filemtime($cardCssFile)) . '">' . "\n";
    // Adapta el fondo de la imagen: liso si sus bordes son blancos/de un color, difuminado si es una foto.
    $cardJsFile = dirname(__DIR__, 3) . '/assets/js/card-principal.js';
    echo '<script src="' . cpl_card_escape($cardCssBase . '/assets/js/card-principal.js?v=' . (int) @filemtime($cardJsFile)) . '" defer></script>' . "\n";
}

// Valores propios de esta tarjeta como variables CSS (solo las que difieren de la hoja).
$cardVarsPorDefecto = [
    '--cp-width' => '300px',
    '--cp-height' => '420px',
    '--cp-border-color' => '#858585',
    '--cp-bg-color' => '#ffffff',
    '--cp-gap' => '0px',
    '--cp-image-height' => '300px',
    '--cp-image-fit' => 'cover',
    '--cp-content-padding' => '20px 14px 14px',
    '--cp-content-gap' => '10px',
    '--cp-etiqueta-color' => '#D6001C',
    '--cp-title-color' => '#242424',
    '--cp-subtitle-color' => '#8E8E8E',
];
$cardVars = [
    '--cp-width' => (string) $cardWidth,
    '--cp-height' => $cardHeightPasada ?? $cardVarsPorDefecto['--cp-height'],
    '--cp-border-color' => (string) $cardBorderColor,
    '--cp-bg-color' => (string) $cardBgColor,
    '--cp-gap' => (string) $cardGap,
    '--cp-image-height' => (string) $imageHeight,
    '--cp-image-fit' => (string) $imageFit,
    '--cp-content-padding' => (string) $contentPadding,
    '--cp-content-gap' => (string) $contentGap,
    '--cp-etiqueta-color' => (string) $etiquetaColor,
    '--cp-title-color' => (string) $titleColor,
    '--cp-subtitle-color' => (string) $subtitleColor,
];
$cardStyle = '';
foreach ($cardVars as $varNombre => $varValor) {
    if ($varValor !== '' && $varValor !== $cardVarsPorDefecto[$varNombre]) {
        $cardStyle .= $varNombre . ':' . $varValor . ';';
    }
}
?>

<article class="cpl-card-principal2 <?= cpl_card_escape($cardExtraClass); ?>"<?php if ($cardStyle !== ''): ?> style="<?= cpl_card_escape($cardStyle); ?>"<?php endif; ?>>
    <?php if ($image): ?>
        <?php if ($imageBlur): ?><div class="cpl-card-principal__media" style="--media-bg: url('<?= cpl_card_escape($image); ?>');"><?php endif; ?>
        <img
            src="<?= cpl_card_escape($image); ?>"
            alt="<?= cpl_card_escape($imageAlt); ?>"
            class="cpl-card-principal__image"
            <?php if ($fallbackImage): ?>onerror="this.src='<?= cpl_card_escape($fallbackImage); ?>'"<?php endif; ?>
        >
        <?php if ($imageBlur): ?></div><?php endif; ?>
    <?php endif; ?>

    <div class="cpl-card-principal__content">
        <?php if ($showEtiqueta && $etiqueta): ?>
            <span class="cpl-card-principal__etiqueta">
                <?php if ($etiquetaIcon): ?>
                    <?php if (str_starts_with(ltrim((string) $etiquetaIcon), '<')): ?>
                        <?= $etiquetaIcon; ?>
                    <?php else: ?>
                        <span
                            class="cpl-card-principal__etiqueta-icon"
                            style="mask: url('<?= cpl_card_escape($etiquetaIcon); ?>') no-repeat center / contain; -webkit-mask: url('<?= cpl_card_escape($etiquetaIcon); ?>') no-repeat center / contain;"
                        ></span>
                    <?php endif; ?>
                <?php endif; ?>
                <?= cpl_card_escape($etiqueta); ?>
            </span>
        <?php endif; ?>

        <h3 class="cpl-card-principal__title"><?= cpl_card_escape($title); ?></h3>

        <?php if ($showSubtitle && $subtitle): ?>
            <p class="cpl-card-principal__subtitle"><?= cpl_card_escape($subtitle); ?></p>
        <?php endif; ?>

        <?php if ($showDownload || $showView): ?>
            <div class="cpl-card-principal__actions">
                <?php if ($showDownload): ?>
                    <?php
                    $icon = $downloadIcon;
                    $slot = $downloadLabel;
                    $tag = 'a';
                    $href = $downloadHref ?: '#';
                    $id = null;
                    $onclick = null;
                    $disabled = false;
                    $title = null;
                    $ariaLabel = $downloadLabel;
                    $attributes = [];
                    $extraClass = 'cpl-card-principal__button';
                    $bgColor = $downloadBgColor;
                    $textColor = '#FFFFFF';
                    $borderColor = $downloadBgColor;
                    $hoverBgColor = '#FFFFFF';
                    $hoverTextColor = $downloadBgColor;
                    $iconColor = '#FFFFFF';
                    $iconHoverColor = $downloadBgColor;
                    include __DIR__ . '/boton-terciario.php';
                    ?>
                <?php endif; ?>

                <?php if ($showView): ?>
                    <?php if (!empty($viewPostData)): ?>
                        <form method="post" action="<?= cpl_card_escape($viewHref ?: '#'); ?>">
                            <?php foreach ($viewPostData as $postName => $postValue): ?>
                                <input type="hidden" name="<?= cpl_card_escape($postName); ?>" value="<?= cpl_card_escape($postValue); ?>">
                            <?php endforeach; ?>
                            <?php
                            unset($bgColor, $borderColor, $hoverBgColor, $hoverTextColor, $iconColor, $iconHoverColor);
                            $icon = $viewIcon;
                            $slot = $viewLabel;
                            $tag = 'button';
                            $type = 'submit';
                            $href = '#';
                            $id = null;
                            $onclick = null;
                            $disabled = false;
                            $title = null;
                            $ariaLabel = $viewLabel;
                            $attributes = [];
                            $extraClass = 'cpl-card-principal__button';
                            $bgColor = $viewBgColor;
                            $textColor = '#FFFFFF';
                            $borderColor = $viewBgColor;
                            $hoverBgColor = '#FFFFFF';
                            $hoverTextColor = $viewBgColor;
                            $iconColor = '#FFFFFF';
                            $iconHoverColor = $viewBgColor;
                            include __DIR__ . '/boton-terciario.php';
                            ?>
                        </form>
                    <?php else: ?>
                    <?php
                    unset($bgColor, $borderColor, $hoverBgColor, $hoverTextColor, $iconColor, $iconHoverColor);
                    $icon = $viewIcon;
                    $slot = $viewLabel;
                    $tag = 'a';
                    $href = $viewHref ?: '#';
                    $id = null;
                    $onclick = null;
                    $disabled = false;
                    $title = null;
                    $ariaLabel = $viewLabel;
                    $attributes = [];
                    $extraClass = 'cpl-card-principal__button';
                    $bgColor = $viewBgColor;
                    $textColor = '#FFFFFF';
                    $borderColor = $viewBgColor;
                    $hoverBgColor = '#FFFFFF';
                    $hoverTextColor = $viewBgColor;
                    $iconColor = '#FFFFFF';
                    $iconHoverColor = $viewBgColor;
                    include __DIR__ . '/boton-terciario.php';
                    ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</article>

    <?php
    unset($viewPostData, $imageBlur, $cardHeightPasada, $cardVars, $cardStyle);
    return;
}

return;
