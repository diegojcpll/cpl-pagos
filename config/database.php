<?php
// config/database.php
require_once __DIR__ . '/basePath.php';

function getConnection(): mysqli {
    
    // ⬅️ Auto-cargar .env si no está cargado
    if (!isset($_ENV['DB_HOST'])) {
        _loadEnv();
    }

    $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
    $port = (int) ($_ENV['DB_PORT'] ?? '3306');
    $db   = $_ENV['DB_DB'] ?? 'defaultdb';
    $user = $_ENV['DB_USER'] ?? 'root';
    $pass = $_ENV['DB_PASS'] ?? '';

    $charset = 'utf8mb4';
    $conn = mysqli_init();

    if (!$conn) {
        die('Error inicializando MySQLi');
    }

    $connected = $conn->real_connect($host, $user, $pass, $db, $port, null, 0);

    if (!$connected) {
        die('Error de conexión: ' . mysqli_connect_error());
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

// ⬅Función auxiliar de carga
function _loadEnv(): void {
    $envFile = dirname(__DIR__) . '/.env';
    
    if (!file_exists($envFile)) return;

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) continue;

        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);
            
            if ((strlen($value) > 1) && 
                (($value[0] === '"' && $value[strlen($value)-1] === '"') ||
                 ($value[0] === "'" && $value[strlen($value)-1] === "'"))) {
                $value = substr($value, 1, -1);
            }
            
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}