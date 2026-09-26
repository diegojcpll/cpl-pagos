<?php
namespace PortalAdmin\Repositories\PortalWeb\GestionOperativa;

use PortalAdmin\Repositories\BaseRepository;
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
}