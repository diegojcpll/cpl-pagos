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
}
