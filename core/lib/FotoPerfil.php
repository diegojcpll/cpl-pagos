<?php
// /core/lib/FotoPerfil.php
//
// Prepara la foto de perfil de un colegiado a partir de una imagen ya aprobada: la corrige de orientacion,
// la reduce a un maximo de 800 px por lado y la vuelve a guardar como JPG (con lo que se descartan los
// metadatos EXIF, como la ubicacion del telefono). El resultado se guarda donde ya la busca el portal del
// colegiado: assets/img/perfiles/perfil_{per_id}_{marca}.jpg, y PERSONA.per_foto lleva la ruta relativa.

final class FotoPerfil
{
    private const LADO_MAXIMO = 800;

    /**
     * @param string $origenAbs  Ruta fisica de la imagen elegida (JPG o PNG).
     * @param string $raizProyecto Ruta fisica de la raiz del proyecto.
     * @return string Ruta relativa para PERSONA.per_foto (por ejemplo 'assets/img/perfiles/perfil_12_1790000000.jpg').
     * @throws RuntimeException si no se puede procesar o guardar.
     */
    public static function crear(string $origenAbs, string $raizProyecto, int $perId): string
    {
        if (!is_file($origenAbs)) {
            throw new RuntimeException('No se encontró la imagen elegida.');
        }

        $dir = rtrim($raizProyecto, '/\\') . '/assets/img/perfiles';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta de fotos de perfil.');
        }

        $nombre = 'perfil_' . $perId . '_' . time() . '.jpg';
        $destino = $dir . '/' . $nombre;

        $tipo = SubidaSegura::tipoPorContenido($origenAbs);
        if ($tipo !== 'jpg' && $tipo !== 'png') {
            throw new RuntimeException('La foto de perfil debe ser una imagen JPG o PNG.');
        }

        // Sin GD no se puede reducir: se usa tal cual (misma extension que el contenido real).
        if (!function_exists('imagecreatetruecolor')) {
            $nombre = 'perfil_' . $perId . '_' . time() . '.' . $tipo;
            $destino = $dir . '/' . $nombre;
            if (!@copy($origenAbs, $destino)) {
                throw new RuntimeException('No se pudo guardar la foto de perfil.');
            }

            return 'assets/img/perfiles/' . $nombre;
        }

        $img = $tipo === 'png' ? @imagecreatefrompng($origenAbs) : @imagecreatefromjpeg($origenAbs);
        if ($img === false) {
            throw new RuntimeException('No se pudo leer la imagen elegida.');
        }

        // Orientacion de la camara (solo JPG y solo si la extension exif esta disponible).
        if ($tipo === 'jpg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($origenAbs);
            $giro = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
            if ($giro !== 0) {
                $girada = @imagerotate($img, $giro, 0);
                if ($girada !== false) {
                    $img = $girada;
                }
            }
        }

        $ancho = imagesx($img);
        $alto = imagesy($img);
        $escala = min(1, self::LADO_MAXIMO / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        // Fondo blanco: un PNG con transparencia no debe quedar negro al pasar a JPG.
        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopyresampled($lienzo, $img, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        $ok = imagejpeg($lienzo, $destino, 85);

        if (!$ok || !is_file($destino)) {
            throw new RuntimeException('No se pudo guardar la foto de perfil.');
        }

        return 'assets/img/perfiles/' . $nombre;
    }
}
