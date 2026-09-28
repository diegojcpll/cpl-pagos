<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de ESTADO_CIVIL. */
final class EstadoCivilRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT ecv_id, ecv_nombre, ecv_abreviatura, ecv_estado FROM ESTADO_CIVIL ORDER BY ecv_nombre ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT ecv_id, ecv_nombre, ecv_abreviatura, ecv_estado FROM ESTADO_CIVIL WHERE ecv_id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Busca un estado civil con el mismo nombre o abreviatura (sin
     * distinguir mayúsculas/minúsculas), excluyendo $excluirId al editar.
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(string $nombre, string $abreviatura, ?int $excluirId = null): ?array
    {
        $sql = 'SELECT ecv_id FROM ESTADO_CIVIL WHERE (LOWER(TRIM(ecv_nombre)) = LOWER(?) OR UPPER(TRIM(ecv_abreviatura)) = UPPER(?))';
        $parametros = [$nombre, $abreviatura];

        if ($excluirId !== null) {
            $sql .= ' AND ecv_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, string $abreviatura, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO ESTADO_CIVIL (ecv_nombre, ecv_abreviatura, ecv_estado) VALUES (?, ?, ?)',
            [$nombre, $abreviatura, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $abreviatura, string $estado): void
    {
        $this->ejecutar(
            'UPDATE ESTADO_CIVIL SET ecv_nombre = ?, ecv_abreviatura = ?, ecv_estado = ? WHERE ecv_id = ?',
            [$nombre, $abreviatura, $estado, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE ESTADO_CIVIL SET ecv_estado = ? WHERE ecv_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM ESTADO_CIVIL WHERE ecv_id = ?', [$id]);
    }

    // Ningún catálogo referencia ESTADO_CIVIL todavía (es nuevo) -- sin
    // método de conteo de relaciones por ahora. Cuando PERSONA u otra
    // tabla le agregue su FK, agregar aquí un contarRelaciones() igual
    // al de AseguradoraRepository/CategoriaRepository.
}
