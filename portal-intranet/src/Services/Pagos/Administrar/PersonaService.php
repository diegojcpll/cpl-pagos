<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Dto\Pagos\Administrar\PersonaDto;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Administrar\PersonaRepository;
use PortalIntranet\Validators\Pagos\Administrar\PersonaValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

final class PersonaService
{
    public function __construct(
        private readonly PersonaRepository $repositorio,
        private readonly CatalogoRepository $catalogos,
    ) {
    }

    /** @return PersonaDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): PersonaDto => PersonaDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    /** @return array{tipos_documento: array, nacionalidades: array, ubigeos: array} */
    public function catalogosFormulario(): array
    {
        return [
            'tipos_documento' => $this->catalogos->tiposDocumentoActivos(),
            'nacionalidades' => array_map(
                static fn (array $f) => $f['nac_nombre'],
                $this->catalogos->nacionalidades()
            ),
            // Departamento/provincia/distrito por separado (no
            // concatenados en un solo "nombre"), para el combo en
            // cascada del formulario -- mismo criterio que
            // CentroLaboralService::listarUbigeos().
            'ubigeos' => array_map(static function (array $f): array {
                return [
                    'id' => trim((string) $f['ubigeo_id']),
                    'departamento' => trim((string) $f['ubigeo_dep']),
                    'provincia' => trim((string) $f['ubigeo_prov']),
                    'distrito' => trim((string) $f['ubigeo_dis']),
                ];
            }, $this->catalogos->ubigeos()),
        ];
    }

    /** @param array<string,mixed> $datos */
    private function normalizar(array $datos): array
    {
        return [
            'tipo_persona' => strtoupper(trim((string) ($datos['tipo_persona'] ?? ''))),
            'tipo_dociden_id' => trim((string) ($datos['tipo_dociden_id'] ?? '')),
            'nro_dociden' => trim((string) ($datos['nro_dociden'] ?? '')),
            'ape_paterno' => preg_replace('/\s+/u', ' ', trim((string) ($datos['ape_paterno'] ?? ''))) ?? '',
            'ape_materno' => preg_replace('/\s+/u', ' ', trim((string) ($datos['ape_materno'] ?? ''))) ?? '',
            'nombres' => preg_replace('/\s+/u', ' ', trim((string) ($datos['nombres'] ?? ''))) ?? '',
            // Solo la persona jurídica tiene razón social: con DNI (natural/colegiado) se descarta
            'razon_social' => strtoupper(trim((string) ($datos['tipo_persona'] ?? ''))) === 'E'
                ? (preg_replace('/\s+/u', ' ', trim((string) ($datos['razon_social'] ?? ''))) ?? '')
                : '',
            'nacionalidad' => trim((string) ($datos['nacionalidad'] ?? '')),
            'genero' => strtoupper(trim((string) ($datos['genero'] ?? ''))),
            // La persona jurídica no tiene fecha de nacimiento
            'fecha_nacimiento' => strtoupper(trim((string) ($datos['tipo_persona'] ?? ''))) === 'E' ? '' : trim((string) ($datos['fecha_nacimiento'] ?? '')),
            'direccion' => trim((string) ($datos['direccion'] ?? '')),
            'ubigeo_id' => trim((string) ($datos['ubigeo_id'] ?? '')),
            'telefono' => trim((string) ($datos['telefono'] ?? '')),
            'celular' => trim((string) ($datos['celular'] ?? '')),
            'email' => trim((string) ($datos['email'] ?? '')),
        ];
    }

    /**
     * Nacionalidad, ubigeo y tipo de documento tienen FK en PERSONA: un valor
     * que no está en su catálogo hacía fallar el INSERT con un error 500.
     * Aquí se valida antes para responder con un mensaje claro.
     *
     * @return array<string,string>
     */
    private function validarCatalogos(array $datos, ?string $tipoDocumentoActual = null): array
    {
        $errores = [];

        // Al editar se permite conservar el tipo que ya tenía aunque luego se haya desactivado
        if ($datos['tipo_dociden_id'] !== '' && $datos['tipo_dociden_id'] !== $tipoDocumentoActual) {
            $tipos = array_map(static fn (array $t): string => (string) $t['tipo_dociden_id'], $this->catalogos->tiposDocumentoActivos());
            if (!in_array($datos['tipo_dociden_id'], $tipos, true)) {
                $errores['tipo_dociden_id'] = 'Selecciona un tipo de documento válido.';
            }
        }

        if ($datos['nacionalidad'] !== '') {
            $nacionalidades = array_map(static fn (array $n): string => mb_strtolower((string) $n['nac_nombre'], 'UTF-8'), $this->catalogos->nacionalidades());
            if (!in_array(mb_strtolower($datos['nacionalidad'], 'UTF-8'), $nacionalidades, true)) {
                $errores['nac_nombre'] = 'Selecciona una nacionalidad de la lista.';
            }
        }

        if ($datos['ubigeo_id'] !== '') {
            $ubigeos = array_map(static fn (array $u): string => trim((string) $u['ubigeo_id']), $this->catalogos->ubigeos());
            if (!in_array($datos['ubigeo_id'], $ubigeos, true)) {
                $errores['ubigeo_id'] = 'Selecciona un distrito (ubigeo) de la lista.';
            }
        }

        return $errores;
    }

    public function crear(array $datos): PersonaDto
    {
        $datos = $this->normalizar($datos);
        $errores = PersonaValidator::validar($datos) + $this->validarCatalogos($datos);

        if (!isset($errores['per_nro_dociden']) && !isset($errores['tipo_dociden_id'])
            && $datos['tipo_dociden_id'] !== '' && $datos['nro_dociden'] !== ''
            && $this->repositorio->buscarPorDocumento($datos['tipo_dociden_id'], $datos['nro_dociden']) !== null
        ) {
            $errores['per_nro_dociden'] = 'Ya existe una persona con este tipo y número de documento.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $id = $this->repositorio->crear($datos);
        $persona = $this->repositorio->buscarPorId($id);

        return PersonaDto::desdeFila($persona ?? []);
    }

    public function actualizar(int $id, array $datos): PersonaDto
    {
        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('La persona no fue encontrada.');
        }

        $datos = $this->normalizar($datos);
        $errores = PersonaValidator::validar($datos) + $this->validarCatalogos($datos, trim((string) ($existente['tipo_dociden_id'] ?? '')));

        if (!isset($errores['per_nro_dociden']) && !isset($errores['tipo_dociden_id'])
            && $datos['tipo_dociden_id'] !== '' && $datos['nro_dociden'] !== ''
            && $this->repositorio->buscarPorDocumento($datos['tipo_dociden_id'], $datos['nro_dociden'], excluirId: $id) !== null
        ) {
            $errores['per_nro_dociden'] = 'Ya existe otra persona con este tipo y número de documento.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $this->repositorio->actualizar($id, $datos);
        $persona = $this->repositorio->buscarPorId($id);

        return PersonaDto::desdeFila($persona ?? []);
    }

    public function cambiarEstado(int $id): PersonaDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La persona no fue encontrada.');
        }

        $nuevoEstado = ((string) $actual['per_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);
        $actual['per_estado'] = $nuevoEstado;

        return PersonaDto::desdeFila($actual);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La persona no fue encontrada.');
        }

        $relaciones = $this->repositorio->contarTodasLasRelaciones($id);

        if ($relaciones !== []) {
            // Plurales explícitos: las etiquetas de
            // PersonaRepository::contarTodasLasRelaciones() no se
            // pluralizan agregando "s" ("comprobante de pago" ->
            // "comprobantes de pago", no "comprobante de Pagos";
            // "inscripción a evento" -> "inscripciones a evento").
            $plurales = [
                'colegiado' => 'colegiados',
                'pago' => 'Pagos',
                'comprobante de pago' => 'comprobantes de pago',
                'deuda' => 'deudas',
                'inscripción a evento' => 'inscripciones a evento',
            ];

            $detalle = [];
            foreach ($relaciones as $etiqueta => $cantidad) {
                $palabra = $cantidad === 1 ? $etiqueta : ($plurales[$etiqueta] ?? $etiqueta . 's');
                $detalle[] = $cantidad . ' ' . $palabra;
            }

            $total = array_sum($relaciones);

            throw new RegistroEnUsoException(
                'No se puede eliminar: tiene ' . implode(', ', $detalle) . ' ' . ($total === 1 ? 'registrado' : 'registrados') . '.',
                $total
            );
        }

        $this->repositorio->eliminar($id);
    }
}
