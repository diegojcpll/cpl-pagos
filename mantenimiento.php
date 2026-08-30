<?php
// Esto es importante para que escuche cuando apagues el mantenimiento en el .env
require_once __DIR__ . '/config/basePath.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Colegio Departamental de Periodistas de Lambayeque</title>
    <link rel="icon" type="image/png" href="favicon.png">
        <style>
            body {
                margin: 0;
                padding: 0;
            }
    
            img {
                width: 100%;
                height: auto;
                display: block;
            }
        </style>
    
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="w-full min-h-screen bg-[#EAEAEA] m-0 p-0">

    <img 
        src="<?= $basePath ?>/assets/img/mantenimiento/mant-img-2.jpg" 
        alt="El sitio se encuentra en mantenimiento" 
        class="block md:hidden w-full h-auto"
    >

    <img 
        src="<?= $basePath ?>/assets/img/mantenimiento/mant-img-1.jpg" 
        alt="El sitio se encuentra en mantenimiento" 
        class="hidden md:block w-full h-auto"
    >

</body>
</html>