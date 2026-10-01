<?php
/**
 * config/Db.php
 * 
 * NOTA: Este archivo ya no se usa (ver core/db.php).
 * Se mantiene por compatibilidad, pero todas las conexiones
 * deben usar core/db.php en su lugar.
 * 
 * @deprecated Usar DB de core/db.php
 */

class DB {
    private static ?PDO $conn = null;
    private static bool $envLoaded = false;
    
    public static function connect(): PDO {
        if (self::$conn === null) {
            
            // Auto-cargar .env si no está cargado
            if (!self::$envLoaded) {
                self::_loadEnv();
                self::$envLoaded = true;
            }

            $host    = $_ENV['DB_HOST']  ?? '127.0.0.1';
            $port    = $_ENV['DB_PORT']  ?? '3306';
            $dbname  = $_ENV['DB_DB']    ?? 'defaultdb';
            $user    = $_ENV['DB_USER']  ?? 'root';
            $pass    = $_ENV['DB_PASS']  ?? '';
            $charset = 'utf8mb4';

            $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
            
            $options = [
                PDO::ATTR_ERRMODE              => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES    => false,
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false,
            ];
            
            self::$conn = new PDO($dsn, $user, $pass, $options);
            self::$conn->exec("
                UPDATE publicacion 
                SET pub_estado = 'publicado' 
                WHERE pub_estado = 'programado' AND pub_fecha_pub <= NOW()
            ");
        }
        
        return self::$conn;
    }

    /**
     * Carga variables de entorno desde .env
     * Se ejecuta solo si $_ENV['DB_HOST'] no está definido
     */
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
                
                // Remover comillas dobles o simples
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
    }
}

// ── URL base calculada automáticamente ───────
define('BASE_DIR', realpath(__DIR__ . '/..'));

$_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$_base = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$_rel  = str_replace($_root, '', $_base);

define('BASE_URL', $_rel);

// ── Rutas de uploads ───────
define('UPLOAD_DIR',      BASE_DIR . '/uploads/multimedia/');
define('UPLOAD_URL',      BASE_URL . '/uploads/multimedia/');

define('DOCS_UPLOAD_DIR', BASE_DIR . '/uploads/documentos/');
define('DOCS_UPLOAD_URL', BASE_URL . '/uploads/documentos/');

$uploadDir = BASE_DIR . '/uploads/personas/';
$uploadUrl = BASE_URL . '/uploads/personas/';

define('BANNERS_UPLOAD_DIR', BASE_DIR . '/uploads/banners/');
define('BANNERS_UPLOAD_URL', BASE_URL . '/uploads/banners/');