<?php
namespace PortalIntranet\Repositories\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\BaseRepository;
use PDO;
use Exception;

class TicketRepository extends BaseRepository
{
    public function obtenerCategorias(): array
    {
        try {
            $sql = "SELECT cat_tic_nombre
                    FROM categoria_ticket
                    WHERE cat_tic_estado = 1
                    ORDER BY cat_tic_nombre ASC";

            // Usamos PDO desde nuestra conexión global centralizada
            $stmt = $this->getConnection()->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('Error al obtener categorías de tickets: ' . $e->getMessage());
            return [];
        }
    }

    /** @return array<int,array<string,mixed>> Migrado desde api/tickets.php (action=listar). */
    public function listar(): array
    {
        $stmt = $this->getConnection()->query("
            SELECT
                t.tic_id, t.usu_id, t.tic_codigo, t.tic_categoria, t.tic_asunto,
                t.tic_descripcion, t.tic_archivo, t.tic_estado, t.observacion,
                t.area_destino, t.tic_fecha,
                p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_razon_social
            FROM ticket_soporte t
            LEFT JOIN usuario u ON u.usu_id = t.usu_id
            LEFT JOIN PERSONA p ON p.per_id = u.per_id
            ORDER BY t.tic_id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->getConnection()->prepare('SELECT tic_id, tic_archivo FROM ticket_soporte WHERE tic_id = ?');
        $stmt->execute([$id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila === false ? null : $fila;
    }

    public function actualizarEstado(int $id, string $estado, string $observacion, string $areaDestino): void
    {
        $stmt = $this->getConnection()->prepare(
            'UPDATE ticket_soporte SET tic_estado = ?, observacion = ?, area_destino = ? WHERE tic_id = ?'
        );
        $stmt->execute([$estado, $observacion, $areaDestino, $id]);
    }

    public function eliminar(int $id): int
    {
        $stmt = $this->getConnection()->prepare('DELETE FROM ticket_soporte WHERE tic_id = ?');
        $stmt->execute([$id]);

        return $stmt->rowCount();
    }
}