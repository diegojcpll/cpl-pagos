
<?php
$icon = $icon ?? null;
$slot = $slot ?? 'Botón';
$tag = $tag ?? 'a';
$type = $type ?? 'button';
$href = $href ?? '#';
$id = $id ?? null;
$onclick = $onclick ?? null;
$disabled = $disabled ?? false;
$title = $title ?? null;
$ariaLabel = $ariaLabel ?? null;
$attributes = $attributes ?? [];
$extraClass = $extraClass ?? '';

$bgColor = $bgColor ?? '#C90000';
$textColor = $textColor ?? '#FFFFFF';
$borderColor = $borderColor ?? $bgColor;
$hoverBgColor = $hoverBgColor ?? '#FFFFFF';
$hoverTextColor = $hoverTextColor ?? $bgColor;
$iconColor = $iconColor ?? $textColor;
$iconHoverColor = $iconHoverColor ?? $hoverTextColor;

$buttonClass = 'btn-terciario-' . uniqid();
$normalizedTag = strtolower((string) $tag);

if (!in_array($normalizedTag, ['a', 'button'], true)) {
    $normalizedTag = 'a';
}

$renderButtonAttributes = static function (array $attrs): string {
    $html = [];
    foreach ($attrs as $key => $value) {
        if ($value === null || $value === false) {
            continue;
        }
        $safeKey = preg_replace('/[^a-zA-Z0-9_:\-]/', '', (string) $key);
        if ($safeKey === '') {
            continue;
        }
        if ($value === true) {
            $html[] = $safeKey;
            continue;
        }
        $html[] = $safeKey . '="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"';
    }
    return implode(' ', $html);
};

$buttonAttrs = [];
if ($id !== null && $id !== '') {
    $buttonAttrs['id'] = $id;
}
if ($onclick !== null && $onclick !== '') {
    $buttonAttrs['onclick'] = $onclick;
}
if ($title !== null && $title !== '') {
    $buttonAttrs['title'] = $title;
}
if ($ariaLabel !== null && $ariaLabel !== '') {
    $buttonAttrs['aria-label'] = $ariaLabel;
}
if ($disabled) {
    $buttonAttrs['disabled'] = true;
    $buttonAttrs['aria-disabled'] = 'true';
}
$buttonAttrs = array_merge($buttonAttrs, (array) $attributes);
$buttonAttrString = $renderButtonAttributes($buttonAttrs);
$buttonAttrString = $buttonAttrString !== '' ? ' ' . $buttonAttrString : '';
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

    .<?= $buttonClass ?> .btn-terciario__icon {
        background-color: <?= htmlspecialchars($iconColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $buttonClass ?>:hover .btn-terciario__icon {
        background-color: <?= htmlspecialchars($iconHoverColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $buttonClass ?>.cpl-card-lista__button {
        gap: 4px !important;
        padding-left: 14px !important;
        padding-right: 14px !important;
    }

    .<?= $buttonClass ?>.cpl-card-lista__button .btn-terciario__icon {
        width: 24px;
        height: 22px;
        flex-basis: 24px;
        display: block;
    }

    .<?= $buttonClass ?>.cpl-card-lista__button .btn-terciario__label {
        display: block;
        line-height: 1;
    }
</style>

<?php if ($normalizedTag === 'button'): ?>
<button<?= $buttonAttrString; ?> type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center justify-center gap-[4px] h-[32px] px-[8px] py-0 
           text-[15px] leading-none font-medium 
           border-2 rounded-lg box-border
           transition-colors duration-300 
           group <?= htmlspecialchars($buttonClass, ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8'); ?>">
<?php else: ?>
<a<?= $buttonAttrString; ?> href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center justify-center gap-[4px] h-[32px] px-[8px] py-0 
           text-[15px] leading-none font-medium 
           border-2 rounded-lg box-border
           transition-colors duration-300 
           group <?= htmlspecialchars($buttonClass, ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8'); ?>">
<?php endif; ?>

    <?php if ($icon): ?>
        <span class="w-4 h-4 shrink-0 btn-terciario__icon transition-colors"
             style="mask: url('<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center;
                    -webkit-mask: url('<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center;
                    mask-position: center;
                    -webkit-mask-position: center;
                    mask-size: 88% 88%;
                    -webkit-mask-size: 88% 88%;">
        </span>
    <?php endif; ?>

    <span class="btn-terciario__label"><?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8'); ?></span>

<?php if ($normalizedTag === 'button'): ?>
</button>
<?php else: ?>
</a>
<?php endif; ?>
