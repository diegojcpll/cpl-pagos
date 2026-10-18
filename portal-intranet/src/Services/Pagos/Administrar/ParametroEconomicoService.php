<?php
/**
 * PROPOSITO: Reglas del mantenimiento «Parámetros económicos». Guarda por año los valores que el Estatuto deja variables:
 * la UIT (multa de 1.5 % del Reglamento Art. 70 y derecho de apelación de 10 % del Art. 75), la inflación anual que topa la
 * cuota mensual (Reglamento Art. 40) y la ratificación de esa cuota por la Asamblea (Art. 40).
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\ParametroEconomicoRepository;
use PortalIntranet\Validators\ValidationException;

final class ParametroEconomicoService
{
    public function __construct(private readonly ParametroEconomicoRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map(static function (array $f): array {
            $uit = (float) $f['pe_uit'];

            return [
                'anio' => (int) $f['pe_anio'],
                'uit' => $uit,
                'multaMora' => round($uit * 0.015, 2),
                'apelacion' => round($uit * 0.10, 2),
                'inflacion' => $f['pe_inflacion'] !== null ? (float) $f['pe_inflacion'] : null,
                'carne' => $f['pe_carne'] !== null ? (float) $f['pe_carne'] : null,
                'ratificada' => (int) $f['pe_cuota_ratificada'] === 1,
                'fechaRatificacion' => $f['pe_ratificacion_fecha'],
                'acta' => $f['pe_ratificacion_acta'],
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
        if ($uit <= 0 || $uit > 100000) {
            throw new ValidationException('La UIT debe ser un monto mayor a cero.');
        }

        $inflacionTexto = trim((string) ($in['inflacion'] ?? ''));
        $inflacion = null;
        if ($inflacionTexto !== '') {
            $inflacion = (float) $inflacionTexto;
            if ($inflacion < 0 || $inflacion > 100) {
                throw new ValidationException('La inflación anual debe estar entre 0 y 100 %.');
            }
        }

        $carneTexto = trim((string) ($in['carne'] ?? ''));
        $carne = null;
        if ($carneTexto !== '') {
            $carne = (float) $carneTexto;
            if ($carne < 0 || $carne > 10000) {
                throw new ValidationException('El derecho de carné debe ser un monto entre 0 y 10,000.');
            }
        }

        $ratificada = filter_var($in['ratificada'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $fecha = trim((string) ($in['fecha'] ?? ''));
        $acta = mb_substr(trim((string) ($in['acta'] ?? '')), 0, 80);

        if ($ratificada) {
            $fechaValida = \DateTime::createFromFormat('Y-m-d', $fecha);
            if ($fechaValida === false || $fechaValida->format('Y-m-d') !== $fecha) {
                throw new ValidationException('Indica la fecha del acuerdo con que la Asamblea ratificó la cuota.');
            }

            if ($fecha > date('Y-m-d')) {
                throw new ValidationException('La fecha de ratificación no puede ser futura.');
            }

            if ($acta === '') {
                throw new ValidationException('Indica el N.° de acta o acuerdo de la Asamblea que ratificó la cuota.');
            }
        } else {
            $fecha = '';
            $acta = '';
        }

        $nota = mb_substr(trim((string) ($in['nota'] ?? '')), 0, 255);

        return [
            'anio' => $anio,
            'uit' => round($uit, 2),
            'inflacion' => $inflacion,
            'carne' => $carne !== null ? round($carne, 2) : null,
            'ratificada' => $ratificada ? 1 : 0,
            'fecha' => $fecha !== '' ? $fecha : null,
            'acta' => $acta !== '' ? $acta : null,
            'nota' => $nota !== '' ? $nota : null,
        ];
    }
}
