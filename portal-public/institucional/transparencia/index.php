<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';

$pageTitle = 'Transparencia';
$pageDescription = 'Portal de transparencia del Colegio de Periodistas del Perú - Consejo Lambayeque';
// Forzamos actualización de caché
$extraCss = ['assets/css/transparencia.css?v=' . time()];

$key_cat  = 'institucional';
$key_sub  = 'transparencia';

$transparencyCards = [
    [
        'title' => 'Estatutos y reglamentos',
        'description' => 'Consulta los estatutos institucionales, reglamentos internos y lineamientos normativos vigentes del consejo regional.',
        'icon' => 'fa-solid fa-scale-balanced',
        'href' => $basePath . '/portal-public/institucional/transparencia/estatutos.php',
    ],
    [
        'title' => 'Sesiones de consejo',
        'description' => 'Accede a las actas, sesiones ordinarias y extraordinarias del consejo, con sus acuerdos y principales decisiones.',
        'icon' => 'fa-solid fa-users-rectangle',
        'href' => $basePath . '/portal-public/institucional/transparencia/sesiones-consejo.php',
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>
<body>
    <?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

    <main class="container mx-auto py-4 px-4 md:px-12" id="mainContent">

    <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

    <h1 class="text-3xl font-bold mb-4">Transparencia</h1>

        <section class="tp-section">
            <div class="tp-grid tp-grid--2">
                <?php foreach ($transparencyCards as $card): ?>
                    <?php
                    $linkCardClass = 'tp-card';
                    $linkCardModifier = 'tp-card--feature';
                    $linkCardTitle = $card['title'] ?? '';
                    $linkCardText = $card['description'] ?? '';
                    $linkCardIcon = $card['icon'] ?? '';
                    $linkCardHref = $card['href'] ?? '#';
                    $linkCardButtonText = 'Ver contenido';
                    $linkCardButtonClass = 'tp-btn tp-btn--primary';
                    
                    // Activa diseño: ícono al costado del título
                    $linkCardHeaderLayout = true;
                    include dirname(__DIR__, 3) . '/includes/public/components/card-enlace-publico.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </section>

    </main>

    <?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>
</body>
</html>