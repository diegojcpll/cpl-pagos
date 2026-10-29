<?php
/**
 * PROPOSITO: Reglas del mantenimiento «Parámetros económicos». Guarda por año los valores económicos que cambian
 * cada año: la UIT, el porcentaje de reincorporación (Reglamento Art. 70: 1.5 % de la UIT) con el derecho de
 * reincorporación que resulta, las multas por no votar y por inasistencia a asamblea, el costo del carné y el
 * valor de la cuota. Inflación y ratificación ya no se editan aquí: sus valores guardados no se modifican.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\ParametroEconomicoRepository;
use PortalIntranet\Validators\ValidationException;

final class ParametroEconomicoService
{
    private const MONTO_MAXIMO = 100000;

    public function __construct(private readonly ParametroEconomicoRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        $opcional = static fn ($valor): ?float => $valor !== null ? (float) $valor : null;

        return array_map(static function (array $f) use ($opcional): array {
            $uit = (float) $f['pe_uit'];
            $pct = (float) $f['pe_pct_reincorporacion'];

            return [
                'anio' => (int) $f['pe_anio'],
                'uit' => $uit,
                'pctReincorporacion' => $pct,
                // Derecho de reincorporación = UIT × porcentaje (se calcula, no se guarda)
                'derechoReincorporacion' => round($uit * $pct / 100, 2),
                'multaNoVotar' => $opcional($f['pe_multa_no_votar']),
                'multaInasistencia' => $opcional($f['pe_multa_inasistencia']),
                'carne' => $opcional($f['pe_carne']),
                'valorCuota' => $opcional($f['pe_valor_cuota']),
                'nota' => $f['pe_nota'],
            ];
        }, $this->repositorio->listar());
    }

    /** @param array<string,mixed> $datos */
    public function crear(array $datos): void
    {
        $d = $this->normalizar($datos);

        if ($this->repositorio->porAnio($d['anio']) !== null) {
            throw new ValidationException("Ya existen parámetros para el año {$d['anio']}: edítalos desde la lista.");
        }

        $this->repositorio->insertar($d);
    }

    /** @param array<string,mixed> $datos */
    public function editar(array $datos): void
    {
        $d = $this->normalizar($datos);

        if ($this->repositorio->porAnio($d['anio']) === null) {
            throw new ValidationException("No existen parámetros para el año {$d['anio']}.");
        }

        $this->repositorio->actualizar($d);
    }

    /** @param array<string,mixed> $in @return array<string,mixed> */
    private function normalizar(array $in): array
    {
        $anio = (int) ($in['anio'] ?? 0);
        if ($anio < 2000 || $anio > 2100) {
            throw new ValidationException('El año no es válido (entre 2000 y 2100).');
        }

        $uit = (float) ($in['uit'] ?? 0);
        if ($uit <= 0 || $uit > self::MONTO_MAXIMO) {
            throw new ValidationException('La UIT debe ser un monto mayor a cero.');
        }

        $pctTexto = trim((string) ($in['pct_reincorporacion'] ?? ''));
        $pct = (float) $pctTexto;
        if ($pctTexto === '' || $pct <= 0 || $pct > 100) {
            throw new ValidationException('El porcentaje por reincorporación debe ser mayor a 0 y como máximo 100 %.');
        }

        $nota = mb_substr(trim((string) ($in['nota'] ?? '')), 0, 255);

        return [
            'anio' => $anio,
            'uit' => round($uit, 2),
            'pct_reincorporacion' => round($pct, 3),
            'multa_no_votar' => $this->montoOpcional($in['multa_no_votar'] ?? '', 'La multa por no votar'),
            'multa_inasistencia' => $this->montoOpcional($in['multa_inasistencia'] ?? '', 'La multa por inasistencia a asamblea'),
            'carne' => $this->montoOpcional($in['carne'] ?? '', 'El costo del carné'),
            'valor_cuota' => $this->montoOpcional($in['valor_cuota'] ?? '', 'El valor de la cuota'),
            'nota' => $nota !== '' ? $nota : null,
        ];
    }

    /** Vacío = sin valor (null); si se escribe, debe ser un monto entre 0 y 100,000 con 2 decimales. */
    private function montoOpcional(mixed $valor, string $campo): ?float
    {
        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }

        if (!is_numeric($texto) || (float) $texto < 0 || (float) $texto > self::MONTO_MAXIMO) {
            throw new ValidationException($campo . ' debe ser un monto entre 0 y 100,000.');
        }

        return round((float) $texto, 2);
    }
}
