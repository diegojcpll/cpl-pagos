<?php
/**
 * PROPOSITO: Normaliza una lista de ids recibida del cliente: solo enteros
 * positivos, sin repetidos y con un máximo, para poder usarla en IN (...).
 */
declare(strict_types=1);

namespace PortalIntranet\Support;

final class Ids
{
    /** @return array<int,int> */
    public static function desde(mixed $valor, int $maximo = 500): array
    {
        if (!is_array($valor)) {
            return [];
        }

        $ids = [];

        foreach ($valor as $item) {
            if (is_int($item) || (is_string($item) && ctype_digit($item))) {
                $id = (int) $item;

                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }

        return array_slice(array_values($ids), 0, $maximo);
    }
}
