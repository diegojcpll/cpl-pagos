<?php
$basePath = $basePath ?? (defined('BASE_PATH') ? BASE_PATH : '');

$emptyTitle = $emptyTitle ?? 'No hay más eventos';
$emptyDescription = $emptyDescription ?? 'No hay más eventos';
$emptyDateLabel = $emptyDateLabel ?? 'Próximamente';

$emptyImage = $emptyImage ?? 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="800" height="530"%3E%3Crect width="100%25" height="100%25" fill="%23eeeeee"/%3E%3C/svg%3E';

$emptyExtraClass = $emptyExtraClass ?? 'cpl-daily-card-component cpl-daily-card-placeholder-component';
$emptyComponent = $emptyComponent ?? 'card-principal';

$emptyCardWidth = $emptyCardWidth ?? '100%';
$emptyCardHeight = $emptyCardHeight ?? 'auto';
$emptyImageHeight = $emptyImageHeight ?? '130px';
$emptyContentPadding = $emptyContentPadding ?? '12px 10px 10px';

/* Cards de relleno: ambos botones sin ícono y con texto en dos líneas */
$emptyDownloadLabel = "Sin\nDocumento";
$emptyViewLabel = "Sin\nDocumento";

$emptyDownloadBgColor = $emptyDownloadBgColor ?? '#B8B8B8';
$emptyViewBgColor = $emptyViewBgColor ?? '#C90000';

if (!function_exists('renderCardPrincipal')) {
    function renderCardPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include __DIR__ . '/card-principal.php';
    }
}

renderCardPrincipal([
    'basePath' => $basePath,

    'component' => $emptyComponent,
    'extraClass' => $emptyExtraClass,

    'title' => $emptyTitle,
    'subtitle' => $emptyDescription,
    'description' => $emptyDescription,

    'etiqueta' => $emptyDateLabel,
    'etiquetaIcon' => $basePath . '/assets/img/calendar.svg',

    'image' => $emptyImage,
    'imageAlt' => $emptyTitle,
    'fallbackImage' => $emptyImage,

    'downloadHref' => '#',
    'viewHref' => '#',

    'downloadLabel' => $emptyDownloadLabel,
    'viewLabel' => $emptyViewLabel,

    'downloadIcon' => '',
    'viewIcon' => '',

    'showDownload' => true,
    'showView' => true,
    'showSubtitle' => true,

    'downloadBgColor' => $emptyDownloadBgColor,
    'viewBgColor' => $emptyViewBgColor,

    'cardWidth' => $emptyCardWidth,
    'cardHeight' => $emptyCardHeight,
    'imageHeight' => $emptyImageHeight,
    'contentPadding' => $emptyContentPadding,

    'downloadAttributes' => [
        'data-disabled' => 'true',
        'aria-disabled' => 'true',
        'role' => 'link',
        'title' => 'No hay documento disponible',
        'data-action' => 'descargar',
        'class' => 'no-icon',
    ],

    'viewAttributes' => [
        'data-disabled' => 'true',
        'aria-disabled' => 'true',
        'role' => 'link',
        'title' => 'No hay enlace disponible',
        'data-action' => 'visualizar',
        'class' => 'no-icon',
    ],
]);