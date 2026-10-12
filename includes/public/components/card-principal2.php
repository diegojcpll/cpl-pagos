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
    $cardClass = 'cpl-card-principal2-' . uniqid();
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

<style>
    .<?= cpl_card_escape($cardClass); ?> {
        width: <?= cpl_card_escape($cardWidth); ?>;
        height: 420px;
        border: 1.5px solid <?= cpl_card_escape($cardBorderColor); ?>;
        border-radius: 16px;
        overflow: hidden;
        background: <?= cpl_card_escape($cardBgColor); ?>;
        display: flex;
        flex-direction: column;
        gap: <?= cpl_card_escape($cardGap); ?>;
        padding: 0px 0px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__image {
        width: 100%;
        height: 210px;
        flex: 0 0 <?= cpl_card_escape($imageHeight); ?>;
        object-fit: <?= cpl_card_escape($imageFit); ?>;
        display: block;
        background: #efefef;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__media {
        position: relative;
        width: 100%;
        height: <?= cpl_card_escape($imageHeight); ?>;
        flex: 0 0 <?= cpl_card_escape($imageHeight); ?>;
        overflow: hidden;
        background: #efefef;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__media::before {
        content: '';
        position: absolute;
        inset: -24px;
        background: var(--media-bg) center / cover no-repeat;
        filter: blur(20px) saturate(1.15);
        opacity: .85;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__media .cpl-card-principal__image {
        position: relative;
        height: 100% !important;
        flex: none !important;
        background: transparent;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__content {
        width: 100%;
        padding: <?= cpl_card_escape($contentPadding); ?>;
        padding-top: 8px;
        display: flex;  
        flex-direction: column;
        gap: <?= cpl_card_escape($contentGap); ?>;
        flex: 1 1 auto;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__etiqueta {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        font-weight: 600;
        color: <?= cpl_card_escape($etiquetaColor); ?>;
        margin-bottom: 0;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__etiqueta-icon {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
        background: currentColor;
        display: inline-block;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__etiqueta svg {
        color: currentColor;
        flex-shrink: 0;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__title {
        font-size: 16px;
        font-weight: 700;
        line-height: 1.35;
        margin: 0;
        width: 100%;
        height: 2.7em;
        min-height: 2.7em;
        max-height: 2.7em;
        color: <?= cpl_card_escape($titleColor); ?>;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        text-align: center;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__subtitle {
        margin: 0;
        font-size: 15px;
        line-height: 1.45;
        color: <?= cpl_card_escape($subtitleColor); ?>;
        height: 2.9em;
        min-height: 2.9em;
        max-height: 2.9em;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: auto;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions > a,
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions > button,
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions > form > button {
        width: 100%;
        height: 40px;
        min-height: 40px;
        padding: 0 10px;
        justify-content: center;
        text-align: center;
        border-radius: 8px;
        font-weight: 500;
        font-size: 15px;
        min-width: 0;
        overflow: hidden;
        gap: auto;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions > form {
        margin: 0;
        display: flex;
        width: 100%;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions .btn-terciario__icon {
        width: 24px;
        height: 22px;
        flex: 0 0 24px;
        mask-size: 78% 78% !important;
        -webkit-mask-size: 78% 78% !important;
    }

</style>

<article class="<?= cpl_card_escape($cardClass); ?> <?= cpl_card_escape($cardExtraClass); ?>">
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
    unset($viewPostData, $imageBlur);
    return;
}

return;

$icon = $icon ?? null;
$slot = $slot ?? 'Botón';
$tag = $tag ?? 'a';
$type = $type ?? 'button';
$href = $href ?? '#';
$extraClass = $extraClass ?? '';

$bgColor = $bgColor ?? '#1A1A1A';
$textColor = $textColor ?? '#FFFFFF';
$borderColor = $borderColor ?? $bgColor;
$hoverBgColor = $hoverBgColor ?? '#FFFFFF';
$hoverTextColor = $hoverTextColor ?? $bgColor;
$iconColor = $iconColor ?? $textColor;
$iconHoverColor = $iconHoverColor ?? $hoverTextColor;

$buttonClass = 'btn-principal-' . uniqid();
$normalizedTag = strtolower((string) $tag);

if (!in_array($normalizedTag, ['a', 'button'], true)) {
    $normalizedTag = 'a';
}
?>

<style>
    .<?= $buttonClass ?> {
        color: <?= htmlspecialchars($textColor, ENT_QUOTES, 'UTF-8'); ?>;
        background-color: <?= htmlspecialchars($bgColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-color: <?= htmlspecialchars($borderColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-style: solid;
        border-width: 2px;
    }

    .<?= $buttonClass ?>:hover {
        color: <?= htmlspecialchars($hoverTextColor, ENT_QUOTES, 'UTF-8'); ?>;
        background-color: <?= htmlspecialchars($hoverBgColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-color: <?= htmlspecialchars($hoverTextColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-style: solid;
        border-width: 2px;
    }

    .<?= $buttonClass ?> .btn-principal__icon {
        background-color: <?= htmlspecialchars($iconColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $buttonClass ?>:hover .btn-principal__icon {
        background-color: <?= htmlspecialchars($iconHoverColor, ENT_QUOTES, 'UTF-8'); ?>;
    }
</style>

<?php if ($normalizedTag === 'button'): ?>
<button type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center gap-[8px] h-[48px] px-[12px] py-[16px] 
           text-[16px] font-light 
           border-2 rounded-lg box-border
           transition-colors duration-300 
           group <?= htmlspecialchars($buttonClass, ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8'); ?>">
<?php else: ?>
<a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center gap-[8px] h-[48px] px-[12px] py-[16px] 
           text-[16px] font-light 
           border-2 rounded-lg box-border
           transition-colors duration-300 
           group <?= htmlspecialchars($buttonClass, ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8'); ?>">
<?php endif; ?>

    <?php if ($icon): ?>
        <div class="w-6 h-6 btn-principal__icon transition-colors"
             style="mask: url('<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center;
                    -webkit-mask: url('<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center;
                    mask-position: center;
                    -webkit-mask-position: center;
                    mask-size: 88% 88%;
                    -webkit-mask-size: 88% 88%;">
        </div>
    <?php endif; ?>

    <?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8'); ?>

<?php if ($normalizedTag === 'button'): ?>
</button>
<?php else: ?>
</a>
<?php endif; ?>
