<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de REQUISITO. */
final class RequisitoRepository extends Repository
{
    private const SELECT = 'SELECT req_id, req_nombre_web, req_nombre_app, req_abreviatura, req_estado, req_cat_id FROM REQUISITO';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY req_id ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE req_id = ? LIMIT 1', [$id]);
    }

    /**
     * Duplicado por abreviatura (es el "código" que referencia al
     * requisito en otras pantallas), excluyendo $excluirId al editar.
     */
    public function existeAbreviaturaDuplicada(string $abreviatura, ?int $excluirId = null): bool
    {
        $sql = 'SELECT req_id FROM REQUISITO WHERE UPPER(TRIM(req_abreviatura)) = UPPER(?)';
        $parametros = [$abreviatura];

        if ($excluirId !== null) {
            $sql .= ' AND req_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros) !== null;
    }

    public function crear(string $nombreWeb, string $nombreApp, string $abreviatura, ?int $catId = null): int
    {
        $this->ejecutar(
            'INSERT INTO REQUISITO (req_nombre_web, req_nombre_app, req_abreviatura, req_estado, req_cat_id) VALUES (?, ?, ?, 1, ?)',
            [$nombreWeb, $nombreApp, $abreviatura, $catId]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombreWeb, string $nombreApp, string $abreviatura, ?int $catId = null): void
    {
        $this->ejecutar(
            'UPDATE REQUISITO SET req_nombre_web = ?, req_nombre_app = ?, req_abreviatura = ?, req_cat_id = ? WHERE req_id = ?',
            [$nombreWeb, $nombreApp, $abreviatura, $catId, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE REQUISITO SET req_estado = ? WHERE req_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM REQUISITO WHERE req_id = ?', [$id])->rowCount();
    }

    /** requisito_colegiado.req_id referencia esta tabla. */
    public function contarColegiadosAsociados(int $id): int
    {
        return $this->contarRelaciones('requisito_colegiado', 'req_id', $id);
    }
}
