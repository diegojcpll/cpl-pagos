<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Colegiado;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de cuota_extraordinaria: las cuotas extraordinarias aprobadas por la Asamblea y cuántas deudas generaron. */
final class CuotaExtraordinariaRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT cex_id, cex_nombre, cex_monto, cex_vencimiento, cex_acta, cex_fecha_acta, cex_generadas, cex_usuario, cex_fecha,
                    (SELECT COUNT(*) FROM DEUDA d WHERE d.deu_descripcion = cex_nombre AND d.deu_saldo > 0) AS pendientes,
                    (SELECT COALESCE(SUM(d.deu_monto_original - d.deu_saldo), 0) FROM DEUDA d WHERE d.deu_descripcion = cex_nombre) AS recaudado
               FROM cuota_extraordinaria
              ORDER BY cex_id DESC'
        );
    }

    public function existeNombre(string $nombre): bool
    {
        return $this->consultarUna('SELECT 1 FROM cuota_extraordinaria WHERE cex_nombre = ? LIMIT 1', [$nombre]) !== null
            || $this->consultarUna('SELECT 1 FROM DEUDA WHERE deu_descripcion = ? LIMIT 1', [$nombre]) !== null;
    }

    /** @param array<string,mixed> $d */
    public function insertar(array $d): int
    {
        $this->ejecutar(
            'INSERT INTO cuota_extraordinaria (cex_nombre, cex_monto, cex_vencimiento, cex_acta, cex_fecha_acta, cex_usuario) VALUES (?, ?, ?, ?, ?, ?)',
            [$d['nombre'], $d['monto'], $d['vencimiento'], $d['acta'], $d['fechaActa'], $d['usuario']]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    public function registrarGeneradas(int $id, int $generadas): void
    {
        $this->ejecutar('UPDATE cuota_extraordinaria SET cex_generadas = ? WHERE cex_id = ?', [$generadas, $id]);
    }

    /** @return array<string,mixed>|null */
    public function buscar(int $id): ?array
    {
        return $this->consultarUna('SELECT * FROM cuota_extraordinaria WHERE cex_id = ? LIMIT 1', [$id]);
    }

    /**
     * Deudas que generó la cuota (se identifican por el concepto y por llevar el nombre de la cuota en la descripción).
     *
     * @return array<int,array<string,mixed>>
     */
    public function deudas(string $nombre, int $concId): array
    {
        return $this->consultar(
            'SELECT d.deu_id, d.per_id, d.deu_monto_original, d.deu_saldo,
                    TRIM(CONCAT(COALESCE(p.per_ape_paterno, \'\'), \' \', COALESCE(p.per_ape_materno, \'\'), \', \', COALESCE(p.per_nombres, \'\'))) AS persona,
                    (SELECT c.col_nro_registro_cpp FROM COLEGIADO c WHERE c.per_id = d.per_id ORDER BY c.col_id LIMIT 1) AS colegiatura,
                    (SELECT COUNT(*) FROM DETALLE_PAGO dp WHERE dp.deu_id = d.deu_id) AS pagos
               FROM DEUDA d
               JOIN PERSONA p ON p.per_id = d.per_id
              WHERE d.conc_id = ? AND d.deu_descripcion = ?
              ORDER BY persona',
            [$concId, $nombre]
        );
    }

    /** Deudas de la cuota que ya tienen algún pago aplicado (aunque luego se haya extornado). */
    public function deudasConPagos(string $nombre, int $concId): int
    {
        $fila = $this->consultarUna(
            'SELECT COUNT(DISTINCT d.deu_id) AS n
               FROM DEUDA d
               JOIN DETALLE_PAGO dp ON dp.deu_id = d.deu_id
              WHERE d.conc_id = ? AND d.deu_descripcion = ?',
            [$concId, $nombre]
        );

        return (int) ($fila['n'] ?? 0);
    }

    /** @param array<string,mixed> $d */
    public function actualizar(int $id, array $d): void
    {
        $this->ejecutar(
            'UPDATE cuota_extraordinaria SET cex_nombre = ?, cex_monto = ?, cex_vencimiento = ?, cex_acta = ?, cex_fecha_acta = ? WHERE cex_id = ?',
            [$d['nombre'], $d['monto'], $d['vencimiento'], $d['acta'], $d['fechaActa'], $id]
        );
    }

    /**
     * Lleva a las deudas generadas el nuevo nombre y vencimiento; el monto solo cuando $nuevoMonto no es null
     * (el servicio lo permite únicamente si ninguna deuda tiene pagos).
     */
    public function actualizarDeudas(string $nombreAnterior, int $concId, string $nombreNuevo, string $vencimiento, ?float $nuevoMonto): void
    {
        if ($nuevoMonto !== null) {
            $this->ejecutar(
                'UPDATE DEUDA SET deu_descripcion = ?, deu_fecha_vencimiento = ?, deu_monto_original = ?, deu_saldo = ?
                  WHERE conc_id = ? AND deu_descripcion = ?',
                [$nombreNuevo, $vencimiento . ' 00:00:00', $nuevoMonto, $nuevoMonto, $concId, $nombreAnterior]
            );

            return;
        }

        $this->ejecutar(
            'UPDATE DEUDA SET deu_descripcion = ?, deu_fecha_vencimiento = ? WHERE conc_id = ? AND deu_descripcion = ?',
            [$nombreNuevo, $vencimiento . ' 00:00:00', $concId, $nombreAnterior]
        );
    }

    /** Borra la cuota y sus deudas (el servicio solo lo permite si ninguna deuda tiene pagos). */
    public function eliminar(int $id, string $nombre, int $concId): int
    {
        $borradas = $this->ejecutar('DELETE FROM DEUDA WHERE conc_id = ? AND deu_descripcion = ?', [$concId, $nombre])->rowCount();
        $this->ejecutar('DELETE FROM cuota_extraordinaria WHERE cex_id = ?', [$id]);

        return $borradas;
    }
}
