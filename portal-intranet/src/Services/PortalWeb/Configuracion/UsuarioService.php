<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\UsuarioRepository;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use DateTime;

/**
 * Orquesta validar -> repositorio para usuario/PERSONA. Mensajes y las
 * 3 guardas anti-auto-modificación (no puedes eliminarte, suspenderte
 * ni deshabilitarte a ti mismo) preservados 1:1 respecto a
 * api/usuarios.php.
 */
final class UsuarioService
{
    public function __construct(private readonly UsuarioRepository $repositorio)
    {
    }

    /**
     * @param array{estado?:string,q?:string,rol?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        return $this->repositorio->listar($filtros);
    }

    /**
     * @param array{estado?:string,q?:string,rol?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function exportarFilas(array $filtros): array
    {
        return $this->repositorio->exportarFilas($filtros);
    }

    public function obtener(int $id): array
    {
        if ($id <= 0) {
            throw new ValidationException([], 'ID requerido');
        }

        $usuario = $this->repositorio->buscarPorId($id);

        if ($usuario === null) {
            throw new RegistroNoEncontradoException('Usuario no encontrado');
        }

        return $usuario;
    }

    /** @param array<string,mixed> $datos */
    public function crear(array $datos): int
    {
        $campos = ['tipo_doc', 'num_doc', 'nombres', 'email', 'username', 'password', 'cargos', 'nacionalidad', 'ubigeo_id', 'celular'];

        foreach ($campos as $campo) {
            if (empty($datos[$campo])) {
                throw new ValidationException([], 'Campos obligatorios faltantes');
            }
        }

        $persona = [
            'tipo_doc' => $datos['tipo_doc'],
            'num_doc' => $datos['num_doc'],
            'ape_paterno' => $datos['ape_paterno'] ?? null,
            'ape_materno' => $datos['ape_materno'] ?? null,
            'nombres' => $datos['nombres'],
            'nacionalidad' => $datos['nacionalidad'] ?: null,
            'genero' => $datos['genero'] ?: null,
            'direccion' => $datos['direccion'] ?: null,
            'ubigeo_id' => $datos['ubigeo_id'] ?: null,
            'telefono' => $datos['telefono'] ?: null,
            'celular' => $datos['celular'] ?: null,
            'email' => $datos['email'],
        ];

        $estado = (int) ($datos['estado'] ?? 1);
        $passwordHash = password_hash((string) $datos['password'], PASSWORD_DEFAULT);

        return $this->repositorio->crear($persona, (string) $datos['username'], $passwordHash, $estado, (array) $datos['cargos']);
    }

    /** @param array<string,mixed> $datos */
    public function actualizar(array $datos): void
    {
        if (empty($datos['email']) || empty($datos['cargos']) || empty($datos['ubigeo_id']) || empty($datos['celular'])) {
            throw new ValidationException([], 'Campos obligatorios faltantes');
        }

        $usuId = (int) ($datos['usu_id'] ?? 0);

        $persona = [
            'direccion' => $datos['direccion'] ?: null,
            'ubigeo_id' => $datos['ubigeo_id'] ?: null,
            'telefono' => $datos['telefono'] ?: null,
            'celular' => $datos['celular'] ?: null,
            'email' => $datos['email'],
        ];

        $passwordHash = !empty($datos['password']) ? password_hash((string) $datos['password'], PASSWORD_DEFAULT) : null;

        $this->repositorio->actualizar($usuId, $persona, (array) $datos['cargos'], $passwordHash);
    }

    public function eliminar(int $id, int $sesionUsuId): void
    {
        if ($id <= 0) {
            throw new ValidationException([], 'ID requerido para eliminar');
        }

        if ($id === $sesionUsuId) {
            throw new ValidationException([], 'Acción denegada. No puedes auto-eliminarte del sistema.');
        }

        $this->repositorio->eliminar($id);
    }

    /** @return array{fecha_fin:string} */
    public function suspender(int $id, string $tipo, string $valor, int $sesionUsuId): array
    {
        if ($id <= 0 || $tipo === '' || $valor === '') {
            throw new ValidationException([], 'Faltan datos para la suspensión');
        }

        if ($id === $sesionUsuId) {
            throw new ValidationException([], 'No puedes suspender tu propia cuenta por seguridad.');
        }

        if ($tipo === 'fecha') {
            $fechaFin = $valor;
        } else {
            $fecha = new DateTime();

            if ($tipo === 'dias') {
                $fecha->modify("+{$valor} days");
            } elseif ($tipo === 'semanas') {
                $fecha->modify("+{$valor} weeks");
            } elseif ($tipo === 'meses') {
                $fecha->modify("+{$valor} months");
            }

            $fechaFin = $fecha->format('Y-m-d');
        }

        $this->repositorio->suspender($id, $fechaFin);

        return ['fecha_fin' => $fechaFin];
    }

    public function cambiarEstado(int $id, int $estado, int $sesionUsuId): void
    {
        if ($id <= 0) {
            throw new ValidationException([], 'ID y estado requeridos');
        }

        if ($id === $sesionUsuId) {
            throw new ValidationException([], 'No puedes cambiar el estado de tu propia cuenta.');
        }

        $this->repositorio->cambiarEstado($id, $estado);
    }

    /** @return array{tipo_docs:array,nacionalidades:array,cargos:array,departamentos:array} */
    public function opciones(): array
    {
        return $this->repositorio->opciones();
    }

    /** @return array<int,array<string,mixed>> */
    public function provincias(string $departamento): array
    {
        if ($departamento === '') {
            throw new ValidationException([], 'Departamento requerido');
        }

        return $this->repositorio->provincias($departamento);
    }

    /** @return array<int,array<string,mixed>> */
    public function distritos(string $departamento, string $provincia): array
    {
        if ($departamento === '' || $provincia === '') {
            throw new ValidationException([], 'Departamento y provincia requeridos');
        }

        return $this->repositorio->distritos($departamento, $provincia);
    }
}
