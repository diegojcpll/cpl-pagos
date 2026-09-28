<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado\FormacionProfesionalRepository;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Migrado desde api/gestion_colegiado/formaciones_profesionales.php. */
final class FormacionProfesionalService
{
    public function __construct(private readonly FormacionProfesionalRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listarColegiados(): array
    {
        $filas = $this->repositorio->listarColegiadosConTotal();

        $data = [];
        foreach ($filas as $f) {
            $nombreCompleto = trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? ''));

            if ($nombreCompleto === ',') {
                $nombreCompleto = 'colegiado #' . $f['col_id'];
            }

            $data[] = [
                'col_id' => (int) $f['col_id'],
                'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                'nombre_colegiado' => $nombreCompleto,
                'total_formaciones' => (int) $f['total_formaciones'],
            ];
        }

        return $data;
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPorColegiado(int $colId): array
    {
        if ($colId <= 0) {
            throw new ValidationException('Identificador de colegiado no válido.');
        }

        $filas = $this->repositorio->listarPorColegiado($colId);

        $data = [];
        foreach ($filas as $f) {
            $data[] = [
                'fp_id' => (int) $f['fp_id'],
                'col_id' => (int) $f['col_id'],
                'ceu_nombre' => trim((string) ($f['ceu_nombre'] ?? '-')) ?: '-',
                'fp_fecha_reg_titulo' => $this->formatearFecha($f['fp_fecha_reg_titulo'] ?? null) ?: '-',
                'ga_nombre' => trim((string) ($f['ga_nombre'] ?? '-')) ?: '-',
                'fp_especialidad' => trim((string) ($f['fp_especialidad'] ?? '-')) ?: '-',
            ];
        }

        return $data;
    }

    /** @return array<string,mixed> */
    public function obtenerCombos(): array
    {
        return ['centros' => $this->repositorio->listarCentros(), 'grados' => $this->repositorio->listarGrados()];
    }

    /** @return array<string,mixed> */
    public function obtener(int $fpId): array
    {
        if ($fpId <= 0) {
            throw new ValidationException('Identificador no válido.');
        }

        $fila = $this->repositorio->buscarPorId($fpId);

        if ($fila === null) {
            throw new RegistroNoEncontradoException('Registro no encontrado.');
        }

        $fechaIso = '';

        if (!empty($fila['fp_fecha_reg_titulo'])) {
            $t = strtotime((string) $fila['fp_fecha_reg_titulo']);
            $fechaIso = $t !== false ? date('Y-m-d', $t) : '';
        }

        return [
            'fp_id' => (int) $fila['fp_id'],
            'col_id' => (int) $fila['col_id'],
            'ceu_id' => (int) $fila['ceu_id'],
            'ceu_nombre' => (string) ($fila['ceu_nombre'] ?? ''),
            'ga_id' => (int) $fila['ga_id'],
            'ga_nombre' => (string) ($fila['ga_nombre'] ?? ''),
            'fp_especialidad' => (string) ($fila['fp_especialidad'] ?? ''),
            'fecha_titulo' => $fechaIso,
        ];
    }

    /** @param array<string,mixed> $input */
    public function guardar(array $input): string
    {
        $fpId = (int) ($input['fp_id'] ?? 0);
        $colId = (int) ($input['col_id'] ?? 0);
        $ceuId = (int) ($input['ceu_id'] ?? 0);
        $gaId = (int) ($input['ga_id'] ?? 0);
        $especialidad = trim((string) ($input['fp_especialidad'] ?? ''));
        $especialidad = preg_replace('/\s+/u', ' ', $especialidad) ?? $especialidad;
        $fechaTituloRaw = trim((string) ($input['fp_fecha_reg_titulo'] ?? ''));

        $errores = [];

        if ($colId <= 0) {
            $errores['col_id'] = 'colegiado no válido.';
        }

        if ($ceuId <= 0) {
            $errores['ceu_id'] = 'Selecciona la universidad/centro de estudios.';
        }

        if ($gaId <= 0) {
            $errores['ga_id'] = 'Selecciona el grado académico.';
        }

        if ($especialidad === '') {
            $errores['fp_especialidad'] = 'Ingresa la especialidad.';
        } elseif (mb_strlen($especialidad, 'UTF-8') > 255) {
            $errores['fp_especialidad'] = 'La especialidad admite como máximo 255 caracteres.';
        }

        $fechaTitulo = null;

        if ($fechaTituloRaw !== '') {
            // strtotime() por sí solo no basta: normaliza fechas de calendario
            // inválidas ("2023-02-30") en vez de rechazarlas. checkdate() sí
            // valida que el día exista para ese mes/año.
            $fechaValida = false;

            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fechaTituloRaw, $partesFecha)) {
                $fechaValida = checkdate((int) $partesFecha[2], (int) $partesFecha[3], (int) $partesFecha[1]);
            }

            if (!$fechaValida) {
                $errores['fp_fecha_reg_titulo'] = 'La fecha ingresada no es válida.';
            } else {
                $fechaTitulo = $fechaTituloRaw . ' 00:00:00';
            }
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $datos = ['ceu_id' => $ceuId, 'ga_id' => $gaId, 'fp_especialidad' => $especialidad, 'fp_fecha_reg_titulo' => $fechaTitulo];

        if ($fpId > 0) {
            if ($this->repositorio->buscarPorId($fpId) === null) {
                throw new RegistroNoEncontradoException('La formación académica no fue encontrada.');
            }

            $this->repositorio->actualizar($fpId, $datos);

            return 'Formación académica actualizada correctamente.';
        }

        $this->repositorio->crear(array_merge($datos, ['col_id' => $colId]));

        return 'Formación académica registrada correctamente.';
    }

    public function eliminar(int $fpId): void
    {
        if ($fpId <= 0) {
            throw new ValidationException('Registro no válido.');
        }

        if ($this->repositorio->buscarPorId($fpId) === null) {
            throw new RegistroNoEncontradoException('Registro no encontrado.');
        }

        if ($this->repositorio->eliminar($fpId) !== 1) {
            throw new RegistroEnUsoException('La formación ya no existe; puede que haya sido eliminada por otra persona.', 0);
        }
    }

    private function formatearFecha(?string $fecha): string
    {
        if (empty($fecha)) {
            return '';
        }

        $timestamp = strtotime($fecha);

        return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
    }
}
