<?php
// /core/procesar_correos.php
//
// Reintenta los correos que fallaron (tabla correo_cola, estado «Fallido», hasta 5 intentos).
// Se puede programar con cron en el hosting, por ejemplo cada 15 minutos:
//   php /ruta/al/proyecto/core/procesar_correos.php
// Solo se ejecuta por linea de comandos: desde el navegador no hace nada.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/CorreoCola.php';

$enviados = CorreoCola::reintentar(50);
echo date('Y-m-d H:i:s') . ' - correos reenviados: ' . $enviados . PHP_EOL;

// Recordatorio de pagos por vencer (una vez al día; con cron no depende de que alguien abra el panel).
require_once __DIR__ . '/lib/AvisosCorreo.php';
if (!defined('PROJECT_ROOT')) {
    define('PROJECT_ROOT', dirname(__DIR__));
}
echo date('Y-m-d H:i:s') . ' - recordatorios de pago enviados: ' . AvisosCorreo::corridaDiaria() . PHP_EOL;
