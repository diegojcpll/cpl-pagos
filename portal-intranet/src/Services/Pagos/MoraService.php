<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\ColegiadoPagoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Evalúa morosidad por cuotas vencidas sin pagar y, según el nivel,
 * permite generar una multa (DEUDA con concepto 'MULTA-MORA') y
 * recalcular el esthab_id del colegiado (1 Habilitado, 2 Inhabilitado,
 * 4 Suspendido -- ver ESTADO_HABILITACION).
 *
 * Los umbrales son fijos por ahora (no hay pantalla de configuración
 * para esto todavía, igual que pagos_modulo/js/pagos.js traía
 * MORA.tolerancia/MORA.limiteSuspension como constantes).
 */
final class MoraService
{
    /** ESTADO_HABILITACION que corresponde a cada nivel de mora */
    private const ESTHAB_POR_NIVEL = ['OK' => 1, 'INH' => 2, 'SUS' => 4];

    /** Licencia (3) y Expulsado (5): decisiones administrativas que la mora no pisa */
    private const ESTHAB_ADMINISTRATIVOS = [3, 5];

    private ?array $config = null;

    /** @var array<int,true>|null col_id con sanción vigente (se consulta una vez por petición) */
    private ?array $sancionados = null;

    public function __construct(
        private readonly ColegiadoPagoRepository $colegiados,
        private readonly DeudaRepository $deudas,
        private readonly CatalogoRepository $catalogos,
        private readonly BitacoraRepository $bitacora,
    ) {
    }

    /**
     * Valores por defecto (Reglamento y Estatuto). Se usan cuando el ajuste no está en config_mora o está inactivo
     * (Pagos > Administrar > Configuración de moras y multas).
     */
    public const VALORES_POR_DEFECTO = [
        'tolerancia_inhabilitacion' => 3.0,
        // Reglamento Art. 70: "más de seis" cuotas = desde la séptima.
        'limite_suspension' => 7.0,
        // Reglamento Art. 70: 1.5 % de la UIT (UIT 2026 = S/ 5,500).
        'monto_multa' => 82.5,
        // Estatuto Art. 24.b: dos años consecutivos sin cotizar = 24 cuotas mensuales.
        'limite_perdida_condicion' => 24.0,
    ];

    /** @return array{tolerancia_inhabilitacion:float,limite_suspension:float,monto_multa:float,limite_perdida_condicion:float} */
    public function config(): array
    {
        if ($this->config === null) {
            $this->config = self::VALORES_POR_DEFECTO;
            $pdo = $this->colegiados->conexion();
            try {
                // Solo los ajustes activos; uno inactivo deja el valor por defecto
                $filas = $pdo->query('SELECT cfg_clave, cfg_valor FROM CONFIG_MORA WHERE cfg_estado = 1')->fetchAll(\PDO::FETCH_KEY_PAIR);
            } catch (\Throwable) {
                // Base sin la columna cfg_estado (migración pendiente): todos cuentan como activos
                $filas = $pdo->query('SELECT cfg_clave, cfg_valor FROM CONFIG_MORA')->fetchAll(\PDO::FETCH_KEY_PAIR);
            }
            foreach ($filas as $k => $v) {
                if (isset($this->config[$k])) {
                    $this->config[$k] = (float) $v;
                }
            }

            // Reglamento Art. 70: la multa es el 1.5 % de la UIT. Si «Parámetros económicos» tiene la UIT del año, manda ese valor.
            $uit = $this->uitDelAnio();
            $this->config['uit'] = $uit;
            $this->config['multa_desde_uit'] = $uit !== null;
            if ($uit !== null) {
                $this->config['monto_multa'] = round($uit * 0.015, 2);
            }
        }

        return $this->config;
    }

    /** UIT del año en curso según «Parámetros económicos»; null si no está cargada (o la tabla aún no existe). */
    private function uitDelAnio(): ?float
    {
        try {
            $stmt = $this->colegiados->conexion()->prepare('SELECT pe_uit FROM parametro_economico WHERE pe_anio = ?');
            $stmt->execute([(int) date('Y')]);
            $valor = $stmt->fetchColumn();

            return $valor !== false && (float) $valor > 0 ? (float) $valor : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function guardarConfig(float $tolerancia, float $limite, float $multa, ?int $usuId): array
    {
        // Con la UIT cargada la multa no se escribe a mano: es el 1.5 % de la UIT.
        if ($this->config()['multa_desde_uit']) {
            $multa = $this->config()['monto_multa'];
        }

        if ($tolerancia < 1 || $limite <= $tolerancia || $multa < 0) {
            throw new ValidationException(['config' => 'La suspensión debe ser mayor que la inhabilitación (mínimo 1 cuota) y la multa no puede ser negativa.']);
        }

        $stmt = $this->colegiados->conexion()->prepare('UPDATE CONFIG_MORA SET cfg_valor = ? WHERE cfg_clave = ?');
        $stmt->execute([$tolerancia, 'tolerancia_inhabilitacion']);
        $stmt->execute([$limite, 'limite_suspension']);
        $stmt->execute([$multa, 'monto_multa']);
        $this->config = null;
        $this->bitacora->registrar($usuId, 'pagos_avanzado', 'configurar_mora', "Inhabilitación {$tolerancia}, suspensión {$limite}, multa S/ {$multa}");

        return $this->config();
    }

    /** @return array<int,array<string,mixed>> */
    public function listarMorosidad(): array
    {
        $filas = $this->colegiados->listarConMorosidad();

        $nombres = $this->colegiados->nombresEstadoHabilitacion();
        $sancionados = $this->colegiados->colegiadosConSancionVigente();

        return array_map(function (array $f) use ($nombres, $sancionados): array {
            $vencidas = (int) $f['cuotas_vencidas'];
            $nivel = $this->nivelDe($vencidas);
            $esthabId = (int) $f['esthab_id'];
            $correctoId = self::ESTHAB_POR_NIVEL[$nivel];
            $sancionado = isset($sancionados[(int) $f['col_id']]);
            // Licencia, Expulsado y quien tiene una sanción vigente: decisiones administrativas, nunca cuentan como desactualizados
            $desactualizado = !$sancionado && !in_array($esthabId, self::ESTHAB_ADMINISTRATIVOS, true) && $esthabId !== $correctoId;
            $multaPendiente = (int) ($f['multa_pendiente'] ?? 0) === 1;

            return [
                'col_id' => (int) $f['col_id'],
                'per_id' => (int) $f['per_id'],
                'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                'nombre' => trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? ''), ' ,'),
                'esthab_id' => (int) $f['esthab_id'],
                'esthab_nombre' => trim((string) ($f['esthab_nombre'] ?? '')),
                'cuotas_vencidas' => $vencidas,
                'saldo_vencido' => (float) $f['saldo_vencido'],
                'nivel' => $nivel,
                // Art. 24.b: 2 años sin cotizar (24 cuotas) implica perder la condición de miembro
                // habilitado y la suspensión de sus derechos. El estado sigue siendo Suspendido.
                'pierde_condicion' => $vencidas >= $this->config()['limite_perdida_condicion'],
                'nivel_texto' => match ($nivel) {
                    'SUS' => $vencidas >= $this->config()['limite_perdida_condicion']
                        ? 'Suspensión (2 años sin cotizar: pierde la condición, Art. 24.b)'
                        : 'Suspensión',
                    'INH' => 'Inhabilitación',
                    default => 'Al día',
                },
                'multas_generadas' => $this->colegiados->contarMultasGeneradas((int) $f['per_id']),
                'puede_generar_multa' => $vencidas > 0,
                'multa_pendiente' => $multaPendiente,
                // Le corresponde multa: está en mora (inhabilitación o suspensión) y no tiene una multa por pagar
                'corresponde_multa' => $nivel !== 'OK' && !$multaPendiente,
                'estado_correcto_id' => $correctoId,
                'estado_correcto' => $nombres[$correctoId] ?? '',
                'desactualizado' => $desactualizado,
                'sancionado' => $sancionado,
            ];
        }, $filas);
    }

    /** @return array<int,array<string,mixed>> */
    public function deudasVencidas(int $perId): array
    {
        return array_map(static fn (array $d): array => [
            'deu_id' => (int) $d['deu_id'],
            'concepto' => (string) ($d['conc_nombre'] ?? ''),
            'codigo' => (string) ($d['conc_codigo'] ?? ''),
            'descripcion' => (string) ($d['deu_descripcion'] ?? ''),
            'monto' => round((float) $d['deu_monto_original'], 2),
            'saldo' => round((float) $d['deu_saldo'], 2),
            'vencimiento' => (string) $d['vencimiento'],
            'dias_atraso' => (int) $d['dias_atraso'],
        ], $this->colegiados->deudasVencidas($perId));
    }

    /**
     * Cambios de habilitación hechos por el recálculo, leídos de la bitácora.
     * Desde ahora la descripción guarda también el estado anterior
     * ('[antes esthab_id=N]'); en los registros antiguos ese dato no existe.
     *
     * @return array<int,array<string,mixed>>
     */
    public function historialHabilitacion(int $colId): array
    {
        $nombres = $this->colegiados->nombresEstadoHabilitacion();
        $prefijo = 'Colegiado col_id=' . $colId . ' ';
        $nombreDe = static fn (?int $id): ?string => $id === null ? null : ($id === 0 ? 'Sin estado' : ($nombres[$id] ?? 'Estado #' . $id));

        // Recálculo por pagos (mora) + cambios hechos por otras vías (sanciones, renuncias, traslados).
        $historial = [];

        foreach ($this->bitacora->listarPorPrefijo('pagos_avanzado', 'recalcular_habilitacion', $prefijo) as $f) {
            preg_match('/esthab_id=(\d+) \((\d+) cuotas vencidas\)(?: \[antes esthab_id=(\d+)\])?/', (string) $f['bit_descripcion'], $m);
            $nuevo = isset($m[1]) ? (int) $m[1] : null;
            $antes = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null;

            $historial[] = [
                'bit_id' => (int) $f['bit_id'],
                'fecha' => (string) $f['bit_fecha'],
                'antes' => $nombreDe($antes),
                'despues' => $nuevo !== null ? $nombreDe($nuevo) : (string) $f['bit_descripcion'],
                'cuotas_vencidas' => isset($m[2]) ? (int) $m[2] : null,
                'origen' => 'Recálculo por pagos',
                'usuario' => (string) ($f['usu_nombre_usuario'] ?? ''),
            ];
        }

        foreach ($this->bitacora->listarPorPrefijo('habilitacion', 'cambio_estado', $prefijo) as $f) {
            preg_match('/esthab_id=(\d+) \((.*)\) \[antes esthab_id=(\d+)\]$/', (string) $f['bit_descripcion'], $m);
            $nuevo = isset($m[1]) ? (int) $m[1] : null;
            $antes = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null;

            $historial[] = [
                'bit_id' => (int) $f['bit_id'],
                'fecha' => (string) $f['bit_fecha'],
                'antes' => $nombreDe($antes),
                'despues' => $nuevo !== null ? $nombreDe($nuevo) : (string) $f['bit_descripcion'],
                'cuotas_vencidas' => null,
                'origen' => trim((string) ($m[2] ?? '')) !== '' ? trim((string) $m[2]) : 'Otro módulo',
                'usuario' => (string) ($f['usu_nombre_usuario'] ?? ''),
            ];
        }

        usort($historial, static fn (array $a, array $b): int => [$b['fecha'], $b['bit_id']] <=> [$a['fecha'], $a['bit_id']]);

        return array_map(static function (array $f): array {
            unset($f['bit_id']);

            return $f;
        }, $historial);
    }

    private function nivelDe(int $cuotasVencidas): string
    {
        if ($cuotasVencidas >= $this->config()['limite_suspension']) {
            return 'SUS';
        }

        if ($cuotasVencidas >= $this->config()['tolerancia_inhabilitacion']) {
            return 'INH';
        }

        return 'OK';
    }

    public function generarMulta(int $perId, ?int $usuId): int
    {
        $concId = $this->catalogos->idConceptoPorCodigo('MULTA-MORA');

        if ($concId === null) {
            throw new RegistroNoEncontradoException('No se encontró el concepto de cobro de multas (MULTA-MORA). Ejecuta la migración de Fase 2.');
        }

        $pendiente = $this->deudas->listarPorPersona($perId);
        foreach ($pendiente as $d) {
            if ((int) $d['conc_id'] === $concId && (float) $d['deu_saldo'] > 0) {
                throw new ValidationException(['per_id' => 'Este colegiado ya tiene una multa por mora pendiente de pago.']);
            }
        }

        $id = $this->deudas->crear(
            $perId,
            $concId,
            'Multa por atraso en el pago de cuotas de colegiatura',
            $this->config()['monto_multa'],
            date('Y-m-d', strtotime('+15 days'))
        );

        $this->bitacora->registrar($usuId, 'pagos_avanzado', 'generar_multa', 'Multa generada para per_id=' . $perId . ' (deuda #' . $id . ')');

        return $id;
    }

    public function recalcularHabilitacion(int $colId, ?int $usuId): array
    {
        $filas = $this->colegiados->listarConMorosidad();
        $fila = null;
        foreach ($filas as $f) {
            if ((int) $f['col_id'] === $colId) {
                $fila = $f;
                break;
            }
        }

        if ($fila === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        // Licencia (3), Expulsado (5) y una sanción vigente son decisiones administrativas: nunca se pisan por mora.
        $this->sancionados ??= $this->colegiados->colegiadosConSancionVigente();
        if (in_array((int) $fila['esthab_id'], self::ESTHAB_ADMINISTRATIVOS, true) || isset($this->sancionados[$colId])) {
            return ['col_id' => $colId, 'esthab_id' => (int) $fila['esthab_id'], 'cambio' => false];
        }

        $nivel = $this->nivelDe((int) $fila['cuotas_vencidas']);
        $nuevoEsthabId = self::ESTHAB_POR_NIVEL[$nivel];

        if ((int) $fila['esthab_id'] === $nuevoEsthabId) {
            return ['col_id' => $colId, 'esthab_id' => $nuevoEsthabId, 'cambio' => false];
        }

        $this->colegiados->actualizarHabilitacion($colId, $nuevoEsthabId);
        $this->bitacora->registrar(
            $usuId,
            'pagos_avanzado',
            'recalcular_habilitacion',
            'Colegiado col_id=' . $colId . ' -> esthab_id=' . $nuevoEsthabId . ' (' . (int) $fila['cuotas_vencidas'] . ' cuotas vencidas) [antes esthab_id=' . (int) $fila['esthab_id'] . ']'
        );

        // Multa automática, una sola vez por caída en mora: solo cuando el colegiado pasa de Habilitado a Inhabilitado o Suspendido.
        // Seguir en mora, pasar de Inhabilitado a Suspendido o tener ya una multa por pagar no genera otra; para recibir una nueva
        // tiene que volver a estar al día (Habilitado) y caer otra vez. Quien ya estaba en mora al activarse esto no recibe multa.
        if ($nivel !== 'OK' && (int) $fila['esthab_id'] === self::ESTHAB_POR_NIVEL['OK']) {
            try {
                $this->generarMulta((int) $fila['per_id'], $usuId);
            } catch (\Throwable $error) {
                error_log('[Mora] No se generó la multa automática (per_id=' . (int) $fila['per_id'] . '): ' . $error->getMessage());
            }
        }

        return ['col_id' => $colId, 'esthab_id' => $nuevoEsthabId, 'cambio' => true];
    }

    public function recalcularTodos(?int $usuId): array
    {
        $filas = $this->colegiados->listarConMorosidad();
        $actualizados = 0;

        foreach ($filas as $f) {
            $resultado = $this->recalcularHabilitacion((int) $f['col_id'], $usuId);
            if ($resultado['cambio']) {
                $actualizados++;
            }
        }

        return ['evaluados' => count($filas), 'actualizados' => $actualizados];
    }
}
