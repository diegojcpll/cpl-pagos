<?php
$name = $name ?? 'buscar';
$id = $id ?? null;
$inputValue = $inputValue ?? '';
$placeholder = $placeholder ?? 'Busca algo de tu interés...';
$action = $action ?? '';
$method = strtoupper((string) ($method ?? 'GET'));
$useForm = $useForm ?? true;
$formId = $formId ?? null;
$formClass = $formClass ?? '';
$extraClass = $extraClass ?? '';
$inputClass = $inputClass ?? '';
$buttonClass = $buttonClass ?? '';
$label = $label ?? null;
$labelClass = $labelClass ?? '';
$buttonLabel = $buttonLabel ?? 'Buscar';
$icon = $icon ?? (($basePath ?? '') . '/assets/img/magnifyingglass.svg');
$variant = strtolower((string) ($variant ?? 'principal'));
$loading = $loading ?? false;

$required = $required ?? false;
$disabled = $disabled ?? false;
$readonly = $readonly ?? false;
$autocomplete = $autocomplete ?? 'off';
$inputmode = $inputmode ?? 'search';
$maxlength = $maxlength ?? null;
$pattern = $pattern ?? null;
$autofocus = $autofocus ?? false;

$onSubmitJs = $onSubmitJs ?? null;
$onInputJs = $onInputJs ?? null;
$onChangeJs = $onChangeJs ?? null;
$onFocusJs = $onFocusJs ?? null;
$onBlurJs = $onBlurJs ?? null;
$onSearchClickJs = $onSearchClickJs ?? null;

$attributes = $attributes ?? [];
$formAttributes = $formAttributes ?? [];

$bgColor = $bgColor ?? '#FFFFFF';
$textColor = $textColor ?? '#1A1A1A';
$borderColor = $borderColor ?? '#D9D9D9';
$focusBorderColor = $focusBorderColor ?? '#D70000';
$placeholderColor = $placeholderColor ?? '#A3A3A3';
$iconColor = $iconColor ?? '#A3A3A3';
$iconFocusColor = $iconFocusColor ?? $focusBorderColor;
$iconFilledColor = $iconFilledColor ?? $focusBorderColor;
$loadingColor = $loadingColor ?? $focusBorderColor;

if (!in_array($method, ['GET', 'POST'], true)) {
    $method = 'GET';
}

$sizes = [
    'principal' => [
        'height' => 'h-[48px]',
        'px' => 'px-[12px]',
        'pr' => 'pr-[48px]',
        'text' => 'text-[16px]',
        'border' => 'border-2',
        'buttonWidth' => 'w-[44px]',
        'iconSize' => 'w-6 h-6',
        'right' => 'right-0',
        'label' => 'text-[13px]',
    ],
    'secundario' => [
        'height' => 'h-[40px]',
        'px' => 'px-[10px]',
        'pr' => 'pr-[42px]',
        'text' => 'text-[14px]',
        'border' => 'border-[2px]',
        'buttonWidth' => 'w-[40px]',
        'iconSize' => 'w-5 h-5',
        'right' => 'right-0',
        'label' => 'text-[13px]',
    ],
    'terciario' => [
        'height' => 'h-[32px]',
        'px' => 'px-[10px]',
        'pr' => 'pr-[38px]',
        'text' => 'text-[13px]',
        'border' => 'border',
        'buttonWidth' => 'w-[36px]',
        'iconSize' => 'w-5 h-5',
        'right' => 'right-0',
        'label' => 'text-[12px]',
    ],
];

if (!array_key_exists($variant, $sizes)) {
    $variant = 'principal';
}

$config = $sizes[$variant];
$instanceClass = 'barra-busqueda-' . uniqid();
$hasValueClass = trim((string) $inputValue) !== '' ? 'barra-busqueda--filled' : '';

$renderAttributes = static function (array $attrs): string {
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

$inputAttrs = [
    'type' => 'search',
    'name' => $name,
    'value' => $inputValue,
    'placeholder' => $placeholder,
    'aria-label' => $buttonLabel,
];

if ($id !== null && $id !== '') {
    $inputAttrs['id'] = $id;
}

if ($required) {
    $inputAttrs['required'] = true;
}

if ($disabled) {
    $inputAttrs['disabled'] = true;
}

if ($readonly) {
    $inputAttrs['readonly'] = true;
}

if ($autocomplete !== null && $autocomplete !== '') {
    $inputAttrs['autocomplete'] = $autocomplete;
}

if ($inputmode !== null && $inputmode !== '') {
    $inputAttrs['inputmode'] = $inputmode;
}

if ($maxlength !== null && $maxlength !== '') {
    $inputAttrs['maxlength'] = max(1, (int) $maxlength);
}

if ($pattern !== null && $pattern !== '') {
    $inputAttrs['pattern'] = $pattern;
}

if ($autofocus) {
    $inputAttrs['autofocus'] = true;
}

if ($onInputJs !== null && $onInputJs !== '') {
    $inputAttrs['oninput'] = $onInputJs;
}

if ($onChangeJs !== null && $onChangeJs !== '') {
    $inputAttrs['onchange'] = $onChangeJs;
}

if ($onFocusJs !== null && $onFocusJs !== '') {
    $inputAttrs['onfocus'] = $onFocusJs;
}

if ($onBlurJs !== null && $onBlurJs !== '') {
    $inputAttrs['onblur'] = $onBlurJs;
}

$inputAttrs = array_merge($inputAttrs, (array) $attributes);

$formAttrs = [
    'action' => $action,
    'method' => strtolower($method),
    'role' => 'search',
];

if ($formId !== null && $formId !== '') {
    $formAttrs['id'] = $formId;
}

if ($onSubmitJs !== null && $onSubmitJs !== '') {
    $formAttrs['onsubmit'] = $onSubmitJs;
}

$formAttrs = array_merge($formAttrs, (array) $formAttributes);

$wrapperClasses = trim($instanceClass . ' ' . $hasValueClass . ' w-full ' . $extraClass);
$fieldClasses = trim('barra-busqueda__field w-full ' . $config['height'] . ' ' . $config['px'] . ' ' . $config['pr'] . ' ' . $config['text'] . ' font-normal rounded-lg ' . $config['border'] . ' box-border transition-colors duration-300 ' . $inputClass);
$buttonClasses = trim('barra-busqueda__button absolute top-0 ' . $config['right'] . ' ' . $config['height'] . ' ' . $config['buttonWidth'] . ' inline-flex items-center justify-center rounded-r-lg transition-colors duration-300 ' . $buttonClass);
?>

<style>
    .<?= $instanceClass ?> .barra-busqueda__field {
        color: <?= htmlspecialchars($textColor, ENT_QUOTES, 'UTF-8'); ?>;
        background-color: <?= htmlspecialchars($bgColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-color: <?= htmlspecialchars($borderColor, ENT_QUOTES, 'UTF-8'); ?>;
        box-shadow: none !important;
    }

    .<?= $instanceClass ?> .barra-busqueda__field::placeholder {
        color: <?= htmlspecialchars($placeholderColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass ?> .barra-busqueda__field:focus {
        border-color: <?= htmlspecialchars($focusBorderColor, ENT_QUOTES, 'UTF-8'); ?>;
        outline: none;
    }

    .<?= $instanceClass ?> .barra-busqueda__icon {
        background-color: <?= htmlspecialchars($iconColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass ?>:focus-within .barra-busqueda__icon {
        background-color: <?= htmlspecialchars($iconFocusColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass ?>.barra-busqueda--filled .barra-busqueda__icon {
        background-color: <?= htmlspecialchars($iconFilledColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass ?> .barra-busqueda__loader {
        border-color: <?= htmlspecialchars($loadingColor, ENT_QUOTES, 'UTF-8'); ?>;
        border-top-color: transparent;
    }
</style>

<?php if ($useForm): ?>
<form class="<?= htmlspecialchars(trim('w-full ' . $formClass), ENT_QUOTES, 'UTF-8'); ?>" <?= $renderAttributes($formAttrs); ?>>
<?php endif; ?>
    <div class="<?= htmlspecialchars($wrapperClasses, ENT_QUOTES, 'UTF-8'); ?>">
        <?php if ($label !== null && $label !== ''): ?>
            <!-- <label<?= ($id !== null && $id !== '') ? ' for="' . htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8') . '"' : ''; ?> class="block mb-1.5 font-bold text-black <?= htmlspecialchars($config['label'] . ' ' . $labelClass, ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8'); ?>
            </label> -->
        <?php endif; ?>

        <div class="relative w-full">
            <input class="<?= htmlspecialchars($fieldClasses, ENT_QUOTES, 'UTF-8'); ?>" <?= $renderAttributes($inputAttrs); ?>>

            <button type="<?= $useForm ? 'submit' : 'button'; ?>" class="<?= htmlspecialchars($buttonClasses, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?= htmlspecialchars((string) $buttonLabel, ENT_QUOTES, 'UTF-8'); ?>"<?= ($disabled || $loading) ? ' disabled' : ''; ?><?= ($onSearchClickJs !== null && $onSearchClickJs !== '') ? ' onclick="' . htmlspecialchars((string) $onSearchClickJs, ENT_QUOTES, 'UTF-8') . '"' : ''; ?>>
                <?php if ($loading): ?>
                    <span class="<?= htmlspecialchars($config['iconSize'], ENT_QUOTES, 'UTF-8'); ?> barra-busqueda__loader rounded-full border-[4px] animate-spin"></span>
                <?php else: ?>
                    <span class="<?= htmlspecialchars($config['iconSize'], ENT_QUOTES, 'UTF-8'); ?> barra-busqueda__icon"
                          style="mask: url('<?= htmlspecialchars((string) $icon, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center; -webkit-mask: url('<?= htmlspecialchars((string) $icon, ENT_QUOTES, 'UTF-8'); ?>') no-repeat center; mask-size: 88% 88%; -webkit-mask-size: 88% 88%;"></span>
                <?php endif; ?>
            </button>
        </div>
    </div>
<?php if ($useForm): ?>
</form>
<?php endif; ?>

<script>
    (function () {
        var root = document.querySelector('.<?= $instanceClass ?>');
        if (!root) {
            return;
        }

        var input = root.querySelector('.barra-busqueda__field');
        if (!input) {
            return;
        }

        var syncFilledState = function () {
            root.classList.toggle('barra-busqueda--filled', input.value.trim() !== '');
        };

        input.addEventListener('input', syncFilledState);
        syncFilledState();
    })();
</script>
