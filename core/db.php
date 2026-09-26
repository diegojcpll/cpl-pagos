<?php
// /core/db.php

class DB {
    private static ?PDO $conn = null;

    public static function connect(): PDO {
        if (self::$conn === null) {

            // ⬅ CARGAR .ENV DIRECTAMENTE AQUÍ (SEGURO)
            if (!isset($_ENV['DB_HOST'])) {
                self::_loadEnv();
            }

            $host   = $_ENV['DB_HOST']  ?? '127.0.0.1';
            $port   = $_ENV['DB_PORT']  ?? '3306';
            $dbname = $_ENV['DB_DB']    ?? 'defaultdb';
            $user   = $_ENV['DB_USER']  ?? 'root';
            $pass   = $_ENV['DB_PASS']  ?? '';
            $charset = 'utf8mb4';

            error_log("🔗 Connecting to: $user@$host:$port/$dbname");

            $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
/*
            $options = [
                PDO::ATTR_ERRMODE              => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES    => false,
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
                //Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT => false,
            ];
*/
            try {
                self::$conn = new PDO($dsn, $user, $pass);
                // Forzar zona horaria de la sesión a la de Perú (America/Lima)
                self::$conn->exec("SET time_zone = '-05:00'");
                
                self::$conn->exec("
                    UPDATE publicacion 
                    SET pub_estado = 'publicado' 
                    WHERE pub_estado = 'programado' AND pub_fecha_pub <= NOW()
                ");
                error_log("✓ BD conectada exitosamente");
            } catch (PDOException $e) {
                error_log("❌ Error BD: " . $e->getMessage());
                throw $e;
            }
        }

        return self::$conn;
    }

    // ⬅ MÉTODO PRIVADO PARA CARGAR .ENV
    private static function _loadEnv(): void {
        $envFile = dirname(__DIR__) . '/.env';
        
        if (!file_exists($envFile)) {
            error_log("⚠️ .env no encontrado en: $envFile");
            return;
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            // Ignorar comentarios y líneas vacías
            if (empty($line) || strpos($line, '#') === 0) {
                continue;
            }
            
            // Parsear KEY=VALUE
            if (strpos($line, '=') !== false) {
                [$key, $value] = explode('=', $line, 2);
                $key   = trim($key);
                $value = trim($value);
                
                // Remover comillas
                if ((strlen($value) > 1) && 
                    (($value[0] === '"' && $value[strlen($value)-1] === '"') ||
                     ($value[0] === "'" && $value[strlen($value)-1] === "'"))) {
                    $value = substr($value, 1, -1);
                }
                
                // Establecer en todas partes
                putenv("$key=$value");
                $_ENV[$key]    = $value;
                $_SERVER[$key] = $value;
            }
        }
        
        error_log("✓ .env cargado dentro de DB::connect()");
    }
}

// ── URL base ───────
define('BASE_DIR', realpath(__DIR__ . '/..'));

// BASE_PATH (definida en config/basePath.php a partir de .env, ej. "/CPL")
// es la fuente confiable: no depende de DOCUMENT_ROOT ni de resolver
// symlinks. El cálculo anterior comparaba $_SERVER['DOCUMENT_ROOT']
// (ej. "D:/xampp/htdocs") contra realpath(__DIR__.'/..') -- pero
// realpath() sigue symlinks, así que si el proyecto se sirve mediante uno
// (htdocs/CPL -> ruta real del repo, como en este entorno local), ambas
// rutas dejan de compartir prefijo y str_replace() no reemplaza nada:
// BASE_URL terminaba siendo la ruta de disco completa en vez de una URL,
// rompiendo las rutas guardadas de archivos recién subidos (multimedia,
// documentos, comisiones, personas).
if (defined('BASE_PATH')) {
    $_rel = rtrim(BASE_PATH, '/');
} else {
    $_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
    $_base = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $_rel  = str_replace($_root, '', $_base);
}

define('BASE_URL', $_rel);

// ── Rutas de uploads ───────
define('UPLOAD_DIR',      BASE_DIR . '/uploads/multimedia/');
define('UPLOAD_URL',      BASE_URL . '/uploads/multimedia/');

define('DOCS_UPLOAD_DIR', BASE_DIR . '/uploads/documentos/');
define('DOCS_UPLOAD_URL', BASE_URL . '/uploads/documentos/');

$uploadDir = BASE_DIR . '/uploads/personas/';
$uploadUrl = BASE_URL . '/uploads/personas/';

define('COM_UPLOAD_DIR', BASE_DIR . '/uploads/comisiones/');
define('COM_UPLOAD_URL', BASE_URL . '/uploads/comisiones/');