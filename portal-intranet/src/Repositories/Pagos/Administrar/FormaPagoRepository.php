<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de FORMA_DE_PAGO (fp_codigo es la PK manual, VARCHAR(3)). */
final class FormaPagoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT fp_codigo, fp_nombre, fp_estado FROM FORMA_DE_PAGO ORDER BY fp_estado DESC, fp_nombre ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorCodigo(string $codigo): ?array
    {
        return $this->consultarUna(
            'SELECT fp_codigo, fp_nombre, fp_estado FROM FORMA_DE_PAGO WHERE fp_codigo = ? LIMIT 1',
            [$codigo]
        );
    }

    public function crear(string $codigo, string $nombre, string $estado): void
    {
        $this->ejecutar(
            'INSERT INTO FORMA_DE_PAGO (fp_codigo, fp_nombre, fp_estado) VALUES (?, ?, ?)',
            [$codigo, $nombre, $estado]
        );
    }

    public function actualizar(string $codigo, string $nombre, string $estado): void
    {
        $this->ejecutar(
            'UPDATE FORMA_DE_PAGO SET fp_nombre = ?, fp_estado = ? WHERE fp_codigo = ?',
            [$nombre, $estado, $codigo]
        );
    }

    public function cambiarEstado(string $codigo, string $estado): void
    {
        $this->ejecutar('UPDATE FORMA_DE_PAGO SET fp_estado = ? WHERE fp_codigo = ?', [$estado, $codigo]);
    }

    public function eliminar(string $codigo): void
    {
        $this->ejecutar('DELETE FROM FORMA_DE_PAGO WHERE fp_codigo = ?', [$codigo]);
    }

    /** PAGO.fp_codigo referencia esta tabla (fk_pago_fp_codigo). */
    public function contarPagosAsociados(string $codigo): int
    {
        return $this->contarRelaciones('PAGO', 'fp_codigo', $codigo);
    }
}
