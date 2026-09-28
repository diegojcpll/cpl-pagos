<?php

declare(strict_types=1);

namespace PortalIntranet\Shared;

use PDO;
use PDOStatement;

/**
 * Base de acceso a datos vía PDO para las Repositories de app/.
 *
 * Solo envuelve lo que ya se repetía sin extraer en cada api/*.php del
 * proyecto (prepare + execute, y el conteo de relaciones antes de
 * eliminar -- ver api/trabajador.php, api/gestion_colegiado/sanciones.php)
 * en 3 métodos protegidos. Cada Repository concreta sigue escribiendo su
 * propio SQL: esto no es un ORM, solo evita repetir el mismo
 * prepare()/execute() en cada consulta.
 */
abstract class Repository
{
    public function __construct(protected readonly PDO $pdo)
    {
    }

    /**
     * Expone la conexión para que un Service que coordina varias
     * Repositories en una misma operación (ej. GestionPagosColegiadoService
     * registrando un pago: INSERT PAGO + INSERT DETALLE_PAGO + UPDATE
     * DEUDA) pueda envolverlas en una sola transacción. Todas las
     * Repositories de una misma request comparten la misma instancia de
     * PDO (DB::connect() es un singleton), así que da igual desde cuál
     * de ellas se pida.
     */
    public function conexion(): PDO
    {
        return $this->pdo;
    }

    /** @return array<int,array<string,mixed>> */
    protected function consultar(string $sql, array $parametros = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    protected function consultarUna(string $sql, array $parametros = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila === false ? null : $fila;
    }

    protected function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);

        return $stmt;
    }

    /**
     * Cuenta cuántas filas de $tablaHija referencian $valor por
     * $columnaFk -- para bloquear un DELETE que rompería una FK real,
     * mismo criterio que api/trabajador.php y las demás Repositories
     * de Pagos.
     */
    protected function contarRelaciones(string $tablaHija, string $columnaFk, string|int $valor): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `$tablaHija` WHERE `$columnaFk` = ?");
        $stmt->execute([$valor]);

        return (int) $stmt->fetchColumn();
    }
}
