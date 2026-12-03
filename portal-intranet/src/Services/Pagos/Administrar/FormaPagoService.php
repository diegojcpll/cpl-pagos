<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Dto\Pagos\Administrar\FormaPagoDto;
use PortalIntranet\Repositories\Pagos\Administrar\FormaPagoRepository;
use PortalIntranet\Validators\Pagos\Administrar\FormaPagoValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta validar -> repositorio -> DTO para Formas de pago. El
 * Controller (api/forma_pago.php) no sabe nada de SQL ni de las reglas
 * de abajo, solo llama a estos métodos y traduce las excepciones a
 * respuestas HTTP.
 */
final class FormaPagoService
{
    public function __construct(private readonly FormaPagoRepository $repositorio)
    {
    }

    /** @return FormaPagoDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): FormaPagoDto => FormaPagoDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $codigo, string $nombre): FormaPagoDto
    {
        $codigo = strtoupper(trim($codigo));
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);

        $errores = FormaPagoValidator::validar($codigo, $nombre, esNuevo: true);

        if (!isset($errores['fp_codigo']) && $this->repositorio->buscarPorCodigo($codigo) !== null) {
            $errores['fp_codigo'] = 'Ya existe una forma de pago con este código.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        // Nace activa; el estado se cambia luego con cambiarEstado(), no
        // desde este formulario -- mismo criterio que categorias.php.
        $this->repositorio->crear($codigo, $nombre, '1');

        return FormaPagoDto::desdeFila(['fp_codigo' => $codigo, 'fp_nombre' => $nombre, 'fp_estado' => '1']);
    }

    public function actualizar(string $codigo, string $nombre): FormaPagoDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);

        $existente = $this->repositorio->buscarPorCodigo($codigo);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('La forma de pago no fue encontrada.');
        }

        $errores = FormaPagoValidator::validar($codigo, $nombre, esNuevo: false);

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        // No se modifica fp_estado durante la edición -- mismo criterio
        // que categorias.php (el estado se cambia aparte).
        $estado = (string) $existente['fp_estado'];
        $this->repositorio->actualizar($codigo, $nombre, $estado);

        return FormaPagoDto::desdeFila(['fp_codigo' => $codigo, 'fp_nombre' => $nombre, 'fp_estado' => $estado]);
    }

    public function cambiarEstado(string $codigo): FormaPagoDto
    {
        $actual = $this->repositorio->buscarPorCodigo($codigo);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La forma de pago no fue encontrada.');
        }

        $nuevoEstado = ((string) $actual['fp_estado'] === '1') ? '0' : '1';

        if ($nuevoEstado === '0') {
            $activas = array_filter(
                $this->repositorio->listar(),
                static fn (array $fila): bool => (string) $fila['fp_estado'] === '1'
            );

            if (count($activas) <= 1) {
                throw new ValidationException([
                    'fp_estado' => 'Debe quedar al menos una forma de pago activa.',
                ]);
            }
        }

        $this->repositorio->cambiarEstado($codigo, $nuevoEstado);

        return FormaPagoDto::desdeFila(['fp_codigo' => $codigo, 'fp_nombre' => $actual['fp_nombre'], 'fp_estado' => $nuevoEstado]);
    }

    public function eliminar(string $codigo): void
    {
        if ($this->repositorio->buscarPorCodigo($codigo) === null) {
            throw new RegistroNoEncontradoException('La forma de pago no fue encontrada.');
        }

        $pagosAsociados = $this->repositorio->contarPagosAsociados($codigo);

        if ($pagosAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar: tiene ' . $pagosAsociados . ($pagosAsociados === 1 ? ' pago registrado.' : ' pagos registrados.'),
                $pagosAsociados
            );
        }

        $this->repositorio->eliminar($codigo);
    }
}
