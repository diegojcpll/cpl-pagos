<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Renuncias;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Renuncias\RenunciaOrdenRepository;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/**
 * Renuncia a la Orden Profesional (Estatuto Art. 24.a y 88.d): se pierde la calidad de miembro por solicitud de
 * parte y de forma definitiva, y la inscripción se retira de inmediato del registro.
 *
 * Flujo: Solicitada -> Aceptada (o Rechazada). Al aceptarse el colegiado pasa al estado «Retirado» y deja de
 * entrar en la generación de cuotas y en la evaluación de mora. La renuncia es irrevocable: una vez aceptada no
 * se deshace. No toca su cuenta de acceso (se administra en Usuarios).
 */
final class RenunciaOrdenService
{
    public function __construct(private readonly RenunciaOrdenRepository $repositorio)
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

        return ['colegiados' => $colegiados];
    }

    /** @return array<string,mixed> */
    public function obtener(int $id): array
    {
        $fila = $this->buscarOFalla($id);
        $datos = $this->resumen($fila);

        $datos['ren_motivo'] = $fila['ren_motivo'] !== null ? (string) $fila['ren_motivo'] : '';
        $datos['ren_medio'] = (string) $fila['ren_medio'];
        $datos['ren_doc_carta'] = (int) $fila['ren_doc_carta'] === 1;
        $datos['ren_carne_devuelto'] = (int) $fila['ren_carne_devuelto'] === 1;
        $datos['ren_resolucion_nro'] = $fila['ren_resolucion_nro'] !== null ? (string) $fila['ren_resolucion_nro'] : '';
        $datos['ren_resolucion_fecha'] = $fila['ren_resolucion_fecha'] !== null ? substr((string) $fila['ren_resolucion_fecha'], 0, 10) : '';
        $datos['ren_motivo_rechazo'] = $fila['ren_motivo_rechazo'] !== null ? (string) $fila['ren_motivo_rechazo'] : '';
        $datos['ren_fecha_retiro'] = $fila['ren_fecha_retiro'] !== null ? substr((string) $fila['ren_fecha_retiro'], 0, 10) : '';
        $datos['informacion'] = $fila['ren_estado'] === 'Solicitada' ? $this->informacion((int) $fila['col_id']) : null;

        return $datos;
    }

    /**
     * Lo que conviene saber antes de aceptar. Son avisos: la renuncia es un derecho del colegiado (Art. 24.a)
     * y no se condiciona a ello.
     *
     * @return array{avisos:array<int,array<string,mixed>>}
     */
    public function informacion(int $colId): array
    {
        $colegiado = $colId > 0 ? $this->repositorio->buscarColegiado($colId) : null;

        if ($colegiado === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        $deudas = $this->repositorio->contarDeudasPendientes($colId);
        $sanciones = $this->repositorio->contarSancionesVigentes($colId);
        $cargos = $this->repositorio->contarCargosDirectivosVigentes($colId);

        return ['avisos' => [
            [
                'clave' => 'deudas', 'titulo' => 'Deudas pendientes con el Colegio',
                'alerta' => $deudas > 0,
                'detalle' => $deudas === 0 ? 'Sin deudas pendientes.' : $deudas . ' deuda(s) con saldo pendiente: el retiro no las extingue.',
            ],
            [
                'clave' => 'sanciones', 'titulo' => 'Sanciones vigentes',
                'alerta' => $sanciones > 0,
                'detalle' => $sanciones === 0 ? 'Sin sanciones vigentes.' : $sanciones . ' sanción(es) vigente(s): revisa si hay un proceso disciplinario en curso (Art. 89, prescripción de 2 años).',
            ],
            [
                'clave' => 'cargo', 'titulo' => 'Cargo en el Consejo Directivo',
                'alerta' => $cargos > 0,
                'detalle' => $cargos === 0 ? 'No ocupa cargo directivo vigente.' : 'Ocupa ' . $cargos . ' cargo(s) directivo(s) vigente(s): los cargos son irrenunciables salvo causas justificadas (Art. 90); se vacan aparte (Art. 92).',
            ],
        ]];
    }

    // ------------------------------------------------------------------ escritura

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function crear(array $input, ?int $usuId): array
    {
        $datos = $this->normalizar($input, 0);
        $datos['ren_fecha_solicitud'] = date('Y-m-d');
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

        if ($fila['ren_estado'] !== 'Solicitada') {
            throw new RegistroEnUsoException('Solo se puede editar una solicitud en estado «Solicitada».', 0);
        }

        $this->repositorio->actualizar($id, $this->normalizar($input, $id));

        return $this->obtener($id);
    }

    /** @return array<string,mixed> */
    public function aceptar(int $id): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['ren_estado'] !== 'Solicitada') {
            throw new RegistroEnUsoException('Solo se puede aceptar una solicitud en estado «Solicitada».', 0);
        }

        if ((int) $fila['ren_doc_carta'] !== 1) {
            throw new ValidationException('No se puede aceptar: falta la solicitud firmada.', [
                'general' => 'Art. 24.a: la renuncia es una solicitud de parte, definitiva. Marca que se recibió la carta de renuncia firmada por el colegiado.',
            ]);
        }

        $colegiado = $this->repositorio->buscarColegiado((int) $fila['col_id']);

        if ($colegiado === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        if (in_array((string) ($colegiado['esthab_abreviatura'] ?? ''), ['TRL', 'RET', 'EXP'], true)) {
            throw new RegistroEnUsoException('El colegiado ya no figura en el registro (estado «' . (string) $colegiado['esthab_nombre'] . '»).', 0);
        }

        $retirado = $this->repositorio->idEstadoHabilitacionPorAbreviatura('RET');

        if ($retirado === null) {
            throw new ValidationException('Falta el estado «Retirado». Ejecuta migracion_renuncia_orden.sql.', []);
        }

        $this->repositorio->transaccion(function () use ($id, $colegiado, $retirado): void {
            $this->repositorio->aceptar($id, date('Y-m-d'), $colegiado['esthab_id'] !== null ? (int) $colegiado['esthab_id'] : null);
            $this->repositorio->actualizarEstadoColegiado((int) $colegiado['col_id'], $retirado);
            // Dejó de cotizar: las cuotas sin pagos de los meses siguientes no son deuda.
            \PortalIntranet\Services\Pagos\LiberarCuotas::desdeColegiado($this->repositorio->conexion(), (int) $colegiado['col_id'], date('Y-m-d'), 'renuncia aceptada');
        });

        return $this->obtener($id);
    }

    /** @return array<string,mixed> */
    public function rechazar(int $id, string $motivo): array
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['ren_estado'] !== 'Solicitada') {
            throw new RegistroEnUsoException('Solo se puede rechazar una solicitud en estado «Solicitada».', 0);
        }

        $motivo = trim(preg_replace('/\s+/u', ' ', $motivo) ?? $motivo);

        if ($motivo === '') {
            throw new ValidationException('Indica el motivo.', ['motivo' => 'Indica el motivo.']);
        }

        if (mb_strlen($motivo, 'UTF-8') > 255) {
            throw new ValidationException('El motivo admite como máximo 255 caracteres.', ['motivo' => 'Máximo 255 caracteres.']);
        }

        $this->repositorio->rechazar($id, $motivo);

        return $this->obtener($id);
    }

    public function eliminar(int $id): void
    {
        $fila = $this->buscarOFalla($id);

        if ($fila['ren_estado'] === 'Aceptada') {
            throw new RegistroEnUsoException('No se puede eliminar una renuncia aceptada (forma parte del historial del colegiado).', 0);
        }

        $this->repositorio->eliminar($id);
    }

    // ------------------------------------------------------------------ internos

    /** @return array<string,mixed> */
    private function buscarOFalla(int $id): array
    {
        $fila = $id > 0 ? $this->repositorio->buscarPorId($id) : null;

        if ($fila === null) {
            throw new RegistroNoEncontradoException('La renuncia no fue encontrada.');
        }

        return $fila;
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private function normalizar(array $input, int $idActual): array
    {
        $errores = [];
        $texto = static fn (string $k, int $max): string => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($input[$k] ?? '')) ?? ''), 0, $max, 'UTF-8');

        $colId = (int) ($input['col_id'] ?? 0);
        $colegiado = $colId > 0 ? $this->repositorio->buscarColegiado($colId) : null;
        $abrev = (string) ($colegiado['esthab_abreviatura'] ?? '');

        if ($colegiado === null) {
            $errores['col_id'] = 'Selecciona al colegiado.';
        } elseif ((int) ($colegiado['cat_id'] ?? 0) === 3) {
            $errores['col_id'] = 'Un miembro honorario no tiene registro del que retirarse (Estatuto Art. 15).';
        } elseif (in_array($abrev, ['TRL', 'RET', 'EXP'], true)) {
            $errores['col_id'] = 'Este colegiado ya no figura en el registro (estado «' . (string) $colegiado['esthab_nombre'] . '»).';
        } elseif ($this->repositorio->existeRenunciaEnCurso($colId, $idActual)) {
            $errores['col_id'] = 'Este colegiado ya tiene una renuncia solicitada.';
        }

        $medio = $texto('ren_medio', 30);

        if (!in_array($medio, ['Escrito', 'Plataforma virtual'], true)) {
            $medio = 'Escrito';
        }

        $resolucionFecha = trim((string) ($input['ren_resolucion_fecha'] ?? ''));

        if ($resolucionFecha !== '' && !$this->fechaValida($resolucionFecha)) {
            $errores['ren_resolucion_fecha'] = 'Ingresa una fecha de resolución válida.';
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        return [
            'col_id' => $colId,
            'ren_motivo' => $texto('ren_motivo', 500) ?: null,
            'ren_medio' => $medio,
            'ren_doc_carta' => filter_var($input['ren_doc_carta'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            'ren_carne_devuelto' => filter_var($input['ren_carne_devuelto'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            'ren_resolucion_nro' => $texto('ren_resolucion_nro', 100) ?: null,
            'ren_resolucion_fecha' => $resolucionFecha !== '' ? $resolucionFecha : null,
        ];
    }

    private function fechaValida(string $fecha): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)
            && checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4));
    }

    /**
     * @param array<string,mixed> $f
     * @return array<string,mixed>
     */
    private function resumen(array $f): array
    {
        $nombre = trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? ''), ' ,');

        return [
            'ren_id' => (int) $f['ren_id'],
            'col_id' => (int) $f['col_id'],
            'colegiado' => $nombre !== '' ? $nombre : '(sin nombre)',
            'documento' => trim((string) ($f['tipo_dociden_abreviatura'] ?? '') . ' ' . (string) ($f['per_nro_dociden'] ?? '')),
            'registro' => trim((string) ($f['col_nro_registro_cpp'] ?? '')),
            'ren_estado' => (string) $f['ren_estado'],
            'ren_fecha_solicitud' => substr((string) $f['ren_fecha_solicitud'], 0, 10),
            'ren_fecha_retiro_resumen' => $f['ren_fecha_retiro'] !== null ? substr((string) $f['ren_fecha_retiro'], 0, 10) : null,
        ];
    }
}
