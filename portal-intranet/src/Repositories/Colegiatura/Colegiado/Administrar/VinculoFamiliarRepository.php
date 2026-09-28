<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de vinculo_familiar. Catálogo de solo lectura -- no
 * existe crear/actualizar/eliminar en el controller original (solo
 * listar), así que esta Repository no tiene Validator ni operaciones
 * de escritura.
 */
final class VinculoFamiliarRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT vf_id AS id, vf_nombre AS descripcion, vf_estado AS estado FROM vinculo_familiar ORDER BY vf_id ASC'
        );
    }
}
