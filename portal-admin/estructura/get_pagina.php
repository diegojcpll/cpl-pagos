<?php
// Desactivar visualización de errores para no romper el JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';
requireApiPermission([['mod' => 'paginas_institucionales', 'perm' => 'view']]);
    $pdo = DB::connect();

    $id = $_GET['id'] ?? null;

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM portal_pagina WHERE pag_id = ?");
    $stmt->execute([$id]);
    $pagina = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($pagina) {
        echo json_encode($pagina);
    } else {
        echo json_encode(['success' => false, 'message' => 'Página no encontrada']);
    }
} catch (Throwable $e) {
    // Capturar cualquier error o excepción y devolverlo como JSON
    echo json_encode([
        'success' => false, 
        'message' => 'Error en el servidor: ' . $e->getMessage()
    ]);
}