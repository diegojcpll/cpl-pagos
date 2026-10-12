<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Registro de acciones sensibles del módulo de Pagos (ver sql/2026_10_01_fase2_pagos_avanzado.sql).
 * Solo inserta y lista -- no hay edición ni borrado de bitácora.
 */
final class BitacoraRepository extends Repository
{
    public function registrar(?int $usuId, string $modulo, string $accion, string $descripcion): void
    {
        $this->ejecutar(
            'INSERT INTO BITACORA (usu_id, bit_modulo, bit_accion, bit_descripcion) VALUES (?, ?, ?, ?)',
            [$usuId, $modulo, $accion, mb_substr($descripcion, 0, 255)]
        );
    }

    /**
     * Registros de un módulo/acción cuya descripción empieza con $prefijo
     * (ej. 'Colegiado col_id=12 ' para el historial de un colegiado).
     *
     * @return array<int,array<string,mixed>>
     */
    public function listarPorPrefijo(string $modulo, string $accion, string $prefijo, int $limite = 100): array
    {
        $patron = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefijo) . '%';

        return $this->consultar(
            'SELECT b.bit_id, b.bit_fecha, b.bit_descripcion, u.usu_nombre_usuario
               FROM BITACORA b
               LEFT JOIN usuario u ON u.usu_id = b.usu_id
              WHERE b.bit_modulo = ? AND b.bit_accion = ? AND b.bit_descripcion LIKE ?
              ORDER BY b.bit_fecha DESC, b.bit_id DESC
              LIMIT ' . max(1, min(500, $limite)),
            [$modulo, $accion, $patron]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function listarRecientes(int $limite = 50): array
    {
        return $this->consultar(
            'SELECT b.bit_id, b.bit_fecha, b.bit_modulo, b.bit_accion, b.bit_descripcion,
                    u.usu_nombre_usuario
               FROM BITACORA b
               LEFT JOIN usuario u ON u.usu_id = b.usu_id
              ORDER BY b.bit_fecha DESC, b.bit_id DESC
              LIMIT ' . max(1, min(500, $limite))
        );
    }
}
