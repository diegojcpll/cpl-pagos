<?php
// 1. Reemplaza con tu dirección IP pública real
$ip_permitida = '190.223.55.6'; 

// Captura la IP real del visitante (incluyendo proxies)
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip_visitante = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    $ip_visitante = trim($ips[0]);
} else {
    $ip_visitante = $_SERVER['REMOTE_ADDR'];
}

// Validación de la IP
if ($ip_visitante !== $ip_permitida) {
    // Si NO es tu IP, muestra la pantalla de "Próximamente" y bloquea el resto
    include('proximamente.html');
    exit();
} else {
    // Si SÍ es tu IP, ejecuta esto:
    echo "<h1>Colegio de Periodistas del Perú - Consejo Directivo de Lambayeque</h1>";
    echo "<p>Tu IP ($ip_visitante) está autorizada para ver este sitio.</p>";
}
?>