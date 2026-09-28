<?php
/**
 * PROPOSITO: Reglas de validación al asignar permisos a un cargo.
 * Solo se aceptan pares (módulo, acción) que existan en el catálogo del
 * sistema: el cliente no puede inventar permisos nuevos ni imponer su
 * etiqueta (la etiqueta sale del catálogo).
 */
declare(strict_types=1);

namespace PortalIntranet\Validators\PortalWeb\Configuracion;

use PortalIntranet\Dto\PortalWeb\Configuracion\ActorPermisosDto;
use PortalIntranet\Dto\PortalWeb\Configuracion\PermisosCargoDto;
use PortalIntranet\Validators\ValidationException;

final class PermisoValidator
{
    private const MAXIMO_PERMISOS = 1000;

    public function idCargo(int $cargoId): void
    {
        if ($cargoId <= 0) {
            throw new ValidationException('Falta el cargo');
        }
    }

    /**
     * Impide la escalada de privilegios: nadie se da a sí mismo ni concede a
     * otros más de lo que él mismo tiene. Quitar permisos siempre está permitido.
     *
     * @param array<int,array<string,mixed>> $actuales filas (mod_key, perm_key) que el cargo ya tiene
     * @param array<int,array{mod:string,perm:string,label:string}> $nuevos lista final pedida
     */
    public function autorizar(ActorPermisosDto $actor, int $cargoId, array $actuales, array $nuevos): void
    {
        if ($actor->accesoTotal) {
            return;
        }

        if ($cargoId === ActorPermisosDto::CARGO_ACCESO_TOTAL) {
            throw new ValidationException('Solo quien tiene acceso total puede modificar este cargo');
        }

        if ($actor->cargoBloqueado($cargoId)) {
            throw new ValidationException('No puedes modificar los permisos de tu propio cargo');
        }

        $yaTenia = [];

        foreach ($actuales as $fila) {
            $yaTenia[$fila['mod_key'] . '||' . $fila['perm_key']] = true;
        }

        foreach ($nuevos as $permiso) {
            if (!isset($yaTenia[$permiso['mod'] . '||' . $permiso['perm']])
                && !$actor->tiene($permiso['mod'], $permiso['perm'])) {
                throw new ValidationException('No puedes conceder permisos que tú no tienes');
            }
        }
    }

    /**
     * Devuelve los permisos sin repetidos, con su etiqueta del catálogo.
     *
     * @param array<string,array<string,string>> $permitidos mod_key => [perm_key => etiqueta]
     * @return array<int,array{mod:string,perm:string,label:string}>
     */
    public function permisos(PermisosCargoDto $dto, array $permitidos): array
    {
        $this->idCargo($dto->cargoId);

        // Sin lista de permisos no se hace nada: una petición mal formada
        // nunca debe interpretarse como "quitarle todo al cargo".
        if ($dto->permisos === null || count($dto->permisos) > self::MAXIMO_PERMISOS) {
            throw new ValidationException('Solicitud inválida');
        }

        $unicos = [];

        foreach ($dto->permisos as $permiso) {
            $modulo = $permiso['mod'];
            $accion = $permiso['perm'];

            if (!isset($permitidos[$modulo][$accion])) {
                throw new ValidationException('Hay un permiso que no existe en el sistema');
            }

            $unicos[$modulo . '||' . $accion] = [
                'mod' => $modulo,
                'perm' => $accion,
                'label' => $permitidos[$modulo][$accion],
            ];
        }

        return array_values($unicos);
    }
}
