<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\UbigeoRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\Administrar\UbigeoValidator;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;
use RuntimeException;

/** Orquesta validar -> repositorio para UBIGEO. Migrado desde api/ubigeo.php. */
final class UbigeoService
{
    public function __construct(private readonly UbigeoRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map([$this, 'formatear'], $this->repositorio->listar());
    }

    /** @return array<int,array<string,mixed>> */
    public function listarRegiones(): array
    {
        return array_map(
            static fn (array $fila): array => ['id' => (int) $fila['regnat_id'], 'nombre' => trim((string) ($fila['regnat_nombre'] ?? ''))],
            $this->repositorio->listarRegiones()
        );
    }

    /** @return array<string,mixed> */
    public function crear(string $codigo, string $departamento, string $provincia, string $distrito, string $capital, ?int $regionId): array
    {
        $codigo = trim($codigo);
        $departamento = strtoupper(trim($departamento));
        $provincia = strtoupper(trim($provincia));
        $distrito = strtoupper(trim($distrito));
        $capital = strtoupper(trim($capital));

        $errores = array_merge(UbigeoValidator::validarCodigo($codigo), UbigeoValidator::validarCampos($departamento, $provincia, $distrito));

        if ($errores === [] && $this->repositorio->buscarPorId($codigo) !== null) {
            throw new ValidationException('Ya existe un registro con este código.', ['ubigeo_id' => 'Ya existe un registro con este código.']);
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $this->repositorio->crear($codigo, $departamento, $provincia, $distrito, $capital, $regionId);

        return ['id' => $codigo, 'departamento' => $departamento, 'provincia' => $provincia, 'distrito' => $distrito, 'capital' => $capital, 'region_id' => $regionId];
    }

    /** @return array<string,mixed> */
    public function actualizar(string $codigo, string $departamento, string $provincia, string $distrito, string $capital, ?int $regionId): array
    {
        $codigo = trim($codigo);

        if ($codigo === '') {
            throw new ValidationException('El registro seleccionado no es válido.', ['ubigeo_id' => 'No se recibió un código válido.']);
        }

        if ($this->repositorio->buscarPorId($codigo) === null) {
            throw new RegistroNoEncontradoException('El registro no fue encontrado.');
        }

        $departamento = strtoupper(trim($departamento));
        $provincia = strtoupper(trim($provincia));
        $distrito = strtoupper(trim($distrito));
        $capital = strtoupper(trim($capital));

        $errores = UbigeoValidator::validarCampos($departamento, $provincia, $distrito);
        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $this->repositorio->actualizar($codigo, $departamento, $provincia, $distrito, $capital, $regionId);

        return ['id' => $codigo, 'departamento' => $departamento, 'provincia' => $provincia, 'distrito' => $distrito, 'capital' => $capital, 'region_id' => $regionId];
    }

    /** @return array<string,mixed> */
    public function asignarRegion(string $codigo, ?int $regionId): array
    {
        $codigo = trim($codigo);

        if ($codigo === '') {
            throw new ValidationException('El registro seleccionado no es válido.');
        }

        if ($this->repositorio->buscarPorId($codigo) === null) {
            throw new RegistroNoEncontradoException('El registro no fue encontrado.');
        }

        $this->repositorio->asignarRegion($codigo, $regionId);

        return ['id' => $codigo, 'region_id' => $regionId];
    }

    /** @return array<string,mixed> */
    public function eliminar(string $codigo): array
    {
        $codigo = trim($codigo);

        if ($codigo === '') {
            throw new ValidationException('El registro seleccionado no es válido.');
        }

        $actual = $this->repositorio->buscarPorId($codigo);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El registro no fue encontrado.');
        }

        $cantidad = $this->repositorio->contarRegistrosRelacionados($codigo);

        if ($cantidad > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el registro porque está en uso en ' . $cantidad
                    . ($cantidad === 1 ? ' registro relacionado.' : ' registros relacionados.'),
                $cantidad
            );
        }

        if ($this->repositorio->eliminar($codigo) !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación del registro.');
        }

        return [
            'id' => $codigo,
            'nombre' => trim((string) ($actual['ubigeo_dep'] ?? '')) . ' - ' . trim((string) ($actual['ubigeo_dis'] ?? '')),
            'puede_eliminar' => true,
        ];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatear(array $fila): array
    {
        return [
            'id' => (string) ($fila['ubigeo_id'] ?? ''),
            'departamento' => trim((string) ($fila['ubigeo_dep'] ?? '')),
            'provincia' => trim((string) ($fila['ubigeo_prov'] ?? '')),
            'distrito' => trim((string) ($fila['ubigeo_dis'] ?? '')),
            'capital' => trim((string) ($fila['ubigeo_nomcapitallegal'] ?? '')),
            'region_id' => $fila['regnat_id'] !== null ? (int) $fila['regnat_id'] : null,
            'region_nombre' => trim((string) ($fila['regnat_nombre'] ?? '')),
        ];
    }
}
