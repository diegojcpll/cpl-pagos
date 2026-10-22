<?php
// /core/lib/SubidaSegura.php
//
// Validacion y guardado seguro de archivos que sube un visitante (formulario publico de colegiatura) o el
// personal (intranet). Reglas:
//   - El TIPO se decide por el CONTENIDO del archivo (firma PDF / JPEG / PNG), nunca por la extension ni por
//     el tipo que declara el navegador. Asi un "foto.php" o un ejecutable renombrado a .pdf se rechaza.
//   - El archivo se guarda siempre con una extension fija (.pdf, .jpg o .png) y un nombre aleatorio.
//   - La carpeta de destino lleva un .htaccess que impide ejecutar scripts aunque llegara a colarse uno.
// No usa fileinfo ni mbstring (el PHP del hosting puede no tenerlos).

final class SubidaSegura
{
    public const MAX_BYTES_POR_DEFECTO = 10485760; // 10 MB por archivo
    public const MAX_PIXELES = 50000000;           // 50 megapixeles: evita imagenes "bomba" al procesarlas

    /**
     * Revisa un archivo ya recibido por PHP.
     *
     * @return array{ok:bool, ext:string, mime:string, tamano:int, error:string}
     */
    public static function inspeccionar(string $rutaTmp, bool $soloImagen = false, int $maxBytes = self::MAX_BYTES_POR_DEFECTO, int $minLado = 0): array
    {
        $falla = static fn(string $m): array => ['ok' => false, 'ext' => '', 'mime' => '', 'tamano' => 0, 'error' => $m];

        if ($rutaTmp === '' || !is_file($rutaTmp)) {
            return $falla('No se pudo leer el archivo.');
        }

        $tamano = (int) filesize($rutaTmp);
        if ($tamano <= 0) {
            return $falla('El archivo está vacío.');
        }
        if ($tamano > $maxBytes) {
            return $falla('Pesa más de ' . self::formatoPeso($maxBytes) . '.');
        }

        $tipo = self::tipoPorContenido($rutaTmp);
        if ($tipo === null) {
            return $falla($soloImagen ? 'Solo se admiten imágenes JPG o PNG.' : 'Solo se admiten archivos PDF, JPG o PNG.');
        }
        if ($soloImagen && $tipo === 'pdf') {
            return $falla('Solo se admiten imágenes JPG o PNG.');
        }

        if ($tipo !== 'pdf') {
            $info = @getimagesize($rutaTmp);
            if (!is_array($info) || empty($info[0]) || empty($info[1])) {
                return $falla('La imagen está dañada o no se puede leer.');
            }
            if ((int) $info[0] * (int) $info[1] > self::MAX_PIXELES) {
                return $falla('La imagen es demasiado grande en píxeles.');
            }
            if ($minLado > 0 && min((int) $info[0], (int) $info[1]) < $minLado) {
                return $falla('La imagen es muy pequeña (mínimo ' . $minLado . ' píxeles de lado).');
            }
        }

        $mimes = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'];

        return ['ok' => true, 'ext' => $tipo, 'mime' => $mimes[$tipo], 'tamano' => $tamano, 'error' => ''];
    }

    /** Devuelve 'pdf', 'jpg' o 'png' segun los primeros bytes del archivo, o null si no es ninguno. */
    public static function tipoPorContenido(string $ruta): ?string
    {
        $h = @fopen($ruta, 'rb');
        if ($h === false) {
            return null;
        }
        $cabecera = (string) fread($h, 1024);
        fclose($h);

        if (strncmp($cabecera, "\xFF\xD8\xFF", 3) === 0) {
            return 'jpg';
        }
        if (strncmp($cabecera, "\x89PNG\r\n\x1a\n", 8) === 0) {
            return 'png';
        }
        // El PDF puede traer unos bytes antes de la firma; la norma permite hasta 1024.
        if (strpos($cabecera, '%PDF-') !== false) {
            return 'pdf';
        }

        return null;
    }

    /**
     * Crea la carpeta si falta y se asegura de que tenga su .htaccess protector. Si la carpeta cuelga de
     * «uploads/», la protección también se pone en la raíz de «uploads/»: Apache la aplica a todas sus
     * subcarpetas, así que quedan cubiertas de una vez las demás pantallas que reciben archivos.
     */
    public static function prepararCarpeta(string $dir): bool
    {
        $dir = rtrim($dir, '/\\');
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $reglas = "# Archivos subidos por usuarios: nunca se ejecutan como script.\n"
            . "<FilesMatch \"(?i)\\.(php[0-9]*|phtml|phar|pl|py|cgi|sh|asp|aspx|jsp)\$\">\n"
            . "    Require all denied\n"
            . "</FilesMatch>\n";

        $destinos = [$dir];
        $normal = str_replace('\\', '/', $dir);
        $pos = strrpos($normal, '/uploads');
        if ($pos !== false) {
            $raizUploads = substr($normal, 0, $pos + strlen('/uploads'));
            if ($raizUploads !== $normal && is_dir($raizUploads)) {
                $destinos[] = $raizUploads;
            }
        }

        foreach ($destinos as $carpeta) {
            if (!is_file($carpeta . '/.htaccess')) {
                @file_put_contents($carpeta . '/.htaccess', $reglas);
            }
        }

        return true;
    }

    /** Mueve (archivo recien subido) o copia (archivo ya en disco) al destino. */
    public static function guardar(string $origen, string $destino): bool
    {
        if (is_uploaded_file($origen)) {
            return @move_uploaded_file($origen, $destino);
        }

        return @copy($origen, $destino);
    }

    /**
     * Nombre original de un archivo, apto para mostrarlo y guardarlo en la base: sin carpetas, sin
     * caracteres de control, en UTF-8 valido y de un largo maximo (sin depender de mbstring).
     */
    public static function nombreOriginalLimpio(string $nombre, int $maxBytes = 200): string
    {
        $nombre = basename(str_replace('\\', '/', $nombre));
        $nombre = preg_replace('/[\x00-\x1F\x7F]/', '', $nombre) ?? '';

        // Un nombre que no sea UTF-8 válido (otra codificación) se reduce a sus caracteres ASCII.
        if (preg_match('//u', $nombre) !== 1) {
            $nombre = preg_replace('/[^\x20-\x7E]/', '', $nombre) ?? '';
        }

        if (strlen($nombre) > $maxBytes) {
            // Se corta por bytes y se descarta el caracter que haya quedado partido a la mitad.
            $nombre = substr($nombre, 0, $maxBytes);
            for ($i = 0; $i < 3 && preg_match('//u', $nombre) !== 1; $i++) {
                $nombre = substr($nombre, 0, -1);
            }
        }

        return $nombre !== '' ? $nombre : 'archivo';
    }

    /** Nombre aleatorio y seguro: {prefijo}_{8 hex}.{ext}. */
    public static function nombreSeguro(string $prefijo, string $ext): string
    {
        $prefijo = preg_replace('/[^A-Za-z0-9_-]/', '', $prefijo) ?? '';

        return ($prefijo !== '' ? $prefijo . '_' : '') . bin2hex(random_bytes(4)) . '.' . $ext;
    }

    /**
     * Normaliza $_FILES['campo'] (un archivo o varios) a una lista de [name, tmp_name, error, size],
     * ignorando las casillas que el usuario dejo vacias.
     *
     * @return array<int,array{name:string,tmp_name:string,error:int,size:int}>
     */
    public static function listaDeArchivos(string $campo): array
    {
        if (!isset($_FILES[$campo]) || !is_array($_FILES[$campo])) {
            return [];
        }

        $f = $_FILES[$campo];
        $nombres = is_array($f['name']) ? $f['name'] : [$f['name']];
        $salida = [];

        foreach ($nombres as $i => $nombre) {
            $error = (int) (is_array($f['error']) ? $f['error'][$i] : $f['error']);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $salida[] = [
                'name' => (string) $nombre,
                'tmp_name' => (string) (is_array($f['tmp_name']) ? $f['tmp_name'][$i] : $f['tmp_name']),
                'error' => $error,
                'size' => (int) (is_array($f['size']) ? $f['size'][$i] : $f['size']),
            ];
        }

        return $salida;
    }

    /** Texto claro para un codigo de error de subida de PHP. */
    public static function mensajeError(int $codigo): string
    {
        return match ($codigo) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Pesa más de lo que permite el servidor.',
            UPLOAD_ERR_PARTIAL => 'Se subió solo una parte del archivo. Inténtalo de nuevo.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'El servidor no pudo guardar el archivo. Inténtalo más tarde.',
            default => 'No se pudo subir el archivo.',
        };
    }

    public static function formatoPeso(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
