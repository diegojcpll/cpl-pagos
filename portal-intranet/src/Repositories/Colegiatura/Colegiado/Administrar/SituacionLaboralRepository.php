<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de SITUACION_LABORAL. */
final class SituacionLaboralRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT sl_id, sl_nombre, sl_estado FROM SITUACION_LABORAL ORDER BY sl_id ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT sl_id, sl_nombre, sl_estado FROM SITUACION_LABORAL WHERE sl_id = ? LIMIT 1', [$id]);
    }

    /**
     * Busca una situación laboral con el mismo nombre (sin distinguir
     * mayúsculas/minúsculas), excluyendo $excluirId al editar.
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(string $nombre, ?int $excluirId = null): ?array
    {
        $sql = 'SELECT sl_id FROM SITUACION_LABORAL WHERE LOWER(TRIM(sl_nombre)) = LOWER(?)';
        $parametros = [$nombre];

        if ($excluirId !== null) {
            $sql .= ' AND sl_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, string $estado): int
    {
        $this->ejecutar('INSERT INTO SITUACION_LABORAL (sl_nombre, sl_estado) VALUES (?, ?)', [$nombre, $estado]);

        return (int) $this->conexion()->lastInsertId();
    }

    // El estado no se toca durante la edición -- se cambia aparte con
    // cambiarEstado(), mismo criterio que categorias.php.
    public function actualizar(int $id, string $nombre): void
    {
        $this->ejecutar('UPDATE SITUACION_LABORAL SET sl_nombre = ? WHERE sl_id = ?', [$nombre, $id]);
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE SITUACION_LABORAL SET sl_estado = ? WHERE sl_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM SITUACION_LABORAL WHERE sl_id = ?', [$id]);
    }

    /** TRAMITE_COLEGIATURA.sl_id referencia esta tabla. */
    public function contarTramitesAsociados(int $id): int
    {
        return $this->contarRelaciones('TRAMITE_COLEGIATURA', 'sl_id', $id);
    }
}
