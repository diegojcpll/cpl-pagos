<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\ComisionRepository;
use PortalIntranet\Validators\PortalWeb\Contenido\ComisionValidator;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;
use RuntimeException;

/**
 * Orquesta validar -> repositorio para Comisiones + sus funciones.
 * Migrado desde api/comisiones.php.
 */
final class ComisionService
{
    public function __construct(
        private readonly ComisionRepository $repositorio,
        private readonly string $uploadDir,
        private readonly string $uploadUrl,
    ) {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        $filas = $this->repositorio->listar();

        foreach ($filas as &$fila) {
            $fila['funciones'] = $this->repositorio->listarFunciones((int) $fila['com_id']);
        }
        unset($fila);

        return $filas;
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id): ?array
    {
        $comision = $this->repositorio->buscarPorId($id);

        if ($comision === null) {
            return null;
        }

        $comision['funciones'] = $this->repositorio->listarFunciones($id);

        return $comision;
    }

    /**
     * @param array<string,mixed> $input
     * @param array{tmp_name:string,name:string}|null $archivo
     */
    public function crear(array $input, ?array $archivo): int
    {
        $titulo = trim((string) ($input['com_titulo'] ?? ''));
        $responsable = trim((string) ($input['com_responsable'] ?? ''));
        $descripcion = trim((string) ($input['com_descripcion'] ?? ''));
        $orden = (int) ($input['com_orden'] ?? 1);
        $activo = !empty($input['com_activo']) ? 1 : 0;
        $funciones = $this->normalizarFunciones($input['funciones'] ?? []);

        $error = ComisionValidator::validarTitulo($titulo);
        if ($error !== null) {
            throw new ValidationException($error);
        }

        $icono = $archivo !== null ? $this->guardarIcono($archivo) : '';

        return $this->repositorio->transaccion(function () use ($icono, $titulo, $responsable, $descripcion, $orden, $activo, $funciones): int {
            $id = $this->repositorio->crear($icono, $titulo, $responsable, $descripcion, $orden, $activo);
            $this->repositorio->reemplazarFunciones($id, $funciones);

            return $id;
        });
    }

    /**
     * @param array<string,mixed> $input
     * @param array{tmp_name:string,name:string}|null $archivo
     */
    public function actualizar(array $input, ?array $archivo): void
    {
        $id = (int) ($input['com_id'] ?? 0);
        $titulo = trim((string) ($input['com_titulo'] ?? ''));
        $responsable = trim((string) ($input['com_responsable'] ?? ''));
        $descripcion = trim((string) ($input['com_descripcion'] ?? ''));
        $orden = (int) ($input['com_orden'] ?? 1);
        $activo = !empty($input['com_activo']) ? 1 : 0;
        $funciones = $this->normalizarFunciones($input['funciones'] ?? []);

        $actual = $this->repositorio->buscarPorId($id);

        if ($id <= 0 || $actual === null) {
            throw new RegistroNoEncontradoException('La comisión no fue encontrada.');
        }

        $error = ComisionValidator::validarTitulo($titulo);
        if ($error !== null) {
            throw new ValidationException($error);
        }

        $icono = (string) ($actual['com_icono'] ?? '');

        if ($archivo !== null) {
            $nuevoIcono = $this->guardarIcono($archivo);
            $this->eliminarArchivoIcono($icono);
            $icono = $nuevoIcono;
        }

        $this->repositorio->transaccion(function () use ($id, $icono, $titulo, $responsable, $descripcion, $orden, $activo, $funciones): void {
            $this->repositorio->actualizar($id, $icono, $titulo, $responsable, $descripcion, $orden, $activo);
            $this->repositorio->reemplazarFunciones($id, $funciones);
        });
    }

    /** @return bool nuevo estado activo */
    public function cambiarEstado(int $id): bool
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La comisión no fue encontrada.');
        }

        $this->repositorio->cambiarEstado($id);

        return !((bool) $actual['com_activo']);
    }

    public function eliminar(int $id): void
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La comisión no fue encontrada.');
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RuntimeException('La comisión ya no existe; puede que haya sido eliminada por otra persona.');
        }

        // El icono no se borraba nunca del disco al eliminar la comisión
        // en el archivo original -- se aprovecha la migración para corregirlo.
        $this->eliminarArchivoIcono((string) ($actual['com_icono'] ?? ''));
    }

    /** @param array<int,mixed> $funciones */
    private function normalizarFunciones(array $funciones): array
    {
        return array_map(
            static fn ($f): string => trim(is_array($f) ? (string) ($f['cf_texto'] ?? '') : (string) $f),
            $funciones
        );
    }

    /** @param array{tmp_name:string,name:string} $archivo */
    private function guardarIcono(array $archivo): string
    {
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $error = ComisionValidator::validarIcono($extension);

        if ($error !== null) {
            throw new ValidationException($error);
        }

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }

        $nombreArchivo = 'com_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

        if (!move_uploaded_file($archivo['tmp_name'], $this->uploadDir . $nombreArchivo)) {
            throw new RuntimeException('No se pudo guardar el ícono.');
        }

        return $this->uploadUrl . $nombreArchivo;
    }

    private function eliminarArchivoIcono(string $iconoUrl): void
    {
        if ($iconoUrl === '') {
            return;
        }

        $ruta = str_replace($this->uploadUrl, $this->uploadDir, $iconoUrl);

        if (file_exists($ruta)) {
            @unlink($ruta);
        }
    }
}
