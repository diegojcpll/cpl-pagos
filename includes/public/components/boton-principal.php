<?php
$icon = $icon ?? null;
$slot = $slot ?? 'Botón';
$slotIsHtml = $slotIsHtml ?? false;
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
        border-width: 1px;
    }

    .<?= $buttonClass ?>:hover {
        color: <?= htmlspecialchars($hoverTextColor, ENT_QUOTES, 'UTF-8'); ?>;
        background-color: <?= htmlspecialchars($hoverBgColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-color: <?= htmlspecialchars($hoverTextColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-style: solid;
        border-width: 1px;
    }

    .<?= $buttonClass ?> .btn-principal__icon {
        background-color: <?= htmlspecialchars($iconColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $buttonClass ?>:hover .btn-principal__icon {
        background-color: <?= htmlspecialchars($iconHoverColor, ENT_QUOTES, 'UTF-8'); ?>;
    }
</style>

<?php if ($normalizedTag === 'button'): ?>
    <button<?= $buttonAttrString; ?> type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center gap-[8px] min-h-[44px] px-[18px] py-[10px]
           text-[14px] font-semibold leading-none
           border rounded-lg box-border
           transition-colors duration-300 
           group <?= htmlspecialchars($buttonClass, ENT_QUOTES, 'UTF-8'); ?> <?= htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8'); ?>">
    <?php else: ?>
        <a<?= $buttonAttrString; ?> href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex items-center gap-[8px] min-h-[44px] px-[18px] py-[10px]
           text-[14px] font-semibold leading-none
           border rounded-lg box-border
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

        <?= $slotIsHtml ? $slot : htmlspecialchars($slot, ENT_QUOTES, 'UTF-8'); ?>

        <?php if ($normalizedTag === 'button'): ?>
            </button>
        <?php else: ?>
            </a>
        <?php endif; ?>