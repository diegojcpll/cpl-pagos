<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de NACIONALIDAD. nac_nombre es la clave primaria real
 * (no nac_id, que es el código ISO numérico), así que actualizar,
 * cambiar estado y eliminar identifican la fila por nombre.
 */
final class NacionalidadRepository extends Repository
{
    private const SELECT = 'SELECT nac_id, nac_abrev_3_dig, nac_abrev_2_dig, nac_nombre, nac_estado FROM NACIONALIDAD';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY nac_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorNombre(string $nombre): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE nac_nombre = ? LIMIT 1', [$nombre]);
    }

    /**
     * Nombre duplicado (sin distinguir mayúsculas/minúsculas),
     * excluyendo $excluirNombre al editar.
     */
    public function existeNombreDuplicado(string $nombre, ?string $excluirNombre = null): bool
    {
        $sql = 'SELECT nac_id FROM NACIONALIDAD WHERE LOWER(TRIM(nac_nombre)) = LOWER(?)';
        $parametros = [$nombre];

        if ($excluirNombre !== null) {
            $sql .= ' AND nac_nombre <> ?';
            $parametros[] = $excluirNombre;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros) !== null;
    }

    /** Código duplicado, excluyendo $excluirNombre al editar. */
    public function existeCodigoDuplicado(string $codigo, ?string $excluirNombre = null): bool
    {
        $sql = 'SELECT nac_id FROM NACIONALIDAD WHERE nac_id = ?';
        $parametros = [$codigo];

        if ($excluirNombre !== null) {
            $sql .= ' AND nac_nombre <> ?';
            $parametros[] = $excluirNombre;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros) !== null;
    }

    public function crear(string $nombre, string $codigo, string $abrev3, string $abrev2): void
    {
        $this->ejecutar(
            'INSERT INTO NACIONALIDAD (nac_id, nac_abrev_3_dig, nac_abrev_2_dig, nac_nombre, nac_estado) VALUES (?, ?, ?, ?, 1)',
            [$codigo, $abrev3, $abrev2, $nombre]
        );
    }

    // nac_nombre es PK y FK de PERSONA/TRAMITE_COLEGIATURA sin ON UPDATE
    // RESTRICT: el motor propaga el renombre automáticamente.
    public function actualizar(string $nombreOriginal, string $nombre, string $codigo, string $abrev3, string $abrev2): void
    {
        $this->ejecutar(
            'UPDATE NACIONALIDAD SET nac_id = ?, nac_abrev_3_dig = ?, nac_abrev_2_dig = ?, nac_nombre = ? WHERE nac_nombre = ?',
            [$codigo, $abrev3, $abrev2, $nombre, $nombreOriginal]
        );
    }

    public function cambiarEstado(string $nombre, string $estado): void
    {
        $this->ejecutar('UPDATE NACIONALIDAD SET nac_estado = ? WHERE nac_nombre = ?', [$estado, $nombre]);
    }

    public function eliminar(string $nombre): void
    {
        $this->ejecutar('DELETE FROM NACIONALIDAD WHERE nac_nombre = ?', [$nombre]);
    }

    /** PERSONA.nac_nombre referencia esta tabla. */
    public function contarPersonasAsociadas(string $nombre): int
    {
        return $this->contarRelaciones('PERSONA', 'nac_nombre', $nombre);
    }

    /** TRAMITE_COLEGIATURA.nac_nombre referencia esta tabla. */
    public function contarTramitesAsociados(string $nombre): int
    {
        return $this->contarRelaciones('TRAMITE_COLEGIATURA', 'nac_nombre', $nombre);
    }
}
