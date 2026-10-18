<?php
/**
 * PROPOSITO: Datos de una asamblea tal como llegan del formulario, ya
 * limpios y tipados (sin validar: eso lo hace AsambleaValidator).
 * Los nombres de campo del JSON (asam_*) son los que envía el JS aprobado.
 */
declare(strict_types=1);

namespace PortalIntranet\Dto\Eventos\Asamblea;

final class AsambleaDto
{
    /**
     * @param array<int,array{hora:string,descripcion:string}> $agenda
     */
    public function __construct(
        public readonly int $id,
        public readonly string $tipo,
        public readonly ?string $numero,
        public readonly string $titulo,
        public readonly ?string $descripcion,
        public readonly array $agenda,
        public readonly ?string $fechaConvocatoria,
        public readonly ?string $fecha,
        public readonly ?string $horaInicio,
        public readonly ?string $horaFin,
        public readonly ?string $fechaSegunda,
        public readonly ?string $fechaTercera,
        public readonly int $citacionRealizada,
        public readonly ?int $quorumMinimo,
        public readonly ?string $actaNumero,
        public readonly ?string $actaEnlace,
        public readonly string $modalidad,
        public readonly ?string $lugar,
        public readonly ?string $enlace,
        public readonly int $concId,
        public readonly float $montoMulta,
        public readonly int $diasVencimiento,
        public readonly string $estadoRegistro,
        public readonly ?string $observacion,
        public readonly int $estado
    ) {
    }

    /** @param array<string,mixed> $in */
    public static function desdeArray(array $in): self
    {
        return new self(
            (int) ($in['asam_id'] ?? 0),
            strtoupper(self::texto($in['asam_tipo'] ?? 'O')),
            self::textoONulo($in['asam_numero'] ?? null),
            self::texto($in['asam_titulo'] ?? ''),
            self::textoONulo($in['asam_descripcion'] ?? null),
            self::agenda($in['asam_agenda'] ?? null),
            self::fechaHora($in['asam_fecha_convocatoria'] ?? null),
            self::fechaHora($in['asam_fecha'] ?? null),
            self::fechaHora($in['asam_hora_inicio'] ?? null),
            self::fechaHora($in['asam_hora_fin'] ?? null),
            self::fechaHora($in['asam_fecha_segunda'] ?? null),
            self::fechaHora($in['asam_fecha_tercera'] ?? null),
            self::entero($in['asam_citacion_realizada'] ?? 1, 1),
            self::enteroONulo($in['asam_quorum_minimo'] ?? null),
            self::textoONulo($in['asam_acta_numero'] ?? null),
            self::textoONulo($in['asam_acta_enlace'] ?? null),
            strtoupper(self::texto($in['asam_modalidad'] ?? 'P')),
            self::textoONulo($in['asam_lugar'] ?? null),
            self::textoONulo($in['asam_enlace'] ?? null),
            (int) ($in['conc_id'] ?? 14),
            self::numero($in['asam_monto_multa'] ?? 0),
            self::entero($in['asam_dias_venc_multa'] ?? 30, 30),
            strtoupper(self::texto($in['asam_estado_registro'] ?? 'C')),
            self::textoONulo($in['asam_observacion'] ?? null),
            !empty($in['asam_estado']) ? 1 : 0
        );
    }

    /** JSON limpio de la agenda (o null si no hay ítems), tal como se guarda. */
    public function agendaJson(): ?string
    {
        return $this->agenda === []
            ? null
            : json_encode($this->agenda, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function texto(mixed $valor): string
    {
        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    private static function textoONulo(mixed $valor): ?string
    {
        $texto = self::texto($valor);

        return $texto === '' ? null : $texto;
    }

    private static function enteroONulo(mixed $valor): ?int
    {
        $texto = self::texto($valor);

        return ($texto !== '' && is_numeric($texto)) ? (int) $texto : null;
    }

    private static function numero(mixed $valor): float
    {
        return is_numeric($valor) ? round((float) $valor, 2) : 0.0;
    }

    private static function entero(mixed $valor, int $porDefecto): int
    {
        return (is_scalar($valor) && trim((string) $valor) !== '' && is_numeric($valor))
            ? (int) $valor
            : $porDefecto;
    }

    /** Acepta "2026-09-20T18:30" (input datetime-local) o "2026-09-20 18:30:00". */
    private static function fechaHora(mixed $valor): ?string
    {
        $texto = self::texto($valor);

        if ($texto === '') {
            return null;
        }

        $texto = str_replace('T', ' ', $texto);

        return strlen($texto) === 16 ? $texto . ':00' : $texto;
    }

    /**
     * La agenda llega como un JSON [{hora, descripcion}] dentro del JSON.
     * Se descartan los ítems vacíos y se conserva solo hora/descripcion.
     *
     * @return array<int,array{hora:string,descripcion:string}>
     */
    private static function agenda(mixed $valor): array
    {
        $items = is_string($valor) ? json_decode($valor, true) : $valor;

        if (!is_array($items)) {
            return [];
        }

        $limpia = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $hora = self::texto($item['hora'] ?? '');
            $descripcion = self::texto($item['descripcion'] ?? '');

            if ($hora === '' && $descripcion === '') {
                continue;
            }

            $limpia[] = ['hora' => $hora, 'descripcion' => $descripcion];
        }

        return $limpia;
    }
}
