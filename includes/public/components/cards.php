<?php
$component = $component ?? $variant ?? 'button';

if (!function_exists('cpl_card_escape')) {
    function cpl_card_escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if ($component === 'event-card' || $component === 'activity-card' || $component === 'card') {
    $title = $title ?? 'Actividad';
    $date = $date ?? '';
    $image = $image ?? '';
    $imageAlt = $imageAlt ?? $title;
    $fallbackImage = $fallbackImage ?? '';
    $downloadHref = $downloadHref ?? '';
    $viewHref = $viewHref ?? '';
    $downloadLabel = $downloadLabel ?? 'Descargar';
    $viewLabel = $viewLabel ?? 'Visualizar';
    $showDownload = $showDownload ?? true;
    $showView = $showView ?? true;
    $extraClass = $extraClass ?? '';
    $cardClass = 'cpl-event-card-component-' . uniqid();

    $borderColor = $borderColor ?? '#d9d9d9';
    $cardBgColor = $cardBgColor ?? '#ffffff';
    $dateColor = $dateColor ?? '#e00000';
    $primaryColor = $primaryColor ?? '#e00000';
    $primaryHoverColor = $primaryHoverColor ?? '#b80000';
    $secondaryColor = $secondaryColor ?? '#9b9b9b';
    $secondaryHoverColor = $secondaryHoverColor ?? '#7f7f7f';
    $imageHeight = $imageHeight ?? '128px';
    $titleMinHeight = $titleMinHeight ?? '32px';
    ?>

<style>
    .<?= cpl_card_escape($cardClass); ?> {
        width: 100%;
        border: 1px solid <?= cpl_card_escape($borderColor); ?>;
        border-radius: 16px;
        overflow: hidden;
        background: <?= cpl_card_escape($cardBgColor); ?>;
        display: flex;
        flex-direction: column;
        min-height: 100%;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__image {
        width: 100%;
        height: <?= cpl_card_escape($imageHeight); ?>;
        object-fit: cover;
        display: block;
        background: #efefef;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__content {
        padding: 12px 11px 10px;
        display: flex;
        flex-direction: column;
        gap: 0;
        flex: 1;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__date {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 600;
        color: <?= cpl_card_escape($dateColor); ?>;
        margin-bottom: 10px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__title {
        font-size: 13px;
        font-weight: 700;
        line-height: 1.24;
        margin: 0 0 14px;
        min-height: <?= cpl_card_escape($titleMinHeight); ?>;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__button {
        height: 30px;
        border: none;
        border-radius: 12px;
        padding: 0 10px;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        line-height: 1;
        transition: .2s ease;
        text-decoration: none;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__button svg {
        flex-shrink: 0;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__button--secondary {
        background: <?= cpl_card_escape($secondaryColor); ?>;
        color: #fff;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__button--secondary:hover {
        background: <?= cpl_card_escape($secondaryHoverColor); ?>;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__button--primary {
        background: <?= cpl_card_escape($primaryColor); ?>;
        color: #fff;
        margin-left: auto;
    }

    .<?= cpl_card_escape($cardClass); ?> .cpl-event-card-component__button--primary:hover {
        background: <?= cpl_card_escape($primaryHoverColor); ?>;
    }
</style>

<article class="<?= cpl_card_escape($cardClass); ?> <?= cpl_card_escape($extraClass); ?>">
    <?php if ($image): ?>
        <img
            src="<?= cpl_card_escape($image); ?>"
            alt="<?= cpl_card_escape($imageAlt); ?>"
            class="cpl-event-card-component__image"
            <?php if ($fallbackImage): ?>onerror="this.src='<?= cpl_card_escape($fallbackImage); ?>'"<?php endif; ?>
        >
    <?php endif; ?>

    <div class="cpl-event-card-component__content">
        <?php if ($date): ?>
            <span class="cpl-event-card-component__date">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none">
                    <path d="M8 2V5" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    <path d="M16 2V5" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    <path d="M3 9H21" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    <rect x="3" y="4" width="18" height="17" rx="3" stroke="currentColor" stroke-width="2" />
                </svg>
                <?= cpl_card_escape($date); ?>
            </span>
        <?php endif; ?>

        <h3 class="cpl-event-card-component__title"><?= cpl_card_escape($title); ?></h3>

        <?php if ($showDownload || $showView): ?>
            <div class="cpl-event-card-component__actions">
                <?php if ($showDownload): ?>
                    <a href="<?= cpl_card_escape($downloadHref ?: '#'); ?>" class="cpl-event-card-component__button cpl-event-card-component__button--secondary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                            <path d="M12 3V14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M7 10L12 15L17 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M5 19H19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <?= cpl_card_escape($downloadLabel); ?>
                    </a>
                <?php endif; ?>

                <?php if ($showView): ?>
                    <a href="<?= cpl_card_escape($viewHref ?: '#'); ?>" class="cpl-event-card-component__button cpl-event-card-component__button--primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                            <path d="M2 12S5.5 5 12 5S22 12 22 12S18.5 19 12 19S2 12 2 12Z" stroke="currentColor" stroke-width="2"/>
                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                        </svg>
                        <?= cpl_card_escape($viewLabel); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</article>

    <?php
    return;
}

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
