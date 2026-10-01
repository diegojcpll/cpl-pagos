<?php
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');

// if (isLoggedIn()) {
//     echo json_encode(['logged_in' => true]);
// } else {
//     echo json_encode(['logged_in' => false]);
// }

// Retorna información detallada de la sesión
echo json_encode(getSessionInfo());
?>