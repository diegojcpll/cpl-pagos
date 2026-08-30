<?php
// ---- PHP files: replace grid img with masked span ----
$phpFiles = glob('c:/xampp/htdocs/portal_cpl_1/portal-public/prensa_multimedia/*.php');

$oldGrid = '<img src="<?php echo $basePath; ?>/assets/img/rectangle.grid.2x2.svg" alt="Grid view" style="width: 20px; height: 20px; vertical-align: middle;">';
$newGrid = '<span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url(\'<?php echo $basePath; ?>/assets/img/rectangle.grid.2x2.svg\') no-repeat center; -webkit-mask-size: contain; mask: url(\'<?php echo $basePath; ?>/assets/img/rectangle.grid.2x2.svg\') no-repeat center; mask-size: contain; vertical-align: middle;"></span>';

foreach ($phpFiles as $file) {
    $content = file_get_contents($file);
    $content = str_replace($oldGrid, $newGrid, $content);
    file_put_contents($file, $content);
}

// ---- JS files: replace img html with masked span html ----
$jsFiles = glob('c:/xampp/htdocs/portal_cpl_1/assets/js/*.js');

$oldJsGrid = "'<img src=\"../../assets/img/rectangle.grid.2x2.svg\" alt=\"Grid view\" style=\"width: 20px; height: 20px; vertical-align: middle;\">'";
$newJsGrid = "'<span style=\"display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; -webkit-mask-size: contain; mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; mask-size: contain; vertical-align: middle;\"></span>'";

// Also handle galeria-fotos.js which uses a slightly different pattern
$oldJsGridInline = "'<i class=\"fas fa-th-large\"></i>'";

foreach ($jsFiles as $file) {
    $content = file_get_contents($file);
    $content = str_replace($oldJsGrid, $newJsGrid, $content);
    file_put_contents($file, $content);
}

echo "OK\n";
