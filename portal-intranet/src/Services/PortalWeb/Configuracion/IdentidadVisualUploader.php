<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use RuntimeException;

/**
 * Validación (extensión + MIME real) y guardado de los archivos
 * subidos en Identidad visual (logos, íconos de redes, imágenes de
 * simbología), con saneo de XSS si el archivo es SVG. Preservado 1:1
 * respecto a las funciones configuracion*() de api/configuracion.php,
 * solo renombradas sin el prefijo "configuracion" (ya viven en su
 * propio namespace).
 */
final class IdentidadVisualUploader
{
    /**
     * Extensiones permitidas para logos, íconos de redes e imágenes de
     * simbología, junto con los MIME reales que finfo debe detectar
     * para cada una. La sola extensión es falsificable (renombrar un
     * .php a .jpg) -- se valida también el contenido real del archivo.
     */
    private const MIME_PERMITIDOS = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'gif' => ['image/gif'],
        // Un SVG es XML de texto plano: finfo puede reportarlo como
        // image/svg+xml o, en algunos sistemas, text/plain o text/html.
        // Se valida además que el contenido realmente sea un <svg>.
        'svg' => ['image/svg+xml', 'text/plain', 'text/html'],
    ];

    public static function extensionValida(string $filename): bool
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return isset(self::MIME_PERMITIDOS[$ext]);
    }

    public static function mimeValido(string $tmpPath, string $filename): bool
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!isset(self::MIME_PERMITIDOS[$ext])) {
            return false;
        }

        if ($ext === 'svg') {
            $inicio = (string) file_get_contents($tmpPath, false, null, 0, 1024);

            return stripos($inicio, '<svg') !== false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmpPath) : false;

        if ($finfo) {
            finfo_close($finfo);
        }

        return $mime !== false && in_array($mime, self::MIME_PERMITIDOS[$ext], true);
    }

    /**
     * Elimina de un SVG los vectores más comunes de XSS almacenado:
     * <script>, atributos de evento (onload, onclick, ...) y URIs
     * javascript:. No es un sanitizador completo, pero cubre el riesgo
     * principal de que un SVG subido ejecute JS si se abre
     * directamente en el navegador.
     */
    public static function sanitizarSvg(string $contenido): string
    {
        $contenido = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $contenido) ?? $contenido;
        $contenido = preg_replace('/\son\w+\s*=\s*"[^"]*"/i', '', $contenido) ?? $contenido;
        $contenido = preg_replace("/\son\w+\s*=\s*'[^']*'/i", '', $contenido) ?? $contenido;
        $contenido = preg_replace('/(href|xlink:href|src)\s*=\s*"\s*javascript:[^"]*"/i', '', $contenido) ?? $contenido;
        $contenido = preg_replace("/(href|xlink:href|src)\s*=\s*'\s*javascript:[^']*'/i", '', $contenido) ?? $contenido;

        return $contenido;
    }

    /**
     * Valida (extensión + MIME real) y guarda un archivo subido en
     * $destinoDir, saneando su contenido si es SVG. Devuelve la ruta
     * pública final, o null si no había archivo que mover o si
     * move_uploaded_file/file_put_contents fallaron. Lanza
     * RuntimeException si el archivo no pasa la validación.
     *
     * @param array{name:string,tmp_name:string} $file
     */
    public static function guardarArchivoSubido(
        array $file,
        string $destinoDir,
        string $publicPath,
        string $nombreBase,
        string $descripcionError
    ): ?string {
        if (!self::extensionValida($file['name']) || !self::mimeValido($file['tmp_name'], $file['name'])) {
            throw new RuntimeException('Formato no permitido para ' . $descripcionError . '. Solo JPG, PNG, WEBP, SVG o GIF');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fileName = $nombreBase . '.' . $ext;
        $destino = $destinoDir . $fileName;

        if ($ext === 'svg') {
            $svgLimpio = self::sanitizarSvg((string) file_get_contents($file['tmp_name']));

            if (file_put_contents($destino, $svgLimpio) === false) {
                return null;
            }

            return $publicPath . $fileName;
        }

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            return null;
        }

        return $publicPath . $fileName;
    }
}
