<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Trabajadores del colegio (quién registra un pago en caja). Migrado
 * desde api/trabajador.php. Mismas columnas que ya lee
 * PortalIntranet\Repositories\Pagos\CatalogoRepository::trabajadoresActivos()
 * (tra_id/tra_apellidos_nombres/tra_estado) -- no renombrar.
 */
final class TrabajadorRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT tra_id, tra_apellidos_nombres, tra_nro_dociden, tra_estado FROM TRABAJADOR ORDER BY tra_apellidos_nombres ASC');
    }

    public function existe(int $id): bool
    {
        return $this->consultarUna('SELECT tra_id FROM TRABAJADOR WHERE tra_id = ? LIMIT 1', [$id]) !== null;
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id): ?array
    {
        return $this->consultarUna('SELECT tra_id, tra_apellidos_nombres, tra_nro_dociden, tra_estado FROM TRABAJADOR WHERE tra_id = ? LIMIT 1', [$id]);
    }

    public function existePorDocumento(string $documento, ?int $excluirId = null): bool
    {
        if ($excluirId !== null) {
            $fila = $this->consultarUna('SELECT tra_id FROM TRABAJADOR WHERE tra_id <> ? AND tra_nro_dociden = ? LIMIT 1', [$excluirId, $documento]);
        } else {
            $fila = $this->consultarUna('SELECT tra_id FROM TRABAJADOR WHERE tra_nro_dociden = ? LIMIT 1', [$documento]);
        }

        return $fila !== null;
    }

    public function crear(string $nombre, ?string $documento, string $estado): int
    {
        $this->ejecutar('INSERT INTO TRABAJADOR (tra_apellidos_nombres, tra_nro_dociden, tra_estado) VALUES (?, ?, ?)', [$nombre, $documento, $estado]);

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, ?string $documento, string $estado): void
    {
        $this->ejecutar('UPDATE TRABAJADOR SET tra_apellidos_nombres = ?, tra_nro_dociden = ?, tra_estado = ? WHERE tra_id = ?', [$nombre, $documento, $estado, $id]);
    }

    public function cambiarEstado(int $id, string $nuevoEstado): void
    {
        $this->ejecutar('UPDATE TRABAJADOR SET tra_estado = ? WHERE tra_id = ?', [$nuevoEstado, $id]);
    }

    /** Pagos registrados a nombre de este trabajador -- no se elimina en cascada. */
    public function contarPagosRegistrados(int $id): int
    {
        return $this->contarRelaciones('PAGO', 'tra_id', $id);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM TRABAJADOR WHERE tra_id = ?', [$id])->rowCount();
    }
}
