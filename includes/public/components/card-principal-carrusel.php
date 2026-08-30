<?php
$component = $component ?? $variant ?? 'button';

if (!function_exists('cpl_card_escape')) {
    function cpl_card_escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('cpl_card_is_video')) {
    function cpl_card_is_video(array $media): bool
    {
        $tipo = strtolower(trim((string)($media['type'] ?? $media['tipo'] ?? $media['cea_tipo'] ?? '')));
        $mime = strtolower(trim((string)($media['mime'] ?? $media['cea_mime'] ?? '')));
        $src  = strtolower(trim((string)($media['src'] ?? $media['ruta'] ?? $media['cea_ruta'] ?? '')));

        return in_array($tipo, ['video', 'videos', 'vid'], true)
            || str_starts_with($mime, 'video/')
            || preg_match('/\.(mp4|webm|ogg|mov|m4v)$/i', $src);
    }
}

if (in_array($component, ['card-principal', 'card-secundaria', 'card-terciaria'], true)) {
    $title = $title ?? '';
    $subtitle = $subtitle ?? $summary ?? '';
    $etiqueta = $etiqueta ?? '';
    $etiquetaIcon = $etiquetaIcon ?? '';
    $image = $image ?? '';
    $imageAlt = $imageAlt ?? $title;
    $fallbackImage = $fallbackImage ?? '';
    $downloadHref = $downloadHref ?? '';
    $viewHref = $viewHref ?? '';
    $downloadLabel = $downloadLabel ?? 'Descargar';
    $viewLabel = $viewLabel ?? 'Visualizar';
    $showDownload = $showDownload ?? true;
    $showView = $showView ?? true;
    $cardExtraClass = $extraClass ?? '';
    $cardClass = 'cpl-card-principal-' . uniqid();
    $assetsBasePath = $basePath ?? '';
    $cardVariant = $component;

    $mediaItems = $mediaItems ?? $multimedia ?? $archivos ?? [];

    if (empty($mediaItems) && $image) {
        $mediaItems[] = [
            'src' => $image,
            'type' => 'image',
            'mime' => '',
            'alt' => $imageAlt,
        ];
    }

    $mediaItems = array_values(array_filter($mediaItems, static function ($item) {
        return is_array($item) && !empty($item['src'] ?? $item['ruta'] ?? $item['cea_ruta'] ?? '');
    }));

    $hasMultipleMedia = count($mediaItems) > 1;

    $cardBorderColor = $cardBorderColor ?? '#858585';
    $cardBgColor = $cardBgColor ?? '#ffffff';
    $imageFit = $imageFit ?? 'cover';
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
        default => '390px',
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
        height: <?= cpl_card_escape($cardHeight); ?>;
        border: 1.5px solid <?= cpl_card_escape($cardBorderColor); ?>;
        border-radius: 16px;
        overflow: hidden;
        background: <?= cpl_card_escape($cardBgColor); ?>;
        display: flex;
        flex-direction: column;
        gap: <?= cpl_card_escape($cardGap); ?>;
        padding: 0;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__media {
        position: relative;
        width: 100%;
        height: <?= cpl_card_escape($imageHeight); ?>;
        flex: 0 0 <?= cpl_card_escape($imageHeight); ?>;
        overflow: hidden;
        background: #efefef;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__slide {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        display: none;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__slide.is-active {
        display: block;
        z-index: 2;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__image,
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__video {
        width: 100%;
        height: 100%;
        object-fit: <?= cpl_card_escape($imageFit); ?>;
        display: block;
        background: #efefef;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__play {
        position: absolute;
        top: 50%;
        left: 50%;
        z-index: 4;
        width: 52px;
        height: 52px;
        transform: translate(-50%, -50%);
        border-radius: 50%;
        background: rgba(0, 0, 0, .62);
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__play::before {
        content: "";
        margin-left: 4px;
        width: 0;
        height: 0;
        border-top: 12px solid transparent;
        border-bottom: 12px solid transparent;
        border-left: 19px solid #ffffff;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__carousel-btn {
        position: absolute;
        top: 50%;
        z-index: 5;
        width: 30px;
        height: 30px;
        transform: translateY(-50%);
        border: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, .9);
        color: #C90000;
        font-size: 23px;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .18);
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__carousel-btn--prev {
        left: 8px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__carousel-btn--next {
        right: 8px;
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

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__title {
        font-size: 16px;
        font-weight: 700;
        line-height: 1.35;
        margin: 0;
        width: 100%;
        height: 48px;
        color: <?= cpl_card_escape($titleColor); ?>;
        display: flex;
        align-items: center;
        text-align: center;
        justify-content: center;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__subtitle {
        margin: 0;
        font-size: 15px;
        line-height: 1.45;
        color: <?= cpl_card_escape($subtitleColor); ?>;
        min-height: 42px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: auto;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions > a,
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-principal__actions > button {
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
    <?php if (!empty($mediaItems)): ?>
        <div class="cpl-card-principal__media js-card-media-carousel" data-interval="2000">
            <?php foreach ($mediaItems as $index => $media): ?>
                <?php
                $src = $media['src'] ?? $media['ruta'] ?? $media['cea_ruta'] ?? '';
                $alt = $media['alt'] ?? $media['nombre'] ?? $media['cea_nombre_original'] ?? $imageAlt;
                $isVideo = cpl_card_is_video($media);
                ?>

                <div class="cpl-card-principal__slide <?= $index === 0 ? 'is-active' : ''; ?>">
                    <?php if ($isVideo): ?>
                        <video class="cpl-card-principal__video" muted playsinline preload="metadata">
                            <source src="<?= cpl_card_escape($src); ?>" type="<?= cpl_card_escape($media['mime'] ?? $media['cea_mime'] ?? 'video/mp4'); ?>">
                        </video>
                        <span class="cpl-card-principal__play" aria-hidden="true"></span>
                    <?php else: ?>
                        <img
                            src="<?= cpl_card_escape($src); ?>"
                            alt="<?= cpl_card_escape($alt); ?>"
                            class="cpl-card-principal__image"
                            <?php if ($fallbackImage): ?>onerror="this.src='<?= cpl_card_escape($fallbackImage); ?>'"<?php endif; ?>
                        >
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if ($hasMultipleMedia): ?>
                <button type="button" class="cpl-card-principal__carousel-btn cpl-card-principal__carousel-btn--prev js-card-carousel-prev">‹</button>
                <button type="button" class="cpl-card-principal__carousel-btn cpl-card-principal__carousel-btn--next js-card-carousel-next">›</button>
            <?php endif; ?>
        </div>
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
                    $attributes = ['download' => true];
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
            </div>
        <?php endif; ?>
    </div>
</article>

<?php
return;
}

return;