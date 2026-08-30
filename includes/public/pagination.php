<?php
/**
 * Pagination Component - Portal Público CPL
 * 
 * Variables requeridas antes de incluir:
 *   $paginaActual   - Número de página actual
 *   $totalPaginas   - Total de páginas
 *   $anioSeleccionado - Año seleccionado (para mantener filtro)
 *   $filtroSeleccionado - Filtro seleccionado (para mantener filtro)
 * 
 * Usa la función buildPageUrl() que debe estar definida en la página padre.
 */

if (!isset($paginaActual)) $paginaActual = 1;
if (!isset($totalPaginas)) $totalPaginas = 1;
if (!isset($anioSeleccionado)) $anioSeleccionado = date('Y');
if (!isset($filtroSeleccionado)) $filtroSeleccionado = '';
?>

<nav class="pagination" aria-label="Paginación">
    <!-- Previous -->
    <a href="<?php echo ($paginaActual > 1) ? buildPageUrl($paginaActual - 1, $anioSeleccionado, $filtroSeleccionado) : '#'; ?>"
       class="pagination__btn <?php echo ($paginaActual <= 1) ? 'pagination__btn--disabled' : ''; ?>"
       aria-label="Página anterior"
       <?php echo ($paginaActual <= 1) ? 'tabindex="-1"' : ''; ?>>
        <i class="fas fa-chevron-left"></i>
    </a>

    <?php
    // Logic to show page numbers: 1, 2, ... , last
    $pagesToShow = [];

    if ($totalPaginas <= 7) {
        // Show all pages
        for ($i = 1; $i <= $totalPaginas; $i++) {
            $pagesToShow[] = $i;
        }
    } else {
        // Always show first 2
        $pagesToShow[] = 1;
        $pagesToShow[] = 2;

        if ($paginaActual > 4) {
            $pagesToShow[] = '...';
        }

        // Pages around current
        $start = max(3, $paginaActual - 1);
        $end = min($totalPaginas - 1, $paginaActual + 1);

        for ($i = $start; $i <= $end; $i++) {
            if (!in_array($i, $pagesToShow)) {
                $pagesToShow[] = $i;
            }
        }

        if ($paginaActual < $totalPaginas - 3) {
            $pagesToShow[] = '...';
        }

        // Always show last
        if (!in_array($totalPaginas, $pagesToShow)) {
            $pagesToShow[] = $totalPaginas;
        }
    }

    foreach ($pagesToShow as $page):
        if ($page === '...'):
    ?>
            <span class="pagination__ellipsis">...</span>
    <?php else: ?>
            <a href="<?php echo buildPageUrl($page, $anioSeleccionado, $filtroSeleccionado); ?>"
               class="pagination__btn <?php echo ($page == $paginaActual) ? 'pagination__btn--active' : ''; ?>"
               aria-label="Página <?php echo $page; ?>"
               <?php echo ($page == $paginaActual) ? 'aria-current="page"' : ''; ?>>
                <?php echo $page; ?>
            </a>
    <?php
        endif;
    endforeach;
    ?>

    <!-- Next -->
    <a href="<?php echo ($paginaActual < $totalPaginas) ? buildPageUrl($paginaActual + 1, $anioSeleccionado, $filtroSeleccionado) : '#'; ?>"
       class="pagination__btn <?php echo ($paginaActual >= $totalPaginas) ? 'pagination__btn--disabled' : ''; ?>"
       aria-label="Página siguiente"
       <?php echo ($paginaActual >= $totalPaginas) ? 'tabindex="-1"' : ''; ?>>
        <i class="fas fa-chevron-right"></i>
    </a>
</nav>
