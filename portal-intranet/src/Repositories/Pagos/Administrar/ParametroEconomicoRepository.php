<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de parametro_economico: valores por año que el Estatuto deja variables (UIT, inflación, ratificación de la cuota). */
final class ParametroEconomicoRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT * FROM parametro_economico ORDER BY pe_anio DESC');
    }

    /** @return array<string,mixed>|null */
    public function porAnio(int $anio): ?array
    {
        return $this->consultarUna('SELECT * FROM parametro_economico WHERE pe_anio = ? LIMIT 1', [$anio]);
    }

    /** @param array<string,mixed> $d */
    public function insertar(array $d): void
    {
        $this->ejecutar(
            'INSERT INTO parametro_economico (pe_anio, pe_uit, pe_inflacion, pe_carne, pe_cuota_ratificada, pe_ratificacion_fecha, pe_ratificacion_acta, pe_nota)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['anio'], $d['uit'], $d['inflacion'], $d['carne'], $d['ratificada'], $d['fecha'], $d['acta'], $d['nota']]
        );
    }

    /** @param array<string,mixed> $d */
    public function actualizar(array $d): void
    {
        $this->ejecutar(
            'UPDATE parametro_economico
                SET pe_uit = ?, pe_inflacion = ?, pe_carne = ?, pe_cuota_ratificada = ?, pe_ratificacion_fecha = ?, pe_ratificacion_acta = ?, pe_nota = ?
              WHERE pe_anio = ?',
            [$d['uit'], $d['inflacion'], $d['carne'], $d['ratificada'], $d['fecha'], $d['acta'], $d['nota'], $d['anio']]
        );
    }
}
