<?php
/**
 * PROPOSITO: Quién está editando permisos (el usuario de la sesión): si tiene
 * acceso total, qué cargos posee y qué permisos tiene. Con esto el Validator
 * impide que alguien se asigne o conceda más de lo que él mismo tiene.
 */
declare(strict_types=1);

namespace PortalIntranet\Dto\PortalWeb\Configuracion;

final class ActorPermisosDto
{
    /** Cargo con acceso total (el mismo que hasPermission() deja pasar siempre). */
    public const CARGO_ACCESO_TOTAL = 1;

    /**
     * @param int[] $cargosPropios cargos que el usuario tiene asignados
     * @param array<string,array<string,mixed>> $permisos mod_key => [perm_key => ...]
     */
    public function __construct(
        public readonly bool $accesoTotal,
        public readonly array $cargosPropios,
        public readonly array $permisos
    ) {
    }

    public static function desdeSesion(): self
    {
        $cargoActivo = (int) ($_SESSION['user']['active_role']['cargo_id'] ?? 0);

        return new self(
            $cargoActivo === self::CARGO_ACCESO_TOTAL,
            array_map('intval', getUserCargoIds()),
            getUserPermissions()
        );
    }

    public function tiene(string $modulo, string $accion): bool
    {
        return $this->accesoTotal || isset($this->permisos[$modulo][$accion]);
    }

    /** Cargos cuyos permisos este usuario no puede modificar. */
    public function cargoBloqueado(int $cargoId): bool
    {
        if ($this->accesoTotal) {
            return false;
        }

        return $cargoId === self::CARGO_ACCESO_TOTAL || in_array($cargoId, $this->cargosPropios, true);
    }
}
