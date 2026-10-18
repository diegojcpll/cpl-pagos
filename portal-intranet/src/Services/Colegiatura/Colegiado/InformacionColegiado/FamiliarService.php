<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado\FamiliarRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Migrado desde api/gestion_colegiado/familiares.php. */
final class FamiliarService
{
    public function __construct(private readonly FamiliarRepository $repositorio)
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
                'total_familiares' => (int) $f['total_familiares'],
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

        $filas = $this->repositorio->listarPorColegiado($colId);

        $data = [];
        foreach ($filas as $f) {
            $documento = '';

            if (!empty($f['fam_nro_dociden'])) {
                $abreviatura = trim((string) ($f['tipo_dociden_abreviatura'] ?? ''));
                $documento = ($abreviatura !== '' ? $abreviatura . ' ' : '') . trim((string) $f['fam_nro_dociden']);
            }

            $ubigeoTexto = implode(', ', array_filter([
                trim((string) ($f['ubigeo_dep'] ?? '')),
                trim((string) ($f['ubigeo_prov'] ?? '')),
                trim((string) ($f['ubigeo_dis'] ?? '')),
            ], static fn (string $valor): bool => $valor !== ''));

            $data[] = [
                'fam_id' => (int) $f['fam_id'],
                'col_id' => (int) $f['col_id'],
                'fam_apenom' => (string) $f['fam_apenom'],
                'tipo_dociden_id' => trim((string) ($f['tipo_dociden_id'] ?? '')),
                'fam_nro_dociden' => trim((string) ($f['fam_nro_dociden'] ?? '')),
                'documento_texto' => $documento !== '' ? $documento : '-',
                'vf_id' => (int) $f['vf_id'],
                'vf_nombre' => trim((string) ($f['vf_nombre'] ?? '-')),
                'fam_telefono' => trim((string) ($f['fam_telefono'] ?? '')),
                'fam_celular' => trim((string) ($f['fam_celular'] ?? '')),
                'ubigeo_id' => trim((string) ($f['ubigeo_id'] ?? '')),
                'ubigeo_texto' => $ubigeoTexto,
                'fam_email' => trim((string) ($f['fam_email'] ?? '')),
                'fam_estado' => (int) $f['fam_estado'],
            ];
        }

        return $data;
    }

    /** @return array<string,mixed> */
    public function catalogos(): array
    {
        // departamento/provincia/distrito por separado, para el combo en
        // cascada del formulario.
        $ubigeos = array_map(static function (array $fila): array {
            return [
                'id' => trim((string) ($fila['ubigeo_id'] ?? '')),
                'departamento' => trim((string) ($fila['ubigeo_dep'] ?? '')),
                'provincia' => trim((string) ($fila['ubigeo_prov'] ?? '')),
                'distrito' => trim((string) ($fila['ubigeo_dis'] ?? '')),
            ];
        }, $this->repositorio->listarUbigeos());

        return [
            'vinculos' => $this->repositorio->listarVinculos(),
            'tipos_documento' => $this->repositorio->listarTiposDocumento(),
            'ubigeos' => $ubigeos,
        ];
    }

    /** @return array<string,mixed> */
    public function obtener(int $famId): array
    {
        if ($famId <= 0) {
            throw new ValidationException('Identificador no válido.');
        }

        $fila = $this->repositorio->buscarPorId($famId);

        if ($fila === null) {
            throw new RegistroNoEncontradoException('Registro no encontrado.');
        }

        return [
            'fam_id' => (int) $fila['fam_id'],
            'col_id' => (int) $fila['col_id'],
            'fam_apenom' => (string) $fila['fam_apenom'],
            'tipo_dociden_id' => trim((string) ($fila['tipo_dociden_id'] ?? '')),
            'fam_nro_dociden' => trim((string) ($fila['fam_nro_dociden'] ?? '')),
            'vf_id' => (int) $fila['vf_id'],
            'fam_telefono' => trim((string) ($fila['fam_telefono'] ?? '')),
            'fam_celular' => trim((string) ($fila['fam_celular'] ?? '')),
            'ubigeo_id' => trim((string) ($fila['ubigeo_id'] ?? '')),
            'fam_email' => trim((string) ($fila['fam_email'] ?? '')),
            'fam_estado' => (int) $fila['fam_estado'],
        ];
    }

    /** @param array<string,mixed> $input */
    public function guardar(string $accion, array $input): string
    {
        $famId = (int) ($input['fam_id'] ?? 0);
        $colId = (int) ($input['col_id'] ?? 0);
        $apenom = trim((string) ($input['fam_apenom'] ?? ''));
        $apenom = preg_replace('/\s+/u', ' ', $apenom) ?? $apenom;
        $vfId = (int) ($input['vf_id'] ?? 0);
        $tipoDociden = trim((string) ($input['tipo_dociden_id'] ?? ''));
        $nroDociden = trim((string) ($input['fam_nro_dociden'] ?? ''));
        $telefono = trim((string) ($input['fam_telefono'] ?? ''));
        $celular = trim((string) ($input['fam_celular'] ?? ''));
        $ubigeoId = trim((string) ($input['ubigeo_id'] ?? ''));
        $email = trim((string) ($input['fam_email'] ?? ''));

        if ($accion === 'actualizar' && $famId <= 0) {
            throw new ValidationException('Registro no válido.');
        }

        $errores = [];

        if ($colId <= 0 || !$this->repositorio->existeColegiado($colId)) {
            $errores['col_id'] = 'El colegiado seleccionado no es válido.';
        }

        if ($apenom === '') {
            $errores['fam_apenom'] = 'Ingresa el nombre completo del familiar.';
        } elseif (mb_strlen($apenom, 'UTF-8') > 255) {
            $errores['fam_apenom'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($vfId <= 0 || !$this->repositorio->vinculoValido($vfId)) {
            $errores['vf_id'] = 'Selecciona un vínculo familiar válido.';
        }

        // El número de documento respeta el largo y los caracteres de su tipo.
        if ($tipoDociden !== '' && $nroDociden !== '') {
            require_once PROJECT_ROOT . '/core/lib/DocumentoIdentidad.php';
            $errorDocumento = \DocumentoIdentidad::validar($tipoDociden, $nroDociden);
            if ($errorDocumento !== null) {
                $errores['fam_nro_dociden'] = $errorDocumento;
            }
        }

        // Documento: se piden en pareja -- si se ingresa uno, el otro también
        // es obligatorio; si no se ingresa ninguno, es opcional.
        if ($tipoDociden !== '' && $nroDociden === '') {
            $errores['fam_nro_dociden'] = 'Ingresa el número de documento.';
        } elseif ($nroDociden !== '' && $tipoDociden === '') {
            $errores['tipo_dociden_id'] = 'Selecciona el tipo de documento.';
        } elseif ($tipoDociden !== '' && !$this->repositorio->tipoDocumentoValido($tipoDociden)) {
            $errores['tipo_dociden_id'] = 'Selecciona un tipo de documento válido.';
        } elseif ($nroDociden !== '' && mb_strlen($nroDociden, 'UTF-8') > 20) {
            $errores['fam_nro_dociden'] = 'El número de documento admite como máximo 20 caracteres.';
        }

        if ($telefono !== '' && mb_strlen($telefono, 'UTF-8') > 20) {
            $errores['fam_telefono'] = 'El teléfono admite como máximo 20 caracteres.';
        }

        if ($celular !== '' && mb_strlen($celular, 'UTF-8') > 20) {
            $errores['fam_celular'] = 'El celular admite como máximo 20 caracteres.';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores['fam_email'] = 'Ingresa un correo electrónico válido.';
        }

        if ($ubigeoId !== '' && !$this->repositorio->ubigeoValido($ubigeoId)) {
            $errores['ubigeo_id'] = 'Selecciona una ubicación válida.';
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $datos = [
            'col_id' => $colId,
            'fam_apenom' => $apenom,
            'tipo_dociden_id' => $tipoDociden !== '' ? $tipoDociden : null,
            'fam_nro_dociden' => $nroDociden !== '' ? $nroDociden : null,
            'vf_id' => $vfId,
            'fam_telefono' => $telefono !== '' ? $telefono : null,
            'fam_celular' => $celular !== '' ? $celular : null,
            'ubigeo_id' => $ubigeoId !== '' ? $ubigeoId : null,
            'fam_email' => $email !== '' ? $email : null,
        ];

        if ($accion === 'actualizar') {
            if ($this->repositorio->buscarPorId($famId) === null) {
                throw new RegistroNoEncontradoException('El familiar no fue encontrado.');
            }

            $this->repositorio->actualizar($famId, $datos);

            return 'Familiar actualizado correctamente.';
        }

        $this->repositorio->crear($datos);

        return 'Familiar registrado correctamente.';
    }

    /** @return array{fam_id:int,fam_estado:int,mensaje:string} */
    public function cambiarEstado(int $famId): array
    {
        $actual = $this->repositorio->obtenerEstado($famId);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El familiar no fue encontrado.');
        }

        $nuevoEstado = $actual === 1 ? 0 : 1;
        $this->repositorio->actualizarEstado($famId, $nuevoEstado);

        return [
            'fam_id' => $famId,
            'fam_estado' => $nuevoEstado,
            'mensaje' => $nuevoEstado === 1 ? 'Familiar marcado como activo.' : 'Familiar marcado como inactivo.',
        ];
    }

    public function eliminar(int $famId): void
    {
        if ($this->repositorio->buscarPorId($famId) === null) {
            throw new RegistroNoEncontradoException('Registro no encontrado.');
        }

        $this->repositorio->eliminar($famId);
    }
}
