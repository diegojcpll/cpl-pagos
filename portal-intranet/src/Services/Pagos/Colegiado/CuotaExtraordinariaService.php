<?php
/**
 * PROPOSITO: Cuotas extraordinarias de los afiliados (Estatuto Art. 99.d y 100.b). Se generan para todos los colegiados que
 * cotizan (los mismos que reciben la cuota mensual: sin honorarios, vitalicios, exonerados, trasladados ni retirados) y exigen el
 * acuerdo de la Asamblea que las aprueba (fecha y N.° de acta). Cada deuda lleva el nombre de la cuota en su descripción.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\CuotaAnualRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\CuotaExtraordinariaRepository;
use PortalIntranet\Validators\ValidationException;

final class CuotaExtraordinariaService
{
    private const CODIGO_CONCEPTO = 'COL-CUO-EXTR';

    public function __construct(
        private readonly CuotaExtraordinariaRepository $repositorio,
        private readonly CuotaAnualRepository $cuotas,
        private readonly CatalogoRepository $catalogos,
        private readonly BitacoraRepository $bitacora
    ) {
    }

    /** @return array{data:array<int,array<string,mixed>>,cotizan:int} las cuotas ya generadas y a cuántos colegiados alcanzaría una nueva */
    public function listar(): array
    {
        return [
            'data' => array_map(static fn (array $f): array => [
                'id' => (int) $f['cex_id'],
                'nombre' => (string) $f['cex_nombre'],
                'monto' => (float) $f['cex_monto'],
                'vencimiento' => (string) $f['cex_vencimiento'],
                'acta' => (string) $f['cex_acta'],
                'fechaActa' => (string) $f['cex_fecha_acta'],
                'generadas' => (int) $f['cex_generadas'],
                'activa' => (int) ($f['cex_estado'] ?? 1) === 1,
                'pendientes' => (int) $f['pendientes'],
                'recaudado' => (float) $f['recaudado'],
                'usuario' => $f['cex_usuario'],
                'fecha' => (string) $f['cex_fecha'],
            ], $this->repositorio->listar()),
            'cotizan' => count($this->cuotas->personasQueCotizan()),
        ];
    }

    /**
     * @param array<string,mixed> $in
     * @return array{id:int,generadas:int,total:float}
     */
    public function crear(array $in, ?int $usuId, ?string $usuario): array
    {
        ['nombre' => $nombre, 'monto' => $monto, 'vencimiento' => $vencimiento, 'acta' => $acta, 'fechaActa' => $fechaActa] = $this->validarDatos($in);

        if ($this->repositorio->existeNombre($nombre)) {
            throw new ValidationException('Ya existe una cuota o deuda con ese nombre. Usa un nombre distinto (por ejemplo con el mes y el año).');
        }

        $concId = $this->catalogos->idConceptoPorCodigo(self::CODIGO_CONCEPTO);
        if ($concId === null) {
            throw new ValidationException('No existe el concepto de cobro de la cuota extraordinaria (' . self::CODIGO_CONCEPTO . '). Ejecuta la migración de Pagos.');
        }

        $cotizan = $this->cuotas->personasQueCotizan();
        if ($cotizan === []) {
            throw new ValidationException('No hay colegiados a quienes generar la cuota.');
        }

        $pdo = $this->cuotas->conexion();
        $pdo->beginTransaction();

        try {
            $id = $this->repositorio->insertar([
                'nombre' => $nombre, 'monto' => $monto, 'vencimiento' => $vencimiento,
                'acta' => $acta, 'fechaActa' => $fechaActa, 'usuario' => $usuario,
            ]);
            $generadas = $this->cuotas->crearCuotas($cotizan, $concId, $nombre, $monto, date('Y-m-d H:i:s'), $vencimiento . ' 00:00:00');
            $this->repositorio->registrarGeneradas($id, $generadas);
            $this->bitacora->registrar($usuId, 'cuotas_extraordinarias', 'generar', "{$nombre}: {$generadas} cuotas de S/ " . number_format($monto, 2) . " (acta {$acta})");
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        return ['id' => $id, 'generadas' => $generadas, 'total' => round($generadas * $monto, 2)];
    }

    /**
     * Detalle de una cuota: sus datos y la deuda de cada colegiado (si pagó o debe).
     *
     * @return array<string,mixed>
     */
    public function detalle(int $id): array
    {
        $cuota = $this->cuota($id);
        $deudas = $this->repositorio->deudas((string) $cuota['cex_nombre'], $this->conceptoId());

        return [
            'id' => $id,
            'nombre' => (string) $cuota['cex_nombre'],
            'monto' => (float) $cuota['cex_monto'],
            'vencimiento' => (string) $cuota['cex_vencimiento'],
            'acta' => (string) $cuota['cex_acta'],
            'fechaActa' => (string) $cuota['cex_fecha_acta'],
            'usuario' => $cuota['cex_usuario'],
            'fecha' => (string) $cuota['cex_fecha'],
            'conPagos' => count(array_filter($deudas, static fn (array $d): bool => (int) $d['pagos'] > 0)),
            'colegiados' => array_map(static fn (array $d): array => [
                'persona' => (string) $d['persona'],
                'colegiatura' => (string) ($d['colegiatura'] ?? ''),
                'monto' => (float) $d['deu_monto_original'],
                'saldo' => (float) $d['deu_saldo'],
                'estado' => (float) $d['deu_saldo'] <= 0.004 ? 'Pagada' : ((int) $d['pagos'] > 0 ? 'Pago parcial' : 'Pendiente'),
            ], $deudas),
        ];
    }

    /**
     * Corrige los datos de la cuota y los lleva a sus deudas. El monto solo cambia si nadie pagó todavía
     * (si no, quedarían colegiados que pagaron otro valor por la misma cuota).
     *
     * @param array<string,mixed> $in
     */
    public function editar(int $id, array $in, ?int $usuId): void
    {
        $cuota = $this->cuota($id);
        $concId = $this->conceptoId();
        $nombreAnterior = (string) $cuota['cex_nombre'];
        $d = $this->validarDatos($in);

        if ($d['nombre'] !== $nombreAnterior && $this->repositorio->existeNombre($d['nombre'])) {
            throw new ValidationException('Ya existe una cuota o deuda con ese nombre. Usa un nombre distinto (por ejemplo con el mes y el año).');
        }

        $montoAnterior = round((float) $cuota['cex_monto'], 2);
        $cambiaMonto = abs($d['monto'] - $montoAnterior) > 0.004;
        if ($cambiaMonto && $this->repositorio->deudasConPagos($nombreAnterior, $concId) > 0) {
            throw new ValidationException('No se puede cambiar el monto: algunos colegiados ya pagaron esta cuota. Solo puedes corregir los demás datos.');
        }

        $pdo = $this->cuotas->conexion();
        $pdo->beginTransaction();

        try {
            $this->repositorio->actualizar($id, $d);
            $this->repositorio->actualizarDeudas($nombreAnterior, $concId, $d['nombre'], $d['vencimiento'], $cambiaMonto ? $d['monto'] : null);
            $this->bitacora->registrar($usuId, 'cuotas_extraordinarias', 'editar', "Cuota #{$id} «{$nombreAnterior}» → «{$d['nombre']}», S/ " . number_format($d['monto'], 2) . ", vence {$d['vencimiento']} (acta {$d['acta']})");
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Activa o desactiva el cobro de la cuota. Desactivar quita las deudas pendientes que no tienen pagos (ya no se
     * cobran ni cuentan en los saldos); lo pagado se respeta. Activar vuelve a generar la deuda a los colegiados que
     * cotizan y no la tienen.
     *
     * @return array{activa:bool,afectadas:int}
     */
    public function cambiarEstado(int $id, ?int $usuId): array
    {
        $cuota = $this->cuota($id);
        $concId = $this->conceptoId();
        $nombre = (string) $cuota['cex_nombre'];
        $activa = (int) ($cuota['cex_estado'] ?? 1) === 1;

        $pdo = $this->cuotas->conexion();
        $pdo->beginTransaction();

        try {
            if ($activa) {
                $afectadas = $this->repositorio->eliminarDeudasSinPagos($nombre, $concId);
                $this->repositorio->actualizarEstado($id, 0);
                $this->bitacora->registrar($usuId, 'cuotas_extraordinarias', 'desactivar', "Cuota #{$id} «{$nombre}» desactivada: {$afectadas} deuda(s) pendiente(s) sin pagos quitadas");
            } else {
                $yaTienen = array_flip($this->repositorio->personasConDeuda($nombre, $concId));
                $faltan = array_values(array_filter($this->cuotas->personasQueCotizan(), static fn (int $perId): bool => !isset($yaTienen[$perId])));
                $afectadas = $faltan === [] ? 0 : $this->cuotas->crearCuotas($faltan, $concId, $nombre, (float) $cuota['cex_monto'], date('Y-m-d H:i:s'), $cuota['cex_vencimiento'] . ' 00:00:00');
                $this->repositorio->actualizarEstado($id, 1);
                $this->bitacora->registrar($usuId, 'cuotas_extraordinarias', 'activar', "Cuota #{$id} «{$nombre}» activada: {$afectadas} deuda(s) generada(s) de nuevo");
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        return ['activa' => !$activa, 'afectadas' => $afectadas];
    }

    /**
     * Deja sin efecto una cuota (por ejemplo, la Asamblea revocó el acuerdo): borra la cuota y sus deudas.
     * Solo si ningún colegiado la pagó; el motivo queda en la bitácora.
     *
     * @return int deudas eliminadas
     */
    public function eliminar(int $id, string $motivo, ?int $usuId): int
    {
        $cuota = $this->cuota($id);
        $concId = $this->conceptoId();
        $nombre = (string) $cuota['cex_nombre'];

        $motivo = trim((string) preg_replace('/\s+/u', ' ', $motivo));
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            throw new ValidationException('Escribe el motivo de la eliminación (por ejemplo, el acuerdo de la Asamblea que la deja sin efecto).');
        }

        $conPagos = $this->repositorio->deudasConPagos($nombre, $concId);
        if ($conPagos > 0) {
            throw new ValidationException("No se puede eliminar: {$conPagos} colegiado(s) ya pagaron esta cuota. Primero hay que extornar esos pagos.");
        }

        $pdo = $this->cuotas->conexion();
        $pdo->beginTransaction();

        try {
            $borradas = $this->repositorio->eliminar($id, $nombre, $concId);
            $this->bitacora->registrar($usuId, 'cuotas_extraordinarias', 'eliminar', "Cuota #{$id} «{$nombre}» eliminada con {$borradas} deuda(s). Motivo: " . mb_substr($motivo, 0, 150));
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        return $borradas;
    }

    /** @return array<string,mixed> */
    private function cuota(int $id): array
    {
        $cuota = $id > 0 ? $this->repositorio->buscar($id) : null;
        if ($cuota === null) {
            throw new ValidationException('La cuota extraordinaria no existe.');
        }

        return $cuota;
    }

    private function conceptoId(): int
    {
        $concId = $this->catalogos->idConceptoPorCodigo(self::CODIGO_CONCEPTO);
        if ($concId === null) {
            throw new ValidationException('No existe el concepto de cobro de la cuota extraordinaria (' . self::CODIGO_CONCEPTO . ').');
        }

        return $concId;
    }

    /**
     * Mismas reglas que al crearla (nombre, monto, vencimiento y acuerdo de la Asamblea).
     *
     * @param array<string,mixed> $in
     * @return array{nombre:string,monto:float,vencimiento:string,acta:string,fechaActa:string}
     */
    private function validarDatos(array $in): array
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['nombre'] ?? '')));
        $largo = mb_strlen($nombre, 'UTF-8');
        if ($largo < 5 || $largo > 120) {
            throw new ValidationException('El nombre de la cuota debe tener entre 5 y 120 caracteres (por ejemplo «Cuota extraordinaria Jul-2026»).');
        }

        $monto = round((float) ($in['monto'] ?? 0), 2);
        if ($monto <= 0 || $monto > 100000) {
            throw new ValidationException('Indica un monto mayor que cero.');
        }

        $vencimiento = $this->fecha((string) ($in['vencimiento'] ?? ''), 'La fecha de vencimiento no es válida.');
        if ($vencimiento < date('Y-m-d')) {
            throw new ValidationException('El vencimiento no puede ser anterior a hoy.');
        }

        $acta = mb_substr(trim((string) ($in['acta'] ?? '')), 0, 80);
        if ($acta === '') {
            throw new ValidationException('Indica el N.° de acta o acuerdo de la Asamblea que aprueba la cuota extraordinaria.');
        }

        $fechaActa = $this->fecha((string) ($in['fechaActa'] ?? ''), 'La fecha del acuerdo de la Asamblea no es válida.');
        if ($fechaActa > date('Y-m-d')) {
            throw new ValidationException('La fecha del acuerdo no puede ser futura.');
        }

        return ['nombre' => $nombre, 'monto' => $monto, 'vencimiento' => $vencimiento, 'acta' => $acta, 'fechaActa' => $fechaActa];
    }

    private function fecha(string $valor, string $mensaje): string
    {
        $f = \DateTime::createFromFormat('Y-m-d', trim($valor));

        if ($f === false || $f->format('Y-m-d') !== trim($valor)) {
            throw new ValidationException($mensaje);
        }

        return $f->format('Y-m-d');
    }
}
