<?php
// Enviar el encabezado HTTP 404 explícitamente
http_response_code(404);
?>

<?php
// Esto es importante para que escuche cuando apagues el mantenimiento en el .env
require_once __DIR__ . '/config/basePath.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Página no encontrada! - 404</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="w-full min-h-screen bg-[#EAEAEA] m-0 p-0">

    <img 
        src="<?= $basePath ?>/assets/img/404/404_m.jpg.jpeg" 
        alt="El sitio no se encontró" 
        class="block md:hidden w-full h-auto"
    >

    <img 
        src="<?= $basePath ?>/assets/img/404/404_e.jpg.jpeg" 
        alt="El sitio no se encontró" 
        class="hidden md:block w-full h-auto"
    >

</body>
</html>

<?php
// Detener la ejecución para evitar que cargue otras partes del sitio
exit();
?>