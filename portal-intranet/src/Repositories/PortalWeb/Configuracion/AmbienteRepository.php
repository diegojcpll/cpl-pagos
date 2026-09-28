<?php
/**
 * PROPOSITO: Único lugar del módulo con sentencias SQL sobre la tabla Ambiente.
 * Recibe órdenes del Service y devuelve resultados simples (arrays, ids, bool).
 */
declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Dto\PortalWeb\Configuracion\AmbienteDto;
use mysqli;
use RuntimeException;

require_once PROJECT_ROOT . '/config/database.php';

final class AmbienteRepository
{
    private ?mysqli $conexion = null;

    /**
     * getConnection() abre una conexión NUEVA en cada llamada, y una conexión
     * sin referencias se cierra sola: si el statement sigue vivo, la consulta
     * falla con "MySQL server has gone away". Se abre una vez y se conserva.
     */
    private function conexion(): mysqli
    {
        return $this->conexion ??= getConnection();
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        $resultado = $this->conexion()->query(
            'SELECT id, nombre, capacidad, precio_base, ruta_imagen, estado
             FROM Ambiente
             ORDER BY id DESC'
        );

        $filas = [];

        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $filas[] = $fila;
            }
        }

        return $filas;
    }

    public function guardar(AmbienteDto $dto): int
    {
        $stmt = $this->preparar(
            'INSERT INTO Ambiente (nombre, capacidad, precio_base, ruta_imagen, estado)
             VALUES (?, ?, ?, ?, ?)'
        );

        // bind_param recibe variables por referencia: no admite propiedades readonly del DTO
        $nombre = $dto->nombre;
        $capacidad = $dto->capacidad;
        $precioBase = $dto->precioBase;
        $imagen = $dto->imagen;
        $estado = $dto->estado;

        $stmt->bind_param('sidsi', $nombre, $capacidad, $precioBase, $imagen, $estado);

        if (!$stmt->execute()) {
            throw new RuntimeException('Error al guardar el Ambiente: ' . $stmt->error);
        }

        $id = (int) $stmt->insert_id;
        $stmt->close();

        return $id;
    }

    public function actualizar(AmbienteDto $dto): void
    {
        $stmt = $this->preparar(
            'UPDATE Ambiente
             SET nombre = ?, capacidad = ?, precio_base = ?, ruta_imagen = ?, estado = ?
             WHERE id = ?'
        );

        $nombre = $dto->nombre;
        $capacidad = $dto->capacidad;
        $precioBase = $dto->precioBase;
        $imagen = $dto->imagen;
        $estado = $dto->estado;
        $id = $dto->id;

        $stmt->bind_param('sidsii', $nombre, $capacidad, $precioBase, $imagen, $estado, $id);

        if (!$stmt->execute()) {
            throw new RuntimeException('Error al actualizar el Ambiente: ' . $stmt->error);
        }

        $stmt->close();
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $stmt = $this->preparar('UPDATE Ambiente SET estado = ? WHERE id = ?');
        $stmt->bind_param('ii', $estado, $id);

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->preparar('DELETE FROM Ambiente WHERE id = ?');
        $stmt->bind_param('i', $id);

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    private function preparar(string $sql): \mysqli_stmt
    {
        $conexion = $this->conexion();
        $stmt = $conexion->prepare($sql);

        if (!$stmt) {
            throw new RuntimeException('Error al preparar la consulta: ' . $conexion->error);
        }

        return $stmt;
    }
}
