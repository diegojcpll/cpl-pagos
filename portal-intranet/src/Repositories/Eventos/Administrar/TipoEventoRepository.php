<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Eventos\Administrar;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Acceso a datos de TIPO_CURSO_EVENTO (no hay una TIPO_EVENTO separada).
 * Migrado desde api/tipo_evento.php.
 */
final class TipoEventoRepository extends BaseRepository
{
    private const SELECT = 'SELECT tce_id, tce_nombre, tce_tipo, tce_estado FROM TIPO_CURSO_EVENTO';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY tce_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE tce_id = ? LIMIT 1', [$id]);
    }

    /** @return array<string,mixed>|null */
    public function buscarDuplicado(string $nombre, ?int $excluirId = null): ?array
    {
        $sql = 'SELECT tce_id FROM TIPO_CURSO_EVENTO WHERE LOWER(TRIM(tce_nombre)) = LOWER(?)';
        $parametros = [$nombre];

        if ($excluirId !== null) {
            $sql .= ' AND tce_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, ?string $tipo, string $estado): int
    {
        $this->ejecutar('INSERT INTO TIPO_CURSO_EVENTO (tce_nombre, tce_tipo, tce_estado) VALUES (?, ?, ?)', [$nombre, $tipo, $estado]);

        return (int) $this->getConnection()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, ?string $tipo, string $estado): void
    {
        $this->ejecutar('UPDATE TIPO_CURSO_EVENTO SET tce_nombre = ?, tce_tipo = ?, tce_estado = ? WHERE tce_id = ?', [$nombre, $tipo, $estado, $id]);
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE TIPO_CURSO_EVENTO SET tce_estado = ? WHERE tce_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM TIPO_CURSO_EVENTO WHERE tce_id = ?', [$id])->rowCount();
    }

    /** CURSO_EVENTO.tce_id referencia esta tabla. */
    public function contarCursosEventosAsociados(int $id): int
    {
        return $this->contarRelaciones('CURSO_EVENTO', 'tce_id', $id);
    }
}
