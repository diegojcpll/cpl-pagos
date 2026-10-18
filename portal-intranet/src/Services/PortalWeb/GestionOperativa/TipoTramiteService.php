<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\PortalWeb\GestionOperativa\TipoTramiteRepository;
use PortalIntranet\Validators\PortalWeb\GestionOperativa\TipoTramiteValidator;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;
use RuntimeException;

/** Orquesta validar -> repositorio para Tipo de trámites. Migrado desde api/tipo_tramites.php. */
final class TipoTramiteService
{
    public function __construct(private readonly TipoTramiteRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map([$this, 'formatear'], $this->repositorio->listar());
    }

    /** @return array<string,mixed> */
    public function crear(string $grupo, string $nombre, float $monto): array
    {
        [$grupo, $nombre] = $this->normalizar($grupo, $nombre);

        $errores = TipoTramiteValidator::validar($grupo, $nombre, $monto);
        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $id = $this->repositorio->crear($grupo, $nombre, $monto);

        return $this->formatear($this->repositorio->buscarPorId($id));
    }

    /** @return array<string,mixed> */
    public function actualizar(int $id, string $grupo, string $nombre, float $monto): array
    {
        if ($id <= 0) {
            throw new ValidationException('Revisa los campos señalados.', ['tit_id' => 'No se recibió un identificador válido.']);
        }

        [$grupo, $nombre] = $this->normalizar($grupo, $nombre);

        $errores = TipoTramiteValidator::validar($grupo, $nombre, $monto);
        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $actual = $this->repositorio->buscarPorId($id);
        if ($actual === null) {
            throw new RegistroNoEncontradoException('El tipo de trámite no fue encontrado.');
        }

        // Reglamento Art. 40: la cuota de incorporación (el trámite «Colegiatura») no puede subir más que la inflación anual.
        // Se compara con el monto vigente; sin inflación cargada en Parámetros económicos no se controla.
        $anterior = (float) ($actual['tit_monto'] ?? 0);
        $inflacion = mb_strtolower(trim((string) ($actual['tit_nombre'] ?? '')), 'UTF-8') === 'colegiatura' && $anterior > 0 && $monto > $anterior
            ? $this->repositorio->inflacionDelAnio()
            : null;
        if ($inflacion !== null && $monto > round($anterior * (1 + $inflacion / 100), 2) + 0.004) {
            $tope = round($anterior * (1 + $inflacion / 100), 2);

            throw new ValidationException('Revisa los campos señalados.', [
                'tit_monto' => 'La cuota de incorporación no puede exceder la inflación anual de ' . rtrim(rtrim(number_format($inflacion, 3, '.', ''), '0'), '.')
                    . ' % sobre el monto vigente (S/ ' . number_format($anterior, 2) . '): máximo S/ ' . number_format($tope, 2) . ' (Reglamento Art. 40).',
            ]);
        }

        $this->repositorio->actualizar($id, $grupo, $nombre, $monto);

        return $this->formatear($this->repositorio->buscarPorId($id));
    }

    /** @return array<string,mixed> */
    public function cambiarEstado(int $id): array
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El tipo de trámite no fue encontrado.');
        }

        $nuevoEstado = ((int) $actual['tit_estado']) === 1 ? 0 : 1;
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return $this->formatear([...$actual, 'tit_estado' => $nuevoEstado]);
    }

    /** @return array<string,mixed> */
    public function eliminar(int $id): array
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El tipo de trámite no fue encontrado.');
        }

        $cantidad = $this->repositorio->contarTramitesAsociados($id);

        if ($cantidad > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el tipo de trámite porque tiene ' . $cantidad
                    . ($cantidad === 1 ? ' trámite registrado.' : ' trámites registrados.')
                    . ' Puedes desactivarlo.',
                $cantidad
            );
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación del tipo de trámite.');
        }

        return ['id' => $id, 'nombre' => (string) ($actual['tit_nombre'] ?? '')];
    }

    /** @return array{0:string,1:string} */
    private function normalizar(string $grupo, string $nombre): array
    {
        $grupo = trim($grupo);
        $nombre = trim($nombre);
        $nombre = preg_replace('/\s+/u', ' ', $nombre) ?? $nombre;

        return [$grupo, $nombre];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatear(array $fila): array
    {
        $estado = ((int) ($fila['tit_estado'] ?? 0)) === 1;

        return [
            'id' => (int) $fila['tit_id'],
            'grupo' => (string) ($fila['tit_grupo'] ?? ''),
            'nombre' => (string) ($fila['tit_nombre'] ?? ''),
            'monto' => number_format((float) ($fila['tit_monto'] ?? 0), 2, '.', ''),
            'estado' => $estado ? '1' : '0',
            'estado_texto' => $estado ? 'Activo' : 'Inactivo',
            'fecha_creacion' => $fila['tit_fecha_creacion'] ?? null,
        ];
    }
}
