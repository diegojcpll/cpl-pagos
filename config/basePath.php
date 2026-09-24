<?php
/**
 * config/basePath.php
 * Configuración centralizada con validación
 */

// ⬅ INICIAR SESIÓN PRIMERO (antes de cualquier output)
$sessionName = 'PHPSESSID';
$scriptPath = $_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['PHP_SELF'] ?? '';
$scriptBase = basename($scriptPath);

// Normalizar separadores de directorios para soporte multiplataforma (Windows/Linux)
$normalizedPath = str_replace('\\', '/', $scriptPath);

if (
    strpos($normalizedPath, '/portal-admin/') !== false
    || strpos($normalizedPath, '/api/') !== false
    || $scriptBase === 'login_admin.php'
) {
    $sessionName = 'ADMIN_SESSION';
} elseif (
    strpos($normalizedPath, '/portal-colegiado/') !== false
    || $scriptBase === 'login.php'
    || $scriptBase === 'logout.php'
) {
    $sessionName = 'COLEGIADO_SESSION';
}

if (session_status() === PHP_SESSION_NONE) {
    if (session_name() !== $sessionName) {
        session_name($sessionName);
    }

    // Endurecimiento de la cookie de sesión: no legible desde JavaScript
    // (HttpOnly), no se envía en peticiones entre sitios (SameSite), solo por
    // HTTPS cuando el sitio se sirve así, y el servidor rechaza ids de sesión
    // que él no haya emitido (strict mode).
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// ════════════════════════════════════════════════════════════
// 1. CARGAR .ENV CORRECTAMENTE
// ════════════════════════════════════════════════════════════

$envFile = dirname(__DIR__) . '/.env';
$envLoaded = false;

if (file_exists($envFile)) {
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
            
            // ⬅ CRÍTICO: Usar putenv() para hacerlo disponible globalmente
            putenv("$key=$value");
            $_ENV[$key]    = $value;
            $_SERVER[$key] = $value;
            
            $envLoaded = true;
        }
    }
}

// ════════════════════════════════════════════════════════════
// 2. DEFINIR BASE_PATH
// ════════════════════════════════════════════════════════════

$basePath = $_ENV['BASE_PATH'] ?? '/';
if (empty($basePath)) {
    $basePath = '';  // Convertir "" en cadena vacía real
}
define('BASE_PATH', $basePath);

// ════════════════════════════════════════════════════════════
// 3. VERIFICAR QUE BD ESTÁ CONFIGURADA (OPCIONAL PERO RECOMENDADO)
// ════════════════════════════════════════════════════════════

$required_env = ['DB_HOST', 'DB_PORT', 'DB_USER', 'DB_DB'];
$missing = [];

foreach ($required_env as $key) {
    if (empty($_ENV[$key])) {
        $missing[] = $key;
    }
}

if (!empty($missing)) {
    error_log("⚠️ Variables de BD no cargadas del .env: " . implode(', ', $missing));
    error_log("DB_HOST actual: " . ($_ENV['DB_HOST'] ?? 'NOT SET'));
}

// ════════════════════════════════════════════════════════════
// 4. LOG DE VERIFICACIÓN (comentar cuando esté seguro)
// ════════════════════════════════════════════════════════════

if (php_sapi_name() !== 'cli') {  // Solo en web, no en CLI
    // error_log("=== basePath.php DEBUG ===");
    // error_log(".env cargado: " . ($envLoaded ? 'SÍ' : 'NO'));
    // error_log("BASE_PATH: '" . BASE_PATH . "'");
    // error_log("DB_HOST: " . ($_ENV['DB_HOST'] ?? 'NOT SET'));
    // error_log("DB_USER: " . ($_ENV['DB_USER'] ?? 'NOT SET'));
    // error_log("DB_DB: " . ($_ENV['DB_DB'] ?? 'NOT SET'));
}

// ════════════════════════════════════════════════════════════
// 5. MODO MANTENIMIENTO (REDIRECCIÓN GLOBAL)
// ════════════════════════════════════════════════════════════

$modoMantenimiento = strtolower($_ENV['MANTENIMIENTO'] ?? 'false');
$archivoActual = basename($_SERVER['PHP_SELF']);

// Usamos rtrim para evitar que salgan dobles slashes en la URL si basePath es '/'
$rutaBaseLimpia = rtrim($basePath, '/');

if ($modoMantenimiento === 'true') {
    // Si el mantenimiento está encendido, pero NO estamos en la página de mantenimiento
    if ($archivoActual !== 'mantenimiento.php') {
        header("Location: " . $rutaBaseLimpia . "/mantenimiento.php");
        exit;
    }
} else {
    // Si el mantenimiento está apagado, pero alguien entra a mantenimiento.php copiando el link
    if ($archivoActual === 'mantenimiento.php') {
        header("Location: " . $rutaBaseLimpia . "/portal-public/home/ambiente.php");
        exit;
    }
}