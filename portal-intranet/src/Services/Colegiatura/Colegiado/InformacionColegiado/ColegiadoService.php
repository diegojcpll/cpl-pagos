<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado\ColegiadoRepository;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/**
 * No hay una acción "cambiar_estado": la habilitación del colegiado no es
 * un simple activo/inactivo, es un catálogo de 5 estados (esthab_id), así
 * que se edita como cualquier otro campo del formulario.
 * Migrado desde api/gestion_colegiado/datos_generales.php.
 */
final class ColegiadoService
{
    public function __construct(private readonly ColegiadoRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map([$this, 'colegiadoAArray'], $this->repositorio->listar());
    }

    /** @return array<string,mixed> */
    public function catalogos(): array
    {
        $personasFormateadas = array_map(function (array $p): array {
            $doc = trim($p['tipo_dociden_abreviatura'] ?? '') . ' ' . trim((string) ($p['per_nro_dociden'] ?? ''));

            return [
                'per_id' => (int) $p['per_id'],
                'label' => trim($doc) . ' — ' . ($this->nombreCompletoColegiado($p) ?: ('Persona #' . (int) $p['per_id'])),
            ];
        }, $this->repositorio->listarPersonasDisponibles());

        return [
            'categorias' => $this->repositorio->listarCategorias(),
            'estados_habilitacion' => $this->repositorio->listarEstadosHabilitacion(),
            'grados_academicos' => $this->repositorio->listarGradosAcademicos(),
            'situaciones_laborales' => $this->repositorio->listarSituacionesLaborales(),
            'aseguradoras' => $this->repositorio->listarAseguradoras(),
            'personas' => $personasFormateadas,
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function crear(array $input): array
    {
        $perId = (int) ($input['per_id'] ?? 0);
        $campos = $this->extraerCampos($input);

        // Fechas automáticas de un colegiado nuevo: el registro es la fecha del sistema y el carné vence a los 2 años (Art. 99.f).
        if ($campos['col_fecha_registro'] === null) {
            $campos['col_fecha_registro'] = date('Y-m-d');
        }
        if ($campos['col_fecha_vigencia'] === null && $campos['cat_id'] !== self::CATEGORIA_HONORARIO) {
            $campos['col_fecha_vigencia'] = date('Y-m-d', strtotime($campos['col_fecha_registro'] . ' +2 years'));
        }

        // La habilidad dura 3 meses desde la primera constancia, que se emite al registrar (Art. 47).
        if ($campos['col_fecha_vencimiento_habilidad'] === null) {
            $campos['col_fecha_vencimiento_habilidad'] = date('Y-m-d', strtotime($campos['col_fecha_registro'] . ' +3 months'));
        }

        $errores = $this->validar($perId, $campos, null);

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $colId = $this->repositorio->crear(array_merge($this->paraGuardar($campos), ['per_id' => $perId]));
        $fila = $this->repositorio->buscarPorId($colId);

        return $fila !== null ? $this->colegiadoAArray($fila) : [];
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function actualizar(int $colId, array $input): array
    {
        if ($colId <= 0) {
            throw new ValidationException('El colegiado seleccionado no es válido.', ['col_id' => 'No se recibió un identificador válido.']);
        }

        $existente = $this->repositorio->buscarPorId($colId);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        // per_id se mantiene: no se reasigna un colegiado a otra persona desde este formulario.
        $perId = (int) $existente['per_id'];
        $campos = $this->extraerCampos($input);

        $errores = $this->validar($perId, $campos, $colId);

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $this->repositorio->actualizar($colId, $this->paraGuardar($campos));
        $fila = $this->repositorio->buscarPorId($colId);

        return $fila !== null ? $this->colegiadoAArray($fila) : [];
    }

    public function eliminar(int $colId): void
    {
        if ($colId <= 0) {
            throw new ValidationException('El colegiado seleccionado no es válido.');
        }

        if ($this->repositorio->buscarPorId($colId) === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        $relaciones = $this->repositorio->contarRelacionesPorTabla($colId);

        if ($relaciones !== []) {
            $total = array_sum($relaciones);
            $etiquetas = [];

            foreach ($relaciones as $etiqueta => $cantidad) {
                $etiquetas[] = $cantidad . ' ' . $etiqueta;
            }

            throw new RegistroEnUsoException('No se puede eliminar: tiene ' . implode(', ', $etiquetas) . '.', $total);
        }

        $this->repositorio->eliminar($colId);
    }

    /**
     * Renueva el carné: nueva vigencia = hoy + 2 años (Estatuto Art. 99.f y Reglamento Art. 57: vigencia de
     * dos años, renovación obligatoria). Un honorario no tiene carné de colegiado (recibe insignia, Art. 16).
     *
     * La renovación genera el cobro del derecho de carné con la tarifa del año (Parámetros económicos; Reglamento Art. 57).
     *
     * @return array{col_id:int,col_fecha_vigencia:string,col_fecha_vigencia_anterior:string,deuda_id:?int,deuda_monto:?float}
     */
    public function renovarCarne(int $colId): array
    {
        $fila = $colId > 0 ? $this->repositorio->buscarPorId($colId) : null;

        if ($fila === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        if ((int) ($fila['cat_id'] ?? 0) === self::CATEGORIA_HONORARIO) {
            throw new ValidationException('Los miembros honorarios no tienen carné de colegiado (Estatuto Art. 15 y 16).', []);
        }

        $nueva = date('Y-m-d', strtotime('+2 years'));
        $tarifa = $this->repositorio->tarifaCarneDelAnio();
        $deudaId = null;

        $this->repositorio->transaccion(function () use ($colId, $nueva, $tarifa, &$deudaId): void {
            $this->repositorio->actualizarVigenciaCarne($colId, $nueva);

            if ($tarifa !== null) {
                $deudaId = $this->repositorio->crearDeudaCarne($colId, $tarifa, 'Renovación de carné hasta ' . date('d/m/Y', strtotime($nueva)));
            }
        });

        return [
            'col_id' => $colId,
            'col_fecha_vigencia' => $nueva,
            'col_fecha_vigencia_anterior' => $this->fechaParaInput($fila['col_fecha_vigencia'] ?? null),
            'deuda_id' => $deudaId,
            'deuda_monto' => $deudaId !== null ? $tarifa : null,
        ];
    }

    /** Categoría «Honorario» (Estatuto Art. 11 y 15). */
    private const CATEGORIA_HONORARIO = 3;

    /**
     * Un honorario se guarda sin N.º de registro, sin estado de habilitación y sin vencimiento de habilidad
     * (NULL, no cadena vacía ni 0).
     *
     * @param array<string,mixed> $campos
     * @return array<string,mixed>
     */
    private function paraGuardar(array $campos): array
    {
        if ($campos['cat_id'] === self::CATEGORIA_HONORARIO) {
            $campos['col_nro_registro_cpp'] = null;
            $campos['esthab_id'] = null;
            $campos['col_fecha_vencimiento_habilidad'] = null;
            $campos['col_fecha_vigencia'] = null;
        }

        return $campos;
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    private function extraerCampos(array $input): array
    {
        return [
            'col_nro_registro_cpp' => preg_replace('/\s+/u', ' ', trim((string) ($input['col_nro_registro_cpp'] ?? ''))) ?? '',
            'cat_id' => (int) ($input['cat_id'] ?? 0),
            'esthab_id' => (int) ($input['esthab_id'] ?? 0),
            'ga_id' => (int) ($input['ga_id'] ?? 0) > 0 ? (int) $input['ga_id'] : null,
            'sl_id' => (int) ($input['sl_id'] ?? 0) > 0 ? (int) $input['sl_id'] : null,
            'aseg_id' => (int) ($input['aseg_id'] ?? 0) > 0 ? (int) $input['aseg_id'] : null,
            'col_estciv' => trim((string) ($input['col_estciv'] ?? '')) ?: null,
            'col_nro_hijos_depend' => (int) ($input['col_nro_hijos_depend'] ?? 0),
            'col_seguro' => trim((string) ($input['col_seguro'] ?? '')) ?: null,
            'col_tipo_cobertura' => trim((string) ($input['col_tipo_cobertura'] ?? '')) ?: null,
            'col_fecha_registro' => trim((string) ($input['col_fecha_registro'] ?? '')) ?: null,
            'col_fecha_vencimiento_habilidad' => trim((string) ($input['col_fecha_vencimiento_habilidad'] ?? '')) ?: null,
            // Vigencia del carné (Estatuto Art. 99.f: 2 años, renovación obligatoria).
            'col_fecha_vigencia' => trim((string) ($input['col_fecha_vigencia'] ?? '')) ?: null,
        ];
    }

    /** @param array<string,mixed> $campos @return array<string,string> errores por campo; vacío si es válido */
    private function validar(int $perId, array $campos, ?int $colIdActual): array
    {
        $errores = [];

        // per_id solo se valida al crear (colIdActual === null); al editar ya viene fijo desde el registro existente.
        if ($colIdActual === null) {
            if ($perId <= 0) {
                $errores['per_id'] = 'Selecciona una persona registrada.';
            } elseif (!$this->repositorio->existePersona($perId)) {
                $errores['per_id'] = 'La persona seleccionada no existe.';
            } elseif ($this->repositorio->existeColegiadoPorPersona($perId)) {
                $errores['per_id'] = 'Esta persona ya tiene un registro de colegiado.';
            }
        }

        $numRegistro = $campos['col_nro_registro_cpp'];
        $esHonorario = $campos['cat_id'] === self::CATEGORIA_HONORARIO;

        // Honorario (Art. 15): distinción honorífica; no tiene registro, ni habilitación, ni vencimiento.
        if ($esHonorario) {
            // nada que validar de esos campos
        } elseif ($numRegistro === '') {
            $errores['col_nro_registro_cpp'] = 'Ingresa el número de registro CPP.';
        } elseif (mb_strlen($numRegistro, 'UTF-8') > 255) {
            $errores['col_nro_registro_cpp'] = 'El número de registro admite como máximo 255 caracteres.';
        } elseif ($this->repositorio->existeDuplicadoNumeroRegistro($numRegistro, $colIdActual)) {
            $errores['col_nro_registro_cpp'] = 'Ya existe un colegiado con ese número de registro.';
        }

        if ($campos['cat_id'] <= 0) {
            $errores['cat_id'] = 'Selecciona una categoría.';
        } elseif (!$this->repositorio->existeCategoria($campos['cat_id'])) {
            $errores['cat_id'] = 'La categoría seleccionada no es válida.';
        }

        if ($esHonorario) {
            // sin estado de habilitación
        } elseif ($campos['esthab_id'] <= 0) {
            $errores['esthab_id'] = 'Selecciona el estado de habilitación.';
        } elseif (!$this->repositorio->existeEstadoHabilitacion($campos['esthab_id'])) {
            $errores['esthab_id'] = 'El estado de habilitación seleccionado no es válido.';
        }

        if ($campos['col_fecha_vigencia'] !== null && !$this->fechaValida($campos['col_fecha_vigencia'])) {
            $errores['col_fecha_vigencia'] = 'Ingresa una fecha de vigencia del carné válida.';
        }

        if ($campos['ga_id'] !== null && !$this->repositorio->existeGradoAcademico($campos['ga_id'])) {
            $errores['ga_id'] = 'El grado académico seleccionado no es válido.';
        }

        if ($campos['sl_id'] !== null && !$this->repositorio->existeSituacionLaboral($campos['sl_id'])) {
            $errores['sl_id'] = 'La situación laboral seleccionada no es válida.';
        }

        if ($campos['aseg_id'] !== null && !$this->repositorio->existeAseguradora($campos['aseg_id'])) {
            $errores['aseg_id'] = 'La aseguradora seleccionada no es válida.';
        }

        if ($campos['col_estciv'] !== null && !in_array($campos['col_estciv'], ['S', 'C', 'V', 'D', 'O'], true)) {
            $errores['col_estciv'] = 'El estado civil seleccionado no es válido.';
        }

        if ($campos['col_nro_hijos_depend'] < 0) {
            $errores['col_nro_hijos_depend'] = 'El número de hijos dependientes no puede ser negativo.';
        }

        return $errores;
    }

    /** "Apellido Paterno Apellido Materno, Nombres" -- o la razón social si la persona es jurídica. */
    private function nombreCompletoColegiado(array $fila): string
    {
        $razonSocial = trim((string) ($fila['per_razon_social'] ?? ''));

        if ($razonSocial !== '') {
            return $razonSocial;
        }

        $apellidos = trim(trim((string) ($fila['per_ape_paterno'] ?? '')) . ' ' . trim((string) ($fila['per_ape_materno'] ?? '')));
        $nombres = trim((string) ($fila['per_nombres'] ?? ''));

        return trim($apellidos . ', ' . $nombres, ', ');
    }

    /** "Y-m-d" para <input type="date">, o cadena vacía si no hay fecha. */
    private function fechaValida(string $fecha): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)
            && checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4));
    }

    private function fechaParaInput(mixed $valor): string
    {
        if (empty($valor)) {
            return '';
        }

        $timestamp = strtotime((string) $valor);

        return $timestamp !== false ? date('Y-m-d', $timestamp) : '';
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function colegiadoAArray(array $fila): array
    {
        return [
            'col_id' => (int) $fila['col_id'],
            'per_id' => (int) $fila['per_id'],
            'col_nro_registro_cpp' => trim((string) ($fila['col_nro_registro_cpp'] ?? '')),
            'tipo_documento' => trim((string) ($fila['tipo_dociden_abreviatura'] ?? '')),
            'nro_documento' => trim((string) ($fila['per_nro_dociden'] ?? '')),
            'nombre_completo' => $this->nombreCompletoColegiado($fila) ?: ('Persona #' . (int) $fila['per_id']),
            'cat_id' => $fila['cat_id'] !== null ? (int) $fila['cat_id'] : null,
            'categoria' => trim((string) ($fila['cat_nombre'] ?? '')),
            'ga_id' => $fila['ga_id'] !== null ? (int) $fila['ga_id'] : null,
            'grado_academico' => trim((string) ($fila['ga_nombre'] ?? '')),
            'sl_id' => $fila['sl_id'] !== null ? (int) $fila['sl_id'] : null,
            'situacion_laboral' => trim((string) ($fila['sl_nombre'] ?? '')),
            'esthab_id' => $fila['esthab_id'] !== null ? (int) $fila['esthab_id'] : null,
            'esthab_nombre' => trim((string) ($fila['esthab_nombre'] ?? '')),
            'col_estciv' => trim((string) ($fila['col_estciv'] ?? '')),
            'col_nro_hijos_depend' => (int) ($fila['col_nro_hijos_depend'] ?? 0),
            'aseg_id' => $fila['aseg_id'] !== null ? (int) $fila['aseg_id'] : null,
            'aseguradora' => trim((string) ($fila['aseg_nombre'] ?? '')),
            'col_seguro' => trim((string) ($fila['col_seguro'] ?? '')),
            'col_tipo_cobertura' => trim((string) ($fila['col_tipo_cobertura'] ?? '')),
            'col_fecha_registro' => $this->fechaParaInput($fila['col_fecha_registro'] ?? null),
            'col_fecha_vencimiento_habilidad' => $this->fechaParaInput($fila['col_fecha_vencimiento_habilidad'] ?? null),
            'col_fecha_vigencia' => $this->fechaParaInput($fila['col_fecha_vigencia'] ?? null),
        ];
    }
}
