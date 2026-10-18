<?php
/**
 * PROPOSITO: Convierte las rutas de adjuntos guardadas en la BD (texto separado por comas o JSON) en rutas físicas
 * existentes, restringidas a las carpetas de subidas permitidas (uploads/tramites y portal-public/mesa_partes_pdf),
 * para poder descargarlas o comprimirlas sin exponer ni leer archivos fuera de esas carpetas.
 */
declare(strict_types=1);

namespace PortalIntranet\Support;

final class AdjuntosFisicos
{
    /**
     * @param array<int,string> $textos Cada elemento puede traer una ruta, varias separadas por coma o un JSON con una lista.
     * @return array<int,string> Rutas físicas absolutas, sin repetir, en el orden recibido.
     */
    public static function resolver(array $textos): array
    {
        $permitidas = array_filter([
            realpath(PROJECT_ROOT . '/uploads/tramites'),
            realpath(PROJECT_ROOT . '/portal-public/mesa_partes_pdf'),
        ]);

        $fisicas = [];

        foreach ($textos as $texto) {
            $texto = trim((string) $texto);

            if ($texto === '') {
                continue;
            }

            $json = json_decode($texto, true);
            $partes = json_last_error() === JSON_ERROR_NONE && is_array($json) ? $json : explode(',', $texto);

            foreach ($partes as $ruta) {
                $ruta = trim((string) $ruta);

                if ($ruta === '' || preg_match('#^https?://#i', $ruta)) {
                    continue;
                }

                $abs = realpath(PROJECT_ROOT . '/' . ltrim($ruta, '/'));

                if ($abs === false || !is_file($abs) || in_array($abs, $fisicas, true)) {
                    continue;
                }

                foreach ($permitidas as $base) {
                    if (strncmp($abs, $base . DIRECTORY_SEPARATOR, strlen($base) + 1) === 0) {
                        $fisicas[] = $abs;
                        break;
                    }
                }
            }
        }

        return $fisicas;
    }
}
