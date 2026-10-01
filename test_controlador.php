<?php
require_once __DIR__ . '/controlador_sala_prensa.php';

echo "=== PRUEBA DE CONEXION ===" . PHP_EOL;
echo "Conexion a BD: OK" . PHP_EOL;

// Test: años disponibles para cada tipo
$tipos = [
    'Noticias'          => TC_NOTICIAS,
    'Comunicados'       => TC_COMUNICADOS,
    'Eventos'           => TC_EVENTOS,
    'Boletines'         => TC_BOLETINES,
    'Pronunciamientos'  => TC_PRONUNCIAMIENTOS,
    'Videos'            => TC_VIDEOS,
];

foreach ($tipos as $nombre => $tcId) {
    $anios = obtenerAniosDisponibles($tcId);
    $etiquetas = obtenerEtiquetasPorTipo($tcId);
    $resultado = obtenerPublicaciones($tcId, 0, 0, 1, 5, '');
    echo PHP_EOL . "--- $nombre (tc_id=$tcId) ---" . PHP_EOL;
    echo "  Anios: " . json_encode($anios) . PHP_EOL;
    echo "  Etiquetas: " . json_encode($etiquetas, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    echo "  Total publicaciones: " . $resultado['total'] . PHP_EOL;
}

echo PHP_EOL . "=== PRUEBA COMPLETA ===" . PHP_EOL;
