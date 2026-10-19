<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Eventos;

use PortalIntranet\Repositories\Eventos\Eventos\InscripcionRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;
use RuntimeException;

/**
 * Orquesta validar -> repositorio para INSCRIPCION. Migrado desde
 * api/inscripcion.php.
 *
 * Nota importante sobre ins_estado: a diferencia de todos los demás
 * campos "estado" del sistema (booleanos '1'/'0'), los registros reales
 * de INSCRIPCION usan ins_estado = 'I' -- un código categórico
 * (VARCHAR(1), probablemente "Inscrito"), no un interruptor
 * activo/inactivo. Se preserva el valor tal cual viene (recortado a 1
 * carácter, en mayúscula) y NO hay acción cambiar_estado -- no hay
 * evidencia de que sea un simple booleano.
 */
final class InscripcionService
{
    public function __construct(private readonly InscripcionRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(int $ceId = 0): array
    {
        return array_map([$this, 'formatear'], $this->repositorio->listar($ceId));
    }

    /** @return array<int,array<string,mixed>> cursos y eventos con su número de inscritos */
    public function listarEventos(): array
    {
        return array_map(static fn (array $f): array => [
            'id' => (int) $f['ce_id'],
            'nombre' => trim((string) $f['ce_nombre']),
            'tipo' => (string) $f['tipo'],
            'inicio' => $f['ce_fecha_inicio'],
            'fin' => $f['ce_fecha_fin'],
            'costoColegiado' => $f['ce_costo_colegiado'] !== null ? (float) $f['ce_costo_colegiado'] : null,
            'costoExterno' => $f['ce_costo_externo'] !== null ? (float) $f['ce_costo_externo'] : null,
            'activo' => (string) $f['ce_estado'] === '1',
            'inscritos' => (int) $f['inscritos'],
        ], $this->repositorio->eventosConInscritos());
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPersonas(): array
    {
        return array_map([$this, 'formatearPersona'], $this->repositorio->listarPersonas());
    }

    /** @return array<int,array<string,mixed>> */
    public function listarCursos(): array
    {
        return array_map(
            static fn (array $fila): array => ['id' => (int) $fila['ce_id'], 'nombre' => trim((string) ($fila['ce_nombre'] ?? ''))],
            $this->repositorio->listarCursos()
        );
    }

    /** @param array<string,mixed> $input @return array{id:int} */
    public function crear(array $input): array
    {
        [$perId, $ceId, , , $estado] = $this->extraerCampos($input);

        $this->validarSelecciones($perId, $ceId);
        $estadoNuevo = $this->estadoValido($estado);

        // Un registro retirado no necesita las reglas de una inscripción vigente.
        if ((int) $estadoNuevo['esi_vigente'] === 1) {
            $this->validarInscribible($perId, $ceId, 0);
        }

        // La fecha de inscripción es la del registro: no la escribe el usuario.
        $fecha = date('Y-m-d H:i:s');

        // El costo no se escribe: lo fija el curso (Reglamento Art. 40) según la condición de la persona.
        $costo = $this->tarifa($perId, $ceId)['costo'];

        $id = $this->repositorio->crear($perId, $ceId, $costo, $fecha, $estado);

        // Una inscripción vigente con costo genera su deuda sola (Pagos la cobra). Si algo falla, la inscripción queda
        // y la deuda se puede generar con el botón de Pagos de eventos.
        if ($costo > 0 && (int) $estadoNuevo['esi_vigente'] === 1) {
            try {
                $this->repositorio->generarDeudaDeInscripcion($id, $perId, $ceId, $costo);
            } catch (\Throwable $e) {
                error_log('[Inscripcion] No se pudo generar la deuda automática de la inscripción ' . $id . ': ' . $e->getMessage());
            }
        }

        return ['id' => $id];
    }

    /** @param array<string,mixed> $input @return array{id:int} */
    public function actualizar(int $id, array $input): array
    {
        if ($id <= 0) {
            throw new ValidationException('La inscripción seleccionada no es válida.');
        }

        $actual = $this->repositorio->buscarPorId($id);
        if ($actual === null) {
            throw new RegistroNoEncontradoException('La inscripción no fue encontrada.');
        }

        [$perId, $ceId, , , $estado] = $this->extraerCampos($input);

        $this->validarSelecciones($perId, $ceId);

        // La fecha de inscripción no se modifica al editar.
        $fecha = (string) ($actual['ins_fecha'] ?? date('Y-m-d H:i:s'));

        // Si el estado no cambia se acepta aunque hoy esté desactivado (la inscripción ya lo tenía).
        $estadoNuevo = $this->estadoValido($estado, $estado !== (string) ($actual['ins_estado'] ?? 'I'));
        $vigenteAntes = (int) ($this->repositorio->estadoPorCodigo((string) ($actual['ins_estado'] ?? 'I'))['esi_vigente'] ?? 1) === 1;
        $vigenteAhora = (int) $estadoNuevo['esi_vigente'] === 1;

        // Retirar no devuelve lo pagado: el pago se conserva en Pagos. Solo se anula la deuda que nunca se pagó.
        $cancelacion = !$vigenteAhora && $vigenteAntes ? $this->validarPuedeCancelarse($id) : ['anular' => [], 'ajustar' => []];

        $cambio = (int) $actual['per_id'] !== $perId || (int) $actual['ce_id'] !== $ceId;

        if ($cambio && $this->repositorio->certificadoDe($id) !== null) {
            throw new ValidationException('No se puede cambiar la persona ni el curso: la inscripción ya tiene un certificado emitido.');
        }

        // Una inscripción vigente exige curso activo y sin duplicados cuando cambia la persona o el curso, o al reactivarla.
        if ($vigenteAhora && ($cambio || !$vigenteAntes)) {
            $this->validarInscribible($perId, $ceId, $id);
        }

        // Si no cambió ni la persona ni el curso se conserva el costo ya registrado; si cambió alguno se recalcula.
        $costo = $cambio ? $this->tarifa($perId, $ceId)['costo'] : (float) $actual['ins_costo'];
        $this->repositorio->transaccion(function () use ($id, $perId, $ceId, $costo, $fecha, $estado, $cancelacion): void {
            $this->repositorio->actualizar($id, $perId, $ceId, $costo, $fecha, $estado);

            foreach ($cancelacion['anular'] as $deuId) {
                $this->repositorio->eliminarDeuda($deuId);
            }

            foreach ($cancelacion['ajustar'] as $deuId => $montoPagado) {
                $this->repositorio->ajustarDeudaPorCancelacion($deuId, $montoPagado);
            }
        });

        return ['id' => $id];
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0 || $this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La inscripción no fue encontrada.');
        }

        if ($this->repositorio->certificadoDe($id) !== null) {
            throw new ValidationException('No se puede eliminar: la inscripción ya tiene un certificado emitido.');
        }

        // Fuera del certificado, nadie referencia ins_id como FK (DEUDA.ins_id es opcional).
        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación de la inscripción.');
        }
    }

    public function marcarAsistencia(int $id, bool $asistio): bool
    {
        $this->inscripcionExistente($id);
        $this->exigirQueCuente($id);

        if (!$asistio && $this->repositorio->certificadoDe($id) !== null) {
            throw new ValidationException('No se puede quitar la asistencia: ya se emitió el certificado.');
        }

        $this->repositorio->marcarAsistencia($id, $asistio);

        return $asistio;
    }

    /**
     * Emite el certificado de la inscripción (Estatuto Art. 43.b). Requisitos: haber asistido, que el curso o evento ya
     * haya terminado y tener la inscripción pagada (si tiene costo). Si ya existe, devuelve el mismo código.
     *
     * @return array{codigo:string,nuevo:bool}
     */
    public function emitirCertificado(int $id, ?string $usuario): array
    {
        $this->inscripcionExistente($id);

        $existente = $this->repositorio->certificadoDe($id);
        if ($existente !== null) {
            return ['codigo' => (string) $existente['cer_codigo'], 'nuevo' => false];
        }

        $d = $this->repositorio->datosParaCertificado($id);
        if ($d === null) {
            throw new RegistroNoEncontradoException('La inscripción no fue encontrada.');
        }

        if ((int) $d['esi_cuenta'] !== 1) {
            throw new ValidationException('La inscripción no está en un estado que dé derecho al certificado.');
        }

        if ((int) $d['ins_asistio'] !== 1) {
            throw new ValidationException('Marca primero la asistencia de la persona al curso o evento.');
        }

        $termino = $d['ce_fecha_fin'] ?? $d['ce_fecha_inicio'];
        if ($termino !== null && strtotime((string) $termino) > time()) {
            throw new ValidationException('El curso o evento aún no termina: el certificado se emite al finalizar.');
        }

        if ((float) $d['ins_costo'] > 0) {
            $pago = $this->repositorio->resumenPago($id);
            if ($pago['total'] === 0 || $pago['pendientes'] > 0) {
                throw new ValidationException('La inscripción tiene un saldo pendiente: se emite el certificado cuando esté pagada.');
            }
        }

        return ['codigo' => $this->repositorio->emitirCertificado($id, $usuario), 'nuevo' => true];
    }

    /** @return array<string,mixed> datos listos para dibujar el certificado ya emitido */
    public function datosCertificado(int $id): array
    {
        $cer = $this->repositorio->certificadoDe($id);
        $d = $this->repositorio->datosParaCertificado($id);

        if ($cer === null || $d === null) {
            throw new RegistroNoEncontradoException('Esta inscripción aún no tiene certificado emitido.');
        }

        $firmantes = $this->repositorio->firmantes();
        $decano = $firmantes[1] ?? $firmantes[2] ?? null;
        $secretario = $firmantes[7] ?? $firmantes[8] ?? null;
        $femDecano = isset($firmantes[2]) && !isset($firmantes[1]);
        $femSecretario = isset($firmantes[8]) && !isset($firmantes[7]);

        return [
            'codigo' => (string) $cer['cer_codigo'],
            'emision' => (string) $cer['cer_fecha_emision'],
            'persona' => $this->nombrePersona($d),
            'documento' => $d['per_nro_dociden'] !== null ? (string) $d['per_nro_dociden'] : null,
            'curso' => trim((string) $d['ce_nombre']),
            'tipo' => $d['tce_nombre'] !== null ? (string) $d['tce_nombre'] : null,
            'inicio' => $d['ce_fecha_inicio'] !== null ? (string) $d['ce_fecha_inicio'] : null,
            'fin' => $d['ce_fecha_fin'] !== null ? (string) $d['ce_fecha_fin'] : null,
            'horas' => $d['ce_horas'] !== null ? (int) $d['ce_horas'] : null,
            'creditos' => $d['ce_creditos'] !== null ? (int) $d['ce_creditos'] : null,
            'decano' => $decano,
            'decano_cargo' => $femDecano ? 'Decana' : 'Decano',
            'secretario' => $secretario,
            'secretario_cargo' => $femSecretario ? 'Directora Secretaria' : 'Director Secretario',
        ];
    }

    /** @return array<int,array<string,mixed>> estados para el combo del formulario */
    public function listarEstados(): array
    {
        return array_map(static fn (array $f): array => [
            'codigo' => (string) $f['esi_codigo'],
            'nombre' => (string) $f['esi_nombre'],
            'cuenta' => (int) $f['esi_cuenta'] === 1,
            'activo' => (int) $f['esi_estado'] === 1,
        ], $this->repositorio->estados());
    }

    /** @return array<string,mixed> */
    private function estadoValido(string $codigo, bool $exigirActivo = true): array
    {
        $estado = $this->repositorio->estadoPorCodigo($codigo);

        if ($estado === null || ($exigirActivo && (int) $estado['esi_estado'] !== 1)) {
            throw new ValidationException('El estado de la inscripción no es válido.', ['ins_estado' => 'Estado no válido.']);
        }

        return $estado;
    }

    /**
     * Retirar una inscripción NO devuelve lo pagado (el Colegio ya hizo el gasto del evento):
     *   - deuda ya pagada: se conserva tal cual en Pagos;
     *   - deuda sin ningún pago: se anula (la persona nunca pagó y ya no debe nada);
     *   - deuda con pago parcial: se conserva lo pagado y se anula el saldo pendiente (la deuda queda por lo pagado).
     * No se puede retirar si ya tiene certificado emitido.
     *
     * @return array{anular:array<int,int>,ajustar:array<int,float>} deudas a anular y deudas a ajustar (id => monto pagado)
     */
    private function validarPuedeCancelarse(int $id): array
    {
        if ($this->repositorio->certificadoDe($id) !== null) {
            throw new ValidationException('No se puede retirar: la inscripción ya tiene un certificado emitido.', ['ins_estado' => 'Ya tiene certificado.']);
        }

        $plan = ['anular' => [], 'ajustar' => []];
        foreach ($this->repositorio->deudasDeInscripcion($id) as $deuda) {
            $saldo = (float) $deuda['deu_saldo'];

            if ($saldo <= 0) {
                continue; // pagada: se conserva (sin reembolso)
            }

            if ((int) $deuda['pagos'] > 0) {
                $plan['ajustar'][(int) $deuda['deu_id']] = max(0.0, (float) $deuda['deu_monto_original'] - $saldo);
            } else {
                $plan['anular'][] = (int) $deuda['deu_id'];
            }
        }

        return $plan;
    }

    /** La asistencia y los certificados son solo de quienes cuentan como inscritos (Inscrito o Culminado), no de los retirados. */
    private function exigirQueCuente(int $id): void
    {
        $d = $this->repositorio->datosParaCertificado($id);

        if ($d !== null && (int) $d['esi_cuenta'] !== 1) {
            throw new ValidationException('Solo quienes siguen inscritos pueden tener asistencia: esta inscripción está retirada.');
        }
    }

    private function inscripcionExistente(int $id): void
    {
        if ($id <= 0 || $this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La inscripción no fue encontrada.');
        }
    }

    /**
     * Tarifa que corresponde a la persona en el curso: costo de colegiado si es colegiada hábil (incluye vitalicios)
     * u honoraria (Estatuto Art. 12 y 44); costo de externo en los demás casos (no colegiada, inhabilitada,
     * suspendida, trasladada, retirada o expulsada).
     *
     * @return array{costo:float,aplica:string,motivo:string}
     */
    public function tarifa(int $perId, int $ceId): array
    {
        $this->validarSelecciones($perId, $ceId);

        $curso = $this->repositorio->cursoParaInscripcion($ceId);
        if ($curso === null) {
            throw new RegistroNoEncontradoException('El curso o evento no fue encontrado.');
        }

        $condicion = $this->repositorio->condicionDeColegiado($perId);
        $estado = $condicion !== null ? (string) ($condicion['esthab_abreviatura'] ?? '') : '';
        $esHonorario = $condicion !== null && (int) $condicion['cat_id'] === 3 && !in_array($estado, ['EXP', 'RET', 'TRL'], true);
        $esHabil = $condicion !== null && ($estado === 'HAB' || $esHonorario);

        if ($esHabil) {
            return [
                'costo' => (float) ($curso['ce_costo_colegiado'] ?? 0),
                'aplica' => 'Colegiado',
                'motivo' => 'Colegiado hábil (tarifa de colegiado del curso)',
            ];
        }

        $motivo = $condicion === null
            ? 'No es colegiado (tarifa de externo del curso)'
            : 'Colegiado no hábil (tarifa de externo del curso)';

        return ['costo' => (float) ($curso['ce_costo_externo'] ?? 0), 'aplica' => 'Externo', 'motivo' => $motivo];
    }

    /** El curso debe estar activo y la persona no puede inscribirse dos veces en el mismo curso. */
    private function validarInscribible(int $perId, int $ceId, int $excluirId): void
    {
        $curso = $this->repositorio->cursoParaInscripcion($ceId);
        if ($curso === null) {
            throw new RegistroNoEncontradoException('El curso o evento no fue encontrado.');
        }

        if ((string) $curso['ce_estado'] !== '1') {
            throw new ValidationException('El curso o evento está inactivo: no admite inscripciones.', ['ce_id' => 'Curso o evento inactivo.']);
        }

        if ($this->repositorio->existeInscripcion($perId, $ceId, $excluirId)) {
            throw new ValidationException('Esta persona ya está inscrita en el curso o evento.', ['per_id' => 'Ya está inscrita en este curso o evento.']);
        }
    }

    private function validarSelecciones(int $perId, int $ceId): void
    {
        if ($perId <= 0) {
            throw new ValidationException('Selecciona una persona.', ['per_id' => 'Selecciona una persona.']);
        }

        if ($ceId <= 0) {
            throw new ValidationException('Selecciona un curso o evento.', ['ce_id' => 'Selecciona un curso o evento.']);
        }
    }

    /** @param array<string,mixed> $input @return array{0:int,1:int,2:float,3:string,4:string} */
    private function extraerCampos(array $input): array
    {
        $perId = (int) ($input['per_id'] ?? 0);
        $ceId = (int) ($input['ce_id'] ?? 0);
        $costo = ($input['ins_costo'] ?? '') !== '' ? max(0.0, (float) $input['ins_costo']) : 0.0;

        $fecha = trim((string) ($input['ins_fecha'] ?? ''));
        $fecha = $fecha !== '' ? str_replace('T', ' ', $fecha) : date('Y-m-d H:i:s');

        $estado = strtoupper(trim((string) ($input['ins_estado'] ?? 'I')));
        $estado = $estado !== '' ? mb_substr($estado, 0, 1) : 'I';

        return [$perId, $ceId, $costo, $fecha, $estado];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatear(array $fila): array
    {
        return [
            'id' => (int) $fila['ins_id'],
            'perId' => $fila['per_id'] !== null ? (int) $fila['per_id'] : null,
            'perNombre' => $this->nombrePersona($fila),
            'documento' => $fila['per_nro_dociden'] !== null ? (string) $fila['per_nro_dociden'] : null,
            'ceId' => $fila['ce_id'] !== null ? (int) $fila['ce_id'] : null,
            'ceNombre' => trim((string) ($fila['ce_nombre'] ?? '')),
            'costo' => $fila['ins_costo'] !== null ? (float) $fila['ins_costo'] : null,
            'fecha' => $fila['ins_fecha'],
            'estado' => trim((string) ($fila['ins_estado'] ?? '')),
            'estadoNombre' => trim((string) ($fila['esi_nombre'] ?? $fila['ins_estado'] ?? '')),
            'asistio' => (int) ($fila['ins_asistio'] ?? 0) === 1,
            'certificado' => $fila['cer_codigo'] !== null ? (string) $fila['cer_codigo'] : null,
        ];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatearPersona(array $fila): array
    {
        return ['id' => (int) $fila['per_id'], 'nombre' => $this->nombrePersona($fila)];
    }

    /** @param array<string,mixed> $fila */
    private function nombrePersona(array $fila): string
    {
        $apellidos = trim(((string) ($fila['per_ape_paterno'] ?? '')) . ' ' . ((string) ($fila['per_ape_materno'] ?? '')));

        return trim($apellidos !== '' ? $apellidos . ', ' . ((string) ($fila['per_nombres'] ?? '')) : (string) ($fila['per_nombres'] ?? ''));
    }
}
