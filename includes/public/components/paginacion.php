<?php
$totalItems = max(0, (int) ($totalItems ?? $totalRegistros ?? 0));
$itemsPerPage = max(1, (int) ($itemsPerPage ?? $itemsPorPagina ?? $limit ?? 10));
$currentPage = max(1, (int) ($currentPage ?? $paginaActual ?? $page ?? 1));
$totalPages = isset($totalPages)
    ? max(1, (int) $totalPages)
    : (isset($totalPaginas) ? max(1, (int) $totalPaginas) : max(1, (int) ceil($totalItems / $itemsPerPage)));

$currentPage = min($currentPage, $totalPages);
$maxNumbers = max(3, (int) ($maxNumbers ?? 6));
$pageParam = $pageParam ?? 'page';
$baseUrl = $baseUrl ?? '';
$queryParams = $queryParams ?? $_GET;
$urlBuilder = $urlBuilder ?? null;
$showWhenSinglePage = $showWhenSinglePage ?? false;
$useTextButtons = $useTextButtons ?? false;
$previousLabel = $previousLabel ?? 'Anterior';
$nextLabel = $nextLabel ?? 'Siguiente';
$ariaLabel = $ariaLabel ?? 'Paginación';
$extraClass = $extraClass ?? '';
$buttonClass = $buttonClass ?? '';
$activeClass = $activeClass ?? '';
$disabledClass = $disabledClass ?? '';
$ellipsisClass = $ellipsisClass ?? '';

$bgColor = $bgColor ?? '#D9D9D9';
$textColor = $textColor ?? '#6F7693';
$activeBgColor = $activeBgColor ?? '#C90000';
$activeTextColor = $activeTextColor ?? '#FFFFFF';
$disabledBgColor = $disabledBgColor ?? '#D9D9D9';
$disabledTextColor = $disabledTextColor ?? '#A6A6A6';
$hoverBgColor = $hoverBgColor ?? '#C90000';
$hoverTextColor = $hoverTextColor ?? '#FFFFFF';
$focusBorderColor = $focusBorderColor ?? '#D6DCFF';

$instanceClass = 'paginacion-' . uniqid();

$buildUrl = static function (int $targetPage) use ($urlBuilder, $baseUrl, $queryParams, $pageParam): string {
    if (is_callable($urlBuilder)) {
        return (string) call_user_func($urlBuilder, $targetPage);
    }

    $params = array_merge((array) $queryParams, [$pageParam => $targetPage]);
    $query = http_build_query($params);

    if ($baseUrl !== '') {
        return $baseUrl . ($query !== '' ? '?' . $query : '');
    }

    return '?' . $query;
};

$addUniquePage = static function (array &$pages, int $page) use ($totalPages): void {
    if ($page >= 1 && $page <= $totalPages && !in_array($page, $pages, true)) {
        $pages[] = $page;
    }
};

$buildPageItems = static function () use ($currentPage, $totalPages, $maxNumbers, $addUniquePage): array {
    if ($totalPages <= $maxNumbers) {
        return range(1, $totalPages);
    }

    $pages = [];

    if ($currentPage <= $maxNumbers - 2) {
        for ($i = 1; $i <= $maxNumbers - 1; $i++) {
            $addUniquePage($pages, $i);
        }

        $pages[] = '...';
        $addUniquePage($pages, $totalPages);

        return $pages;
    }

    if ($currentPage >= $totalPages - ($maxNumbers - 3)) {
        $addUniquePage($pages, 1);
        $pages[] = '...';

        for ($i = $totalPages - ($maxNumbers - 2); $i <= $totalPages; $i++) {
            $addUniquePage($pages, $i);
        }

        return $pages;
    }

    $addUniquePage($pages, 1);
    $pages[] = '...';

    $middleSlots = max(1, $maxNumbers - 2);
    $start = $currentPage - (int) floor($middleSlots / 2);
    $end = $start + $middleSlots - 1;

    for ($i = $start; $i <= $end; $i++) {
        $addUniquePage($pages, $i);
    }

    $pages[] = '...';
    $addUniquePage($pages, $totalPages);

    return $pages;
};

$items = $buildPageItems();

if (!$showWhenSinglePage && $totalPages <= 1) {
    return;
}
?>

<style>
    .<?= $instanceClass; ?> {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
    }

    .<?= $instanceClass; ?> .paginacion__item {
        min-width: 32px;
        height: 32px;
        padding: 0 9px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: <?= htmlspecialchars($textColor, ENT_QUOTES, 'UTF-8'); ?>;
        background: transparent;
        border: 1px solid transparent;
        font-size: 14px;
        font-weight: 400;
        line-height: 1;
        text-decoration: none;
        transition: color 180ms ease, background-color 180ms ease, border-color 180ms ease;
    }

    .<?= $instanceClass; ?> .paginacion__item:hover {
        color: <?= htmlspecialchars($hoverTextColor, ENT_QUOTES, 'UTF-8'); ?>;
        background: <?= htmlspecialchars($hoverBgColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass; ?> .paginacion__item:focus-visible {
        outline: none;
        border-color: <?= htmlspecialchars($focusBorderColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass; ?> .paginacion__item--active {
        color: <?= htmlspecialchars($activeTextColor, ENT_QUOTES, 'UTF-8'); ?>;
        background: <?= htmlspecialchars($activeBgColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass; ?> .paginacion__item--arrow {
        color: <?= htmlspecialchars($textColor, ENT_QUOTES, 'UTF-8'); ?>;
        background: <?= htmlspecialchars($bgColor, ENT_QUOTES, 'UTF-8'); ?>;
    }

    .<?= $instanceClass; ?> .paginacion__item--disabled {
        color: <?= htmlspecialchars($disabledTextColor, ENT_QUOTES, 'UTF-8'); ?>;
        background: <?= htmlspecialchars($disabledBgColor, ENT_QUOTES, 'UTF-8'); ?>;
        pointer-events: none;
        cursor: not-allowed;
    }

    .<?= $instanceClass; ?> .paginacion__ellipsis {
        min-width: 22px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: <?= htmlspecialchars($textColor, ENT_QUOTES, 'UTF-8'); ?>;
        font-size: 14px;
        line-height: 1;
    }

    .<?= $instanceClass; ?> .paginacion__icon {
        width: 11px;
        height: 11px;
        border-top: 3px solid currentColor;
        border-right: 3px solid currentColor;
    }

    .<?= $instanceClass; ?> .paginacion__icon--prev {
        transform: rotate(-135deg);
        margin-left: 4px;
    }

    .<?= $instanceClass; ?> .paginacion__icon--next {
        transform: rotate(45deg);
        margin-right: 4px;
    }

    @media (max-width: 640px) {
        .<?= $instanceClass; ?> {
            gap: 8px;
        }

        .<?= $instanceClass; ?> .paginacion__item {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            font-size: 13px;
        }

        .<?= $instanceClass; ?> .paginacion__ellipsis {
            min-width: 20px;
            height: 30px;
            font-size: 13px;
        }
    }
</style>

<nav class="<?= htmlspecialchars(trim($instanceClass . ' ' . $extraClass), ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?= htmlspecialchars((string) $ariaLabel, ENT_QUOTES, 'UTF-8'); ?>">
    <?php $previousDisabled = $currentPage <= 1; ?>
    <?php $previousUrl = $previousDisabled ? '#' : $buildUrl($currentPage - 1); ?>
    <a
        href="<?= htmlspecialchars($previousUrl, ENT_QUOTES, 'UTF-8'); ?>"
        class="<?= htmlspecialchars(trim('paginacion__item paginacion__item--arrow ' . ($previousDisabled ? 'paginacion__item--disabled ' . $disabledClass : '') . ' ' . $buttonClass), ENT_QUOTES, 'UTF-8'); ?>"
        aria-label="<?= htmlspecialchars((string) $previousLabel, ENT_QUOTES, 'UTF-8'); ?>"
        <?= !$previousDisabled ? 'onclick="window.location.href=this.href; return false;"' : ''; ?>
        <?= $previousDisabled ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
    >
        <?php if ($useTextButtons): ?>
            <?= htmlspecialchars((string) $previousLabel, ENT_QUOTES, 'UTF-8'); ?>
        <?php else: ?>
            <span class="paginacion__icon paginacion__icon--prev" aria-hidden="true"></span>
        <?php endif; ?>
    </a>

    <?php foreach ($items as $item): ?>
        <?php if ($item === '...'): ?>
            <span class="<?= htmlspecialchars(trim('paginacion__ellipsis ' . $ellipsisClass), ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true">...</span>
        <?php else: ?>
            <?php $isActive = (int) $item === $currentPage; ?>
            <?php $itemUrl = $buildUrl((int) $item); ?>
            <a
                href="<?= htmlspecialchars($itemUrl, ENT_QUOTES, 'UTF-8'); ?>"
                class="<?= htmlspecialchars(trim('paginacion__item ' . ($isActive ? 'paginacion__item--active ' . $activeClass : '') . ' ' . $buttonClass), ENT_QUOTES, 'UTF-8'); ?>"
                aria-label="Página <?= (int) $item; ?>"
                <?= !$isActive ? 'onclick="window.location.href=this.href; return false;"' : ''; ?>
                <?= $isActive ? 'aria-current="page"' : ''; ?>
            >
                <?= (int) $item; ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php $nextDisabled = $currentPage >= $totalPages; ?>
    <?php $nextUrl = $nextDisabled ? '#' : $buildUrl($currentPage + 1); ?>
    <a
        href="<?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8'); ?>"
        class="<?= htmlspecialchars(trim('paginacion__item paginacion__item--arrow ' . ($nextDisabled ? 'paginacion__item--disabled ' . $disabledClass : '') . ' ' . $buttonClass), ENT_QUOTES, 'UTF-8'); ?>"
        aria-label="<?= htmlspecialchars((string) $nextLabel, ENT_QUOTES, 'UTF-8'); ?>"
        <?= !$nextDisabled ? 'onclick="window.location.href=this.href; return false;"' : ''; ?>
        <?= $nextDisabled ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
    >
        <?php if ($useTextButtons): ?>
            <?= htmlspecialchars((string) $nextLabel, ENT_QUOTES, 'UTF-8'); ?>
        <?php else: ?>
            <span class="paginacion__icon paginacion__icon--next" aria-hidden="true"></span>
        <?php endif; ?>
    </a>
</nav>
