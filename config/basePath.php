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
    strpos($normalizedPath, '/portal-intranet/') !== false
    || strpos($normalizedPath, '/portal-admin/') !== false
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
    // Si la carpeta de sesiones de esta versión de PHP no existe o no se puede
    // escribir (pasa en cPanel al cambiar de versión: /var/cpanel/php/sessions/
    // alt-phpXX), session_start() falla con avisos y no se guarda el login.
    // En ese caso se usa una carpeta propia, fuera del acceso web.
    $rutaSesiones = trim((string) session_save_path());
    if (($pos = strrpos($rutaSesiones, ';')) !== false) {
        $rutaSesiones = substr($rutaSesiones, $pos + 1);
    }

    if ($rutaSesiones === '' || !is_dir($rutaSesiones) || !is_writable($rutaSesiones)) {
        $candidatas = [
            dirname(__DIR__) . '/storage/sessions',
            rtrim(str_replace('\\', '/', sys_get_temp_dir()), '/') . '/cpl_sessions',
        ];
        foreach ($candidatas as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0700, true);
            }
            if (is_dir($dir) && is_writable($dir)) {
                $ht = $dir . '/.htaccess';
                if (!is_file($ht)) {
                    @file_put_contents($ht, "Require all denied\n");
                }
                session_save_path($dir);
                break;
            }
        }
    }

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
// 2b. DEFINIR INTRANET_BASE (prefijo de URL hasta la raíz de portal-intranet)
// ════════════════════════════════════════════════════════════
// Por defecto (sin declarar INTRANET_BASE_PATH en el .env): portal-intranet/
// es la raíz de SU PROPIO dominio (ej. intranet.cpplambayeque.pe con su
// DocumentRoot apuntando directo a esa carpeta) -- no hace falta ningún
// prefijo extra en los enlaces internos.
// En local (XAMPP, con /CPL/ compartido con portal-public y portal-colegiado)
// portal-intranet/ SÍ es una subcarpeta anidada, así que hay que declarar
// INTRANET_BASE_PATH=/CPL/portal-intranet en el .env de cada máquina.
$intranetBase = $_ENV['INTRANET_BASE_PATH'] ?? '';
define('INTRANET_BASE', $intranetBase);

// ════════════════════════════════════════════════════════════
// 2c. DEFINIR INTRANET_URL (para enlazar AL intranet DESDE fuera de él,
//     ej. el botón "Administrador" del portal público)
// ════════════════════════════════════════════════════════════
// portal-public/portal-colegiado siguen bajo el dominio principal, así que
// un enlace hacia el intranet ya no puede ser una ruta relativa una vez que
// portal-intranet/ vive en su propio dominio -- tiene que ser una URL
// absoluta a ese otro dominio (ej. https://intranet.cpplambayeque.pe).
// Si el .env declara INTRANET_URL, manda ese valor. Si no:
//  - en local (localhost, una IP, .localhost/.test/.local) se usa la ruta relativa de siempre
//    (BASE_PATH/portal-intranet), porque todo vive bajo el mismo docroot compartido;
//  - en el servidor se arma el subdominio a partir del dominio con que se entró:
//    cpplambayeque.pe / www.cpplambayeque.pe  ->  https://intranet.cpplambayeque.pe
$intranetUrl = $_ENV['INTRANET_URL'] ?? '';

if (trim((string) $intranetUrl) === '') {
    $hostActual = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    $esLocal = $hostActual === ''
        || $hostActual === 'localhost'
        || filter_var($hostActual, FILTER_VALIDATE_IP) !== false
        || preg_match('/\.(localhost|test|local|invalid)$/', $hostActual) === 1;

    if ($esLocal) {
        $intranetUrl = BASE_PATH . '/portal-intranet';
    } else {
        $hostBase = preg_replace('/^(www|intranet)\./', '', $hostActual);
        $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            ? 'https' : 'http';
        $intranetUrl = $esquema . '://intranet.' . $hostBase;
    }
}

define('INTRANET_URL', rtrim((string) $intranetUrl, '/'));

// ════════════════════════════════════════════════════════════
// 2d. DEFINIR MAIN_SITE_URL (para enlazar DESDE portal-intranet/ HACIA
//     recursos que viven en la raíz compartida, ej. assets/uploads/logos/)
// ════════════════════════════════════════════════════════════
// El inverso de INTRANET_URL: cosas que suben los admins desde
// portal-intranet/ (logo institucional, íconos de redes sociales, etc. --
// ver IdentidadVisualService) se guardan en la raíz compartida con
// portal-public/portal-colegiado, no dentro de portal-intranet/. Ahora que
// portal-intranet/ vive en su propio subdominio, esas rutas necesitan ser
// absolutas al dominio principal para poder mostrarlas.
// Por defecto (sin declarar MAIN_SITE_URL en el .env) usa BASE_PATH --
// correcto mientras todo viva bajo el mismo docroot compartido (como en
// local).
$mainSiteUrl = $_ENV['MAIN_SITE_URL'] ?? BASE_PATH;
define('MAIN_SITE_URL', rtrim($mainSiteUrl, '/'));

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