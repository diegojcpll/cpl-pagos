<?php
$name = $name ?? '';
$id = $id ?? null;
$selectedValue = $selectedValue ?? '';
$placeholder = $placeholder ?? 'Seleccionar';
$label = $label ?? null;
$labelClass = $labelClass ?? '';
$extraClass = $extraClass ?? '';
$wrapperClass = $wrapperClass ?? 'w-full';
$required = $required ?? false;
$disabled = $disabled ?? false;
$multiple = $multiple ?? false;
$showPlaceholder = $showPlaceholder ?? true;
$size = $size ?? null;
$onChangeJs = $onChangeJs ?? null;

// Opt-in para el intranet: usa el combo estándar del sistema (cs-select, ver
// portal-intranet/public/assets/js/shared/custom-select.js) en lugar del diseño propio de este
// componente. El sitio público no lo activa y sigue exactamente igual.
$estandar = $estandar ?? false;

$options = $options ?? [];
$optionsProvider = $optionsProvider ?? null;
$optionsProviderArgs = $optionsProviderArgs ?? [];

$optionsSql = $optionsSql ?? null;
$optionsSqlParams = $optionsSqlParams ?? [];
$optionValueKey = $optionValueKey ?? 'value';
$optionLabelKey = $optionLabelKey ?? 'label';
$optionDisabledKey = $optionDisabledKey ?? 'disabled';

$bgColor = $bgColor ?? '#FFFFFF';
$textColor = $textColor ?? '#1A1A1A';
$borderColor = $borderColor ?? '#D1D5DB';
$focusBorderColor = $focusBorderColor ?? '#C90000';
$placeholderColor = $placeholderColor ?? '#9CA3AF';
$iconColor = $iconColor ?? '#6B7280';
$iconFocusColor = $iconFocusColor ?? $focusBorderColor;
$dropdownIcon = $dropdownIcon ?? ((($basePath ?? '') !== '' ? $basePath : (defined('MAIN_SITE_URL') ? MAIN_SITE_URL : '')) . '/assets/img/chevron.down.svg');

$instanceClass = 'select-principal-' . uniqid();

$normalizedOptions = [];

$normalizeOption = static function ($option) use ($optionValueKey, $optionLabelKey, $optionDisabledKey) {
    if (is_array($option)) {
        $value = array_key_exists($optionValueKey, $option) ? $option[$optionValueKey] : (array_key_exists('value', $option) ? $option['value'] : '');
        $label = array_key_exists($optionLabelKey, $option) ? $option[$optionLabelKey] : (array_key_exists('label', $option) ? $option['label'] : $value);
        $disabled = array_key_exists($optionDisabledKey, $option) ? (bool) $option[$optionDisabledKey] : (array_key_exists('disabled', $option) ? (bool) $option['disabled'] : false);

        return [
            'value' => (string) $value,
            'label' => (string) $label,
            'disabled' => $disabled,
        ];
    }

    return [
        'value' => (string) $option,
        'label' => (string) $option,
        'disabled' => false,
    ];
};

if (empty($options) && is_callable($optionsProvider)) {
    $providerResult = call_user_func($optionsProvider, $optionsProviderArgs);
    if (is_array($providerResult)) {
        $options = $providerResult;
    }
}

if (empty($options) && !empty($optionsSql) && isset($pdo) && $pdo instanceof PDO) {
    $stmt = $pdo->prepare($optionsSql);
    $stmt->execute($optionsSqlParams);
    $options = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

foreach ((array) $options as $option) {
    $normalizedOptions[] = $normalizeOption($option);
}

$attr = [];
$attr[] = 'name="' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . ($multiple ? '[]' : '') . '"';

if ($id !== null && $id !== '') {
    $attr[] = 'id="' . htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8') . '"';
}

if ($required) {
    $attr[] = 'required';
}

if ($disabled) {
    $attr[] = 'disabled';
}

if ($multiple) {
    $attr[] = 'multiple';
}

if ($size !== null && $size !== '') {
    $attr[] = 'size="' . max(1, (int) $size) . '"';
}

if ($onChangeJs !== null && $onChangeJs !== '') {
    $attr[] = 'onchange="' . htmlspecialchars((string) $onChangeJs, ENT_QUOTES, 'UTF-8') . '"';
}

$attrString = implode(' ', $attr);
$selectedValues = $multiple ? array_map('strval', (array) $selectedValue) : [(string) $selectedValue];
?>

<style>
    .<?= $instanceClass ?> .select-principal__field {
        color: <?= htmlspecialchars($textColor, ENT_QUOTES, 'UTF-8'); ?>;
        background-color: <?= htmlspecialchars($bgColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-color: <?= htmlspecialchars($borderColor, ENT_QUOTES, 'UTF-8'); ?>;
        box-shadow: none !important;
    }

    .<?= $instanceClass ?> .select-principal__field:focus {
        border-color: <?= htmlspecialchars($focusBorderColor, ENT_QUOTES, 'UTF-8'); ?>;
        outline: none;
    }

    .<?= $instanceClass ?> .select-principal__field option[value=""] {
        color: <?= htmlspecialchars($placeholderColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass ?> .select-principal__icon {
        background-color: <?= htmlspecialchars($iconColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass ?>:focus-within .select-principal__icon {
        background-color: <?= htmlspecialchars($iconFocusColor, ENT_QUOTES, 'UTF-8'); ?>;
    }
</style>

<div class="<?= htmlspecialchars(trim($instanceClass . ' ' . $wrapperClass), ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($label !== null && $label !== ''): ?>
        <label<?= ($id !== null && $id !== '') ? ' for="' . htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8') . '"' : ''; ?> class="block mb-1.5 text-[13px] font-bold text-black <?= htmlspecialchars($labelClass, ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8'); ?>
        </label>
    <?php endif; ?>

    <div class="relative w-full">
        <select <?= $estandar ? 'data-cs-select' : 'class="select-principal__field w-full h-[40px] px-[12px] py-0 pr-[42px] leading-[36px] rounded-lg border-2 box-border text-[14px] transition-colors duration-300 appearance-none ' . htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8') . '"' ?> <?= $attrString ?>>
            <?php if (!$multiple && $showPlaceholder): ?>
                <option value=""><?= htmlspecialchars((string) $placeholder, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endif; ?>

            <?php foreach ($normalizedOptions as $option): ?>
                <?php $isSelected = in_array((string) $option['value'], $selectedValues, true); ?>
                <option value="<?= htmlspecialchars((string) $option['value'], ENT_QUOTES, 'UTF-8'); ?>" <?= $isSelected ? 'selected' : ''; ?> <?= $option['disabled'] ? 'disabled' : ''; ?>>
                    <?= htmlspecialchars((string) $option['label'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>

          <?php if (!$estandar): ?>
          <span class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 select-principal__icon pointer-events-none"
              style="mask: url('<?= htmlspecialchars((string) $dropdownIcon, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center; -webkit-mask: url('<?= htmlspecialchars((string) $dropdownIcon, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center; mask-size: 88% 88%; -webkit-mask-size: 88% 88%;"></span>
          <?php endif; ?>
    </div>
</div>
