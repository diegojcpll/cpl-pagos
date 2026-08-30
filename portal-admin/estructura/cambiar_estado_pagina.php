<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../../api/auth.php';
    requireLogin('/login_admin.php');

    if (!hasPermission('paginas_institucionales', 'disable')) {
        echo json_encode(['success' => false, 'message' => 'No tiene permiso para realizar esta acción']);
        exit;
    }

    require_once __DIR__ . '/../../core/db.php';
    $pdo = DB::connect();

    $input = json_decode(file_get_contents('php://input'), true);
    $pag_id = $input['pag_id'] ?? null;
    $pag_estado = $input['pag_estado'] ?? null;

    if ($pag_id === null || $pag_estado === null) {
        echo json_encode(['success' => false, 'message' => 'Faltan parámetros']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE portal_pagina SET pag_estado = ? WHERE pag_id = ?");
    $result = $stmt->execute([$pag_estado, $pag_id]);

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el estado']);
    }
} catch (Throwable $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error en el servidor: ' . $e->getMessage()
    ]);
}