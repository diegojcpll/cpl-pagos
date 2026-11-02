<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Dto\Pagos\Administrar\ConceptoCobroDto;
use PortalIntranet\Repositories\Pagos\Administrar\ConceptoCobroRepository;
use PortalIntranet\Validators\Pagos\Administrar\ConceptoCobroValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

final class ConceptoCobroService
{
    public function __construct(private readonly ConceptoCobroRepository $repositorio)
    {
    }

    /** @return ConceptoCobroDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): ConceptoCobroDto => ConceptoCobroDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    /**
     * @param array<string,mixed> $regla regla del Estatuto: activa, pct_uit, pct_nacional, base ([] = no se toca)
     */
    public function crear(string $codigo, string $nombre, string $descripcion, bool $afectoIgv, array $regla = []): ConceptoCobroDto
    {
        $codigo = trim($codigo);
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $descripcion = preg_replace('/\s+/u', ' ', trim($descripcion)) ?? trim($descripcion);

        $errores = ConceptoCobroValidator::validar($codigo, $nombre, $descripcion);

        if (!isset($errores['conc_codigo']) && $this->repositorio->buscarPorCodigo($codigo) !== null) {
            $errores['conc_codigo'] = 'Ya existe un concepto de cobro con este código.';
        }

        [$erroresRegla, $datosRegla] = $this->normalizarRegla($regla);
        $errores += $erroresRegla;

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $afectoIgvSql = $afectoIgv ? '1' : '0';
        $id = $this->enTransaccion(function () use ($codigo, $nombre, $descripcion, $afectoIgvSql, $regla, $datosRegla): int {
            $id = $this->repositorio->crear($codigo, $nombre, $descripcion, $afectoIgvSql);
            $this->guardarRegla($id, $regla, $datosRegla);

            return $id;
        });

        return ConceptoCobroDto::desdeFila($this->repositorio->buscarPorId($id) ?? []);
    }

    /**
     * @param array<string,mixed> $regla regla del Estatuto: activa, pct_uit, pct_nacional, base ([] = no se toca)
     */
    public function actualizar(int $id, string $codigo, string $nombre, string $descripcion, bool $afectoIgv, array $regla = []): ConceptoCobroDto
    {
        $codigo = trim($codigo);
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $descripcion = preg_replace('/\s+/u', ' ', trim($descripcion)) ?? trim($descripcion);

        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('El concepto de cobro no fue encontrado.');
        }

        $errores = ConceptoCobroValidator::validar($codigo, $nombre, $descripcion);

        if (!isset($errores['conc_codigo']) && $this->repositorio->buscarPorCodigo($codigo, excluirId: $id) !== null) {
            $errores['conc_codigo'] = 'Ya existe otro concepto de cobro con este código.';
        }

        [$erroresRegla, $datosRegla] = $this->normalizarRegla($regla);
        $errores += $erroresRegla;

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $afectoIgvSql = $afectoIgv ? '1' : '0';
        $this->enTransaccion(function () use ($id, $codigo, $nombre, $descripcion, $afectoIgvSql, $regla, $datosRegla): void {
            $this->repositorio->actualizar($id, $codigo, $nombre, $descripcion, $afectoIgvSql);
            $this->guardarRegla($id, $regla, $datosRegla);
        });

        return ConceptoCobroDto::desdeFila($this->repositorio->buscarPorId($id) ?? $existente);
    }

    /**
     * Valida la regla del Estatuto. Con «activa» apagada no se valida (la regla se quitará).
     * Debe tener al menos uno de los dos porcentajes y su base legal.
     *
     * @param array<string,mixed> $regla
     * @return array{0:array<string,string>,1:array{pct_uit:?float,pct_nacional:?float,base:string}|null}
     */
    private function normalizarRegla(array $regla): array
    {
        if ($regla === [] || empty($regla['activa'])) {
            return [[], null];
        }

        $errores = [];
        $porcentaje = static function (mixed $valor, int $decimales, string $clave, string $nombre) use (&$errores): ?float {
            $texto = trim((string) $valor);
            if ($texto === '') {
                return null;
            }
            if (!is_numeric($texto) || (float) $texto <= 0 || (float) $texto > 100) {
                $errores[$clave] = $nombre . ' debe ser mayor a 0 y como máximo 100 %.';

                return null;
            }

            return round((float) $texto, $decimales);
        };

        $pctUit = $porcentaje($regla['pct_uit'] ?? '', 3, 'rg_pct_uit', 'El porcentaje de la UIT');
        $pctNacional = $porcentaje($regla['pct_nacional'] ?? '', 2, 'rg_pct_nacional', 'El porcentaje para el Consejo Nacional');

        if ($pctUit === null && $pctNacional === null && !isset($errores['rg_pct_uit']) && !isset($errores['rg_pct_nacional'])) {
            $errores['rg_pct_uit'] = 'Indica el % de la UIT, el % para el Consejo Nacional o ambos.';
        }

        $base = trim((string) preg_replace('/\s+/u', ' ', (string) ($regla['base'] ?? '')));
        $largo = mb_strlen($base, 'UTF-8');
        if ($largo < 5) {
            $errores['rg_base'] = 'Indica la base legal (por ejemplo «Reglamento Art. 75»).';
        } elseif ($largo > 160) {
            $errores['rg_base'] = 'La base legal admite como máximo 160 caracteres.';
        }

        return [$errores, ['pct_uit' => $pctUit, 'pct_nacional' => $pctNacional, 'base' => $base]];
    }

    /** @param array<string,mixed> $regla @param array{pct_uit:?float,pct_nacional:?float,base:string}|null $datos */
    private function guardarRegla(int $concId, array $regla, ?array $datos): void
    {
        if ($regla === []) {
            return;
        }

        if ($datos === null) {
            $this->repositorio->eliminarRegla($concId);

            return;
        }

        $this->repositorio->guardarRegla($concId, $datos['pct_uit'], $datos['pct_nacional'], $datos['base']);
    }

    private function enTransaccion(callable $operacion): mixed
    {
        $pdo = $this->repositorio->conexion();
        $pdo->beginTransaction();

        try {
            $resultado = $operacion();
            $pdo->commit();

            return $resultado;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    public function cambiarEstado(int $id): ConceptoCobroDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El concepto de cobro no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['conc_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        $actual['conc_estado'] = $nuevoEstado;

        return ConceptoCobroDto::desdeFila($actual);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El concepto de cobro no fue encontrado.');
        }

        $deudasAsociadas = $this->repositorio->contarDeudasAsociadas($id);

        if ($deudasAsociadas > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar: tiene ' . $deudasAsociadas . ($deudasAsociadas === 1 ? ' deuda registrada.' : ' deudas registradas.'),
                $deudasAsociadas
            );
        }

        $this->repositorio->eliminar($id);
    }
}
