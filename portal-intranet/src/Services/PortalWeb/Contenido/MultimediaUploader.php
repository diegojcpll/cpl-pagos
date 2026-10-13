<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use RuntimeException;

/**
 * Validación (extensión + MIME real) de archivos subidos a la
 * biblioteca multimedia (imágenes, videos, documentos, audio).
 * Migrado 1:1 desde la acción 'subir' de api/multimedia.php --
 * incluye el fix de seguridad ya presente ahí: solo se acepta una
 * extensión de la lista blanca (antes cualquier extensión no
 * reconocida caía en tipo "other" y se guardaba igual, permitiendo
 * subir .php/.phtml/.exe/.htaccess -- RCE directo).
 */
final class MultimediaUploader
{
    private const TIPO_POR_EXTENSION = [
        'jpg' => 'img', 'jpeg' => 'img', 'png' => 'img', 'gif' => 'img', 'webp' => 'img',
        'mp4' => 'vid', 'mov' => 'vid', 'avi' => 'vid', 'webm' => 'vid',
        'pdf' => 'doc', 'doc' => 'doc', 'docx' => 'doc', 'xls' => 'doc', 'xlsx' => 'doc',
        'mp3' => 'aud', 'wav' => 'aud', 'ogg' => 'aud',
    ];

    private const MIME_PREFIJOS_POR_TIPO = [
        'img' => ['image/'],
        'vid' => ['video/'],
        'aud' => ['audio/'],
        'doc' => ['application/pdf', 'application/msword', 'application/vnd.', 'text/plain'],
    ];

    /** Devuelve 'img'|'vid'|'doc'|'aud' o lanza si la extensión no está permitida. */
    public static function tipoPorExtension(string $filename): string
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!isset(self::TIPO_POR_EXTENSION[$ext])) {
            throw new RuntimeException('Tipo de archivo no permitido. Solo se aceptan imágenes, videos, documentos (PDF/Word/Excel) o audio.');
        }

        return self::TIPO_POR_EXTENSION[$ext];
    }

    /**
     * Defensa adicional: el MIME real del archivo (detectado por el
     * servidor, no por el nombre) debe corresponder a la categoría de
     * la extensión -- evita que un archivo renombrado con doble
     * extensión pase la validación solo por el nombre.
     */
    public static function mimeValido(string $tmpPath, string $tipo): bool
    {
        $mime = self::detectarMime($tmpPath);

        // Sin ninguna forma de detectar el MIME en el servidor (extensión fileinfo desactivada)
        // la extensión de la lista blanca ya fue validada arriba: no se bloquea la subida.
        if ($mime === null) {
            return true;
        }

        foreach (self::MIME_PREFIJOS_POR_TIPO[$tipo] as $prefijo) {
            if (str_starts_with($mime, $prefijo)) {
                return true;
            }
        }

        return false;
    }

    /** MIME real del archivo, o null si el servidor no tiene cómo detectarlo. */
    public static function detectarMime(string $ruta): ?string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = @finfo_file($finfo, $ruta);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return $mime;
                }
            }
        }

        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($ruta);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }

        return null;
    }

    /** Nombre de archivo saneado: fecha + nombre original sin caracteres raros + extensión. */
    public static function nombreArchivo(string $filename): string
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $nombreLimpio = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($filename, PATHINFO_FILENAME));

        return date('Ymd_His') . '_' . $nombreLimpio . '.' . $ext;
    }

    /** Los videos van a su propia subcarpeta dentro de UPLOAD_DIR. */
    public static function subcarpeta(string $tipo): string
    {
        return $tipo === 'vid' ? 'videos_multimedia/' : '';
    }
}
