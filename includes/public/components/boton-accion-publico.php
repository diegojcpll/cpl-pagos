<?php
$actionLabel = $actionLabel ?? 'Acción';
$actionHref = $actionHref ?? '#';
$actionTag = $actionTag ?? 'a';
$actionType = $actionType ?? 'button';
$actionId = $actionId ?? null;
$actionTitle = $actionTitle ?? null;
$actionExtraClass = $actionExtraClass ?? '';
$actionAttributes = $actionAttributes ?? [];
$actionDisabled = $actionDisabled ?? false;
$actionVariant = $actionVariant ?? 'primary';
$assetsBasePath = $basePath ?? (defined('BASE_PATH') ? BASE_PATH : '');

$variantStyles = [
    'secondary' => [
        'icon' => $assetsBasePath . '/assets/img/iconos/descargar.png',
        'bg' => '#858585',
        'text' => '#FFFFFF',
        'border' => '#858585',
        'hoverBg' => '#FFFFFF',
        'hoverText' => '#858585',
    ],
    'primary' => [
        'icon' => $assetsBasePath . '/assets/img/eye.svg',
        'bg' => '#C90000',
        'text' => '#FFFFFF',
        'border' => '#C90000',
        'hoverBg' => '#FFFFFF',
        'hoverText' => '#C90000',
    ],
];

$style = $variantStyles[$actionVariant] ?? $variantStyles['primary'];

$icon = $actionIcon ?? $style['icon'];
$slot = $actionLabel;
$tag = $actionTag;
$type = $actionType;
$href = $actionHref;
$id = $actionId;
$onclick = null;
$title = $actionTitle;
$ariaLabel = $actionAriaLabel ?? $actionTitle ?? $actionLabel;
$disabled = $actionDisabled;
$attributes = $actionAttributes;
$extraClass = trim($actionExtraClass);
$bgColor = $style['bg'];
$textColor = $style['text'];
$borderColor = $style['border'];
$hoverBgColor = $style['hoverBg'];
$hoverTextColor = $style['hoverText'];
$iconColor = $style['text'];
$iconHoverColor = $style['hoverText'];

include __DIR__ . '/boton-terciario.php';

unset(
    $actionLabel,
    $actionHref,
    $actionTag,
    $actionType,
    $actionId,
    $actionTitle,
    $actionExtraClass,
    $actionAttributes,
    $actionDisabled,
    $actionVariant,
    $actionIcon,
    $actionAriaLabel
);
