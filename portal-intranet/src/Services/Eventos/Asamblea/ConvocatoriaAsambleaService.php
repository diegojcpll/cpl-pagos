<?php
/**
 * PROPOSITO: Reglas de negocio de la Convocatoria (asambleas).
 * Orquesta Validator + Repository. No conoce HTTP ni escribe SQL.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Asamblea;

use PortalIntranet\Dto\Eventos\Asamblea\AsambleaDto;
use PortalIntranet\Repositories\Eventos\Asamblea\AsambleaRepository;
use PortalIntranet\Validators\Eventos\Asamblea\AsambleaValidator;
use PortalIntranet\Validators\ValidationException;

final class ConvocatoriaAsambleaService
{
    public function __construct(
        private readonly AsambleaRepository $repository = new AsambleaRepository(),
        private readonly AsambleaValidator $validator = new AsambleaValidator()
    ) {
    }

    /**
     * Datos que necesita la pantalla para pintar el formulario.
     *
     * @return array{conceptos:array<int,array<string,mixed>>,conceptoMonto:array<int,string>}
     */
    public function datosFormulario(): array
    {
        return [
            'conceptos' => $this->repository->conceptosMulta(),
            'conceptoMonto' => $this->repository->ultimosMontosPorConcepto(),
        ];
    }

    /**
     * @param array{q?:string,estado?:?int,tipo?:?string,registro?:?string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        return $this->repository->listar($filtros);
    }

    /** @param array<string,mixed> $datos */
    public function crear(array $datos): int
    {
        $dto = AsambleaDto::desdeArray($datos);

        $this->validar($dto);
        $this->validarNumeroLibre($dto);

        return $this->repository->insertar($dto);
    }

    /** @param array<string,mixed> $datos */
    public function editar(array $datos): void
    {
        $dto = AsambleaDto::desdeArray($datos);

        if ($dto->id <= 0) {
            throw new ValidationException('ID requerido');
        }

        // Fila bloqueada: si otra persona cierra la asamblea a la vez, se espera.
        $this->repository->transaccion(function () use ($dto): void {
            $actual = $this->repository->obtener($dto->id, true);

            if ($actual === null) {
                throw new ValidationException('La asamblea no existe');
            }

            if ((int) $actual['asam_multas_generadas'] === 1) {
                throw new ValidationException('La asamblea ya fue cerrada y multada; no se puede editar');
            }

            $this->validar($dto);
            $this->validarNumeroLibre($dto);
            $this->repository->actualizar($dto);
        });
    }

    /** Activa/desactiva (baja lógica). Devuelve el nuevo estado. */
    public function alternarEstado(int $id): int
    {
        if ($id <= 0) {
            throw new ValidationException('ID requerido');
        }

        $estado = $this->repository->alternarEstado($id);

        if ($estado === null) {
            throw new ValidationException('La asamblea no existe');
        }

        return $estado;
    }

    /** @param array<int,int> $ids */
    public function cambiarEstadoVarias(array $ids, mixed $estado): int
    {
        $this->validator->validarIds($ids, 'Sin asambleas seleccionadas');

        if (!in_array($estado, [0, 1, '0', '1'], true)) {
            throw new ValidationException('Selecciona un estado');
        }

        return $this->repository->cambiarEstadoVarias($ids, (int) $estado);
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0) {
            throw new ValidationException('ID requerido');
        }

        $this->repository->transaccion(function () use ($id): void {
            $actual = $this->repository->obtener($id, true);

            if ($actual === null) {
                throw new ValidationException('La asamblea no existe');
            }

            if ((int) $actual['asam_multas_generadas'] === 1) {
                throw new ValidationException('No se puede eliminar: la asamblea tiene multas generadas');
            }

            $this->repository->eliminar($id);
        });
    }

    /**
     * Elimina las que no tienen multas; informa cuántas se omitieron.
     *
     * @param array<int,int> $ids
     */
    public function eliminarVarias(array $ids): string
    {
        $this->validator->validarIds($ids, 'Sin asambleas seleccionadas');

        return (string) $this->repository->transaccion(function () use ($ids): string {
            $borrables = $this->repository->idsEliminables($ids);

            if ($borrables === []) {
                throw new ValidationException('Ninguna se puede eliminar (tienen multas generadas)');
            }

            $this->repository->eliminarVarias($borrables);

            $mensaje = count($borrables) . ' asamblea(s) eliminadas';
            $omitidas = count($ids) - count($borrables);

            return $omitidas > 0 ? $mensaje . ' (' . $omitidas . ' omitidas por tener multas)' : $mensaje;
        });
    }

    private function validar(AsambleaDto $dto): void
    {
        $permitidos = array_map(
            static fn (array $c): int => (int) $c['conc_id'],
            $this->repository->conceptosMulta()
        );

        $this->validator->validar($dto, $permitidos);

        $cercana = ($dto->tipo === 'E' && $dto->estadoRegistro !== 'A' && $dto->fecha !== null)
            ? $this->repository->extraordinariaCercana($dto->fecha, $dto->id)
            : null;

        $this->validator->validarEstatuto($dto, $dto->id <= 0, $cercana);
    }

    private function validarNumeroLibre(AsambleaDto $dto): void
    {
        if ($dto->numero !== null && $this->repository->existeNumero($dto->numero, $dto->id)) {
            throw new ValidationException('Ya existe una asamblea con el N° de convocatoria ' . $dto->numero);
        }
    }
}
