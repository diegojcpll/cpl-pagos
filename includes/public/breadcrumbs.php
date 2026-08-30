<?php 
require_once __DIR__ . '/../../config/routes.php'; 

// Extraemos las etiquetas de forma segura comprobando que las variables existan
$cat_label = isset($key_cat) && isset($SITEMAP[$key_cat]) ? $SITEMAP[$key_cat]['label'] : null;
$sub_label = isset($key_sub) && isset($SITEMAP[$key_cat]['sub'][$key_sub]) ? $SITEMAP[$key_cat]['sub'][$key_sub]['label'] : null;
$pag_label = isset($key_page) && isset($SITEMAP[$key_cat]['sub'][$key_sub]['pages'][$key_page]) ? $SITEMAP[$key_cat]['sub'][$key_sub]['pages'][$key_page]['label'] : null;
?>

<nav class="flex py-4 text-gray-500 text-[13px] items-center gap-2 flex-wrap" aria-label="Breadcrumb">
    <a href="<?php echo $SITEMAP['inicio']['url']; ?>" class="hover:text-[#ED1925] flex items-center gap-1 transition-colors">
        <i class="fas fa-home text-[11px]"></i> Inicio
    </a>
    
    <?php if ($cat_label): ?>
        <span class="text-gray-300">/</span>
        <span class="cursor-default"><?php echo $cat_label; ?></span>
    <?php endif; ?>

    <?php if ($sub_label): ?>
        <span class="text-gray-300">/</span>
        <span class="cursor-default"><?php echo $sub_label; ?></span>
    <?php endif; ?>

    <?php if ($pag_label): ?>
        <span class="text-gray-300">/</span>
        <span class="font-bold text-[#201E1F]"><?php echo $pag_label; ?></span>
    <?php endif; ?>
</nav>

<hr class="border-gray-200 mb-8">