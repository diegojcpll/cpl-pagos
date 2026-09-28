<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de GRADO_ACADEMICO. */
final class GradoAcademicoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT ga_id, ga_nombre, ga_estado FROM GRADO_ACADEMICO ORDER BY ga_id ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT ga_id, ga_nombre, ga_estado FROM GRADO_ACADEMICO WHERE ga_id = ? LIMIT 1', [$id]);
    }

    /**
     * Busca un grado académico con el mismo nombre (sin distinguir
     * mayúsculas/minúsculas), excluyendo $excluirId al editar.
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(string $nombre, ?int $excluirId = null): ?array
    {
        $sql = 'SELECT ga_id FROM GRADO_ACADEMICO WHERE LOWER(TRIM(ga_nombre)) = LOWER(?)';
        $parametros = [$nombre];

        if ($excluirId !== null) {
            $sql .= ' AND ga_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, string $estado): int
    {
        $this->ejecutar('INSERT INTO GRADO_ACADEMICO (ga_nombre, ga_estado) VALUES (?, ?)', [$nombre, $estado]);

        return (int) $this->conexion()->lastInsertId();
    }

    // El estado no se toca durante la edición -- se cambia aparte con
    // cambiarEstado(), mismo criterio que categorias.php.
    public function actualizar(int $id, string $nombre): void
    {
        $this->ejecutar('UPDATE GRADO_ACADEMICO SET ga_nombre = ? WHERE ga_id = ?', [$nombre, $id]);
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE GRADO_ACADEMICO SET ga_estado = ? WHERE ga_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM GRADO_ACADEMICO WHERE ga_id = ?', [$id]);
    }

    /** TRAMITE_COLEGIATURA.ga_id referencia esta tabla. */
    public function contarTramitesAsociados(int $id): int
    {
        return $this->contarRelaciones('TRAMITE_COLEGIATURA', 'ga_id', $id);
    }
}
