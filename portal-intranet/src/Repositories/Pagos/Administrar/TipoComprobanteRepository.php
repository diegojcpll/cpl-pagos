<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de TIPO_COMPROBANTE_DE_PAGO (tcp_id es la PK manual, VARCHAR(2)). */
final class TipoComprobanteRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT tcp_id, tcp_nombre, tcp_abreviatura, tcp_estado
             FROM TIPO_COMPROBANTE_DE_PAGO ORDER BY tcp_estado DESC, tcp_nombre ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(string $id): ?array
    {
        return $this->consultarUna(
            'SELECT tcp_id, tcp_nombre, tcp_abreviatura, tcp_estado FROM TIPO_COMPROBANTE_DE_PAGO WHERE tcp_id = ? LIMIT 1',
            [$id]
        );
    }

    public function crear(string $id, string $nombre, string $abreviatura): void
    {
        $this->ejecutar(
            'INSERT INTO TIPO_COMPROBANTE_DE_PAGO (tcp_id, tcp_nombre, tcp_abreviatura, tcp_estado) VALUES (?, ?, ?, 1)',
            [$id, $nombre, $abreviatura !== '' ? $abreviatura : null]
        );
    }

    public function actualizar(string $id, string $nombre, string $abreviatura): void
    {
        $this->ejecutar(
            'UPDATE TIPO_COMPROBANTE_DE_PAGO SET tcp_nombre = ?, tcp_abreviatura = ? WHERE tcp_id = ?',
            [$nombre, $abreviatura !== '' ? $abreviatura : null, $id]
        );
    }

    public function cambiarEstado(string $id, string $estado): void
    {
        $this->ejecutar('UPDATE TIPO_COMPROBANTE_DE_PAGO SET tcp_estado = ? WHERE tcp_id = ?', [$estado, $id]);
    }

    public function eliminar(string $id): void
    {
        $this->ejecutar('DELETE FROM TIPO_COMPROBANTE_DE_PAGO WHERE tcp_id = ?', [$id]);
    }

    /** COMPROBANTE_DE_PAGO.tcp_id referencia esta tabla (fk_comprobante_de_pago_tcp_id). */
    public function contarComprobantesAsociados(string $id): int
    {
        return $this->contarRelaciones('COMPROBANTE_DE_PAGO', 'tcp_id', $id);
    }
}
