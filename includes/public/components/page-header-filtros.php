<?php
$pageHeaderTitle = $pageHeaderTitle ?? 'Publicaciones';
$pageHeaderId = $pageHeaderId ?? 'pageHeader';
$pageTitleId = $pageTitleId ?? 'pageTitle';
$pageFiltersId = $pageFiltersId ?? 'pageFilters';

$yearFilterId = $yearFilterId ?? 'yearFilter';
$yearFilterName = $yearFilterName ?? 'anio';
$yearFilterLabel = $yearFilterLabel ?? 'Año de publicación:';
$years = $years ?? $aniosDisponibles ?? [];
$selectedYear = $selectedYear ?? $anioSeleccionado ?? null;

$categoryFilterId = $categoryFilterId ?? 'categoryFilter';
$categoryFilterName = $categoryFilterName ?? 'filtro';
$categoryFilterLabel = $categoryFilterLabel ?? 'Filtrar por:';
$categories = $categories ?? $categoriasDisponibles ?? [];
$selectedCategory = $selectedCategory ?? $filtroSeleccionado ?? '';

$showViewToggle = $showViewToggle ?? true;
$viewToggleId = $viewToggleId ?? 'viewToggleBtn';
$viewToggleTitle = $viewToggleTitle ?? 'Cambiar vista';
$viewToggleAriaLabel = $viewToggleAriaLabel ?? 'Cambiar vista entre lista y cuadrícula';
$assetsBasePath = $basePath ?? '';
$viewToggleIcon = $viewToggleIcon ?? $assetsBasePath . '/assets/img/rectangle.grid.2x2.svg';

$showTopPagination = $showTopPagination ?? true;
$paginationPath = $paginationPath ?? dirname(__DIR__) . '/pagination.php';
$componentsDir = __DIR__;
?>

<section class="page-header" id="<?= htmlspecialchars((string) $pageHeaderId, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="page-header__top">
        <h1 class="page-header__title" id="<?= htmlspecialchars((string) $pageTitleId, ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars((string) $pageHeaderTitle, ENT_QUOTES, 'UTF-8'); ?>
        </h1>

        <div class="page-header__filters" id="<?= htmlspecialchars((string) $pageFiltersId, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="page-header__filter-group">
                <?php
                $name = $yearFilterName;
                $id = $yearFilterId;
                $label = $yearFilterLabel;
                $selectedValue = $selectedYear;
                $placeholder = 'Seleccionar';
                $showPlaceholder = false;
                $wrapperClass = '';
                $options = array_map(static fn ($year): array => [
                    'value' => (string) $year,
                    'label' => (string) $year,
                ], (array) $years);
                include $componentsDir . '/select-principal.php';
                ?>
            </div>

            <div class="page-header__filter-group">
                <?php
                $name = $categoryFilterName;
                $id = $categoryFilterId;
                $label = $categoryFilterLabel;
                $selectedValue = $selectedCategory;
                $placeholder = 'Seleccionar';
                $showPlaceholder = false;
                $wrapperClass = '';
                $options = [];
                foreach ((array) $categories as $value => $optionLabel) {
                    $options[] = [
                        'value' => (string) $value,
                        'label' => (string) $optionLabel,
                    ];
                }
                include $componentsDir . '/select-principal.php';
                ?>
            </div>

            <?php if ($showViewToggle): ?>
                <?php
                $icon = $viewToggleIcon;
                $slot = '';
                $tag = 'button';
                $type = 'button';
                $id = $viewToggleId;
                $attributes = [];
                $extraClass = 'view-toggle';
                $bgColor = '#FFFFFF';
                $textColor = '#000000';
                $borderColor = '#D1D5DB';
                $hoverBgColor = '#F5F5F5';
                $hoverTextColor = '#000000';
                $iconColor = '#000000';
                $iconHoverColor = '#000000';
                include $componentsDir . '/boton-principal.php';
                ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($showTopPagination): ?>
        <?php include $paginationPath; ?>
    <?php endif; ?>
</section>
