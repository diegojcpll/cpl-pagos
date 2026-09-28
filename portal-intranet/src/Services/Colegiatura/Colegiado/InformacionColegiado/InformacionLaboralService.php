<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralValidator;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Migrado desde api/gestion_colegiado/informaciones_laborales.php. */
final class InformacionLaboralService
{
    public function __construct(private readonly InformacionLaboralRepository $repositorio)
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
                'total_informacion_laboral' => (int) $f['total_informacion_laboral'],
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

        return array_map([$this, 'mapearFila'], $this->repositorio->listarPorColegiado($colId));
    }

    /** @return array{ubigeos:array<int,array<string,mixed>>,centrosLaborales:array<int,array<string,mixed>>} */
    public function catalogos(): array
    {
        $ubigeos = array_map(static fn (array $f): array => [
            'id' => trim((string) ($f['ubigeo_id'] ?? '')),
            'departamento' => trim((string) ($f['ubigeo_dep'] ?? '')),
            'provincia' => trim((string) ($f['ubigeo_prov'] ?? '')),
            'distrito' => trim((string) ($f['ubigeo_dis'] ?? '')),
        ], $this->repositorio->listarUbigeos());

        $centrosLaborales = array_map(static fn (array $f): array => [
            'id' => (int) ($f['cl_id'] ?? 0),
            'nombre' => trim((string) ($f['cl_nombre'] ?? '')),
            'ruc' => trim((string) ($f['cl_ruc'] ?? '')),
        ], $this->repositorio->listarCentrosLaborales());

        return ['ubigeos' => $ubigeos, 'centrosLaborales' => $centrosLaborales];
    }

    /** @param array<string,mixed> $input */
    public function crear(array $input): int
    {
        $validacion = InformacionLaboralValidator::validar($this->repositorio, $input);

        if ($validacion['errores'] !== []) {
            throw new ValidationException('Revisa los campos señalados.', $validacion['errores']);
        }

        $datos = $validacion['datos'];

        return $this->repositorio->transaccion(function () use ($datos) {
            if ($datos['es_actual'] === 1) {
                $this->repositorio->desmarcarActualDelColegiado($datos['col_id']);
            }

            return $this->repositorio->crear($datos);
        });
    }

    /** @param array<string,mixed> $input */
    public function actualizar(int $ilId, array $input): void
    {
        if ($ilId <= 0) {
            throw new ValidationException('Revisa los campos señalados.', ['il_id' => 'No se recibió un registro válido.']);
        }

        if (!$this->repositorio->existeRegistro($ilId)) {
            throw new RegistroNoEncontradoException('El registro laboral no fue encontrado.');
        }

        $validacion = InformacionLaboralValidator::validar($this->repositorio, $input);

        if ($validacion['errores'] !== []) {
            throw new ValidationException('Revisa los campos señalados.', $validacion['errores']);
        }

        $datos = $validacion['datos'];

        $this->repositorio->transaccion(function () use ($ilId, $datos) {
            if ($datos['es_actual'] === 1) {
                $this->repositorio->desmarcarActualDelColegiado($datos['col_id'], $ilId);
            }

            $this->repositorio->actualizar($ilId, $datos);

            return null;
        });
    }

    /** @return array{id:int,centro_laboral:string} */
    public function eliminar(int $ilId): array
    {
        if ($ilId <= 0) {
            throw new ValidationException('Revisa los campos señalados.', ['il_id' => 'No se recibió un registro válido.']);
        }

        $registro = $this->repositorio->buscarConCentroLaboral($ilId);

        if ($registro === null) {
            throw new RegistroNoEncontradoException('El registro laboral no fue encontrado.');
        }

        if ($this->repositorio->eliminar($ilId) !== 1) {
            throw new ValidationException('No se pudo confirmar la eliminación.');
        }

        return ['id' => $ilId, 'centro_laboral' => trim((string) ($registro['cl_nombre'] ?? ''))];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function mapearFila(array $fila): array
    {
        $departamento = trim((string) ($fila['ubigeo_dep'] ?? ''));
        $provincia = trim((string) ($fila['ubigeo_prov'] ?? ''));
        $distrito = trim((string) ($fila['ubigeo_dis'] ?? ''));

        $ubicacion = implode(', ', array_filter([$departamento, $provincia, $distrito], static fn (string $v): bool => $v !== ''));

        $esActual = (int) ($fila['il_centro_laboral_actual'] ?? 0);

        return [
            'id' => (int) ($fila['il_id'] ?? 0),
            'col_id' => (int) ($fila['col_id'] ?? 0),
            'cl_id' => $fila['cl_id'] !== null ? (int) $fila['cl_id'] : null,
            'centro_laboral' => trim((string) ($fila['cl_nombre'] ?? '')),
            'ruc' => trim((string) ($fila['il_ruc'] ?? '')),
            'fecha_inicio' => $this->normalizarFecha($fila['il_fecha_inicio'] ?? null),
            'fecha_fin' => $this->normalizarFecha($fila['il_fecha_fin'] ?? null),
            'cargo' => trim((string) ($fila['il_cargo'] ?? '')),
            'ubigeo_id' => trim((string) ($fila['ubigeo_id'] ?? '')),
            'departamento' => $departamento,
            'provincia' => $provincia,
            'distrito' => $distrito,
            'ubicacion' => $ubicacion,
            'telefono' => trim((string) ($fila['il_telefono'] ?? '')),
            'correo' => trim((string) ($fila['il_correo_corporativo'] ?? '')),
            'es_actual' => $esActual,
            'es_actual_texto' => $esActual === 1 ? 'Sí' : 'No',
        ];
    }

    private function normalizarFecha(mixed $fecha): string
    {
        $valor = trim((string) $fecha);

        return $valor === '' ? '' : substr($valor, 0, 10);
    }
}
