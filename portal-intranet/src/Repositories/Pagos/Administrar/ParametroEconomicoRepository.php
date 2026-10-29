<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Acceso a datos de parametro_economico: valores económicos por año. La inflación y la ratificación de la cuota
 * ya no se editan desde la pantalla: el INSERT las deja en su valor por defecto y el UPDATE no las toca.
 */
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
            'INSERT INTO parametro_economico (pe_anio, pe_uit, pe_pct_reincorporacion, pe_multa_no_votar, pe_multa_inasistencia, pe_carne, pe_valor_cuota, pe_nota)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['anio'], $d['uit'], $d['pct_reincorporacion'], $d['multa_no_votar'], $d['multa_inasistencia'], $d['carne'], $d['valor_cuota'], $d['nota']]
        );
    }

    /** @param array<string,mixed> $d */
    public function actualizar(array $d): void
    {
        $this->ejecutar(
            'UPDATE parametro_economico
                SET pe_uit = ?, pe_pct_reincorporacion = ?, pe_multa_no_votar = ?, pe_multa_inasistencia = ?, pe_carne = ?, pe_valor_cuota = ?, pe_nota = ?
              WHERE pe_anio = ?',
            [$d['uit'], $d['pct_reincorporacion'], $d['multa_no_votar'], $d['multa_inasistencia'], $d['carne'], $d['valor_cuota'], $d['nota'], $d['anio']]
        );
    }
}
