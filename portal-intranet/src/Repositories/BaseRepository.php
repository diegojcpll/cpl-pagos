<?php
namespace PortalIntranet\Repositories;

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

    /** La misma conexión que usan los repositorios, para quien debe escribir sobre ella dentro de su transacción. */
    public function conexion(): PDO
    {
        return $this->getConnection();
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

    /** @return array<int,array<string,mixed>> */
    protected function consultar(string $sql, array $parametros = []): array
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    protected function consultarUna(string $sql, array $parametros = []): ?array
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($parametros);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila === false ? null : $fila;
    }

    protected function ejecutar(string $sql, array $parametros = []): \PDOStatement
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($parametros);

        return $stmt;
    }

    /**
     * Cuenta cuántas filas de $tablaHija referencian $valor por
     * $columnaFk -- para bloquear un DELETE que rompería una FK real.
     */
    protected function contarRelaciones(string $tablaHija, string $columnaFk, string|int $valor): int
    {
        $stmt = $this->getConnection()->prepare("SELECT COUNT(*) FROM `$tablaHija` WHERE `$columnaFk` = ?");
        $stmt->execute([$valor]);

        return (int) $stmt->fetchColumn();
    }
}