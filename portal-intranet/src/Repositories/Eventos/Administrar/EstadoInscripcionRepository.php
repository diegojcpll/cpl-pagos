<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Eventos\Administrar;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Acceso a datos de estado_inscripcion. La lista de estados es fija (cada uno trae lógica detrás: si cuenta como
 * inscrito y si bloquea duplicados); desde aquí solo se consulta, se renombra y se activa o desactiva.
 */
final class EstadoInscripcionRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> estados con el número de inscripciones que los usan */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT e.esi_codigo, e.esi_nombre, e.esi_cuenta, e.esi_vigente, e.esi_orden, e.esi_estado,
                    (SELECT COUNT(*) FROM INSCRIPCION i WHERE i.ins_estado = e.esi_codigo) AS usos
               FROM estado_inscripcion e
              ORDER BY e.esi_orden ASC, e.esi_codigo ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscar(string $codigo): ?array
    {
        return $this->consultarUna('SELECT esi_codigo, esi_nombre, esi_estado FROM estado_inscripcion WHERE esi_codigo = ? LIMIT 1', [$codigo]);
    }

    public function nombreEnUso(string $nombre, string $codigoExcluido): bool
    {
        return $this->consultarUna(
            'SELECT 1 FROM estado_inscripcion WHERE LOWER(esi_nombre) = LOWER(?) AND esi_codigo <> ? LIMIT 1',
            [$nombre, $codigoExcluido]
        ) !== null;
    }

    public function renombrar(string $codigo, string $nombre): void
    {
        $this->ejecutar('UPDATE estado_inscripcion SET esi_nombre = ? WHERE esi_codigo = ?', [$nombre, $codigo]);
    }

    public function cambiarEstado(string $codigo, bool $activo): void
    {
        $this->ejecutar('UPDATE estado_inscripcion SET esi_estado = ? WHERE esi_codigo = ?', [$activo ? 1 : 0, $codigo]);
    }
}
