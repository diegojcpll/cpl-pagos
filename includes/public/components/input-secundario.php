<?php
$tag = $tag ?? 'input';
$type = $type ?? 'text';
$name = $name ?? '';
$id = $id ?? null;
$inputValue = $inputValue ?? '';
$placeholder = $placeholder ?? '';
$extraClass = $extraClass ?? '';
$label = $label ?? null;
$labelClass = $labelClass ?? '';
$required = $required ?? false;
$disabled = $disabled ?? false;
$readonly = $readonly ?? false;
$autocomplete = $autocomplete ?? null;
$inputmode = $inputmode ?? null;
$maxlength = $maxlength ?? null;
$pattern = $pattern ?? null;
$rows = $rows ?? 3;

$iconLeft = $iconLeft ?? null;
$iconRight = $iconRight ?? null;

$bgColor = $bgColor ?? '#FFFFFF';
$textColor = $textColor ?? '#1A1A1A';
$borderColor = $borderColor ?? '#D1D5DB';
$focusBorderColor = $focusBorderColor ?? '#C90000';
$placeholderColor = $placeholderColor ?? '#9CA3AF';
$iconColor = $iconColor ?? '#6B7280';
$iconFocusColor = $iconFocusColor ?? $focusBorderColor;

$normalizedTag = strtolower((string) $tag);
if (!in_array($normalizedTag, ['input', 'textarea'], true)) {
    $normalizedTag = 'input';
}

$instanceClass = 'input-secundario-' . uniqid();
$fieldClass = 'w-full rounded-lg border-2 box-border transition-colors duration-300 text-[13px]';

if ($normalizedTag === 'textarea') {
    $fieldClass .= ' min-h-[96px] px-[10px] py-[10px] resize-y';
} else {
    $fieldClass .= ' h-[32px] px-[10px]';
}

if ($iconLeft) {
    $fieldClass .= ' pl-[34px]';
}

if ($iconRight) {
    $fieldClass .= ' pr-[34px]';
}

$fieldClass .= ' ' . trim($extraClass);

$attrList = [];
$attrList[] = 'name="' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '"';

if ($id !== null && $id !== '') {
    $attrList[] = 'id="' . htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8') . '"';
}

if ($placeholder !== '') {
    $attrList[] = 'placeholder="' . htmlspecialchars((string) $placeholder, ENT_QUOTES, 'UTF-8') . '"';
}

if ($normalizedTag === 'input') {
    $attrList[] = 'type="' . htmlspecialchars((string) $type, ENT_QUOTES, 'UTF-8') . '"';
    $attrList[] = 'value="' . htmlspecialchars((string) $inputValue, ENT_QUOTES, 'UTF-8') . '"';
} else {
    $attrList[] = 'rows="' . max(1, (int) $rows) . '"';
}

if ($required) {
    $attrList[] = 'required';
}

if ($disabled) {
    $attrList[] = 'disabled';
}

if ($readonly) {
    $attrList[] = 'readonly';
}

if ($autocomplete !== null && $autocomplete !== '') {
    $attrList[] = 'autocomplete="' . htmlspecialchars((string) $autocomplete, ENT_QUOTES, 'UTF-8') . '"';
}

if ($inputmode !== null && $inputmode !== '') {
    $attrList[] = 'inputmode="' . htmlspecialchars((string) $inputmode, ENT_QUOTES, 'UTF-8') . '"';
}

if ($maxlength !== null && $maxlength !== '') {
    $attrList[] = 'maxlength="' . max(1, (int) $maxlength) . '"';
}

if ($pattern !== null && $pattern !== '') {
    $attrList[] = 'pattern="' . htmlspecialchars((string) $pattern, ENT_QUOTES, 'UTF-8') . '"';
}

$attrString = implode(' ', $attrList);
?>

<style>
    .<?= $instanceClass ?> .input-secundario__field {
        color: <?= htmlspecialchars($textColor, ENT_QUOTES, 'UTF-8'); ?>;
        background-color: <?= htmlspecialchars($bgColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-color: <?= htmlspecialchars($borderColor, ENT_QUOTES, 'UTF-8'); ?>;
        box-shadow: none !important;
    }

    .<?= $instanceClass ?> .input-secundario__field::placeholder {
        color: <?= htmlspecialchars($placeholderColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass ?> .input-secundario__field:focus {
        border-color: <?= htmlspecialchars($focusBorderColor, ENT_QUOTES, 'UTF-8'); ?>;
        outline: none;
    }

    .<?= $instanceClass ?> .input-secundario__icon {
        background-color: <?= htmlspecialchars($iconColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass ?>:focus-within .input-secundario__icon {
        background-color: <?= htmlspecialchars($iconFocusColor, ENT_QUOTES, 'UTF-8'); ?>;
    }
</style>

<div class="<?= htmlspecialchars($instanceClass, ENT_QUOTES, 'UTF-8'); ?> w-full">
    <?php if ($label !== null && $label !== ''): ?>
        <label<?= ($id !== null && $id !== '') ? ' for="' . htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8') . '"' : ''; ?> class="block mb-1.5 text-[13px] font-bold text-black <?= htmlspecialchars($labelClass, ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8'); ?>
        </label>
    <?php endif; ?>

    <div class="relative w-full">
        <?php if ($iconLeft): ?>
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 w-4 h-4 input-secundario__icon pointer-events-none"
                  style="mask: url('<?= htmlspecialchars((string) $iconLeft, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center; -webkit-mask: url('<?= htmlspecialchars((string) $iconLeft, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center; mask-size: 88% 88%; -webkit-mask-size: 88% 88%;"></span>
        <?php endif; ?>

        <?php if ($normalizedTag === 'textarea'): ?>
            <textarea class="input-secundario__field <?= htmlspecialchars(trim($fieldClass), ENT_QUOTES, 'UTF-8'); ?>" <?= $attrString ?>><?= htmlspecialchars((string) $inputValue, ENT_QUOTES, 'UTF-8'); ?></textarea>
        <?php else: ?>
            <input class="input-secundario__field <?= htmlspecialchars(trim($fieldClass), ENT_QUOTES, 'UTF-8'); ?>" <?= $attrString ?>>
        <?php endif; ?>

        <?php if ($iconRight): ?>
            <span class="absolute right-2.5 top-1/2 -translate-y-1/2 w-4 h-4 input-secundario__icon pointer-events-none"
                  style="mask: url('<?= htmlspecialchars((string) $iconRight, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center; -webkit-mask: url('<?= htmlspecialchars((string) $iconRight, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center; mask-size: 88% 88%; -webkit-mask-size: 88% 88%;"></span>
        <?php endif; ?>
    </div>
</div>
