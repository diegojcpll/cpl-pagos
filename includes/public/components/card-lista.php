<?php
/**
 * card-lista.php — Componente de tarjeta en vista horizontal (lista)
 *
 * Reutiliza la misma API de variables de card-principal3.php
 * pero renderiza en layout horizontal (imagen izquierda + contenido derecha).
 *
 * Variables esperadas (mismas que card-principal3):
 *   $title, $subtitle, $etiqueta, $etiquetaIcon, $image, $imageAlt,
 *   $fallbackImage, $downloadHref, $viewHref, $downloadLabel, $viewLabel,
 *   $showDownload, $showView, $showEtiqueta, $showSubtitle,
 *   $extraClass, $cardBorderColor, $cardBgColor, $etiquetaColor,
 *   $titleColor, $subtitleColor, $downloadBgColor, $viewBgColor,
 *   $downloadIcon, $viewIcon, $basePath, $description
 */

if (!function_exists('cpl_card_escape')) {
    function cpl_card_escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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
$viewPostData = (isset($viewPostData) && is_array($viewPostData)) ? $viewPostData : [];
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

/* ---- layout sizing ---- */
$thumbnailWidth = $thumbnailWidth ?? '240px';
$cardRadius = $cardRadius ?? '15px';
$contentPadding = $contentPadding ?? '12px 12px 12px 12px';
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

    /* ---- Thumbnail ---- */
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__thumbnail {
        position: relative;
        width: <?= cpl_card_escape($thumbnailWidth); ?>;
        aspect-ratio: 16 / 9;
        flex-shrink: 0;
        overflow: hidden;
        background: #efefef;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__thumbnail img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    /* ---- Content ---- */
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__content {
        flex: 1;
        padding: <?= cpl_card_escape($contentPadding); ?>;
        display: flex;
        flex-direction: column;
    }

    /* ---- Etiqueta / Date ---- */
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

    /* ---- Title ---- */
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__title {
        font-size: 18px;
        font-weight: 700;
        color: <?= cpl_card_escape($titleColor); ?>;
        margin: 0 0 8px 0;
        line-height: 1.4;
    }

    /* ---- Description ---- */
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

    /* ---- Actions ---- */
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        margin-top: auto;
        padding-top: 8px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions > a,
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions > button,
    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions > form > button {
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
        justify-content: center;
        gap: 4px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions > form {
        margin: 0;
        display: inline-flex;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-card-lista__actions .btn-terciario__icon {
        width: 24px;
        height: 22px;
        flex: 0 0 24px;
        display: block;
        mask-size: 78% 78% !important;
        -webkit-mask-size: 78% 78% !important;
    }

    /* ---- Responsive: stack vertically on small screens ---- */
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
    <!-- Thumbnail -->
    <div class="cpl-card-lista__thumbnail">
        <?php if ($image): ?>
            <img
                src="<?= cpl_card_escape($image); ?>"
                alt="<?= cpl_card_escape($imageAlt); ?>"
                loading="lazy"
                <?php if ($fallbackImage): ?>onerror="this.src='<?= cpl_card_escape($fallbackImage); ?>'"<?php endif; ?>
            >
        <?php endif; ?>
    </div>

    <!-- Content -->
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
                    $attributes = $downloadAttributes ?? ['download' => true];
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
                    $attributes = $viewAttributes ?? ['target' => '_self', 'rel' => 'noopener noreferrer'];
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
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</article>
<?php unset($viewPostData); ?>
