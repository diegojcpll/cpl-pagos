<?php
/**
 * PROPOSITO: Reglas de negocio de las Asistencias de asamblea.
 *  - Falta (F) paga la multa completa; Tardanza (T) paga la mitad.
 *  - Una asamblea cerrada queda inmutable (salvo verificar el pago de una
 *    multa ya generada).
 *  - Cerrar genera las DEUDAS de forma atómica y una sola vez.
 * Orquesta Validator + Repository. No conoce HTTP ni escribe SQL.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Asamblea;

use PortalIntranet\Repositories\Eventos\Asamblea\AsistenciaAsambleaRepository;
use PortalIntranet\Validators\Eventos\Asamblea\AsistenciaAsambleaValidator;
use PortalIntranet\Validators\ValidationException;

final class AsistenciaAsambleaService
{
    public function __construct(
        private readonly AsistenciaAsambleaRepository $repository = new AsistenciaAsambleaRepository(),
        private readonly AsistenciaAsambleaValidator $validator = new AsistenciaAsambleaValidator(),
        /** «asamblea» (tipos O y E) o «ceremonia» (tipo C). */
        private readonly string $familia = 'asamblea'
    ) {
    }

    /** @return array<int,string> */
    private function tiposDeLaFamilia(): array
    {
        return $this->familia === 'ceremonia' ? ['C'] : ['O', 'E'];
    }

    /** @param array<string,mixed> $fila fila con asam_tipo (de la asamblea o del padrón) */
    private function exigirFamilia(array $fila): void
    {
        if (isset($fila['asam_tipo']) && !in_array((string) $fila['asam_tipo'], $this->tiposDeLaFamilia(), true)) {
            throw new ValidationException($this->familia === 'ceremonia' ? 'El registro no es una ceremonia' : 'El registro no es una asamblea');
        }
    }

    /** @return array<int,array<string,mixed>> */
    public function asambleas(): array
    {
        return $this->repository->asambleasParaSelector($this->tiposDeLaFamilia());
    }

    /**
     * Padrón de una asamblea con su resumen.
     *
     * @param array{q?:string,condicion?:?string,multa?:?int} $filtros
     * @return array<string,mixed>
     */
    public function padron(int $asamId, array $filtros): array
    {
        $asamblea = $this->asambleaExistente($asamId, 'Selecciona una asamblea');

        $resumen = $this->repository->resumen($asamId);
        $montoFalta = (float) $asamblea['asam_monto_multa'];

        $resumen['multa_estimada'] = round(
            ((int) ($resumen['faltas_no_multadas'] ?? 0)) * $montoFalta
            + ((int) ($resumen['tardanzas_no_multadas'] ?? 0)) * $this->montoTardanza($montoFalta),
            2
        );
        $resumen['multa_generada'] = round((float) ($resumen['multa_generada'] ?? 0), 2);

        return [
            'asamblea' => $asamblea,
            'generado' => ((int) ($resumen['total'] ?? 0)) > 0,
            'cerrada' => (int) $asamblea['asam_multas_generadas'] === 1,
            'resumen' => $resumen,
            'quorum' => $this->quorum($asamblea, $resumen),
            'data' => $this->repository->padron($asamId, $filtros),
        ];
    }

    public function generar(int $asamId): string
    {
        $asamblea = $this->asambleaEditable($asamId);
        $this->exigirNoAnulada($asamblea);

        $ceremonia = (string) $asamblea['asam_tipo'] === 'C';
        $depurados = $this->repository->depurarPadron($asamId, $ceremonia);
        $agregados = $this->repository->generarPadron($asamId, $ceremonia);

        $regla = $ceremonia ? 'Reglamento Art. 22 y 23' : 'Estatuto Art. 56.a';
        $quienes = $ceremonia ? 'todos los colegiados hábiles' : 'los directivos y los ordinarios y vitalicios hábiles';
        $nota = $depurados > 0 ? " y {$depurados} retirado(s) por no corresponderles ({$regla})" : '';

        return $agregados > 0
            ? "Padrón generado: {$agregados} miembro(s) agregado(s){$nota}. Lo conforman {$quienes}."
            : ($depurados > 0 ? "El padrón ya estaba completo; se depuraron {$depurados} que no corresponden ({$regla})" : 'El padrón ya estaba completo');
    }

    /**
     * Quórum de la asamblea según la citación en que se realiza. Asamblea extraordinaria departamental
     * (Reglamento Art. 18): 2/3 de los miembros hábiles en primera citación, 20 % en segunda y los presentes en
     * tercera. Para la ordinaria el Estatuto no fija quórum departamental: se usa el mínimo que se haya registrado.
     *
     * @param array<string,mixed> $asamblea
     * @param array<string,mixed> $resumen
     * @return array<string,mixed>
     */
    private function quorum(array $asamblea, array $resumen): ?array
    {
        // Una ceremonia oficial no tiene quórum.
        if ((string) ($asamblea['asam_tipo'] ?? '') === 'C') {
            return null;
        }

        $padron = (int) ($resumen['total'] ?? 0);
        $presentes = (int) ($resumen['asistieron'] ?? 0) + (int) ($resumen['tardanzas'] ?? 0) + (int) ($resumen['tardanzas_justificadas'] ?? 0);
        $citacion = max(1, min(3, (int) ($asamblea['asam_citacion_realizada'] ?? 1)));
        $minimo = $asamblea['asam_quorum_minimo'] !== null ? (int) $asamblea['asam_quorum_minimo'] : null;

        if ($asamblea['asam_tipo'] === 'E') {
            $requerido = match ($citacion) {
                1 => (int) ceil($padron * 2 / 3),
                2 => (int) ceil($padron * 0.2),
                default => 0,
            };
            $regla = match ($citacion) {
                1 => 'Extraordinaria, 1.ª citación: dos tercios de los miembros hábiles (Reglamento Art. 18)',
                2 => 'Extraordinaria, 2.ª citación: el 20 % de los miembros hábiles (Reglamento Art. 18)',
                default => 'Extraordinaria, 3.ª citación: se sesiona con los presentes (Reglamento Art. 18)',
            };
        } else {
            $requerido = $minimo;
            $regla = $minimo !== null
                ? 'Ordinaria: quórum mínimo registrado en la convocatoria'
                : 'Ordinaria: el Estatuto no fija quórum para la asamblea departamental (se puede registrar uno en la convocatoria)';
        }

        return [
            'citacion' => $citacion,
            'padron' => $padron,
            'presentes' => $presentes,
            'requerido' => $requerido,
            'cumple' => $requerido === null ? null : $presentes >= $requerido,
            'regla' => $regla,
        ];
    }

    /**
     * @param array<string,mixed> $fila fila del padrón junto con su asamblea
     */
    private function exigirTardanzaEnPlazo(array $fila, bool $forzar): void
    {
        // Reglamento Art. 65: solo es tardanza la llegada de hasta 30 minutos de iniciada la asamblea; pasado ese
        // tiempo corresponde la falta. Solo se puede comprobar cuando la asistencia se toma el día de la asamblea
        // (la hora de registro es la de llegada); con «forzar» el registrador confirma que es una tardanza igual.
        // La regla es de las asambleas (Art. 65); no aplica a las ceremonias oficiales.
        if ($forzar || empty($fila['asam_hora_inicio']) || (string) ($fila['asam_tipo'] ?? '') === 'C') {
            return;
        }

        $inicio = strtotime((string) $fila['asam_hora_inicio']);

        if ($inicio === false || date('Y-m-d', $inicio) !== date('Y-m-d') || time() <= $inicio) {
            return;
        }

        $minutos = (int) floor((time() - $inicio) / 60);

        if ($minutos > 30) {
            throw new ValidationException(
                "Han pasado {$minutos} minutos del inicio de la asamblea. El Reglamento (Art. 65) considera tardanza solo hasta 30 minutos: "
                . 'pasado ese tiempo corresponde registrar Falta. Confirma el registro como tardanza si el colegiado llegó a tiempo.'
            );
        }
    }

    public function marcar(int $asisId, string $condicion, mixed $justificacion, ?int $traId, bool $forzar = false): string
    {
        $this->validator->id($asisId, 'ID requerido');
        $condicion = $this->validator->condicion($condicion);

        $fila = $this->filaEditable($asisId);
        $this->exigirFamilia($fila);

        if ($condicion === 'T') {
            $this->exigirTardanzaEnPlazo($fila, $forzar);
        }

        $nota = in_array($condicion, AsistenciaAsambleaValidator::JUSTIFICADAS, true)
            ? $this->validator->justificacion($justificacion)
            : null;

        $this->repository->actualizarCondicion($fila['asis_id'], $condicion, $nota, $traId, true);

        return 'Asistencia registrada';
    }

    /** @param array<int,int> $ids */
    public function marcarTodos(int $asamId, ?int $traId, array $ids): string
    {
        $this->asambleaEditable($asamId);

        return $this->repository->marcarTodosAsistio($asamId, $traId, $ids) . ' colegiado(s) marcados como ASISTIÓ';
    }

    /** @param array<int,int> $ids */
    public function reiniciar(int $asamId, array $ids): string
    {
        $this->asambleaEditable($asamId);

        return $this->repository->reiniciarAFalta($asamId, $ids) . ' registro(s) reiniciados a FALTA';
    }

    public function guardarRevision(int $asisId, string $condicion, mixed $justificacion, ?int $traId): string
    {
        $this->validator->id($asisId, 'ID requerido');
        $condicion = $this->validator->condicion($condicion);
        $nota = $this->validator->justificacion($justificacion);

        $fila = $this->filaEditable($asisId);

        $this->repository->actualizarCondicion($fila['asis_id'], $condicion, $nota, $traId, false);

        return 'Registro actualizado';
    }

    /**
     * Verifica el comprobante de pago de una multa ya generada.
     * Una vez aprobado (pagado) queda bloqueado.
     */
    public function verificarPago(int $asisId, mixed $decision): string
    {
        $this->validator->id($asisId, 'ID requerido');
        $decision = $this->validator->decision($decision);

        return (string) $this->repository->transaccion(function () use ($asisId, $decision): string {
            $fila = $this->repository->fila($asisId, true);

            if ($fila === null) {
                throw new ValidationException('Registro no encontrado');
            }

            if ((int) $fila['asis_genera_multa'] !== 1 || empty($fila['deu_id'])) {
                throw new ValidationException('Esta fila no tiene una multa asociada');
            }

            if ($fila['deu_estado_deudor'] !== null && (int) $fila['deu_estado_deudor'] === 0) {
                throw new ValidationException(
                    'Este pago ya fue verificado y aprobado; no se puede modificar. Se requiere autorización de un administrador.'
                );
            }

            $aprobado = $decision === 'aprobar';
            $this->repository->actualizarPagoDeuda((int) $fila['deu_id'], $aprobado);

            return $aprobado
                ? 'Comprobante aprobado: la multa queda saldada.'
                : 'Comprobante rechazado: la multa sigue pendiente de pago.';
        });
    }

    /**
     * Cierra la asamblea y genera las multas. Todo o nada: si algo falla se
     * revierte, y el bloqueo de la fila impide que dos cierres simultáneos
     * dupliquen las deudas.
     *
     * @return array{multas:int,msg:string}
     */
    public function cerrar(int $asamId): array
    {
        $this->validator->id($asamId, 'Selecciona una asamblea');

        /** @var array{multas:int,msg:string} $resultado */
        $resultado = $this->repository->transaccion(function () use ($asamId): array {
            $asamblea = $this->repository->asamblea($asamId, true);

            if ($asamblea === null) {
                throw new ValidationException('La asamblea no existe');
            }

            $this->exigirFamilia($asamblea);

            if ((int) $asamblea['asam_multas_generadas'] === 1) {
                throw new ValidationException('La asamblea ya fue cerrada y multada');
            }

            $this->exigirNoAnulada($asamblea);

            if ((int) ($this->repository->resumen($asamId)['total'] ?? 0) === 0) {
                throw new ValidationException('Genera la asistencia antes de cerrar la asamblea');
            }

            $montoFalta = (float) $asamblea['asam_monto_multa'];
            $montoTardanza = $this->montoTardanza($montoFalta);
            $pendientes = $montoFalta > 0 ? $this->repository->pendientesDeMulta($asamId) : [];
            $creadas = 0;

            foreach ($pendientes as $fila) {
                $esTardanza = $fila['asis_condicion'] === 'T';
                $monto = $esTardanza ? $montoTardanza : $montoFalta;

                // Multa de tardanza en 0 (monto base muy bajo): no genera deuda.
                if ($monto <= 0) {
                    continue;
                }

                $evento = $asamblea['asam_tipo'] === 'C' ? 'ceremonia' : 'asamblea';
                $descripcion = ($esTardanza ? "Multa por tardanza a {$evento}: " : "Multa por inasistencia a {$evento}: ")
                    . mb_substr((string) $asamblea['asam_titulo'], 0, 200);

                $deuId = $this->repository->crearDeuda(
                    (int) $fila['per_id'],
                    (int) $asamblea['conc_id'],
                    $descripcion,
                    $monto,
                    (string) $asamblea['asam_fecha'],
                    (int) $asamblea['asam_dias_venc_multa']
                );
                $this->repository->vincularDeuda((int) $fila['asis_id'], $deuId);
                $creadas++;
            }

            $this->repository->marcarAsambleaCerrada($asamId);

            return [
                'multas' => $creadas,
                'msg' => 'Asamblea cerrada. ' . ($creadas > 0
                    ? "Se generaron {$creadas} multa(s): S/ " . number_format($montoFalta, 2)
                        . ' por falta y S/ ' . number_format($montoTardanza, 2) . ' por tardanza.'
                    : 'No se generaron multas (sin faltas/tardanzas pendientes o monto en 0).'),
            ];
        });

        return $resultado;
    }

    public function eliminarFila(int $asisId): string
    {
        $this->validator->id($asisId, 'ID requerido');
        $this->filaEditable($asisId);

        return $this->repository->eliminarFila($asisId)
            ? 'Colegiado quitado del padrón'
            : throw new ValidationException('No se pudo quitar (ya generó multa)');
    }

    /** TRABAJADOR del usuario logueado (registra quién marcó); null si no lo es. */
    public function trabajadorActual(int $usuarioId): ?int
    {
        return $usuarioId > 0 ? $this->repository->trabajadorDeUsuario($usuarioId) : null;
    }

    /** La tardanza paga la mitad de la multa por falta. */
    private function montoTardanza(float $montoFalta): float
    {
        return round($montoFalta / 2, 2);
    }

    /** @return array<string,mixed> */
    private function asambleaExistente(int $asamId, string $mensajeSinId): array
    {
        $this->validator->id($asamId, $mensajeSinId);
        $asamblea = $this->repository->asamblea($asamId);

        if ($asamblea === null) {
            throw new ValidationException('La asamblea no existe');
        }

        $this->exigirFamilia($asamblea);

        return $asamblea;
    }

    /**
     * Asamblea sobre la que aún se puede tomar/cambiar asistencia.
     *
     * @return array<string,mixed>
     */
    private function asambleaEditable(int $asamId): array
    {
        $asamblea = $this->asambleaExistente($asamId, 'Selecciona una asamblea');

        if ((int) $asamblea['asam_multas_generadas'] === 1) {
            throw new ValidationException('La asamblea ya fue cerrada; su asistencia no se puede modificar');
        }

        return $asamblea;
    }

    /**
     * Fila del padrón que se puede modificar: su asamblea sigue abierta y
     * aún no generó multa.
     *
     * @return array<string,mixed>
     */
    private function filaEditable(int $asisId): array
    {
        $fila = $this->repository->fila($asisId);

        if ($fila === null) {
            throw new ValidationException('Registro no encontrado');
        }

        if ((int) $fila['asam_multas_generadas'] === 1) {
            throw new ValidationException('La asamblea ya fue cerrada; su asistencia no se puede modificar');
        }

        if ((int) $fila['asis_genera_multa'] === 1) {
            throw new ValidationException('Este registro ya generó multa; no se puede cambiar');
        }

        return $fila;
    }

    /** @param array<string,mixed> $asamblea */
    private function exigirNoAnulada(array $asamblea): void
    {
        if ($asamblea['asam_estado_registro'] === 'A') {
            throw new ValidationException('La asamblea está anulada');
        }
    }
}
