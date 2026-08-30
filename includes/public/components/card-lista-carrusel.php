<?php
if (!function_exists('cpl_card_escape')) {
    function cpl_card_escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('cpl_card_is_video')) {
    function cpl_card_is_video(array $media): bool
    {
        $tipo = strtolower(trim((string)($media['type'] ?? $media['tipo'] ?? '')));
        $mime = strtolower(trim((string)($media['mime'] ?? '')));
        $src  = strtolower(trim((string)($media['src'] ?? $media['ruta'] ?? '')));

        return in_array($tipo, ['video', 'videos', 'vid'], true)
            || str_starts_with($mime, 'video/')
            || preg_match('/\.(mp4|webm|ogg|mov|m4v)$/i', $src);
    }
}

$title = $title ?? '';
$subtitle = $subtitle ?? '';
$description = $description ?? $subtitle;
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
$showEtiqueta = $showEtiqueta ?? true;
$showSubtitle = $showSubtitle ?? true;
$cardExtraClass = $extraClass ?? '';
$cardClass = 'cpl-card-lista-' . uniqid();
$assetsBasePath = $basePath ?? '';

$cardBorderColor = $cardBorderColor ?? '#7A7A7A';
$cardBgColor = $cardBgColor ?? '#ffffff';
$etiquetaColor = $etiquetaColor ?? '#C80B2F';
$titleColor = $titleColor ?? '#242424';
$subtitleColor = $subtitleColor ?? '#8E8E8E';
$descriptionColor = $descriptionColor ?? '#6B7280';
$downloadIcon = $downloadIcon ?? $assetsBasePath . '/assets/img/iconos/descargar.png';
$viewIcon = $viewIcon ?? $assetsBasePath . '/assets/img/eye.svg';
$downloadBgColor = $downloadBgColor ?? '#909090';
$viewBgColor = $viewBgColor ?? '#D60000';

$thumbnailWidth = $thumbnailWidth ?? '240px';
$cardRadius = $cardRadius ?? '15px';
$contentPadding = $contentPadding ?? '12px 12px 12px 12px';
$imageFit = $imageFit ?? 'cover';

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
    return is_array($item) && !empty($item['src'] ?? $item['ruta'] ?? '');
}));

$hasMultipleMedia = count($mediaItems) > 1;
?>

<style>
    .<?= cpl_card_escape($cardClass); ?> {
        width: 100%;
        display: flex;
        background: <?= cpl_card_escape($cardBgColor); ?>;
        border: 1.5px solid <?= cpl_card_escape($cardBorderColor); ?>;
        border-radius: <?= cpl_card_escape($cardRadius); ?>;
        overflow: hidden;
        transition: border-color .18s ease;
    }

    .<?= cpl_card_escape($cardClass); ?>:hover {
        border-color: #B80201;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__thumbnail {
        position: relative;
        width: <?= cpl_card_escape($thumbnailWidth); ?>;
        aspect-ratio: 16 / 9;
        flex-shrink: 0;
        overflow: hidden;
        background: #efefef;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__slide {
        width: 100%;
        height: 100%;
        display: none;
        position: relative;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__slide.is-active {
        display: block;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__thumbnail img,
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__thumbnail video {
        width: 100%;
        height: 100%;
        object-fit: <?= cpl_card_escape($imageFit); ?>;
        display: block;
        background: #efefef;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__play {
        position: absolute;
        top: 50%;
        left: 50%;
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

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__play::before {
        content: "";
        margin-left: 4px;
        width: 0;
        height: 0;
        border-top: 12px solid transparent;
        border-bottom: 12px solid transparent;
        border-left: 19px solid #ffffff;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__carousel-btn {
        position: absolute;
        top: 50%;
        z-index: 5;
        width: 28px;
        height: 28px;
        transform: translateY(-50%);
        border: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, .9);
        color: #C90000;
        font-size: 22px;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .18);
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__carousel-btn:hover {
        background: #ffffff;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__carousel-btn--prev {
        left: 7px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__carousel-btn--next {
        right: 7px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__content {
        flex: 1;
        padding: <?= cpl_card_escape($contentPadding); ?>;
        display: flex;
        flex-direction: column;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__etiqueta {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 14px;
        font-weight: 600;
        color: <?= cpl_card_escape($etiquetaColor); ?>;
        margin-bottom: 8px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__etiqueta-icon {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        background: currentColor;
        display: inline-block;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__title {
        font-size: 18px;
        font-weight: 700;
        color: <?= cpl_card_escape($titleColor); ?>;
        margin: 0 0 8px 0;
        line-height: 1.4;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__description {
        font-size: 14px;
        color: <?= cpl_card_escape($descriptionColor); ?>;
        line-height: 1.6;
        margin: 0;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        margin-top: auto;
        padding-top: 8px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions > a,
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions > button {
        height: 40px;
        min-height: 40px;
        padding: 0 14px;
        justify-content: center;
        text-align: center;
        border-radius: 8px;
        font-weight: 500;
        font-size: 15px;
        min-width: 0;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions .btn-terciario__icon {
        width: 24px;
        height: 22px;
        flex: 0 0 24px;
        display: block;
        mask-size: 78% 78% !important;
        -webkit-mask-size: 78% 78% !important;
    }

    @media (max-width: 576px) {
        .<?= cpl_card_escape($cardClass); ?> {
            flex-direction: column;
        }

        .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__thumbnail {
            width: 100%;
            aspect-ratio: 16 / 9;
        }
    }
</style>

<article class="<?= cpl_card_escape($cardClass); ?> <?= cpl_card_escape($cardExtraClass); ?>">
    <div class="cpl-card-lista__thumbnail js-card-media-carousel" data-interval="2000">
        <?php if (!empty($mediaItems)): ?>
            <?php foreach ($mediaItems as $index => $media): ?>
                <?php
                $src = $media['src'] ?? $media['ruta'] ?? '';
                $alt = $media['alt'] ?? $media['nombre'] ?? $media['name'] ?? $imageAlt;
                $isVideo = cpl_card_is_video($media);
                ?>

                <div class="cpl-card-lista__slide <?= $index === 0 ? 'is-active' : ''; ?>">
                    <?php if ($isVideo): ?>
                        <video
                            class="cpl-card-lista__video"
                            muted
                            preload="metadata"
                            playsinline
                        >
                            <source src="<?= cpl_card_escape($src); ?>">
                        </video>
                        <span class="cpl-card-lista__play" aria-hidden="true"></span>
                    <?php else: ?>
                        <img
                            src="<?= cpl_card_escape($src); ?>"
                            alt="<?= cpl_card_escape($alt); ?>"
                            loading="lazy"
                            <?php if ($fallbackImage): ?>onerror="this.src='<?= cpl_card_escape($fallbackImage); ?>'"<?php endif; ?>
                        >
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if ($hasMultipleMedia): ?>
                <button type="button" class="cpl-card-lista__carousel-btn cpl-card-lista__carousel-btn--prev js-card-carousel-prev" aria-label="Anterior">‹</button>
                <button type="button" class="cpl-card-lista__carousel-btn cpl-card-lista__carousel-btn--next js-card-carousel-next" aria-label="Siguiente">›</button>
            <?php endif; ?>
        <?php elseif ($fallbackImage): ?>
            <img
                src="<?= cpl_card_escape($fallbackImage); ?>"
                alt="<?= cpl_card_escape($imageAlt); ?>"
                loading="lazy"
            >
        <?php endif; ?>
    </div>

    <div class="cpl-card-lista__content">
        <?php if ($showEtiqueta && $etiqueta): ?>
            <span class="cpl-card-lista__etiqueta">
                <?php if ($etiquetaIcon): ?>
                    <?php if (str_starts_with(ltrim((string) $etiquetaIcon), '<')): ?>
                        <?= $etiquetaIcon; ?>
                    <?php else: ?>
                        <span
                            class="cpl-card-lista__etiqueta-icon"
                            style="mask: url('<?= cpl_card_escape($etiquetaIcon); ?>') no-repeat center / contain; -webkit-mask: url('<?= cpl_card_escape($etiquetaIcon); ?>') no-repeat center / contain;"
                        ></span>
                    <?php endif; ?>
                <?php endif; ?>
                <?= cpl_card_escape($etiqueta); ?>
            </span>
        <?php endif; ?>

        <h2 class="cpl-card-lista__title"><?= cpl_card_escape($title); ?></h2>

        <?php if ($showSubtitle && $description): ?>
            <p class="cpl-card-lista__description"><?= cpl_card_escape($description); ?></p>
        <?php endif; ?>

        <?php if ($showDownload || $showView): ?>
            <div class="cpl-card-lista__actions">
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
                    $attributes = $downloadAttributes ?? ['target' => '_blank', 'rel' => 'noopener noreferrer'];
                    $extraClass = 'cpl-card-lista__button';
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
                    $attributes = $viewAttributes ?? ['target' => '_blank', 'rel' => 'noopener noreferrer'];
                    $extraClass = 'cpl-card-lista__button';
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