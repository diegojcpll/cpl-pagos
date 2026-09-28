<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar\NacionalidadDto;
use PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar\NacionalidadRepository;
use PortalIntranet\Validators\Colegiatura\Colegiatura\Administrar\NacionalidadValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta validar -> repositorio -> DTO para Nacionalidad. nac_nombre
 * es la clave real (no nac_id, que es el código ISO), por eso
 * actualizar/cambiarEstado/eliminar reciben un nombre, no un id.
 */
final class NacionalidadService
{
    public function __construct(private readonly NacionalidadRepository $repositorio)
    {
    }

    /** @return NacionalidadDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): NacionalidadDto => NacionalidadDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $nombre, string $codigo, string $abrev3, string $abrev2): NacionalidadDto
    {
        [$nombre, $codigo, $abrev3, $abrev2, $errores] = $this->normalizar($nombre, $codigo, $abrev3, $abrev2);

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $errores = $this->buscarDuplicados($nombre, $codigo, null);

        if ($errores !== []) {
            throw new ValidationException($errores, 'La nacionalidad ya está registrada.');
        }

        $this->repositorio->crear($nombre, $codigo, $abrev3, $abrev2);

        return NacionalidadDto::desdeFila([
            'nac_nombre' => $nombre,
            'nac_id' => $codigo,
            'nac_abrev_3_dig' => $abrev3,
            'nac_abrev_2_dig' => $abrev2,
            'nac_estado' => '1',
        ]);
    }

    public function actualizar(string $nombreOriginal, string $nombre, string $codigo, string $abrev3, string $abrev2): NacionalidadDto
    {
        $nombreOriginal = trim($nombreOriginal);

        if ($nombreOriginal === '') {
            throw new RegistroNoEncontradoException('La nacionalidad no fue encontrada.');
        }

        $existente = $this->repositorio->buscarPorNombre($nombreOriginal);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('La nacionalidad no fue encontrada.');
        }

        [$nombre, $codigo, $abrev3, $abrev2, $errores] = $this->normalizar($nombre, $codigo, $abrev3, $abrev2);

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $errores = $this->buscarDuplicados($nombre, $codigo, $nombreOriginal);

        if ($errores !== []) {
            throw new ValidationException($errores, 'Los datos ingresados ya pertenecen a otra nacionalidad.');
        }

        $this->repositorio->actualizar($nombreOriginal, $nombre, $codigo, $abrev3, $abrev2);

        return NacionalidadDto::desdeFila([
            'nac_nombre' => $nombre,
            'nac_id' => $codigo,
            'nac_abrev_3_dig' => $abrev3,
            'nac_abrev_2_dig' => $abrev2,
            'nac_estado' => (string) $existente['nac_estado'],
        ]);
    }

    public function cambiarEstado(string $nombre): NacionalidadDto
    {
        $nombre = trim($nombre);
        $actual = $nombre === '' ? null : $this->repositorio->buscarPorNombre($nombre);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La nacionalidad no fue encontrada.');
        }

        $nuevoEstado = ((string) $actual['nac_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($nombre, $nuevoEstado);

        return NacionalidadDto::desdeFila([
            'nac_nombre' => $nombre,
            'nac_id' => $actual['nac_id'],
            'nac_abrev_3_dig' => $actual['nac_abrev_3_dig'],
            'nac_abrev_2_dig' => $actual['nac_abrev_2_dig'],
            'nac_estado' => $nuevoEstado,
        ]);
    }

    public function eliminar(string $nombre): void
    {
        $nombre = trim($nombre);

        if ($nombre === '' || $this->repositorio->buscarPorNombre($nombre) === null) {
            throw new RegistroNoEncontradoException('La nacionalidad no fue encontrada.');
        }

        $personas = $this->repositorio->contarPersonasAsociadas($nombre);
        $tramites = $this->repositorio->contarTramitesAsociados($nombre);
        $totalRelaciones = $personas + $tramites;

        if ($totalRelaciones > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar la nacionalidad porque está en uso por ' . $personas
                    . ($personas === 1 ? ' persona y ' : ' personas y ') . $tramites
                    . ($tramites === 1 ? ' trámite.' : ' trámites.')
                    . ' Puedes editarla o desactivarla.',
                $totalRelaciones
            );
        }

        $this->repositorio->eliminar($nombre);
    }

    /**
     * Normaliza y valida formato. No consulta la base de datos (eso lo
     * hace buscarDuplicados por separado, igual que el controller
     * original separaba normalizarEntradaNacionalidad() de
     * buscarDuplicadosNacionalidad()).
     *
     * @return array{0:string,1:string,2:string,3:string,4:array<string,string>}
     */
    private function normalizar(string $nombre, string $codigo, string $abrev3, string $abrev2): array
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $codigo = strtoupper(trim($codigo));
        $abrev3 = strtoupper(trim($abrev3));
        $abrev2 = strtoupper(trim($abrev2));

        $errores = NacionalidadValidator::validar($nombre, $codigo, $abrev3, $abrev2);

        if (!isset($errores['nac_id']) && $codigo !== '') {
            // Normalizar a 3 dígitos con ceros a la izquierda (ej. "4" -> "004").
            $codigo = str_pad($codigo, 3, '0', STR_PAD_LEFT);
        }

        return [$nombre, $codigo, $abrev3, $abrev2, $errores];
    }

    /**
     * Nombre y código se revisan por separado: si coinciden con filas
     * distintas, un único LIMIT 1 combinado con OR solo detectaba la
     * primera fila y podía dejar pasar el otro duplicado.
     *
     * @return array<string,string>
     */
    private function buscarDuplicados(string $nombre, string $codigo, ?string $excluirNombre): array
    {
        $errores = [];

        if ($this->repositorio->existeNombreDuplicado($nombre, $excluirNombre)) {
            $errores['nac_nombre'] = $excluirNombre === null
                ? 'Ya existe una nacionalidad con este nombre.'
                : 'Ya existe otra nacionalidad con este nombre.';
        }

        if ($this->repositorio->existeCodigoDuplicado($codigo, $excluirNombre)) {
            $errores['nac_id'] = $excluirNombre === null
                ? 'Ya existe una nacionalidad con este código.'
                : 'Ya existe otra nacionalidad con este código.';
        }

        return $errores;
    }
}
