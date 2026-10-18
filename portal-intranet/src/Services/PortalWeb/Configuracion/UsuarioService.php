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
            'genero' => ($datos['genero'] ?? null) ?: null,
            'direccion' => ($datos['direccion'] ?? null) ?: null,
            'ubigeo_id' => $datos['ubigeo_id'] ?: null,
            'telefono' => ($datos['telefono'] ?? null) ?: null,
            'celular' => $datos['celular'] ?: null,
            'email' => $datos['email'],
        ];

        $this->validarContacto($datos);
        $this->validarDocumento((string) $datos['tipo_doc'], (string) $datos['num_doc']);

        if (mb_strlen((string) $datos['password']) < 8) {
            throw new ValidationException([], 'La contraseña debe tener al menos 8 caracteres.');
        }

        $estado = (int) ($datos['estado'] ?? 1);
        $passwordHash = password_hash((string) $datos['password'], PASSWORD_DEFAULT);

        return $this->repositorio->crear($persona, (string) $datos['username'], $passwordHash, $estado, (array) $datos['cargos'], $this->normalizarVigencias($datos));
    }

    /** @param array<string,mixed> $datos */
    public function actualizar(array $datos): void
    {
        if (empty($datos['email']) || empty($datos['cargos']) || empty($datos['ubigeo_id']) || empty($datos['celular'])) {
            throw new ValidationException([], 'Campos obligatorios faltantes');
        }

        $usuId = (int) ($datos['usu_id'] ?? 0);

        $persona = [
            'direccion' => ($datos['direccion'] ?? null) ?: null,
            'ubigeo_id' => $datos['ubigeo_id'] ?: null,
            'telefono' => ($datos['telefono'] ?? null) ?: null,
            'celular' => $datos['celular'] ?: null,
            'email' => $datos['email'],
        ];

        $this->validarContacto($datos);

        if (!empty($datos['password']) && mb_strlen((string) $datos['password']) < 8) {
            throw new ValidationException([], 'La contraseña debe tener al menos 8 caracteres.');
        }

        $passwordHash = !empty($datos['password']) ? password_hash((string) $datos['password'], PASSWORD_DEFAULT) : null;

        $this->repositorio->actualizar($usuId, $persona, (array) $datos['cargos'], $passwordHash, $this->normalizarVigencias($datos));
    }

    /** Correo, celular y teléfono con formato válido. @param array<string,mixed> $datos */
    private function validarContacto(array $datos): void
    {
        if (!filter_var((string) $datos['email'], FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException([], 'El correo electrónico no es válido.');
        }

        $celular = preg_replace('/[\s\-+()]/', '', (string) $datos['celular']);
        if (!preg_match('/^\d{7,15}$/', (string) $celular)) {
            throw new ValidationException([], 'El celular debe tener entre 7 y 15 dígitos.');
        }

        $telefono = preg_replace('/[\s\-+()]/', '', (string) ($datos['telefono'] ?? ''));
        if ($telefono !== '' && !preg_match('/^\d{6,15}$/', (string) $telefono)) {
            throw new ValidationException([], 'El teléfono fijo debe tener entre 6 y 15 dígitos.');
        }
    }

    /** El número de documento respeta el largo y los caracteres de su tipo (mantenimiento «Tipo de documento de identidad»). */
    private function validarDocumento(string $tipo, string $numero): void
    {
        require_once PROJECT_ROOT . '/core/lib/DocumentoIdentidad.php';

        $error = \DocumentoIdentidad::validar($tipo, $numero);

        if ($error !== null) {
            throw new ValidationException([], $error);
        }
    }

    /**
     * Vigencia de cada cargo: ['cargoId' => ['desde' => 'YYYY-MM-DD'|null, 'hasta' => 'YYYY-MM-DD'|null]].
     * Sin fechas = siempre disponible. Solo se aceptan cargos de la lista seleccionada.
     *
     * @param array<string,mixed> $datos
     * @return array<int,array{desde:?string,hasta:?string}>
     */
    private function normalizarVigencias(array $datos): array
    {
        $cargos = array_map('intval', (array) ($datos['cargos'] ?? []));
        $salida = [];

        foreach ((array) ($datos['vigencias'] ?? []) as $cargoId => $v) {
            $cargoId = (int) $cargoId;
            if (!in_array($cargoId, $cargos, true) || !is_array($v)) {
                continue;
            }

            $desde = trim((string) ($v['desde'] ?? ''));
            $hasta = trim((string) ($v['hasta'] ?? ''));

            foreach (['desde' => $desde, 'hasta' => $hasta] as $nombre => $fecha) {
                if ($fecha !== '') {
                    $d = \DateTime::createFromFormat('Y-m-d', $fecha);
                    if ($d === false || $d->format('Y-m-d') !== $fecha) {
                        throw new ValidationException([], "La fecha {$nombre} de la vigencia no es válida.");
                    }
                }
            }

            if ($desde !== '' && $hasta !== '' && $hasta < $desde) {
                throw new ValidationException([], 'En la vigencia de un cargo, la fecha final no puede ser anterior a la inicial.');
            }

            if ($hasta !== '' && $hasta < date('Y-m-d')) {
                throw new ValidationException([], 'La fecha final de una vigencia no puede estar en el pasado.');
            }

            $salida[$cargoId] = ['desde' => $desde !== '' ? $desde : null, 'hasta' => $hasta !== '' ? $hasta : null];
        }

        return $salida;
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
