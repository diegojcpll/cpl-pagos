<?php
/**
 * PROPOSITO: Limita los intentos fallidos de inicio de sesión para frenar adivinanzas de contraseña.
 * Por usuario + IP: 5 fallos seguidos bloquean 5 minutos. Por IP (cualquier usuario): 20 fallos bloquean 15 minutos.
 * Guarda los contadores en archivos de storage/login_intentos (sin tocar la base de datos); un acceso correcto
 * borra el contador de ese usuario. Si no se puede escribir, el límite simplemente no se aplica (nunca bloquea el login).
 */
declare(strict_types=1);

namespace PortalIntranet\Support;

final class LoginThrottle
{
    private const MAX_USUARIO = 5;
    private const BLOQUEO_USUARIO = 300;   // 5 minutos
    private const MAX_IP = 20;
    private const BLOQUEO_IP = 900;        // 15 minutos
    private const VENTANA = 900;           // los fallos viejos (15 min) dejan de contar

    /** Segundos que faltan para poder intentar de nuevo (0 = puede intentar). */
    public static function segundosDeEspera(string $usuario): int
    {
        $espera = 0;

        foreach ([self::claveUsuario($usuario), self::claveIp()] as $clave) {
            $d = self::leer($clave);
            $espera = max($espera, (int) ($d['bloqueado_hasta'] ?? 0) - time());
        }

        return max(0, $espera);
    }

    /** Anota un fallo de credenciales. @return int intentos que le quedan a ese usuario antes del bloqueo */
    public static function fallo(string $usuario): int
    {
        $restantes = self::MAX_USUARIO;

        foreach ([[self::claveUsuario($usuario), self::MAX_USUARIO, self::BLOQUEO_USUARIO], [self::claveIp(), self::MAX_IP, self::BLOQUEO_IP]] as $i => [$clave, $max, $bloqueo]) {
            $d = self::leer($clave);
            $ahora = time();

            if (($ahora - (int) ($d['primero'] ?? 0)) > self::VENTANA) {
                $d = ['cuenta' => 0, 'primero' => $ahora, 'bloqueado_hasta' => 0];
            }

            $d['cuenta'] = (int) ($d['cuenta'] ?? 0) + 1;

            if ($d['cuenta'] >= $max) {
                $d['bloqueado_hasta'] = $ahora + $bloqueo;
                $d['cuenta'] = 0;
                $d['primero'] = $ahora;
            }

            self::escribir($clave, $d);

            if ($i === 0) {
                $restantes = max(0, $max - $d['cuenta']);
            }
        }

        return $restantes;
    }

    /** Acceso correcto: se borra el contador de ese usuario. */
    public static function exito(string $usuario): void
    {
        @unlink(self::ruta(self::claveUsuario($usuario)));
    }

    private static function claveUsuario(string $usuario): string
    {
        return 'u_' . sha1(self::ip() . '|' . mb_strtolower(trim($usuario), 'UTF-8'));
    }

    private static function claveIp(): string
    {
        return 'i_' . sha1(self::ip());
    }

    private static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'desconocida');
    }

    private static function carpeta(): ?string
    {
        $base = defined('PROJECT_ROOT') ? PROJECT_ROOT . '/storage/login_intentos' : sys_get_temp_dir() . '/cpl_login_intentos';

        if (!is_dir($base) && !@mkdir($base, 0700, true) && !is_dir($base)) {
            return null;
        }

        if (!is_file($base . '/.htaccess')) {
            @file_put_contents($base . '/.htaccess', "Require all denied\n");
        }

        return is_writable($base) ? $base : null;
    }

    private static function ruta(string $clave): string
    {
        return (self::carpeta() ?? sys_get_temp_dir()) . '/' . $clave . '.json';
    }

    /** @return array<string,int> */
    private static function leer(string $clave): array
    {
        $ruta = self::ruta($clave);

        if (!is_file($ruta)) {
            return [];
        }

        $d = json_decode((string) @file_get_contents($ruta), true);

        return is_array($d) ? $d : [];
    }

    /** @param array<string,int> $datos */
    private static function escribir(string $clave, array $datos): void
    {
        if (self::carpeta() === null) {
            return;
        }

        @file_put_contents(self::ruta($clave), json_encode($datos), LOCK_EX);
    }
}
