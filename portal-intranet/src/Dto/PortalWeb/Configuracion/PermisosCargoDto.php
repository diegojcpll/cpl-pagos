<?php
/**
 * PROPOSITO: Petición de "guardar permisos de un cargo", ya limpia y tipada
 * (sin validar contra el catálogo: eso lo hace PermisoValidator).
 */
declare(strict_types=1);

namespace PortalIntranet\Dto\PortalWeb\Configuracion;

final class PermisosCargoDto
{
    /**
     * @param ?array<int,array{mod:string,perm:string}> $permisos null = la petición
     *        no trae una lista de permisos (mal formada); [] = "sin ningún permiso".
     */
    public function __construct(
        public readonly int $cargoId,
        public readonly ?array $permisos
    ) {
    }

    /** @param array<string,mixed> $datos */
    public static function desdeArray(array $datos): self
    {
        $permisos = null;

        if (is_array($datos['permisos'] ?? null)) {
            $permisos = [];

            foreach ($datos['permisos'] as $item) {
                // Un elemento que no es un par {mod_key, perm_key} queda como
                // par vacío y el Validator lo rechaza (no se descarta en silencio).
                if (!is_array($item)) {
                    $permisos[] = ['mod' => '', 'perm' => ''];
                    continue;
                }

                $permisos[] = [
                    'mod' => is_string($item['mod_key'] ?? null) ? trim($item['mod_key']) : '',
                    'perm' => is_string($item['perm_key'] ?? null) ? trim($item['perm_key']) : '',
                ];
            }
        }

        $cargo = $datos['cargo_id'] ?? 0;

        return new self(
            is_scalar($cargo) && ctype_digit((string) $cargo) ? (int) $cargo : 0,
            $permisos
        );
    }
}
