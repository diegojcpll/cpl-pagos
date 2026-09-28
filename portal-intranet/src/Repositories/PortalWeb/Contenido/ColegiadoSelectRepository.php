<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Contenido;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Catálogos para poblar los <select> del "Consejo Directivo" dentro del
 * formulario de Nueva publicación (contenido institucional). Migrado
 * desde api/colegiados_select.php.
 */
final class ColegiadoSelectRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> */
    public function listarColegiados(): array
    {
        return $this->consultar("
            SELECT c.col_id,
                   CONCAT(TRIM(p.per_nombres),' ',TRIM(p.per_ape_paterno),' ',TRIM(p.per_ape_materno)) AS nombre_completo,
                   p.per_nro_dociden,
                   p.per_foto
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            ORDER BY p.per_nombres, p.per_ape_paterno, p.per_ape_materno
        ");
    }

    /** @return array<int,array<string,mixed>> */
    public function listarCargos(): array
    {
        return $this->consultar('
            SELECT cargo_id, cargo_nombre
            FROM CARGO
            WHERE cargo_estado = 1
            ORDER BY cargo_id ASC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPeriodos(): array
    {
        return $this->consultar('
            SELECT perio_id, perio_nombre
            FROM PERIODO
            WHERE perio_estado = 1
            ORDER BY perio_nombre DESC
        ');
    }
}
