<?php
$basePath = '/portal_cpl_1';
?>
<!DOCTYPE html>
<html lang="es">

<?php 
// Variables para el head
$pageTitle = 'Colegiatura - Requisitos';
$pageDescription = 'Requisitos y proceso de colegiatura del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque.';

include dirname(__DIR__, 2) . '/includes/public/head.php'; 
?>

<body>

    <!-- ==================== HEADER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>
    
    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="container mx-auto py-8 px-4 md:px-12 min-h-screen">
        <!-- ==================== BREADCRUMB ==================== -->
        <?php 
            # Estas variables deben estar acorde a lo puesto en el config/routes.php
            # según el menú y el submenú al que corresponde la página
            $key_cat = 'servicios';             // Nivel 1
            $key_sub  = 'centro_tramites';      // Nivel 2
            $key_page = 'colegiatura';          // Nivel 3 

            include '../../includes/public/breadcrumbs.php';
        ?> 

        <!-- ==================== CONTENIDO ==================== -->

        <section>
            <h1 class="text-3xl font-bold mb-4">Colegiatura - Requisitos</h1>
            <p class="mb-8 text-gray-600">Información y requisitos para el proceso de colegiatura</p>

            <!-- ----------------------------------- EL RESTO DE TU CONTENIDO AQUÍ ------------------------------------->
            <!-- EMPEZAS A TRABAJAR DESDE AQUÍ -->
            <!--  -->
            <!--  -->
            <!--  -->
            <!-- ----------------------------------- ------------------------------ ------------------------------------->

        </section>
    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

</body>
</html>
