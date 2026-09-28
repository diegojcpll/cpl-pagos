<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Acceso a datos de UBIGEO. A diferencia de otros catálogos, ubigeo_id
 * (código de 6 dígitos) lo escribe el usuario -- no es autoincremental.
 * Migrado desde api/ubigeo.php.
 */
final class UbigeoRepository extends BaseRepository
{
    private const SELECT = '
        SELECT u.ubigeo_id, u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis,
               u.ubigeo_nomcapitallegal, u.regnat_id, r.regnat_nombre
        FROM UBIGEO u
        LEFT JOIN REGION_NATURAL r ON r.regnat_id = u.regnat_id
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY u.ubigeo_dep ASC, u.ubigeo_prov ASC, u.ubigeo_dis ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarRegiones(): array
    {
        return $this->consultar('SELECT regnat_id, regnat_nombre FROM REGION_NATURAL ORDER BY regnat_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(string $codigo): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE u.ubigeo_id = ? LIMIT 1', [$codigo]);
    }

    public function crear(string $codigo, string $departamento, string $provincia, string $distrito, string $capital, ?int $regionId): void
    {
        $this->ejecutar(
            'INSERT INTO UBIGEO (ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis, ubigeo_nomcapitallegal, regnat_id) VALUES (?, ?, ?, ?, ?, ?)',
            [$codigo, $departamento, $provincia, $distrito, $capital, $regionId]
        );
    }

    public function actualizar(string $codigo, string $departamento, string $provincia, string $distrito, string $capital, ?int $regionId): void
    {
        $this->ejecutar(
            'UPDATE UBIGEO SET ubigeo_dep = ?, ubigeo_prov = ?, ubigeo_dis = ?, ubigeo_nomcapitallegal = ?, regnat_id = ? WHERE ubigeo_id = ?',
            [$departamento, $provincia, $distrito, $capital, $regionId, $codigo]
        );
    }

    public function asignarRegion(string $codigo, ?int $regionId): void
    {
        $this->ejecutar('UPDATE UBIGEO SET regnat_id = ? WHERE ubigeo_id = ?', [$regionId, $codigo]);
    }

    public function eliminar(string $codigo): int
    {
        return $this->ejecutar('DELETE FROM UBIGEO WHERE ubigeo_id = ?', [$codigo])->rowCount();
    }

    /**
     * PERSONA/FAMILIAR/INFORMACION_LABORAL referencian ubigeo_id -- misma
     * idea que categorias.php/aseguradora.php: no eliminar en cascada.
     */
    public function contarRegistrosRelacionados(string $codigo): int
    {
        return $this->contarRelaciones('PERSONA', 'ubigeo_id', $codigo)
            + $this->contarRelaciones('FAMILIAR', 'ubigeo_id', $codigo)
            + $this->contarRelaciones('INFORMACION_LABORAL', 'ubigeo_id', $codigo);
    }
}
