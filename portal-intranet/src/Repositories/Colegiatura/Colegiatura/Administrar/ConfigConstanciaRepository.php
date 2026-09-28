<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de la vista filtrada de TIPO_TRAMITE que sí genera una
 * constancia descargable. No es un catálogo propio (TIPO_TRAMITE ya se
 * administra en Portal web > Configuración > Tipo de trámites); esta
 * Repository solo cubre tit_numero_descargas, el único campo que esa
 * pantalla no edita.
 */
final class ConfigConstanciaRepository extends Repository
{
    private const FILTRO_TIPOS_CONSTANCIA = "
        LOWER(tit_nombre) LIKE '%habilidad%'
        OR LOWER(tit_nombre) LIKE '%certificado%'
        OR LOWER(tit_nombre) LIKE '%adeudo%'
    ";

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('
            SELECT tit_id, tit_nombre, tit_monto, tit_numero_descargas, tit_estado
            FROM TIPO_TRAMITE
            WHERE (' . self::FILTRO_TIPOS_CONSTANCIA . ')
            ORDER BY tit_nombre ASC
        ');
    }

    /**
     * Busca dentro del mismo subconjunto que listar() -- así este
     * endpoint no puede tocar un tipo de trámite ajeno a las constancias
     * (ej. "Colegiatura") aunque alguien manipule el tit_id enviado.
     *
     * @return array<string,mixed>|null
     */
    public function buscarConstanciaPorId(int $id): ?array
    {
        return $this->consultarUna('
            SELECT tit_id, tit_nombre, tit_monto, tit_numero_descargas, tit_estado
            FROM TIPO_TRAMITE
            WHERE tit_id = ? AND (' . self::FILTRO_TIPOS_CONSTANCIA . ')
            LIMIT 1
        ', [$id]);
    }

    public function actualizarNumeroDescargas(int $id, int $numeroDescargas): void
    {
        $this->ejecutar('UPDATE TIPO_TRAMITE SET tit_numero_descargas = ? WHERE tit_id = ?', [$numeroDescargas, $id]);
    }
}
