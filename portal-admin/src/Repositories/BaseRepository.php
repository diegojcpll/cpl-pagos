<?php
namespace PortalAdmin\Repositories;

use PDO;
use Exception;

abstract class BaseRepository
{
    /**
     * Devuelve la instancia centralizada de la base de datos.
     * Cualquier Repositorio hijo puede llamar a $this->getConnection()
     */
    protected function getConnection(): PDO
    {
        // Ruta absoluta hacia tu archivo legacy db.php en el núcleo del proyecto
        $dbPath = dirname(__DIR__, 3) . '/core/db.php';

        if (!file_exists($dbPath)) {
            throw new Exception("Error Crítico: No se encuentra el archivo de conexión en $dbPath");
        }

        require_once $dbPath;

        // Utilizamos tu clase DB estática tal cual la tenías diseñada
        return \DB::connect();
    }

    /**
     * Ejecuta $operacion dentro de UNA transacción: si algo falla se revierte
     * todo (nada queda a medias). Todos los repositorios comparten la misma
     * conexión, así que varias consultas de distintos repositorios entran
     * en la misma transacción.
     */
    public function transaccion(callable $operacion): mixed
    {
        $pdo = $this->getConnection();
        $pdo->beginTransaction();

        try {
            $resultado = $operacion();
            $pdo->commit();

            return $resultado;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }
}