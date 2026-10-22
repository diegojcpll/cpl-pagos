<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Exoneraciones;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Exoneraciones\ExoneracionCuotaRepository;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/**
 * Exoneración del pago de cuotas ordinarias (Reglamento, Título VIII, Art. 76 a 79).
 *
 * Flujo: Solicitada -> Otorgada -> Revocada (o Rechazada desde Solicitada). Mientras una exoneración está
 * otorgada y vigente, el colegiado deja de entrar en la generación de cuotas (ver CuotaAnualRepository).
 * Su estado de habilitación no cambia: está exonerado de cotizar, no inhabilitado.
 */
final class ExoneracionCuotaService
{
    public const CAUSALES = [
        'Salud' => 'Razones de salud física o mental que impiden continuar con el ejercicio de la profesión (Art. 76)',
        'Ausencia del país' => 'Ausencia del territorio nacional por más de seis meses consecutivos (Art. 76)',
        'Otra' => 'Otra causal dispuesta en las normas de orden interno (Art. 76)',
    ];

    /** Art. 78: documentos que acompañan la solicitud. columna => [inciso, descripción]. */
    public const DOCUMENTOS = [
        'exo_doc_sustento' => ['a', 'Documentos que demuestran la veracidad de lo informado'],
        'exo_doc_no_adeudo' => ['b', 'Constancia de no adeudos emitida por la Dirección de Economía'],
        'exo_doc_tasa' => ['c', 'Recibo de pago de la tasa correspondiente (según la resolución administrativa)'],
        'exo_doc_aporte' => ['d', 'Recibo de pago de la aportación mensual adelantada al mes en que inicia el procedimiento'],
    ];

    public function __construct(private readonly ExoneracionCuotaRepository $repositorio)
    {
    }

    // ------------------------------------------------------------------ lectura

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map(fn (array $f): array => $this->resumen($f), $this->repositorio->listar());
    }

    /** @return array<string,mixed> */
    public function catalogos(): array
    {
        $colegiados = array_map(static function (array $f): array {
            $nombre = trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? ''), ' ,');

            return [
                'col_id' => (int) $f['col_id'],
                'etiqueta' => $nombre . ' — ' . trim((string) ($f['per_nro_dociden'] ?? '')) . ' — Reg. ' . (trim((string) ($f['col_nro_registro_cpp'] ?? '')) ?: 's/n'),
            ];
        }, $this->repositorio->listarColegiadosElegibles());

        $documentos = [];
        foreach (self::DOCUMENTOS as $campo => [$inciso, $texto]) {
            $documentos[] = ['campo' => $campo, 'inciso' => $inciso, 'texto' => $texto];
        }

        $causales = [];
        foreach (self::CAUSALES as $clave => $texto) {
            $causales[] = ['clave' => $clave, 'texto' => $texto];
        }

        return ['colegiados' => $colegiados, 'documentos' => $documentos, 'causales' => $causales];
    }

    /** @return array<string,mixed> */
    public function obtener(int $id): array
    {
        $fila = $this->buscarOFalla($id);
        $datos = $this->resumen($fila);

        foreach (self::DOCUMENTOS as $campo => [$inciso, $texto]) {
            $datos['documentos'][$campo] = (int) $fila[$campo] === 1;
        }

        foreach (['exo_detalle', 'exo_repr_nombre', 'exo_repr_documento', 'exo_tasa_recibo', 'exo_aporte_recibo', 'exo_resolucion_nro',
            'exo_motivo_rechazo', 'exo_motivo_revocacion'] as $campo) {
            $datos[$campo] = $fila[$campo] !== null ? (string) $fila[$campo] : '';
        }

        foreach (['exo_ausencia_desde', 'exo_ausencia_hasta', 'exo_resolucion_fecha', 'exo_fecha_inicio', 'exo_fecha_publicacion',
            'exo_fecha_otorgamiento', 'exo_fecha_revocacion'] as $campo) {
            $datos[$campo] = $fila[$campo] !== null ? substr((string) $fila[$campo], 0, 10) : '';
        }

        $datos['exo_solicitante'] = (string) $fila['exo_solicitante'];
        $datos['exo_medio'] = (string) $fila['exo_medio'];
        $datos['verificacion'] = in_array($fila['exo_estado'], ['Solicitada'], true) ? $this->verificar((int) $fila['col_id']) : null;

        return $datos;
    }

    /**
     * Lo que el sistema puede comprobar de la solicitud (Art. 78.b: constancia de no adeudos).
     *
     * @return array{criterios:array<int,array<string,mixed>>,cumple_todo:bool}
     */
    public function verificar(int $colId): array
    {
        $colegiado = $colId > 0 ? $this->repositorio->buscarColegiado($colId) : null;

        if ($colegiado === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        $pendientes = $this->repositorio->contarDeudasPendientes($colId);

        $criterios = [[
            'clave' => 'no_adeudo', 'inciso' => 'b', 'titulo' => 'No tener deudas vencidas con el Colegio',
            'cumple' => $pendientes === 0,
            'detalle' => $pendientes === 0 ? 'Sin deudas vencidas (cuotas, multas ni otros conceptos); la cuota del mes que aún no vence no cuenta.' : $pendientes . ' deuda(s) vencida(s) con saldo pendiente.',
        ]];

        return ['criterios' => $criterios, 'cumple_todo' => $pendientes === 0];
    }

    // ------------------------------------------------------------------ escritura

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function crear(array $input, ?int $usuId): array
    {
        $datos = $this->normalizar($input, 0);
        $datos['exo_fecha_solicitud'] = date('Y-m-d');
        $datos['usu_id'] = $usuId;

        return $this->obtener($this->repositorio->crear($datos));
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function actualizar(int $id, array $input): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['exo_estado'] !== 'Solicitada') {
            throw new RegistroEnUsoException('Solo se puede editar una solicitud en estado «Solicitada».', 0);
        }

        $this->repositorio->actualizar($id, $this->normalizar($input, $id));

        return $this->obtener($id);
    }

    /** @return array<string,mixed> */
    public function otorgar(int $id): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['exo_estado'] !== 'Solicitada') {
            throw new RegistroEnUsoException('Solo se puede otorgar una solicitud en estado «Solicitada».', 0);
        }

        $faltan = [];

        foreach (self::DOCUMENTOS as $campo => [$inciso, $texto]) {
            if ((int) $fila[$campo] !== 1) {
                $faltan[] = 'Art. 78.' . $inciso . ': ' . $texto;
            }
        }

        if (trim((string) ($fila['exo_tasa_recibo'] ?? '')) === '') {
            $faltan[] = 'Registra el N° de recibo de la tasa (Art. 78.c).';
        }

        if (trim((string) ($fila['exo_aporte_recibo'] ?? '')) === '') {
            $faltan[] = 'Registra el N° de recibo de la aportación mensual adelantada (Art. 78.d).';
        }

        foreach ($this->verificar((int) $fila['col_id'])['criterios'] as $c) {
            if (!$c['cumple']) {
                $faltan[] = 'Art. 78.' . $c['inciso'] . ': ' . $c['titulo'] . ' (' . rtrim($c['detalle'], '.') . ')';
            }
        }

        if (trim((string) ($fila['exo_resolucion_nro'] ?? '')) === '' || $fila['exo_resolucion_fecha'] === null) {
            $faltan[] = 'Registra el N° y la fecha de la resolución del Consejo Directivo Departamental (Art. 79).';
        }

        if ($fila['exo_fecha_inicio'] === null) {
            $faltan[] = 'Indica desde cuándo rige la exoneración.';
        }

        if ($faltan !== []) {
            throw new ValidationException('No se puede otorgar: faltan requisitos.', ['general' => implode("\n", $faltan)]);
        }

        $this->repositorio->otorgar($id, date('Y-m-d'));

        // Desde que rige la exoneración no cotiza: las cuotas sin pagos de esos meses (ya generadas) no son deuda.
        \PortalIntranet\Services\Pagos\LiberarCuotas::desdeColegiado($this->repositorio->conexion(), (int) $fila['col_id'], substr((string) $fila['exo_fecha_inicio'], 0, 10), 'exoneración otorgada');

        return $this->obtener($id);
    }

    /** @return array<string,mixed> */
    public function rechazar(int $id, string $motivo): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['exo_estado'] !== 'Solicitada') {
            throw new RegistroEnUsoException('Solo se puede rechazar una solicitud en estado «Solicitada».', 0);
        }

        $this->repositorio->rechazar($id, $this->motivoValido($motivo));

        return $this->obtener($id);
    }

    /** Art. 79: la resolución se emite y se publica. */
    public function registrarPublicacion(int $id, string $fecha = ''): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['exo_estado'] !== 'Otorgada') {
            throw new RegistroEnUsoException('La publicación se registra en las exoneraciones otorgadas.', 0);
        }

        $fecha = trim($fecha) !== '' ? trim($fecha) : date('Y-m-d');

        if (!$this->fechaValida($fecha)) {
            throw new ValidationException('Ingresa una fecha válida.', ['fecha' => 'Ingresa una fecha válida.']);
        }

        if ($fila['exo_resolucion_fecha'] !== null && $fecha < substr((string) $fila['exo_resolucion_fecha'], 0, 10)) {
            throw new ValidationException('La publicación no puede ser anterior a la resolución.', ['fecha' => 'No puede ser anterior a la fecha de la resolución.']);
        }

        $this->repositorio->registrarPublicacion($id, $fecha);

        return $this->obtener($id);
    }

    /** Art. 79: el colegiado puede pedir la revocación para volver al régimen de aportes regulares. */
    public function revocar(int $id, string $motivo): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['exo_estado'] !== 'Otorgada') {
            throw new RegistroEnUsoException('Solo se puede revocar una exoneración otorgada.', 0);
        }

        $this->repositorio->revocar($id, $this->motivoValido($motivo), date('Y-m-d'));

        return $this->obtener($id);
    }

    public function eliminar(int $id): void
    {
        $fila = $this->buscarOFalla($id);

        if (in_array($fila['exo_estado'], ['Otorgada', 'Revocada'], true)) {
            throw new RegistroEnUsoException('No se puede eliminar una exoneración otorgada o revocada (forma parte del historial del colegiado).', 0);
        }

        $this->repositorio->eliminar($id);
    }

    // ------------------------------------------------------------------ internos

    /** @return array<string,mixed> */
    private function buscarOFalla(int $id): array
    {
        $fila = $id > 0 ? $this->repositorio->buscarPorId($id) : null;

        if ($fila === null) {
            throw new RegistroNoEncontradoException('La exoneración no fue encontrada.');
        }

        return $fila;
    }

    private function motivoValido(string $motivo): string
    {
        $motivo = trim(preg_replace('/\s+/u', ' ', $motivo) ?? $motivo);

        if ($motivo === '') {
            throw new ValidationException('Indica el motivo.', ['motivo' => 'Indica el motivo.']);
        }

        if (mb_strlen($motivo, 'UTF-8') > 255) {
            throw new ValidationException('El motivo admite como máximo 255 caracteres.', ['motivo' => 'Máximo 255 caracteres.']);
        }

        return $motivo;
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private function normalizar(array $input, int $idActual): array
    {
        $errores = [];
        $texto = static fn (string $k, int $max): string => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($input[$k] ?? '')) ?? ''), 0, $max, 'UTF-8');
        $fechaOpc = function (string $k, string $etiqueta) use ($input, &$errores): ?string {
            $v = trim((string) ($input[$k] ?? ''));

            if ($v === '') {
                return null;
            }

            if (!$this->fechaValida($v)) {
                $errores[$k] = 'Ingresa ' . $etiqueta . ' válida.';

                return null;
            }

            return $v;
        };

        $colId = (int) ($input['col_id'] ?? 0);
        $colegiado = $colId > 0 ? $this->repositorio->buscarColegiado($colId) : null;

        if ($colegiado === null) {
            $errores['col_id'] = 'Selecciona al colegiado.';
        } elseif ((int) ($colegiado['cat_id'] ?? 0) === 3) {
            $errores['col_id'] = 'Un miembro honorario no cotiza, no necesita exoneración (Estatuto Art. 15).';
        } elseif ((int) ($colegiado['cat_id'] ?? 0) === 4) {
            $errores['col_id'] = 'Los miembros vitalicios ya están exonerados de la cuota mensual (Estatuto Art. 17 y Reglamento Art. 44).';
        } elseif (in_array((string) ($colegiado['esthab_abreviatura'] ?? ''), ['TRL', 'RET'], true)) {
            $errores['col_id'] = 'Este colegiado ya no figura en el registro (estado «' . (string) $colegiado['esthab_nombre'] . '»).';
        } elseif ($this->repositorio->existeExoneracionActiva($colId, $idActual)) {
            $errores['col_id'] = 'Este colegiado ya tiene una exoneración solicitada u otorgada.';
        }

        $causal = $texto('exo_causal', 30);

        if (!array_key_exists($causal, self::CAUSALES)) {
            $errores['exo_causal'] = 'Selecciona la causal.';
        }

        $detalle = $texto('exo_detalle', 500);

        if ($causal === 'Otra' && mb_strlen($detalle, 'UTF-8') < 5) {
            $errores['exo_detalle'] = 'Describe la causal que dispone la norma interna.';
        }

        $desde = null;
        $hasta = null;

        if ($causal === 'Ausencia del país') {
            $desde = $fechaOpc('exo_ausencia_desde', 'la fecha de salida');
            $hasta = $fechaOpc('exo_ausencia_hasta', 'la fecha de retorno prevista');

            if (!isset($errores['exo_ausencia_desde']) && $desde === null) {
                $errores['exo_ausencia_desde'] = 'Ingresa desde cuándo está fuera del país.';
            }

            if (!isset($errores['exo_ausencia_hasta']) && $hasta === null) {
                $errores['exo_ausencia_hasta'] = 'Ingresa hasta cuándo estará fuera del país.';
            }

            // Art. 76: la ausencia debe ser de más de seis (6) meses consecutivos.
            if ($desde !== null && $hasta !== null && $hasta <= date('Y-m-d', strtotime($desde . ' +6 months'))) {
                $errores['exo_ausencia_hasta'] = 'La ausencia debe ser de más de seis meses consecutivos (Art. 76).';
            }
        }

        $solicitante = $texto('exo_solicitante', 20);

        if (!in_array($solicitante, ['Colegiado', 'Representante'], true)) {
            $solicitante = 'Colegiado';
        }

        $reprNombre = $texto('exo_repr_nombre', 150);
        $reprDoc = $texto('exo_repr_documento', 30);

        if ($solicitante === 'Representante') {
            if ($reprNombre === '') {
                $errores['exo_repr_nombre'] = 'Ingresa el nombre del representante.';
            }

            if ($reprDoc === '') {
                $errores['exo_repr_documento'] = 'Ingresa el documento del representante.';
            }
        } else {
            $reprNombre = '';
            $reprDoc = '';
        }

        $medio = $texto('exo_medio', 30);

        if (!in_array($medio, ['Escrito', 'Plataforma virtual'], true)) {
            $medio = 'Escrito';
        }

        $datos = [
            'col_id' => $colId,
            'exo_causal' => $causal,
            'exo_detalle' => $detalle !== '' ? $detalle : null,
            'exo_ausencia_desde' => $desde,
            'exo_ausencia_hasta' => $hasta,
            'exo_solicitante' => $solicitante,
            'exo_repr_nombre' => $reprNombre !== '' ? $reprNombre : null,
            'exo_repr_documento' => $reprDoc !== '' ? $reprDoc : null,
            'exo_medio' => $medio,
            'exo_tasa_recibo' => $texto('exo_tasa_recibo', 50) ?: null,
            'exo_aporte_recibo' => $texto('exo_aporte_recibo', 50) ?: null,
            'exo_resolucion_nro' => $texto('exo_resolucion_nro', 100) ?: null,
            'exo_resolucion_fecha' => $fechaOpc('exo_resolucion_fecha', 'la fecha de la resolución'),
            'exo_fecha_inicio' => $fechaOpc('exo_fecha_inicio', 'la fecha de inicio'),
        ];

        foreach (array_keys(self::DOCUMENTOS) as $campo) {
            $datos[$campo] = filter_var($input[$campo] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        return $datos;
    }

    private function fechaValida(string $fecha): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)
            && checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4));
    }

    /**
     * Fila ya lista para la tabla y el detalle.
     *
     * @param array<string,mixed> $f
     * @return array<string,mixed>
     */
    private function resumen(array $f): array
    {
        $nombre = trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? ''), ' ,');
        $inicio = $f['exo_fecha_inicio'] !== null ? substr((string) $f['exo_fecha_inicio'], 0, 10) : null;
        $vigencia = '';

        if ($f['exo_estado'] === 'Otorgada') {
            $vigencia = $inicio !== null && $inicio > date('Y-m-d') ? 'Por iniciar' : 'Vigente';
        }

        return [
            'exo_id' => (int) $f['exo_id'],
            'col_id' => (int) $f['col_id'],
            'colegiado' => $nombre !== '' ? $nombre : '(sin nombre)',
            'documento' => trim((string) ($f['tipo_dociden_abreviatura'] ?? '') . ' ' . (string) ($f['per_nro_dociden'] ?? '')),
            'registro' => trim((string) ($f['col_nro_registro_cpp'] ?? '')),
            'exo_causal' => (string) $f['exo_causal'],
            'exo_estado' => (string) $f['exo_estado'],
            'exo_fecha_solicitud' => substr((string) $f['exo_fecha_solicitud'], 0, 10),
            'exo_fecha_inicio_resumen' => $inicio,
            'vigencia' => $vigencia,
        ];
    }
}
