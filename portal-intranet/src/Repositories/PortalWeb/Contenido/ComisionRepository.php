<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Contenido;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de COMISION + COMISION_FUNCION. Migrado desde api/comisiones.php. */
final class ComisionRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT * FROM COMISION ORDER BY com_orden ASC, com_id ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT * FROM COMISION WHERE com_id = ?', [$id]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarFunciones(int $comId): array
    {
        return $this->consultar(
            'SELECT cf_id, cf_texto, cf_orden FROM COMISION_FUNCION WHERE com_id = ? ORDER BY cf_orden ASC',
            [$comId]
        );
    }

    public function crear(string $icono, string $titulo, string $responsable, string $descripcion, int $orden, int $activo): int
    {
        $this->ejecutar(
            'INSERT INTO COMISION (com_icono, com_titulo, com_responsable, com_descripcion, com_orden, com_activo) VALUES (?, ?, ?, ?, ?, ?)',
            [$icono, $titulo, $responsable, $descripcion, $orden, $activo]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    public function actualizar(int $id, string $icono, string $titulo, string $responsable, string $descripcion, int $orden, int $activo): void
    {
        $this->ejecutar(
            'UPDATE COMISION SET com_icono = ?, com_titulo = ?, com_responsable = ?, com_descripcion = ?, com_orden = ?, com_activo = ? WHERE com_id = ?',
            [$icono, $titulo, $responsable, $descripcion, $orden, $activo, $id]
        );
    }

    public function reemplazarFunciones(int $comId, array $funciones): void
    {
        $this->ejecutar('DELETE FROM COMISION_FUNCION WHERE com_id = ?', [$comId]);

        foreach ($funciones as $indice => $texto) {
            if ($texto === '') {
                continue;
            }

            $this->ejecutar(
                'INSERT INTO COMISION_FUNCION (com_id, cf_texto, cf_orden) VALUES (?, ?, ?)',
                [$comId, $texto, $indice + 1]
            );
        }
    }

    public function cambiarEstado(int $id): void
    {
        $this->ejecutar('UPDATE COMISION SET com_activo = 1 - com_activo WHERE com_id = ?', [$id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM COMISION WHERE com_id = ?', [$id])->rowCount();
    }
}
